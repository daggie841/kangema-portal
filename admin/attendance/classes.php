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
                $oldLabel = att_class_label((int) $row['form'], $row['stream']);
                $newLabel = att_class_label($form, $stream);
                db_query(
                    'UPDATE attendance_classes SET form = ?, stream = ?, is_active = ? WHERE id = ?',
                    [$form, $stream, $active, $id]
                );
                if ($oldLabel !== $newLabel) {
                    foreach (db_query(
                        'SELECT term, year, teacher_id FROM attendance_class_teachers WHERE class_label = ? AND revoked_at IS NULL',
                        [$oldLabel]
                    )->fetchAll() as $ct) {
                        $dup = db_query(
                            'SELECT id FROM attendance_class_teachers WHERE class_label = ? AND term = ? AND year = ?',
                            [$newLabel, (int) $ct['term'], (int) $ct['year']]
                        )->fetch();
                        if (!$dup) {
                            db_query(
                                'INSERT INTO attendance_class_teachers (class_label, term, year, teacher_id, created_by) VALUES (?, ?, ?, ?, ?)',
                                [$newLabel, (int) $ct['term'], (int) $ct['year'], (int) $ct['teacher_id'], (int) current_user()['id']]
                            );
                            audit('update', 'attendance_class_teacher', (int) db()->lastInsertId(), 'Carried class teacher from ' . $oldLabel . ' to ' . $newLabel . ' on class change.');
                        }
                    }
                }
                audit('update', 'attendance_class', $id, 'Edited class: ' . $oldLabel . ' -> ' . $newLabel);
                $ok = 'Class saved as "' . $newLabel . '".';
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
try { $classes = db_query('SELECT * FROM attendance_classes ORDER BY CASE form WHEN 9 THEN 0 WHEN 10 THEN 1 ELSE form + 2 END, stream')->fetchAll(); } catch (Throwable $e) {}

$forms = att_forms();
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Manage Classes (Attendance)</h3></div>
  <p class="form-note" style="margin:0;">Define the classes the school uses, for example <strong>Form 1</strong> (no stream) or <strong>Form 2 East</strong>. Active classes are available when taking attendance.</p>
</div>

<div class="alerts-top"><?= khs_alerts($errors, $ok) ?></div>

<div class="panel">
  <div class="panel-head"><h3>Add a class</h3></div>
  <form method="post" class="form-stack">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <div class="form-group">
      <label for="c-form">Form</label>
      <select id="c-form" name="form">
        <?php foreach ($forms as $fn => $fl): ?><option value="<?= $fn ?>"><?= e($fl) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label for="c-stream" class="field-label">Stream (optional)</label>
      <input id="c-stream" name="stream" maxlength="40" placeholder="e.g. East, West, A, B">
    </div>
    <label class="form-stack-check"><input type="checkbox" name="is_active" value="1" checked> Active</label>
    <button type="submit" class="btn btn-primary">Add class</button>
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
              <button type="button" class="card-link" data-open-modal="modal-class-<?= (int) $c['id'] ?>" style="background:none;border:none;padding:0;cursor:pointer;">Edit</button>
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

            <?= khs_modal_open('modal-class-' . (int) $c['id'], 'Edit class — ' . att_class_label((int) $c['form'], $c['stream'])) ?>
            <form method="post" action="<?= url('/admin/attendance/classes.php') ?>" class="form-stack">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="edit">
              <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
              <div class="form-group">
                <label for="e-form-<?= (int) $c['id'] ?>">Form</label>
                <select id="e-form-<?= (int) $c['id'] ?>" name="form">
                  <?php foreach ($forms as $fn => $fl): ?><option value="<?= $fn ?>" <?= (int) $c['form'] === $fn ? 'selected' : '' ?>><?= e($fl) ?></option><?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label for="e-stream-<?= (int) $c['id'] ?>" class="field-label">Stream</label>
                <input id="e-stream-<?= (int) $c['id'] ?>" name="stream" maxlength="40" value="<?= e($c['stream'] ?? '') ?>">
              </div>
              <label class="form-stack-check"><input type="checkbox" name="is_active" value="1" <?= (int) $c['is_active'] === 1 ? 'checked' : '' ?>> Active</label>
              <button type="submit" class="btn btn-primary btn-sm">Save class</button>
            </form>
            <?= khs_modal_close() ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$classes): ?><tr><td colspan="3" class="form-note">No classes defined yet. Use the form above to add the school's forms and streams.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>