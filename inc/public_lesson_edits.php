<?php

function gddp_lesson_source(string $key): ?array {
    $root = dirname(__DIR__);
    $file = $root.'/hoclieu/'.$key.'/lesson.json';
    if (!is_file($file)) $file = $root.'/public/hoclieu/'.$key.'/lesson.json';
    $raw = is_file($file) ? file_get_contents($file) : false;
    $lesson = $raw !== false ? json_decode($raw, true) : null;
    return is_array($lesson) ? ['lesson'=>$lesson, 'hash'=>hash('sha256', $raw)] : null;
}

function gddp_lesson_edit_schema(): void {
    db()->exec("CREATE TABLE IF NOT EXISTS public_lesson_edits (
        lesson_key VARCHAR(100) PRIMARY KEY,
        source_hash CHAR(64) NOT NULL,
        revision INT UNSIGNED NOT NULL DEFAULT 0,
        draft MEDIUMTEXT NULL,
        published MEDIUMTEXT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function gddp_lesson_edit_row(string $key, bool $lock = false): array {
    $query = db()->prepare('SELECT * FROM public_lesson_edits WHERE lesson_key=?'.($lock ? ' FOR UPDATE' : ''));
    $query->execute([$key]);
    return $query->fetch() ?: [];
}

function gddp_lesson_edit_fields(array &$lesson): array {
    $fields = [];
    if (is_string($lesson['subtitle'] ?? null)) $fields['subtitle'] = &$lesson['subtitle'];
    foreach ($lesson['sections'] as $i=>&$section) {
        $fields['section:'.$i] = &$section['title'];
        foreach ($section['blocks'] as $j=>&$block) {
            if (in_array($block['type'], ['p','question','discussion','source_note','updated_evidence','P','B','Q','H2','H3','NOTE','UPDATE'], true)
                && is_string($block['text'] ?? null)) {
                $fields['text:'.$i.':'.$j] = &$block['text'];
            }
        }
        unset($block);
    }
    unset($section);
    return $fields;
}

function gddp_lesson_public_data(string $key, array $source): array {
    $lesson = $source['lesson'];
    try {
        $row = gddp_lesson_edit_row($key);
    } catch (PDOException $error) {
        // The bundled lesson remains available before the editor initializes its table.
        if ($error->getCode() !== '42S02') error_log($error->getMessage());
        return $lesson;
    }
    if (($row['source_hash'] ?? null) !== $source['hash'] || $row['published'] === null) return $lesson;
    $fields = gddp_lesson_edit_fields($lesson);
    foreach (json_decode($row['published'], true) ?: [] as $field=>$value) {
        if (array_key_exists($field, $fields) && is_string($value)) $fields[$field] = $value;
    }
    return $lesson;
}
