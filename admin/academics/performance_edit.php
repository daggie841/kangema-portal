<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'academic_manager']);

$pageTitle = 'Edit Performance Record';
$activeSidebar = 'academics';
$errors = [];
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

try {
    $record = db_query('SELECT * FROM academic_performance WHERE id = ?', [$id])->fetch();
} catch (Throwable $e) {
    khs_log('app', 'Load performance record failed: ' . $e->getMessage());
    $record = null;
}
if (!$record) {
    flash_set('error', 'Record not found.');
    redirect('/admin/academics/performance_list.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $year = (int) ($_POST['year'] ?? 0);
    $meanScore = (float) ($_POST['mean_score'] ?? 0);
    $meanGrade = clean($_POST['mean_grade'] ?? '');
    $candidates = (int) ($_POST['candidates'] ?? 0);
    $transition = $_POST['university_transition_rate'] !== '' ? (float) $_POST['university_transition_rate'] : null;
    $notes = clean($_POST['notes'] ?? '');

    if ($year < 1980 || $meanGrade === '' || $candidates <= 0) {
        $errors[] = 'Please provide a valid year, mean grade and candidate count.';
    }

    if (!$errors) {
        try {
            db_query(
                'UPDATE academic_performance SET year=?, mean_score=?, mean_grade=?, candidates=?, university_transition_rate=?, notes=? WHERE id=?',
                [$year, $meanScore, $meanGrade, $candidates, $transition, $notes ?: null, $id]
            );
            audit('update', 'academic_performance', $id, "Year $year");
            flash_set('success', 'Performance record updated.');
            redirect('/admin/academics/performance_list.php');
        } catch (Throwable $e) {
            khs_log('database', 'Performance update failed: ' . $e->getMessage());
            $errors[] = 'Could not update the record. The error has been logged.';
        }
    }
    $record = array_merge($record, $_POST);
}
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Edit: Year <?= e($record['year']) ?></h3><a href="<?= url('/admin/academics/performance_list.php') ?>" class="card-link">&larr; Back to list</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" style="max-width:560px;">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <div class="form-row">
      <div class="form-group"><label for="year">Year</label><input id="year" name="year" type="number" min="1980" max="2100" required value="<?= e($record['year']) ?>"></div>
      <div class="form-group"><label for="mean_score">Mean Score</label><input id="mean_score" name="mean_score" type="number" step="0.01" min="0" max="12" required value="<?= e($record['mean_score']) ?>"></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label for="mean_grade">Mean Grade</label><input id="mean_grade" name="mean_grade" type="text" maxlength="5" required value="<?= e($record['mean_grade']) ?>"></div>
      <div class="form-group"><label for="candidates">Number of Candidates</label><input id="candidates" name="candidates" type="number" min="1" required value="<?= e($record['candidates']) ?>"></div>
    </div>
    <div class="form-group"><label for="university_transition_rate">University Transition Rate (%)</label><input id="university_transition_rate" name="university_transition_rate" type="number" step="0.01" min="0" max="100" value="<?= e($record['university_transition_rate'] ?? '') ?>"></div>
    <div class="form-group"><label for="notes">Notes</label><textarea id="notes" name="notes" rows="3" maxlength="300"><?= e($record['notes'] ?? '') ?></textarea></div>
    <button type="submit" class="btn btn-primary">Update Record</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
