<?php
declare(strict_types=1);
define('MANAGEMENT',true);
$private=dirname(__DIR__).'/private/';
require $private.'app.php';
require $private.'common.php';
header('X-Robots-Tag: noindex, nofollow');
$ui=json_decode(file_get_contents($private.'v8.json'),true,flags:JSON_THROW_ON_ERROR);
$lang=($_GET['lang']??$_COOKIE['wc_desk_lang']??'fa')==='en'?'en':'fa';
$en=$lang==='en';
if(isset($_GET['lang']))setcookie('wc_desk_lang',$lang,['expires'=>time()+31536000,'path'=>'/','secure'=>!$local,'httponly'=>true,'samesite'=>'Lax']);
function t(string $fa,?string $english=null):string {
    global $ui,$en;
    return $en?($english??$ui['en'][$fa]??$fa):$fa;
}
function token():void {
    global $csrf;
    echo '<input type="hidden" name="csrf" value="'.$csrf.'">';
}
function url(array $query=[]):string {
    global $route,$lang;
    $path=workspace($route);
    return $path.($route===''?'?':'&').http_build_query($query+['lang'=>$lang]);
}
function brand():void {
    echo '<div class="brand"><img alt="" src="assets/2.webp"><div>web<span>codex</span></div></div>';
}
function icon(int $id):string {
    global $ui;
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" stroke-linecap="round"><path d="'.$ui['paths'][$id].'"/></svg>';
}
function digits(string $s):string {
    return strtr($s,['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
}
function num(int $n):string {
    return t(strtr(number_format($n),['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹',','=>'٬']),number_format($n));
}
function passwordInput():string {
    $value=$_POST['password']??'';
    if(!is_string($value)||strlen($value)>72||str_contains($value,"\0")||strlen(trim($value))<14)
        fail(422,t('رمز باید بین ۱۴ تا ۷۲ بایت باشد.','Password must be 14–72 bytes.'));
    return $value;
}
$setup=isset($_GET['install'])&&!array_key_exists('desk',$_GET);
$route='';
$error='';
$op=$post?input('op'):'';
$logged=false;
if($setup){
    if(strlen($config['setup']??'')<32)fail(403,t('نصب غیرفعال است.','Installation is disabled.'));
    $hasAdmins=$mysql?query("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='wc9_admins'")->fetchColumn():query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='wc9_admins'")->fetchColumn();
    if($hasAdmins && query('SELECT 1 FROM wc9_admins WHERE id=1')->fetchColumn())fail(409,t('قبلاً نصب شده است.','Already installed.'));
    if($post){
        if($op!=='install'||!hash_equals($config['setup'],input('key',32,180)))fail(403,t('کلید نصب معتبر نیست.','Invalid setup key.'));
        $password=passwordInput();
        $mobile=digits(input('mobile',11,22));
        if(!preg_match('/^09[0-9]{9}$/D',$mobile))fail(422,t('شماره موبایل معتبر نیست.','Invalid mobile number.'));
        install();
        $db->beginTransaction();
        if(query('SELECT id FROM wc9_admins WHERE id=1')->fetch())fail(409,t('قبلاً نصب شده است.','Already installed.'));
        query('INSERT INTO wc9_admins(id,mobile,digest) VALUES(1,?,?)',[$mobile,password_hash($password,PASSWORD_DEFAULT)]);
        foreach(json_decode(file_get_contents($private.'seed.json'),true,flags:JSON_THROW_ON_ERROR) as $item){
            $item['meta']=encode(['type'=>[3,3,3,4,4,4,2,2,11,10][$item['id']]]+($item['meta']??[]));
            query('INSERT INTO wc9_catalog(id,price,title_fa,body_fa,title_en,body_en,meta) VALUES(:id,:price,:title_fa,:body_fa,:title_en,:body_en,:meta)',$item);
        }
        $prefs=['route'=>'','sms'=>0,'pay'=>[], 'fa'=>['categories'=>['طراحی وب','برنامه‌نویسی','ابزار توسعه']], 'en'=>['categories'=>['Web design','Programming','Developer tools']]];
        query('INSERT INTO wc9_settings(id,rev,prefs) VALUES(1,1,?)',[json_encode($prefs,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
        $db->commit();
        $_SESSION=[];session_regenerate_id(true);redirect(url(['ready'=>1]));
    }
}else{
    [$revision,$prefs]=preferences();
    $route=$prefs['route'];
    if(($_GET['desk']??'')!==$route || (isset($_GET['desk']) && (!defined('VIA_SITE') || $route==='')))fail(404,'Not found');
    $admin=query('SELECT mobile,digest FROM wc9_admins WHERE id=1')->fetch();
    $logged=($_SESSION['until']??0)>time() && ($_SESSION['start']??0)>time()-28800 && hash_equals(hash('sha256',$admin['digest']),$_SESSION['auth']??'');
    if($logged)$_SESSION['until']=time()+1800;
    if($op==='logout'){
        $_SESSION=[];session_destroy();redirect(url());
    }
    if(!$logged){
        unset($_SESSION['until'],$_SESSION['start']);
        if(($_SESSION['phone_until']??0)<time()||isset($_GET['reset']))unset($_SESSION['phone']);
        if($op==='mobile'){
            throttle('mobile',30);
            $phone=digits(input('mobile',1,24));
            if(preg_match('/^09[0-9]{9}$/D',$phone)){
                $_SESSION['phone']=$phone;$_SESSION['phone_until']=time()+300;
                redirect(url());
            }
            $error=t('شماره باید ۱۱ رقمی و با ۰۹ شروع شود.','Enter 11 digits starting with 09.');
        }elseif($op==='login' && isset($_SESSION['phone'])){
            throttle('login',8);
            $pass=$_POST['password']??null;
            if(is_string($pass)&&strlen($pass)<=72&&!str_contains($pass,"\0")&&password_verify($pass,$admin['digest'])&&hash_equals($admin['mobile'],$_SESSION['phone'])){
                session_regenerate_id(true);$_SESSION=['until'=>time()+1800,'start'=>time(),'auth'=>hash('sha256',$admin['digest'])];redirect(url());
            }
            $error=t('شماره یا رمز درست نیست.','Incorrect mobile number or password.');
        }elseif($post)fail(403,t('دوباره وارد شوید.','Sign in again.'));
    }
}
$tab=max(0,min(14,(int)($_GET['tab']??0)));
if($tab===13)$tab=0;
$contentLang=($_GET['content']??$lang)==='fa'?'fa':'en';
$alt=['lang'=>t('en','fa')];
if($setup)$alt['install']=1;
if($logged){
    $alt+=['tab'=>$tab,'content'=>$contentLang];
    if(isset($_GET['id']))$alt['id']=(int)$_GET['id'];
    $tabs=array_map('t',$ui['tabs']);$tabs[]=t('درخواست‌ها','Requests');
    $sms=['Kavenegar','Melli Payamak','SMS.ir','Faraz SMS','Mediana','IPPanel','Custom'];
    $payments=['Zarinpal','Direct bank gateway'];
    $ctx=['tab'=>$tab,'content'=>$contentLang];
    $rows=catalog();
    $home=homeValues($contentLang);
    $homeLabels=[t('عنوان اصلی','Main heading'),t('معرفی','Introduction'),t('عنوان حرفه‌ای','Professional title'),t('عنوان دوره‌ها','Courses heading'),t('عنوان فروشگاه','Store heading'),t('عنوان مقالات','Articles heading'),t('درباره من','About me')];
    $itemId=isset($_GET['id'])?(int)$_GET['id']:null;
    if($itemId!==null && (!in_array($tab,[2,3,4],true)||($itemId!==-1 && ($rows[$itemId]['meta']['type']??null)!==$tab)))fail(404,'Not found');
    require $private.'actions.php';
}
?>
<!doctype html><html lang="<?=$lang?>" dir="<?=t('rtl','ltr')?>"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Webcodex · <?=t('مدیریت','Admin')?></title><link rel="stylesheet" href="assets/site.css"><link rel="stylesheet" href="assets/admin.css"><script defer src="assets/admin.js"></script></head><body>
<dialog open id="desk" dir="<?=t('rtl','ltr')?>" lang="<?=$lang?>" aria-label="<?=t('میز کار وب‌کدکس','Webcodex workspace')?>" class="<?=$logged&&!empty($_SESSION['night'])?'night':''?>">
<?php if(!$logged):$step=!$setup&&isset($_SESSION['phone']);?>
<div class="gate"><form method="post" class="glass"><?php token();brand()?>
<strong><?=$setup?t('راه‌اندازی وب‌کدکس','Install Webcodex'):t('به میز کارت خوش اومدی')?></strong>
<div class="mut"><?=$setup?t('حساب مدیر اصلی','Administrator account'):t('ورود به مدیریت').' · '.t('ورود با رمز، بدون پیامک','Password sign-in · SMS off')?></div>
<?php if($setup):?><label><?=t('کلید نصب','Setup key')?><input type="password" name="key" dir="ltr" autocomplete="off" required></label><?php endif?>
<?php if(!$step):?><label><?=t('شماره موبایل')?><input dir="ltr" name="mobile" inputmode="numeric" autocomplete="username" placeholder="09•• ••• ••••" maxlength="11" required></label><?php endif?>
<?php if($setup||$step):?><label><?=$setup?t('رمز جدید (۱۴ تا ۷۲ بایت)','New password (14–72 bytes)'):t('رمز مدیریت','Admin password')?><input dir="ltr" type="password" name="password" autocomplete="<?=$setup?'new':'current'?>-password" maxlength="72" placeholder="••••••••••" required></label><?php endif?>
<button class="go" name="op" value="<?=$setup?'install':($step?'login':'mobile')?>"><?=$setup?t('نصب','Install'):($step?t('تأیید و ورود ←','Sign in →'):t('ادامه با رمز عبور ←','Continue with password →'))?></button>
<output aria-live="polite"><?php if($error!=='')echo esc($error);elseif(isset($_GET['ready']))echo t('نصب شد. کلید نصب را پاک کنید.','Installed. Clear your setup key.');elseif($step)echo '<a href="'.esc(url(['reset'=>1])).'">'.t('تغییر شماره موبایل','Change mobile number').'</a>';else echo t('شماره موبایل مدیر را وارد کنید.','Enter the admin mobile number.');?></output>
<button type="button" data-href="./"><?=t('بازگشت به سایت')?></button><button type="button" class="lang8" data-href="<?=esc(url($alt))?>"><?=t('EN','فارسی')?></button></form></div>
<?php else:
$count=(int)query("SELECT COUNT(*) FROM wc9_requests WHERE kind<>'order' AND closed=0")->fetchColumn();
?>
<div class="side"><?php brand();foreach($ui['tabs'] as $i=>$unused):?><?php if($i===13):?><form method="post" id="logout"><?php token()?><button name="op" value="logout"><?=icon(13).$tabs[13]?></button></form><?php else:?><button class="<?=$tab===$i?'on':''?>" data-href="<?=esc(url(['tab'=>$i]))?>"><?=icon($i).$tabs[$i]?></button><?php endif;endforeach?>
<div class="utility"><button class="btn<?=$tab===14?' on':''?>" data-href="<?=esc(url(['tab'=>14]))?>"><?=$tabs[14].' · '.num($count)?></button><form method="post"><?php token()?><button class="btn" name="op" value="night"><?=t('حالت روشن / تاریک','Light / dark')?></button><button class="btn" name="op" value="export"><?=t('خروجی داده‌ها','Export data')?></button></form><button class="btn" data-href="./"><?=t('بازگشت به سایت')?></button></div></div>
<div class="shell"><div class="top"><div class="flex"><button aria-label="Menu / منو" aria-expanded="false" class="nav7">☰</button><img alt="" src="assets/3.webp"><b><?=t('میثم شادکام','Meisam Shadkam')?></b><span class="tag7"><?=($config['sample_notice']??true)?t('نسخه آزمایشی'):'Webcodex 9.1'?></span></div>
<div class="flex"><span class="date7" data-time="<?=time()?>"></span><select aria-label="<?=t('بخش','Section')?>"><?php foreach($tabs as $i=>$label):?><option value="<?=$i===13?'logout':esc(url(['tab'=>$i]))?>" <?=$i===$tab?'selected':''?>><?=$label?></option><?php endforeach?></select><button class="lang8" data-href="<?=esc(url($alt))?>"><?=t('EN','فارسی')?></button></div></div>
<div class="main"><?php if(isset($_SESSION['flash'])){echo '<div class="notice" role="status">'.esc($_SESSION['flash']).'</div>';unset($_SESSION['flash']);}require $private.($tab<2?'dashboard.php':'panels.php');?></div></div>
<?php endif?></dialog></body></html>
