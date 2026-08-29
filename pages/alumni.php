<?php
require_once __DIR__ . '/../config/bootstrap.php';

$pageTitle = 'Alumni';
$pageDescription = 'Alumni accounts and stories for ' . setting('school_name');
$activeNav = 'alumni';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / Alumni</p>
    <h1>Alumni</h1>
    <p>Apply for an alumni account to share your story with the school community.</p>
  </div>
</section>

<section class="section section-alt">
  <div class="container">
    <div class="section-head"><span class="eyebrow">Stories</span><h2>Alumni stories</h2></div>
    <?php
    try {
        $stories = db_query(
            "SELECT s.id, s.title, s.content, s.photo_path, s.published_at, a.full_name, a.graduation_year, a.class_stream
             FROM alumni_stories s JOIN alumni a ON a.id = s.alumni_id
             WHERE s.status = 'published' ORDER BY s.published_at DESC LIMIT 6"
        )->fetchAll();
        $events = db_query('SELECT title, description, event_date FROM alumni_events ORDER BY event_date DESC LIMIT 3')->fetchAll();
    } catch (Throwable $e) {
        khs_log('app', 'Alumni page query failed: ' . $e->getMessage());
        $stories = $events = [];
    }
    if ($stories): ?>
    <div class="card-grid cols-2">
      <?php foreach ($stories as $s): $storyId = (int) $s['id']; ?>
        <div class="card story-card">
          <div class="story-media"><img src="<?= e(upload_url($s['photo_path'] ?: 'https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?auto=format&fit=crop&w=300&q=70')) ?>" alt="<?= e($s['full_name']) ?>'s story"></div>
          <div class="card-body">
            <h3><?= e($s['title']) ?></h3>
            <div class="card-meta">
              <span><?= e($s['full_name']) ?></span>
              <span>Class of <?= e($s['graduation_year']) ?><?= $s['class_stream'] ? ' &middot; ' . e($s['class_stream']) : '' ?></span>
              <span>Published <?= e(format_date($s['published_at'], 'd M Y')) ?></span>
            </div>
            <p class="story-text" id="story-text-<?= $storyId ?>"><?= e($s['content']) ?></p>
            <button type="button" class="story-toggle" data-story-toggle="story-text-<?= $storyId ?>" aria-expanded="false" hidden>Show more</button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?><p class="form-note">No alumni stories published yet. Approved alumni can add their story from their account.</p><?php endif; ?>
  </div>
</section>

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
        <span class="eyebrow">Apply for an Account</span>
        <h2>Alumni account application</h2>
        <p>Complete the form and the school will review your application. Once approved you will receive an email with your login details. With your account you can write — and keep editing — <strong>one alumni story</strong>, which the school reviews before publishing.</p>
        <?php if (is_logged_in()): ?>
          <p style="margin-top:14px;"><a href="<?= url('/admin/index.php') ?>" class="btn btn-primary">Open my dashboard</a></p>
        <?php endif; ?>
      </div>
      <div>
        <?php if (is_logged_in()): ?>
          <p style="margin-top:14px;"><a href="<?= url('/admin/index.php') ?>" class="btn btn-primary">Open my dashboard</a></p>
        <?php endif; ?>
        <form class="form-panel" method="post" action="<?= url('/pages/save_alumni.php') ?>">
          <?= csrf_field() ?>
          <div class="form-group"><label for="al-name">Full Name</label><input id="al-name" name="full_name" type="text" required value="<?= e($_POST['full_name'] ?? '') ?>"></div>
          <div class="form-group"><label for="al-email">Email Address</label><input id="al-email" name="email" type="email" required value="<?= e($_POST['email'] ?? '') ?>"></div>
          <div class="form-group"><label for="al-phone">Phone (optional)</label><input id="al-phone" name="phone" type="tel" maxlength="20" value="<?= e($_POST['phone'] ?? '') ?>"></div>
          <h3 style="font-size:0.9rem;color:var(--color-text-muted);letter-spacing:.03em;margin:26px 0 14px;padding-bottom:8px;border-bottom:1px solid var(--color-border);">School attendance</h3>
          <div class="form-row">
            <div class="form-group"><label for="al-admyear">Admission Year</label><input id="al-admyear" name="admission_year" type="number" min="1960" max="<?= date('Y') ?>" required value="<?= e($_POST['admission_year'] ?? '') ?>" placeholder="e.g. 2010"></div>
            <div class="form-group"><label for="al-gradyear">Graduation Year</label><input id="al-gradyear" name="graduation_year" type="number" min="1960" max="<?= date('Y') ?>" required value="<?= e($_POST['graduation_year'] ?? '') ?>"></div>
          </div>
          <div class="form-group"><label for="al-class">Class / Stream (optional)</label><input id="al-class" name="class_stream" type="text" maxlength="30" value="<?= e($_POST['class_stream'] ?? '') ?>" placeholder="e.g. Form 4 East"></div>
          <div class="form-group"><label for="al-note">Your message (optional)</label><textarea id="al-note" name="applied_note" rows="3" maxlength="1000"><?= e($_POST['applied_note'] ?? '') ?></textarea></div>
          <button type="submit" class="btn btn-primary btn-block">Submit Application</button>
          <p class="form-note">Your details stay private. The school never publishes your contact information.</p>
        </form>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>