<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['teacher']);

$pageTitle = 'Upload Assignment';
$activeSidebar = 'teacherUpload';
$errors = [];
$values = ['title' => '', 'subject' => '', 'year' => '', 'term' => '', 'description' => ''];

try {
    $subjects = db_query('SELECT DISTINCT subject FROM assignments ORDER BY subject')->fetchAll();
} catch (Throwable $e) {
    $subjects = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach ($values as $k => $_) { $values[$k] = clean($_POST[$k] ?? ''); }
    $year = (int) $values['year'];
    $term = (int) $values['term'];
    $publish = isset($_POST['publish']) ? 1 : 0;

    if ($values['title'] === '') { $errors[] = 'A title is required.'; }
    if ($values['subject'] === '') { $errors[] = 'The subject is required.'; }
    if ($year < 2000 || $year > (int) date('Y') + 5) { $errors[] = 'Please provide a valid year.'; }
    if (!in_array($term, [1, 2, 3], true)) { $errors[] = 'Term must be 1, 2 or 3.'; }

    $filePath = handle_upload('assignment_file', 'assignments', ALLOWED_DOCUMENT_TYPES);
    if (!$filePath) { $errors[] = 'Please attach a PDF file (max 5 MB).'; }

    if (!$errors) {
        try {
            $status = $publish ? 'published' : 'draft';
            db_query(
                'INSERT INTO assignments (title, subject, year, term, description, file_path, uploaded_by, status, published_at) VALUES (?,?,?,?,?,?,?,?,?)',
                [$values['title'], $values['subject'], $year, $term, $values['description'] ?: null, $filePath, current_user()['id'] ?? null, $status, $publish ? date('Y-m-d H:i:s') : null]
            );
            $newId = (int) db()->lastInsertId();
            audit('create', 'assignments', $newId, "{$values['subject']} Y{$year} T{$term}: {$values['title']} (teacher upload)");
            flash_set('success', $publish
                ? "Assignment \"{$values['title']}\" published. Students can download it now."
                : "Assignment \"{$values['title']}\" saved as a draft. Edit it when ready to publish.");
            redirect('/admin/teacher/index.php');
        } catch (Throwable $e) {
            khs_log('database', 'Teacher assignment insert failed: ' . $e->getMessage());
            if ($filePath) { @unlink(UPLOAD_PATH . '/' . ltrim($filePath, '/')); }
            $errors[] = 'Could not save the assignment. The error has been logged.';
        }
    }
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Upload a New Assignment</h3><a href="<?= url('/admin/teacher/index.php') ?>" class="card-link">&larr; Back to dashboard</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>

  <form method="post" enctype="multipart/form-data" style="max-width:640px;">
    <?= csrf_field() ?>
    <div class="form-group"><label for="a-title">Assignment Title</label><input id="a-title" name="title" type="text" maxlength="200" required value="<?= e($values['title']) ?>"></div>
    <div class="form-row">
      <div class="form-group">
        <label for="a-subject">Subject</label>
        <input id="a-subject" name="subject" type="text" maxlength="100" list="a-subject-list" required value="<?= e($values['subject']) ?>">
        <datalist id="a-subject-list">
          <?php foreach ($subjects as $s): ?><option value="<?= e($s['subject']) ?>"><?php endforeach; ?>
        </datalist>
      </div>
      <div class="form-group"><label for="a-year">Year</label><input id="a-year" name="year" type="number" min="2000" max="<?= (int) date('Y') + 5 ?>" value="<?= e($values['year'] !== '' ? $values['year'] : date('Y')) ?>" required></div>
      <div class="form-group">
        <label for="a-term">Term</label>
        <select id="a-term" name="term" required>
          <?php foreach ([1, 2, 3] as $t): ?><option value="<?= $t ?>" <?= ($values['term'] !== '' && (int) $values['term'] === $t) ? 'selected' : (($values['term'] === '' && ((int) date('n') <= 4 ? 1 : (date('n') <= 8 ? 2 : 3)) === $t) ? 'selected' : '') ?>>Term <?= $t ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-group"><label for="a-desc">Description / Instructions</label><textarea id="a-desc" name="description" rows="3" maxlength="500"><?= e($values['description']) ?></textarea></div>
    <div class="form-group">
      <label for="a-file">Assignment PDF</label>
      <input id="a-file" name="assignment_file" type="file" accept="application/pdf" required>
      <p class="form-note">PDF files only, max 5MB.</p>
    </div>
    <div class="form-group">
      <label style="display:flex;align-items:center;gap:8px;font-weight:400;color:var(--color-text-muted);">
        <input type="checkbox" name="publish" style="width:auto;" checked> Publish immediately (visible to students)
      </label>
    </div>
    <button type="submit" class="btn btn-primary">Upload Assignment</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>