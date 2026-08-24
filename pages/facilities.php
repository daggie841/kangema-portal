<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'Facilities';
$pageDescription = 'Explore the facilities and infrastructure at ' . setting('school_name');
$activeNav = 'facilities';

try {
    $facilities = db_query('SELECT id, name, description, status, cover_image, date_added FROM facilities ORDER BY created_at DESC')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Facilities page query failed: ' . $e->getMessage());
    $facilities = [];
}

$statusBadge = [
    'operational' => ['badge-success', 'Operational'],
    'upgrade_in_progress' => ['badge-warning', 'Upgrade in Progress'],
    'planned' => ['badge-info', 'Planned'],
];
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / Facilities</p>
    <h1>Facilities &amp; Infrastructure</h1>
    <p>Modern, well-maintained facilities supporting academics, boarding life and sport.</p>
  </div>
</section>
<section class="section">
  <div class="container">
    <?php if ($facilities): ?>
    <div class="card-grid cols-3">
      <?php foreach ($facilities as $f): [$cls, $label] = $statusBadge[$f['status']] ?? ['badge-info', $f['status']]; ?>
        <div class="card">
          <div class="card-media"><img src="<?= e(upload_url($f['cover_image'] ?: 'https://images.unsplash.com/photo-1580582932707-520aed937b7b?auto=format&fit=crop&w=600&q=70')) ?>" alt="<?= e($f['name']) ?>"></div>
          <div class="card-body">
            <h3><?= e($f['name']) ?></h3>
            <p><?= e($f['description']) ?></p>
            <div class="card-meta"><span class="badge <?= $cls ?>"><?= e($label) ?></span><?= $f['date_added'] ? '<span>' . e(format_date($f['date_added'], 'M Y')) . '</span>' : '' ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
      <p class="form-note text-center">No facilities added yet. Add them via Admin &rarr; Facilities.</p>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
