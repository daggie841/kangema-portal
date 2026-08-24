<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'Report an Issue';
$pageDescription = 'Report a maintenance problem at ' . setting('school_name') . ' and follow it through to repair and verification.';
$activeNav = 'services';

$facilities = [];
try {
    $facilities = db_query('SELECT id, name FROM facilities ORDER BY name')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Facility list for issue form failed: ' . $e->getMessage());
}
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / Services / Report an Issue</p>
    <h1>Report a Maintenance Issue</h1>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="card-grid cols-2" style="align-items:flex-start;">
      <div>
        <span class="eyebrow">Keep the school running</span>
        <h2>Seen something broken?</h2>
        <p>Report leaking roofs, broken windows, faulty power points, water problems or any other facility damage here. Every report receives a <strong>reference code</strong> and is tracked:</p>
        <ol style="line-height:2;color:var(--color-text-muted);">
          <li><strong>Reported</strong> &mdash; received by the operations office.</li>
          <li><strong>Assigned</strong> &mdash; given to a technician or contractor.</li>
          <li><strong>In Progress</strong> &mdash; repairs are underway.</li>
          <li><strong>Completed</strong> &mdash; work done, awaiting inspection.</li>
          <li><strong>Verified</strong> &mdash; inspected and confirmed fixed.</li>
        </ol>
        <p class="form-note">Emergencies (fire, flooding, live electrical faults): call <?= e(setting('phone_primary')) ?> immediately &mdash; do not wait for this form.</p>
      </div>
      <div>
        <form class="form-panel" method="post" action="<?= url('/pages/save_issue.php') ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <h3 style="margin-bottom:18px;">Issue Report</h3>
          <div class="form-row">
            <div class="form-group"><label for="i-title">What is wrong?</label><input id="i-title" name="title" type="text" required placeholder="e.g. Broken window, Form 2 East"></div>
            <div class="form-group">
              <label for="i-priority">How urgent?</label>
              <select id="i-priority" name="priority">
                <option value="low">Low — can wait</option>
                <option value="medium" selected>Medium</option>
                <option value="high">High — affects daily activities</option>
                <option value="urgent">Urgent — safety risk</option>
              </select>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="i-facility">Facility (optional)</label>
              <select id="i-facility" name="facility_id">
                <option value="">— Select —</option>
                <?php foreach ($facilities as $f): ?><option value="<?= (int) $f['id'] ?>"><?= e($f['name']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="form-group"><label for="i-location">Exact location</label><input id="i-location" name="location_text" type="text" placeholder="e.g. Dormitory B, ground floor"></div>
          </div>
          <div class="form-row">
            <div class="form-group"><label for="i-name">Your Name (optional)</label><input id="i-name" name="reporter_name" type="text"></div>
            <div class="form-group"><label for="i-phone">Phone (optional)</label><input id="i-phone" name="reporter_phone" type="tel"></div>
          </div>
          <!-- Honeypot spam trap -->
          <div style="position:absolute;left:-9999px;" aria-hidden="true"><label>Leave blank<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
          <div class="form-group"><label for="i-description">Describe the problem</label><textarea id="i-description" name="description" rows="5" required></textarea></div>
          <div class="form-group"><label for="i-photo">Photo (optional, JPEG/PNG/WebP)</label><input id="i-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp"></div>
          <button type="submit" class="btn btn-primary btn-block">Submit Report</button>
          <p class="form-note">You will receive a reference code to follow progress.</p>
        </form>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
