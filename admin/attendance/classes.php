<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/attendance.php';
require_role(['super_admin']);

$pageTitle = 'Manage Classes';
$activeSidebar = 'attClasses';
$errors = [];
$ok = '';

$action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    try {
        if ($action === 'add') {
            $form = (int) ($_POST['form'] ?? 0);
            $stream = strtoupper(trim((string) ($_POST['stream'] ?? '')));
            $stream = $stream === '' ? null : mb_substr($stream, 0, 40);
            $active = isset($_POST['is_active']) ? 1 : 0;
            if (!in_array($form, array_keys(att_forms()), true)) {
                $errors[] = 'Choose a valid class level (Grade 9, Grade 10, or Form 1–4).';
            } elseif ($stream !== null && !preg_match('/^[A-Za-z0-9 -]{1,40}$/', $stream)) {
                $errors[] = 'The stream name can only contain letters, numbers, spaces and hyphens.';
            } else {
                db_query(
                    'INSERT INTO attendance_classes (form, stream, is_active) VALUES (?, ?, ?)',
                    [$form, $stream, $active]
                );
                $newId = (int) db()->lastInsertId();
                audit('create', 'attendance_class', $newId, 'Added class: ' . att_class_label($form, $stream));
                $ok = 'Class "' . att_class_label($form, $stream) . '" added.';
            }
        } elseif ($action === 'edit') {
            $id = (int) ($_POST['id'] ?? 0);
            $form = (int) ($_POST['form'] ?? 0);
            $stream = strtoupper(trim((string) ($_POST['stream'] ?? '')));
            $stream = $stream === '' ? null : mb_substr($stream, 0, 40);
            $active = isset($_POST['is_active']) ? 1 : 0;
            $row = db_query('SELECT * FROM attendance_classes WHERE id = ?', [$id])->fetch();
            if (!$row) {
                $errors[] = 'Class not found.';
            } elseif (!in_array($form, array_keys(att_forms()), true)) {
                $errors[] = 'Choose a valid class level (Grade 9, Grade 10, or Form 1–4).';
            } elseif ($stream !== null && !preg_match('/^[A-Za-z0-9 -]{1,40}$/', $stream)) {
                $errors[] = 'The stream name can only contain letters, numbers, spaces and hyphens.';
            } else {
                db_query(
                    'UPDATE attendance_classes SET form = ?, stream = ?, is_active = ? WHERE id = ?',
                    [$form, $stream, $active, $id]
                );
                audit('update', 'attendance_class', $id, 'Edited class: ' . att_class_label((int) $row['form'], $row['stream']) . ' -> ' . att_class_label($form, $stream));
                $ok = 'Class saved as "' . att_class_label($form, $stream) . '".';
            }
        } elseif ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);
            $row = db_query('SELECT * FROM attendance_classes WHERE id = ?', [$id])->fetch();
            if ($row) {
                db_query('UPDATE attendance_classes SET is_active = 1 - is_active WHERE id = ?', [$id]);
                audit('update', 'attendance_class', $id, 'Toggled class ' . att_class_label((int) $row['form'], $row['stream']));
                $ok = 'Class updated.';
            } else {
                $errors[] = 'Class not found.';
            }
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $row = db_query('SELECT * FROM attendance_classes WHERE id = ?', [$id])->fetch();
            if ($row) {
                db_query('DELETE FROM attendance_classes WHERE id = ?', [$id]);
                audit('delete', 'attendance_class', $id, 'Removed class ' . att_class_label((int) $row['form'], $row['stream']));
                $ok = 'Class removed.';
            } else {
                $errors[] = 'Class not found.';
            }
        }
    } catch (Throwable $e) {
        khs_log('attendance', 'Class management failed: ' . $e->getMessage());
        $dup = false;
        try {
            $streamVal = ($_POST['stream'] ?? '') !== '' ? strtoupper(trim($_POST['stream'])) : null;
            $row = db_query('SELECT COUNT(*) c FROM attendance_classes WHERE form = ? AND stream = ?', [(int) ($_POST['form'] ?? 0), $streamVal])->fetch();
            $dup = $row && (int) $row['c'] > 0;
        } catch (Throwable $e2) {}
        $errors[] = $dup ? 'That class already exists.' : 'Could not save that class. The error has been logged.';
    }
}

$classes = [];
try { $classes = db_query('SELECT * FROM attendance_classes ORDER BY form, stream')->fetchAll(); } catch (Throwable $e) {}

$forms = att_forms();
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Manage Classes (Attendance)</h3></div>
  <p class="form-note" style="margin:0;">Define the classes the school uses, for example <strong>Form 1</strong> (no stream) or <strong>Form 2 East</strong>. Active classes are available when taking attendance.</p>
</div>

<div class="panel">
  <div class="panel-head"><h3>Add a class</h3></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <?php if ($ok !== ''): ?><div class="alert show"><?= e($ok) ?></div><?php endif; ?>
  <form method="post" class="filter-bar" style="display:flex;align-items:flex-end;gap:8px;flex-wrap:nowrap;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <div class="form-group" style="margin:0;flex:0 1 auto;min-width:0;">
      <label for="c-form" style="display:block;font-size:0.68rem;text-transform:uppercase;letter-spacing:0.05em;color:var(--color-text-muted);margin-bottom:3px;font-weight:700;">Form</label>
      <select id="c-form" name="form" style="min-width:150px;font-size:0.85rem;padding:5px 9px;font-weight:600;">
        <?php foreach ($forms as $fn => $fl): ?><option value="<?= $fn ?>"><?= e($fl) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="form-group" style="margin:0;flex:0 1 auto;min-width:0;">
      <label for="c-stream" style="display:block;font-size:0.68rem;text-transform:uppercase;letter-spacing:0.05em;color:var(--color-text-muted);margin-bottom:3px;font-weight:700;">Stream (optional)</label>
      <input id="c-stream" name="stream" maxlength="40" placeholder="e.g. East, West, A, B" style="min-width:150px;font-size:0.85rem;padding:5px 9px;font-weight:600;">
    </div>
    <label style="display:flex;align-items:center;gap:6px;padding-bottom:9px;font-size:0.8rem;flex:0 0 auto;"><input type="checkbox" name="is_active" value="1" checked> Active</label>
    <button type="submit" class="btn btn-primary btn-sm" style="flex:0 0 auto;">Add class</button>
  </form>
</div>

<div class="panel">
  <div class="panel-head"><h3>Current classes</h3></div>
  <div class="table-wrap">
    <table class="data-table keep-table">
      <thead><tr><th>Class</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($classes as $c): ?>
        <tr>
          <td data-label="Class"><?= e(att_class_label((int) $c['form'], $c['stream'])) ?></td>
          <td data-label="Status"><?= (int) $c['is_active'] === 1 ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-neutral">Off</span>' ?></td>
          <td data-label="Actions">
            <div class="row-actions">
              <details class="manage">
                <summary>Edit</summary>
                <div class="manage-body">
                  <form method="post" action="<?= url('/admin/attendance/classes.php') ?>" class="filter-bar" style="display:flex;align-items:flex-end;gap:8px;flex-wrap:nowrap;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                    <div class="form-group" style="margin:0;flex:0 1 auto;min-width:0;">
                      <label for="e-form-<?= (int) $c['id'] ?>" style="display:block;font-size:0.68rem;text-transform:uppercase;letter-spacing:0.05em;color:var(--color-text-muted);margin-bottom:3px;font-weight:700;">Form</label>
                      <select id="e-form-<?= (int) $c['id'] ?>" name="form" style="min-width:130px;font-size:0.85rem;padding:5px 9px;font-weight:600;">
                        <?php foreach ($forms as $fn => $fl): ?><option value="<?= $fn ?>" <?= (int) $c['form'] === $fn ? 'selected' : '' ?>><?= e($fl) ?></option><?php endforeach; ?>
                      </select>
                    </div>
                    <div class="form-group" style="margin:0;flex:0 1 auto;min-width:0;">
                      <label for="e-stream-<?= (int) $c['id'] ?>" style="display:block;font-size:0.68rem;text-transform:uppercase;letter-spacing:0.05em;color:var(--color-text-muted);margin-bottom:3px;font-weight:700;">Stream</label>
                      <input id="e-stream-<?= (int) $c['id'] ?>" name="stream" maxlength="40" value="<?= e($c['stream'] ?? '') ?>" style="min-width:110px;font-size:0.85rem;padding:5px 9px;font-weight:600;">
                    </div>
                    <label style="display:flex;align-items:center;gap:6px;padding-bottom:9px;font-size:0.8rem;white-space:nowrap;flex:0 0 auto;"><input type="checkbox" name="is_active" value="1" <?= (int) $c['is_active'] === 1 ? 'checked' : '' ?>> Active</label>
                    <button type="submit" class="btn btn-primary btn-sm" style="flex:0 0 auto;">Save</button>
                  </form>
                </div>
              </details>
              <form method="post" action="<?= url('/admin/attendance/classes.php') ?>" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                <button type="submit" class="card-link" style="background:none;border:none;padding:0;cursor:pointer;"><?= (int) $c['is_active'] === 1 ? 'Disable' : 'Enable' ?></button>
              </form>
              <form method="post" action="<?= url('/admin/attendance/classes.php') ?>" style="display:inline;" onsubmit="return confirm('Remove class &quot;<?= e(att_class_label((int) $c['form'], $c['stream'])) ?>&quot; permanently?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                <button type="submit" class="card-link" style="background:none;border:none;padding:0;cursor:pointer;color:var(--color-danger);">Delete</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$classes): ?><tr><td colspan="3" class="form-note">No classes defined yet. Use the form above to add the school's forms and streams.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>