<?php
function gddp_public_media_url($url): bool {
    return is_string($url) && preg_match('~^(?:https?://|/(?!/))~i', $url) === 1;
}

function gddp_public_media(string $kind, int $grade = 0, int $bookId = 0): array {
    $sql = "SELECT p.id, p.book_id, p.page_no, p.title AS topic_title, p.content, b.title AS book_title, b.source_type, b.grade_id, g.name AS grade_name
            FROM pages p
            JOIN books b ON b.id = p.book_id
            LEFT JOIN grades g ON g.id = b.grade_id
            WHERE b.status IN ('da_duyet','da_xuat_ban') AND COALESCE(p.needs_review,0)=0";
    $params = [];
    if ($grade) { $sql .= " AND b.grade_id = ?"; $params[] = $grade; }
    if ($bookId) { $sql .= " AND p.book_id = ?"; $params[] = $bookId; }
    $sql .= " ORDER BY b.grade_id, b.title, p.page_no";
    $st = db()->prepare($sql);
    $st->execute($params);
    $rows = $st->fetchAll();
    
    $items = [];
    foreach ($rows as $r) {
        if(($r['source_type']??'')==='hop_nhat')$r['book_title']=gddp_compilation_title((int)$r['grade_id']);
        $blocks = json_decode((string)$r['content'], true);
        if (!is_array($blocks)) continue;
        foreach ($blocks as $b) {
            $type = $b['type'] ?? '';
            if ($type === $kind && gddp_public_media_url($b['url'] ?? null)) {
                $items[] = ['url' => $b['url'], 'caption' => $b['caption'] ?? '', 'page' => $r];
            } elseif ($type === 'gallery' || $type === 'media_row') {
                foreach ((array)($b['items'] ?? []) as $it) {
                    if (($it['type']??'image')!==$kind || !gddp_public_media_url($it['url'] ?? null)) continue;
                    $items[] = ['url' => $it['url'], 'caption' => $it['caption'] ?? ($b['caption'] ?? ''), 'page' => $r];
                }
            }
        }
    }
    return $items;
}
