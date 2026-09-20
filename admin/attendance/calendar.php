<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/attendance.php';
require_role(['teacher', 'academic_manager']);
if (!att_is_admin()) {
    flash_set('error', 'The calendar can only be managed by administrators.');
    redirect('/admin/attendance/index.php');
}

$pageTitle = 'School Calendar';
$activeSidebar = 'attCalendar';
$errors = [];
$ok = '';

$action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    try {
        if ($action === 'term_save') {
            $id = (int) ($_POST['id'] ?? 0);
            $year = (int) ($_POST['year'] ?? (int) date('Y'));
            $termNo = (int) ($_POST['term'] ?? 1);
            $starts = (string) ($_POST['starts_on'] ?? '');
            $ends = (string) ($_POST['ends_on'] ?? '');
            $active = isset($_POST['is_active']) ? 1 : 0;
            if ($termNo < 1 || $termNo > 3) $termNo = 1;
            foreach (['starts_on' => $starts, 'ends_on' => $ends] as $k => $v) {
                if ($v !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) $errors[] = 'Invalid date for ' . $k . '.';
            }
            if ($errors) throw new RuntimeException('Invalid calendar dates.');
            if ($id > 0) {
                db_query('UPDATE attendance_terms SET year = ?, term = ?, starts_on = ?, ends_on = ?, is_active = ? WHERE id = ?', [$year, $termNo, $starts !== '' ? $starts : null, $ends !== '' ? $ends : null, $active, $id]);
                audit('update', 'attendance_term', $id, 'Updated Term ' . $termNo . ' ' . $year . ' calendar');
            } else {
                db_query('INSERT INTO attendance_terms (year, term, starts_on, ends_on, is_active) VALUES (?, ?, ?, ?, ?)', [$year, $termNo, $starts !== '' ? $starts : null, $ends !== '' ? $ends : null, $active]);
                audit('create', 'attendance_term', (int) db()->lastInsertId(), 'Added Term ' . $termNo . ' ' . $year);
            }
            if ($active === 1) db_query('UPDATE attendance_terms SET is_active = 0 WHERE is_active = 1 AND NOT (year = ? AND term = ?)', [$year, $termNo]);
            $ok = 'Term saved. The active term flag sets the date a register opens at the start of a new term.';
        } elseif ($action === 'override_add') {
            $date = (string) ($_POST['day_date'] ?? '');
            $label = trim((string) ($_POST['label'] ?? ''));
            $isSchoolDay = isset($_POST['is_school_day']) ? 1 : 0;
            $ovTerm = (int) ($_POST['term'] ?? (int) att_current_term()['term']);
            $ovYear = (int) ($_POST['year'] ?? (int) att_current_term()['year']);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $label === '') { $errors[] = 'Date and a short label are required.'; }
            else {
                db_query(
                    'INSERT INTO attendance_day_overrides (day_date, term, year, label, is_school_day) VALUES (?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE label = VALUES(label), is_school_day = VALUES(is_school_day), term = VALUES(term), year = VALUES(year)',
                    [$date, $ovTerm, $ovYear, mb_substr($label, 0, 120), $isSchoolDay]
                );
                audit('create', 'attendance_day_override', 0, 'Set ' . $date . ' as ' . ($isSchoolDay ? 'school day' : 'non-school day') . ' - ' . $label);
                $ok = 'Day override saved.';
            }
        } elseif ($action === 'override_delete') {
            $id = (int) ($_POST['id'] ?? 0);
            db_query('DELETE FROM attendance_day_overrides WHERE id = ?', [$id]);
            audit('delete', 'attendance_day_override', $id, 'Removed a day override');
            $ok = 'Day override removed.';
        }
    } catch (Throwable $e) {
        khs_log('attendance', 'Calendar action failed: ' . $e->getMessage());
        $errors[] = 'Could not complete that action.';
    }
}

$terms = att_terms();
$overrides = [];
try { $overrides = db_query('SELECT * FROM attendance_day_overrides ORDER BY day_date DESC LIMIT 200')->fetchAll(); } catch (Throwable $e) {}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>School Calendar</h3></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <?php if ($ok !== ''): ?><div class="alert show"><?= $ok ?></div><?php endif; ?>

  <div class="panel-head" style="border-bottom:1px solid var(--color-border);padding-bottom:10px;"><h3>Terms</h3></div>
  <?php foreach ($terms as $t): ?>
    <form method="post" class="form-row bg-row" style="align-items:flex-end;gap:8px;flex-wrap:wrap;margin-bottom:10px;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="term_save">
      <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
      <div class="form-group" style="margin:0;"><label>Year</label><input name="year" type="number" value="<?= (int) $t['year'] ?>"></div>
      <div class="form-group" style="margin:0;"><label>Term</label><select name="term"><?php foreach ([1, 2, 3] as $tn): ?><option value="<?= $tn ?>" <?= (int) $t['term'] === $tn ? 'selected' : '' ?>>Term <?= $tn ?></option><?php endforeach; ?></select></div>
      <div class="form-group" style="margin:0;"><label>Starts</label><input name="starts_on" type="date" value="<?= e($t['starts_on'] ?? '') ?>"></div>
      <div class="form-group" style="margin:0;"><label>Ends</label><input name="ends_on" type="date" value="<?= e($t['ends_on'] ?? '') ?>"></div>
      <label style="display:flex;align-items:center;gap:6px;padding-bottom:10px;"><input type="checkbox" name="is_active" value="1" <?= (int) $t['is_active'] === 1 ? 'checked' : '' ?>> Active term</label>
      <button type="submit" class="btn btn-ghost btn-sm">Save</button>
    </form>
  <?php endforeach; ?>

  <div class="panel-head" style="border-top:1px solid var(--color-border);margin-top:16px;padding-bottom:10px;"><h3>Add a day override (holiday, exam day, out-of-term session)</h3></div>
  <form method="post" class="form-row" style="align-items:flex-end;gap:8px;flex-wrap:wrap;margin-bottom:14px;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="override_add">
    <div class="form-group" style="margin:0;"><label for="o-date">Date</label><input id="o-date" name="day_date" type="date" required></div>
    <div class="form-group" style="margin:0;"><label for="o-term">Term</label><input id="o-term" name="term" type="number" min="1" max="3" value="<?= (int) att_current_term()['term'] ?>"></div>
    <div class="form-group" style="margin:0;"><label for="o-year">Year</label><input id="o-year" name="year" type="number" value="<?= (int) att_current_term()['year'] ?>"></div>
    <div class="form-group" style="margin:0;"><label for="o-label">Label</label><input id="o-label" name="label" placeholder="e.g. Mid-term holiday" maxlength="120" required></div>
    <label style="display:flex;align-items:center;gap:6px;padding-bottom:10px;"><input type="checkbox" name="is_school_day" value="1" checked> Is a school day</label>
    <button type="submit" class="btn btn-primary btn-sm">Save override</button>
  </form>

  <div class="table-wrap">
    <table class="data-table keep-table">
      <thead><tr><th>Date</th><th>Label</th><th>Type</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($overrides as $o): ?>
        <tr>
          <td data-label="Date"><?= e(format_date($o['day_date'])) ?></td>
          <td data-label="Label"><?= e($o['label']) ?></td>
          <td data-label="Type"><?= (int) $o['is_school_day'] === 1 ? '<span class="badge badge-success">School day</span>' : '<span class="badge badge-warning">Non-school day</span>' ?></td>
          <td data-label="Actions">
            <form method="post" action="<?= url('/admin/attendance/calendar.php') ?>" onsubmit="return confirm('Remove this override?');" style="display:inline;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="override_delete">
              <input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
              <button type="submit" class="card-link" style="background:none;border:none;padding:0;cursor:pointer;color:var(--color-danger);">Remove</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$overrides): ?><tr><td colspan="4" class="form-note">No day overrides yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>