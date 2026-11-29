<?php
// Prefer the curated local dataset; fall back to the original public source.
header('Content-Type: application/geo+json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
$local=__DIR__.'/data/communes.geojson';
if(is_readable($local)){readfile($local);exit;}
$url='https://onecms.1cdn.vn/assets/bando/TuyenQuang/data/mahoa_xa.json';
$raw=false;
if(function_exists('curl_init')){
 $c=curl_init($url);curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>25,CURLOPT_FOLLOWLOCATION=>false]);$raw=curl_exec($c);$code=curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);if($code!==200)$raw=false;
}else{$raw=@file_get_contents($url,false,stream_context_create(['http'=>['timeout'=>25,'follow_location'=>0]]));}
$wrapper=is_string($raw)?json_decode($raw,true):null;
$decoded=base64_decode($wrapper['file']['data']??'',true);
$data=$decoded!==false?json_decode($decoded,true):null;
if(($data['type']??'')!=='FeatureCollection'||count($data['features']??[])!==124){http_response_code(503);echo '{"error":"Administrative data unavailable"}';exit;}
foreach($data['features'] as $f){if(!in_array($f['geometry']['type']??'', ['Polygon','MultiPolygon'],true)){http_response_code(503);echo '{"error":"Invalid geometry"}';exit;}}
header('Cache-Control: public, max-age=3600');
echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
