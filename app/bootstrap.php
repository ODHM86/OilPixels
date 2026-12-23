<?php
declare(strict_types=1);
require_once __DIR__.'/Engineering.php';
require_once __DIR__.'/Advanced.php';
const VERSION='0.1.1-mobile-alpha';
const CONFIG=__DIR__.'/../storage/config.php';
ini_set('display_errors','0');
ini_set('session.use_strict_mode','1');
session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','samesite'=>'Strict','path'=>'/']);
session_start();
header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');header('Referrer-Policy: no-referrer');header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; manifest-src 'self'; worker-src 'self'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
function h(mixed $x):string{return htmlspecialchars((string)$x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function csrf():string{return $_SESSION['csrf']??=bin2hex(random_bytes(32));}
function token():string{return '<input type="hidden" name="csrf" value="'.h(csrf()).'">';}
function checkCsrf():void{if(!hash_equals(csrf(),(string)($_POST['csrf']??'')))throw new DomainException('Invalid request token. Reload the page.');}
function db(array $c):PDO{return new PDO('mysql:host='.$c['host'].';port='.$c['port'].';dbname='.$c['db'].';charset=utf8mb4',$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);}
function q(PDO $pdo,string $sql,array $p=[]):PDOStatement{$s=$pdo->prepare($sql);$s->execute($p);return $s;}
function js(mixed $x):string{return json_encode($x,JSON_THROW_ON_ERROR|JSON_PRESERVE_ZERO_FRACTION);}
function redirect(string $page='dashboard'):never{header('Location: index.php?page='.rawurlencode($page));exit;}
function head(string $title,bool $nav=true):void{
    $current=(string)($_GET['page']??'dashboard');
    $pages=['dashboard'=>'Dashboard','assets'=>'Field & well data','production'=>'Production','models'=>'Engineering','logs'=>'Well logs','runs'=>'Saved runs','references'=>'References'];
    $icons=['dashboard'=>'<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>','assets'=>'<path d="M3 8l9-5 9 5-9 5zM3 12l9 5 9-5M3 16l9 5 9-5"/>','production'=>'<path d="M3 3v18h18M6 16l5-6 4 3 6-8"/>','models'=>'<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 7h8M8 11h2m4 0h2M8 15h2m4 0h2M8 18h2m4 0h2"/>','more'=>'<circle cx="5" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="19" cy="12" r="1.5"/>'];
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="theme-color" content="#111e29"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"><title>'.h($title).' | Oil Pixels</title><link rel="manifest" href="manifest.webmanifest"><link rel="apple-touch-icon" href="assets/icons/apple-touch-icon.png"><link rel="icon" href="assets/icons/icon-192.png"><link rel="stylesheet" href="assets/style.css"><link rel="stylesheet" href="assets/mobile.css"><script defer src="assets/app.js"></script><script defer src="assets/mobile.js"></script></head><body><header><a class="brand" href="index.php">OIL<span>PIXELS</span></a><small>OPEN PETROLEUM ENGINEERING · '.VERSION.'</small><div class="header-tools"><button id="install-app" type="button">Install app</button>';
    if($nav)echo '<form method="post" class="logout">'.token().'<button name="action" value="logout">Sign out</button></form>';
    echo '</div></header><p id="connection-status" class="connection-status" role="status" hidden></p><p id="install-help" class="install-help" hidden>Android: open the browser menu and choose Install app or Add to Home screen. iPhone: in Safari use Share → Add to Home Screen. HTTPS is required for full installation.</p>';
    if($nav){
        echo '<nav class="desktop-nav" aria-label="Main navigation">';foreach($pages as $k=>$v)echo '<a href="index.php?page='.$k.'"'.($current===$k?' aria-current="page"':'').'>'.h($v).'</a>';echo '</nav><nav class="mobile-nav" aria-label="Mobile navigation">';
        foreach(['dashboard'=>'Home','assets'=>'Assets','production'=>'Production','models'=>'Engineering'] as $k=>$v)echo '<a href="index.php?page='.$k.'"'.($current===$k?' aria-current="page"':'').'><svg viewBox="0 0 24 24" aria-hidden="true">'.$icons[$k].'</svg>'.h($v).'</a>';
        echo '<details id="mobile-more"><summary><svg viewBox="0 0 24 24" aria-hidden="true">'.$icons['more'].'</svg>More</summary><div class="more-panel">';foreach(['logs','runs','references'] as $k)echo '<a href="index.php?page='.$k.'"'.($current===$k?' aria-current="page"':'').'>'.h($pages[$k]).'</a>';echo '</div></details></nav>';
    }
    echo '<main><h1>'.h($title).'</h1>';
}
function foot():void{echo '<footer>Research prototype · Not certified for operational decisions · Field units unless marked otherwise.</footer></main></body></html>';}
function formFields(array $defs,array $values=[]):void{echo '<div class="fields">';foreach($defs as $key=>$def){[$label,$default]=$def;$val=$values[$key]??(is_array($default)?array_key_first($default):$default);echo '<label>'.h($label);if(is_array($default)){echo '<select name="'.h($key).'">';foreach($default as $v=>$text)echo '<option value="'.h($v).'"'.((string)$val===(string)$v?' selected':'').'>'.h($text).'</option>';echo '</select>';}else echo '<input required name="'.h($key).'" value="'.h($val).'" '.(is_numeric($default)?'type="number" step="any"':'type="text" maxlength="150"').'>';echo '</label>';}echo '</div>';}
function table(array $rows,int $limit=500):void{if(!$rows){echo '<p class="muted">No records.</p>';return;}echo '<div class="tablewrap"><table><thead><tr>';$keys=array_keys($rows[0]);foreach(array_slice($rows,0,$limit) as $r)$keys=array_values(array_unique(array_merge($keys,array_keys($r))));foreach($keys as $k)echo '<th>'.h($k).'</th>';echo '</tr></thead><tbody>';foreach(array_slice($rows,0,$limit) as $r){echo '<tr>';foreach($keys as $k){$v=$r[$k]??null;echo '<td>'.h(is_float($v)?sprintf('%.8g',$v):(is_array($v)?js($v):($v??'—'))).'</td>';}echo '</tr>';}echo '</tbody></table></div>';}
function chart(array $rows,string $x,array $ys,string $xlabel='',string $ylabel=''):void{echo '<div class="chart" data-chart="'.h(js(['rows'=>$rows,'x'=>$x,'ys'=>$ys,'xlabel'=>$xlabel,'ylabel'=>$ylabel])).'"></div>';}
