<?php
function civil_catalog(): array {static $data;$base=is_dir(dirname(__DIR__).'/tham-khao')?dirname(__DIR__):dirname(__DIR__).'/public';return $data??=json_decode(file_get_contents($base.'/tham-khao/nep-song-van-minh/catalog.json'),true,512,JSON_THROW_ON_ERROR);}
