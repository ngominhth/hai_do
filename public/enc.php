<?php
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
$dir='/var/lib/marine-enc'; $items=[];
foreach(glob($dir.'/*.json') ?: [] as $f){$id=basename($f,'.json'); if(!preg_match('/^[A-Za-z0-9_-]+$/D',$id)||!is_file($dir.'/'.$id.'.geojson'))continue; $m=json_decode(file_get_contents($f),true); if(is_array($m))$items[]=array_merge($m,['id'=>$id]);}
if(isset($_GET['cell'])){$id=$_GET['cell']; if(!is_string($id)||!preg_match('/^[A-Za-z0-9_-]+$/D',$id)||!is_file($dir.'/'.$id.'.geojson')){http_response_code(404);echo '{}';exit;}readfile($dir.'/'.$id.'.geojson');exit;}
echo json_encode(['cells'=>$items,'wms'=>['url'=>getenv('ENC_WMS_URL')?:'','layers'=>getenv('ENC_WMS_LAYERS')?:'','attribution'=>getenv('ENC_WMS_ATTRIBUTION')?:'Licensed ENC service']]);
