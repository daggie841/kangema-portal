<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin']);

$pageTitle = 'Users & Access';
$activeSidebar = 'users';

$search = trim($_GET['q'] ?? '');
$roleFilter = trim($_GET['role'] ?? '');

$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ?)';
    array_push($params, "%$search%", "%$search%", "%$search%");
}
if ($roleFilter !== '') { $where[] = 'r.name = ?'; $params[] = $roleFilter; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

try {
    $rows = db_query(
        "SELECT u.id, u.full_name, u.username, u.email, u.is_active, u.last_login_at, u.created_at, r.name AS role
         FROM users u JOIN roles r ON r.id = u.role_id
         $whereSql
         ORDER BY r.name = 'super_admin' DESC, u.full_name",
        $params
    )->fetchAll();
    $roles = db_query('SELECT name FROM roles ORDER BY name')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'User list query failed: ' . $e->getMessage());
    $rows = []; $roles = [];
}

function role_label(string $role): string {
    return ucwords(str_replace('_', ' ', $role));
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>Staff Accounts (<?= count($rows) ?>)</h3>
    <a href="<?= url('/admin/users/add.php') ?>" class="btn btn-primary btn-sm">+ Add User</a>
  </div>

  <p class="form-note" style="margin-bottom:14px;">
    <strong>Super Admin accounts are protected.</strong> They cannot be edited, deactivated or deleted from the panel — manage them directly in the database to avoid losing access.
  </p>

  <form method="get" class="form-row" style="margin-bottom:18px;max-width:560px;">
    <div class="admin-search" style="flex:1;">
      <span>&#128269;</span>
      <input type="text" name="q" placeholder="Search name, username or email..." value="<?= e($search) ?>">
    </div>
    <select name="role" style="width:auto;" onchange="this.form.submit()">
      <option value="">All roles</option>
      <?php foreach ($roles as $r): ?>
        <option value="<?= e($r['name']) ?>" <?= $roleFilter === $r['name'] ? 'selected' : '' ?>><?= e(role_label($r['name'])) ?></option>
      <?php endforeach; ?>
    </select>
  </form>

  <?php if ($rows): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Last Login</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): $protected = $r['role'] === 'super_admin'; ?>
        <tr>
          <td data-label="Name"><?= e($r['full_name']) ?><?= $protected ? ' <span title="Protected account">&#128274;</span>' : '' ?></td>
          <td data-label="Username"><code><?= e($r['username']) ?></code></td>
          <td data-label="Email"><?= e($r['email']) ?></td>
          <td data-label="Role"><span class="badge <?= $protected ? 'badge-danger' : 'badge-info' ?>"><?= e(role_label($r['role'])) ?></span></td>
          <td data-label="Status"><span class="badge <?= $r['is_active'] ? 'badge-success' : 'badge-neutral' ?>"><?= $r['is_active'] ? 'Active' : 'Inactive' ?></span></td>
          <td data-label="Last Login"><?= $r['last_login_at'] ? e(format_date($r['last_login_at'], 'd M Y, g:i A')) : 'Never' ?></td>
          <td style="display:flex;gap:8px;align-items:center;">
            <?php if ($protected): ?>
              <span class="form-note">Protected</span>
            <?php else: ?>
              <a href="<?= url('/admin/users/edit.php?id=') . (int) $r['id'] ?>" class="card-link">Edit</a>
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
  <?php else: ?>
    <p class="form-note">No user accounts match.</p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
