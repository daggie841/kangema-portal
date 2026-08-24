<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$pageTitle = 'Dashboard';
$activeSidebar = 'dashboard';

try {
    $counts = [
        'news' => db_query("SELECT COUNT(*) c FROM news")->fetch()['c'],
        'events' => db_query("SELECT COUNT(*) c FROM events WHERE event_date >= CURDATE()")->fetch()['c'],
        'gallery' => db_query("SELECT COUNT(*) c FROM gallery")->fetch()['c'],
        'messages_unread' => db_query("SELECT COUNT(*) c FROM contact_messages WHERE status='unread'")->fetch()['c'],
        'academic_records' => db_query("SELECT COUNT(*) c FROM academic_performance")->fetch()['c'],
        'published_results' => db_query("SELECT COUNT(*) c FROM results_publication WHERE is_published=1")->fetch()['c'],
        'facilities' => db_query("SELECT COUNT(*) c FROM facilities")->fetch()['c'],
        'projects' => db_query("SELECT COUNT(*) c FROM development_projects WHERE status='in_progress'")->fetch()['c'],
    ];

    $newsStatus = db_query("SELECT status, COUNT(*) c FROM news GROUP BY status")->fetchAll();
    $statusMap = ['draft' => 0, 'published' => 0, 'archived' => 0];
    foreach ($newsStatus as $row) { $statusMap[$row['status']] = (int) $row['c']; }

    $recentMessages = db_query("SELECT full_name, subject, status, created_at FROM contact_messages ORDER BY created_at DESC LIMIT 5")->fetchAll();
    $recentAudit = db_query(
        "SELECT a.action, a.entity, a.created_at, u.full_name FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC LIMIT 6"
    )->fetchAll();
    $activityByDay = db_query(
        "SELECT DATE(created_at) d, COUNT(*) c FROM audit_logs WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(created_at) ORDER BY d"
    )->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Dashboard query failed: ' . $e->getMessage());
    $counts = ['news'=>0,'events'=>0,'gallery'=>0,'messages_unread'=>0,'academic_records'=>0,'published_results'=>0,'facilities'=>0,'projects'=>0];
    $statusMap = ['draft'=>0,'published'=>0,'archived'=>0];
    $recentMessages = $recentAudit = $activityByDay = [];
}

$activityLabels = [];
$activityValues = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $activityLabels[] = date('D', strtotime($d));
    $match = array_filter($activityByDay, fn($r) => $r['d'] === $d);
    $activityValues[] = $match ? (int) array_values($match)[0]['c'] : 0;
}

require __DIR__ . '/../includes/admin_header.php';
?>
<div class="kpi-grid">
  <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon">&#128240;</div></div><div class="kpi-value"><?= (int)$counts['news'] ?></div><div class="kpi-label">News Articles</div></div>
  <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon">&#128197;</div></div><div class="kpi-value"><?= (int)$counts['events'] ?></div><div class="kpi-label">Upcoming Events</div></div>
  <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon">&#128247;</div></div><div class="kpi-value"><?= (int)$counts['gallery'] ?></div><div class="kpi-label">Gallery Images</div></div>
  <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon">&#128172;</div></div><div class="kpi-value"><?= (int)$counts['messages_unread'] ?></div><div class="kpi-label">Unread Messages</div></div>
  <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon">&#127891;</div></div><div class="kpi-value"><?= (int)$counts['academic_records'] ?></div><div class="kpi-label">Academic Records</div></div>
  <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon">&#9989;</div></div><div class="kpi-value"><?= (int)$counts['published_results'] ?></div><div class="kpi-label">Published Results</div></div>
  <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon">&#127968;</div></div><div class="kpi-value"><?= (int)$counts['facilities'] ?></div><div class="kpi-label">Facilities Listed</div></div>
  <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon">&#128176;</div></div><div class="kpi-value"><?= (int)$counts['projects'] ?></div><div class="kpi-label">Projects In Progress</div></div>
</div>

<div class="admin-grid-2">
  <div class="panel">
    <div class="panel-head"><h3>Audit activity (last 7 days)</h3></div>
    <canvas data-chart="line" data-label="Actions" data-labels='<?= json_encode($activityLabels) ?>' data-values='<?= json_encode($activityValues) ?>' height="110"></canvas>
  </div>
  <div class="panel">
    <div class="panel-head"><h3>News status</h3></div>
    <canvas data-chart="doughnut" data-labels='<?= json_encode(['Published','Draft','Archived']) ?>' data-values='<?= json_encode([$statusMap['published'],$statusMap['draft'],$statusMap['archived']]) ?>' height="180"></canvas>
  </div>
</div>

<div class="admin-grid-2">
  <div class="panel">
    <div class="panel-head"><h3>Recent activity</h3></div>
    <?php if ($recentAudit): foreach ($recentAudit as $a): ?>
      <div class="activity-item">
        <div class="activity-dot">&#128221;</div>
        <div><div class="activity-text"><strong><?= e($a['full_name'] ?? 'System') ?></strong> &mdash; <?= e($a['action']) ?><?= $a['entity'] ? ' (' . e($a['entity']) . ')' : '' ?></div><div class="activity-time"><?= e(format_date($a['created_at'], 'd M Y, g:i A')) ?></div></div>
      </div>
    <?php endforeach; else: ?>
      <p class="form-note">No activity logged yet.</p>
    <?php endif; ?>
  </div>
  <div class="panel">
    <div class="panel-head"><h3>Quick actions</h3></div>
    <div style="display:flex;flex-direction:column;gap:10px;">
      <a href="<?= url('/admin/news/add.php') ?>" class="btn btn-ghost btn-block">+ Add News Article</a>
      <a href="<?= url('/admin/events/add.php') ?>" class="btn btn-ghost btn-block">+ Add Event</a>
      <a href="<?= url('/admin/gallery/add.php') ?>" class="btn btn-ghost btn-block">+ Upload Gallery Photo</a>
      <a href="<?= url('/admin/academics/performance_add.php') ?>" class="btn btn-ghost btn-block">+ Add KCSE Performance Record</a>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h3>Recent contact messages</h3><a href="<?= url('/admin/messages/list.php') ?>" class="card-link">View all &rarr;</a></div>
  <?php if ($recentMessages): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Name</th><th>Subject</th><th>Received</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($recentMessages as $m): $badge = ['unread'=>'badge-warning','read'=>'badge-info','replied'=>'badge-success'][$m['status']]; ?>
        <tr><td data-label="Name"><?= e($m['full_name']) ?></td><td data-label="Subject"><?= e($m['subject']) ?></td><td data-label="Received"><?= e(format_date($m['created_at'], 'd M Y')) ?></td><td data-label="Status"><span class="badge <?= $badge ?>"><?= ucfirst($m['status']) ?></span></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?><p class="form-note">No messages received yet.</p><?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
