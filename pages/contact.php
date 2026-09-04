<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'Contact & Location';
$pageDescription = 'Contact details, office hours and directions to ' . setting('school_name');
$activeNav = 'contact';

try {
    $routes = db_query('SELECT origin_label, instructions FROM routes ORDER BY step_order')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Contact page query failed: ' . $e->getMessage());
    $routes = [];
}
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / Contact</p>
    <h1>Contact &amp; Location</h1>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="card-grid cols-3">
      <div class="card icon-card"><div class="icon-badge">&#128205;</div><h3>Physical Address</h3><p><?= e(setting('physical_address')) ?></p></div>
      <div class="card icon-card"><div class="icon-badge">&#9742;</div><h3>Phone</h3><p><?= e(setting('phone_primary')) ?></p></div>
      <div class="card icon-card"><div class="icon-badge">&#9993;</div><h3>Email</h3><p><?= e(setting('email_primary')) ?></p></div>
    </div>
  </div>
</section>

<section class="section section-alt" id="location">
  <div class="container">
    <div class="section-head"><span class="eyebrow">How to Get Here</span><h2>Directions to <?= e(setting('school_name')) ?></h2></div>
    <div class="card-grid cols-2" style="align-items:flex-start;">
      <div class="map-frame">
        <?php $mapsUrl = trim((string) setting('google_maps_embed')); ?>
        <?php if ($mapsUrl !== ''): ?>
          <?php if (stripos($mapsUrl, '<iframe') === false): ?>
            <iframe src="<?= e($mapsUrl) ?>" style="border:0;width:100%;height:100%;" allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Map to <?= e(setting('school_name')) ?>"></iframe>
          <?php else: ?>
            <?= $mapsUrl ?>
          <?php endif; ?>
        <?php else: ?>
          <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:var(--color-surface-alt);color:var(--color-text-muted);text-align:center;padding:20px;">
            Map embed link not configured yet &mdash; admin can set it under School Settings.
          </div>
        <?php endif; ?>
      </div>
      <div class="panel">
        <?php if ($routes): foreach ($routes as $i => $r): ?>
          <div class="route-step">
            <div class="route-num"><?= $i + 1 ?></div>
            <div><h4><?= e($r['origin_label']) ?></h4><p><?= e($r['instructions']) ?></p></div>
          </div>
        <?php endforeach; else: ?>
          <p class="form-note">Route information not published yet.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="card-grid cols-2" style="align-items:flex-start;">
      <div>
        <span class="eyebrow">Send a Message</span>
        <h2>Get in touch</h2>
        <p>Send us a message and our administration office will respond within two working days.</p>
        <form class="form-panel" method="post" action="<?= url('/pages/save_message.php') ?>">
          <?= csrf_field() ?>
          <div class="form-row">
            <div class="form-group"><label for="c-name">Full Name</label><input id="c-name" name="full_name" type="text" required></div>
            <div class="form-group"><label for="c-email">Email Address</label><input id="c-email" name="email" type="email" required></div>
          </div>
          <div class="form-row">
            <div class="form-group"><label for="c-phone">Phone Number</label><input id="c-phone" name="phone" type="tel"></div>
            <div class="form-group"><label for="c-subject">Subject</label><input id="c-subject" name="subject" type="text" required></div>
          </div>
          <!-- Honeypot spam trap: real users never fill this hidden field -->
          <div style="position:absolute;left:-9999px;" aria-hidden="true"><label>Leave blank<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
          <div class="form-group"><label for="c-message">Message</label><textarea id="c-message" name="message" rows="5" required></textarea></div>
          <button type="submit" class="btn btn-primary btn-block">Send Message</button>
          <p class="form-note">Protected by CSRF verification, spam-trap and server-side validation.</p>
        </form>
      </div>
      <div>
        <span class="eyebrow">Office Hours</span>
        <h2>School office hours</h2>
        <div class="table-wrap" style="background:transparent;border:none;">
          <table class="hours-table">
            <tbody>
              <tr><td>Monday &ndash; Friday</td><td>8:00 AM &ndash; 5:00 PM</td></tr>
              <tr><td>Saturday</td><td>9:00 AM &ndash; 1:00 PM</td></tr>
              <tr><td>Sunday &amp; Public Holidays</td><td>Closed</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
