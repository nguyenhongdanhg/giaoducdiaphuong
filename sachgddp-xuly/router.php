<?php
// Router tạm để chạy site PHP cục bộ từ thư mục gốc repo:
// mọi file PHP của public/ được phục vụ tại gốc; còn /assets dùng thư mục assets/.
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$root = __DIR__ . '/..';
if (preg_match('#^/assets/#', $uri)) return false; // phục vụ thẳng
if ($uri === '/' || $uri === '/index.php') { require $root . '/public/index.php'; return true; }
$file = $root . '/public' . $uri;
if (preg_match('#\.php$#', $uri) && file_exists($file)) { require $file; return true; }
if (file_exists($root . $uri)) return false; // file tĩnh khác
http_response_code(404);
echo "404";
return true;
