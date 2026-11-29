<?php
define('DB_PASS','test-only-password');define('DB_NAME','test-only-db');
require __DIR__.'/../inc/ai_assistant.php';
function check_ai(bool $ok,string $label): void {if(!$ok)throw new RuntimeException($label);echo "PASS: $label\n";}
$key='sk-test-not-a-real-key';$cipher=ai_encrypt($key);
check_ai($cipher!==$key && ai_decrypt($cipher)===$key,'API key encryption round trip');
$raw=base64_decode($cipher);$raw[15]=chr(ord($raw[15])^1);
check_ai(ai_decrypt(base64_encode($raw))==='','Tampered ciphertext rejected');
check_ai(ai_decrypt('invalid')==='','Invalid ciphertext rejected');
check_ai(ai_page_text('[{"text":"<b>Di sản</b>","caption":"Tân Trào","url":"ignored"}]')==="Di sản\nTân Trào",'Learning blocks extracted');
check_ai(ai_page_text('<p>Học liệu</p>')==='Học liệu','Legacy text extracted');
