<?php
header('Content-Type: application/geo+json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=86400, stale-while-revalidate=604800');
if (function_exists('ob_gzhandler') && !ini_get('zlib.output_compression')) {
    ob_start('ob_gzhandler');
}

function read_commune_collection(string $json): ?stdClass
{
    $data = json_decode($json);
    if (($data->type ?? null) !== 'FeatureCollection'
        || !is_array($data->features ?? null) || count($data->features) !== 124) {
        return null;
    }

    $codes = [];
    foreach ($data->features as $feature) {
        $code = $feature->properties->maxa ?? null;
        if (!is_object($feature->properties ?? null)
            || !in_array($feature->geometry->type ?? null, ['Polygon', 'MultiPolygon'], true)
            || (!is_string($code) && !is_int($code)) || (string)$code === '' || isset($codes[$code])) {
            return null;
        }
        $codes[$code] = true;
    }
    return $data;
}

function fetch_original_commune_data(): ?string
{
    $url = 'https://onecms.1cdn.vn/assets/bando/TuyenQuang/data/mahoa_xa.json';
    if (function_exists('curl_init')) {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        $raw = curl_exec($curl);
        $code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        if ($code !== 200) {
            return null;
        }
    } else {
        $raw = @file_get_contents($url, false, stream_context_create([
            'http' => ['timeout' => 25, 'follow_location' => 0],
        ]));
    }
    $wrapper = is_string($raw) ? json_decode($raw, true) : null;
    $decoded = base64_decode($wrapper['file']['data'] ?? '', true);
    return $decoded === false ? null : $decoded;
}

$dataDir = __DIR__.'/data';
$cache = $dataDir.'/communes-cache.geojson';
$data = null;
foreach ([$dataDir.'/communes.geojson', $cache] as $file) {
    $raw = is_readable($file) ? @file_get_contents($file) : false;
    if (is_string($raw) && ($data = read_commune_collection($raw)) !== null) {
        break;
    }
}

if ($data === null) {
    $raw = fetch_original_commune_data();
    if ($raw !== null && ($data = read_commune_collection($raw)) !== null) {
        $tmp = @tempnam($dataDir, 'communes-');
        if ($tmp !== false) {
            if (@file_put_contents($tmp, $raw, LOCK_EX) !== strlen($raw) || !@rename($tmp, $cache)) {
                @unlink($tmp);
            }
        }
    }
}

if ($data === null) {
    header('Cache-Control: no-store');
    http_response_code(503);
    echo '{"error":"Administrative data unavailable"}';
    exit;
}

$statisticsFile = $dataDir.'/commune-statistics-2025.json';
$statisticsJson = is_readable($statisticsFile) ? @file_get_contents($statisticsFile) : false;
$statistics = is_string($statisticsJson) ? json_decode($statisticsJson, true) : null;
$data->statistics = $statistics['source'] ?? null;
$communes = $data->statistics !== null ? ($statistics['communes'] ?? []) : [];
foreach ($data->features as $feature) {
    $properties = $feature->properties;
    $name = trim(($properties->ten_chi_tiet ?? '') ?: ($properties->name ?? ''));
    // The yearbook and the current administrative name differ in this spelling.
    $name = $name === 'Xã Na Hang' ? 'Xã Nà Hang' : $name;
    $row = $communes[$name] ?? null;

    // Missing matches must not fall back to the unverified figures in the boundary file.
    $properties->dan_so = $row['average_population'] ?? null;
    $properties->dien_tich = $row['area_km2'] ?? null;
}

$out = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PRESERVE_ZERO_FRACTION);
if ($out === false) {
    header('Cache-Control: no-store');
    http_response_code(503);
    exit;
}
echo $out;
