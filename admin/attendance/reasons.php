<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/attendance.php';
require_role(['teacher', 'academic_manager']);
if (!att_is_admin()) {
    flash_set('error', 'Reason codes can only be managed by administrators.');
    redirect('/admin/attendance/index.php');
}

$pageTitle = 'Absence Reason Codes';
$activeSidebar = 'attReasons';
$errors = [];
$ok = '';

$action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    try {
        if ($action === 'add') {
            $code = strtolower(trim((string) (preg_replace('/[^A-Za-z0-9_]/', '_', (string) $_POST['code']))));
            $label = trim((string) $_POST['label']);
            $sort = (int) ($_POST['sort_order'] ?? 0);
            $sensitive = isset($_POST['is_sensitive']) ? 1 : 0;
            if ($code === '' || $label === '') { $errors[] = 'Code and label are required.'; }
            elseif (!preg_match('/^[a-z0-9_]{1,40}$/', $code)) { $errors[] = 'Invalid code format (letters, numbers, underscores only).'; }
            else {
                db_query(
                    'INSERT INTO attendance_reasons (code, label, sort_order, is_sensitive, is_active) VALUES (?, ?, ?, ?, 1)
                     ON DUPLICATE KEY UPDATE label = VALUES(label), sort_order = VALUES(sort_order), is_sensitive = VALUES(is_sensitive), is_active = 1',
                    [$code, $label, $sort, $sensitive]
                );
                audit('create', 'attendance_reason', 0, 'Upserted reason code ' . $code);
                $ok = 'Reason code saved.';
            }
        } elseif ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);
            $row = db_query('SELECT * FROM attendance_reasons WHERE id = ?', [$id])->fetch();
            if ($row) {
                db_query('UPDATE attendance_reasons SET is_active = 1 - is_active, is_sensitive = ? WHERE id = ?', [isset($_POST['is_sensitive']) ? 1 : (int) $row['is_sensitive'], $id]);
                audit('update', 'attendance_reason', $id, 'Toggled reason code ' . $row['code']);
                $ok = 'Reason code updated.';
            }
        }
    } catch (Throwable $e) {
        khs_log('attendance', 'Reason management failed: ' . $e->getMessage());
        $errors[] = 'Could not save that reason code.';
    }
}

$reasons = att_reason_codes(true);
$allReasons = [];
try { $allReasons = db_query('SELECT * FROM attendance_reasons ORDER BY sort_order, label')->fetchAll(); } catch (Throwable $e) {}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Absence Reason Codes</h3></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <?php if ($ok !== ''): ?><div class="alert show"><?= $ok ?></div><?php endif; ?>

  <div class="panel-head" style="border-bottom:1px solid var(--color-border);padding-bottom:10px;"><h3>Add / Edit a code</h3></div>
  <form method="post" class="form-row" style="align-items:flex-end;gap:10px;flex-wrap:wrap;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <div class="form-group" style="margin:0;"><label for="r-code">Code (unique)</label><input id="r-code" name="code" maxlength="40" placeholder="e.g. school_event" required></div>
    <div class="form-group" style="margin:0;"><label for="r-label">Label shown to teachers</label><input id="r-label" name="label" maxlength="80" placeholder="e.g. Official school event" required></div>
    <div class="form-group" style="margin:0;"><label for="r-sort">Sort order</label><input id="r-sort" name="sort_order" type="number" value="0"></div>
    <label style="display:flex;align-items:center;gap:6px;padding-bottom:8px;"><input type="checkbox" name="is_sensitive" value="1"> Sensitive (hidden from delegated teachers)</label>
    <button type="submit" class="btn btn-primary btn-sm">Save code</button>
  </form>
</div>

<div class="panel">
  <div class="panel-head"><h3>Current codes</h3></div>
  <div class="table-wrap">
    <table class="data-table keep-table">
      <thead><tr><th>Code</th><th>Label</th><th>Sensitive</th><th>Active</th><th>Sort</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($allReasons as $r): ?>
        <tr>
          <td data-label="Code"><code><?= e($r['code']) ?></code></td>
          <td data-label="Label"><?= e($r['label']) ?></td>
          <td data-label="Sensitive"><?= (int) $r['is_sensitive'] === 1 ? '<span class="badge badge-warning">Sensitive</span>' : 'No' ?></td>
          <td data-label="Active"><?= (int) $r['is_active'] === 1 ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-neutral">Off</span>' ?></td>
          <td data-label="Sort"><?= (int) $r['sort_order'] ?></td>
          <td data-label="Actions">
            <form method="post" action="<?= url('/admin/attendance/reasons.php') ?>" style="display:inline;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
              <?php if ((int) $r['is_sensitive'] === 0): ?><label style="display:inline-flex;align-items:center;gap:4px;"><input type="checkbox" name="is_sensitive" value="1" <?= (int) $r['is_sensitive'] === 1 ? 'checked' : '' ?>> Sensitive</label><?php endif; ?>
              <button type="submit" class="card-link" style="background:none;border:none;padding:0;cursor:pointer;"><?= (int) $r['is_active'] === 1 ? 'Disable' : 'Enable' ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>