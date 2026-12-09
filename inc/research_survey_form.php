<?php

function research_survey_error(array $errors, string $id): void
{
    if (isset($errors[$id])) echo '<p class="survey-error" id="error-'.$id.'">'.e($errors[$id]).'</p>';
}

function research_survey_question(array $q, array $answers, array $errors): void
{
    $id = $q['id'];
    $value = $answers[$id] ?? null;
    $description = isset($errors[$id]) ? ' aria-describedby="error-'.$id.'"' : '';
    ?>
    <fieldset class="research-question"<?= $description ?>>
        <legend>Câu <?= $q['number'] ?>. <?= e($q['prompt']) ?></legend>
        <?php if ($q['type'] === 'text'): ?>
            <textarea name="<?= $id ?>" rows="3" maxlength="1500" aria-label="<?= e($q['prompt']) ?>" placeholder="Không bắt buộc"><?= e($value ?? '') ?></textarea>
        <?php elseif ($q['type'] === 'matrix'): ?>
            <p class="survey-help">Chọn một mức cho từng dòng. Dùng “Chưa đánh giá” nếu chưa có trải nghiệm.</p>
            <?php foreach ($q['rows'] as $i => $label): ?>
                <fieldset class="research-matrix">
                    <legend><?= e($label) ?></legend>
                    <div class="research-levels">
                        <?php foreach ($q['options'] as $index => $option): $choice = $index + 1; ?>
                            <label class="research-choice research-tone-<?= $choice ?>">
                                <input type="radio" name="<?= $id ?>[<?= $i ?>]" value="<?= $choice ?>"<?= ($value[$i] ?? 0) === $choice ? ' checked' : '' ?>>
                                <span><?= e($option) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            <?php endforeach; ?>
        <?php else: ?>
            <?php $multi = $q['type'] === 'multi'; ?>
            <p class="survey-help"><?= $multi ? (isset($q['max']) ? 'Chọn tối đa '.$q['max'].' phương án.' : 'Có thể chọn nhiều phương án.') : 'Chọn một phương án.' ?></p>
            <div class="research-options">
                <?php foreach ($q['options'] as $index => $option): $choice = $index + 1; ?>
                    <label class="research-choice research-tone-<?= min($choice, 6) ?>">
                        <input type="<?= $multi ? 'checkbox' : 'radio' ?>" name="<?= $id ?><?= $multi ? '[]' : '' ?>" value="<?= $choice ?>"
                            <?= ($multi ? in_array($choice, $value ?? [], true) : $value === $choice) ? ' checked' : '' ?>>
                        <span><?= e($option) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if (isset($q['other'])): ?>
                <label class="survey-role" for="<?= $id ?>_other">Ghi rõ nếu chọn phương án khác</label>
                <input type="text" id="<?= $id ?>_other" name="<?= $id ?>_other" maxlength="240" value="<?= e($answers[$id.'_other'] ?? '') ?>">
                <?php research_survey_error($errors, $id.'_other'); ?>
            <?php endif; ?>
        <?php endif; ?>
        <?php research_survey_error($errors, $id); ?>
    </fieldset>
    <?php
}

function research_survey_chart(array $q, array $result): void
{
    if (!$result) return;
    $matrix = $q['type'] === 'matrix';
    ?>
    <details class="survey-card research-chart"<?= $q['number'] === 1 ? ' open' : '' ?>>
        <summary>Câu <?= $q['number'] ?>. <?= e($q['prompt']) ?></summary>
        <?php if ($q['type'] === 'multi'): ?><p class="survey-help">Tỷ lệ người trả lời chọn từng phương án. Các tỷ lệ có thể cộng vượt 100%.</p><?php endif; ?>
        <?php foreach ($result as $index => $group): ?>
            <?php if ($matrix): ?><h3><?= e($q['rows'][$index]) ?></h3><?php endif; ?>
            <?php if ($matrix): ?>
                <div class="research-stacked" aria-hidden="true">
                    <?php foreach ($q['options'] as $j => $label):
                        $ratio = 100 * ($group['counts'][$j + 1] ?? 0) / $group['total'];
                        if ($ratio > 0): ?><span class="research-tone-<?= $j + 1 ?>" style="width:<?= $ratio ?>%"></span><?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <ul class="research-chart-key">
                    <?php foreach ($q['options'] as $j => $label):
                        $ratio = 100 * ($group['counts'][$j + 1] ?? 0) / $group['total'];
                        ?><li class="research-tone-<?= $j + 1 ?>"><?= e($label) ?> <strong><?= number_format($ratio, 1, ',', '.') ?>%</strong></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <ul>
                    <?php foreach ($q['options'] as $j => $label) {
                        survey_public_percent($label, $group['counts'][$j + 1] ?? 0, $group['total'], min($j + 1, 6));
                    } ?>
                </ul>
            <?php endif; ?>
        <?php endforeach; ?>
    </details>
    <?php
}
