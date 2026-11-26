<?php
// Sinh bộ nhận diện dạng SVG từ cấu hình (không cần phần mềm thiết kế).

function brand_color(string $v, string $fallback): string {
    return preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? strtoupper($v) : $fallback;
}

function brand_mark_svg(string $initials, string $primary, string $accent, string $shape, int $size = 96): string {
    $rx = $shape === 'circle' ? $size / 2 : ($shape === 'square' ? 10 : 24);
    $t  = $size * 0.34;
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $size . ' ' . $size . '" width="' . $size . '" height="' . $size . '">'
        . '<rect width="' . $size . '" height="' . $size . '" rx="' . $rx . '" fill="' . $primary . '"/>'
        . '<path d="M' . ($size * 0.24) . ' ' . ($size * 0.48) . ' L' . ($size * 0.5) . ' ' . ($size * 0.19) . ' L' . ($size * 0.76) . ' ' . ($size * 0.48) . '"'
        . ' fill="none" stroke="' . $accent . '" stroke-width="' . ($size * 0.065) . '" stroke-linecap="round" stroke-linejoin="round"/>'
        . '<text x="50%" y="' . ($size * 0.82) . '" text-anchor="middle" font-family="Segoe UI,Arial,sans-serif"'
        . ' font-size="' . $t . '" font-weight="800" fill="#ffffff">' . htmlspecialchars($initials, ENT_QUOTES) . '</text>'
        . '</svg>';
}

function brand_logo_svg(string $name, string $initials, string $tagline, string $primary, string $accent, string $shape): string {
    $mark = brand_mark_svg($initials, $primary, $accent, $shape, 96);
    $mark = preg_replace('/^<svg[^>]*>|<\/svg>$/', '', trim($mark));
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 620 96" width="620" height="96">'
        . '<g>' . $mark . '</g>'
        . '<text x="116" y="52" font-family="Segoe UI,Arial,sans-serif" font-size="34" font-weight="800" fill="' . $primary . '">'
        . htmlspecialchars($name, ENT_QUOTES) . '</text>'
        . '<text x="118" y="78" font-family="Segoe UI,Arial,sans-serif" font-size="18" font-weight="600" fill="' . $accent . '">'
        . htmlspecialchars($tagline, ENT_QUOTES) . '</text>'
        . '</svg>';
}
