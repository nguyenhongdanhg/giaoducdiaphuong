<?php
// Retain the existing public map counter, not a fresh counter in the new host.
header('Content-Type: text/plain; charset=utf-8');
$ctx=stream_context_create(['http'=>['timeout'=>3,'header'=>"User-Agent: GDDP-Map-Integration/1.0\r\n"]]);
$value=@file_get_contents('https://noitruxinman.edu.vn/bandoso/counter.php',false,$ctx);
echo is_string($value)&&preg_match('/^\s*\d+\s*$/D',$value)?trim($value):'—';
