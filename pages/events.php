<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'Upcoming Events';
$pageDescription = 'Upcoming events and the school calendar for ' . setting('school_name');
$activeNav = 'news';

try {
    $events = db_query('SELECT name, description, event_date, start_time, venue, featured_image, registration_info FROM events WHERE event_date >= CURDATE() ORDER BY event_date ASC')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Events page query failed: ' . $e->getMessage());
    $events = [];
}
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / <a href="<?= url('/pages/news.php') ?>">News</a> / Events</p>
    <h1>Upcoming Events</h1>
  </div>
</section>
<section class="section" id="events">
  <div class="container">
    <div class="panel" style="display:flex;gap:16px;justify-content:space-between;align-items:center;flex-wrap:wrap;margin-bottom:20px;">
      <div>
        <h3 style="margin:0 0 4px;">Looking for the full term calendar?</h3>
        <p class="form-note" style="margin:0;">See every published school activity, filter by category and download the term calendar as a PDF.</p>
      </div>
      <a class="btn btn-primary btn-sm" href="<?= url('/pages/calendar.php') ?>">Open the School Calendar</a>
    </div>
    <?php if ($events): ?>
    <div class="card-grid cols-3">
      <?php foreach ($events as $ev): ?>
        <div class="card">
          <div class="card-media"><img src="<?= e(upload_url($ev['featured_image'] ?: 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=600&q=70')) ?>" alt="<?= e($ev['name']) ?>"></div>
          <div class="card-body">
            <span class="card-tag">Event</span>
            <h3><?= e($ev['name']) ?></h3>
            <p><?= e($ev['description']) ?></p>
            <div class="card-meta"><span>&#128197; <?= e(format_date($ev['event_date'])) ?></span><?php if ($ev['start_time']): ?><span>&#128337; <?= e(date('g:i A', strtotime($ev['start_time']))) ?></span><?php endif; ?></div>
            <?php if ($ev['venue']): ?><div class="card-meta" style="border-top:none;padding-top:0;"><span>&#128205; <?= e($ev['venue']) ?></span></div><?php endif; ?>
            <?php if ($ev['registration_info']): ?><p class="form-note"><?= e($ev['registration_info']) ?></p><?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
      <p class="form-note text-center">No upcoming events scheduled right now — check back soon.</p>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
