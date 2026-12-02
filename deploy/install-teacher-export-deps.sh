#!/usr/bin/env bash
# Run before copying the PHP application to the document root.
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/.."
php_cli="${GDDP_DEPLOY_PHP:-$(command -v php || true)}"
if [ ! -x "$php_cli" ]; then
  echo 'Không tìm thấy PHP CLI. Chọn PHP 8.1+ của website qua GDDP_DEPLOY_PHP.' >&2
  exit 1
fi

composer_cli="${GDDP_DEPLOY_COMPOSER:-$(command -v composer || true)}"
if [ -z "$composer_cli" ]; then
  for candidate in /opt/cpanel/composer/bin/composer "${HOME:-}/bin/composer.phar"; do
    if [ -f "$candidate" ]; then
      composer_cli="$candidate"
      break
    fi
  done
fi
if [ ! -f "$composer_cli" ] || [ ! -r "$composer_cli" ]; then
  echo 'Không tìm thấy Composer. Cài Composer của cPanel hoặc đặt GDDP_DEPLOY_COMPOSER tới tệp Composer.' >&2
  exit 1
fi

echo 'Đang kiểm tra PHP cho tính năng tạo và xuất bài học.'
"$php_cli" -r '
if (PHP_VERSION_ID < 80100 || PHP_INT_SIZE < 8) {
    fwrite(STDERR, "Cần PHP 8.1 trở lên, bản 64 bit.\n");
    exit(1);
}
$missing = array_filter(
    ["curl", "dom", "fileinfo", "gd", "iconv", "mbstring", "openssl", "pdo_mysql",
     "simplexml", "xml", "xmlreader", "xmlwriter", "zip", "zlib"],
    static fn ($name) => !extension_loaded($name)
);
if ($missing) {
    fwrite(STDERR, "PHP thiếu extension: ".implode(", ", $missing).".\n");
    exit(1);
}
'
"$php_cli" "$composer_cli" install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-progress
"$php_cli" "$composer_cli" check-platform-reqs --no-dev --no-interaction
"$php_cli" -r '
require "inc/vendor/autoload.php";
foreach ([PhpOffice\PhpWord\PhpWord::class, Dompdf\Dompdf::class,
          PhpOffice\PhpPresentation\PhpPresentation::class] as $dependency) {
    if (!class_exists($dependency)) {
        fwrite(STDERR, "Không mở được thư viện xuất bài: ".$dependency."\n");
        exit(1);
    }
}
'
