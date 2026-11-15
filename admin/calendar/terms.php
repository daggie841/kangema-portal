<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/calendar.php';
require_role(['academic_manager']);

$pageTitle = 'Academic Years & Terms';
$activeSidebar = 'calTerms';
$errors = [];
$ok = '';

function cal_valid_date(?string $d): bool {
    return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) === 1;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'year_save') {
            $year = (int) ($_POST['year'] ?? 0);
            $label = trim((string) ($_POST['label'] ?? ''));
            $status = ($_POST['status'] ?? 'open') === 'closed' ? 'closed' : 'open';
            $opened = (string) ($_POST['opened_on'] ?? '');
            $closed = (string) ($_POST['closed_on'] ?? '');

            if ($year < 2000 || $year > 2100) {
                $errors[] = 'Enter a valid academic year (2000–2100).';
            }
            if ($label === '') {
                $label = (string) $year;
            }
            foreach (['opening date' => $opened, 'closing date' => $closed] as $name => $value) {
                if ($value !== '' && !cal_valid_date($value)) {
                    $errors[] = 'The ' . $name . ' is not a valid date.';
                }
            }
            if ($closed !== '' && $opened !== '' && $closed < $opened) {
                $errors[] = 'The year closing date cannot be before the opening date.';
            }

            if (!$errors) {
                db_query(
                    'INSERT INTO academic_years (year, label, status, opened_on, closed_on, created_by)
                     VALUES (?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE label = VALUES(label), status = VALUES(status), opened_on = VALUES(opened_on), closed_on = VALUES(closed_on)',
                    [$year, mb_substr($label, 0, 40), $status, $opened !== '' ? $opened : null, $closed !== '' ? $closed : null, current_user()['id'] ?? null]
                );
                audit('save', 'academic_year', $year, 'Saved academic year ' . $year);
                flash_set('success', 'Academic year saved.');
                redirect('/admin/calendar/terms.php');
            }
        }

        if ($action === 'term_save') {
            $id = (int) ($_POST['id'] ?? 0);
            $year = (int) ($_POST['year'] ?? 0);
            $term = (int) ($_POST['term'] ?? 0);
            $starts = (string) ($_POST['starts_on'] ?? '');
            $ends = (string) ($_POST['ends_on'] ?? '');
            $midStart = (string) ($_POST['midterm_starts_on'] ?? '');
            $midEnd = (string) ($_POST['midterm_ends_on'] ?? '');
            $active = isset($_POST['is_active']) ? 1 : 0;

            if ($term < 1 || $term > 3) {
                $errors[] = 'Choose Term 1, 2 or 3.';
            }
            $yearRow = null;
            foreach (cal_academic_years() as $y) {
                if ((int) $y['year'] === $year) {
                    $yearRow = $y;
                    break;
                }
            }
            if (!$yearRow) {
                $errors[] = 'Create the academic year before adding its terms.';
            }
            if (!cal_valid_date($starts) || !cal_valid_date($ends)) {
                $errors[] = 'Term opening and closing dates are required.';
            } elseif ($ends < $starts) {
                $errors[] = 'The term closing date cannot be before the opening date.';
            }
            if (($midStart !== '' && !cal_valid_date($midStart)) || ($midEnd !== '' && !cal_valid_date($midEnd))) {
                $errors[] = 'The midterm break dates are not valid.';
            }
            if ($midStart !== '' || $midEnd !== '') {
                if ($midStart === '' || $midEnd === '') {
                    $errors[] = 'Enter both midterm break dates, or leave both blank.';
                } elseif ($midEnd < $midStart) {
                    $errors[] = 'The midterm break cannot end before it starts.';
                } elseif (cal_valid_date($starts) && cal_valid_date($ends) && ($midStart < $starts || $midEnd > $ends)) {
                    $errors[] = 'The midterm break must fall inside the term dates.';
                }
            }

            if (!$errors) {
                $existing = db_query('SELECT id FROM attendance_terms WHERE term = ? AND year = ? AND id <> ? LIMIT 1', [$term, $year, $id])->fetch();
                if ($existing) {
                    $errors[] = cal_term_label($term, $year) . ' already exists. Edit that term instead.';
                }
            }

            if (!$errors) {
                db()->beginTransaction();
                if ($active) {
                    db_query('UPDATE attendance_terms SET is_active = 0 WHERE is_active = 1');
                }
                if ($id > 0) {
                    db_query(
                        'UPDATE attendance_terms SET year = ?, term = ?, starts_on = ?, ends_on = ?, midterm_starts_on = ?, midterm_ends_on = ?, is_active = ? WHERE id = ?',
                        [$year, $term, $starts, $ends, $midStart !== '' ? $midStart : null, $midEnd !== '' ? $midEnd : null, $active, $id]
                    );
                    audit('update', 'academic_term', $id, 'Updated ' . cal_term_label($term, $year));
                } else {
                    db_query(
                        'INSERT INTO attendance_terms (year, term, starts_on, ends_on, midterm_starts_on, midterm_ends_on, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)',
                        [$year, $term, $starts, $ends, $midStart !== '' ? $midStart : null, $midEnd !== '' ? $midEnd : null, $active]
                    );
                    $id = (int) db()->lastInsertId();
                    audit('create', 'academic_term', $id, 'Created ' . cal_term_label($term, $year));
                }
                db()->commit();
                flash_set('success', cal_term_label($term, $year) . ' saved.');
                redirect('/admin/calendar/terms.php');
            }
        }

        if ($action === 'term_activate') {
            $id = (int) ($_POST['id'] ?? 0);
            $row = db_query('SELECT * FROM attendance_terms WHERE id = ? LIMIT 1', [$id])->fetch();
            if (!$row) {
                $errors[] = 'That term could not be found.';
            } else {
                db_query('UPDATE attendance_terms SET is_active = 0 WHERE is_active = 1');
                db_query('UPDATE attendance_terms SET is_active = 1 WHERE id = ?', [$id]);
                audit('update', 'academic_term', $id, 'Set ' . cal_term_label((int) $row['term'], (int) $row['year']) . ' as the active term');
                flash_set('success', cal_term_label((int) $row['term'], (int) $row['year']) . ' is now the active term.');
                redirect('/admin/calendar/terms.php');
            }
        }
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        khs_log('calendar', 'Term/year save failed: ' . $e->getMessage());
        $errors[] = 'Could not save those dates. The error has been logged.';
    }
}

$editYear = (int) ($_GET['edit_year'] ?? 0);
$editTerm = (int) ($_GET['edit_term'] ?? 0);
$yearForm = ['year' => (int) date('Y'), 'label' => '', 'status' => 'open', 'opened_on' => '', 'closed_on' => ''];
$termForm = ['id' => 0, 'year' => (int) cal_current_term()['year'], 'term' => 1, 'starts_on' => '', 'ends_on' => '', 'midterm_starts_on' => '', 'midterm_ends_on' => '', 'is_active' => 0];

foreach (cal_academic_years() as $y) {
    if ((int) $y['year'] === $editYear) {
        $yearForm = $y;
    }
}
if ($editTerm > 0) {
    foreach (cal_terms() as $t) {
        if ((int) $t['id'] === $editTerm) {
            $termForm = $t;
            break;
        }
    }
}

$years = cal_academic_years();
$terms = cal_terms();
$termsByYear = [];
foreach ($terms as $t) {
    $termsByYear[(int) $t['year']][] = $t;
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<?= khs_alerts($errors) ?>
<?php foreach (flash_all() as $f): ?><?= khs_alert($f['type'], $f['message']) ?><?php endforeach; ?>

<div class="panel">
  <div class="panel-head">
    <h3>Academic Years</h3>
    <a href="<?= url('/admin/calendar/index.php') ?>" class="card-link">&larr; Calendar overview</a>
  </div>
  <p class="form-note">Academic years group the three terms. Historical years are never deleted; close them when the year ends.</p>
  <form method="post" class="form-row" style="align-items:flex-end;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="year_save">
    <div class="form-group" style="margin:0;max-width:120px;"><label for="y-year">Year</label><input id="y-year" name="year" type="number" min="2000" max="2100" value="<?= (int) $yearForm['year'] ?>" required></div>
    <div class="form-group" style="margin:0;flex:1;"><label for="y-label">Label</label><input id="y-label" name="label" type="text" maxlength="40" value="<?= e($yearForm['label']) ?>" placeholder="<?= (int) $yearForm['year'] ?>"></div>
    <div class="form-group" style="margin:0;max-width:170px;"><label for="y-status">Status</label>
      <select id="y-status" name="status">
        <option value="open" <?= ($yearForm['status'] ?? '') === 'open' ? 'selected' : '' ?>>Open</option>
        <option value="closed" <?= ($yearForm['status'] ?? '') === 'closed' ? 'selected' : '' ?>>Closed</option>
      </select>
    </div>
    <div class="form-group" style="margin:0;max-width:170px;"><label for="y-opened">Opens</label><input id="y-opened" name="opened_on" type="date" value="<?= e($yearForm['opened_on'] ?? '') ?>"></div>
    <div class="form-group" style="margin:0;max-width:170px;"><label for="y-closed">Closes</label><input id="y-closed" name="closed_on" type="date" value="<?= e($yearForm['closed_on'] ?? '') ?>"></div>
    <button type="submit" class="btn btn-primary">Save Year</button>
  </form>
  <div class="table-wrap" style="margin-top:18px;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Year</th><th>Label</th><th>Status</th><th>Opened</th><th>Closed</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($years as $y): ?>
        <tr>
          <td data-label="Year"><strong><?= (int) $y['year'] ?></strong></td>
          <td data-label="Label"><?= e($y['label'] ?? '') ?></td>
          <td data-label="Status"><span class="badge badge-<?= ($y['status'] ?? '') === 'closed' ? 'neutral' : 'success' ?>"><?= e(ucfirst((string) $y['status'])) ?></span></td>
          <td data-label="Opened"><?= e(format_date($y['opened_on'])) ?></td>
          <td data-label="Closed"><?= e(format_date($y['closed_on'])) ?></td>
          <td><a class="card-link" href="<?= url('/admin/calendar/terms.php') ?>?edit_year=<?= (int) $y['year'] ?>">Edit</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$years): ?><tr><td colspan="6">No academic years yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="panel" style="margin-top:20px;">
  <div class="panel-head"><h3><?= (int) $termForm['id'] > 0 ? 'Edit Term' : 'Add a Term' ?></h3>
    <?php if ((int) $termForm['id'] > 0): ?><a class="card-link" href="<?= url('/admin/calendar/terms.php') ?>">Cancel edit</a><?php endif; ?>
  </div>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="term_save">
    <input type="hidden" name="id" value="<?= (int) $termForm['id'] ?>">
    <div class="form-row">
      <div class="form-group"><label for="t-year">Academic Year</label>
        <select id="t-year" name="year" required>
          <?php foreach ($years as $y): ?>
            <option value="<?= (int) $y['year'] ?>" <?= (int) $termForm['year'] === (int) $y['year'] ? 'selected' : '' ?>><?= (int) $y['year'] ?><?= ($y['status'] ?? '') === 'closed' ? ' (closed)' : '' ?></option>
          <?php endforeach; ?>
          <?php if (!$years): ?><option value="<?= (int) date('Y') ?>"><?= (int) date('Y') ?></option><?php endif; ?>
        </select>
      </div>
      <div class="form-group"><label for="t-term">Term</label>
        <select id="t-term" name="term" required>
          <?php for ($i = 1; $i <= 3; $i++): ?><option value="<?= $i ?>" <?= (int) $termForm['term'] === $i ? 'selected' : '' ?>>Term <?= $i ?></option><?php endfor; ?>
        </select>
      </div>
      <div class="form-group"><label for="t-starts">Opening Date</label><input id="t-starts" name="starts_on" type="date" value="<?= e($termForm['starts_on']) ?>" required></div>
      <div class="form-group"><label for="t-ends">Closing Date</label><input id="t-ends" name="ends_on" type="date" value="<?= e($termForm['ends_on']) ?>" required></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label for="t-mid-start">Midterm Break Starts</label><input id="t-mid-start" name="midterm_starts_on" type="date" value="<?= e($termForm['midterm_starts_on'] ?? '') ?>"></div>
      <div class="form-group"><label for="t-mid-end">Midterm Break Ends</label><input id="t-mid-end" name="midterm_ends_on" type="date" value="<?= e($termForm['midterm_ends_on'] ?? '') ?>"></div>
      <div class="form-group" style="display:flex;align-items:flex-end;"><label style="display:flex;gap:8px;align-items:center;margin:0;"><input type="checkbox" name="is_active" value="1" <?= !empty($termForm['is_active']) ? 'checked' : '' ?>> Set as active term</label></div>
    </div>
    <p class="form-note">Only one term can be active. The active term controls the default calendar and parent dashboard.</p>
    <button type="submit" class="btn btn-primary"><?= (int) $termForm['id'] > 0 ? 'Save Term' : 'Add Term' ?></button>
  </form>
</div>

<div class="panel" style="margin-top:20px;">
  <div class="panel-head"><h3>Term Calendar</h3></div>
  <?php foreach ($years as $y): $list = $termsByYear[(int) $y['year']] ?? []; ?>
    <h4 style="margin:18px 0 8px;"><?= (int) $y['year'] ?> <span class="badge badge-<?= ($y['status'] ?? '') === 'closed' ? 'neutral' : 'success' ?>"><?= e(ucfirst((string) ($y['status'] ?? 'open'))) ?></span></h4>
    <div class="table-wrap">
      <table class="data-table responsive-cards">
        <thead><tr><th>Term</th><th>Opens</th><th>Closes</th><th>Midterm</th><th>Active</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($list as $t): ?>
          <tr>
            <td data-label="Term">Term <?= (int) $t['term'] ?></td>
            <td data-label="Opens"><?= e(format_date($t['starts_on'])) ?></td>
            <td data-label="Closes"><?= e(format_date($t['ends_on'])) ?></td>
            <td data-label="Midterm"><?= $t['midterm_starts_on'] ? e(format_date($t['midterm_starts_on']) . ' – ' . format_date($t['midterm_ends_on'])) : '—' ?></td>
            <td data-label="Active"><?= !empty($t['is_active']) ? '<span class="badge badge-success">Active</span>' : '—' ?></td>
            <td>
              <a class="card-link" href="<?= url('/admin/calendar/terms.php') ?>?edit_term=<?= (int) $t['id'] ?>">Edit</a>
              <?php if (empty($t['is_active'])): ?>
                &nbsp;|&nbsp;
                <form method="post" style="display:inline;" onsubmit="return confirm('Set this as the active term?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="term_activate">
                  <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                  <button type="submit" class="card-link" style="background:none;border:none;padding:0;font:inherit;cursor:pointer;">Make active</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$list): ?><tr><td colspan="6">No terms yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
