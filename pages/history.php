<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'School History';
$pageDescription = 'The founding story and milestones of ' . setting('school_name');
$activeNav = 'about';

try {
    $milestones = db_query('SELECT era_label, title, description FROM school_history ORDER BY sort_order')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'History page query failed: ' . $e->getMessage());
    $milestones = [];
}
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / <a href="<?= url('/pages/about.php') ?>">About</a> / History</p>
    <h1>Our History</h1>
    <p>Milestones in the growth of <?= e(setting('school_name')) ?>.</p>
  </div>
</section>
<section class="section">
  <div class="container">
    <?php if ($milestones): ?>
      <div class="timeline" style="max-width:720px;margin:0 auto;">
        <?php foreach ($milestones as $m): ?>
          <div class="timeline-item">
            <div class="timeline-year"><?= e($m['era_label']) ?></div>
            <h4><?= e($m['title']) ?></h4>
            <p><?= e($m['description']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="form-note text-center">No history milestones added yet. Add them via Admin &rarr; History &amp; Leadership.</p>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
