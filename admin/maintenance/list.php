<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'operations_manager']);

$pageTitle = 'Maintenance Work Orders';
$activeSidebar = 'maintenance';

$statuses = ['reported', 'assigned', 'in_progress', 'completed', 'verified'];
$filter = in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : '';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

$where = [];
$params = [];
if ($filter !== '') { $where[] = 'm.status = ?'; $params[] = $filter; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

try {
    $total = db_query("SELECT COUNT(*) c FROM maintenance_reports m $whereSql", $params)->fetch()['c'];
    $rows = db_query(
        "SELECT m.*, u.full_name AS assignee, f.name AS facility
         FROM maintenance_reports m
         LEFT JOIN users u ON u.id = m.assigned_to
         LEFT JOIN facilities f ON f.id = m.facility_id
         $whereSql
         ORDER BY FIELD(m.priority,'urgent','high','medium','low'),
                  FIELD(m.status,'reported','assigned','in_progress','completed','verified'),
                  m.created_at DESC
         LIMIT $perPage OFFSET $offset",
        $params
    )->fetchAll();
    $counts = db_query('SELECT status, COUNT(*) c FROM maintenance_reports GROUP BY status')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Maintenance list query failed: ' . $e->getMessage());
    $total = 0; $rows = []; $counts = [];
}
$countMap = array_column($counts, 'c', 'status');
$totalPages = max(1, (int) ceil($total / $perPage));
$priorityBadge = ['low' => 'badge-neutral', 'medium' => 'badge-info', 'high' => 'badge-warning', 'urgent' => 'badge-danger'];

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>Work Orders (<?= (int) $total ?>)</h3>
  </div>

  <div class="status-tabs">
    <a class="btn btn-ghost btn-sm" style="<?= $filter === '' ? 'background:var(--color-primary);color:#fff;' : '' ?>"
       href="?">All (<?= (int) array_sum($countMap) ?>)</a>
    <?php foreach ($statuses as $s): ?>
      <a class="btn btn-ghost btn-sm" style="<?= $filter === $s ? 'background:var(--color-primary);color:#fff;' : '' ?>"
         href="?status=<?= $s ?>"><?= e(wf_label($s)) ?> (<?= (int) ($countMap[$s] ?? 0) ?>)</a>
    <?php endforeach; ?>
  </div>

  <?php if ($rows): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Ref</th><th>Issue</th><th>Priority</th><th>Location</th><th>Reported</th><th>Status</th><th>Assigned</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r):
          // Flag anything still open more than 7 days after reporting.
          $ageDays = (int) floor((time() - strtotime($r['created_at'])) / 86400);
          $overdue = $r['status'] !== 'verified' && $ageDays > 7;
      ?>
        <tr>
          <td data-label="Ref"><code><?= e($r['reference_code']) ?></code><?= $r['source'] === 'staff' ? '<br><small style="color:var(--color-text-muted);">staff</small>' : '' ?></td>
          <td data-label="Issue"><?= e($r['title']) ?></td>
          <td data-label="Priority"><span class="badge <?= $priorityBadge[$r['priority']] ?>"><?= e(ucfirst($r['priority'])) ?></span></td>
          <td data-label="Location"><?= e($r['facility'] ?? $r['location_text'] ?? '—') ?></td>
          <td data-label="Reported"><?= e(format_date($r['created_at'], 'd M Y')) ?><?= $overdue ? '<br><span class="badge badge-warning">' . $ageDays . ' days open</span>' : '' ?></td>
          <td data-label="Status"><?= wf_badge($r['status']) ?></td>
          <td data-label="Assigned"><?= e($r['assignee'] ?? '—') ?></td>
          <td><a href="<?= url('/admin/maintenance/view.php?id=') . (int) $r['id'] ?>" class="card-link">Open</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($totalPages > 1): ?>
    <div class="flex-between" style="margin-top:16px;">
      <?php for ($p = 1; $p <= min($totalPages, 10); $p++): ?>
        <a href="?page=<?= $p ?><?= $filter !== '' ? "&status=$filter" : '' ?>" class="btn btn-ghost btn-sm" style="<?= $p === $page ? 'background:var(--color-primary);color:#fff;' : '' ?>"><?= $p ?></a>
      <?php endfor; ?>
    </div>
  <?php endif; ?>
  <?php else: ?>
    <p class="form-note">No work orders found.</p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
