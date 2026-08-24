<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

$pageTitle = 'Feedback & Complaints';
$activeSidebar = 'feedback';

$statuses = ['submitted', 'assigned', 'investigating', 'resolved', 'closed'];
$filter = in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : '';
$typeFilter = in_array($_GET['type'] ?? '', ['complaint', 'compliment', 'suggestion'], true) ? ($_GET['type'] ?? '') : '';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

$where = [];
$params = [];
if ($filter !== '') { $where[] = 'f.status = ?'; $params[] = $filter; }
if ($typeFilter !== '') { $where[] = 'f.type = ?'; $params[] = $typeFilter; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

try {
    $total = db_query("SELECT COUNT(*) c FROM feedback_submissions f $whereSql", $params)->fetch()['c'];
    $listParams = array_merge($params, [$perPage, $offset]);
    $rows = db_query(
        "SELECT f.*, u.full_name AS assignee FROM feedback_submissions f
         LEFT JOIN users u ON u.id = f.assigned_to
         $whereSql
         ORDER BY FIELD(f.status,'submitted','assigned','investigating','resolved','closed'), f.created_at DESC
         LIMIT ? OFFSET ?",
        $listParams
    )->fetchAll();
    $counts = db_query('SELECT status, COUNT(*) c FROM feedback_submissions GROUP BY status')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Feedback list query failed: ' . $e->getMessage());
    $total = 0; $rows = []; $counts = [];
}
$countMap = array_column($counts, 'c', 'status');
$totalPages = max(1, (int) ceil($total / $perPage));
$typeBadge = ['complaint' => 'badge-danger', 'compliment' => 'badge-success', 'suggestion' => 'badge-info'];

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Feedback &amp; Complaints (<?= (int) $total ?>)</h3></div>

  <div class="status-tabs">
    <a class="btn btn-ghost btn-sm" style="<?= $filter === '' ? 'background:var(--color-primary);color:#fff;' : '' ?>"
       href="?<?= $typeFilter ? "type=$typeFilter" : '' ?>">All (<?= (int) array_sum($countMap) ?>)</a>
    <?php foreach ($statuses as $s): ?>
      <a class="btn btn-ghost btn-sm" style="<?= $filter === $s ? 'background:var(--color-primary);color:#fff;' : '' ?>"
         href="?status=<?= $s ?><?= $typeFilter ? "&type=$typeFilter" : '' ?>">
        <?= e(wf_label($s)) ?> (<?= (int) ($countMap[$s] ?? 0) ?>)</a>
    <?php endforeach; ?>
  </div>

  <div class="status-tabs">
    <?php foreach (['complaint', 'compliment', 'suggestion'] as $t): ?>
      <a class="btn btn-sm <?= $typeFilter === $t ? 'btn-primary' : 'btn-ghost' ?>" href="?type=<?= $t ?><?= $filter ? "&status=$filter" : '' ?>"><?= ucfirst($t) ?></a>
    <?php endforeach; ?>
    <?php if ($typeFilter): ?><a class="btn btn-ghost btn-sm" href="?<?= $filter ? "status=$filter" : '' ?>">&times; clear type filter</a><?php endif; ?>
  </div>

  <?php if ($rows): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Code</th><th>Subject</th><th>Type</th><th>Submitted</th><th>Status</th><th>Assigned</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td data-label="Code"><code><?= e($r['tracking_code']) ?></code></td>
          <td data-label="Subject"><?= e($r['subject']) ?><br><small style="color:var(--color-text-muted);"><?= $r['is_anonymous'] ? 'Anonymous' : e($r['submitter_name'] ?? '—') ?></small></td>
          <td data-label="Type"><span class="badge <?= $typeBadge[$r['type']] ?>"><?= ucfirst($r['type']) ?></span></td>
          <td data-label="Submitted"><?= e(format_date($r['created_at'], 'd M Y')) ?></td>
          <td data-label="Status"><?= wf_badge($r['status']) ?></td>
          <td data-label="Assigned"><?= e($r['assignee'] ?? '—') ?></td>
          <td><a href="<?= url('/admin/feedback/view.php?id=') . (int) $r['id'] ?>" class="card-link">Open</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($totalPages > 1): ?>
    <div class="flex-between" style="margin-top:16px;">
      <?php for ($p = 1; $p <= min($totalPages, 10); $p++): ?>
        <a href="?page=<?= $p ?><?= $filter ? "&status=$filter" : '' ?><?= $typeFilter ? "&type=$typeFilter" : '' ?>" class="btn btn-ghost btn-sm" style="<?= $p === $page ? 'background:var(--color-primary);color:#fff;' : '' ?>"><?= $p ?></a>
      <?php endfor; ?>
    </div>
  <?php endif; ?>
  <?php else: ?>
    <p class="form-note">No submissions found.</p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
