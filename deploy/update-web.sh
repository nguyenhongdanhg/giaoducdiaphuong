#!/usr/bin/env bash
# Cập nhật web trên cPanel: chép đủ mọi thư mục code, GIỮ NGUYÊN thông tin database.
# Thông tin database nằm trong config/config.local.php — file này không có trong git
# nên mọi lần cập nhật đều giữ nguyên.
# Dùng: bash /home/capnachi/repositories/giaoducdiaphuong/deploy/update-web.sh
set -euo pipefail

REPO="${REPO:-/home/capnachi/repositories/giaoducdiaphuong}"
WEB="${WEB:-/home/capnachi/giaoducdiaphuong.com}"
STAMP="$(date +%Y%m%d-%H%M%S)"

cd "$REPO"
[ "${SKIP_PULL:-0}" = "1" ] || git pull --ff-only
bash deploy/install-teacher-export-deps.sh

mkdir -p "$WEB/admin" "$WEB/inc" "$WEB/config"

# 1. Chuyển thông tin database cũ (nếu còn nằm trong config.php) sang config.local.php
if [ ! -f "$WEB/config/config.local.php" ] && [ -f "$WEB/config/config.php" ]; then
  OLD=$(grep -E "define\(\s*'DB_(HOST|NAME|USER|PASS)'" "$WEB/config/config.php" || true)
  if [ -n "$OLD" ] && ! printf '%s' "$OLD" | grep -q "'root'"; then
    { echo '<?php'; printf '%s\n' "$OLD"; } > "$WEB/config/config.local.php"
    echo "Đã chuyển thông tin database từ config.php sang config.local.php"
  fi
fi

# 2. Sao lưu config.php đang chạy trước khi ghi đè (không bao giờ mất dữ liệu cũ)
if [ -f "$WEB/config/config.php" ]; then
  cp "$WEB/config/config.php" "$WEB/config/config.php.bak-$STAMP"
fi

# 3. Thiếu thông tin database thì cảnh báo rõ (web sẽ báo lỗi thay vì trắng trang)
if [ ! -f "$WEB/config/config.local.php" ]; then
  echo "CẢNH BÁO: chưa có $WEB/config/config.local.php"
  echo "  Tạo file đó (một lần) bằng cPanel → File Manager → New File:"
  echo "    <?php"
  echo "    define('DB_HOST','localhost');"
  echo "    define('DB_NAME','capnachi_giaoducdiaphuong');"
  echo "    define('DB_USER','tên_user_cpanel');"
  echo "    define('DB_PASS','mật_khẩu');"
  echo
fi

# 4. Chép code
cp -R public/. "$WEB"/
cp -R admin/. "$WEB"/admin/
cp -R assets "$WEB"/
cp -R config/. "$WEB"/config/
cp -R inc/. "$WEB"/inc/
[ -f .htaccess ] && cp -f .htaccess "$WEB"/.htaccess

# 5. Kiểm tra sau khi chép
for fn in brand_asset setting setting_set; do
  grep -q "function $fn" "$WEB/config/config.php" || {
    echo "LỖI: config.php trên web chưa có hàm $fn"; exit 1; }
done
grep -q "config.local.php" "$WEB/config/config.php" || {
  echo "LỖI: config.php trên web là bản cũ, không đọc config.local.php"; exit 1; }
if [ ! -f "$WEB/config/config.local.php" ]; then
  echo "LỖI: thiếu config/config.local.php — web chưa kết nối được database."
  echo "     Làm theo hướng dẫn ở mục 3 phía trên rồi chạy lại script."
  exit 1
fi

echo "OK: đã cập nhật $WEB (giữ nguyên config/config.local.php)"
echo "Bản config.php cũ đã sao lưu: config/config.php.bak-$STAMP"
echo "Nhớ: file SQL mới trong deploy/ thì mở phpMyAdmin nạp thêm."
