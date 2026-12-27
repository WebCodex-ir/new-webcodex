<?php
declare(strict_types=1);
function beginForm(string $op,?int $rev=null):void {
    global $revision;
    echo '<form method="post">';token();
    echo '<input type="hidden" name="rev" value="'.($rev??$revision).'"><input type="hidden" name="op" value="'.$op.'">';
}
function submit(?string $label=null):void {
    echo '<button class="go">'.($label??t('ذخیره تغییرات','Save changes')).'</button></form>';
}
function field(string $name,string $label,string $value='',bool $area=false,bool $required=false,string $dir='auto'):void {
    $attrs=' name="'.$name.'" dir="'.$dir.'"'.($required?' required':'');
    echo '<label>'.$label.($area?'<textarea'.$attrs.'>'.esc($value).'</textarea>':'<input'.$attrs.' value="'.esc($value).'">').'</label>';
}
function check(string $key,string $label,bool $checked):void {
    echo '<label><input type="checkbox" name="'.$key.'"'.($checked?' checked':'').'> '.$label.'</label>';
}
function jump(array $params,string $label,string $cls=''):void {
    global $ctx;
    echo '<button type="button" class="'.$cls.'" data-href="'.esc(url($params+$ctx)).'">'.$label.'</button>';
}
function currentPass():void {
    echo '<label>'.t('رمز فعلی مدیر','Current admin password').'<input name="current" autocomplete="current-password" type="password" dir="ltr" required></label>';
}
$l=$contentLang;
$other=$l==='fa'?'en':'fa';
$localPrefs=$prefs[$l];
?>
<div class="box7"><div class="title7"><?=$tabs[$tab]?></div>
<?php if(in_array($tab,[2,3,4,5,10,11],true)):?>
<div class="notice flex"><b><?=t('زبان محتوا','Editing language')?> · <?=$l==='fa'?'فارسی':'English'?></b><?php jump(['content'=>$other]+($itemId===null?[]:['id'=>$itemId]),$l==='fa'?'English':'فارسی')?></div>
<?php endif;?>
<?php if(in_array($tab,[2,3,4],true)):
if($itemId===null):
    jump(['id'=>-1],t('افزودن مطلب جدید','Add new item'),'go');
    foreach($rows as $id=>$r):
        if($r['meta']['type']!==$tab)continue;
        $trash=!empty($r['meta']['trash']);
        $live=published($r,$l);
        $status=$trash?t('سطل زباله','Trash'):($live?t('منتشر شده','Published'):t('پیش‌نویس','Draft'));
        ?>
        <div class="line7 flex"><div><b dir="auto"><?=esc($r['title_'.$l]?:$r['title_'.$other])?></b> <span class="tag7"><?=$status?></span></div><div class="flex">
        <?php if(!$trash):if($live):?><a href="./<?=esc(itemUrl($l,$id))?>" target="_blank" rel="noopener"><?=t('نمایش','View')?></a><?php endif;jump(['id'=>$id],t('ویرایش ←','Edit →'));endif;?>
        <form method="post" action="<?=esc(url($ctx+['id'=>$id]))?>" <?=$trash?'':'data-confirm="'.t('هر دو زبان به سطل زباله منتقل شوند؟','Move both translations to trash?').'"'?>><?php token();?><input type="hidden" name="rev" value="<?=$revision?>"><button name="op" value="<?=$trash?'restore':'trash'?>"><?=$trash?t('بازیابی','Restore'):t('انتقال به زباله','Move to trash')?></button></form></div></div>
    <?php endforeach;
else:
    $r=$rows[$itemId]??[];$m=$r['meta'][$l]??[];
    jump([],t('بازگشت به فهرست','Back to list'));
    beginForm('item');
    field('title',t('عنوان','Title'),$r['title_'.$l]??'',false,true);
    ?>
    <label><?=t('دسته‌بندی','Category')?><select name="category"><option value="">—</option><?php foreach($localPrefs['categories'] as $cat):?><option <?=($m['category']??'')===$cat?'selected':''?> value="<?=esc($cat)?>"><?=esc($cat)?></option><?php endforeach?></select></label>
    <?php
    field('body',t('متن و توضیحات','Body and description'),$r['body_'.$l]??'',true,true);
    if($tab!==2){
        field('subtitle',t('زیرعنوان کارت','Card subtitle'),$m['subtitle']??'');
        if($tab===3)field('topics',t('سرفصل‌ها · هر سرفصل در یک خط','Syllabus · One topic per line'),implode("\n",$m['topics']??[]),true);
        if($itemId!==0)field('price',t('قیمت مشترک هر دو زبان · تومان','Price in toman · Shared by both languages'),(string)($r['price']??''),false,true,'ltr');
    }
    ?>
    <div class="notice"><?=t('فایل عمومی را در پوشهٔ media هاست قرار دهید و مسیر آن مثل media/cover.webp یا media/intro.mp4 را وارد کنید. نشانی HTTPS فقط از دامنه‌های مجاز تنظیمات پذیرفته می‌شود.','Upload public files to media on your host, then enter a path such as media/cover.webp or media/intro.mp4. HTTPS links must use an approved origin.')?></div>
    <?php
    field('image',t('مسیر تصویر','Image URL'),$m['image']??'',false,false,'ltr');
    field('alt',t('متن جایگزین تصویر','Image alt text'),$m['alt']??'');
    field('video',t('مسیر ویدیو','Video URL'),$m['video']??'',false,false,'ltr');
    field('seo',t('عنوان سئو','SEO title'),$m['seo']??'');
    field('description',t('توضیحات متا','Meta description'),$m['description']??'',true);
    check('live',t('انتشار در همین زبان','Publish in this language'),$r && published($r,$l));
    submit();
endif;
elseif($tab===5):
    beginForm('categories');
    field('categories',t('هر دسته را در یک خط وارد کنید.','One category per line.'),implode("\n",$localPrefs['categories']),true);
    submit();
elseif(in_array($tab,[6,7,14],true)):
    $contacts=$tab===7;
    $kindFilter=$tab===6?"kind='order'":"kind<>'order'";
    $sql=$contacts?'SELECT email,COUNT(*) AS requests,MAX(created) AS created FROM wc9_requests GROUP BY email':"SELECT ref,kind,email,details,total,created,reply,closed,rev FROM wc9_requests WHERE $kindFilter";
    $page=min(99999,max(1,(int)($_GET['page']??1)));
    $list=query($sql.' ORDER BY created DESC,'.($contacts?'email':'ref').' LIMIT 21 OFFSET '.(($page-1)*20))->fetchAll();
    $kinds=['project'=>t('پروژه','Project'),'support'=>t('پشتیبانی','Support'),'order'=>t('درخواست خرید','Order request')];
    ?>
    <div class="notice"><?=$contacts?t('فهرست ایمیل‌های ثبت‌شده در درخواست‌ها؛ حساب کاربری تأییدشده نیستند.','Guest contacts from requests, not verified accounts.'):t('پاسخ از طریق پیگیری درخواست قابل مشاهده است. ایمیل یا پیامکی ارسال نمی‌شود. بستن درخواست به معنی پرداخت نیست.','Replies appear in request tracking. No email or SMS is sent. Closing does not indicate payment.')?></div>
    <?php if(!$list)echo '<div class="line7">'.t('موردی ثبت نشده است.','No records yet.').'</div>';
    foreach(array_slice($list,0,20) as $entry):?>
    <div class="line7"><div class="flex"><b dir="ltr"><?=esc($entry['email'])?></b><span data-time="<?=$entry['created']?>" data-clock></span>
    <?php if($contacts):?><span class="tag7"><?=num((int)$entry['requests']).' '.t('درخواست','requests')?></span></div></div><?php continue;endif?>
    <span class="tag7"><?=$kinds[$entry['kind']]?> · <?=$entry['closed']?t('بسته','Closed'):t('باز','Open')?></span></div>
    <code dir="ltr"><?=esc($entry['ref'])?></code><div class="message" dir="auto"><?=esc($entry['details'])?></div>
    <?php if($tab===6)echo '<b>'.num((int)$entry['total']).' '.t('تومان').'</b>';
    beginForm('reply',(int)$entry['rev']);?>
    <input type="hidden" name="ref" value="<?=esc($entry['ref'])?>">
    <?php field('reply',t('پاسخ به درخواست','Public reply to requester'),$entry['reply'],true);check('closed',t('بستن درخواست','Close request'),(bool)$entry['closed']);submit();?>
    </div><?php endforeach;
    if($page>1):jump(['page'=>$page-1],t('قبلی','Previous'));endif;
    if(count($list)>20):jump(['page'=>$page+1],t('بعدی','Next'));endif;
elseif($tab===8||$tab===9):?>
    <div class="notice"><?=t('فقط انتخاب سرویس ذخیره می‌شود. ارسال پیامک و پرداخت بانکی هنوز متصل نیستند. هیچ رمز یا کلید محرمانه‌ای اینجا وارد نکنید.','Preferences only. SMS delivery and bank payments are not connected. Do not enter secrets here.')?></div>
    <?php if($tab===8):beginForm('sms');$smsNames=$en?$sms:['کاوه‌نگار','ملی پیامک','SMS.ir','فراز پیامک','مدیانا','IPPanel','اختصاصی'];?>
    <label><?=t('سرویس پیامک','SMS service')?><select name="sms"><?php foreach($smsNames as $i=>$name):?><option value="<?=$i?>" <?=$prefs['sms']===$i?'selected':''?>><?=$name?></option><?php endforeach?></select></label>
    <?php else:beginForm('payments');foreach(($en?$payments:['زرین‌پال','درگاه مستقیم بانکی']) as $i=>$payment)check('payment'.$i,$payment,in_array($i,$prefs['pay'],true));endif;submit();
elseif($tab===10):?>
    <div class="notice"><?=!empty($config['indexable'])?t('نمایه‌سازی مجاز است.','Indexing allowed.'):t('نمایه‌سازی از تنظیمات سرور غیرفعال است.','Indexing disabled in server config.')?> · <bdi><?=esc(siteUrl())?></bdi> · <a href="./?sitemap=1" target="_blank" rel="noopener">Sitemap</a></div>
    <?php beginForm('seo');field('title',t('عنوان صفحه اصلی','Homepage title'),$rows[9]['title_'.$l],false,true);field('description',t('توضیحات متای صفحه اصلی','Homepage meta description'),$localPrefs['description']??$home['intro'],true,true);submit();
elseif($tab===11):
    beginForm('home');$j=0;
    foreach($home as $key=>$value)field($key,$homeLabels[$j++],$value,in_array($key,['bio','intro'],true),true);
    submit();echo '<hr>';beginForm('maintenance');check('maintenance',t('حالت تعمیر و نگهداری برای هر دو زبان · توقف سایت عمومی','Maintenance mode · Take both public languages offline'),!empty($prefs['maintenance']));submit(t('ذخیره وضعیت سایت','Save site status'));
elseif($tab===12):?>
    <div class="notice"><?=t('آدرس فعلی را یادداشت کنید. برای بازگشت به مسیر پیش‌فرض، فیلد را خالی بگذارید.','Bookmark the current address. Clear this field to restore the default.')?> <bdi><?=esc(siteUrl().'/'.workspace($route))?></bdi></div>
    <?php beginForm('route');field('route',t('نام مسیر · ۴ تا ۶۴ کاراکتر لاتین، عدد، خط تیره یا زیرخط','Route · 4–64 letters, numbers, hyphens or underscores'),$route,false,false,'ltr');currentPass();submit();echo '<hr>';beginForm('password');currentPass();?>
    <label><?=t('رمز تازه · ۱۴ تا ۷۲ بایت','New password · 14–72 bytes')?><input type="password" name="password" dir="ltr" autocomplete="new-password" required></label>
    <?php submit(t('تغییر رمز و خروج','Change password and sign out'));
endif;?>
</div>
