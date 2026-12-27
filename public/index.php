<?php
declare(strict_types=1);
// A custom management path must be routed before starting a public session.
if(array_key_exists('desk',$_GET)){
    define('VIA_SITE',true);
    require __DIR__.'/admin.php';
    exit;
}
$private=dirname(__DIR__).'/private/';
require $private.'app.php';
require $private.'common.php';
$lang=($_GET['lang']??$_COOKIE['wc_lang']??'en')==='fa'?'fa':'en';
$en=$lang==='en';
if(isset($_GET['lang']))setcookie('wc_lang',$lang,['expires'=>time()+31536000,'path'=>'/','secure'=>!$local,'httponly'=>true,'samesite'=>'Lax']);
if($post){
    throttle('public',12);
    // Admin changes lock the same row. Never accept a price that changed mid-request.
    $db->beginTransaction();
    if($mysql)query('SELECT rev FROM wc9_settings WHERE id=1 FOR UPDATE')->fetch();
}
[$revision,$prefs]=preferences();
if(!empty($prefs['maintenance'])){
    header('Retry-After: 1800');
    fail(503,$en?'Webcodex is under maintenance. Please try again later.':'وب‌کدکس در حال به‌روزرسانی است. لطفاً کمی بعد برگردید.');
}
if(empty($config['indexable']))header('X-Robots-Tag: noindex, nofollow');
if($post)require $private.'requests.php';
$rows=catalog();
if(!isset($rows[8],$rows[9]))fail(503,'Installation incomplete.');
if(isset($_GET['sitemap'])){
    if(siteUrl()==='')fail(503,'Configure base_url.');
    header('Content-Type: application/xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach(['en','fa'] as $language){
        foreach([null,...array_keys($rows)] as $id){
            if($id!==null&&!published($rows[$id],$language))continue;
            echo '<url><loc>'.esc(siteUrl().'/'.itemUrl($language,$id)).'</loc></url>';
        }
    }
    exit('</urlset>');
}
require $private.'storefront.php';
$itemId=null;
if(isset($_GET['item'])){
    $key=$_GET['item'];
    if(!is_string($key)||!preg_match('/^(?:0|[1-9][0-9]{0,9})$/D',$key)||!isset($rows[$key])||!published($rows[$key],$lang))
        fail(404,$en?'Item not found.':'این مطلب در دسترس نیست.');
    $itemId=(int)$key;
}
$visitor=$_SESSION['visitor']??=bin2hex(random_bytes(16));
session_write_close();
observeVisit($visitor);
$items=[];
foreach($rows as $id=>$row){
    if(!published($row,$lang)||$row['meta']['type']===2)continue;
    $items[$id]=['title'=>$row['title_'.$lang],'price'=>(int)$row['price'],'rev'=>(int)$row['rev']];
}
$data=encode(['items'=>(object)$items,'csrf'=>$csrf]);
$robots=!empty($config['indexable'])?'index,follow':'noindex,nofollow';
$links=seoLinks($lang,$itemId);
if($itemId!==null){
    $r=$rows[$itemId];
    $m=$r['meta'][$lang]??[];
    $title=($m['seo']??'')!==''?$m['seo']:$r['title_'.$lang].' | Webcodex';
    $description=($m['description']??'')!==''?$m['description']:excerpt($r['body_'.$lang]);
    require $private.'item.php';
    exit;
}
$home=homeValues($lang);
$replace=[
    '{{title9}}'=>esc($rows[9]['title_'.$lang]),'{{body9}}'=>esc($home['role']),
    '{{title8}}'=>esc($home['name']),'{{body8}}'=>esc($home['intro']),
    '{{description}}'=>esc($prefs[$lang]['description']??excerpt($home['intro'])),
    '{{sampleNotice}}'=>($config['sample_notice']??true)?($en?' / Preview · Sample courses and store':' ‌ / ‌ پیش‌نمایش · محتوای آموزشی و فروشگاه نمونه است'):'',
    '{{robots}}'=>$robots,'{{links}}'=>$links,'{{data}}'=>$data,
    '{{courses}}'=>esc($home['courses']),'{{store}}'=>esc($home['store']),
    '{{notes}}'=>esc($home['notes']),'{{bio}}'=>esc($home['bio']),
    '{{admin}}'=>$prefs['route']===''?'<button class="btn" id="admin">'.($en?'Admin':'مدیریت').'</button>':'',
    '{{coursesGrid}}'=>listing(3),'{{storeGrid}}'=>listing(4),'{{articles}}'=>listing(2),
];
echo strtr(file_get_contents($private.$lang.'.html'),$replace);
