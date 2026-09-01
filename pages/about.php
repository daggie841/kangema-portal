<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'About the School';
$pageDescription = "Learn about {$_SERVER['HTTP_HOST']}'s vision, mission and leadership.";
$activeNav = 'about';

try {
    $leaders = db_query("SELECT full_name, position, biography, photo_path FROM leadership WHERE is_active = 1 AND category = 'administration' ORDER BY sort_order LIMIT 4")->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'About page query failed: ' . $e->getMessage());
    $leaders = [];
}

require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero" style="background-image:url('<?= e(url('/uploads/logo.webp')) ?>');">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / About</p>
    <h1>About <?= e(setting('school_name')) ?></h1>
    <p>Our story, our values, and the people who lead us.</p>
  </div>
</section>

<section class="section section-alt">
  <div class="container card-grid cols-2">
    <div class="panel">
      <span class="eyebrow">Vision</span>
      <h2 style="font-size:1.4rem;"><?= e(setting('vision', 'A centre of academic excellence and integrity (placeholder — set in Admin > Settings)')) ?></h2>
    </div>
    <div class="panel">
      <span class="eyebrow">Mission</span>
      <h2 style="font-size:1.4rem;"><?= e(setting('mission', 'Nurturing every learner\'s full potential (placeholder — set in Admin > Settings)')) ?></h2>
    </div>
  </div>
  <div class="container" style="margin-top:26px;">
    <div class="panel">
      <span class="eyebrow">School Motto</span>
      <p style="margin-top:14px;font-style:italic;color:var(--color-primary);font-family:var(--font-display);">&ldquo;<?= e(setting('school_motto')) ?>&rdquo;</p>
    </div>
  </div>
</section>

<section class="section" id="leadership">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">Our People</span>
      <h2>School leadership</h2>
    </div>
    <?php if ($leaders): ?>
    <div class="card-grid cols-4">
      <?php foreach ($leaders as $l): ?>
        <div class="card leader-card">
          <div class="leader-photo"><img src="<?= e(upload_url($l['photo_path'] ?: 'https://images.unsplash.com/photo-1560250097-0b93528c311a?auto=format&fit=crop&w=300&q=70')) ?>" alt="<?= e($l['full_name']) ?>"></div>
          <h3><?= e($l['full_name']) ?></h3>
          <div class="leader-role"><?= e($l['position']) ?></div>
          <p><?= e($l['biography']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
      <p class="form-note text-center">Leadership profiles will appear here once added via the admin dashboard.</p>
    <?php endif; ?>
    <div class="text-center"><a href="<?= url('/pages/leadership.php') ?>" class="btn btn-ghost">View Full Leadership Directory &rarr;</a></div>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
