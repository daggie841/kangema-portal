<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'academic_manager']);

$pageTitle = 'Add Performance Record';
$activeSidebar = 'academics';
$errors = [];

$grades = ['A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'C-', 'D+', 'D', 'D-', 'E'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $year = (int) ($_POST['year'] ?? 0);
    $meanScore = (float) ($_POST['mean_score'] ?? 0);
    $meanGrade = clean($_POST['mean_grade'] ?? '');
    $candidates = (int) ($_POST['candidates'] ?? 0);

    $transition = $_POST['university_transition_rate'] !== ''
        ? (float) $_POST['university_transition_rate']
        : null;

    $notes = clean($_POST['notes'] ?? '');

    // Validate grade
    if (!in_array($meanGrade, $grades, true)) {
        $errors[] = 'Please select a valid mean grade.';
    }

    if ($year < 1980 || $year > 2100 || $candidates <= 0) {
        $errors[] = 'Please provide a valid year, mean grade and candidate count.';
    }

    if (!$errors) {
        try {
            db_query(
                'INSERT INTO academic_performance 
                (year, mean_score, mean_grade, candidates, university_transition_rate, notes, created_by) 
                VALUES (?,?,?,?,?,?,?)',
                [
                    $year,
                    $meanScore,
                    $meanGrade,
                    $candidates,
                    $transition,
                    $notes ?: null,
                    current_user()['id']
                ]
            );

            audit(
                'create',
                'academic_performance',
                (int) db()->lastInsertId(),
                "Year $year"
            );

            flash_set('success', "Performance record for $year added.");
            redirect('/admin/academics/performance_list.php');

        } catch (Throwable $e) {
            khs_log(
                'database',
                'Performance insert failed: ' . $e->getMessage()
            );

            $errors[] = 'Could not save the record — a record for that year may already exist. The error has been logged.';
        }
    }
}

require __DIR__ . '/../../includes/admin_header.php';
?>

<div class="panel">

  <div class="panel-head">
    <h3>Add Performance Record</h3>

    <a href="<?= url('/admin/academics/performance_list.php') ?>" class="card-link">
      &larr; Back to list
    </a>
  </div>

  <?php foreach ($errors as $err): ?>
    <div
      class="alert show"
      style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"
    >
      <?= e($err) ?>
    </div>
  <?php endforeach; ?>

  <form method="post" style="max-width:560px;">

    <?= csrf_field() ?>

    <div class="form-row">

      <div class="form-group">
        <label for="year">Year</label>

        <input
          id="year"
          name="year"
          type="number"
          min="1980"
          max="2100"
          value="<?= e($_POST['year'] ?? '') ?>"
          required
        >
      </div>

      <div class="form-group">
        <label for="mean_score">Mean Score</label>

        <input
          id="mean_score"
          name="mean_score"
          type="number"
          step="0.01"
          min="0"
          max="12"
          value="<?= e($_POST['mean_score'] ?? '') ?>"
          required
        >
      </div>

    </div>

    <div class="form-row">

      <div class="form-group">
        <label for="mean_grade">Mean Grade</label>

        <select id="mean_grade" name="mean_grade" required>
          <option value="">-- Select Grade --</option>

          <?php foreach ($grades as $grade): ?>
            <option
              value="<?= e($grade) ?>"
              <?= (($_POST['mean_grade'] ?? '') === $grade) ? 'selected' : '' ?>
            >
              <?= e($grade) ?>
            </option>
          <?php endforeach; ?>

        </select>
      </div>

      <div class="form-group">
        <label for="candidates">Number of Candidates</label>

        <input
          id="candidates"
          name="candidates"
          type="number"
          min="1"
          value="<?= e($_POST['candidates'] ?? '') ?>"
          required
        >
      </div>

    </div>

    <div class="form-group">
      <label for="university_transition_rate">
        University Transition Rate (%, optional)
      </label>

      <input
        id="university_transition_rate"
        name="university_transition_rate"
        type="number"
        step="0.01"
        min="0"
        max="100"
        value="<?= e($_POST['university_transition_rate'] ?? '') ?>"
      >
    </div>

    <div class="form-group">
      <label for="notes">Notes (optional)</label>

      <textarea
        id="notes"
        name="notes"
        rows="3"
        maxlength="300"
      ><?= e($_POST['notes'] ?? '') ?></textarea>
    </div>

    <button type="submit" class="btn btn-primary">
      Save Record
    </button>

  </form>

</div>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>