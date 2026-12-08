<?php
function library_search_normalize(string $value): string {
    $value = mb_strtolower($value, 'UTF-8');
    $value = preg_replace(
        ['/\p{M}+/u', '/[àáạảãâầấậẩẫăằắặẳẵ]/u', '/[èéẹẻẽêềếệểễ]/u', '/[ìíịỉĩ]/u',
         '/[òóọỏõôồốộổỗơờớợởỡ]/u', '/[ùúụủũưừứựửữ]/u', '/[ỳýỵỷỹ]/u', '/đ/u'],
        ['', 'a', 'e', 'i', 'o', 'u', 'y', 'd'],
        $value
    ) ?? '';
    return trim(preg_replace('/[^a-z0-9]+/', ' ', $value) ?? '');
}

function library_search_matches(string $text, array $words): bool {
    if (!$words) return false;
    $normalized = ' ' . library_search_normalize($text) . ' ';
    foreach ($words as $word) {
        if (!str_contains($normalized, ' ' . $word . ' ')) return false;
    }
    return true;
}

