<?php
require_once __DIR__.'/digital_lessons.php';

function gddp_map_places(): array {
    $root = dirname(__DIR__);
    $file = $root.'/data/map-places.json';
    if (!is_file($file)) $file = $root.'/public/data/map-places.json';
    $data = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
    $overrides = [];
    try {
        $query = db()->query("SELECT `key`, `value` FROM settings WHERE `key` LIKE 'map.lesson-links.%'");
        $overrides = $query->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (PDOException $ex) {
        if ($ex->getCode() !== '42S02') throw $ex;
    }
    foreach ($data['places'] as &$place) {
        $saved = $overrides['map.lesson-links.'.$place['id']] ?? null;
        $lessonKeys = $saved === null ? null : json_decode($saved, true);
        $place['lessons'] = array_values(array_filter(
            is_array($lessonKeys) ? $lessonKeys : ($place['lessons'] ?? []),
            fn($key) => is_string($key) && digital_lesson($key) !== null
        ));
    }
    unset($place);
    return $data;
}
