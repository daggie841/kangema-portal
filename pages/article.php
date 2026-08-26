<?php
require_once __DIR__ . '/../config/bootstrap.php';

$slug = trim($_GET['slug'] ?? '');

try {
    $post = db_query(
        "SELECT b.*, u.full_name AS author FROM blogs b LEFT JOIN users u ON u.id = b.author_id WHERE b.slug = ? AND b.status = 'published'",
        [$slug]
    )->fetch();
} catch (Throwable $e) {
    khs_log('app', 'Blog article query failed: ' . $e->getMessage());
    $post = null;
}

if (!$post) {
    redirect('/pages/blog.php');
}

$pageTitle = $post['seo_title'] ?: $post['title'];
$pageDescription = $post['seo_description'] ?: $post['excerpt'] ?: '';
$blocks = json_decode($post['content_blocks'] ?? '[]', true) ?: [];

require __DIR__ . '/../includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">Blog</span>
      <h1><?= e($post['title']) ?></h1>
      <?php if ($post['published_at']): ?><p style="color:var(--color-text-muted);"><?= e(format_date($post['published_at'])) ?><?php if ($post['author']): ?> &middot; By <?= e($post['author']) ?><?php endif; ?></p><?php endif; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container" style="max-width:780px;">
    <?php if ($post['featured_image']): ?>
      <img src="<?= e(upload_url($post['featured_image'])) ?>" alt="<?= e($post['title']) ?>" style="width:100%;border-radius:var(--radius-md);margin-bottom:28px;display:block;">
    <?php endif; ?>

    <article class="blog-content">
      <?php foreach ($blocks as $block): ?>
        <?php if ($block['type'] === 'text'): ?>
          <div class="blog-text"><?= $block['content'] ?></div>
        <?php elseif ($block['type'] === 'image'): ?>
          <figure class="blog-figure">
            <img src="<?= e(upload_url($block['src'])) ?>" alt="<?= e($block['alt'] ?? '') ?>" loading="lazy">
            <?php if (!empty($block['caption'])): ?>
              <figcaption><?= e($block['caption']) ?></figcaption>
            <?php endif; ?>
          </figure>
        <?php endif; ?>
      <?php endforeach; ?>
    </article>

    <div style="margin-top:40px;text-align:center;">
      <a href="<?= url('/pages/blog.php') ?>" class="btn btn-ghost">&larr; Back to Blog</a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
