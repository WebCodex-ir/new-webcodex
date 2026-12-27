<?php
declare(strict_types=1);
function preferences():array {
    $row=query('SELECT rev,prefs FROM wc9_settings WHERE id=1')->fetch();
    if (!$row) fail(503,'Installation required.');
    return [(int)$row['rev'],json_decode($row['prefs'],true,flags:JSON_THROW_ON_ERROR)];
}
function workspace(string $route):string {
    return $route===''?'admin.php':'index.php?desk='.rawurlencode($route);
}
function encode(mixed $value):string {
    return json_encode($value,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE);
}
function published(array $row,string $lang):bool {
    return in_array($row['meta']['type'],[2,3,4],true) && empty($row['meta']['trash']) &&
        $row['title_'.$lang]!=='' && ($row['meta'][$lang]['live']??true);
}
function visitAddress():string {
    global $config;
    $ip=$_SERVER['REMOTE_ADDR'];
    if(!filter_var($ip,FILTER_VALIDATE_IP))return '';
    if($config['ip_mode']==='full')return $ip;
    if($config['ip_mode']!=='masked')return '';
    $bytes=inet_pton($ip);
    $keep=strlen($bytes)===4?3:6;
    return inet_ntop(str_pad(substr($bytes,0,$keep),strlen($bytes),"\0")).'/'.($keep*8);
}
function observeVisit(string $visitor):void {
    global $mysql,$config;
    if(empty($config['analytics'])||$_SERVER['REQUEST_METHOD']!=='GET')return;
    $day=(int)date('Ymd');
    // Only use location supplied by a server GeoIP module, never client headers.
    $country=$_SERVER['GEOIP_COUNTRY_CODE']??$_SERVER['MM_COUNTRY_CODE']??'';
    if(!preg_match('/^[A-Z]{2}$/D',$country))$country='';
    $ua=$_SERVER['HTTP_USER_AGENT']??'';
    $os='Other';
    foreach(['Android'=>'Android','iPhone'=>'iOS','iPad'=>'iOS','Windows'=>'Windows','Macintosh'=>'macOS','Linux'=>'Linux'] as $key=>$name){
        if(str_contains($ua,$key)){$os=$name;break;}
    }
    $tail=$mysql?'ON DUPLICATE KEY UPDATE hits=hits+1,last_seen=VALUES(last_seen),address=VALUES(address),country=VALUES(country)':
        'ON CONFLICT(visit_day,visitor) DO UPDATE SET hits=hits+1,last_seen=excluded.last_seen,address=excluded.address,country=excluded.country';
    query('INSERT INTO wc9_visits(visit_day,visitor,hits,last_seen,address,country,platform) VALUES (?,?,1,?,?,?,?) '.$tail,[$day,$visitor,time(),visitAddress(),$country,$os]);
    if(random_int(1,50)===1)query('DELETE FROM wc9_visits WHERE visit_day<?',[date('Ymd',strtotime('-29 days'))]);
}
function siteUrl():string {
    global $config;
    $url=rtrim((string)($config['base_url']??''),'/');
    return preg_match('~^https://[a-z0-9.-]+(?:/[a-z0-9._-]+)*$~iD',$url)?$url:'';
}
function itemUrl(string $lang,?int $id):string {
    return '?'.($id===null?'':'item='.$id.'&').'lang='.$lang;
}
function seoLinks(string $lang,?int $id):string {
    global $rows;
    if(siteUrl()==='')return '';
    $base=siteUrl().'/';
    $links='<link rel="canonical" href="'.esc($base.itemUrl($lang,$id)).'">';
    foreach(['en'=>'en','fa'=>'fa','x-default'=>'en'] as $key=>$dest){
        if($id!==null&&!published($rows[$id],$dest))continue;
        $links.='<link rel="alternate" hreflang="'.$key.'" href="'.esc($base.itemUrl($dest,$id)).'">';
    }
    return $links;
}
function homeDefaults(string $lang):array {
    global $rows;
    $fields=['name'=>$rows[8]['title_'.$lang],'intro'=>$rows[8]['body_'.$lang],'role'=>$rows[9]['body_'.$lang]];
    return $fields+($lang==='fa'?[
        'courses'=>'با یک پروژه شروع کن','store'=>'ابزار ساخت پروژه','notes'=>'دفترچهٔ توسعه‌دهنده',
        'bio'=>'دانشجوی کارشناسی ارشد فناوری اطلاعات، توسعه‌دهنده وب و کارشناس فناوری اطلاعات شهرداری کاشان. در کنار طراحی پایگاه داده و توسعه سامانه‌های شهری، برای کسب‌وکارها سایت و فروشگاه اینترنتی ساخته‌ام.'
    ]:[
        'courses'=>'Start with a project','store'=>'Project essentials','notes'=>'Developer notes',
        'bio'=>'I’m a web developer, IT graduate student and IT specialist at Kashan Municipality. Alongside building databases and municipal systems, I develop websites and online stores for businesses.'
    ]);
}
function homeValues(string $lang):array {
    global $prefs;
    $values=homeDefaults($lang);
    return array_replace($values,$prefs[$lang]['home']??[]);
}
