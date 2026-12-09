<?php

function gddp_lesson_share_dialog(string $key, string $title): string
{
    ob_start();
    ?>
<dialog class="lesson-share-dialog" id="lessonShareDialog" aria-labelledby="lessonShareTitle"
    data-url="/bai-hoc.php?lesson=<?= rawurlencode($key) ?>" data-title="<?= e($title) ?>">
    <header>
        <h2 id="lessonShareTitle">Chia sẻ bài học</h2>
        <form method="dialog"><button type="submit" aria-label="Đóng">&times;</button></form>
    </header>
    <button class="lesson-share-copy" type="button" data-share-copy autofocus>Sao chép liên kết</button>
    <div class="lesson-share-links" role="group" aria-label="Mạng xã hội">
        <a data-share-network="facebook" target="_blank" rel="noopener noreferrer">Facebook</a>
        <a data-share-network="zalo" target="_blank" rel="noopener noreferrer">Zalo</a>
        <a data-share-network="threads" target="_blank" rel="noopener noreferrer">Threads</a>
        <a data-share-network="x" target="_blank" rel="noopener noreferrer">X</a>
    </div>
    <button class="lesson-share-native" type="button" data-share-native hidden>Chia sẻ qua ứng dụng khác</button>
    <input data-share-url type="url" readonly aria-label="Liên kết bài học" hidden>
    <p data-share-status role="status"></p>
</dialog>
<script src="/assets/js/lesson-share.js?v=1" defer></script>
    <?php
    return ob_get_clean();
}
