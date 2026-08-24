<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'operations_manager']);

$pageTitle = 'Assets & Inventory';
$activeSidebar = 'assets';

$search = trim($_GET['q'] ?? '');
$condition = in_array($_GET['cond'] ?? '', ['good', 'fair', 'poor', 'condemned'], true) ? ($_GET['cond'] ?? '') : '';
$category = trim($_GET['cat'] ?? '');

$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(a.name LIKE ? OR a.asset_tag LIKE ? OR a.serial_number LIKE ?)';
    array_push($params, "%$search%", "%$search%", "%$search%");
}
if ($condition !== '') { $where[] = 'a.condition_state = ?'; $params[] = $condition; }
if ($category !== '') { $where[] = 'a.category = ?'; $params[] = $category; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

try {
    $rows = db_query(
        "SELECT a.*, f.name AS facility, u.full_name AS responsible
         FROM assets a
         LEFT JOIN facilities f ON f.id = a.facility_id
         LEFT JOIN users u ON u.id = a.responsible_user
         $whereSql
         ORDER BY a.name",
        $params
    )->fetchAll();
    $categories = db_query('SELECT DISTINCT category FROM assets ORDER BY category')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Asset list query failed: ' . $e->getMessage());
    $rows = []; $categories = [];
}
$conditionBadge = ['good' => 'badge-success', 'fair' => 'badge-info', 'poor' => 'badge-warning', 'condemned' => 'badge-danger'];
$statusBadge = ['active' => 'badge-success', 'under_repair' => 'badge-warning', 'idle' => 'badge-neutral', 'disposed' => 'badge-danger'];

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>Asset Register (<?= count($rows) ?>)</h3>
    <a href="<?= url('/admin/assets/add.php') ?>" class="btn btn-primary btn-sm">+ Add Asset</a>
  </div>

  <div class="status-tabs">
    <a class="btn btn-ghost btn-sm" style="<?= $condition === '' ? 'background:var(--color-primary);color:#fff;' : '' ?>" href="?<?= $category ? 'cat=' . urlencode($category) : '' ?>">All conditions</a>
    <?php foreach (['good', 'fair', 'poor', 'condemned'] as $c): ?>
      <a class="btn btn-ghost btn-sm" style="<?= $condition === $c ? 'background:var(--color-primary);color:#fff;' : '' ?>" href="?cond=<?= $c ?><?= $category ? '&cat=' . urlencode($category) : '' ?>"><?= ucfirst($c) ?></a>
    <?php endforeach; ?>
  </div>

  <form method="get" class="form-row" style="margin-bottom:18px;max-width:560px;">
    <div class="admin-search" style="flex:1;">
      <span>&#128269;</span>
      <input type="text" name="q" placeholder="Search name, tag or serial..." value="<?= e($search) ?>">
    </div>
    <select name="cat" style="width:auto;" onchange="this.form.submit()">
      <option value="">All categories</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= e($c['category']) ?>" <?= $category === $c['category'] ? 'selected' : '' ?>><?= e($c['category']) ?></option>
      <?php endforeach; ?>
    </select>
  </form>

  <?php if ($rows): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Tag</th><th>Asset</th><th>Category</th><th>Location</th><th>Condition</th><th>Status</th><th>Responsible</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td data-label="Tag"><code><?= e($r['asset_tag']) ?></code></td>
          <td data-label="Asset"><?= e($r['name']) ?><?= $r['quantity'] > 1 ? ' &times;' . (int) $r['quantity'] : '' ?></td>
          <td data-label="Category"><?= e($r['category']) ?></td>
          <td data-label="Location"><?= e($r['facility'] ?? $r['location_text'] ?? '—') ?></td>
          <td data-label="Condition"><span class="badge <?= $conditionBadge[$r['condition_state']] ?>"><?= ucfirst($r['condition_state']) ?></span></td>
          <td data-label="Status"><span class="badge <?= $statusBadge[$r['status']] ?>"><?= e(wf_label($r['status'])) ?></span></td>
          <td data-label="Responsible"><?= e($r['responsible'] ?? '—') ?></td>
          <td style="display:flex;gap:8px;">
            <a href="<?= url('/admin/assets/edit.php?id=') . (int) $r['id'] ?>" class="card-link">Edit</a>
            <a href="<?= url('/admin/assets/delete.php?id=') . (int) $r['id'] ?>" class="card-link" style="color:var(--color-danger);" data-confirm="Remove this asset from the register?">Delete</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <p class="form-note">No assets match. Add your first asset with the button above.</p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
