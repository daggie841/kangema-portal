<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['teacher']);

$uid = (int) current_user()['id'];
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];

try {
    $assignment = db_query('SELECT * FROM assignments WHERE id = ? AND uploaded_by = ?', [$id, $uid])->fetch();
    $subjects = db_query('SELECT DISTINCT subject FROM assignments ORDER BY subject')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Teacher edit load failed: ' . $e->getMessage());
    $assignment = null; $subjects = [];
}

if (!$assignment) {
    flash_set('error', 'Assignment not found or you do not have permission to edit it.');
    redirect('/admin/teacher/my_assignments.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $title = clean($_POST['title'] ?? '');
        $subject = clean($_POST['subject'] ?? '');
        $year = (int) ($_POST['year'] ?? 0);
        $term = (int) ($_POST['term'] ?? 0);
        $description = clean($_POST['description'] ?? '');
        $publish = isset($_POST['publish']) ? 1 : 0;

        if ($title === '') { $errors[] = 'A title is required.'; }
        if ($subject === '') { $errors[] = 'The subject is required.'; }
        if ($year < 2000 || $year > (int) date('Y') + 5) { $errors[] = 'Please provide a valid year.'; }
        if (!in_array($term, [1, 2, 3], true)) { $errors[] = 'Term must be 1, 2 or 3.'; }

        $newFile = handle_upload('assignment_file', 'assignments', ALLOWED_DOCUMENT_TYPES);
        if (isset($_FILES['assignment_file']) && $_FILES['assignment_file']['error'] !== UPLOAD_ERR_NO_FILE && !$newFile) {
            $errors[] = 'The replacement file must be a PDF (max 5MB).';
        }

        if (!$errors) {
            try {
                $status = $publish ? 'published' : 'draft';
                $publishedAt = $assignment['published_at'];
                if ($publish && !$publishedAt) { $publishedAt = date('Y-m-d H:i:s'); }
                if ($newFile) {
                    db_query('UPDATE assignments SET title=?, subject=?, year=?, term=?, description=?, file_path=?, status=?, published_at=? WHERE id=? AND uploaded_by=?',
                        [$title, $subject, $year, $term, $description ?: null, $newFile, $status, $publishedAt, $id, $uid]);
                    @unlink(UPLOAD_PATH . '/' . ltrim($assignment['file_path'], '/'));
                } else {
                    db_query('UPDATE assignments SET title=?, subject=?, year=?, term=?, description=?, status=?, published_at=? WHERE id=? AND uploaded_by=?',
                        [$title, $subject, $year, $term, $description ?: null, $status, $publishedAt, $id, $uid]);
                }
                audit('update', 'assignments', $id, "{$subject} Y{$year} T{$term}: {$title} (teacher)");
                flash_set('success', 'Assignment updated.');
                redirect('/admin/teacher/edit.php?id=' . $id);
            } catch (Throwable $e) {
                khs_log('database', 'Teacher assignment update failed: ' . $e->getMessage());
                if ($newFile) { @unlink(UPLOAD_PATH . '/' . ltrim($newFile, '/')); }
                $errors[] = 'Could not save the assignment. The error has been logged.';
            }
        }
    }

    if ($action === 'transition') {
        $to = $_POST['to_status'] ?? '';
        if (!in_array($to, ['draft', 'published', 'archived'], true)) {
            $errors[] = 'That status is not valid.';
        } else {
            try {
                db_query('UPDATE assignments SET status=?, published_at=? WHERE id=? AND uploaded_by=?',
                    [$to, $to === 'published' ? ($assignment['published_at'] ?: date('Y-m-d H:i:s')) : $assignment['published_at'], $id, $uid]);
                audit('transition', 'assignments', $id, "-> $to (teacher)");
                flash_set('success', 'Assignment status changed to "' . ucfirst($to) . '".');
                redirect('/admin/teacher/edit.php?id=' . $id);
            } catch (Throwable $e) {
                khs_log('database', 'Teacher assignment transition failed: ' . $e->getMessage());
                $errors[] = 'Could not update the assignment. The error has been logged.';
            }
        }
    }

    $assignment = db_query('SELECT * FROM assignments WHERE id = ? AND uploaded_by = ?', [$id, $uid])->fetch();
}

$pageTitle = 'Edit Assignment';
$activeSidebar = 'teacherUpload';
$statusOptions = ['draft', 'published', 'archived'];
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3><?= e($assignment['title']) ?></h3>
    <div><?= wf_badge($assignment['status']) ?> &nbsp;<a href="<?= url('/admin/teacher/my_assignments.php') ?>" class="card-link">&larr; My assignments</a></div>
  </div>

  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>

  <div class="admin-grid-2" style="align-items:flex-start;">
    <div>
      <form method="post" enctype="multipart/form-data" style="max-width:640px;">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <input type="hidden" name="action" value="save">
        <div class="form-group"><label for="a-title">Assignment Title</label><input id="a-title" name="title" type="text" maxlength="200" required value="<?= e($assignment['title']) ?>"></div>
        <div class="form-row">
          <div class="form-group">
            <label for="a-subject">Subject</label>
            <input id="a-subject" name="subject" type="text" maxlength="100" list="a-subject-list" required value="<?= e($assignment['subject']) ?>">
            <datalist id="a-subject-list">
              <?php foreach ($subjects as $s): ?><option value="<?= e($s['subject']) ?>"><?php endforeach; ?>
            </datalist>
          </div>
          <div class="form-group"><label for="a-year">Year</label><input id="a-year" name="year" type="number" min="2000" max="<?= (int) date('Y') + 5 ?>" value="<?= (int) $assignment['year'] ?>" required></div>
          <div class="form-group">
            <label for="a-term">Term</label>
            <select id="a-term" name="term" required>
              <?php foreach ([1, 2, 3] as $t): ?><option value="<?= $t ?>" <?= (int) $assignment['term'] === $t ? 'selected' : '' ?>>Term <?= $t ?></option><?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-group"><label for="a-desc">Description / Instructions</label><textarea id="a-desc" name="description" rows="3" maxlength="500"><?= e($assignment['description'] ?? '') ?></textarea></div>
        <div class="form-group">
          <label for="a-file">Replace PDF (current: <a href="<?= e(upload_url($assignment['file_path'])) ?>" target="_blank" rel="noopener">view file</a>)</label>
          <input id="a-file" name="assignment_file" type="file" accept="application/pdf">
        </div>
        <div class="form-group">
          <label style="display:flex;align-items:center;gap:8px;font-weight:400;color:var(--color-text-muted);">
            <input type="checkbox" name="publish" style="width:auto;" <?= $assignment['status'] === 'published' ? 'checked' : '' ?>> Published (visible to students)
          </label>
        </div>
        <button type="submit" class="btn btn-primary">Save Changes</button>
      </form>
    </div>

    <div style="display:flex;flex-direction:column;gap:20px;">
      <div class="form-panel" style="padding:22px;">
        <h3 style="font-size:1rem;margin-bottom:14px;">Status</h3>
        <form method="post" style="margin-top:10px;">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $id ?>">
          <input type="hidden" name="action" value="transition">
          <div class="form-row">
            <select name="to_status" style="flex:1;">
              <?php foreach ($statusOptions as $s): ?><option value="<?= e($s) ?>" <?= $assignment['status'] === $s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option><?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Set</button>
          </div>
        </form>
        <p class="form-note" style="margin-top:10px;">Published assignments appear in the public Assignments section. Archived ones are hidden.</p>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>