<?php
// Cấu hình chung — sửa lại khi triển khai trên cPanel
session_start();

// Thông tin riêng của máy chủ (mật khẩu database…) đặt trong config.local.php:
// file này KHÔNG nằm trong git và KHÔNG bị ghi đè khi cập nhật code.
// Tạo file đó với nội dung:
//   <?php define('DB_HOST','localhost'); define('DB_NAME','tên_db');
//         define('DB_USER','tên_user');   define('DB_PASS','mật_khẩu');
$__local = __DIR__ . '/config.local.php';
if (is_file($__local)) require $__local;

if (!defined('DB_HOST')) define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: 'giaoduc_db');
if (!defined('DB_USER')) define('DB_USER', getenv('DB_USER') ?: 'root');
if (!defined('DB_PASS')) define('DB_PASS', getenv('DB_PASS') ?: 'root');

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
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER, DB_PASS,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                 PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        } catch (PDOException $ex) {
            error_log('DB connect failed: ' . $ex->getMessage());
            if (PHP_SAPI !== 'cli') {
                http_response_code(503);
                echo '<div style="font-family:system-ui,sans-serif;max-width:640px;margin:60px auto;padding:24px;'
                   . 'border:1px solid #e5e7eb;border-radius:14px;background:#fff">'
                   . '<h2 style="color:#0f3dba;margin-top:0">Tạm thời chưa kết nối được cơ sở dữ liệu</h2>'
                   . '<p style="color:#334155;line-height:1.6">Quản trị viên kiểm tra tệp <code>config/config.local.php</code> '
                   . 'trên máy chủ: tên database, tài khoản và mật khẩu phải khớp với cPanel → MySQL Databases.</p>'
                   . '</div>';
                exit;
            }
            throw $ex;
        }
    }
    return $pdo;
}

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

/* ---------- Khối nội dung trang chủ (sửa/xóa/ẩn/kéo-thả trong admin/home.php) ---------- */

function home_sections_ensure(): void {
    db()->query("CREATE TABLE IF NOT EXISTS home_sections (
        id INT AUTO_INCREMENT PRIMARY KEY,
        type VARCHAR(30) NOT NULL,
        title VARCHAR(500) DEFAULT NULL,
        subtitle TEXT,
        body LONGTEXT,
        image VARCHAR(500) DEFAULT NULL,
        video_url VARCHAR(500) DEFAULT NULL,
        link_url VARCHAR(500) DEFAULT NULL,
        link_text VARCHAR(200) DEFAULT NULL,
        sort_no INT NOT NULL DEFAULT 0,
        visible TINYINT(1) NOT NULL DEFAULT 1
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    if ((int)db()->query("SELECT COUNT(*) FROM home_sections")->fetchColumn() > 0) return;

    $film1 = [
        ['/stock/tan-trao-di-san.jpg','Đình Tân Trào — Tuyên Quang','Đình Tân Trào'],
        ['/stock/ha-giang-dong-van.jpg','Cao nguyên đá Đồng Văn — Hà Giang','Cao nguyên đá Đồng Văn, Hà Giang'],
        ['/stock/tuyen-quang-1.jpg','Bờ sông Lô — Tuyên Quang','Thành phố Tuyên Quang'],
        ['/stock/lung-cu-co-flag.jpg','Cột cờ Lũng Cú — Hà Giang','Cột cờ Lũng Cú, Hà Giang'],
        ['/stock/da-tan-trao.jpg','Cây đa Tân Trào — Tuyên Quang','Cây đa Tân Trào'],
        ['/stock/na-hang-thac.jpg','Hồ Na Hang — Tuyên Quang','Sông nước Tuyên Quang'],
    ];
    $film2 = [
        ['/stock/tuyen-quang-thien-nhien.jpg','Rừng núi Tuyên Quang','Thiên nhiên Tuyên Quang'],
        ['/stock/ha-giang-dong-van.jpg','Cao nguyên đá — Hà Giang','Vùng đá vôi Hà Giang'],
        ['/stock/na-hang-thac.jpg','Hồ Na Hang — Đà Lạt của núi rừng','Hồ Na Hang'],
        ['/stock/tan-trao-di-san.jpg','Khu di tích quốc gia đặc biệt Tân Trào','Khu di tích Tân Trào'],
        ['/stock/lung-cu-co-flag.jpg','Cột cờ Lũng Cú — Hà Giang','Cột cờ Lũng Cú'],
        ['/stock/tuyen-quang-1.jpg','Thành phố Tuyên Quang','Thành phố Tuyên Quang'],
    ];
    $rows = [
        ['banner','BỘ SÁCH GIÁO DỤC ĐỊA PHƯƠNG','QUÊ HƯƠNG <em>TUYÊN QUANG</em>','Chuẩn mực · Khoa học · Đậm bản địa',null,null,'/thu-vien.php?lop=4','Xem sách Lớp 4'],
        ['film',null,null,json_encode($film1,JSON_UNESCAPED_UNICODE),null,null,null,null],
        ['hero','✦ Thư viện học liệu số · Tuyên Quang','Đưa <em>Giáo dục địa phương</em> đến từng học sinh','Sách Giáo dục địa phương lớp 1–12 dạng số: đọc trực tuyến, tra cứu bản đồ di sản, luyện câu hỏi theo bài — miễn phí cho giáo viên và học sinh tỉnh nhà.|#sach|Xem sách nổi bật|#khoi-lop|Chọn khối lớp của bạn',null,null,null,null],
        ['stats',null,null,"12 | khối lớp 1–12\n200+ | bài học số hóa\n36 | địa danh di sản\n1.500+ | lượt đọc tháng này",null,null,null,null],
        ['grades','Chọn khối lớp của bạn','Mỗi khối lớp có bộ học liệu riêng, bám sát chương trình Giáo dục địa phương của tỉnh.',null,null,null,null,null],
        ['books','Sách nổi bật tháng này',null,null,null,null,'/thu-vien.php','Xem tất cả sách →'],
        ['video','Khám phá Tuyên Quang qua video','Những địa danh di sản của tỉnh nhà — nguồn học liệu trực quan cho bài Giáo dục địa phương.',null,null,'https://www.youtube-nocookie.com/embed/JT1XWK25L-o',null,null],
        ['features','Một thư viện — bốn tiện ích',null,"📖 | Trình đọc thân thiện | Đọc trực tuyến trên điện thoại, phóng to chữ, lưu vị trí đang đọc và tiếp tục bất cứ lúc nào.\n🗺️ | Bản đồ di sản | Mỗi bài học gắn với địa danh thật trên bản đồ tỉnh — từ Thành Tuyên đến các lễ hội vùng cao.\n❓ | Ngân hàng câu hỏi | Câu hỏi và đáp án kèm giải thích theo từng trang sách, giúp giáo viên soạn bài nhanh.",null,null,null,null],
        ['quote','Dành cho thầy cô và học sinh tỉnh nhà','— Cô Nguyễn Thị Hoa, Trường Tiểu học Kim Xuyên (nội dung minh họa)','Trước đây giáo viên phải photo từng trang học liệu. Giờ cả tổ chỉ cần một đường link — học sinh mở điện thoại là đọc được ngay.','/stock/hoc-sinh-doc-sach.jpg',null,null,null],
        ['cta','Sẵn sàng khám phá quê hương qua từng trang sách?','Miễn phí hoàn toàn cho học sinh, giáo viên và phụ huynh Tuyên Quang.',null,null,null,'/thu-vien.php','Vào thư viện ngay'],
        ['film',null,null,json_encode($film2,JSON_UNESCAPED_UNICODE),null,null,null,null],
    ];
    $st = db()->prepare("INSERT INTO home_sections (type,title,subtitle,body,image,video_url,link_url,link_text,sort_no,visible) VALUES (?,?,?,?,?,?,?,?,?,1)");
    foreach ($rows as $i => $r) $st->execute([$r[0],$r[1],$r[2],$r[3],$r[4],$r[5],$r[6],$r[7],$i]);
}

function home_sections(bool $onlyVisible = true): array {
    home_sections_ensure();
    $sql = "SELECT * FROM home_sections".($onlyVisible ? " WHERE visible=1" : "")." ORDER BY sort_no, id";
    return db()->query($sql)->fetchAll();
}

/* ---------- Cấu hình linh hoạt (khoá AI, bộ nhận diện) ---------- */

function settings_table_ensure(): void {
    db()->query("CREATE TABLE IF NOT EXISTS settings (
        `key` VARCHAR(64) NOT NULL PRIMARY KEY,
        `value` LONGTEXT NULL,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function setting(string $key, ?string $default = null): ?string {
    try {
        $st = db()->prepare("SELECT `value` FROM settings WHERE `key`=?");
        $st->execute([$key]);
        $v = $st->fetchColumn();
        return $v === false ? $default : (string)$v;
    } catch (PDOException $ex) {
        settings_table_ensure();
        return $default;
    }
}

function setting_set(string $key, ?string $value): void {
    settings_table_ensure();
    db()->prepare("INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)")
       ->execute([$key, $value]);
}

// Bộ nhận diện: trả về URL file nếu đã tạo, ngược lại null (giao diện dùng chữ thay thế)
function brand_asset(string $name): ?string {
    $rel = '/assets/brand/' . $name;
    $path = dirname(__DIR__) . '/assets/brand/' . $name;
    return is_file($path) ? $rel . '?v=' . filemtime($path) : null;
}
