<?php
declare(strict_types=1);
// Same SVG dimensions, fills and layout as the v8 reference, from real series only.
function plot(int $id,array $values,?array $sessions=null):void {
    $max=max(1,max($values));
    $points=function(array $items)use($max):string{
        $line=[];
        foreach(array_values($items) as $i=>$v)$line[]=round($i*220/(count($items)-1),2).','.round(40-34*$v/$max,2);
        return implode(' ',$line);
    };
    $p=$points($values);$big=$sessions!==null;
    ?>
    <svg class="plot" viewBox="0 0 220 <?=$big?72:42?>" aria-hidden="true"><defs><linearGradient id="g<?=$id?>" x2="0" y2="1"><stop stop-color="#10bf85" stop-opacity=".36"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient></defs><g transform="scale(1 <?=$big?1.7:1?>)"><path d="M0 10h220M0 20h220M0 30h220M0 40h220" stroke="#daefe7" stroke-width=".35"/><polygon fill="url(#g<?=$id?>)" points="0,40 <?=$p?> 220,40"/><polyline fill="none" stroke="#008962" stroke-width="1" points="<?=$p?>"/>
    <?php if($big):?><polyline fill="none" stroke="#71d6bc" stroke-width=".8" points="<?=$points($sessions)?>"/><?php endif?></g></svg>
    <?php
}
$since=strtotime('-29 days midnight');$from=(int)date('Ymd',$since);
$zero=[];
for($i=0;$i<30;$i++)$zero[(int)date('Ymd',strtotime("+$i days",$since))]=0;
$series=[$zero,$zero,$zero,$zero];
foreach(query('SELECT visit_day, SUM(hits) AS views,COUNT(*) AS sessions FROM wc9_visits WHERE visit_day>=? GROUP BY visit_day',[$from]) as $r){
    $series[0][$r['visit_day']]=(int)$r['views'];$series[1][$r['visit_day']]=(int)$r['sessions'];
}
foreach(query("SELECT created,total FROM wc9_requests WHERE created>=? AND kind='order'",[$since]) as $r){
    $d=(int)date('Ymd',(int)$r['created']);$series[2][$d]++;$series[3][$d]+=(int)$r['total'];
}
$totals=array_map('array_sum',$series);
$totals[1]=(int)query('SELECT COUNT(DISTINCT visitor) FROM wc9_visits WHERE visit_day>=?',[$from])->fetchColumn();
$metrics=[t('بازدید صفحه'),t('نشست‌های یکتا','Unique sessions'),t('درخواست خرید','Order requests'),t('درخواست‌ها · تومان','Requested · toman')];
$recent=query('SELECT platform, address, country,hits,last_seen FROM wc9_visits WHERE visit_day>=? ORDER BY last_seen DESC LIMIT '.($tab?30:3),[$from])->fetchAll();
$countries=query("SELECT country,SUM(hits) AS views FROM wc9_visits WHERE visit_day>=? AND country<>'' GROUP BY country ORDER BY views DESC LIMIT ".($tab?20:3),[$from])->fetchAll();
?>
<div class="hero7"><span class="tag7"><?=t('● وب‌کدکس')?> &nbsp; / &nbsp; <?=$tabs[$tab]?></span><div class="title7"><?=$tab?t('رفتار بازدیدکنندگان'):t('میثم جان، خوش برگشتی')?></div><?=t('گزارش واقعی · مبالغ درخواست‌ها، نه فروش قطعی','Live data · Requested amounts, not paid sales')?></div>
<div class="flex"><b><?=t('خلاصه عملکرد · ۳۰ روز اخیر','Overview · Last 30 days')?></b><span class="mut"><?=esc(parse_url(siteUrl(),PHP_URL_HOST)?:'Webcodex')?></span></div>
<div class="cols"><?php foreach($metrics as $j=>$metric):?><div class="box7"><div class="flex"><?=$metric?><span class="icon7"><?=icon([1,7,6,9][$j])?></span></div><div class="title7"><?=num((int)$totals[$j])?></div><?php plot($j,$series[$j]);?></div><?php endforeach?></div>
<div class="cols pair"><div class="box7"><div class="flex"><b><?=t('روند بازدید سایت')?></b><span class="mut"><?=t('● بازدید')?> &nbsp; <?=t('◯ نشست','◯ Sessions')?></span></div><br><?php plot(4,$series[0],$series[1]);?><div class="flex mut" dir="ltr"><span data-time="<?=$since?>"></span><span data-time="<?=time()?>"></span></div></div><div class="box7"><b><?=t('دسترسی سریع')?></b><div class="quick"><?php foreach([2,4,6,10] as $j):?><button data-href="<?=esc(url(['tab'=>$j]))?>"><?=icon($j).$tabs[$j]?></button><?php endforeach?></div></div></div>
<div class="cols pair"><div class="box7"><b><?=t('آخرین بازدیدها','Recent visits')?></b>
<?php foreach($recent as $visit):?><div class="line7 flex"><span><bdi><?=esc($visit['platform'])?></bdi> · <span data-time="<?=$visit['last_seen']?>" data-clock></span> · <?=num((int)$visit['hits']).' '.t('بازدید','views')?></span><span class="mut" dir="ltr"><?=esc($visit['address'])?></span></div><?php endforeach?>
<?php if(!$recent):?><div class="mut"><?=t('بازدید ثبت نشده است.','No visits recorded.')?></div><?php endif?></div>
<div class="box7"><b><?=t('موقعیت تقریبی بازدیدکنندگان')?></b>
<?php foreach($countries as $country):$percent=round(100*$country['views']/max(1,$totals[0]));?><div class="flex line7"><span data-country="<?=esc($country['country'])?>"><?=esc($country['country'])?></span><meter max="100" value="<?=$percent?>"></meter><?=num((int)$percent).t('٪')?></div><?php endforeach?>
<?php if(!$countries):?><div class="line7 mut"><?=t('کشوری گزارش نشده است. برای تشخیص کشور، GeoIP هاست باید فعال باشد.','No location reported. Country detection requires GeoIP on the host.')?></div><?php endif?></div></div>
<?php if($tab===1):?><div class="box7"><b><?=t('گزارش روزانه · ساعت تهران','Day by day · Tehran time')?></b><div class="mut"><?=t('هر مرورگر با نشست جدید دوباره شمارش می‌شود. آمار ممکن است شامل ربات‌ها باشد.','Each new browser session counts separately. Traffic may include bots.')?></div>
<?php foreach(array_reverse(array_keys($zero)) as $day):?><div class="line7 flex"><span data-time="<?=strtotime((string)$day)?>"></span><?php foreach($series as $i=>$data):?><span><?=$metrics[$i]?>: <?=num($data[$day])?></span><?php endforeach?></div><?php endforeach?>
<form method="post" data-confirm="<?=t('تمام آمار بازدید پاک شود؟','Delete all traffic data?')?>"><?php token();?><label><?=t('رمز فعلی','Current password')?><input type="password" name="current" autocomplete="current-password" required></label><button name="op" value="purge-traffic"><?=t('حذف آمار بازدید','Clear traffic data')?></button></form></div><?php endif?>
