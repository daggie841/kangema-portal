<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin']);

$pageTitle = 'Users & Access';
$activeSidebar = 'users';

$search = trim($_GET['q'] ?? '');
$roleFilter = trim($_GET['role'] ?? '');
$tab = $_GET['tab'] ?? ($roleFilter === 'teacher' ? 'teachers' : 'all');
if ($tab !== 'teachers' && $tab !== 'all') $tab = 'all';
if ($tab === 'teachers') $roleFilter = 'teacher';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 50;
$offset = ($page - 1) * $perPage;

$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ?)';
    array_push($params, "%$search%", "%$search%", "%$search%");
}
if ($roleFilter !== '') { $where[] = 'r.name = ?'; $params[] = $roleFilter; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$orderBy = "r.name = 'super_admin' DESC, u.full_name";

try {
    $total = db_query(
        "SELECT COUNT(*) c FROM users u JOIN roles r ON r.id = u.role_id $whereSql",
        $params
    )->fetch()['c'];
    $rows = db_query(
        "SELECT u.id, u.full_name, u.username, u.email, u.is_active, u.last_login_at, u.created_at, r.name AS role
         FROM users u JOIN roles r ON r.id = u.role_id
         $whereSql
         ORDER BY $orderBy LIMIT $perPage OFFSET $offset",
        $params
    )->fetchAll();
    $roles = db_query('SELECT name FROM roles ORDER BY name')->fetchAll();
    $teacherTotal = (int) db_query("SELECT COUNT(*) c FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = 'teacher'")->fetch()['c'];
} catch (Throwable $e) {
    khs_log('app', 'User list query failed: ' . $e->getMessage());
    $rows = []; $total = 0; $roles = [];
    $teacherTotal = 0;
}
$totalPages = max(1, (int) ceil($total / $perPage));

function role_label(string $role): string {
    return ucwords(str_replace('_', ' ', $role));
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>Staff Accounts (<?= (int) $total ?>)</h3>
    <a href="<?= url('/admin/users/add.php') ?>" class="btn btn-primary btn-sm">+ Add User</a>
  </div>

  <div class="seg-tabs" role="tablist" style="margin-bottom:16px;border-bottom:1px solid var(--color-border);">
    <a href="?<?= http_build_query(array_merge(array_filter(['q' => $search]), ['tab' => 'all'])) ?>" style="display:inline-block;padding:8px 14px 10px;margin-right:2px;border-bottom:2px solid <?= $tab === 'all' ? 'var(--color-primary)' : 'transparent' ?>;font-weight:600;color:<?= $tab === 'all' ? 'var(--color-primary)' : 'var(--color-text)' ?>;">All Users <span class="form-note">(<?= (int) $total ?>)</span></a>
    <a href="?<?= http_build_query(array_merge(array_filter(['q' => $search]), ['tab' => 'teachers'])) ?>" style="display:inline-block;padding:8px 14px 10px;margin-right:2px;border-bottom:2px solid <?= $tab === 'teachers' ? 'var(--color-primary)' : 'transparent' ?>;font-weight:600;color:<?= $tab === 'teachers' ? 'var(--color-primary)' : 'var(--color-text)' ?>;">Teachers <span class="form-note">(<?= (int) $teacherTotal ?>)</span></a>
  </div>

  <form method="get" class="form-row" style="margin-bottom:18px;max-width:560px;">
    <input type="hidden" name="tab" value="<?= e($tab) ?>">
    <div class="admin-search" style="flex:1;">
      <span>&#128269;</span>
      <input type="text" name="q" placeholder="Search name, username or email..." value="<?= e($search) ?>">
    </div>
    <?php if ($tab !== 'teachers'): ?>
    <select name="role" style="width:auto;" onchange="this.form.submit()">
      <option value="">All roles</option>
      <?php foreach ($roles as $r): ?>
        <option value="<?= e($r['name']) ?>" <?= $roleFilter === $r['name'] ? 'selected' : '' ?>><?= e(role_label($r['name'])) ?></option>
      <?php endforeach; ?>
    </select>
    <?php endif; ?>
  </form>

  <?php if ($rows): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table compact responsive-cards" style="line-height:1.1;">
      <thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Last Login</th><th></th></tr></thead>
      <tbody style="vertical-align:top;">
      <?php foreach ($rows as $r): $protected = $r['role'] === 'super_admin'; ?>
        <tr>
          <td data-label="Name"><?= e($r['full_name']) ?><?= $protected ? ' <span title="Protected account">&#128274;</span>' : '' ?></td>
          <td data-label="Username"><code><?= e($r['username']) ?></code></td>
          <td data-label="Email"><span title="<?= e($r['email']) ?>"><?= e(mb_strimwidth($r['email'], 0, 7, '…')) ?></span></td>
          <td data-label="Role"><span class="badge <?= $protected ? 'badge-danger' : 'badge-info' ?>"><?= e(role_label($r['role'])) ?></span></td>
          <td data-label="Status"><span class="badge <?= $r['is_active'] ? 'badge-success' : 'badge-neutral' ?>"><?= $r['is_active'] ? 'Active' : 'Inactive' ?></span></td>
          <td data-label="Last Login"><?= $r['last_login_at'] ? e(format_date($r['last_login_at'], 'd M Y, g:i A')) : 'Never' ?></td>
          <td style="display:flex;gap:8px;align-items:center;">
            <?php if ($protected): ?>
              <a href="<?= url('/admin/users/password.php?id=') . (int) $r['id'] ?>" class="card-link">Password</a>
            <?php else: ?>
              <?php if ($r['role'] === 'teacher'): ?>
                <a href="<?= url('/admin/users/teacher_assign.php?id=') . (int) $r['id'] ?>" class="card-link" title="Assign classes, term and role/designation">Classes</a>
              <?php endif; ?>
              <a href="<?= url('/admin/users/edit.php?id=') . (int) $r['id'] ?>" class="card-link">Edit</a>
              <a href="<?= url('/admin/users/password.php?id=') . (int) $r['id'] ?>" class="card-link">Password</a>
              <form method="post" action="<?= url('/admin/users/status.php') ?>" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                <input type="hidden" name="to" value="<?= $r['is_active'] ? '0' : '1' ?>">
                <button type="submit" class="card-link" style="border:none;background:none;cursor:pointer;padding:0;"><?= $r['is_active'] ? 'Deactivate' : 'Activate' ?></button>
              </form>
              <a href="<?= url('/admin/users/delete.php?id=') . (int) $r['id'] ?>" class="card-link" style="color:var(--color-danger);" data-confirm="Permanently delete this user account?">Delete</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($totalPages > 1):
      $qs = array_filter(['q' => $search, 'role' => $roleFilter, 'tab' => $tab]);
      ?>
    <div class="flex-between" style="margin-top:14px;flex-wrap:wrap;gap:8px;">
      <div style="display:flex;flex-wrap:wrap;gap:6px;">
        <a href="?<?= http_build_query($qs + ['page' => 1]) ?>" class="btn btn-ghost btn-sm">&laquo; First</a>
        <a href="?<?= http_build_query($qs + ['page' => max(1, $page - 1)]) ?>" class="btn btn-ghost btn-sm">&lsaquo; Prev</a>
        <span class="btn btn-ghost btn-sm" style="background:var(--color-primary);color:#fff;border-color:var(--color-primary);">Page <?= $page ?> of <?= $totalPages ?></span>
        <a href="?<?= http_build_query($qs + ['page' => min($totalPages, $page + 1)]) ?>" class="btn btn-ghost btn-sm">Next &rsaquo;</a>
        <a href="?<?= http_build_query($qs + ['page' => $totalPages]) ?>" class="btn btn-ghost btn-sm">Last &raquo;</a>
      </div>
      <span class="form-note" style="margin:0;">Showing <?= count($rows) ?> of <?= (int) $total ?> users</span>
    </div>
  <?php endif; ?>
  <?php else: ?>
    <p class="form-note">No user accounts match.</p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
