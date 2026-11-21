<?php
// Cấu hình chung — sửa lại khi triển khai trên cPanel
session_start();

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'giaoduc_db');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: 'root');

define('SITE_NAME', 'Giáo dục địa phương');
define('SITE_DESC', 'Nền tảng sách điện tử tương tác giáo dục địa phương Tuyên Quang, lớp 1–12');
define('BASE_URL', getenv('BASE_URL') ?: '/');

// Trạng thái kiểm duyệt
const STATUS_DRAFT = 'nhap';
const STATUS_PENDING = 'cho_duyet';
const STATUS_APPROVED = 'da_duyet';
const STATUS_PUBLISHED = 'da_xuat_ban';

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
             PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
    }
    return $pdo;
}

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
