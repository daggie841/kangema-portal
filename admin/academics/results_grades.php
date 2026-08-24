<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'academic_manager']);

$pageTitle = 'Grade Distribution';
$activeSidebar = 'academics';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_grade') {
        $year = (int) ($_POST['year'] ?? 0);
        $gradeBand = clean($_POST['grade_band'] ?? '');
        $count = (int) ($_POST['student_count'] ?? 0);

        if ($year < 1980 || $gradeBand === '' || $count < 0) {
            $errors[] = 'Please provide a valid year, grade band and student count.';
        } else {
            try {
                $existing = db_query('SELECT id FROM academic_results WHERE year = ? AND grade_band = ?', [$year, $gradeBand])->fetch();
                if ($existing) {
                    db_query('UPDATE academic_results SET student_count = ? WHERE id = ?', [$count, $existing['id']]);
                    audit('update', 'academic_results', (int) $existing['id'], "$year $gradeBand = $count");
                } else {
                    db_query('INSERT INTO academic_results (year, grade_band, student_count) VALUES (?,?,?)', [$year, $gradeBand, $count]);
                    audit('create', 'academic_results', (int) db()->lastInsertId(), "$year $gradeBand = $count");
                }
                flash_set('success', "Grade $gradeBand for $year saved.");
                redirect('/admin/academics/results_grades.php?year=' . $year);
            } catch (Throwable $e) {
                khs_log('database', 'Grade distribution save failed: ' . $e->getMessage());
                $errors[] = 'Could not save the grade record. The error has been logged.';
            }
        }
    }

    if ($action === 'delete_grade') {
        $id = (int) ($_POST['id'] ?? 0);
        $year = (int) ($_POST['year'] ?? 0);
        try {
            db_query('DELETE FROM academic_results WHERE id = ?', [$id]);
            audit('delete', 'academic_results', $id);
            flash_set('success', 'Grade record deleted.');
        } catch (Throwable $e) {
            khs_log('database', 'Grade distribution delete failed: ' . $e->getMessage());
            flash_set('error', 'Could not delete the record. The error has been logged.');
        }
        redirect('/admin/academics/results_grades.php?year=' . $year);
    }
}

try {
    $years = db_query('SELECT year FROM academic_performance ORDER BY year DESC')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Load years for grade distribution failed: ' . $e->getMessage());
    $years = [];
}

$selectedYear = (int) ($_GET['year'] ?? ($years[0]['year'] ?? date('Y')));

try {
    $grades = db_query(
        "SELECT * FROM academic_results WHERE year = ? ORDER BY FIELD(grade_band,'A','A-','B+','B','B-','C+','C','C-','D+','D','D-','E')",
        [$selectedYear]
    )->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Load grade distribution failed: ' . $e->getMessage());
    $grades = [];
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel" style="margin-bottom:20px;">
  <div class="panel-head"><h3>Grade Distribution</h3></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <form method="get" style="margin-bottom:18px;max-width:260px;">
    <div class="form-group">
      <label for="year">Viewing Year</label>
      <select id="year" name="year" onchange="this.form.submit()">
        <?php if (!$years): ?><option value="<?= $selectedYear ?>"><?= $selectedYear ?></option><?php endif; ?>
        <?php foreach ($years as $y): ?>
          <option value="<?= (int) $y['year'] ?>" <?= (int) $y['year'] === $selectedYear ? 'selected' : '' ?>><?= (int) $y['year'] ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </form>

  <?php if ($grades): ?>
  <div class="table-wrap" style="border:none;margin-bottom:24px;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Grade Band</th><th>Students</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($grades as $g): ?>
        <tr>
          <td data-label="Grade"><?= e($g['grade_band']) ?></td>
          <td data-label="Students"><?= e($g['student_count']) ?></td>
          <td>
            <form method="post" style="display:inline;" data-confirm="Delete this grade record?" onsubmit="return confirm('Delete this grade record?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_grade">
              <input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
              <input type="hidden" name="year" value="<?= $selectedYear ?>">
              <button type="submit" style="background:none;border:none;padding:0;cursor:pointer;color:var(--color-danger);font-size:0.88rem;font-weight:700;">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?><p class="form-note">No grade distribution entered for <?= $selectedYear ?> yet.</p><?php endif; ?>

  <h3 style="font-size:1rem;margin-bottom:12px;">Add / Update a Grade Band for <?= $selectedYear ?></h3>
  <form method="post" style="max-width:480px;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_grade">
    <input type="hidden" name="year" value="<?= $selectedYear ?>">
    <div class="form-row">
      <div class="form-group">
        <label for="grade_band">Grade Band</label>
        <select id="grade_band" name="grade_band" required>
          <?php foreach (['A','A-','B+','B','B-','C+','C','C-','D+','D','D-','E'] as $band): ?>
            <option value="<?= e($band) ?>"><?= e($band) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label for="student_count">Number of Students</label><input id="student_count" name="student_count" type="number" min="0" required></div>
    </div>
    <p class="form-note">Saving an existing grade band for this year updates its count instead of duplicating it.</p>
    <button type="submit" class="btn btn-primary">Save</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
