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
          <img src="<?= e(upload_url('uploads/logo-mark.png')) ?>" alt="<?= e($schoolName) ?> crest" class="brand-logo">
          <span class="brand-text">
            <span class="brand-name" style="color:var(--color-text-inverse)"><?= e($schoolName) ?></span>
            <span class="brand-tagline" style="color:var(--color-accent)"><?= e($schoolTagline) ?></span>
          </span>
        </a>
        <p><?= e(setting('school_intro', '')) ?></p>
        <div class="social-row">
          <?php
          $socialIcons = [
            'facebook'  => '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M22 12.06C22 6.5 17.52 2 12 2S2 6.5 2 12.06c0 5.02 3.66 9.18 8.44 9.94v-7.03H7.9v-2.9h2.54V9.85c0-2.52 1.5-3.91 3.77-3.91 1.09 0 2.23.2 2.23.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56v1.88h2.78l-.45 2.9h-2.33V22c4.78-.76 8.44-4.92 8.44-9.94z"/></svg>',
            'x'          => '<svg viewBox="0 0 24 24" width="17" height="17" fill="currentColor" aria-hidden="true"><path d="M18.9 1.15h3.68l-8.04 9.19L24 22.85h-7.41l-5.8-7.58-6.64 7.58H.47l8.6-9.83L0 1.15h7.59l5.24 6.93 6.07-6.93zm-1.29 19.5h2.04L6.49 3.24H4.3l13.31 17.41z"/></svg>',
            'instagram' => '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M12 2.16c3.2 0 3.58.01 4.85.07 1.17.05 1.8.25 2.23.41.56.22.96.48 1.38.9.42.42.68.82.9 1.38.16.42.35 1.06.41 2.23.06 1.27.07 1.65.07 4.85s-.01 3.58-.07 4.85c-.06 1.17-.25 1.8-.41 2.23-.22.56-.48.96-.9 1.38-.42.42-.82.68-1.38.9-.42.16-1.06.35-2.23.41-1.27.06-1.65.07-4.85.07s-3.58-.01-4.85-.07c-1.17-.06-1.8-.25-2.23-.41a3.72 3.72 0 0 1-1.38-.9 3.72 3.72 0 0 1-.9-1.38c-.16-.42-.35-1.06-.41-2.23C2.17 15.58 2.16 15.2 2.16 12s.01-3.58.07-4.85c.06-1.17.25-1.8.41-2.23.22-.56.48-.96.9-1.38.42-.42.82-.68 1.38-.9.42-.16 1.06-.35 2.23-.41C8.42 2.17 8.8 2.16 12 2.16zM12 0C8.74 0 8.33.01 7.05.07 5.78.13 4.9.33 4.14.63c-.79.3-1.46.72-2.13 1.38A5.9 5.9 0 0 0 .63 4.14C.33 4.9.13 5.78.07 7.05.01 8.33 0 8.74 0 12s.01 3.67.07 4.95c.06 1.27.26 2.15.56 2.91.3.79.72 1.46 1.38 2.13a5.9 5.9 0 0 0 2.13 1.38c.76.3 1.64.5 2.91.56C8.33 23.99 8.74 24 12 24s3.67-.01 4.95-.07c1.27-.06 2.15-.26 2.91-.56a5.9 5.9 0 0 0 2.13-1.38 5.9 5.9 0 0 0 1.38-2.13c.3-.76.5-1.64.56-2.91.06-1.28.07-1.69.07-4.95s-.01-3.67-.07-4.95c-.06-1.27-.26-2.15-.56-2.91a5.9 5.9 0 0 0-1.38-2.13A5.9 5.9 0 0 0 19.86.63c-.76-.3-1.64-.5-2.91-.56C15.67.01 15.26 0 12 0zm0 5.84A6.16 6.16 0 1 0 18.16 12 6.16 6.16 0 0 0 12 5.84zm0 10.15a4 4 0 1 1 4-4 4 4 0 0 1-4 4zm6.4-11.85a1.44 1.44 0 1 1-1.44 1.44 1.44 1.44 0 0 1 1.44-1.44z"/></svg>',
            'tiktok'    => '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64c.3 0 .58.05.85.13V9.4a6.33 6.33 0 0 0-.85-.05 6.34 6.34 0 1 0 6.34 6.34V8.69a8.16 8.16 0 0 0 4.77 1.52v-3.45a4.86 4.86 0 0 1-1-.07z"/></svg>',
          ];
          foreach ($socialLinks as $link):
            $key = strtolower($link['platform']);
            $icon = '';
            foreach ($socialIcons as $k => $svg) {
              if (strpos($key, $k) !== false) { $icon = $svg; break; }
            }
            ?>
            <a href="<?= e($link['url']) ?>" aria-label="<?= e($link['platform']) ?>" target="_blank" rel="noopener"><?= $icon ?></a>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="footer-col">
        <h4>Explore</h4>
        <ul>
          <li><a href="<?= url('/pages/about.php') ?>">About the School</a></li>
          <li><a href="<?= url('/pages/academics.php') ?>">Academic Performance</a></li>
          <li><a href="<?= url('/pages/assignments.php') ?>">Assignments</a></li>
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
          <li><a href="<?= url('/pages/calendar.php') ?>">School Calendar</a></li>
          <li><a href="<?= url('/parent/login.php') ?>">Parent Portal</a></li>
          <li><a href="<?= url('/pages/gallery.php') ?>">Photo Gallery</a></li>
          <li><a href="<?= url('/pages/contact.php#location') ?>">How to Get Here</a></li>
          <li><a href="<?= url('/admin/login.php') ?>">Staff / Admin Login</a></li>
          <li><a href="<?= url('/pages/teacher_register.php') ?>">Teacher Registration</a></li>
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

<?php require __DIR__ . '/chatbot.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="<?= url('/assets/js/main.js') ?>"></script>
</body>
</html>
