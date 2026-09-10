<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

// Alumni and teachers use their own dashboards, not the staff dashboard.
if (has_role(['alumni'])) {
    redirect('/admin/alumni/my_story.php');
}
if (has_role(['teacher'])) {
    redirect('/admin/teacher/index.php');
}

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
        // Work queues (open items per tracked pipeline)
        'enquiries_open' => db_query("SELECT COUNT(*) c FROM enquiries WHERE status IN ('new','under_review')")->fetch()['c'],
        'feedback_open' => db_query("SELECT COUNT(*) c FROM feedback_submissions WHERE status IN ('submitted','assigned','investigating')")->fetch()['c'],
        'workorders_open' => db_query("SELECT COUNT(*) c FROM maintenance_reports WHERE status != 'verified'")->fetch()['c'],
        'assets_attention' => db_query("SELECT COUNT(*) c FROM assets WHERE condition_state IN ('poor','condemned') AND status != 'disposed'")->fetch()['c'],
        'docs_review_overdue' => db_query("SELECT COUNT(*) c FROM documents WHERE status != 'archived' AND review_date IS NOT NULL AND review_date < CURDATE()")->fetch()['c'],
    ];

    $newsStatus = db_query("SELECT status, COUNT(*) c FROM news GROUP BY status")->fetchAll();
    $statusMap = ['draft' => 0, 'review' => 0, 'approved' => 0, 'published' => 0, 'archived' => 0];
    foreach ($newsStatus as $row) { if (isset($statusMap[$row['status']])) $statusMap[$row['status']] = (int) $row['c']; }

    $recentMessages = db_query("SELECT full_name, subject, status, created_at FROM contact_messages ORDER BY created_at DESC LIMIT 5")->fetchAll();
    $recentAudit = db_query(
        "SELECT a.action, a.entity, a.created_at, u.full_name FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC LIMIT 6"
    )->fetchAll();
    $activityByDay = db_query(
        "SELECT DATE(created_at) d, COUNT(*) c FROM audit_logs WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(created_at) ORDER BY d"
    )->fetchAll();

    // Latest movement across every workflow pipeline
    $recentWorkflows = db_query(
        "SELECT entity_type, entity_id, to_status, note, created_at
         FROM workflow_events ORDER BY created_at DESC, id DESC LIMIT 8"
    )->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Dashboard query failed: ' . $e->getMessage());
    $counts = ['news'=>0,'events'=>0,'gallery'=>0,'messages_unread'=>0,'academic_records'=>0,'published_results'=>0,'facilities'=>0,'projects'=>0,'enquiries_open'=>0,'feedback_open'=>0,'workorders_open'=>0,'assets_attention'=>0,'docs_review_overdue'=>0];
    $statusMap = ['draft'=>0,'review'=>0,'approved'=>0,'published'=>0,'archived'=>0];
    $recentMessages = $recentAudit = $activityByDay = $recentWorkflows = [];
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
  <div class="kpi-card"><div class="kpi-icon">&#128240;</div><div class="kpi-body"><div class="kpi-value"><?= (int)$counts['news'] ?></div><div class="kpi-label">News Articles</div></div></div>
  <div class="kpi-card"><div class="kpi-icon">&#128197;</div><div class="kpi-body"><div class="kpi-value"><?= (int)$counts['events'] ?></div><div class="kpi-label">Upcoming Events</div></div></div>
  <div class="kpi-card"><div class="kpi-icon">&#128247;</div><div class="kpi-body"><div class="kpi-value"><?= (int)$counts['gallery'] ?></div><div class="kpi-label">Gallery Images</div></div></div>
  <div class="kpi-card"><div class="kpi-icon">&#128172;</div><div class="kpi-body"><div class="kpi-value"><?= (int)$counts['messages_unread'] ?></div><div class="kpi-label">Unread Messages</div></div></div>
  <div class="kpi-card"><div class="kpi-icon">&#127891;</div><div class="kpi-body"><div class="kpi-value"><?= (int)$counts['academic_records'] ?></div><div class="kpi-label">Academic Records</div></div></div>
  <div class="kpi-card"><div class="kpi-icon">&#9989;</div><div class="kpi-body"><div class="kpi-value"><?= (int)$counts['published_results'] ?></div><div class="kpi-label">Published Results</div></div></div>
  <div class="kpi-card"><div class="kpi-icon">&#127968;</div><div class="kpi-body"><div class="kpi-value"><?= (int)$counts['facilities'] ?></div><div class="kpi-label">Facilities Listed</div></div></div>
  <div class="kpi-card"><div class="kpi-icon">&#128176;</div><div class="kpi-body"><div class="kpi-value"><?= (int)$counts['projects'] ?></div><div class="kpi-label">Projects In Progress</div></div></div>
</div>

<div class="admin-grid-2">
  <div class="panel">
    <div class="panel-head"><h3>Work queues &mdash; open items</h3></div>
    <div class="table-wrap" style="border:none;">
      <table class="data-table keep-table">
        <thead><tr><th>Queue</th><th>Open</th><th></th></tr></thead>
        <tbody>
          <tr><td data-label="Queue">Admissions enquiries</td><td data-label="Open"><strong><?= (int)$counts['enquiries_open'] ?></strong></td><td><a href="<?= url('/admin/enquiries/list.php?status=new') ?>" class="card-link">Open &rarr;</a></td></tr>
          <tr><td data-label="Queue">Feedback &amp; complaints</td><td data-label="Open"><strong><?= (int)$counts['feedback_open'] ?></strong></td><td><a href="<?= url('/admin/feedback/list.php?status=submitted') ?>" class="card-link">Open &rarr;</a></td></tr>
          <tr><td data-label="Queue">Maintenance work orders</td><td data-label="Open"><strong><?= (int)$counts['workorders_open'] ?></strong></td><td><a href="<?= url('/admin/maintenance/list.php') ?>" class="card-link">Open &rarr;</a></td></tr>
          <tr><td data-label="Queue">Assets needing attention</td><td data-label="Open"><strong><?= (int)$counts['assets_attention'] ?></strong></td><td><a href="<?= url('/admin/assets/list.php?cond=poor') ?>" class="card-link">Open &rarr;</a></td></tr>
          <tr><td data-label="Queue">Documents past review date</td><td data-label="Open"><strong><?= (int)$counts['docs_review_overdue'] ?></strong></td><td><a href="<?= url('/admin/documents/list.php') ?>" class="card-link">Open &rarr;</a></td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head"><h3>Latest workflow movement</h3></div>
    <?php if ($recentWorkflows): foreach ($recentWorkflows as $w): ?>
      <div class="activity-item">
        <div class="activity-dot">&#128257;</div>
        <div><div class="activity-text"><?= wf_badge($w['to_status']) ?> <span style="color:var(--color-text-muted);"><?= e(ucfirst(rtrim($w['entity_type'], 's'))) ?> #<?= (int) $w['entity_id'] ?></span><?= $w['note'] ? ' &mdash; ' . e(mb_substr($w['note'], 0, 60)) : '' ?></div><div class="activity-time"><?= e(format_date($w['created_at'], 'd M Y, g:i A')) ?></div></div>
      </div>
    <?php endforeach; else: ?>
      <p class="form-note">No workflow activity recorded yet.</p>
    <?php endif; ?>
  </div>
</div>

<div class="admin-grid-2">
  <div class="panel">
    <div class="panel-head"><h3>News status</h3></div>
    <div class="chart-box" style="height:240px;"><canvas data-chart="doughnut" data-labels='<?= json_encode(['Published','Approved','Review','Draft','Archived']) ?>' data-values='<?= json_encode([$statusMap['published'],$statusMap['approved'],$statusMap['review'],$statusMap['draft'],$statusMap['archived']]) ?>'></canvas></div>
  </div>
  <div class="panel">
    <div class="panel-head"><h3>Audit activity (last 7 days)</h3></div>
    <div class="chart-box" style="height:240px;"><canvas data-chart="line" data-label="Actions" data-labels='<?= json_encode($activityLabels) ?>' data-values='<?= json_encode($activityValues) ?>'></canvas></div>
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
    <table class="data-table keep-table">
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
