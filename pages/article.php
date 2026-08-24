<?php
require_once __DIR__ . '/../config/bootstrap.php';
$activeNav = 'news';

$slug = $_GET['slug'] ?? '';
try {
    $article = db_query(
        "SELECT n.*, c.name AS category, u.full_name AS author_name
         FROM news n LEFT JOIN news_categories c ON c.id = n.category_id
         LEFT JOIN users u ON u.id = n.author_id
         WHERE n.slug = ? AND n.status = 'published' LIMIT 1",
        [$slug]
    )->fetch();
} catch (Throwable $e) {
    khs_log('app', 'Article page query failed: ' . $e->getMessage());
    $article = null;
}

if (!$article) {
    http_response_code(404);
    $pageTitle = 'Article Not Found';
    require __DIR__ . '/../includes/header.php';
    echo '<div class="section container text-center"><h1>Article not found</h1><p><a href="' . e(url('/pages/news.php')) . '">Back to News</a></p></div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$pageTitle = $article['seo_title'] ?: $article['title'];
$stripped = strip_tags($article['content']);
$pageDescription = $article['seo_description'] ?: (function_exists('mb_substr') ? mb_substr($stripped, 0, 160) : substr($stripped, 0, 160));
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / <a href="<?= url('/pages/news.php') ?>">News</a> / <?= e($article['title']) ?></p>
    <h1><?= e($article['title']) ?></h1>
  </div>
</section>
<section class="section">
  <div class="container" style="max-width:780px;">
    <div class="article-meta">
      <span>&#128100; <?= e($article['author_name'] ?? 'Administration') ?></span>
      <span>&#128197; <?= e(format_date($article['published_at'])) ?></span>
      <?php if ($article['category']): ?><span class="card-tag"><?= e($article['category']) ?></span><?php endif; ?>
    </div>
    <?php if ($article['featured_image']): ?>
      <div class="card-media" style="height:340px;border-radius:var(--radius-md);overflow:hidden;margin-bottom:24px;">
        <img src="<?= e(upload_url($article['featured_image'])) ?>" alt="<?= e($article['title']) ?>">
      </div>
    <?php endif; ?>
    <div style="font-size:1.02rem;line-height:1.75;"><?= nl2br(e($article['content'])) ?></div>
    <p style="margin-top:32px;"><a href="<?= url('/pages/news.php') ?>" class="btn btn-ghost">&larr; Back to all news</a></p>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
