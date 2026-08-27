<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'News & Events';
$pageDescription = 'Latest news and announcements from ' . setting('school_name');
$activeNav = 'news';

$categoryFilter = $_GET['category'] ?? '';

try {
    $categories = db_query('SELECT id, name FROM news_categories ORDER BY name')->fetchAll();
    if ($categoryFilter) {
        $articles = db_query(
            "SELECT n.title, n.slug, n.featured_image, n.published_at, c.name AS category,
                    SUBSTRING(n.content, 1, 140) AS excerpt
             FROM news n LEFT JOIN news_categories c ON c.id = n.category_id
             WHERE n.status = 'published' AND c.name = ? ORDER BY n.published_at DESC",
            [$categoryFilter]
        )->fetchAll();
    } else {
        $articles = db_query(
            "SELECT n.title, n.slug, n.featured_image, n.published_at, c.name AS category,
                    SUBSTRING(n.content, 1, 140) AS excerpt
             FROM news n LEFT JOIN news_categories c ON c.id = n.category_id
             WHERE n.status = 'published' ORDER BY n.published_at DESC"
        )->fetchAll();
    }
} catch (Throwable $e) {
    khs_log('app', 'News page query failed: ' . $e->getMessage());
    $categories = $articles = [];
}
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / News &amp; Events</p>
    <h1>News &amp; Announcements</h1>
  </div>
</section>
<section class="section news-section">
  <div class="container">
    <div class="gallery-filters">
      <a href="<?= url('/pages/news.php') ?>" class="filter-chip <?= $categoryFilter === '' ? 'active' : '' ?>">All</a>
      <?php foreach ($categories as $c): ?>
        <a href="<?= url('/pages/news.php?category=') ?><?= urlencode($c['name']) ?>" class="filter-chip <?= $categoryFilter === $c['name'] ? 'active' : '' ?>"><?= e($c['name']) ?></a>
      <?php endforeach; ?>
    </div>
    <?php if ($articles): ?>
    <div class="card-grid cols-3">
      <?php foreach ($articles as $n): ?>
        <div class="card">
          <div class="card-media"><img src="<?= e(upload_url($n['featured_image'] ?: 'https://images.unsplash.com/photo-1523580494863-6f3031224c94?auto=format&fit=crop&w=500&q=70')) ?>" alt="<?= e($n['title']) ?>"></div>
          <div class="card-body">
            <span class="card-tag"><?= e($n['category'] ?? 'News') ?></span>
            <h3><a href="<?= url('/pages/article.php?slug=') ?><?= urlencode($n['slug']) ?>"><?= e($n['title']) ?></a></h3>
            <p class="card-highlight"><?php $excerpt = rtrim($n['excerpt']); echo e($excerpt) . (mb_strlen($excerpt) >= 140 ? '&hellip;' : ''); ?></p>
            <a class="card-link" href="<?= url('/pages/article.php?slug=') ?><?= urlencode($n['slug']) ?>">Read More</a>
            <div class="card-meta"><span><?= e(format_date($n['published_at'])) ?></span></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
      <p class="form-note text-center">No published articles in this category yet.</p>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
