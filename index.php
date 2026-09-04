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
    $bestStudents = db_query(
        'SELECT full_name, year, grade, points, course, photo_path, description FROM best_students WHERE is_featured = 1 AND year = YEAR(CURDATE()) ORDER BY sort_order, full_name LIMIT 4'
    )->fetchAll();
    $bestYears = db_query('SELECT DISTINCT year FROM best_students WHERE is_featured = 1 AND year != YEAR(CURDATE()) ORDER BY year DESC')->fetchAll();
    $bestOtherYear = $bestYears[0]['year'] ?? null;
    if ($bestOtherYear) {
        $bestStudentsOther = db_query(
            'SELECT full_name, year, grade, points, course, photo_path, description FROM best_students WHERE is_featured = 1 AND year != YEAR(CURDATE()) ORDER BY year DESC, sort_order, full_name LIMIT 8'
        )->fetchAll();
    } else {
        $bestStudentsOther = [];
    }
    $latestBlogs = db_query(
        "SELECT b.id, b.title, b.slug, b.excerpt, b.featured_image, b.published_at, u.full_name AS author
         FROM blogs b LEFT JOIN users u ON u.id = b.author_id
         WHERE b.status = 'published' ORDER BY b.published_at DESC LIMIT 3"
    )->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Homepage query failure: ' . $e->getMessage());
    $performance = $latestNews = $upcomingEvents = $achievements = $facilities = $bestStudents = $bestStudentsOther = $latestBlogs = [];
    $bestOtherYear = null;
}

$years = array_column($performance, 'year');
$scores = array_column($performance, 'mean_score');

// ---- Newsletter strip: show once per visitor, and never to someone who is
// already subscribed on this device (a session cookie set on subscribe). It
// reappears only if the user unsubscribes (which clears that cookie).
$showNewsletter = true;
if (empty($_COOKIE['nl_dismissed']) && empty($_COOKIE['nl_subscribed'])) {
    $showNewsletter = true;
} else {
    $showNewsletter = false;
}

require __DIR__ . '/includes/header.php';
?>

<section class="hero" style="background-image:url('<?= e(url('/uploads/logo.webp')) ?>');">
  <div class="hero-marquee" aria-hidden="true">
    <div class="hero-marquee-track">
      <?php for ($mi = 0; $mi < 4; $mi++): ?>
        <span class="marquee-item"><strong>Motto:</strong> &ldquo;<?= e(setting('school_motto', 'Discipline, Diligence, Distinction')) ?>&rdquo;</span>
      <?php endfor; ?>
      <?php for ($mi = 0; $mi < 4; $mi++): ?>
        <span class="marquee-item"><strong>Motto:</strong> &ldquo;<?= e(setting('school_motto', 'Discipline, Diligence, Distinction')) ?>&rdquo;</span>
      <?php endfor; ?>
    </div>
  </div>
  <div class="container hero-grid">
    <div class="hero-intro">
      <h1>Shaping principled leaders for Kenya and the world.</h1>
      <p class="lead"><?= e(setting('school_intro')) ?></p>
      <div class="hero-actions">
        <a href="<?= url('/pages/about.php') ?>" class="btn btn-primary">About the School</a>
        <a href="<?= url('/pages/academics.php') ?>" class="btn btn-outline">Academic Performance</a>
        <a href="<?= url('/pages/contact.php') ?>" class="btn btn-outline">Contact Us</a>
      </div>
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

<?php
  $foundationTitle = setting('foundation_title', 'More than academic success');
  $foundationContent = (string) setting('foundation_content');
  $foundationImage = upload_url(setting('foundation_image', ''));
?>
<section class="section foundation-section" id="foundation">
  <div class="container">
    <div class="card-grid foundation-grid cols-2">
      <div class="foundation-media">
        <?php if ($foundationImage): ?>
          <img src="<?= e($foundationImage) ?>" alt="<?= e($foundationTitle) ?>" loading="lazy">
        <?php else: ?>
          <div class="foundation-media-placeholder">&#127891;</div>
        <?php endif; ?>
      </div>
      <div class="foundation-body">
        <span class="eyebrow"><?= e(setting('school_name')) ?></span>
        <h2><?= e($foundationTitle) ?></h2>
        <div class="foundation-content" data-full="<?= htmlspecialchars($foundationContent, ENT_QUOTES) ?>"></div>
        <button type="button" class="btn btn-ghost foundation-toggle" hidden>Show more &darr;</button>
      </div>
    </div>
  </div>
</section>

<?php if ($foundationContent !== ''): ?>
<script>
  (function () {
    var body = document.querySelector('.foundation-body');
    if (!body) return;
    var content = body.querySelector('.foundation-content');
    var toggle = body.querySelector('.foundation-toggle');
    var full = (content && content.getAttribute('data-full')) || '';
    if (!content || !toggle || full === '') return;

    content.textContent = full;

    // Number of lines shown before the toggle (collapsed height).
    var LINES = 6;

    function lineHeight() {
      var cs = window.getComputedStyle(content);
      var lh = parseFloat(cs.lineHeight) || 0;
      if (lh === 0) {
        var fs = parseFloat(cs.fontSize) || 16;
        lh = fs * 1.7;
      }
      return lh;
    }

    function naturalHeight() {
      content.classList.add('open'); // release the clamp to measure full height
      var h = content.scrollHeight;
      content.classList.remove('open');
      return h;
    }

    var natural = naturalHeight();

    // Measure once the image/fonts are ready; re-check after layout settles.
    function measure() {
      natural = naturalHeight();
      var collapsedMax = lineHeight() * LINES;

      if (natural > collapsedMax + 4) {
        // Overflow → clamp to LINES lines and show the toggle.
        content.style.maxHeight = collapsedMax + 'px';
        toggle.hidden = false;
      } else {
        // Fits → show it all, no toggle.
        content.style.maxHeight = natural + 'px';
        toggle.hidden = true;
      }
    }

    measure();
    if (window.requestAnimationFrame) window.requestAnimationFrame(measure);

    toggle.addEventListener('click', function () {
      var expanded = toggle.getAttribute('aria-expanded') === 'true';
      if (expanded) {
        // Collapse.
        content.style.maxHeight = lineHeight() * LINES + 'px';
        toggle.setAttribute('aria-expanded', 'false');
        toggle.innerHTML = 'Show more &darr;';
      } else {
        // Expand to full height with a smooth transition.
        content.style.maxHeight = naturalHeight() + 'px';
        toggle.setAttribute('aria-expanded', 'true');
        toggle.innerHTML = 'Show less &uarr;';
      }
    });
    toggle.setAttribute('aria-expanded', 'false');
  })();
</script>
<?php endif; ?>

<?php
$principalWelcome    = (string) setting('principal_welcome');
$principalParagraphs = preg_split("/\r?\n\s*\r?\n/", trim($principalWelcome));
$principalPLast      = !empty($principalParagraphs) ? end($principalParagraphs) : '';
$principalPBefore    = array_slice($principalParagraphs, 0, -1);
?>
<section class="section">
  <div class="container">
    <div class="card-grid principal-welcome-grid">
      <div class="pw-intro">
        <span class="eyebrow">Principal&rsquo;s Welcome</span>
        <h2>A community built on discipline and purpose</h2>
        <?php foreach ($principalPBefore as $para): ?>
          <p><?= nl2br(e($para)) ?></p>
        <?php endforeach; ?>
      </div>
      <div class="pw-media card">
        <div class="card-media"><img src="uploads/principal.webp" alt="Principal"></div>
      </div>
      <div class="pw-rest">
        <?php if ($principalPLast !== ''): ?>
          <p><?= nl2br(e($principalPLast)) ?></p>
        <?php endif; ?>
        <p style="font-family:var(--font-display);font-style:italic;color:var(--color-primary);">&mdash; The Principal, <?= e(setting('school_name')) ?></p>
        <a href="<?= url('/pages/leadership.php') ?>" class="card-link">Meet our leadership team &rarr;</a>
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

<?php if ($bestStudents): ?>
<section class="section section-alt">
  <div class="container" style="max-width:800px;">
    <div class="section-head" style="text-align:center;"><span class="eyebrow">Excellence</span><h2>Best KCSE Students — <?= date('Y') ?></h2></div>
    <div style="display:grid;gap:16px;">
      <?php foreach ($bestStudents as $bs): ?>
        <div class="best-card">
          <div class="best-card-media">
            <?php if ($bs['photo_path']): ?>
              <img src="<?= e(upload_url($bs['photo_path'])) ?>" alt="<?= e($bs['full_name']) ?>">
            <?php else: ?>
              <div class="fallback"><span style="font-size:3rem;">&#127891;</span></div>
            <?php endif; ?>
          </div>
          <div style="padding:16px 0 0;">
            <h3 style="margin:0;font-size:1.1rem;"><?= e($bs['full_name']) ?></h3>
            <div style="margin:8px 0 6px;"><span class="badge badge-success" style="font-size:0.9rem;"><?= e($bs['grade']) ?></span><?php if ($bs['points'] !== null): ?><span style="margin-left:8px;color:var(--color-primary);font-weight:700;"><?= e(number_format($bs['points'], 1)) ?> points</span><?php endif; ?></div>
            <?php if ($bs['course']): ?><p style="font-size:0.9rem;margin:4px 0 0;color:var(--color-text-muted);">&#127891; <?= e($bs['course']) ?></p><?php endif; ?>
            <?php if ($bs['description']): ?><p style="font-size:0.85rem;margin:10px 0 0;font-style:italic;"><?= e($bs['description']) ?></p><?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php if ($bestStudentsOther): ?>
    <div style="margin-top:32px;">
      <div class="section-head" style="text-align:center;margin-bottom:20px;"><h2 style="font-size:1.1rem;">Previous Top Performers</h2></div>
      <div class="top-performers-grid">
        <?php foreach ($bestStudentsOther as $bs): ?>
          <div style="text-align:center;">
            <div style="width:110px;max-width:80%;aspect-ratio:1/1;border-radius:50%;overflow:hidden;border:3px solid var(--color-accent);background:var(--color-surface-alt);margin:0 auto;">
              <?php if ($bs['photo_path']): ?>
                <img src="<?= e(upload_url($bs['photo_path'])) ?>" alt="<?= e($bs['full_name']) ?>" style="width:100%;height:100%;object-fit:cover;object-position:top;display:block;">
              <?php else: ?>
                <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;"><span style="font-size:2.2rem;">&#127891;</span></div>
              <?php endif; ?>
            </div>
            <h3 style="margin:12px 0 4px;font-size:0.9rem;"><?= e($bs['full_name']) ?></h3>
            <div style="margin:0;"><span class="badge badge-success"><?= e($bs['grade']) ?></span><?php if ($bs['points'] !== null): ?><span style="margin-left:6px;color:var(--color-primary);font-weight:700;font-size:0.82rem;"><?= e(number_format($bs['points'], 1)) ?> pts</span><?php endif; ?><div style="font-size:0.75rem;color:var(--color-text-muted);margin-top:4px;">Class of <?= e($bs['year']) ?></div></div>
            <?php if ($bs['course']): ?><p style="font-size:0.78rem;margin:6px 0 0;color:var(--color-text-muted);"><?= e($bs['course']) ?></p><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
    <div class="text-center" style="margin-top:28px;"><a href="<?= url('/pages/best_students.php') ?>" class="btn btn-ghost">Show More &rarr;</a></div>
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

<?php if ($latestBlogs): ?>
<section class="section section-alt">
  <div class="container">
    <div class="section-head"><span class="eyebrow">From Our Blog</span><h2>Latest Stories</h2></div>
    <div class="card-grid cols-3">
      <?php foreach ($latestBlogs as $blog): ?>
        <a href="<?= url('/pages/article.php?slug=' . urlencode($blog['slug'])) ?>" class="card" style="text-decoration:none;color:inherit;overflow:hidden;">
          <div style="aspect-ratio:16/9;background:var(--color-surface-alt);overflow:hidden;">
            <?php if ($blog['featured_image']): ?>
              <img src="<?= e(upload_url($blog['featured_image'])) ?>" alt="<?= e($blog['title']) ?>" style="width:100%;height:100%;object-fit:cover;display:block;">
            <?php else: ?>
              <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;"><span style="font-size:2.5rem;">&#128221;</span></div>
            <?php endif; ?>
          </div>
          <div style="padding:20px;">
            <div style="font-size:0.8rem;color:var(--color-text-muted);margin-bottom:6px;"><?= e(format_date($blog['published_at'])) ?><?php if ($blog['author']): ?> &middot; <?= e($blog['author']) ?><?php endif; ?></div>
            <h3 style="margin:0 0 8px;font-size:1.05rem;"><?= e($blog['title']) ?></h3>
            <?php if ($blog['excerpt']): ?><p style="font-size:0.9rem;color:var(--color-text-muted);margin:0;"><?= e(mb_strimwidth($blog['excerpt'], 0, 120, '...')) ?></p><?php endif; ?>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
    <div class="text-center" style="margin-top:28px;"><a href="<?= url('/pages/blog.php') ?>" class="btn btn-ghost">Read More &rarr;</a></div>
  </div>
</section>
<?php endif; ?>

<section class="section section-primary section-compact">
  <div class="container card-grid cols-3" style="align-items:stretch;gap:18px;">
    <div class="card compact-card">
      <span class="eyebrow">Visit Us</span>
      <h2 class="compact-heading">Find <?= e(setting('school_name')) ?></h2>
      <p class="compact-text"><?= e(setting('physical_address')) ?></p>
      <a href="<?= url('/pages/contact.php#location') ?>" class="btn btn-primary">Get Directions &rarr;</a>
    </div>
    <div class="card compact-card">
      <span class="eyebrow">Office Hours</span>
      <h3 class="compact-heading">We&rsquo;re Here to Help</h3>
      <p class="compact-text"><?php $__phone = trim((string) setting('phone_primary', '')); $__email = trim((string) setting('email_primary', '')); ?><?= e($__phone ?: 'Call or visit us during office hours') ?><?= ($__phone && $__email) ? '<br>' : '' ?><?= e($__email) ?></p>
      <div style="margin-bottom:12px;"></div>
    </div>
    <div class="card newsletter-card">
      <span class="eyebrow">Stay in the Loop</span>
      <h3 class="compact-heading">Subscribe for updates</h3>
      <p class="compact-text">Get news, events and school updates straight to your inbox.</p>
      <form method="post" action="<?= url('/pages/subscribe.php') ?>" class="nl-form" novalidate data-check-url="<?= url('/api/subscribe_check.php') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="website" value="" autocomplete="off" tabindex="-1" aria-hidden="true">
        <input type="email" name="email" placeholder="Your email address" required aria-label="Email address">
        <button type="submit" class="btn btn-primary">Subscribe</button>
      </form>
      <div class="nl-note" aria-live="polite"></div>
    </div>
  </div>
</section>

<?php if ($showNewsletter): ?>
<div class="nl-strip" id="nl-strip" aria-live="polite">
  <button type="button" class="nl-close" data-nl-dismiss aria-label="Dismiss updates section">&times;</button>
  <span class="nl-title">Get school updates</span>
  <form method="post" action="<?= url('/pages/subscribe.php') ?>" class="nl-form" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="website" value="" autocomplete="off" tabindex="-1" aria-hidden="true">
    <input type="email" name="email" placeholder="Your email address" required aria-label="Email address">
    <button type="submit" class="btn btn-primary">Subscribe</button>
  </form>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
