<?php
header('Content-Type: application/json');
header('Cache-Control: public, max-age=86400');
$m=json_decode(@file_get_contents(__DIR__.'/charts/grid.json')?:'null',true);
$f=@fopen(__DIR__.'/charts/grid.bin','rb');
if(!$m||!$f){http_response_code(503);echo '[]';exit;}
$v=[];foreach(['w','s','e','n'] as $k){$v[$k]=filter_input(INPUT_GET,$k,FILTER_VALIDATE_FLOAT);if(!is_numeric($v[$k])){http_response_code(400);echo '[]';exit;}}
$c=max(2,min(20,(int)($_GET['c']??12)));$r=max(2,min(16,(int)($_GET['r']??8)));$out=[];
for($j=0;$j<$r;$j++)for($i=0;$i<$c;$i++){$lon=$v['w']+($i+.5)*($v['e']-$v['w'])/$c;$lat=$v['n']-($j+.5)*($v['n']-$v['s'])/$r;$x=(int)floor(($lon-$m['west'])/$m['dx']);$y=(int)floor(($m['north']-$lat)/$m['dy']);$d=null;if($x>=0&&$y>=0&&$x<$m['width']&&$y<$m['height']){fseek($f,4*($y*$m['width']+$x));$b=fread($f,4);if(strlen($b)===4){$z=unpack('g',$b)[1];if(is_finite($z)&&$z<0)$d=round(-$z);}}$out[]=[$lat,$lon,$d];}fclose($f);echo json_encode($out);
