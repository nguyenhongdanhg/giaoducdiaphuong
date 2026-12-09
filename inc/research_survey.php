<?php

function research_survey_forms(): array
{
    static $forms;
    return $forms ??= json_decode(file_get_contents(__DIR__.'/research-survey-forms.json'), true, 512, JSON_THROW_ON_ERROR);
}

function research_survey_validate(string $formId, array $input): array
{
    $form = research_survey_forms()[$formId];
    $answers = [];
    $errors = [];
    $textFields = ['school'=>160, 'grade'=>60];
    $stop = $formId === '03' && ($input['q1'] ?? '') === '1';
    $pick = static function ($value, int $max): int {
        if (!is_string($value) || !preg_match('/^[1-9][0-9]?$/D', $value) || (int)$value > $max) return 0;
        return (int)$value;
    };
    foreach ($form['sections'] as $section) {
        foreach ($section['questions'] as $q) {
            $id = $q['id'];
            if ($stop && $id !== 'q1') continue;
            if ($q['type'] === 'text') {
                $textFields[$id] = 1500;
                continue;
            }
            $value = $input[$id] ?? '';
            $count = count($q['options']);
            if ($q['type'] === 'single') {
                $answers[$id] = $pick($value, $count);
                if (!$answers[$id]) $errors[$id] = 'Hãy chọn một phương án.';
            } elseif ($q['type'] === 'matrix') {
                $answers[$id] = [];
                foreach ($q['rows'] as $index => $label) {
                    $rating = $pick(is_array($value) ? ($value[$index] ?? '') : '', $count);
                    $answers[$id][] = $rating;
                    if (!$rating) $errors[$id] = 'Hãy chọn một mức cho từng dòng.';
                }
            } else {
                $choices = is_array($value) && count($value) <= $count
                    ? array_map(fn($item) => $pick($item, $count), $value) : [];
                $choices = array_values(array_unique($choices));
                $answers[$id] = array_values(array_filter($choices));
                if (!$choices || in_array(0, $choices, true)) {
                    $errors[$id] = 'Hãy chọn phương án có trong danh sách.';
                } elseif (count($choices) > ($q['max'] ?? $count)) {
                    $errors[$id] = 'Chọn tối đa '.$q['max'].' phương án.';
                } elseif (count($choices) > 1 && in_array($q['exclusive'] ?? 0, $choices, true)) {
                    $errors[$id] = 'Phương án không có nhu cầu hoặc chưa có điều kiện phải chọn riêng.';
                }
                if (isset($q['other']) && in_array($q['other'], $choices, true)) $textFields[$id.'_other'] = 240;
            }
        }
    }
    foreach ($textFields as $id => $limit) {
        $value = $input[$id] ?? '';
        $answers[$id] = is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim($value) : '';
        if ((!is_string($value) || !mb_check_encoding($value, 'UTF-8')) || mb_strlen($answers[$id]) > $limit) {
            $errors[$id] = 'Vui lòng nhập nội dung hợp lệ, tối đa '.$limit.' ký tự.';
        }
        if (str_ends_with($id, '_other') && $answers[$id] === '') $errors[$id] = 'Hãy ghi rõ phương án khác.';
    }
    return [$answers, $errors];
}

function research_survey_database(): PDO
{
    $pdo = db();
    try {
        $pdo->query('SELECT id FROM website_research_survey LIMIT 0');
    } catch (PDOException $e) {
        if ((string)$e->getCode() !== '42S02') throw $e;
        $pdo->exec('CREATE TABLE IF NOT EXISTS website_research_survey (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            submission_token CHAR(64) CHARACTER SET ascii NOT NULL UNIQUE,
            form_id CHAR(2) CHARACTER SET ascii NOT NULL,
            answers_json TEXT NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY form_id_id (form_id, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }
    return $pdo;
}

function research_survey_save(PDO $pdo, string $token, string $formId, array $answers): void
{
    $stmt = $pdo->prepare('INSERT INTO website_research_survey (submission_token, form_id, answers_json)
        VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE id = id');
    $stmt->execute([$token, $formId, json_encode($answers, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
}

function research_survey_stats(PDO $pdo, string $formId): array
{
    $stmt = $pdo->prepare('SELECT answers_json FROM website_research_survey WHERE form_id = ?');
    $stmt->execute([$formId]);
    $form = research_survey_forms()[$formId];
    $result = [];
    while (($json = $stmt->fetchColumn()) !== false) {
        $answers = json_decode($json, true);
        foreach ($form['sections'] as $section) {
            foreach ($section['questions'] as $q) {
                $id = $q['id'];
                if (!isset($answers[$id]) || $q['type'] === 'text') continue;
                $values = $answers[$id];
                $groups = $q['type'] === 'matrix' ? array_map(fn($n) => [$n], $values) : [(array)$values];
                foreach ($groups as $index => $group) {
                    $result[$id][$index]['total'] = ($result[$id][$index]['total'] ?? 0) + 1;
                    foreach ($group as $rating) {
                        $counts = &$result[$id][$index]['counts'];
                        $counts[$rating] = ($counts[$rating] ?? 0) + 1;
                        unset($counts);
                    }
                }
            }
        }
    }
    return $result;
}
