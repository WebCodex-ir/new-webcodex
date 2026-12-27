<?php
declare(strict_types=1);
// All management writes are authenticated POSTs with the desk CSRF token.
function conflict():never { fail(409,t('اطلاعات تغییر کرده است. صفحه را تازه کنید.','The record has changed. Reload before editing.')); }
function saved(array $params=[]):never {
    global $ctx;
    $_SESSION['flash']=t('تغییرات ذخیره شد.','Changes saved.');
    redirect(url($params+$ctx));
}
function checkRevision(int $expected):void {
    if(input('rev')!==(string)$expected)conflict();
}
function mediaPath(string $key):string {
    global $mediaHosts;
    $path=input($key,0,800);
    if($path==='')return '';
    if(preg_match('~^media/(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_-]+\.(?:webp|png|jpe?g|avif|gif|mp4|webm)$~iD',$path))return $path;
    foreach($mediaHosts as $host)if(str_starts_with($path,$host.'/')&&filter_var($path,FILTER_VALIDATE_URL))return $path;
    fail(422,t('مسیر فایل رسانه یا دامنهٔ مجاز را بررسی کنید.','Check the media path or allowed HTTPS origin.'));
}
function requirePassword():void {
    global $admin;
    throttle('confirm',8);
    $pass=$_POST['current']??null;
    if(!is_string($pass)||strlen($pass)>72||str_contains($pass,"\0")||!password_verify($pass,$admin['digest']))fail(403,t('رمز فعلی معتبر نیست.','Incorrect current password.'));
}
if(!$post)return;
if($op==='night'){
    $_SESSION['night']=empty($_SESSION['night']);
    redirect(url($ctx+($itemId===null?[]:['id'=>$itemId])));
}
if($op==='export'){
    header('Content-Type: application/json; charset=UTF-8');
    header('Content-Disposition: attachment; filename="webcodex-'.date('Y-m-d').'.json"');
    $export=$prefs;unset($export['route']);
    echo encode(['version'=>'9.1','settings'=>$export,'catalog'=>$rows,'requests'=>query('SELECT ref,kind,email,details,total,created,closed,reply FROM wc9_requests ORDER BY created')->fetchAll()]);exit;
}
if($op==='password' && $tab===12){
    requirePassword();$pass=passwordInput();
    $digest=password_hash($pass,PASSWORD_DEFAULT);
    if(query('UPDATE wc9_admins SET digest=? WHERE id=1 AND digest=?',[$digest,$admin['digest']])->rowCount()!==1)conflict();
    $_SESSION=[];session_destroy();redirect(url());
}
if($op==='reply' && in_array($tab,[6,14],true)){
    $ref=input('ref',32,32);
    $where=$tab===6?"kind='order'":"kind<>'order'";
    $changed=query("UPDATE wc9_requests SET reply=?, closed=?, rev=rev+1 WHERE ref=? AND rev=? AND $where",[input('reply',0,8000),(int)isset($_POST['closed']),$ref,input('rev')]);
    if($changed->rowCount()!==1)conflict();
    saved(['page'=>max(1,(int)($_GET['page']??1))]);
}
if($op==='purge-traffic' && $tab===1){
    requirePassword();query('DELETE FROM wc9_visits');saved();
}
if(!in_array($tab,[2,3,4,5,8,9,10,11,12],true))fail(400,'Invalid action');
if($op==='route' && $tab===12)requirePassword();
checkRevision($revision);
// Serialize concurrent edits across the catalog and its settings (including new IDs).
$db->beginTransaction();
if(query('UPDATE wc9_settings SET rev=rev+1 WHERE id=1 AND rev=?',[$revision])->rowCount()!==1)conflict();
$l=$contentLang;
if(in_array($tab,[2,3,4],true)&&$itemId!==null){
    $new=$itemId===-1;
    $id=$new?max(array_keys($rows))+1:$itemId;
    $r=$rows[$id]??['id'=>$id,'title_en'=>'','body_en'=>'','title_fa'=>'','body_fa'=>'','price'=>0,'meta'=>['type'=>$tab]];
    if($op==='item'){
        $r['title_'.$l]=input('title',1,360);
        $r['body_'.$l]=input('body',1,48000);
        if($tab!==2 && $id!==0){
            $price=digits(input('price',1,32));
            if(!preg_match('/^[1-9][0-9]{0,10}$/D',$price))fail(422,t('قیمت مثبت را بدون جداکننده وارد کنید.','Enter a positive price without separators.'));
            $r['price']=(int)$price;
        }
        $category=input('category',0,160);
        if($category!==''&&!in_array($category,$prefs[$l]['categories'],true))conflict();
        $r['meta'][$l]=['live'=>isset($_POST['live']),'category'=>$category,'image'=>mediaPath('image'),'video'=>mediaPath('video'),'alt'=>input('alt',0,500),'seo'=>input('seo',0,360),'description'=>input('description',0,1200),'subtitle'=>$tab===2?'':input('subtitle',0,260)];
        if($tab===3){
            $topics=array_values(array_filter(array_map('trim',preg_split('/\R/u',input('topics',0,4000))),static fn($s)=>$s!==''));
            if(count($topics)>100)fail(422,t('حداکثر ۱۰۰ سرفصل وارد کنید.','Enter at most 100 topics.'));
            $r['meta'][$l]['topics']=$topics;
        }
        if(strlen(encode($r['meta']))>65000)fail(422,t('اطلاعات تکمیلی بیش از حد طولانی است.','Metadata is too long.'));
    }elseif(!$new && in_array($op,['trash','restore'],true)){
        $r['meta']['trash']=$op==='trash';
    }else fail(400,'Invalid action');
    $values=[$r['price'],$r['title_fa'],$r['body_fa'],$r['title_en'],$r['body_en'],encode($r['meta']),$id];
    query($new?'INSERT INTO wc9_catalog(price,title_fa,body_fa,title_en,body_en,meta,id) VALUES(?,?,?,?,?,?,?)':'UPDATE wc9_catalog SET price=?,title_fa=?,body_fa=?,title_en=?,body_en=?,meta=?,rev=rev+1 WHERE id=?',$values);
}elseif($op==='categories' && $tab===5){
    $cats=array_values(array_unique(array_filter(array_map('trim',preg_split('/\R/u',input('categories',0,6000))),static fn($s)=>$s!=='')));
    foreach($cats as $cat)if(strlen($cat)>160)fail(422,t('عنوان دسته طولانی است.','Category name too long.'));
    foreach($rows as $r){
        $key=$r['meta'][$l]['category']??'';
        if($key!==''&&!in_array($key,$cats,true))fail(422,t('ابتدا دستهٔ مطالب مرتبط را تغییر دهید: ','Reassign items before removing: ').$key);
    }
    $prefs[$l]['categories']=$cats;
}elseif($op==='sms' && $tab===8){
    $id=input('sms');if(!isset($sms[$id]))fail(422,'Invalid provider');
    $prefs['sms']=(int)$id;
}elseif($op==='payments' && $tab===9){
    $prefs['pay']=[];
    foreach(array_keys($payments) as $id)if(isset($_POST['payment'.$id]))$prefs['pay'][]=$id;
}elseif($op==='seo' && $tab===10){
    $prefs[$l]['description']=input('description',1,1200);
    query("UPDATE wc9_catalog SET title_$l=?,rev=rev+1 WHERE id=9",[input('title',1,360)]);
}elseif($op==='home' && $tab===11){
    $values=[];
    foreach(array_keys($home) as $k)$values[$k]=input($k,1,in_array($k,['bio','intro'],true)?3000:360);
    query("UPDATE wc9_catalog SET title_$l=?,body_$l=?,rev=rev+1 WHERE id=8",[$values['name'],$values['intro']]);
    query("UPDATE wc9_catalog SET body_$l=?,rev=rev+1 WHERE id=9",[$values['role']]);
    unset($values['name'],$values['intro'],$values['role']);
    $prefs[$l]['home']=$values;
}elseif($op==='maintenance' && $tab===11){
    $prefs['maintenance']=isset($_POST['maintenance']);
}elseif($op==='route' && $tab===12){
    $route=input('route',0,64);
    if($route!==''&&!preg_match('/^[A-Za-z0-9_-]{4,64}$/D',$route))fail(422,t('مسیر باید ۴ تا ۶۴ حرف لاتین، عدد، خط تیره یا زیرخط باشد.','Use 4–64 letters (A–Z), digits, hyphens or underscores.'));
    $prefs['route']=$route;
}else fail(400,'Invalid action');
query('UPDATE wc9_settings SET prefs=? WHERE id=1',[encode($prefs)]);
$db->commit();saved();
