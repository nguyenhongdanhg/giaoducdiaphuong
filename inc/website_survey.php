<?php
/** The public survey and the admin dashboard share these labels and response rules. */

function survey_questions(): array
{
    return [
        'necessity' => [
            'prompt' => 'Website học liệu số này cần thiết ở mức nào?',
            'scale' => ['Không cần thiết', 'Ít cần thiết', 'Bình thường', 'Cần thiết', 'Rất cần thiết'],
            'label' => 'Sự cần thiết',
        ],
        'usefulness' => [
            'prompt' => 'Website hữu ích đến mức nào đối với việc dạy, học hoặc tra cứu?',
            'scale' => ['Không hữu ích', 'Ít hữu ích', 'Bình thường', 'Hữu ích', 'Rất hữu ích'],
            'label' => 'Mức độ hữu ích',
        ],
        'ease' => [
            'prompt' => 'Bạn thấy việc tìm bài, đọc hoặc tra cứu trên website dễ đến mức nào?',
            'scale' => ['Rất khó', 'Khó', 'Bình thường', 'Dễ', 'Rất dễ'],
            'label' => 'Mức độ dễ sử dụng',
        ],
        'reuse' => [
            'prompt' => 'Bạn có muốn tiếp tục sử dụng website trong thời gian tới không?',
            'scale' => ['Chắc chắn không', 'Có lẽ không', 'Chưa quyết định', 'Có lẽ có', 'Chắc chắn có'],
            'label' => 'Mong muốn sử dụng tiếp',
        ],
    ];
}

function survey_roles(): array
{
    return [
        'student' => 'Học sinh',
        'teacher' => 'Giáo viên',
        'manager' => 'Cán bộ quản lý',
        'parent' => 'Phụ huynh',
        'other' => 'Người dùng khác',
        'undisclosed' => 'Không muốn nêu',
    ];
}

function survey_improvements(): array
{
    return [
        'lessons' => 'Bài học và tài liệu',
        'search' => 'Tìm kiếm và điều hướng',
        'media' => 'Hình ảnh, video và âm thanh',
        'map' => 'Bản đồ và tra cứu địa danh',
        'practice' => 'Bài luyện tập và tương tác',
        'mobile' => 'Tốc độ tải và giao diện điện thoại',
        'assistant' => 'Trợ lý AI',
    ];
}

/** Return only known values so an invalid submission can be redisplayed safely. */
function survey_validate(array $input): array
{
    $answers = [];
    $errors = [];
    $role = $input['respondent_role'] ?? '';
    $answers['respondent_role'] = is_string($role) && isset(survey_roles()[$role]) ? $role : '';
    if ($answers['respondent_role'] === '') {
        $errors['respondent_role'] = 'Hãy chọn vai trò hoặc chọn “Không muốn nêu”.';
    }

    foreach (survey_questions() as $key => $question) {
        $value = $input[$key] ?? '';
        $answers[$key] = is_string($value) && preg_match('/^[1-5]$/D', $value) ? (int)$value : 0;
        if ($answers[$key] === 0) {
            $errors[$key] = 'Hãy chọn một mức đánh giá.';
        }
    }

    $options = $input['improvements'] ?? [];
    $answers['improvements'] = [];
    $known = survey_improvements();
    if (!is_array($options) || count($options) > count($known)) {
        $errors['improvements'] = 'Hãy chọn các nội dung có trong danh sách.';
    } else {
        foreach ($options as $option) {
            if (!is_string($option) || !isset($known[$option])) {
                $errors['improvements'] = 'Hãy chọn các nội dung có trong danh sách.';
                continue;
            }
            $answers['improvements'][] = $option;
        }
        $answers['improvements'] = array_values(array_unique($answers['improvements']));
    }

    $comment = $input['comment'] ?? '';
    $answers['comment'] = '';
    if (!is_string($comment) || !mb_check_encoding($comment, 'UTF-8')) {
        $errors['comment'] = 'Nội dung góp ý không hợp lệ.';
    } else {
        $comment = trim($comment);
        $answers['comment'] = $comment;
        if (mb_strlen($comment, 'UTF-8') > 1500) {
            $errors['comment'] = 'Nội dung góp ý tối đa 1.500 ký tự.';
        }
    }

    return [$answers, $errors];
}

function survey_database(): PDO
{
    $pdo = db();
    try {
        $pdo->query('SELECT id FROM website_survey_responses LIMIT 0');
    } catch (PDOException $e) {
        if ((string)$e->getCode() !== '42S02') {
            throw $e;
        }
        $pdo->exec('CREATE TABLE IF NOT EXISTS website_survey_responses (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            submission_token CHAR(64) CHARACTER SET ascii NOT NULL UNIQUE,
            respondent_role VARCHAR(24) NOT NULL,
            necessity TINYINT UNSIGNED NOT NULL,
            usefulness TINYINT UNSIGNED NOT NULL,
            ease TINYINT UNSIGNED NOT NULL,
            reuse TINYINT UNSIGNED NOT NULL,
            improvements VARCHAR(160) NOT NULL,
            comment TEXT NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY respondent_role_id (respondent_role, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }
    return $pdo;
}

function survey_save(PDO $pdo, string $token, array $answers): void
{
    $insert = $pdo->prepare('INSERT INTO website_survey_responses
        (submission_token, respondent_role, necessity, usefulness, ease, reuse, improvements, comment)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE id = id');
    $insert->execute([
        $token, $answers['respondent_role'], $answers['necessity'], $answers['usefulness'],
        $answers['ease'], $answers['reuse'], implode(',', $answers['improvements']), $answers['comment'],
    ]);
}

function survey_report(PDO $pdo, string $role, int $requestedPage): array
{
    $where = $role === '' ? '' : ' WHERE respondent_role = ?';
    $params = $role === '' ? [] : [$role];
    $fields = ['COUNT(*) AS total', "COUNT(CASE WHEN comment <> '' THEN 1 END) AS with_comment"];
    foreach (survey_questions() as $key => $question) {
        $fields[] = "AVG(`$key`) AS `{$key}_average`";
        for ($rating = 1; $rating <= 5; $rating++) {
            $fields[] = "COUNT(CASE WHEN `$key` = $rating THEN 1 END) AS `{$key}_$rating`";
        }
    }
    $improvementKeys = array_keys(survey_improvements());
    foreach ($improvementKeys as $key) {
        $fields[] = "COUNT(CASE WHEN FIND_IN_SET(?, improvements) > 0 THEN 1 END) AS improve_$key";
    }
    $stats = $pdo->prepare('SELECT '.implode(', ', $fields).' FROM website_survey_responses'.$where);
    $stats->execute(array_merge($improvementKeys, $params));
    $summary = $stats->fetch();

    $perPage = 25;
    $pages = max(1, (int)ceil($summary['total'] / $perPage));
    $page = max(1, min($requestedPage, $pages));
    $offset = ($page - 1) * $perPage;
    $rows = $pdo->prepare('SELECT respondent_role, necessity, usefulness, ease, reuse, improvements,
        comment, created_at FROM website_survey_responses'.$where." ORDER BY id DESC LIMIT $perPage OFFSET $offset");
    $rows->execute($params);
    return [$summary, $rows->fetchAll(), $page, $pages];
}
