<?php
session_set_cookie_params(['httponly'=>true,'secure'=>true,'samesite'=>'Strict']); session_start();
header('Content-Type: application/json'); header('Cache-Control: no-store');
function out($v,$s=200){http_response_code($s);echo json_encode($v,JSON_UNESCAPED_UNICODE);exit;}
try {
$a=$_GET['a']??''; $b=json_decode(file_get_contents('php://input'),true)??[];
if($a==='config') out(['depth'=>getenv('DEPTH_URL')?:null,'ais'=>getenv('AIS_URL')?:null,'csrf'=>$_SESSION['csrf']??=bin2hex(random_bytes(32))]);
if($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals($_SESSION['csrf']??'invalid',$_SERVER['HTTP_X_CSRF_TOKEN']??''))out(['error'=>'CSRF'],403);
$db=new PDO('mysql:host='.getenv('DB_HOST').';dbname='.getenv('DB_NAME').';charset=utf8mb4',getenv('DB_USER'),getenv('DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
if(in_array($a,['register','login']) && $_SERVER['REQUEST_METHOD']==='POST'){
$email=$b['email']??'';$pw=$b['password']??'';if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($pw)<12||strlen($pw)>72)out(['error'=>'Email hoặc mật khẩu không hợp lệ (12–72 ký tự)'],400);
if($a==='register'){$q=$db->prepare('INSERT INTO users(email,password) VALUES (?,?)');$q->execute([$email,password_hash($pw,PASSWORD_DEFAULT)]);}
$q=$db->prepare('SELECT * FROM users WHERE email=?');$q->execute([$email]);$u=$q->fetch(PDO::FETCH_ASSOC);if(!$u||!password_verify($pw,$u['password']))out(['error'=>'Sai thông tin đăng nhập'],401);session_regenerate_id(true);$_SESSION['uid']=$u['id'];out(['ok'=>true]);}
if(!isset($_SESSION['uid']))out(['error'=>'Cần đăng nhập'],401);$uid=$_SESSION['uid'];
if($a==='logout'&&$_SERVER['REQUEST_METHOD']==='POST'){session_destroy();out(['ok'=>true]);}
if($a==='points'&&$_SERVER['REQUEST_METHOD']==='POST'){$lat=$b['lat']??null;$lon=$b['lon']??null;$name=trim($b['name']??'');if(!is_numeric($lat)||!is_numeric($lon)||abs($lat)>90||abs($lon)>180||!$name||strlen($name)>120)out(['error'=>'Tọa độ hoặc tên không hợp lệ'],400);$q=$db->prepare('INSERT INTO points(user_id,name,lat,lon) VALUES(?,?,?,?)');$q->execute([$uid,$name,$lat,$lon]);out(['ok'=>true]);}
if($a==='delete'&&$_SERVER['REQUEST_METHOD']==='POST'){$q=$db->prepare('DELETE FROM points WHERE id=? AND user_id=?');$q->execute([$b['id']??0,$uid]);out(['ok'=>true]);}
if($a==='points'){$q=$db->prepare('SELECT id,name,lat,lon FROM points WHERE user_id=?');$q->execute([$uid]);out($q->fetchAll(PDO::FETCH_ASSOC));}out(['error'=>'Không tìm thấy'],404);
}catch(Throwable $e){error_log($e->getMessage());out(['error'=>'Lỗi máy chủ hoặc dữ liệu trùng'],500);}
