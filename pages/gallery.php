<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'Photo Gallery';
$pageDescription = 'Browse photos of academics, sport, events and facilities at ' . setting('school_name');
$activeNav = 'gallery';

try {
    $categories = db_query('SELECT id, name FROM gallery_categories ORDER BY name')->fetchAll();
    $images = db_query(
        "SELECT g.title, g.image_path, gc.name AS category
         FROM gallery g LEFT JOIN gallery_categories gc ON gc.id = g.category_id
         ORDER BY g.created_at DESC"
    )->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Gallery page query failed: ' . $e->getMessage());
    $categories = $images = [];
}
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / Gallery</p>
    <h1>Photo Gallery</h1>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="gallery-filters">
      <button class="filter-chip active" data-filter="all">All</button>
      <?php foreach ($categories as $c): ?>
        <button class="filter-chip" data-filter="<?= e(slugify($c['name'])) ?>"><?= e($c['name']) ?></button>
      <?php endforeach; ?>
    </div>
    <?php if ($images): ?>
    <div class="gallery-grid">
      <?php foreach ($images as $img): ?>
        <div class="gallery-item" data-category="<?= e(slugify($img['category'] ?? '')) ?>">
          <img src="<?= e(upload_url($img['image_path'])) ?>" alt="<?= e($img['title']) ?>">
          <span class="gallery-caption"><?= e($img['title']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
      <p class="form-note text-center">No photos uploaded yet. Add some via Admin &rarr; Gallery.</p>
    <?php endif; ?>
  </div>
</section>
<div class="lightbox">
  <button class="lightbox-close" aria-label="Close">&times;</button>
  <div><img src="" alt=""><p class="lightbox-caption" style="color:var(--color-text-inverse);text-align:center;margin-top:12px;"></p></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
