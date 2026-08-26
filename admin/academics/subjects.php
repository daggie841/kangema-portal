<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'academic_manager']);

$pageTitle = 'Subjects';
$activeSidebar = 'academics';
$errors = [];

$grades = ['A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'C-', 'D+', 'D', 'D-', 'E'];

$kcseSubjects = [
    'English',
    'Kiswahili',
    'Mathematics',
    'Biology',
    'Chemistry',
    'Physics',
    'Computer Studies',
    'Agriculture',
    'Business Studies',
    'Home Science',
    'History',
    'Geography',
    'Christian Religious Education',
    'Islamic Religious Education',
    'Social Studies',
    'Art & Design',
    'Music',
    'French',
    'German',
    'Arabic',
    'Kenyan Sign Language',
    'Aviation Technology',
    'Building Construction',
    'Electricity',
    'Metal Work',
    'Power Mechanics',
    'Wood Work',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = clean($_POST['name'] ?? '');
        $year = (int) ($_POST['year'] ?? 0);
        $meanGrade = clean($_POST['mean_grade'] ?? '');
        $trend = in_array($_POST['trend'] ?? '', ['up', 'stable', 'down'], true) ? $_POST['trend'] : 'stable';

        if ($name === '' || !in_array($name, $kcseSubjects, true) || $year < 1980 || $meanGrade === '' || !in_array($meanGrade, $grades, true)) {
            $errors[] = 'Please select a valid subject name, year and mean grade.';
        } else {
            try {
                db_query('INSERT INTO subjects (name, year, mean_grade, trend) VALUES (?,?,?,?)', [$name, $year, $meanGrade, $trend]);
                audit('create', 'subjects', (int) db()->lastInsertId(), "$name $year");
                flash_set('success', 'Subject record added.');
                redirect('/admin/academics/subjects.php?year=' . $year);
            } catch (Throwable $e) {
                khs_log('database', 'Subject insert failed: ' . $e->getMessage());
                $errors[] = 'Could not save the subject record. The error has been logged.';
            }
        }
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $year = (int) ($_POST['year'] ?? 0);
        try {
            db_query('DELETE FROM subjects WHERE id = ?', [$id]);
            audit('delete', 'subjects', $id);
            flash_set('success', 'Subject record deleted.');
        } catch (Throwable $e) {
            khs_log('database', 'Subject delete failed: ' . $e->getMessage());
            flash_set('error', 'Could not delete the record. The error has been logged.');
        }
        redirect('/admin/academics/subjects.php?year=' . $year);
    }
}

try {
    $years = db_query('SELECT year FROM academic_performance ORDER BY year DESC')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Load years for subjects failed: ' . $e->getMessage());
    $years = [];
}
$selectedYear = (int) ($_GET['year'] ?? ($years[0]['year'] ?? date('Y')));

try {
    $subjects = db_query('SELECT * FROM subjects WHERE year = ? ORDER BY name', [$selectedYear])->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Load subjects failed: ' . $e->getMessage());
    $subjects = [];
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Best-Performing Subjects</h3></div>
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

  <?php if ($subjects): ?>
  <div class="table-wrap" style="border:none;margin-bottom:24px;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Subject</th><th>Mean Grade</th><th>Trend</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($subjects as $s): $badge = ['up'=>'badge-success','stable'=>'badge-info','down'=>'badge-warning'][$s['trend']]; ?>
        <tr>
          <td data-label="Subject"><?= e($s['name']) ?></td>
          <td data-label="Mean Grade"><?= e($s['mean_grade']) ?></td>
          <td data-label="Trend"><span class="badge <?= $badge ?>"><?= ucfirst($s['trend']) ?></span></td>
          <td>
            <form method="post" style="display:inline;" onsubmit="return confirm('Delete this subject record?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
              <input type="hidden" name="year" value="<?= $selectedYear ?>">
              <button type="submit" style="background:none;border:none;padding:0;cursor:pointer;color:var(--color-danger);font-size:0.88rem;font-weight:700;">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?><p class="form-note">No subject records for <?= $selectedYear ?> yet.</p><?php endif; ?>

  <h3 style="font-size:1rem;margin-bottom:12px;">Add Subject for <?= $selectedYear ?></h3>
  <form method="post" style="max-width:560px;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <input type="hidden" name="year" value="<?= $selectedYear ?>">
    <div class="form-row">
      <div class="form-group">
        <label for="name">Subject Name</label>
        <select id="name" name="name" required>
          <option value="">-- Select Subject --</option>
          <?php foreach ($kcseSubjects as $subj): ?>
            <option value="<?= e($subj) ?>" <?= (($_POST['name'] ?? '') === $subj) ? 'selected' : '' ?>><?= e($subj) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="mean_grade">Mean Grade</label>
        <select id="mean_grade" name="mean_grade" required>
          <option value="">-- Select Grade --</option>
          <?php foreach ($grades as $grade): ?>
            <option value="<?= e($grade) ?>" <?= (($_POST['mean_grade'] ?? '') === $grade) ? 'selected' : '' ?>><?= e($grade) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-group">
      <label for="trend">Trend</label>
      <select id="trend" name="trend">
        <option value="up">Improving</option>
        <option value="stable">Stable</option>
        <option value="down">Watch / Declining</option>
      </select>
    </div>
    <button type="submit" class="btn btn-primary">Add Subject</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
