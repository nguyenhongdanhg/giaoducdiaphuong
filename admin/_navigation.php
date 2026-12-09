<?php

require_once __DIR__.'/../inc/public_navigation.php';

function admin_navigation(string $role): array
{
    $groups = [
        'home' => [
            'home' => ['⌂', 'Nội dung trang chủ', 'home.php'],
            'banner' => ['◈', 'Banner chung', 'site-sync.php?view=brand', ['admin']],
            'brand' => ['◈', 'Bộ nhận diện SVG', 'brand.php', ['admin']],
        ],
        'library' => [
            'public_lessons' => ['▤', 'Chủ đề và bài học lớp 1–12', 'public-lessons.php'],
            'books' => ['▤', 'Học liệu hợp nhất', 'books.php?type=hop_nhat'],
            'source_books' => ['▤', 'Sách HTML nguồn', 'books.php?type=nguon'],
            'editorial_corpus' => ['▤', 'Kho chữ nguồn 1–12', 'editorial-corpus.php'],
            'pages' => ['✎', 'Soạn bài và trang sách', 'pages.php'],
            'text_review' => ['✓', 'Rà soát nội dung', 'text-review.php'],
            'reconciliation' => ['⇄', 'Đối chiếu và hợp nhất', 'reconciliation.php'],
            'games' => ['◇', 'Chơi mà học', 'public-tools.php?view=games'],
            'questions' => ['?', 'Ngân hàng câu hỏi', 'questions.php'],
            'learning' => ['◇', 'Lớp học và bài nộp', 'learning.php', ['admin']],
        ],
        'discovery' => [
            'discovery' => ['✎', 'Bài viết Khám phá', 'discovery.php', ['admin']],
        ],
        'map' => [
            'map_data' => ['⌖', 'Bản đồ và liên kết bài học', 'site-sync.php?view=map', ['admin']],
            'places' => ['⌖', 'Địa danh trong bài đọc', 'places.php'],
        ],
        'collection' => [
            'gallery' => ['▦', 'Hình ảnh công khai', 'site-sync.php?view=media&kind=image', ['admin']],
            'videos' => ['▦', 'Video công khai', 'site-sync.php?view=media&kind=video', ['admin']],
            'audio' => ['♪', 'Âm thanh công khai', 'site-sync.php?view=media&kind=audio', ['admin']],
            'speech' => ['♪', 'Giọng đọc bài học', 'public-tools.php?view=speech'],
            'media' => ['▦', 'Kho tệp đa phương tiện', 'media.php'],
        ],
        'assistant' => [
            'ai_assistant' => ['✧', 'Cấu hình trợ lý AI', 'ai-assistant.php', ['admin']],
            'ai' => ['✦', 'Công cụ biên soạn AI', 'ai.php', ['admin', 'bien_tap']],
        ],
        'utilities' => [
            'utilities' => ['◇', 'Tiện ích lớp học', 'public-tools.php?view=utilities'],
        ],
        'survey' => [
            'survey' => ['▤', 'Phản hồi và thống kê', 'khao-sat.php', ['admin']],
        ],
    ];

    $sections = ['Tổng quan' => [
        'dashboard' => ['◫', 'Không gian làm việc', 'dashboard.php'],
        'sync' => ['⇄', 'Đối chiếu website', 'site-sync.php', ['admin']],
    ]];
    foreach (gddp_public_navigation() as $key => [$label]) {
        $sections[$label] = $groups[$key];
    }
    $sections['Hệ thống'] = [
        'settings' => ['⚙', 'Cài đặt và công cụ', 'settings.php', ['admin']],
        'users' => ['♙', 'Tài khoản và quyền', 'users.php', ['admin']],
        'audit' => ['↺', 'Lịch sử thao tác', 'audit.php', ['admin']],
    ];

    foreach ($sections as $label => $items) {
        $sections[$label] = array_filter($items, static fn(array $item): bool =>
            !isset($item[3]) || in_array($role, $item[3], true));
    }
    return array_filter($sections);
}
