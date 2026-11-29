<?php
// Prefer the curated local dataset; fall back to the original public source.
header('Content-Type: application/geo+json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
$local=__DIR__.'/data/communes.geojson';
if(is_readable($local)){readfile($local);exit;}
$cache=__DIR__.'/data/communes-cache.geojson';
if(is_readable($cache)){readfile($cache);exit;}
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
$codes=[];foreach($data['features'] as $f){$code=(string)($f['properties']['maxa']??'');if($code===''||isset($codes[$code])){http_response_code(503);echo '{"error":"Invalid administrative codes"}';exit;}$codes[$code]=true;}
$out=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
if($out===false){http_response_code(503);exit;}
$tmp=@tempnam(dirname($cache),'communes-');
if($tmp!==false){if(@file_put_contents($tmp,$out,LOCK_EX)===strlen($out)){if(!@rename($tmp,$cache))@unlink($tmp);}else @unlink($tmp);}
echo $out;
