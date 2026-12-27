<?php
declare(strict_types=1);
function excerpt(string $body):string {
    $line=preg_replace('/\s+/u',' ',trim($body));
    return preg_match('/^(.{157}).{4}/u',$line,$matches)?$matches[1].'…':$line;
}
function amount(int $price):string {
    global $en;
    if(!$price)return $en?'Free':'رایگان';
    $v=number_format($price);
    return $en?$v.' toman':strtr($v,['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹',','=>'٬']).' تومان';
}
function cover(array $m,bool $lazy=true):string {
    if(empty($m['image']))return '';
    return '<img '.($lazy?'loading="lazy" ':'').'decoding="async" src="'.esc($m['image']).'" alt="'.esc($m['alt']??'').'">';
}
function itemBody(array $r):string {
    global $lang,$en;
    $m=$r['meta'][$lang]??[];
    $id=(int)$r['id'];
    $tags=array_filter([$m['category']??'',$m['subtitle']??'']);
    if($r['meta']['type']!==2)$tags[]=amount((int)$r['price']);
    $html=cover($m).'<p class="prose">'.esc($r['body_'.$lang]).'</p>';
    if($tags)$html.='<small>'.esc(implode(' · ',$tags)).'</small>';
    if(!empty($m['video']))$html.='<video controls playsinline preload="none" src="'.esc($m['video']).'"></video>';
    $topics=$m['topics']??[];
    if($topics){
        $html.='<b>'.($en?'Syllabus':'سرفصل‌ها').'</b>';
        foreach($topics as $k=>$label)$html.='<span>'.($en?(string)($k+1):strtr((string)($k+1),['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹'])).' · '.esc($label).'</span>';
    }
    if($id===0)$html.='<button class="btn" type="button" data-lesson>'.($en?'Start lesson one':'شروع درس اول').'</button>';
    elseif((int)$r['price']>0)$html.='<button class="btn" type="button" data-add="'.$id.'">'.($en?'Add to cart':'افزودن به سبد خرید').'</button>';
    return $html;
}
function listing(int $type):string {
    global $lang,$en,$rows;
    $html='';$count=0;
    foreach($rows as $id=>$r){
        if($r['meta']['type']!==$type||!published($r,$lang))continue;
        $m=$r['meta'][$lang]??[];
        $url=esc(itemUrl($lang,$id));$title=esc($r['title_'.$lang]);
        $link='<a class="permalink" href="'.$url.'">'.($en?'View page →':'مشاهده صفحه ←').'</a>';
        if($type===2){
            $html.='<details><summary>'.$title.'</summary><div class="itemBody">'.itemBody($r).$link.'</div></details>';
            continue;
        }
        $icon=['</>','JS','Py','UI','{ }','Git'][$id]??($type===3?'</>':'WC');
        $color=['#65f3db','#ffb849','#a598ff'][$count++%3];
        $art=cover($m)?:'<span>'.esc($icon).'</span><i>WC / '.sprintf('%02d',$id+1).'</i>';
        $subtitle=($m['subtitle']??'')?:($m['category']??'');
        $html.='<a href="'.$url.'" class="card" data-item="'.$id.'" style="--t:'.$color.'"><div class="art">'.$art.'</div><h3>'.$title.'</h3><p>'.esc($subtitle).'</p><strong>'.amount((int)$r['price']).'<span>'.($en?'→':'←').'</span></strong></a>';
        $html.='<template id="detail-'.$id.'">'.itemBody($r).$link.'</template>';
    }
    return $html?:'<p>'.($en?'Nothing published yet.':'هنوز محتوایی منتشر نشده است.').'</p>';
}
