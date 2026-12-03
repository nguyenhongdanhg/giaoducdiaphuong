<?php
declare(strict_types=1);

// Rà soát địa danh mới: xác nhận văn bản nguồn còn giữ và đường dẫn chính xác.
$root = dirname(__DIR__);
$registry = json_decode((string)file_get_contents($root.'/inc/lessons/registry.json'), true, 512, JSON_THROW_ON_ERROR);
if (!is_array($registry['lessons'] ?? null) || count($registry['lessons']) !== 143) {
    throw new RuntimeException('Expected 143 registered lessons');
}
foreach ($registry['lessons'] as $entry) {
    $key = $entry['key'];
    $file = $root.'/public/hoclieu/'.$key.'/lesson.json';
    if (!is_file($file)) throw new RuntimeException('Missing lesson: '.$key);
    json_decode((string)file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
}
$checks = [
    ['l2-trang-phuc-dao-do', 'sections.2.blocks.0.items.1.caption', 'xã Hồng Thái', 'xã Đà Vị'],
    ['l2-trang-phuc-dao-do', 'sections.2.blocks.0.items.2.caption', 'xã Bình An', 'xã Thổ Bình'],
    ['l2-trang-phuc-dao-do', 'sections.3.blocks.4.items.1.caption', 'xã Lâm Bình', 'thị trấn Lăng Can'],
    ['l2-que-huong', 'sections.1.blocks.1.items.0.caption', 'phường Hà Giang 2', 'phường Minh Khai'],
    ['l2-que-huong', 'sections.1.blocks.1.items.4.caption', 'xã Thái Bình', 'xã Phú Thịnh'],
    ['l8-lao-dong-dao-tao', 'sections.1.blocks.10.items.3.caption', 'xã Tân Mỹ', 'xã Hùng Mỹ'],
    ['l8-truyen-thong-doan-ket', 'sections.1.blocks.8.items.1.caption', 'xã Sơn Vĩ', 'xã Xín Cái'],
    ['l8-truyen-thong-doan-ket', 'sections.1.blocks.10.text', 'xã Xuân Giang', 'xã Nà Khương'],
    ['l8-truyen-thong-doan-ket', 'hero.caption', 'xã Pà Vầy Sủ', 'xã Bản Ngò'],
    ['l8-truyen-thong-doan-ket', 'sections.1.blocks.25.text', 'xã Nà Hang', 'xã Thanh Tương'],
    ['l8-truyen-thong-doan-ket', 'sections.1.blocks.27.text', 'xã Tân Trào', 'xã Kim Quan'],
    ['l8-khi-hau-thien-tai', 'sections.1.blocks.7.items.1.caption', 'xã Liên Hiệp', 'xã Đức Xuân'],
    ['l8-khi-hau-thien-tai', 'sections.1.blocks.24.items.1.caption', 'xã Tiên Yên', 'xã Vĩ Thượng'],
    ['l8-khi-hau-thien-tai', 'sections.1.blocks.24.items.5.caption', 'phường Minh Xuân', 'phường Ỷ La'],
    ['l8-bao-ve-moi-truong', 'sections.1.blocks.4.rows.0.0', 'xã Linh Hồ', 'xã Ngọc Linh'],
    ['l8-bao-ve-moi-truong', 'sections.1.blocks.11.text', 'phường Hà Giang 2', 'phường Ngọc Hà'],
    ['l8-phong-tranh-te-nan', 'hero.caption', 'xã Bắc Mê', 'thị trấn Yên Phú'],
    ['l9-co-so-dao-tao-huong-nghiep', 'sections.1.blocks.23.items.0.caption', 'xã Linh Hồ', 'xã Trung Thành'],
    ['l9-doan-ket-doi-song-van-hoa', 'sections.1.blocks.6.rows.1.0', 'xã Thắng Mố', 'xã Sủng Cháng'],
    ['l11-binh-dang-gioi', 'sections.2.blocks.1.items.8.caption', 'xã Thái Sơn', 'xã Thành Long'],
    ['l12-bdkh', 'sections.2.blocks.52.text', 'xã Bắc Quang', 'xã Việt Vinh'],
    ['l12-bao-hiem-an-sinh', 'sections.2.blocks.4.items.0.caption', 'phường An Tường', 'xã Hoàng Khai'],
    ['l12-van-hoc-hien-dai', 'sections.4.blocks.1.text', 'xã Trung Sơn', 'xã Công Đa'],
];
foreach ($checks as [$key, $path, $current, $historical]) {
    $doc = json_decode((string)file_get_contents($root.'/public/hoclieu/'.$key.'/lesson.json'), true, 512, JSON_THROW_ON_ERROR);
    $v = $doc;
    foreach (explode('.', $path) as $part) {
        if (!is_array($v) || !array_key_exists($part, $v)) throw new RuntimeException('Missing JSON path '.$key.' '.$path);
        $v = $v[$part];
    }
    if (!is_string($v) || !str_contains($v, $current) || !str_contains($v, $historical)) {
        throw new RuntimeException('Current/historical name mismatch '.$key.' '.$path);
    }
}
echo 'PASS administrative 2025 sync: 143 valid lessons; '.count($checks).' current/historical reference checks'.PHP_EOL;
