#!/usr/bin/env bash
# Cập nhật web trên cPanel: chạy 1 lệnh, chép ĐỦ mọi thư mục (thiếu config/ là lỗi "undefined function").
# Dùng: bash /home/capnachi/repositories/giaoducdiaphuong/deploy/update-web.sh
set -euo pipefail

REPO="${REPO:-/home/capnachi/repositories/giaoducdiaphuong}"
WEB="${WEB:-/home/capnachi/giaoducdiaphuong.com}"

cd "$REPO"
git pull --ff-only

mkdir -p "$WEB/admin" "$WEB/inc"
cp -R public/. "$WEB"/
cp -R admin/. "$WEB"/admin/
cp -R assets "$WEB"/
cp -R config "$WEB"/
cp -R inc/. "$WEB"/inc/

# Kiểm tra nhanh: config mới phải có các hàm mới, nếu không web sẽ lỗi 500 ngay
for fn in brand_asset setting setting_set; do
  grep -q "function $fn" "$WEB/config/config.php" || {
    echo "LỖI: config.php trên web chưa có hàm $fn — kiểm tra lại thư mục $WEB/config"; exit 1; }
done

echo "OK: đã cập nhật $WEB"
echo "Nhớ: nếu có file SQL mới trong deploy/ thì mở phpMyAdmin nạp thêm."
