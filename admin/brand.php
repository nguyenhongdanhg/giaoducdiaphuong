<?php
require __DIR__.'/_bootstrap.php';
require_role(['admin']);
require dirname(__DIR__).'/inc/brand.php';
if (!function_exists('setting')) {
    echo '<p style="padding:24px;font-family:sans-serif">Máy chủ đang dùng <code>config/config.php</code> cũ (thiếu hàm <code>setting()</code>). '
       . 'Hãy chép lại thư mục <code>config/</code> từ kho mã nguồn lên thư mục web rồi tải lại trang.</p>';
    exit;
}
admin_header('Bộ nhận diện thương hiệu', 'brand');

$dir = dirname(__DIR__).'/assets/brand';
if (!is_dir($dir)) @mkdir($dir, 0775, true);

$msg = null; $err = null;
$form = [
    'name'    => (string)setting('brand_name', SITE_NAME),
    'initials'=> (string)setting('brand_initials', 'GD'),
    'tagline' => (string)setting('brand_tagline', 'Giáo dục địa phương'),
    'primary' => (string)setting('brand_primary', '#0f3dba'),
    'accent'  => (string)setting('brand_accent', '#e04a35'),
    'shape'   => (string)setting('brand_shape', 'rounded'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_brand'])) {
    $form = [
        'name'     => trim($_POST['name'] ?? ''),
        'initials' => mb_strtoupper(mb_substr(trim($_POST['initials'] ?? ''), 0, 3)),
        'tagline'  => trim($_POST['tagline'] ?? ''),
        'primary'  => brand_color($_POST['primary'] ?? '', '#0F3DBA'),
        'accent'   => brand_color($_POST['accent'] ?? '', '#E04A35'),
        'shape'    => in_array($_POST['shape'] ?? '', ['rounded','circle','square'], true) ? $_POST['shape'] : 'rounded',
    ];
    if ($form['name'] === '' || $form['initials'] === '') $err = 'Cần nhập tên hiển thị và chữ viết tắt (1–3 ký tự).';
    else {
        $logo = brand_logo_svg($form['name'], $form['initials'], $form['tagline'], $form['primary'], $form['accent'], $form['shape']);
        $mark = brand_mark_svg($form['initials'], $form['primary'], $form['accent'], $form['shape']);
        foreach (['logo.svg' => $logo, 'logo-mark.svg' => $mark, 'favicon.svg' => $mark] as $f => $svg) {
            file_put_contents($dir.'/'.$f, $svg);
        }
        file_put_contents($dir.'/brand.json', json_encode($form + ['generated' => date('c')], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        foreach ($form as $k => $v) {
            if ($k === 'name') setting_set('brand_name', $v);
            elseif ($k === 'initials') setting_set('brand_initials', $v);
            elseif ($k === 'tagline') setting_set('brand_tagline', $v);
            elseif ($k === 'primary') setting_set('brand_primary', $v);
            elseif ($k === 'accent') setting_set('brand_accent', $v);
            else setting_set('brand_shape', $v);
        }
        audit('tao', 'settings', null, 'Tạo lại bộ nhận diện');
        $msg = 'Đã tạo logo, logo-mark và favicon mới trong assets/brand/.';
    }
}

$logoUrl = brand_asset('logo.svg');
$markUrl = brand_asset('logo-mark.svg');
flash($msg); flash($err, true);
?>
<div class="panel">
  <h2>Bộ nhận diện SVG cũ</h2><p class="help">Không thay đổi banner chung hiện tại. <a href="site-sync.php?view=brand">Xem banner đang sử dụng</a>.</p>
  <p style="color:var(--muted);font-size:.88rem;margin:0 0 12px">
    Logo được sinh tự động dưới dạng SVG (sắc nét mọi kích thước, không cần phần mềm thiết kế). Bộ gồm:
    <code>logo.svg</code> (ngang), <code>logo-mark.svg</code> (biểu tượng), <code>favicon.svg</code> và <code>brand.json</code> (bảng màu).
  </p>
  <form method="post">
    <div class="form-grid">
      <label class="f">Tên hiển thị <input class="txt" name="name" value="<?= e($form['name']) ?>"></label>
      <label class="f">Chữ viết tắt (1–3 ký tự) <input class="txt" name="initials" maxlength="3" value="<?= e($form['initials']) ?>"></label>
      <label class="f full">Dòng giới thiệu <input class="txt" name="tagline" value="<?= e($form['tagline']) ?>"></label>
      <label class="f">Màu chính <input class="txt" type="color" name="primary" value="<?= e(strtolower($form['primary'])) ?>" style="height:42px;padding:4px"></label>
      <label class="f">Màu nhấn <input class="txt" type="color" name="accent" value="<?= e(strtolower($form['accent'])) ?>" style="height:42px;padding:4px"></label>
      <label class="f">Hình khối
        <select class="txt" name="shape">
          <?php foreach (['rounded' => 'Bo góc', 'circle' => 'Tròn', 'square' => 'Vuông'] as $k => $lbl): ?>
            <option value="<?= $k ?>" <?= $form['shape'] === $k ? 'selected' : '' ?>><?= $lbl ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>
    <div class="toolbar" style="margin-top:14px"><button class="btn" name="save_brand" value="1">✨ Tạo &amp; lưu bộ nhận diện</button></div>
  </form>
</div>

<div class="panel">
  <h2>Xem trước</h2>
  <div style="display:flex;gap:18px;flex-wrap:wrap;align-items:center;background:#f7f8fb;border-radius:12px;padding:18px">
    <div>
      <div style="font-size:.78rem;color:var(--muted);margin-bottom:6px">Logo ngang</div>
      <?php if ($logoUrl): ?><img src="<?= e($logoUrl) ?>" alt="Logo" style="max-width:320px;width:100%">
      <?php else: ?><div style="color:var(--muted)">Chưa tạo — bấm nút phía trên.</div><?php endif; ?>
    </div>
    <div>
      <div style="font-size:.78rem;color:var(--muted);margin-bottom:6px">Biểu tượng / favicon</div>
      <?php if ($markUrl): ?><img src="<?= e($markUrl) ?>" alt="Mark" style="width:72px;height:72px">
      <?php else: ?><div style="color:var(--muted)">—</div><?php endif; ?>
    </div>
    <div>
      <div style="font-size:.78rem;color:var(--muted);margin-bottom:6px">Bảng màu</div>
      <div style="display:flex;gap:8px">
        <span style="width:56px;height:56px;border-radius:10px;background:<?= e($form['primary']) ?>" title="<?= e($form['primary']) ?>"></span>
        <span style="width:56px;height:56px;border-radius:10px;background:<?= e($form['accent']) ?>" title="<?= e($form['accent']) ?>"></span>
      </div>
    </div>
  </div>
  <p style="color:var(--muted);font-size:.85rem;margin-top:12px">
    Các tệp SVG này chỉ có tác dụng ở những trang còn sử dụng bộ nhận diện cũ.
  </p>
</div>
<?php admin_footer();
