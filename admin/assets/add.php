<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'operations_manager']);

$pageTitle = 'Add Asset';
$activeSidebar = 'assets';
$errors = [];

$facilities = [];
$staff = [];
try {
    $facilities = db_query('SELECT id, name FROM facilities ORDER BY name')->fetchAll();
    $staff = db_query('SELECT id, full_name FROM users WHERE is_active = 1 ORDER BY full_name')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Asset form lookups failed: ' . $e->getMessage());
}

function next_asset_tag(): string {
    try {
        $max = (int) db_query("SELECT COALESCE(MAX(CAST(SUBSTRING(asset_tag, 9) AS UNSIGNED)), 0) m FROM assets WHERE asset_tag LIKE 'KHS-AST-%'")->fetch()['m'];
        return sprintf('KHS-AST-%04d', $max + 1);
    } catch (Throwable $e) {
        return 'KHS-AST-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
    }
}

$suggestedTag = next_asset_tag();
$values = [
    'asset_tag' => '', 'name' => '', 'category' => '', 'facility_id' => '', 'location_text' => '',
    'condition_state' => 'good', 'status' => 'active', 'serial_number' => '', 'quantity' => '1',
    'purchase_date' => '', 'purchase_cost' => '', 'responsible_user' => '', 'notes' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach ($values as $k => $_) { $values[$k] = clean($_POST[$k] ?? ''); }

    if ($values['name'] === '' || $values['category'] === '') {
        $errors[] = 'Asset name and category are required.';
    } else {
        $tag = $values['asset_tag'] !== '' ? $values['asset_tag'] : next_asset_tag();
        try {
            db_query(
                'INSERT INTO assets (asset_tag, name, category, facility_id, location_text, condition_state, status, serial_number, quantity, purchase_date, purchase_cost, responsible_user, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $tag, $values['name'], $values['category'],
                    (int) $values['facility_id'] ?: null,
                    $values['location_text'] ?: null,
                    in_array($values['condition_state'], ['good', 'fair', 'poor', 'condemned'], true) ? $values['condition_state'] : 'good',
                    in_array($values['status'], ['active', 'under_repair', 'idle', 'disposed'], true) ? $values['status'] : 'active',
                    $values['serial_number'] ?: null,
                    max(1, (int) $values['quantity']),
                    $values['purchase_date'] !== '' && strtotime($values['purchase_date']) ? date('Y-m-d', strtotime($values['purchase_date'])) : null,
                    $values['purchase_cost'] !== '' ? (float) $values['purchase_cost'] : null,
                    (int) $values['responsible_user'] ?: null,
                    $values['notes'] ?: null,
                ]
            );
            audit('create', 'assets', (int) db()->lastInsertId(), $tag . ' — ' . $values['name']);
            flash_set('success', "Asset registered with tag {$tag}.");
            redirect('/admin/assets/list.php');
        } catch (Throwable $e) {
            khs_log('database', 'Asset insert failed: ' . $e->getMessage());
            $errors[] = str_contains($e->getMessage(), 'Duplicate') || str_contains($e->getMessage(), 'duplicate')
                ? 'That asset tag is already in use.'
                : 'Could not save the asset. The error has been logged.';
        }
    }
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Register a New Asset</h3><a href="<?= url('/admin/assets/list.php') ?>" class="card-link">&larr; Back to register</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>

  <form method="post" style="max-width:720px;">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group"><label for="a-tag">Asset Tag</label><input id="a-tag" name="asset_tag" type="text" maxlength="30" value="<?= e($values['asset_tag'] ?: $suggestedTag) ?>"></div>
      <div class="form-group"><label for="a-serial">Serial Number</label><input id="a-serial" name="serial_number" type="text" maxlength="50" value="<?= e($values['serial_number']) ?>"></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label for="a-name">Asset Name</label><input id="a-name" name="name" type="text" maxlength="100" required value="<?= e($values['name']) ?>"></div>
      <div class="form-group"><label for="a-cat">Category</label><input id="a-cat" name="category" type="text" list="cat-list" maxlength="50" required value="<?= e($values['category']) ?>">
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
          <?php foreach ($facilities as $f): ?><option value="<?= (int) $f['id'] ?>" <?= $values['facility_id'] == $f['id'] ? 'selected' : '' ?>><?= e($f['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label for="a-location">Location Detail</label><input id="a-location" name="location_text" type="text" maxlength="80" value="<?= e($values['location_text']) ?>" placeholder="e.g. Chemistry lab, cabinet 3"></div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="a-cond">Condition</label>
        <select id="a-cond" name="condition_state">
          <?php foreach (['good', 'fair', 'poor', 'condemned'] as $c): ?><option value="<?= $c ?>" <?= $values['condition_state'] === $c ? 'selected' : '' ?>><?= ucfirst($c) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="a-status">Status</label>
        <select id="a-status" name="status">
          <?php foreach (['active', 'under_repair', 'idle', 'disposed'] as $s): ?><option value="<?= $s ?>" <?= $values['status'] === $s ? 'selected' : '' ?>><?= wf_label($s) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label for="a-qty">Quantity</label><input id="a-qty" name="quantity" type="number" min="1" value="<?= e($values['quantity']) ?>"></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label for="a-pdate">Purchase Date</label><input id="a-pdate" name="purchase_date" type="date" value="<?= e($values['purchase_date']) ?>"></div>
      <div class="form-group"><label for="a-cost">Purchase Cost (KES)</label><input id="a-cost" name="purchase_cost" type="number" step="0.01" min="0" value="<?= e($values['purchase_cost']) ?>"></div>
      <div class="form-group">
        <label for="a-resp">Responsible Staff</label>
        <select id="a-resp" name="responsible_user">
          <option value="">— None —</option>
          <?php foreach ($staff as $s): ?><option value="<?= (int) $s['id'] ?>" <?= $values['responsible_user'] == $s['id'] ? 'selected' : '' ?>><?= e($s['full_name']) ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-group"><label for="a-notes">Notes</label><textarea id="a-notes" name="notes" rows="3" maxlength="300"><?= e($values['notes']) ?></textarea></div>
    <button type="submit" class="btn btn-primary">Register Asset</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
