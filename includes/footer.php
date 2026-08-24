<?php
$schoolName = setting('school_name', 'Kangema High School');
$schoolTagline = setting('school_tagline', 'Excellence · Discipline · Service');
$phone = setting('phone_primary', '');
$email = setting('email_primary', '');
$postal = setting('postal_address', '');
$socialLinks = [];
try {
    $socialLinks = db_query('SELECT platform, url FROM social_links WHERE is_active = 1')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Footer social links query failed: ' . $e->getMessage());
}
?>
</main>

<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand">
        <a href="<?= url('/index.php') ?>" class="brand">
          <img src="<?= e(upload_url('logo-mark.png')) ?>" alt="<?= e($schoolName) ?> crest" class="brand-logo">
          <span class="brand-text">
            <span class="brand-name" style="color:var(--color-text-inverse)"><?= e($schoolName) ?></span>
            <span class="brand-tagline" style="color:var(--color-accent)"><?= e($schoolTagline) ?></span>
          </span>
        </a>
        <p><?= e(setting('school_intro', '')) ?></p>
        <div class="social-row">
          <?php foreach ($socialLinks as $link): ?>
            <a href="<?= e($link['url']) ?>" aria-label="<?= e($link['platform']) ?>"><?= e(strtoupper(substr($link['platform'], 0, 2))) ?></a>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="footer-col">
        <h4>Explore</h4>
        <ul>
          <li><a href="<?= url('/pages/about.php') ?>">About the School</a></li>
          <li><a href="<?= url('/pages/academics.php') ?>">Academic Performance</a></li>
          <li><a href="<?= url('/pages/facilities.php') ?>">Facilities</a></li>
          <li><a href="<?= url('/pages/finance.php') ?>">Financial Information</a></li>
          <li><a href="<?= url('/pages/alumni.php') ?>">Alumni</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>Community</h4>
        <ul>
          <li><a href="<?= url('/pages/news.php') ?>">News &amp; Announcements</a></li>
          <li><a href="<?= url('/pages/events.php') ?>">Upcoming Events</a></li>
          <li><a href="<?= url('/pages/gallery.php') ?>">Photo Gallery</a></li>
          <li><a href="<?= url('/pages/contact.php#location') ?>">How to Get Here</a></li>
          <li><a href="<?= url('/admin/login.php') ?>">Staff / Admin Login</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>Contact</h4>
        <ul>
          <li><?= e($postal) ?></li>
          <li><?= e($phone) ?></li>
          <li><?= e($email) ?></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>&copy; <?= date('Y') ?> <?= e($schoolName) ?>. All rights reserved.</span>
      <span><a href="<?= url('/pages/contact.php') ?>">Contact</a> &middot; <a href="<?= url('/admin/login.php') ?>">Admin</a></span>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="<?= url('/assets/js/main.js') ?>"></script>
</body>
</html>
