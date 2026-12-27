<?php
declare(strict_types=1);
// POST only, under the public session lock. Never place the email or reference in a URL.
function receipt(array $value):never {
    global $db;
    $db->commit();
    header('Content-Type: application/json; charset=UTF-8');
    echo encode($value);exit;
}
$kind=input('kind');
$email=input('email',3,254);
if(!filter_var($email,FILTER_VALIDATE_EMAIL))fail(422,'Invalid email');
if($kind==='track'){
    $ref=strtolower(input('ref',32,32));
    if(!preg_match('/^[a-f0-9]{32}$/D',$ref))fail(422,'Invalid reference');
    $request=query('SELECT kind,email,details,total,created,reply,closed FROM wc9_requests WHERE ref=?',[$ref])->fetch();
    if(!$request||!hash_equals(strtolower($request['email']),strtolower($email)))fail(404,'Request not found');
    unset($request['email']);
    foreach(['total','created','closed'] as $k)$request[$k]=(int)$request[$k];
    receipt($request);
}
$nonce=input('nonce',32,32);
if(!preg_match('/^[a-f0-9]{32}$/D',$nonce))fail(422,'Invalid form');
// The receipt and retry key are committed together, even if the connection drops.
$owner=$_SESSION['visitor']??=bin2hex(random_bytes(16));
$requestKey=hash('sha256',$owner.$nonce);
$signature=hash('sha256',encode([$kind,$lang,$email,$_POST['items']??null,$_POST['versions']??null,$_POST['message']??null]));
$retry=query('SELECT ref,total,signature FROM wc9_requests WHERE request_key=?',[$requestKey])->fetch();
if($retry){
    if(!hash_equals($retry['signature'],$signature))fail(409,'Request changed');
    receipt(['ref'=>$retry['ref'],'total'=>(int)$retry['total']]);
}
$total=0;
if($kind==='order'){
    $ids=explode(',',input('items',1,330));
    if(count($ids)>30||count($ids)!==count(array_unique($ids)))fail(422,'Invalid cart');
    $rows=catalog();$versions=[];$lines=[];
    foreach($ids as $id){
        if(!preg_match('/^[1-9][0-9]{0,9}$/D',$id))fail(422,'Invalid item');
        $r=$rows[$id]??null;
        if(!$r||!published($r,$lang)||!in_array($r['meta']['type'],[3,4],true)||$r['price']<=0)fail(409,'Catalog changed');
        $total+=(int)$r['price'];$versions[]=$r['rev'];
        $lines[]='#'.$id.' · '.$r['title_'.$lang].' · '.number_format((int)$r['price']).($en?' toman':' تومان');
    }
    if(input('versions',1,330)!==implode(',',$versions))fail(409,'Catalog changed');
    $details=implode("\n",$lines);
}elseif(in_array($kind,['project','support'],true)){
    $details=input('message',5,8000);
    if(!preg_match('/^.{5,2000}$/usD',$details))fail(422,'Message must contain 5–2000 characters.');
}else fail(422,'Invalid request');
$ref=bin2hex(random_bytes(16));
query('INSERT INTO wc9_requests(ref,owner,request_key,signature,kind,email,details,total,created,reply) VALUES(?,?,?,?,?,?,?,?,?,?)',[$ref,$owner,$requestKey,$signature,$kind,$email,$details,$total,time(),'']);
receipt(['ref'=>$ref,'total'=>$total]);
