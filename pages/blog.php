<?php
require_once __DIR__ . '/../config/bootstrap.php';

$pageTitle = 'Blog';
$pageDescription = 'Insights, updates and stories from Kangema High School.';

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 9;
$offset = ($page - 1) * $perPage;

try {
    $total = db_query("SELECT COUNT(*) c FROM blogs WHERE status = 'published'")->fetch()['c'];
    $posts = db_query(
        "SELECT b.id, b.title, b.slug, b.excerpt, b.featured_image, b.published_at, u.full_name AS author
         FROM blogs b LEFT JOIN users u ON u.id = b.author_id
         WHERE b.status = 'published' ORDER BY b.published_at DESC LIMIT $perPage OFFSET $offset"
    )->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Blog list query failed: ' . $e->getMessage());
    $posts = []; $total = 0;
}
$totalPages = max(1, (int) ceil($total / $perPage));

require __DIR__ . '/../includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <div class="section-head"><span class="eyebrow">News &amp; Updates</span><h1>Our Blog</h1><p>Insights, achievements and stories from the Kangema High School community.</p></div>
  </div>
</section>

<section class="section">
  <div class="container">
    <?php if ($posts): ?>
    <div class="card-grid cols-3">
      <?php foreach ($posts as $post): ?>
        <a href="<?= url('/pages/article.php?slug=' . urlencode($post['slug'])) ?>" class="card" style="text-decoration:none;color:inherit;overflow:hidden;">
          <div style="aspect-ratio:16/9;background:var(--color-surface-alt);overflow:hidden;">
            <?php if ($post['featured_image']): ?>
              <img src="<?= e(upload_url($post['featured_image'])) ?>" alt="<?= e($post['title']) ?>" style="width:100%;height:100%;object-fit:cover;display:block;">
            <?php else: ?>
              <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;"><span style="font-size:2.5rem;">&#128221;</span></div>
            <?php endif; ?>
          </div>
          <div style="padding:20px;">
            <div style="font-size:0.8rem;color:var(--color-text-muted);margin-bottom:6px;"><?= e(format_date($post['published_at'])) ?><?php if ($post['author']): ?> &middot; <?= e($post['author']) ?><?php endif; ?></div>
            <h3 style="margin:0 0 8px;font-size:1.05rem;"><?= e($post['title']) ?></h3>
            <?php if ($post['excerpt']): ?><p style="font-size:0.9rem;color:var(--color-text-muted);margin:0;"><?= e(mb_strimwidth($post['excerpt'], 0, 140, '...')) ?></p><?php endif; ?>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
    <?php if ($totalPages > 1): ?>
      <div style="display:flex;gap:8px;justify-content:center;margin-top:32px;">
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
          <a href="?page=<?= $p ?>" class="btn btn-ghost btn-sm" style="<?= $p === $page ? 'background:var(--color-primary);color:#fff;' : '' ?>"><?= $p ?></a>
        <?php endfor; ?>
      </div>
    <?php endif; ?>
    <?php else: ?>
      <p class="form-note" style="text-align:center;">No blog posts published yet. Check back soon.</p>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
