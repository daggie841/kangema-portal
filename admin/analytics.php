<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

$pageTitle = 'Site Traffic';
$activeSidebar = 'analytics';

$days = max(1, min(90, (int) ($_GET['days'] ?? 14)));

try {
    $totalVisits = (int) db_query('SELECT COUNT(*) c FROM page_visits')->fetch()['c'];
    $todayVisits = (int) db_query('SELECT COUNT(*) c FROM page_visits WHERE DATE(visited_at) = CURDATE()')->fetch()['c'];
    $weekVisits = (int) db_query('SELECT COUNT(*) c FROM page_visits WHERE visited_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)')->fetch()['c'];
    $distinctPages = (int) db_query('SELECT COUNT(DISTINCT page) c FROM page_visits')->fetch()['c'];

    $trend = db_query(
        'SELECT DATE(visited_at) d, COUNT(*) c FROM page_visits
         WHERE visited_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
         GROUP BY DATE(visited_at) ORDER BY d',
        [$days - 1]
    )->fetchAll();

    $topPages = db_query(
        'SELECT page, COUNT(*) c, MAX(visited_at) last_visit FROM page_visits
         GROUP BY page ORDER BY c DESC, last_visit DESC LIMIT 8'
    )->fetchAll();

    $allPages = db_query(
        'SELECT page, COUNT(*) c, MAX(visited_at) last_visit FROM page_visits
         GROUP BY page ORDER BY c DESC, last_visit DESC'
    )->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Traffic stats query failed: ' . $e->getMessage());
    $totalVisits = $todayVisits = $weekVisits = $distinctPages = 0;
    $trend = $topPages = $allPages = [];
}

$pageLabels = [
    'index.php' => 'Home', 'about.php' => 'About', 'academics.php' => 'Academics', 'admissions.php' => 'Admissions',
    'alumni.php' => 'Alumni', 'article.php' => 'Articles', 'blog.php' => 'Blog', 'best_students.php' => 'Best Students',
    'contact.php' => 'Contact', 'documents.php' => 'Documents', 'events.php' => 'Events', 'facilities.php' => 'Facilities',
    'feedback.php' => 'Feedback', 'finance.php' => 'Finance', 'gallery.php' => 'Gallery', 'history.php' => 'History',
    'leadership.php' => 'Leadership', 'news.php' => 'News', 'report_issue.php' => 'Report Issue', 'results.php' => 'Results',
    'search.php' => 'Search',
];
$nice = fn(string $file): string => $pageLabels[$file] ?? ucwords(str_replace(['_', '.'], [' ', ' '], pathinfo($file, PATHINFO_FILENAME)));

// Fill the trend line with zeroes for missing days.
$trendLabels = [];
$trendValues = [];
for ($i = $days - 1; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $trendLabels[] = date('d M', strtotime($d));
    $match = array_filter($trend, fn($r) => $r['d'] === $d);
    $trendValues[] = $match ? (int) array_values($match)[0]['c'] : 0;
}

$topLabels = array_map(fn($r) => $nice($r['page']), $topPages);
$topValues = array_map(fn($r) => (int) $r['c'], $topPages);
$barDatasets = [['label' => 'Visits', 'data' => $topValues, 'color' => 'accent']];

$mostVisited = $topPages[0]['page'] ?? null;

require __DIR__ . '/../includes/admin_header.php';
?>
<div class="kpi-grid">
  <div class="kpi-card"><div class="kpi-icon">&#128200;</div><div class="kpi-body"><div class="kpi-value"><?= (int) $totalVisits ?></div><div class="kpi-label">Total Page Views</div></div></div>
  <div class="kpi-card"><div class="kpi-icon">&#128197;</div><div class="kpi-body"><div class="kpi-value"><?= (int) $todayVisits ?></div><div class="kpi-label">Views Today</div></div></div>
  <div class="kpi-card"><div class="kpi-icon">&#128336;</div><div class="kpi-body"><div class="kpi-value"><?= (int) $weekVisits ?></div><div class="kpi-label">Views (7 days)</div></div></div>
  <div class="kpi-card"><div class="kpi-icon">&#128279;</div><div class="kpi-body"><div class="kpi-value"><?= (int) $distinctPages ?></div><div class="kpi-label">Distinct Pages</div></div></div>
</div>

<div class="admin-grid-2">
  <div class="panel">
    <div class="panel-head"><h3>Page views — last <?= $days ?> days</h3></div>
    <div class="chart-box" style="height:250px;"><canvas data-chart="line" data-label="Visits" data-labels='<?= json_encode($trendLabels) ?>' data-values='<?= json_encode($trendValues) ?>'></canvas></div>
  </div>
  <div class="panel">
    <div class="panel-head"><h3>Most visited pages</h3></div>
    <?php if ($topPages): ?>
    <div class="chart-box" style="height:250px;"><canvas data-chart="bar" data-labels='<?= json_encode($topLabels) ?>' data-datasets='<?= json_encode($barDatasets) ?>'></canvas></div>
    <?php else: ?><p class="form-note">No visits recorded yet — views are captured as visitors browse the site.</p><?php endif; ?>
  </div>
</div>

<div class="panel" style="margin-top:18px;">
  <div class="panel-head">
    <h3>Pages by visits</h3>
    <form method="get" style="display:flex;align-items:center;gap:8px;">
      <label for="days" style="font-size:.85rem;color:var(--color-text-muted);">Range</label>
      <select name="days" id="days" onchange="this.form.submit()" style="padding:6px 10px;border:1px solid var(--color-border);border-radius:6px;">
        <?php foreach ([7, 14, 30, 90] as $opt): ?>
          <option value="<?= $opt ?>" <?= $days === $opt ? 'selected' : '' ?>><?= $opt ?> days</option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>
  <?php if ($allPages): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Page</th><th>Visits</th><th>Share</th><th>Last visit</th></tr></thead>
      <tbody>
        <?php foreach ($allPages as $p):
          $share = $totalVisits > 0 ? round(100 * (int) $p['c'] / $totalVisits, 1) : 0; ?>
        <tr>
          <td data-label="Page"><?= e($nice($p['page'])) ?><br><small class="form-note" style="font-size:.78rem;"><?= e($p['page']) ?></small></td>
          <td data-label="Visits"><strong><?= (int) $p['c'] ?></strong></td>
          <td data-label="Share"><?= $share ?>%</td>
          <td data-label="Last visit"><?= e(format_date($p['last_visit'], 'd M Y, g:i A')) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?><p class="form-note">No visits recorded yet.</p><?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>