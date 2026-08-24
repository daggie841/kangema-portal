<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'Alumni';
$pageDescription = 'Alumni stories and registration network for ' . setting('school_name');
$activeNav = 'alumni';

try {
    $stories = db_query("SELECT full_name, graduation_year, story, photo_path FROM alumni WHERE is_public = 1 AND story IS NOT NULL ORDER BY created_at DESC LIMIT 4")->fetchAll();
    $events = db_query('SELECT title, description, event_date FROM alumni_events ORDER BY event_date DESC LIMIT 3')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Alumni page query failed: ' . $e->getMessage());
    $stories = $events = [];
}
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / Alumni</p>
    <h1>Alumni</h1>
    <p>Celebrating the achievements and continued contribution of <?= e(setting('school_name')) ?> graduates.</p>
  </div>
</section>

<?php if ($stories): ?>
<section class="section section-alt">
  <div class="container">
    <div class="section-head"><span class="eyebrow">Stories</span><h2>Alumni stories</h2></div>
    <div class="card-grid cols-2">
      <?php foreach ($stories as $s): ?>
        <div class="card" style="display:flex;flex-direction:row;">
          <div class="card-media" style="width:150px;flex-shrink:0;height:auto;"><img src="<?= e(upload_url($s['photo_path'] ?: 'https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?auto=format&fit=crop&w=300&q=70')) ?>" alt="<?= e($s['full_name']) ?>"></div>
          <div class="card-body"><h3>Class of <?= e($s['graduation_year']) ?></h3><p>&ldquo;<?= e($s['story']) ?>&rdquo; &mdash; <?= e($s['full_name']) ?></p></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($events): ?>
<section class="section">
  <div class="container">
    <div class="section-head"><span class="eyebrow">Calendar</span><h2>Alumni events</h2></div>
    <div class="card-grid cols-3">
      <?php foreach ($events as $ev): ?>
        <div class="panel"><h3 style="font-size:1rem;"><?= e($ev['title']) ?></h3><p style="color:var(--color-text-muted);"><?= e($ev['description']) ?></p><span class="badge badge-info"><?= e(format_date($ev['event_date'])) ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section" id="alumni-form">
  <div class="container">
    <div class="card-grid cols-2" style="align-items:flex-start;">
      <div>
        <span class="eyebrow">Stay Connected</span>
        <h2>Alumni registration</h2>
        <p>Register to receive updates on reunions and mentorship opportunities. Personal details are kept private and are not published without your consent.</p>
      </div>
      <form class="form-panel" method="post" action="<?= url('/pages/save_alumni.php') ?>">
        <?= csrf_field() ?>
        <div class="form-row">
          <div class="form-group"><label for="al-name">Full Name</label><input id="al-name" name="full_name" type="text" required></div>
          <div class="form-group"><label for="al-year">Graduation Year</label><input id="al-year" name="graduation_year" type="number" min="1960" max="<?= date('Y') ?>" required></div>
        </div>
        <div class="form-group"><label for="al-email">Email Address</label><input id="al-email" name="email" type="email" required></div>
        <div class="form-group"><label for="al-msg">Message (optional)</label><textarea id="al-msg" name="story" rows="3" maxlength="1000"></textarea></div>
        <button type="submit" class="btn btn-primary btn-block">Register</button>
      </form>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
