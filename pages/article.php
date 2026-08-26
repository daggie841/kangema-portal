<?php
require_once __DIR__ . '/../config/bootstrap.php';

$slug = trim($_GET['slug'] ?? '');
$article = null;
$source = '';

try {
    // Try blogs first
    $article = db_query(
        "SELECT b.*, u.full_name AS author, 'blog' AS src FROM blogs b LEFT JOIN users u ON u.id = b.author_id WHERE b.slug = ? AND b.status = 'published'",
        [$slug]
    )->fetch();
    if ($article) {
        $source = 'blog';
    }
} catch (Throwable $e) {
    khs_log('app', 'Article query failed (blogs): ' . $e->getMessage());
}

if (!$article) {
    try {
        // Try news
        $article = db_query(
            "SELECT n.*, c.name AS category, 'news' AS src FROM news n LEFT JOIN news_categories c ON c.id = n.category_id WHERE n.slug = ? AND n.status = 'published'",
            [$slug]
        )->fetch();
        if ($article) {
            $source = 'news';
        }
    } catch (Throwable $e) {
        khs_log('app', 'Article query failed (news): ' . $e->getMessage());
    }
}

if (!$article) {
    redirect('/pages/blog.php');
}

$pageTitle = $article['seo_title'] ?? $article['title'];
$pageDescription = $article['seo_description'] ?? $article['excerpt'] ?? '';

require __DIR__ . '/../includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <p class="breadcrumb">
      <a href="<?= url('/index.php') ?>">Home</a> /
      <?php if ($source === 'blog'): ?>
        <a href="<?= url('/pages/blog.php') ?>">Blog</a> /
      <?php else: ?>
        <a href="<?= url('/pages/news.php') ?>">News</a> /
      <?php endif; ?>
    </p>
    <div class="section-head">
      <span class="eyebrow"><?= $source === 'blog' ? 'Blog' : 'News' ?></span>
      <h1><?= e($article['title']) ?></h1>
      <?php if ($article['published_at']): ?><p style="color:var(--color-text-muted);"><?= e(format_date($article['published_at'])) ?><?php if (!empty($article['author'])): ?> &middot; By <?= e($article['author']) ?><?php endif; ?><?php if ($source === 'news' && !empty($article['category'])): ?> &middot; <?= e($article['category']) ?><?php endif; ?></p><?php endif; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container" style="max-width:780px;">
    <?php if (!empty($article['featured_image'])): ?>
      <img src="<?= e(upload_url($article['featured_image'])) ?>" alt="<?= e($article['title']) ?>" style="width:100%;border-radius:var(--radius-md);margin-bottom:28px;display:block;">
    <?php endif; ?>

    <article class="blog-content">
      <?php if ($source === 'blog'):
        $blocks = json_decode($article['content_blocks'] ?? '[]', true) ?: [];
        foreach ($blocks as $block):
          if ($block['type'] === 'text'): ?>
            <div class="blog-text"><?= $block['content'] ?></div>
          <?php elseif ($block['type'] === 'image'): ?>
            <figure class="blog-figure">
              <img src="<?= e(upload_url($block['src'])) ?>" alt="<?= e($block['alt'] ?? '') ?>" loading="lazy">
              <?php if (!empty($block['caption'])): ?>
                <figcaption><?= e($block['caption']) ?></figcaption>
              <?php endif; ?>
            </figure>
          <?php endif;
        endforeach;
      else: ?>
        <div class="blog-text"><?= $article['content'] ?></div>
      <?php endif; ?>
    </article>

    <div style="margin-top:40px;text-align:center;">
      <?php if ($source === 'blog'): ?>
        <a href="<?= url('/pages/blog.php') ?>" class="btn btn-ghost">&larr; Back to Blog</a>
      <?php else: ?>
        <a href="<?= url('/pages/news.php') ?>" class="btn btn-ghost">&larr; Back to News</a>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
