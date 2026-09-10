<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'academic_manager']);

$pageTitle = 'Teacher Accounts';
$activeSidebar = 'teachers';

$search = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? ''); // all | pending | active | inactive

$where = ["r.name = 'teacher'"];
$params = [];
if ($search !== '') {
    $where[] = '(u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ?)';
    array_push($params, "%$search%", "%$search%", "%$search%");
}
if ($statusFilter === 'pending') { $where[] = 'u.is_active = 0'; }
if ($statusFilter === 'active') { $where[] = 'u.is_active = 1'; }
if ($statusFilter === 'inactive') { $where[] = 'u.is_active = 0'; }
$whereSql = 'WHERE ' . implode(' AND ', $where);

try {
    $teachers = db_query(
        "SELECT u.id, u.full_name, u.username, u.email, u.is_active, u.last_login_at, u.created_at,
                (SELECT COUNT(*) FROM assignments a WHERE a.uploaded_by = u.id) AS upload_count
         FROM users u JOIN roles r ON r.id = u.role_id
         $whereSql
         ORDER BY u.is_active ASC, u.created_at DESC",
        $params
    )->fetchAll();
    $pendingCount = (int) db_query("SELECT COUNT(*) c FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = 'teacher' AND u.is_active = 0")->fetch()['c'];
} catch (Throwable $e) {
    khs_log('app', 'Teacher list query failed: ' . $e->getMessage());
    $teachers = []; $pendingCount = 0;
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>Teacher Accounts (<?= count($teachers) ?>)</h3>
    <div style="display:flex;gap:8px;align-items:center;">
      <span class="badge <?= $pendingCount > 0 ? 'badge-danger' : 'badge-success' ?>"><?= $pendingCount ?> pending</span>
      <a href="<?= url('/admin/teacher/list.php') ?>" class="btn btn-ghost btn-sm">Refresh</a>
    </div>
  </div>

  <div class="status-tabs">
    <a class="btn btn-ghost btn-sm" style="<?= $statusFilter === '' ? 'background:var(--color-primary);color:#fff;' : '' ?>" href="?<?= $search !== '' ? 'q=' . urlencode($search) : '' ?>">All</a>
    <a class="btn btn-ghost btn-sm" style="<?= $statusFilter === 'pending' ? 'background:var(--color-primary);color:#fff;' : '' ?>" href="?<?= $search !== '' ? 'q=' . urlencode($search) . '&' : '' ?>status=pending">Pending Approval</a>
    <a class="btn btn-ghost btn-sm" style="<?= $statusFilter === 'active' ? 'background:var(--color-primary);color:#fff;' : '' ?>" href="?<?= $search !== '' ? 'q=' . urlencode($search) . '&' : '' ?>status=active">Active</a>
    <a class="btn btn-ghost btn-sm" style="<?= $statusFilter === 'inactive' ? 'background:var(--color-primary);color:#fff;' : '' ?>" href="?<?= $search !== '' ? 'q=' . urlencode($search) . '&' : '' ?>status=inactive">Inactive</a>
  </div>

  <form method="get" class="form-row" style="align-items:flex-end;gap:10px;max-width:420px;margin-bottom:18px;">
    <?php if ($statusFilter !== ''): ?><input type="hidden" name="status" value="<?= e($statusFilter) ?>"><?php endif; ?>
    <div class="admin-search" style="flex:1;">
      <span>&#128269;</span>
      <input type="text" name="q" placeholder="Search name, username, email..." value="<?= e($search) ?>">
    </div>
    <button type="submit" class="btn btn-ghost btn-sm">Search</button>
  </form>

  <?php if ($teachers): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table keep-table">
      <thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Uploads</th><th>Status</th><th>Registered</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($teachers as $t): ?>
        <tr>
          <td data-label="Name"><?= e($t['full_name']) ?></td>
          <td data-label="Username"><code><?= e($t['username']) ?></code></td>
          <td data-label="Email"><?= e($t['email']) ?></td>
          <td data-label="Uploads"><?= (int) $t['upload_count'] ?></td>
          <td data-label="Status"><span class="badge <?= $t['is_active'] ? 'badge-success' : ($t['upload_count'] > 0 ? 'badge-warning' : 'badge-neutral') ?>"><?= $t['is_active'] ? 'Active' : 'Pending' ?></span></td>
          <td data-label="Registered"><?= e(format_date($t['created_at'], 'd M Y')) ?></td>
          <td data-label="Actions">
            <div class="row-actions">
              <form method="post" action="<?= url('/admin/teacher/status.php') ?>" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                <input type="hidden" name="to" value="<?= $t['is_active'] ? '0' : '1' ?>">
                <button type="submit" class="card-link" style="border:none;background:none;cursor:pointer;padding:0;"><?= $t['is_active'] ? 'Deactivate' : 'Approve' ?></button>
              </form>
              <a href="<?= url('/admin/users/edit.php?id=') . (int) $t['id'] ?>" class="card-link">Edit account</a>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <p class="form-note">No teacher accounts found.</p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>