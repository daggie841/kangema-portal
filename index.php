<?php
require_once __DIR__ . '/config/bootstrap.php';

$pageTitle = 'Home';
$pageDescription = setting('school_intro');
$activeNav = 'home';

// Pull real data — falls back gracefully and logs if a query fails.
try {
    $performance = db_query('SELECT year, mean_score FROM academic_performance ORDER BY year ASC')->fetchAll();
    $latestNews = db_query(
        "SELECT n.title, n.slug, n.featured_image, n.published_at, c.name AS category
         FROM news n LEFT JOIN news_categories c ON c.id = n.category_id
         WHERE n.status = 'published' ORDER BY n.published_at DESC LIMIT 2"
    )->fetchAll();
    $upcomingEvents = db_query(
        'SELECT name, event_date, start_time, venue, featured_image FROM events WHERE event_date >= CURDATE() ORDER BY event_date ASC LIMIT 2'
    )->fetchAll();
    $achievements = db_query('SELECT title, description FROM achievements ORDER BY created_at DESC LIMIT 4')->fetchAll();
    $facilities = db_query('SELECT name, description, cover_image FROM facilities WHERE status != "planned" ORDER BY created_at DESC LIMIT 3')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Homepage query failure: ' . $e->getMessage());
    $performance = $latestNews = $upcomingEvents = $achievements = $facilities = [];
}

$years = array_column($performance, 'year');
$scores = array_column($performance, 'mean_score');

require __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="container hero-grid">
    <div>
      <p class="hero-motto">&ldquo;<?= e(setting('school_motto', 'Discipline, Diligence, Distinction')) ?>&rdquo;</p>
      <h1>Shaping principled leaders for Kenya and the world.</h1>
      <p class="lead"><?= e(setting('school_intro')) ?></p>
      <div class="hero-actions">
        <a href="<?= url('/pages/about.php') ?>" class="btn btn-primary">About the School</a>
        <a href="<?= url('/pages/academics.php') ?>" class="btn btn-outline">Academic Performance</a>
        <a href="<?= url('/pages/contact.php') ?>" class="btn btn-outline">Contact Us</a>
      </div>
    </div>
    <div class="hero-media">
      <img src="uploads/logo.webp" alt="Students at Kangema High School">
    </div>
  </div>
</section>

<div class="container">
  <div class="stats-strip">
    <div class="stat-card"><div class="stat-value"><?= e(setting('years_of_excellence', '—')) ?></div><div class="stat-label">Years of Excellence</div></div>
    <div class="stat-card"><div class="stat-value"><?= e(setting('student_population', '—')) ?></div><div class="stat-label">Student Population</div></div>
    <div class="stat-card"><div class="stat-value"><?= e(end($scores) !== false ? end($scores) : '—') ?></div><div class="stat-label">Latest Mean Score</div></div>
    <div class="stat-card"><div class="stat-value"><?= e(setting('alumni_count', '—')) ?></div><div class="stat-label">Alumni Worldwide</div></div>
  </div>
</div>

<section class="section">
  <div class="container">
    <div class="card-grid cols-2" style="align-items:center;">
      <div>
        <span class="eyebrow">Principal&rsquo;s Welcome</span>
        <h2>A community built on discipline and purpose</h2>
        <p><?= nl2br(e(setting('principal_welcome'))) ?></p>
        <p style="font-family:var(--font-display);font-style:italic;color:var(--color-primary);">&mdash; The Principal, <?= e(setting('school_name')) ?></p>
        <a href="<?= url('/pages/leadership.php') ?>" class="card-link">Meet our leadership team &rarr;</a>
      </div>
      <div class="card">
        <div class="card-media"><img src="uploads/principal.webp" alt="Principal"></div>
      </div>
    </div>
  </div>
</section>

<section class="section section-alt">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">Academic Performance</span>
      <h2>Consistent, measurable growth in KCSE results</h2>
    </div>
    <?php if ($years): ?>
    <div class="chart-panel">
      <h3>KCSE Mean Score by Year</h3>
      <div class="chart-box">
        <canvas data-chart="line" data-label="Mean Score"
          data-labels='<?= json_encode($years) ?>'
          data-values='<?= json_encode(array_map('floatval', $scores)) ?>'></canvas>
      </div>
    </div>
    <?php else: ?>
      <p class="form-note">No academic performance records yet. Add them from Admin &rarr; Academics &rarr; KCSE Performance.</p>
    <?php endif; ?>
    <div class="text-center" style="margin-top:28px;">
      <a href="<?= url('/pages/academics.php') ?>" class="btn btn-ghost">View Full Academic Performance &rarr;</a>
    </div>
  </div>
</section>

<?php if ($achievements): ?>
<section class="section">
  <div class="container">
    <div class="section-head"><span class="eyebrow">Why <?= e(setting('school_name')) ?></span><h2>School achievements</h2></div>
    <div class="card-grid cols-4">
      <?php foreach ($achievements as $a): ?>
        <div class="card icon-card"><div class="icon-badge">&#127942;</div><h3><?= e($a['title']) ?></h3><p><?= e($a['description']) ?></p></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($facilities): ?>
<section class="section section-alt">
  <div class="container">
    <div class="section-head"><span class="eyebrow">Campus</span><h2>Featured facilities</h2></div>
    <div class="card-grid cols-3">
      <?php foreach ($facilities as $f): ?>
        <div class="card">
          <div class="card-media"><img src="<?= e(upload_url($f['cover_image'] ?: 'https://images.unsplash.com/photo-1580582932707-520aed937b7b?auto=format&fit=crop&w=600&q=70')) ?>" alt="<?= e($f['name']) ?>"></div>
          <div class="card-body"><h3><?= e($f['name']) ?></h3><p><?= e($f['description']) ?></p></div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center" style="margin-top:28px;"><a href="<?= url('/pages/facilities.php') ?>" class="btn btn-ghost">View All Facilities &rarr;</a></div>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <div class="card-grid cols-2">
      <div>
        <div class="section-head" style="text-align:left;margin-bottom:24px;"><span class="eyebrow">Latest News</span><h2>News &amp; announcements</h2></div>
        <?php if ($latestNews): ?>
          <div class="card-grid cols-1" style="gap:16px;">
            <?php foreach ($latestNews as $n): ?>
              <div class="card" style="display:flex;flex-direction:row;">
                <div class="card-media" style="width:130px;height:auto;flex-shrink:0;"><img src="<?= e(upload_url($n['featured_image'] ?: 'https://images.unsplash.com/photo-1523580494863-6f3031224c94?auto=format&fit=crop&w=500&q=70')) ?>" alt="<?= e($n['title']) ?>"></div>
                <div class="card-body"><span class="card-tag"><?= e($n['category'] ?? 'News') ?></span><h3 style="font-size:1rem;"><a href="<?= url('/pages/article.php?slug=') ?><?= urlencode($n['slug']) ?>"><?= e($n['title']) ?></a></h3><div class="card-meta" style="border:none;padding:0;margin:0;"><?= e(format_date($n['published_at'])) ?></div></div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <p class="form-note">No published articles yet.</p>
        <?php endif; ?>
        <a href="<?= url('/pages/news.php') ?>" class="card-link">Read all news &rarr;</a>
      </div>
      <div>
        <div class="section-head" style="text-align:left;margin-bottom:24px;"><span class="eyebrow">Calendar</span><h2>Upcoming events</h2></div>
        <?php if ($upcomingEvents): ?>
          <div class="card-grid cols-1" style="gap:16px;">
            <?php foreach ($upcomingEvents as $ev): ?>
              <div class="card" style="display:flex;flex-direction:row;">
                <div class="card-media" style="width:96px;height:auto;flex-shrink:0;"><img src="<?= e(upload_url($ev['featured_image'] ?: 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=400&q=70')) ?>" alt="<?= e($ev['name']) ?>"></div>
                <div class="card-body panel" style="padding:14px 16px;flex:1;">
                  <div class="flex-between"><h3 style="font-size:1rem;margin:0;"><?= e($ev['name']) ?></h3><span class="badge badge-info"><?= e(format_date($ev['event_date'], 'd M')) ?></span></div>
                  <p style="margin:8px 0 0;font-size:0.9rem;"><?= e($ev['venue']) ?><?= $ev['start_time'] ? ' · ' . e(format_date($ev['event_date'] . ' ' . $ev['start_time'], 'g:i A')) : '' ?></p>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <p class="form-note">No upcoming events scheduled.</p>
        <?php endif; ?>
        <a href="<?= url('/pages/events.php') ?>" class="card-link">View full calendar &rarr;</a>
      </div>
    </div>
  </div>
</section>

<section class="section section-primary">
  <div class="container card-grid cols-2" style="align-items:center;">
    <div>
      <span class="eyebrow">Visit Us</span>
      <h2>Find <?= e(setting('school_name')) ?></h2>
      <p><?= e(setting('physical_address')) ?></p>
      <a href="<?= url('/pages/contact.php#location') ?>" class="btn btn-primary">Get Directions &rarr;</a>
    </div>
    <div class="card" style="background:transparent;border-color:rgba(255,255,255,0.2);">
      <div class="card-media"><img src="https://images.unsplash.com/photo-1524661135-423995f22d0b?auto=format&fit=crop&w=900&q=70" alt="Road to Kangema"></div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
