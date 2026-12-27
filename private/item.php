<?php
declare(strict_types=1);
$other=$en?'fa':'en';
$home=itemUrl($lang,null).'#'.[2=>'read',3=>'courses',4=>'store'][$r['meta']['type']];
?>
<!doctype html><html lang="<?=$lang?>" dir="<?=$en?'ltr':'rtl'?>"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="<?=$robots?>"><title><?=esc($title)?></title><meta name="description" content="<?=esc($description)?>">
<?=$links?><link rel="stylesheet" href="assets/site.css"></head><body>
<header class="dark"><div class="wrap"><a class="logo" href="<?=esc($home)?>"><img src="assets/2.webp" alt="">web<b>codex</b></a>
<div class="tools"><?php if(published($r,$other)):?><a id="lang8" href="<?=esc(itemUrl($other,$itemId))?>"><?=$en?'فارسی':'EN'?></a><?php endif?>
<button id="basket" aria-label="<?=$en?'Cart':'سبد خرید'?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M2 3h3l3 13h11l3-10H6M10 20h.1M18 20h.1" stroke-linecap="round"/></svg><span>0</span></button></div></div></header>
<main class="itemPage"><h1><?=esc($r['title_'.$lang])?></h1><div class="itemBody"><?=itemBody($r)?></div>
<a class="btn" href="<?=esc($home)?>"><?=$en?'Back to site':'بازگشت به سایت'?></a></main>
<dialog><small>Webcodex</small><h3></h3><p></p><div id="extra"></div><form method="dialog"><button class="btn primary"><?=$en?'Close':'بستن'?></button></form></dialog>
<script type="application/json" id="data9"><?=$data?></script><script src="assets/forms.js"></script></body></html>
