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
        } elseif ($action === 'override_save') {
            $id = (int) ($_POST['id'] ?? 0);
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
                if ($id > 0) {
                    audit('update', 'attendance_day_override', $id, 'Edited ' . $date . ' as ' . ($isSchoolDay ? 'school day' : 'non-school day') . ' - ' . $label);
                    $ok = 'Day override updated.';
                } else {
                    audit('create', 'attendance_day_override', 0, 'Set ' . $date . ' as ' . ($isSchoolDay ? 'school day' : 'non-school day') . ' - ' . $label);
                    $ok = 'Day override saved.';
                }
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
$activeTerm = att_current_term();

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>School Calendar</h3><a href="<?= url('/admin/calendar/terms.php') ?>" class="card-link">Manage academic years &amp; terms &rarr;</a></div>
  <p class="form-note">This page manages attendance day overrides and term dates used by registers. School activities, approval and publishing live in the <a href="<?= url('/admin/calendar/index.php') ?>">School Calendar module</a>.</p>
  <div class="alerts-top-fallback">
    <?php foreach ($errors as $err): ?><?= khs_alert('error', $err) ?><?php endforeach; ?>
    <?php if ($ok !== ''): ?><?= khs_alert('success', $ok) ?><?php endif; ?>
  </div>

  <?php
  $termMap = [];
  $years = [];
  foreach ($terms as $t) {
      $termMap[(int) $t['year']][(int) $t['term']] = $t;
      if (!in_array((int) $t['year'], $years, true)) $years[] = (int) $t['year'];
  }
  $cy = (int) date('Y');
  if (!in_array($cy, $years, true)) $years[] = $cy;
  sort($years, SORT_NUMERIC);
  ?>
  <div class="panel-head" style="border-bottom:1px solid var(--color-border);padding-bottom:8px;flex-wrap:wrap;gap:8px;">
    <h3>Term calendar</h3>
    <button type="button" class="btn btn-ghost btn-sm" data-open-modal="modal-add-term" style="cursor:pointer;">+ Add a term</button>
  </div>

  <div class="table-wrap" style="margin-top:10px;">
    <table class="data-table keep-table">
      <thead><tr><th style="min-width:70px;">Year</th><th>Term 1</th><th>Term 2</th><th>Term 3</th></tr></thead>
      <tbody>
      <?php foreach ($years as $y): ?>
        <tr>
          <td data-label="Year" style="font-weight:700;color:var(--color-primary);"><?= $y ?></td>
          <?php foreach ([1, 2, 3] as $tn): $cell = $termMap[$y][$tn] ?? null; ?>
          <td data-label="Term <?= $tn ?>" style="vertical-align:top;">
            <?php if ($cell): ?>
              <div class="cell-dates">
                <?= $cell['starts_on'] ? e(format_date($cell['starts_on'])) : '—' ?> &rarr; <?= $cell['ends_on'] ? e(format_date($cell['ends_on'])) : '—' ?>
              </div>
              <span class="badge <?= (int) $cell['is_active'] === 1 ? 'badge-success' : 'badge-neutral' ?>"><?= (int) $cell['is_active'] === 1 ? 'Active' : 'Set dates' ?></span>
              <br>
              <button type="button" class="card-link" data-open-modal="modal-term-<?= (int) $cell['id'] ?>" style="margin-top:6px;cursor:pointer;">Edit</button>

              <?= khs_modal_open('modal-term-' . (int) $cell['id'], 'Edit Term ' . $tn . ' (' . $y . ')') ?>
              <form method="post" class="form-stack">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="term_save">
                <input type="hidden" name="id" value="<?= (int) $cell['id'] ?>">
                <div class="form-group">
                  <label for="t-y-<?= (int) $cell['id'] ?>">Year</label>
                  <input id="t-y-<?= (int) $cell['id'] ?>" name="year" type="number" value="<?= (int) $cell['year'] ?>">
                </div>
                <div class="form-group">
                  <label for="t-n-<?= (int) $cell['id'] ?>">Term</label>
                  <select id="t-n-<?= (int) $cell['id'] ?>" name="term"><?php foreach ([1, 2, 3] as $tn2): ?><option value="<?= $tn2 ?>" <?= $tn2 === (int) $cell['term'] ? 'selected' : '' ?>>Term <?= $tn2 ?></option><?php endforeach; ?></select>
                </div>
                <div class="form-group">
                  <label for="t-s-<?= (int) $cell['id'] ?>">Starts</label>
                  <input id="t-s-<?= (int) $cell['id'] ?>" name="starts_on" type="date" value="<?= e($cell['starts_on'] ?? '') ?>">
                </div>
                <div class="form-group">
                  <label for="t-e-<?= (int) $cell['id'] ?>">Ends</label>
                  <input id="t-e-<?= (int) $cell['id'] ?>" name="ends_on" type="date" value="<?= e($cell['ends_on'] ?? '') ?>">
                </div>
                <label class="form-stack-check"><input type="checkbox" name="is_active" value="1" <?= (int) $cell['is_active'] === 1 ? 'checked' : '' ?>> Active term</label>
                <button type="submit" class="btn btn-primary btn-sm">Save term</button>
              </form>
              <?= khs_modal_close() ?>
            <?php else: ?>
              <span class="form-note" style="margin:0;">—</span>
              <br>
              <button type="button" class="card-link" data-open-modal="modal-add-<?= $y ?>-<?= $tn ?>" style="margin-top:6px;cursor:pointer;">+ Add term</button>

              <?= khs_modal_open('modal-add-' . $y . '-' . $tn, 'Add Term ' . $tn . ' (' . $y . ')') ?>
              <form method="post" class="form-stack">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="term_save">
                <div class="form-group">
                  <label for="a-y-<?= $y ?>-<?= $tn ?>">Year</label>
                  <input id="a-y-<?= $y ?>-<?= $tn ?>" name="year" type="number" value="<?= $y ?>">
                </div>
                <div class="form-group">
                  <label for="a-n-<?= $y ?>-<?= $tn ?>">Term</label>
                  <input id="a-n-<?= $y ?>-<?= $tn ?>" name="term" type="number" readonly value="<?= $tn ?>">
                </div>
                <div class="form-group">
                  <label for="a-s-<?= $y ?>-<?= $tn ?>">Starts</label>
                  <input id="a-s-<?= $y ?>-<?= $tn ?>" name="starts_on" type="date">
                </div>
                <div class="form-group">
                  <label for="a-e-<?= $y ?>-<?= $tn ?>">Ends</label>
                  <input id="a-e-<?= $y ?>-<?= $tn ?>" name="ends_on" type="date">
                </div>
                <label class="form-stack-check"><input type="checkbox" name="is_active" value="1"> Active term</label>
                <button type="submit" class="btn btn-primary btn-sm">Add term</button>
              </form>
              <?= khs_modal_close() ?>
            <?php endif; ?>
          </td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="panel-head" style="border-top:1px solid var(--color-border);margin-top:16px;padding-bottom:10px;">
    <h3>Day overrides (holidays, exams, out-of-term sessions)</h3>
    <button type="button" class="btn btn-ghost btn-sm" data-open-modal="modal-override-add" style="cursor:pointer;">Add override</button>
  </div>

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
            <div class="row-actions">
              <button type="button" class="card-link" data-open-modal="modal-override-<?= (int) $o['id'] ?>" style="background:none;border:none;padding:0;cursor:pointer;">Edit</button>
              <form method="post" action="<?= url('/admin/attendance/calendar.php') ?>" onsubmit="return confirm('Remove this override?');" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="override_delete">
                <input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
                <button type="submit" class="card-link" style="background:none;border:none;padding:0;cursor:pointer;color:var(--color-danger);">Remove</button>
              </form>
            </div>

            <?= khs_modal_open('modal-override-' . (int) $o['id'], 'Edit override — ' . format_date($o['day_date'])) ?>
            <form method="post" class="form-stack">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="override_save">
              <input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
              <div class="form-group">
                <label for="o-d-<?= (int) $o['id'] ?>">Date</label>
                <input id="o-d-<?= (int) $o['id'] ?>" name="day_date" type="date" required value="<?= e($o['day_date']) ?>">
              </div>
              <div class="form-group">
                <label for="o-l-<?= (int) $o['id'] ?>">Label</label>
                <input id="o-l-<?= (int) $o['id'] ?>" name="label" maxlength="120" required value="<?= e($o['label']) ?>">
              </div>
              <div class="form-group">
                <label for="o-t-<?= (int) $o['id'] ?>">Term</label>
                <input id="o-t-<?= (int) $o['id'] ?>" name="term" type="number" min="1" max="3" value="<?= (int) ($o['term'] ?? $activeTerm['term']) ?>">
              </div>
              <div class="form-group">
                <label for="o-y-<?= (int) $o['id'] ?>">Year</label>
                <input id="o-y-<?= (int) $o['id'] ?>" name="year" type="number" value="<?= (int) ($o['year'] ?? $activeTerm['year']) ?>">
              </div>
              <label class="form-stack-check"><input type="checkbox" name="is_school_day" value="1" <?= (int) $o['is_school_day'] === 1 ? 'checked' : '' ?>> Is a school day</label>
              <button type="submit" class="btn btn-primary btn-sm">Save override</button>
            </form>
            <?= khs_modal_close() ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$overrides): ?><tr><td colspan="4" class="form-note">No day overrides yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?= khs_modal_open('modal-add-term', 'Add a term') ?>
<form method="post" class="form-stack">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="term_save">
  <div class="form-group">
    <label for="at-year">Year</label>
    <input id="at-year" name="year" type="number" value="<?= $cy ?>">
  </div>
  <div class="form-group">
    <label for="at-term">Term</label>
    <select id="at-term" name="term"><?php foreach ([1, 2, 3] as $tn): ?><option value="<?= $tn ?>">Term <?= $tn ?></option><?php endforeach; ?></select>
  </div>
  <div class="form-group">
    <label for="at-starts">Starts</label>
    <input id="at-starts" name="starts_on" type="date">
  </div>
  <div class="form-group">
    <label for="at-ends">Ends</label>
    <input id="at-ends" name="ends_on" type="date">
  </div>
  <label class="form-stack-check"><input type="checkbox" name="is_active" value="1"> Active term</label>
  <button type="submit" class="btn btn-primary btn-sm">Add term</button>
</form>
<?= khs_modal_close() ?>

<?= khs_modal_open('modal-override-add', 'Add a day override') ?>
<form method="post" class="form-stack">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="override_save">
  <div class="form-group">
    <label for="ov-date">Date</label>
    <input id="ov-date" name="day_date" type="date" required>
  </div>
  <div class="form-group">
    <label for="ov-label">Label</label>
    <input id="ov-label" name="label" placeholder="e.g. Mid-term holiday" maxlength="120" required>
  </div>
  <div class="form-group">
    <label for="ov-term">Term</label>
    <input id="ov-term" name="term" type="number" min="1" max="3" value="<?= (int) $activeTerm['term'] ?>">
  </div>
  <div class="form-group">
    <label for="ov-year">Year</label>
    <input id="ov-year" name="year" type="number" value="<?= (int) $activeTerm['year'] ?>">
  </div>
  <label class="form-stack-check"><input type="checkbox" name="is_school_day" value="1" checked> Is a school day</label>
  <button type="submit" class="btn btn-primary btn-sm">Save override</button>
</form>
<?= khs_modal_close() ?>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>