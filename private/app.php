<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header(defined('MANAGEMENT')?'Referrer-Policy: no-referrer':'Referrer-Policy: same-origin');
header('X-Frame-Options: DENY');
header("Permissions-Policy: camera=(), microphone=(), geolocation=()");
$mediaHosts=[];
function mediaHosts(array $hosts):array {
    return array_values(array_filter($hosts,static fn($host)=>is_string($host)&&preg_match('/^https:\/\/[a-z0-9.-]+$/D',$host)));
}
function fail(int $status, string $message): never {
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    exit($message);
}
set_exception_handler(function(Throwable $error){
    error_log('Webcodex: '.get_class($error).' '.$error->getCode().' at '.basename($error->getFile()).':'.$error->getLine());
    fail(503,'Service unavailable. Check server configuration.');
});
if(!in_array($_SERVER['REQUEST_METHOD']??'',['GET','HEAD','POST'],true)){
    header('Allow: GET, HEAD, POST');fail(405,'Method not allowed.');
}
if (!is_file(__DIR__.'/config.php')) fail(503,'Configuration required.');
$config=require __DIR__.'/config.php';
$mediaHosts=mediaHosts($config['media_origins']??[]);
$mediaPolicy=implode(' ',$mediaHosts);
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: $mediaPolicy; media-src 'self' $mediaPolicy; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'; object-src 'none'");
$local=($config['local']??false)===true && in_array($_SERVER['REMOTE_ADDR'],['127.0.0.1','::1'],true);
if (!$local && (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS']==='off')) fail(403,'HTTPS required');
if (!$local) header('Strict-Transport-Security: max-age=2592000');
date_default_timezone_set('Asia/Tehran');
ini_set('session.use_strict_mode','1');
ini_set('session.use_only_cookies','1');
ini_set('session.gc_maxlifetime','1800');
session_name(defined('MANAGEMENT')?'WCDESK91':'WCSITE91');
session_set_cookie_params(['secure'=>!$local,'httponly'=>true,'samesite'=>'Lax','path'=>'/']);
session_cache_limiter('');
if(!session_start())fail(503,'Session unavailable.');
$csrf=$_SESSION['csrf']??=bin2hex(random_bytes(32));
function input(string $key,int $min=1,int $max=180): string {
    $v=$_POST[$key]??null;
    if (!is_string($v) || !preg_match('//u',$v) || str_contains($v,"\0")) fail(422,'Invalid input');
    $v=trim($v);
    if (strlen($v)<$min || strlen($v)>$max) fail(422,'Invalid length: '.$key);
    // HTML form submissions use CRLF, but textarea values and the JSON UI use LF.
    // Keep multiline messages consistent across the desk, tracking page and export.
    return str_replace(["\r\n", "\r"], "\n", $v);
}
$post=$_SERVER['REQUEST_METHOD']==='POST';
if ($post && (!is_string($_POST['csrf']??null) || !hash_equals($csrf,$_POST['csrf']))) fail(403,'Expired form. Reload. / صفحه را تازه کنید.');
function esc(string $v):string{return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function redirect(string $url):never{header('Location: '.$url,true,303);exit;}
$db=new PDO($config['dsn'],$config['user'],$config['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
$mysql=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql';
if (!$mysql) $db->exec('PRAGMA busy_timeout=5000');
function query(string $sql,array $args=[]):PDOStatement{
    global $db;
    $s=$db->prepare($sql);$s->execute($args);return $s;
}
function install():void{
    global $db,$mysql;
    $suffix=$mysql?' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4':'';
    foreach ([
        'admins'=>'id INT PRIMARY KEY, mobile VARCHAR(11) NOT NULL, digest VARCHAR(255) NOT NULL',
        'settings'=>'id INT PRIMARY KEY, rev INT NOT NULL, prefs MEDIUMTEXT NOT NULL',
        'visits'=>'visit_day INT NOT NULL, visitor CHAR(32) NOT NULL, hits INT NOT NULL, last_seen BIGINT NOT NULL, address VARCHAR(45) NOT NULL, country VARCHAR(2) NOT NULL, platform VARCHAR(16) NOT NULL, PRIMARY KEY(visit_day,visitor)',
        'catalog'=>'id INT PRIMARY KEY, price BIGINT NOT NULL, title_fa TEXT NOT NULL, body_fa TEXT NOT NULL, title_en TEXT NOT NULL, body_en TEXT NOT NULL, meta TEXT NOT NULL, rev INT NOT NULL DEFAULT 1',
        'requests'=>'ref VARCHAR(32) PRIMARY KEY, owner CHAR(32) NOT NULL, request_key CHAR(64) NOT NULL UNIQUE, signature CHAR(64) NOT NULL, kind VARCHAR(15) NOT NULL, email VARCHAR(254) NOT NULL, details TEXT NOT NULL, total BIGINT NOT NULL, created BIGINT NOT NULL, closed INT NOT NULL DEFAULT 0, reply TEXT NOT NULL, rev INT NOT NULL DEFAULT 1',
        'limits'=>'bucket VARCHAR(100) PRIMARY KEY, hits INT NOT NULL, expires BIGINT NOT NULL'
    ] as $table=>$cols) $db->exec("CREATE TABLE IF NOT EXISTS wc9_$table ($cols)$suffix");
}
function throttle(string $group,int $limit):void{
    global $mysql;
    $slot=intdiv(time(),600);
    $key=$group.$slot.hash('sha256',$_SERVER['REMOTE_ADDR']);
    query('DELETE FROM wc9_limits WHERE expires < ?',[time()]);
    query('INSERT INTO wc9_limits(bucket,hits,expires) VALUES (?,1,?) '.($mysql?'ON DUPLICATE KEY UPDATE hits=hits+1':'ON CONFLICT(bucket) DO UPDATE SET hits=hits+1'),[$key,($slot+1)*600]);
    if(query('SELECT hits FROM wc9_limits WHERE bucket=?',[$key])->fetchColumn()>$limit)fail(429,'Please try again later.');
}
function catalog():array{
    $rows=[];
    foreach(query('SELECT * FROM wc9_catalog ORDER BY id') as $row){
        $row['meta']=json_decode($row['meta'],true,flags:JSON_THROW_ON_ERROR);
        $rows[(int)$row['id']]=$row;
    }
    return $rows;
}
