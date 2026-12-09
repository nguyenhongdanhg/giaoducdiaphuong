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
function survey_validate(array $input, bool $hasAttachment = false): array
{
    $answers = [];
    $errors = [];
    $role = $input['respondent_role'] ?? '';
    $answers['respondent_role'] = is_string($role) && isset(survey_roles()[$role]) ? $role : '';
    $hasRatings = false;
    foreach (survey_questions() as $key => $question) {
        $hasRatings = $hasRatings || (array_key_exists($key, $input) && $input[$key] !== '');
    }
    if (($role !== '' || $hasRatings) && $answers['respondent_role'] === '') {
        $errors['respondent_role'] = 'Hãy chọn vai trò hoặc chọn “Không muốn nêu”.';
    }

    foreach (survey_questions() as $key => $question) {
        $value = $input[$key] ?? '';
        $answers[$key] = is_string($value) && preg_match('/^[1-5]$/D', $value) ? (int)$value : 0;
        if ($hasRatings && $answers[$key] === 0) {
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

    if (!$hasRatings && !$hasAttachment && !$answers['improvements'] && $answers['comment'] === '' && !$errors) {
        $errors['response'] = 'Hãy trả lời khảo sát, chọn đề xuất cải tiến, nhập góp ý hoặc đính kèm văn bản.';
    }
    if ($answers['respondent_role'] === '') {
        $answers['respondent_role'] = 'undisclosed';
    }
    return [$answers, $errors];
}

function survey_uploaded_document(array $file): ?array
{
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_NO_FILE) return null;
    if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        throw new InvalidArgumentException('Văn bản đính kèm tối đa 2 MB.');
    }
    $path = $file['tmp_name'] ?? '';
    $name = $file['name'] ?? '';
    if ($error !== UPLOAD_ERR_OK || !is_string($path) || !is_uploaded_file($path)
        || !is_string($name) || !mb_check_encoding($name, 'UTF-8')) {
        throw new InvalidArgumentException('Không tải được văn bản. Vui lòng chọn lại tệp.');
    }
    $name = basename(str_replace('\\', '/', $name));
    $name = preg_replace('/[\x00-\x1f\x7f]/', '', $name);
    $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $data = file_get_contents($path, false, null, 0, 2 * 1024 * 1024 + 1);
    if ($data === false || $data === '' || strlen($data) > 2 * 1024 * 1024 || mb_strlen($name) > 180) {
        throw new InvalidArgumentException('Chọn văn bản có nội dung, dung lượng tối đa 2 MB và tên tệp tối đa 180 ký tự.');
    }
    $isDocument = match ($extension) {
        'pdf' => str_starts_with($data, '%PDF-'),
        'txt' => !str_contains($data, "\0") && mb_check_encoding($data, 'UTF-8'),
        'docx' => survey_is_docx($path, $data),
        default => false,
    };
    if (!$isDocument) throw new InvalidArgumentException('Chỉ nhận văn bản PDF, DOCX hoặc TXT (UTF-8) hợp lệ.');
    return ['name' => $name, 'data' => $data];
}

function survey_is_docx(string $path, string $data): bool
{
    if (!str_starts_with($data, "PK\x03\x04")) return false;
    if (!class_exists(ZipArchive::class)) {
        throw new InvalidArgumentException('Máy chủ chưa mở được DOCX. Vui lòng gửi PDF hoặc TXT.');
    }
    $archive = new ZipArchive();
    if ($archive->open($path, ZipArchive::RDONLY) !== true) return false;
    try {
        return $archive->locateName('[Content_Types].xml') !== false
            && $archive->locateName('word/document.xml') !== false
            && $archive->locateName('word/vbaProject.bin', ZipArchive::FL_NOCASE) === false;
    } finally {
        $archive->close();
    }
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

function survey_attachment_table(PDO $pdo): void
{
    try {
        $pdo->query('SELECT response_id FROM website_survey_attachments LIMIT 0');
    } catch (PDOException $e) {
        if ((string)$e->getCode() !== '42S02') throw $e;
        $pdo->exec('CREATE TABLE IF NOT EXISTS website_survey_attachments (
            response_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
            filename VARCHAR(180) NOT NULL,
            document MEDIUMBLOB NOT NULL,
            FOREIGN KEY (response_id) REFERENCES website_survey_responses(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }
}

function survey_save(PDO $pdo, string $token, array $answers, ?array $attachment = null): void
{
    if ($attachment !== null) {
        survey_attachment_table($pdo);
        $pdo->beginTransaction();
    }
    try {
        $insert = $pdo->prepare('INSERT INTO website_survey_responses
        (submission_token, respondent_role, necessity, usefulness, ease, reuse, improvements, comment)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)');
        $insert->execute([
            $token, $answers['respondent_role'], $answers['necessity'], $answers['usefulness'],
            $answers['ease'], $answers['reuse'], implode(',', $answers['improvements']), $answers['comment'],
        ]);
        if ($attachment !== null) {
            $file = $pdo->prepare('INSERT INTO website_survey_attachments (response_id, filename, document)
                VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE filename = filename');
            $file->bindValue(1, $pdo->lastInsertId());
            $file->bindValue(2, $attachment['name']);
            $file->bindValue(3, $attachment['data'], PDO::PARAM_LOB);
            $file->execute();
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($attachment !== null && $pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function survey_summary(PDO $pdo, string $role = ''): array
{
    $where = $role === '' ? '' : ' WHERE respondent_role = ?';
    $params = $role === '' ? [] : [$role];
    $fields = ['COUNT(*) AS total', "COUNT(CASE WHEN comment <> '' THEN 1 END) AS with_comment"];
    foreach (survey_questions() as $key => $question) {
        $fields[] = "AVG(NULLIF(`$key`, 0)) AS `{$key}_average`";
        $fields[] = "COUNT(CASE WHEN `$key` BETWEEN 1 AND 5 THEN 1 END) AS `{$key}_total`";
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
    return $stats->fetch();
}

function survey_report(PDO $pdo, string $role, int $requestedPage): array
{
    survey_attachment_table($pdo);
    $summary = survey_summary($pdo, $role);
    $where = $role === '' ? '' : ' WHERE r.respondent_role = ?';
    $params = $role === '' ? [] : [$role];
    $perPage = 25;
    $pages = max(1, (int)ceil($summary['total'] / $perPage));
    $page = max(1, min($requestedPage, $pages));
    $offset = ($page - 1) * $perPage;
    $rows = $pdo->prepare('SELECT r.id, r.respondent_role, r.necessity, r.usefulness, r.ease, r.reuse, r.improvements,
        r.comment, r.created_at, a.filename FROM website_survey_responses r
        LEFT JOIN website_survey_attachments a ON a.response_id = r.id'.$where." ORDER BY r.id DESC LIMIT $perPage OFFSET $offset");
    $rows->execute($params);
    return [$summary, $rows->fetchAll(), $page, $pages];
}
