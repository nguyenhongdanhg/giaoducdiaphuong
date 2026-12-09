<?php
$root = is_file(__DIR__.'/inc/lesson_speech.php') ? __DIR__ : dirname(__DIR__);
require_once $root.'/config/config.php';
require_once $root.'/inc/digital_lessons.php';
require_once $root.'/inc/ai_assistant.php';
require_once $root.'/inc/lesson_speech.php';

header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
$expected = $_SESSION['lesson_speech_csrf'] ?? '';
$csrf = $_POST['csrf'] ?? null;
if ($expected === '' || !is_string($csrf) || !hash_equals($expected, $csrf)) {
    http_response_code(403);
    exit;
}
session_write_close();
$key = lesson_speech_key();
if ($key === '') { http_response_code(503); exit; }
$lessonKey = $_POST['lesson'] ?? null;
$index = filter_var($_POST['part'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>0]]);
$entry = is_string($lessonKey) && preg_match('/^[a-z0-9-]{1,100}$/D', $lessonKey) ? digital_lesson($lessonKey) : null;
if (!$entry || ($entry['renderer'] ?? '') !== 'structured' || $index === false) { http_response_code(404); exit; }

try {
    $source = gddp_lesson_source($lessonKey);
    $extraData = json_decode((string)file_get_contents($root.'/inc/lessons/extra-reading.json'), true);
    $parts = $source ? lesson_speech_parts(gddp_lesson_public_data($lessonKey, $source), $extraData['items'][$lessonKey] ?? []) : [];
    if (!isset($parts[$index])) { http_response_code(404); exit; }
    $path = lesson_speech_cached(lesson_speech_payload($parts[$index]), lesson_speech_cache_dir(),
        static function (array $payload) use ($key): string {
            if (!ai_guest_reserve() || !ai_reserve((int)ai_settings()['daily_limit'])) return '';
            return lesson_speech_generate($payload, $key);
        });
    header('Content-Type: audio/wav');
    header('Content-Length: '.filesize($path));
    readfile($path);
} catch (Throwable $error) {
    error_log('GDDP lesson speech: '.get_class($error).' '.(int)$error->getCode());
    http_response_code(503);
}
