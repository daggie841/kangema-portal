<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

$pageTitle = 'Admissions Enquiries';
$activeSidebar = 'enquiries';

$statuses = ['new', 'under_review', 'responded', 'closed'];
$filter = in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : '';
$search = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

$where = [];
$params = [];
if ($filter !== '') { $where[] = 'e.status = ?'; $params[] = $filter; }
if ($search !== '') {
    $where[] = '(e.student_name LIKE ? OR e.parent_name LIKE ? OR e.parent_email LIKE ?)';
    array_push($params, "%$search%", "%$search%", "%$search%");
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

try {
    $countParams = $params;
    $total = db_query("SELECT COUNT(*) c FROM enquiries e $whereSql", $countParams)->fetch()['c'];

    array_push($params, $perPage, $offset);
    $rows = db_query(
        "SELECT e.*, u.full_name AS assignee FROM enquiries e
         LEFT JOIN users u ON u.id = e.assigned_to
         $whereSql
         ORDER BY FIELD(e.status,'new','under_review','responded','closed'), e.created_at DESC
         LIMIT ? OFFSET ?",
        $params
    )->fetchAll();

    $counts = db_query('SELECT status, COUNT(*) c FROM enquiries GROUP BY status')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Enquiry list query failed: ' . $e->getMessage());
    $total = 0; $rows = []; $counts = [];
}
$countMap = array_column($counts, 'c', 'status');
$totalPages = max(1, (int) ceil($total / $perPage));
$tabQuery = static fn(string $s): string => ($s === '' ? '' : '&status=' . $s) . ($search !== '' ? '&q=' . urlencode($search) : '');

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Admissions Enquiries (<?= (int) $total ?>)</h3></div>

  <div class="status-tabs">
    <a class="btn btn-ghost btn-sm" style="<?= $filter === '' ? 'background:var(--color-primary);color:#fff;' : '' ?>"
       href="?<?= e($tabQuery('')) ?>">All (<?= (int) array_sum($countMap) ?>)</a>
    <?php foreach ($statuses as $s): ?>
      <a class="btn btn-ghost btn-sm" style="<?= $filter === $s ? 'background:var(--color-primary);color:#fff;' : '' ?>"
         href="?status=<?= $s ?><?= $search !== '' ? '&q=' . urlencode($search) : '' ?>">
        <?= e(wf_label($s)) ?> (<?= (int) ($countMap[$s] ?? 0) ?>)</a>
    <?php endforeach; ?>
  </div>

  <form method="get" style="margin-bottom:18px;">
    <div class="admin-search" style="width:340px;max-width:100%;">
      <span>&#128269;</span>
      <input type="text" name="q" placeholder="Search student, parent or email..." value="<?= e($search) ?>">
      <?php if ($filter !== ''): ?><input type="hidden" name="status" value="<?= e($filter) ?>"><?php endif; ?>
    </div>
  </form>

  <?php if ($rows): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Student</th><th>Parent</th><th>Intake</th><th>Received</th><th>Status</th><th>Assigned</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td data-label="Student"><?= e($r['student_name']) ?><?= $r['enquiry_type'] === 'transfer' ? ' <span style="font-size:.72rem;font-weight:600;color:var(--color-accent);white-space:nowrap;">(Transfer)</span>' : '' ?></td>
          <td data-label="Parent"><?= e($r['parent_name']) ?><br><small style="color:var(--color-text-muted);"><?= e($r['parent_email']) ?></small></td>
          <td data-label="Intake"><?= $r['intended_form'] ? 'Form ' . (int) $r['intended_form'] : '—' ?><?= $r['intended_term'] ? ', Term ' . (int) $r['intended_term'] : '' ?><?= $r['intended_year'] ? ' ' . (int) $r['intended_year'] : '' ?></td>
          <td data-label="Received"><?= e(format_date($r['created_at'], 'd M Y')) ?></td>
          <td data-label="Status"><?= wf_badge($r['status']) ?></td>
          <td data-label="Assigned"><?= e($r['assignee'] ?? '—') ?></td>
          <td><a href="<?= url('/admin/enquiries/view.php?id=') . (int) $r['id'] ?>" class="card-link">Open</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($totalPages > 1): ?>
    <div class="pagination" style="margin-top:16px;">
      <?php for ($p = 1; $p <= min($totalPages, 10); $p++): ?>
        <a href="?page=<?= $p ?><?= e($tabQuery($filter)) ?>" class="btn btn-ghost btn-sm" style="<?= $p === $page ? 'background:var(--color-primary);color:#fff;' : '' ?>"><?= $p ?></a>
      <?php endfor; ?>
    </div>
  <?php endif; ?>
  <?php else: ?>
    <p class="form-note">No enquiries found.</p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
