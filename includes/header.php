<?php
/**
 * includes/header.php
 * Expects $pageTitle, $pageDescription, $activeNav (optional) to be set
 * by the including page before this file is required.
 */
$pageTitle = $pageTitle ?? APP_NAME;
$pageDescription = $pageDescription ?? setting('school_intro', APP_NAME);
$activeNav = $activeNav ?? '';
$schoolName = setting('school_name', 'Kangema High School');
$schoolTagline = setting('school_tagline', 'Excellence · Discipline · Service');
// Absolute URL origin (scheme + host only, no subfolder path) so we combine
// it with path-aware helpers (upload_url/REQUEST_URI) without double-counting
// the app's base folder.
$siteOrigin = \preg_match('#^https?://[^/]+#i', (string) APP_URL, $om) ? $om[0] : APP_URL;
$ogImage = $siteOrigin . upload_url('uploads/images.png');
$pageCanonical = $siteOrigin . $_SERVER['REQUEST_URI'];

function nav_class(string $key, string $active): string {
    return $key === $active ? 'active' : '';
}

track_page_view(basename($_SERVER['SCRIPT_NAME'] ?? 'index.php'), trim($_SERVER['REQUEST_URI'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> | <?= e($schoolName) ?></title>
<meta name="description" content="<?= e($pageDescription) ?>">
<link rel="canonical" href="<?= e($pageCanonical) ?>">
<meta property="og:title" content="<?= e($pageTitle) ?> | <?= e($schoolName) ?>">
<meta property="og:description" content="<?= e($pageDescription) ?>">
<meta property="og:type" content="website">
<meta property="og:url" content="<?= e($pageCanonical) ?>">
<meta property="og:site_name" content="<?= e($schoolName) ?>">
<meta property="og:image" content="<?= e($ogImage) ?>">
<meta property="og:image:width" content="554">
<meta property="og:image:height" content="554">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($pageTitle) ?> | <?= e($schoolName) ?>">
<meta name="twitter:description" content="<?= e($pageDescription) ?>">
<meta name="twitter:image" content="<?= e($ogImage) ?>">
<script type="application/ld+json">
{"@context":"https://schema.org","@type":"School","name":<?= json_encode($schoolName) ?>,"description":<?= json_encode($pageDescription) ?>}
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,500;0,600;0,700;1,500&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="icon" type="image/png" sizes="64x64" href="<?= e(upload_url('uploads/favicon-rounded.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(upload_url('apple-touch-icon.png')) ?>">
<link rel="stylesheet" href="<?= url('/assets/css/style.css') ?>?v=<?= (int) (@filemtime(__DIR__ . '/../assets/css/style.css') ?: 1) ?>">
</head>
<body>
<header class="site-header">
  <div class="container header-inner">
    <a href="<?= url('/index.php') ?>" class="brand">
      <img src="<?= e(upload_url('uploads/images.png')) ?>" alt="<?= e($schoolName) ?> crest" class="brand-logo">
      <span class="brand-text">
        <span class="brand-name"><?= e($schoolName) ?></span>
        <span class="brand-tagline"><?= e($schoolTagline) ?></span>
      </span>
    </a>
    <nav class="main-nav" aria-label="Primary">
      <ul>
        <li><a href="<?= url('/index.php') ?>" class="<?= nav_class('home', $activeNav) ?>">Home</a></li>
        <li class="has-dropdown">
          <a href="<?= url('/pages/about.php') ?>" class="<?= nav_class('about', $activeNav) ?>" aria-expanded="false">About</a>
          <ul class="dropdown">
            <li><a href="<?= url('/pages/about.php') ?>">Overview &amp; Vision</a></li>
            <li><a href="<?= url('/pages/history.php') ?>">Our History</a></li>
            <li><a href="<?= url('/pages/leadership.php') ?>">Leadership</a></li>
          </ul>
        </li>
        <li class="has-dropdown">
          <a href="<?= url('/pages/academics.php') ?>" class="<?= in_array($activeNav, ['academics', 'assignments'], true) ? 'active' : '' ?>" aria-expanded="false">Academics</a>
          <ul class="dropdown">
            <li><a href="<?= url('/pages/academics.php') ?>">Academic Performance</a></li>
            <li><a href="<?= url('/pages/assignments.php') ?>">Assignments</a></li>
          </ul>
        </li>
        <li class="has-dropdown">
          <a href="<?= url('/pages/admissions.php') ?>" class="<?= nav_class('services', $activeNav) ?>" aria-expanded="false">Services</a>
          <ul class="dropdown">
            <li><a href="<?= url('/pages/admissions.php') ?>">Admissions Enquiries</a></li>
            <li><a href="<?= url('/pages/feedback.php') ?>">Feedback &amp; Complaints</a></li>
            <li><a href="<?= url('/pages/report_issue.php') ?>">Report an Issue</a></li>
            <li><a href="<?= url('/pages/documents.php') ?>">Document Centre</a></li>
          </ul>
        </li>
        <li class="has-dropdown">
          <a href="<?= url('/pages/news.php') ?>" class="<?= in_array($activeNav, ['news', 'calendar', 'parents'], true) ? 'active' : '' ?>" aria-expanded="false">News &amp; Events</a>
          <ul class="dropdown">
            <li><a href="<?= url('/pages/news.php') ?>">News &amp; Announcements</a></li>
            <li><a href="<?= url('/pages/events.php') ?>">Upcoming Events</a></li>
            <li><a href="<?= url('/pages/calendar.php') ?>">School Calendar</a></li>
            <li><a href="<?= url('/parent/login.php') ?>">Parent Portal</a></li>
          </ul>
        </li>
        <li><a href="<?= url('/pages/blog.php') ?>" class="<?= nav_class('blog', $activeNav) ?>">Blog</a></li>
        <li class="has-dropdown">
          <a href="<?= url('/pages/facilities.php') ?>" class="<?= nav_class('more', $activeNav) ?>" aria-expanded="false">More</a>
          <ul class="dropdown">
            <li><a href="<?= url('/pages/facilities.php') ?>">Facilities</a></li>
            <li><a href="<?= url('/pages/finance.php') ?>">Finance</a></li>
            <li><a href="<?= url('/pages/gallery.php') ?>">Gallery</a></li>
            <li><a href="<?= url('/pages/alumni.php') ?>">Alumni</a></li>
          </ul>
        </li>
        <li><a href="<?= url('/pages/contact.php') ?>" class="<?= nav_class('contact', $activeNav) ?>">Contact</a></li>
      </ul>
    </nav>
    <div class="header-actions">
      <a href="<?= url('/admin/login.php') ?>" class="btn btn-ghost btn-sm">Login</a>
      <button class="nav-toggle" aria-label="Toggle menu" aria-expanded="false"><span></span></button>
    </div>
  </div>
</header>
<main id="main">
<div class="alerts-top">
<?php foreach (flash_all() as $flash): ?>
    <?= khs_alert($flash['type'], $flash['message']) ?>
  <?php endforeach; ?>
</div>
