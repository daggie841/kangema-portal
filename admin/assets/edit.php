<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'operations_manager']);

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];

try {
    $asset = db_query('SELECT * FROM assets WHERE id = ?', [$id])->fetch();
    $facilities = db_query('SELECT id, name FROM facilities ORDER BY name')->fetchAll();
    $staff = db_query('SELECT id, full_name FROM users WHERE is_active = 1 ORDER BY full_name')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Asset edit load failed: ' . $e->getMessage());
    $asset = null; $facilities = []; $staff = [];
}

if (!$asset) {
    flash_set('error', 'Asset not found.');
    redirect('/admin/assets/list.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $name = clean($_POST['name'] ?? '');
    $category = clean($_POST['category'] ?? '');

    if ($name === '' || $category === '') {
        $errors[] = 'Asset name and category are required.';
    } else {
        try {
            db_query(
                'UPDATE assets SET asset_tag=?, name=?, category=?, facility_id=?, location_text=?, condition_state=?, status=?, serial_number=?, quantity=?, purchase_date=?, purchase_cost=?, responsible_user=?, notes=? WHERE id=?',
                [
                    clean($_POST['asset_tag'] ?? '') ?: $asset['asset_tag'],
                    $name, $category,
                    (int) ($_POST['facility_id'] ?? 0) ?: null,
                    clean($_POST['location_text'] ?? '') ?: null,
                    in_array($_POST['condition_state'] ?? '', ['good', 'fair', 'poor', 'condemned'], true) ? $_POST['condition_state'] : 'good',
                    in_array($_POST['status'] ?? '', ['active', 'under_repair', 'idle', 'disposed'], true) ? $_POST['status'] : 'active',
                    clean($_POST['serial_number'] ?? '') ?: null,
                    max(1, (int) ($_POST['quantity'] ?? 1)),
                    ($_v = clean($_POST['purchase_date'] ?? '')) !== '' && strtotime($_v) ? date('Y-m-d', strtotime($_v)) : null,
                    ($_c = clean($_POST['purchase_cost'] ?? '')) !== '' ? (float) $_c : null,
                    (int) ($_POST['responsible_user'] ?? 0) ?: null,
                    clean($_POST['notes'] ?? '') ?: null,
                    $id,
                ]
            );
            audit('update', 'assets', $id, $asset['asset_tag']);
            flash_set('success', 'Asset updated.');
            redirect('/admin/assets/list.php');
        } catch (Throwable $e) {
            khs_log('database', 'Asset update failed: ' . $e->getMessage());
            $errors[] = 'Could not save the asset. The error has been logged.';
        }
    }
    foreach (['asset_tag','name','category','location_text','serial_number','quantity','purchase_date','purchase_cost','notes'] as $k) {
        $asset[$k] = $_POST[$k] ?? $asset[$k];
    }
}

$pageTitle = 'Edit Asset — ' . $asset['asset_tag'];
$activeSidebar = 'assets';
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Edit Asset: <code><?= e($asset['asset_tag']) ?></code></h3><a href="<?= url('/admin/assets/list.php') ?>" class="card-link">&larr; Back to register</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>

  <form method="post" style="max-width:720px;">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <div class="form-row">
      <div class="form-group"><label for="a-tag">Asset Tag</label><input id="a-tag" name="asset_tag" type="text" maxlength="30" required value="<?= e($asset['asset_tag']) ?>"></div>
      <div class="form-group"><label for="a-serial">Serial Number</label><input id="a-serial" name="serial_number" type="text" maxlength="50" value="<?= e($asset['serial_number'] ?? '') ?>"></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label for="a-name">Asset Name</label><input id="a-name" name="name" type="text" maxlength="100" required value="<?= e($asset['name']) ?>"></div>
      <div class="form-group"><label for="a-cat">Category</label><input id="a-cat" name="category" type="text" list="cat-list" maxlength="50" required value="<?= e($asset['category']) ?>">
        <datalist id="cat-list">
          <option value="Furniture"><option value="ICT Equipment"><option value="Laboratory"><option value="Kitchen">
          <option value="Transport"><option value="Sports"><option value="Generator / Power"><option value="Water Systems"><option value="Farm"><option value="Other">
        </datalist>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="a-facility">Facility</label>
        <select id="a-facility" name="facility_id">
          <option value="">— None —</option>
          <?php foreach ($facilities as $f): ?><option value="<?= (int) $f['id'] ?>" <?= $asset['facility_id'] == $f['id'] ? 'selected' : '' ?>><?= e($f['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label for="a-location">Location Detail</label><input id="a-location" name="location_text" type="text" maxlength="80" value="<?= e($asset['location_text'] ?? '') ?>"></div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="a-cond">Condition</label>
        <select id="a-cond" name="condition_state">
          <?php foreach (['good', 'fair', 'poor', 'condemned'] as $c): ?><option value="<?= $c ?>" <?= $asset['condition_state'] === $c ? 'selected' : '' ?>><?= ucfirst($c) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="a-status">Status</label>
        <select id="a-status" name="status">
          <?php foreach (['active', 'under_repair', 'idle', 'disposed'] as $s): ?><option value="<?= $s ?>" <?= $asset['status'] === $s ? 'selected' : '' ?>><?= wf_label($s) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label for="a-qty">Quantity</label><input id="a-qty" name="quantity" type="number" min="1" value="<?= (int) $asset['quantity'] ?>"></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label for="a-pdate">Purchase Date</label><input id="a-pdate" name="purchase_date" type="date" value="<?= e($asset['purchase_date'] ?? '') ?>"></div>
      <div class="form-group"><label for="a-cost">Purchase Cost (KES)</label><input id="a-cost" name="purchase_cost" type="number" step="0.01" min="0" value="<?= e($asset['purchase_cost'] ?? '') ?>"></div>
      <div class="form-group">
        <label for="a-resp">Responsible Staff</label>
        <select id="a-resp" name="responsible_user">
          <option value="">— None —</option>
          <?php foreach ($staff as $s): ?><option value="<?= (int) $s['id'] ?>" <?= $asset['responsible_user'] == $s['id'] ? 'selected' : '' ?>><?= e($s['full_name']) ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-group"><label for="a-notes">Notes</label><textarea id="a-notes" name="notes" rows="3" maxlength="300"><?= e($asset['notes'] ?? '') ?></textarea></div>
    <button type="submit" class="btn btn-primary">Save Changes</button>
  </form>

  <h3 style="font-size:1rem;margin-top:28px;">Maintenance history for this asset</h3>
  <?php
  try {
      $workOrders = db_query(
          'SELECT id, reference_code, title, status, completed_at, created_at FROM maintenance_reports WHERE asset_id = ? ORDER BY created_at DESC',
          [$id]
      )->fetchAll();
  } catch (Throwable $e) {
      khs_log('app', 'Asset work-order history failed: ' . $e->getMessage());
      $workOrders = [];
  }
  if ($workOrders): ?>
  <div class="table-wrap" style="max-width:720px;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Ref</th><th>Issue</th><th>Status</th><th>Completed</th></tr></thead>
      <tbody>
        <?php foreach ($workOrders as $w): ?>
        <tr>
          <td data-label="Ref"><code><?= e($w['reference_code']) ?></code></td>
          <td data-label="Issue"><a href="<?= url('/admin/maintenance/view.php?id=') . (int) $w['id'] ?>"><?= e($w['title']) ?></a></td>
          <td data-label="Status"><?= wf_badge($w['status']) ?></td>
          <td data-label="Completed"><?= $w['completed_at'] ? e(format_date($w['completed_at'], 'd M Y')) : '—' ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
  <p class="form-note">No work orders linked to this asset yet.</p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
