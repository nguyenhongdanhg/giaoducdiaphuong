<?php
require_once dirname(__DIR__).'/inc/lesson_speech.php';

function speech_test(bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException($message);
}

$long = trim(str_repeat('Giữ gìn bản sắc văn hóa Tuyên Quang. ', 190));
$lesson = ['title'=>'Bản, làng, khu phố nơi em ở', 'sections'=>[['blocks'=>[
    ['type'=>'p','text'=>'<p>Đọc Pà Vầy Sủ, Xín Mần.</p>'],
    ['type'=>'question','text'=>'Không đưa câu hỏi vào bài đọc'],
    ['type'=>'P','text'=>$long],
]]]];
$parts = lesson_speech_parts($lesson);
speech_test(count($parts) > 1 && max(array_map('mb_strlen', $parts)) <= 1500, 'Long lessons must be split.');
$flatten = preg_replace('/\s+/u', ' ', implode(' ', $parts));
speech_test($flatten === $lesson['title'].' Đọc Pà Vầy Sủ, Xín Mần. '.$long, 'Text changed during extraction.');
$payload = lesson_speech_payload($parts[0]);
speech_test($payload['store'] === false && $payload['response_format']['mime_type'] === 'audio/wav', 'Wrong audio request.');
speech_test($payload['input'][0]['content'][0]['text'] === $parts[0], 'Payload changed the reading text.');
$pcm = str_repeat("\0", 9600);
$fake = 'RIFF'.pack('V',36+strlen($pcm)).'WAVEfmt '.pack('VvvVVvv',16,1,1,24000,48000,2,16).'data'.pack('V',strlen($pcm)).$pcm;
speech_test(lesson_speech_wav(['steps'=>[['type'=>'model_output','content'=>[['type'=>'audio','data'=>base64_encode($fake)]]]]]) === $fake, 'WAV response parsing failed.');
try {
    lesson_speech_wav(['steps'=>[['type'=>'model_output','content'=>[['type'=>'audio','data'=>'invalid']]]]]);
    throw new LogicException('Invalid waveform accepted.');
} catch (RuntimeException $expected) {}

$dir = sys_get_temp_dir().'/gddp-tts-test-'.bin2hex(random_bytes(6));
mkdir($dir);
$legacyDir = $dir.'/legacy';
mkdir($legacyDir);
try {
    $calls = 0;
    $generator = function () use (&$calls, $fake): string { $calls++; return $fake; };
    $a = lesson_speech_cached($payload, $dir, $generator);
    $b = lesson_speech_cached($payload, $dir, $generator);
    $other = $payload;
    $other['generation_config']['speech_config'][0]['voice'] = 'Kore';
    $c = lesson_speech_cached($other, $dir, $generator);
    speech_test($a === $b && $a !== $c && $calls === 2 && file_get_contents($b) === $fake, 'Cache should reuse identical audio and separate voice settings.');
    $oldPayload = lesson_speech_payload('Một đoạn đã đọc.');
    $oldHash = hash('sha256', json_encode($oldPayload, JSON_THROW_ON_ERROR));
    $old = $legacyDir.'/'.$oldHash.'.wav';
    file_put_contents($old, $fake);
    $moved = lesson_speech_cached($oldPayload, $dir, $generator, $legacyDir);
    unlink($old);
    speech_test($moved !== $old && file_get_contents($moved) === $fake, 'Existing temporary audio must be copied into persistent storage.');
    speech_test(lesson_speech_cached($oldPayload, $dir, $generator, $legacyDir) === $moved && $calls === 2, 'Removing the old temporary file must not invoke Gemini again.');
} finally {
    foreach (glob($legacyDir.'/*') as $file) unlink($file);
    rmdir($legacyDir);
    foreach (glob($dir.'/*') as $file) unlink($file);
    rmdir($dir);
}
echo "PASS: lesson chunking, documented audio payload, WAV validation and cache reuse.\n";
