<?php
function civil_catalog(): array {static $data;$base=is_dir(dirname(__DIR__).'/tham-khao')?dirname(__DIR__):dirname(__DIR__).'/public';return $data??=json_decode(file_get_contents($base.'/tham-khao/nep-song-van-minh/catalog.json'),true,512,JSON_THROW_ON_ERROR);}

function civil_directory_items(array $catalog): array {
    // Keep archived materials available at their direct URLs.
    $archivedIds = ['975', '977', '1208'];
    return array_values(array_filter($catalog['items'], static fn($item) =>
        $item['group'] !== 'hanh-dong' && !in_array($item['id'], $archivedIds, true)
    ));
}
