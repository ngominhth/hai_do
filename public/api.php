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
if(in_array($a,['nav-save','nav-list'],true)){
$db->exec("CREATE TABLE IF NOT EXISTS nav_trips(id BIGINT AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,started VARCHAR(32) NOT NULL,ended VARCHAR(32) NOT NULL,payload JSON NOT NULL,point_count INT NOT NULL, UNIQUE KEY trip_user_start(user_id,started))");
if($a==='nav-list'&&$_SERVER['REQUEST_METHOD']==='GET'){$q=$db->prepare('SELECT started,ended,point_count AS count FROM nav_trips WHERE user_id=? ORDER BY id DESC LIMIT 30');$q->execute([$uid]);out($q->fetchAll(PDO::FETCH_ASSOC));}
if($a==='nav-save'&&$_SERVER['REQUEST_METHOD']==='POST'){$p=$b['points']??null;$r=$b['route']??null;$st=$b['started']??'';$en=$b['ended']??'';if(!is_array($p)||count($p)>20000||!is_array($r)||count($r)>10000||!is_string($st)||!is_string($en)||strlen($st)>32||strlen($en)>32||!strtotime($st)||!strtotime($en)||strtotime($en)<strtotime($st))out(['error'=>'Chuyến không hợp lệ'],400);foreach(array_merge($p,$r) as $v){if(!is_array($v)||!isset($v[0],$v[1])||!is_numeric($v[0])||!is_numeric($v[1])||abs($v[0])>90||abs($v[1])>180)out(['error'=>'Tọa độ không hợp lệ'],400);}$payload=json_encode(['points'=>$p,'route'=>$r]);if(strlen($payload)>2000000)out(['error'=>'Chuyến quá lớn'],400);$q=$db->prepare('INSERT INTO nav_trips(user_id,started,ended,payload,point_count) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE ended=VALUES(ended),payload=VALUES(payload),point_count=VALUES(point_count)');$q->execute([$uid,$st,$en,$payload,count($p)]);out(['ok'=>true]);}out(['error'=>'Method'],405);}
if($a==='points'&&$_SERVER['REQUEST_METHOD']==='POST'){$lat=$b['lat']??null;$lon=$b['lon']??null;$name=trim($b['name']??'');if(!is_numeric($lat)||!is_numeric($lon)||abs($lat)>90||abs($lon)>180||!$name||strlen($name)>120)out(['error'=>'Tọa độ hoặc tên không hợp lệ'],400);$q=$db->prepare('INSERT INTO points(user_id,name,lat,lon) VALUES(?,?,?,?)');$q->execute([$uid,$name,$lat,$lon]);out(['ok'=>true]);}
if($a==='delete'&&$_SERVER['REQUEST_METHOD']==='POST'){$q=$db->prepare('DELETE FROM points WHERE id=? AND user_id=?');$q->execute([$b['id']??0,$uid]);out(['ok'=>true]);}
if($a==='points'){$q=$db->prepare('SELECT id,name,lat,lon FROM points WHERE user_id=?');$q->execute([$uid]);out($q->fetchAll(PDO::FETCH_ASSOC));}out(['error'=>'Không tìm thấy'],404);
}catch(Throwable $e){error_log($e->getMessage());out(['error'=>'Lỗi máy chủ hoặc dữ liệu trùng'],500);}
