<?php
$siteRoot = is_file(__DIR__.'/inc/site_ui.php') ? __DIR__ : dirname(__DIR__);
require_once $siteRoot.'/inc/site_ui.php';
require $siteRoot.'/config/config.php';
require_once $siteRoot.'/inc/civil_resources.php';

$groups = [
    'le-hoi' => 'Các lễ hội',
    'phong-tuc' => 'Phong tục tập quán',
    'dat-nguoi' => 'Đất và người',
    'am-thuc' => 'Ẩm thực',
    'hu-tuc' => 'Xóa bỏ hủ tục',
];
$key = (string)($_GET['nhom'] ?? 'le-hoi');
$key = isset($groups[$key]) ? $key : 'le-hoi';
$slug = (string)($_GET['bai'] ?? '');
$id = (int)($_GET['post'] ?? 0);

$articlesPath = $siteRoot.'/inc/discovery_articles.json';
$localArticles = is_file($articlesPath)
    ? json_decode(file_get_contents($articlesPath), true, 512, JSON_THROW_ON_ERROR)
    : [];
$articles = array_filter($localArticles, static fn($article) => $article['category'] === $key);
$article = $slug !== '' ? ($articles[$slug] ?? null) : null;

$posts = [];
try {
    $statement = db()->prepare(
        'SELECT id,title,summary,body FROM discovery_posts WHERE category=? AND published=1 ORDER BY id DESC'
    );
    $statement->execute([$key]);
    $posts = $statement->fetchAll();
} catch (PDOException $exception) {
    // A hosting installation may not yet have the optional admin posts table.
}
$post = $id ? (array_column($posts, null, 'id')[$id] ?? null) : null;

$items = [];
$festival = ['578','591','773','777','789','796','806'];
$custom = ['585','793','799','802','810'];
foreach (civil_directory_items(civil_catalog()) as $item) {
    $itemId = (string)$item['id'];
    $category = 'hu-tuc';
    if (in_array($itemId, $festival, true)) {
        $category = 'le-hoi';
    } elseif (in_array($itemId, $custom, true)) {
        $category = 'phong-tuc';
    } elseif ($itemId === '588') {
        $category = 'dat-nguoi';
    }
    if ($category === $key) {
        $items[] = $item;
    }
}

$notFound = $slug !== '' ? !$article : ($id && !$post);
if ($notFound) {
    http_response_code(404);
}
$legalSource = 'https://xaydungchinhsach.chinhphu.vn/toan-van-nghi-quyet-so-1684-nq-ubtvqh15-sap-xep-cac-dvhc-cap-xa-cua-tinh-tuyen-quang-nam-2025-119250616211706973.htm';
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= e($article['title'] ?? $post['title'] ?? $groups[$key]) ?></title>
  <link rel="stylesheet" href="/assets/css/site-ui.css">
  <style>
    body{margin:0;background:#f2f7f3;font:16px/1.6 system-ui;color:#183c38}
    main{max-width:1200px;margin:auto;padding:16px 24px}
    .discover-sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip-path:inset(50%);white-space:nowrap;border:0}
    .discover-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(240px,100%),1fr));gap:16px}
    .discover-card{display:block;background:white;border:1px solid #cbded4;border-radius:14px;overflow:hidden;color:#176047;text-decoration:none}
    .discover-card img{display:block;width:100%;height:auto;aspect-ratio:16/9;object-fit:cover;background:#e6eee9}
    .discover-card.discover-outreach img{object-fit:contain}
    .discover-card div{padding:16px}
    .discover-card h2{font-size:19px;margin:0}
    .discover-card p,.discover-card small{color:#526b65}
    .discover-detail{max-width:820px;margin:12px auto 36px;background:white;border:1px solid #cbded4;border-radius:14px;padding:clamp(18px,4vw,36px);overflow-wrap:anywhere}
    .discover-detail h1{font-size:clamp(1.6rem,4vw,2.45rem);line-height:1.2;margin:.3em 0 .55em}
    .discover-detail figure{margin:24px 0}
    .discover-detail img{display:block;width:100%;height:auto;border-radius:10px}
    .discover-detail figcaption{font-size:.9rem;color:#526b65;margin-top:7px}
    .discover-detail a,.discover-back{color:#176047}
    .discover-lead{font-size:1.12rem;color:#36554c}
    .discover-location{margin:.2em 0;color:#526b65}
    .discover-sources{margin-top:24px;border-top:1px solid #cbded4;padding-top:8px}
    .discover-detail section h2,.discover-sources h2{font-size:1.2rem}
    .discover-detail section h2{margin-bottom:.25em}
    .discover-detail section p{margin-top:.25em}
    .discover-reference{margin-left:.18em}
    .discover-sources li:target{background:#e8f4ed;outline:2px solid #7cb89b;outline-offset:2px}
    .discover-body{white-space:pre-wrap}
  </style>
</head>
<body>
<?php gddp_header(); ?>
<main>
<?php if ($article): ?>
  <a class="discover-back" href="?nhom=<?= e($key) ?>">← <?= e($groups[$key]) ?></a>
  <article class="discover-detail">
    <header>
      <h1><?= e($article['title']) ?></h1>
      <p class="discover-location"><?= e($article['location']) ?></p>
      <p class="discover-lead"><?= e($article['summary']) ?></p>
    </header>
    <figure>
      <img src="<?= e($article['cover']['src']) ?>" alt="<?= e($article['cover']['alt']) ?>" width="640" height="360" decoding="async">
      <figcaption>
        <?= e($article['cover']['caption']) ?> · <a href="<?= e($article['cover']['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($article['cover']['credit']) ?></a>
      </figcaption>
    </figure>
    <?php foreach ($article['sections'] ?? [] as $section): ?>
      <section>
        <h2><?= e($section['heading']) ?></h2>
        <p><?= e($section['text']) ?>
          <?php foreach ($section['refs'] as $reference): $number = $reference + 1; ?>
            <sup class="discover-reference"><a href="#discovery-source-<?= $number ?>" aria-label="Nguồn <?= $number ?>">[<?= $number ?>]</a></sup>
          <?php endforeach; ?>
        </p>
      </section>
    <?php endforeach; ?>
    <?php foreach ($article['paragraphs'] ?? [] as $paragraph): ?>
      <p><?= e($paragraph) ?></p>
    <?php endforeach; ?>
    <?php if (isset($article['location_note'])): ?>
      <p><em><?= e($article['location_note']) ?></em></p>
    <?php endif; ?>
    <footer class="discover-sources">
      <h2>Nguồn biên tập</h2>
      <ol>
        <?php foreach ($article['sources'] as $index => $source): ?>
          <li id="discovery-source-<?= $index + 1 ?>"><?= e($source['publisher']) ?> · <a href="<?= e($source['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($source['title']) ?></a></li>
        <?php endforeach; ?>
        <?php if (!in_array($legalSource, array_column($article['sources'], 'url'), true)): ?>
          <li><a href="<?= e($legalSource) ?>" target="_blank" rel="noopener noreferrer">Nghị quyết 1684/NQ-UBTVQH15 về địa danh hành chính</a></li>
        <?php endif; ?>
      </ol>
    </footer>
  </article>
<?php elseif ($notFound): ?>
  <h1>Không tìm thấy bài viết</h1>
  <a class="discover-back" href="?nhom=<?= e($key) ?>">← <?= e($groups[$key]) ?></a>
<?php elseif ($post): ?>
  <a class="discover-back" href="?nhom=<?= e($key) ?>">← Về danh mục</a>
  <article class="discover-detail">
    <h1><?= e($post['title']) ?></h1>
    <div class="discover-body"><?= e($post['body']) ?></div>
  </article>
<?php else: ?>
  <h1 class="discover-sr-only"><?= e($groups[$key]) ?></h1>
  <div class="discover-grid">
    <?php foreach ($posts as $p): ?>
      <a class="discover-card" href="?nhom=<?= e($key) ?>&amp;post=<?= (int)$p['id'] ?>">
        <div><h2><?= e($p['title']) ?></h2><p><?= e($p['summary']) ?></p></div>
      </a>
    <?php endforeach; ?>
    <?php foreach ($articles as $articleSlug => $entry): ?>
      <a class="discover-card" href="?nhom=<?= e($key) ?>&amp;bai=<?= e($articleSlug) ?>">
        <img loading="lazy" decoding="async" width="640" height="360" src="<?= e($entry['cover']['src']) ?>" alt="">
        <div>
          <h2><?= e($entry['title']) ?></h2>
          <p><?= e($entry['summary']) ?></p>
          <small><?= e($entry['location']) ?></small>
        </div>
      </a>
    <?php endforeach; ?>
    <?php foreach ($items as $item): ?>
      <a class="discover-card<?= $key === 'hu-tuc' ? ' discover-outreach' : '' ?>" href="/nep-song-van-minh.php?bai=<?= e($item['id']) ?>&amp;tab=<?= e($key) ?>">
        <?php if (!empty($item['thumbnail']['src'])): ?>
          <img loading="lazy" decoding="async" width="640" height="360" src="<?= e($item['thumbnail']['src']) ?>" alt="">
        <?php endif; ?>
        <div>
          <h2><?= e($item['title']) ?></h2>
          <p><?= e($item['description']) ?></p>
          <small>Tư liệu Nếp sống văn minh</small>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
  <?php if (!$posts && !$articles && !$items): ?>
    <p>Chưa có bài viết trong chủ đề này.</p>
  <?php endif; ?>
<?php endif; ?>
</main>
</body>
</html>
