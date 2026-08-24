<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'Leadership Directory';
$pageDescription = 'Meet the administration, department heads and board of ' . setting('school_name');
$activeNav = 'about';

try {
    $admin = db_query("SELECT full_name, position, biography, photo_path FROM leadership WHERE is_active=1 AND category='administration' ORDER BY sort_order")->fetchAll();
    $depts = db_query("SELECT full_name, position, biography, photo_path FROM leadership WHERE is_active=1 AND category='department' ORDER BY sort_order")->fetchAll();
    $board = db_query("SELECT full_name, position, biography, photo_path FROM leadership WHERE is_active=1 AND category='board' ORDER BY sort_order")->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Leadership page query failed: ' . $e->getMessage());
    $admin = $depts = $board = [];
}

function leader_card(array $l): string {
    $photo = e(upload_url($l['photo_path'] ?: 'https://images.unsplash.com/photo-1560250097-0b93528c311a?auto=format&fit=crop&w=300&q=70'));
    return '<div class="card leader-card"><div class="leader-photo"><img src="' . $photo . '" alt="' . e($l['full_name']) . '"></div>'
        . '<h3>' . e($l['full_name']) . '</h3><div class="leader-role">' . e($l['position']) . '</div>'
        . '<p>' . e($l['biography']) . '</p></div>';
}
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / <a href="<?= url('/pages/about.php') ?>">About</a> / Leadership</p>
    <h1>Leadership Directory</h1>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head"><span class="eyebrow">Administration</span><h2>School administration</h2></div>
    <?php if ($admin): ?>
      <div class="card-grid cols-4"><?php foreach ($admin as $l) echo leader_card($l); ?></div>
    <?php else: ?><p class="form-note">No administration profiles added yet.</p><?php endif; ?>
  </div>
</section>

<section class="section section-alt">
  <div class="container">
    <div class="section-head"><span class="eyebrow">Departments</span><h2>Heads of department</h2></div>
    <?php if ($depts): ?>
      <div class="card-grid cols-4"><?php foreach ($depts as $l) echo leader_card($l); ?></div>
    <?php else: ?><p class="form-note">No department heads added yet.</p><?php endif; ?>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head"><span class="eyebrow">Governance</span><h2>Board of management</h2></div>
    <?php if ($board): ?>
      <div class="card-grid cols-3"><?php foreach ($board as $l) echo leader_card($l); ?></div>
    <?php else: ?><p class="form-note">No board members added yet.</p><?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
