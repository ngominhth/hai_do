<?php
header('Content-Type: application/json');header('Cache-Control: no-store');
$lat=filter_input(INPUT_GET,'lat',FILTER_VALIDATE_FLOAT);$lon=filter_input(INPUT_GET,'lon',FILTER_VALIDATE_FLOAT);$depth=null;
$m=json_decode(@file_get_contents(__DIR__.'/charts/grid.json')?:'null',true);
if($m && is_numeric($lat)&&is_numeric($lon)){$x=(int)floor(($lon-$m['west'])/$m['dx']);$y=(int)floor(($m['north']-$lat)/$m['dy']);if($x>=0&&$y>=0&&$x<$m['width']&&$y<$m['height']){$f=@fopen(__DIR__.'/charts/grid.bin','rb');if($f){fseek($f,4*($y*$m['width']+$x));$b=fread($f,4);fclose($f);if(strlen($b)===4){$v=unpack('g',$b)[1];if(is_finite($v)&&$v<0)$depth=-$v;}}}}
echo json_encode(['depth'=>$depth]);
