<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'academic_manager']);

$pageTitle = 'Best KCSE Students';
$activeSidebar = 'best_students';
$errors = [];

$grades = ['A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'C-', 'D+', 'D', 'D-', 'E'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $fullName = clean($_POST['full_name'] ?? '');
        $year = (int) ($_POST['year'] ?? 0);
        $grade = clean($_POST['grade'] ?? '');
        $points = $_POST['points'] !== '' ? (float) $_POST['points'] : null;
        $course = clean($_POST['course'] ?? '');
        $description = clean($_POST['description'] ?? '');
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);

        if ($fullName === '' || $year < 1980 || $grade === '') {
            $errors[] = 'Please provide a name, year and grade.';
        } elseif (!in_array($grade, $grades, true)) {
            $errors[] = 'Please select a valid grade.';
        }

        if (!$errors) {
            $photo = handle_upload('photo_path', 'students', ALLOWED_IMAGE_TYPES);
            $photoPath = $photo ?: null;
            try {
                db_query(
                    'INSERT INTO best_students (full_name, year, grade, points, course, photo_path, description, sort_order) VALUES (?,?,?,?,?,?,?,?)',
                    [$fullName, $year, $grade, $points, $course ?: null, $photoPath, $description ?: null, $sortOrder]
                );
                audit('create', 'best_students', (int) db()->lastInsertId(), "$fullName $year");
                flash_set('success', 'Student added.');
                redirect('/admin/academics/best_students.php?year=' . $year);
            } catch (Throwable $e) {
                khs_log('database', 'Best student insert failed: ' . $e->getMessage());
                $errors[] = 'Could not save the record. The error has been logged.';
            }
        }
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $year = (int) ($_POST['year'] ?? 0);
        try {
            db_query('DELETE FROM best_students WHERE id = ?', [$id]);
            audit('delete', 'best_students', $id);
            flash_set('success', 'Student record deleted.');
        } catch (Throwable $e) {
            khs_log('database', 'Best student delete failed: ' . $e->getMessage());
            flash_set('error', 'Could not delete the record.');
        }
        redirect('/admin/academics/best_students.php?year=' . $year);
    }

    if ($action === 'edit') {
        $id = (int) ($_POST['id'] ?? 0);
        $fullName = clean($_POST['full_name'] ?? '');
        $year = (int) ($_POST['year'] ?? 0);
        $grade = clean($_POST['grade'] ?? '');
        $points = $_POST['points'] !== '' ? (float) $_POST['points'] : null;
        $course = clean($_POST['course'] ?? '');
        $description = clean($_POST['description'] ?? '');
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);
        $removePhoto = !empty($_POST['remove_photo']);

        if ($fullName === '' || $year < 1980 || $grade === '') {
            $errors[] = 'Please provide a name, year and grade.';
        } elseif (!in_array($grade, $grades, true)) {
            $errors[] = 'Please select a valid grade.';
        }

        if (!$errors) {
            $existing = db_query('SELECT photo_path FROM best_students WHERE id = ?', [$id])->fetch();
            $photo = handle_upload('photo_path', 'students', ALLOWED_IMAGE_TYPES);
            if (!$photo && $removePhoto) {
                $photo = null;
            } elseif (!$photo && $existing) {
                $photo = $existing['photo_path'];
            }
            try {
                db_query(
                    'UPDATE best_students SET full_name=?, year=?, grade=?, points=?, course=?, photo_path=?, description=?, sort_order=? WHERE id=?',
                    [$fullName, $year, $grade, $points, $course ?: null, $photo, $description ?: null, $sortOrder, $id]
                );
                audit('update', 'best_students', $id, "$fullName $year");
                flash_set('success', 'Student updated.');
                redirect('/admin/academics/best_students.php?year=' . $year);
            } catch (Throwable $e) {
                khs_log('database', 'Best student update failed: ' . $e->getMessage());
                $errors[] = 'Could not update the record. The error has been logged.';
            }
        }
    }
}

$years = db_query('SELECT DISTINCT year FROM best_students ORDER BY year DESC')->fetchAll();
$selectedYear = (int) ($_GET['year'] ?? ($years[0]['year'] ?? date('Y')));
$students = db_query('SELECT * FROM best_students WHERE year = ? ORDER BY sort_order, full_name', [$selectedYear])->fetchAll();

$editStudent = null;
if (!empty($_GET['edit'])) {
    $editStudent = db_query('SELECT * FROM best_students WHERE id = ?', [(int) $_GET['edit']])->fetch();
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Best KCSE Students</h3></div>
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

  <?php if ($students): ?>
  <div class="table-wrap" style="border:none;margin-bottom:24px;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Photo</th><th>Name</th><th>Grade</th><th>Points</th><th>Course</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($students as $s): ?>
        <tr>
          <td data-label="Photo"><?php if ($s['photo_path']): ?><img src="<?= e(upload_url($s['photo_path'])) ?>" style="width:40px;height:40px;border-radius:50%;object-fit:cover;"><?php else: ?><span style="display:inline-block;width:40px;height:40px;border-radius:50%;background:var(--color-surface-alt);text-align:center;line-height:40px;font-size:0.75rem;">&#128100;</span><?php endif; ?></td>
          <td data-label="Name"><strong><?= e($s['full_name']) ?></strong></td>
          <td data-label="Grade"><span class="badge badge-success"><?= e($s['grade']) ?></span></td>
          <td data-label="Points"><?= $s['points'] !== null ? e(number_format($s['points'], 1)) : '—' ?></td>
          <td data-label="Course"><?= e($s['course'] ?: '—') ?></td>
          <td>
            <a href="<?= url('/admin/academics/best_students.php?year=' . $selectedYear . '&edit=' . (int) $s['id']) ?>" style="font-size:0.88rem;font-weight:700;margin-right:10px;">Edit</a>
            <form method="post" style="display:inline;" onsubmit="return confirm('Delete this record?');">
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
  <?php else: ?><p class="form-note">No best students for <?= $selectedYear ?> yet.</p><?php endif; ?>

  <h3 style="font-size:1rem;margin-bottom:12px;"><?= $editStudent ? 'Edit Student' : 'Add Student for ' . $selectedYear ?></h3>
  <form method="post" enctype="multipart/form-data" style="max-width:640px;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $editStudent ? 'edit' : 'add' ?>">
    <?php if ($editStudent): ?><input type="hidden" name="id" value="<?= (int) $editStudent['id'] ?>"><?php endif; ?>
    <div class="form-row">
      <div class="form-group"><label for="full_name">Full Name</label><input id="full_name" name="full_name" type="text" maxlength="100" required value="<?= e($editStudent['full_name'] ?? $_POST['full_name'] ?? '') ?>"></div>
      <div class="form-group"><label for="year">Year</label><input id="year" name="year" type="number" min="1980" max="2100" required value="<?= e($editStudent['year'] ?? $selectedYear) ?>"></div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="grade">Grade</label>
        <select id="grade" name="grade" required>
          <option value="">-- Select --</option>
          <?php foreach ($grades as $g): ?>
            <option value="<?= e($g) ?>" <?= (($editStudent['grade'] ?? $_POST['grade'] ?? '') === $g) ? 'selected' : '' ?>><?= e($g) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label for="points">Points (optional)</label><input id="points" name="points" type="number" step="0.1" min="0" max="84" placeholder="e.g. 84.0" value="<?= e($editStudent['points'] ?? $_POST['points'] ?? '') ?>"></div>
    </div>
    <div class="form-group"><label for="course">Course / University (optional)</label><input id="course" name="course" type="text" maxlength="120" placeholder="e.g. Medicine at UoN" value="<?= e($editStudent['course'] ?? $_POST['course'] ?? '') ?>"></div>
    <div class="form-group"><label for="description">Short Bio / Quote (optional)</label><textarea id="description" name="description" rows="3" maxlength="300"><?= e($editStudent['description'] ?? $_POST['description'] ?? '') ?></textarea></div>
    <div class="form-row">
      <div class="form-group">
        <label for="photo_path">Photo<?= $editStudent && $editStudent['photo_path'] ? ' (leave blank to keep current)' : '' ?></label>
        <?php if ($editStudent && $editStudent['photo_path']): ?>
          <div style="margin-bottom:8px;display:flex;align-items:center;gap:10px;">
            <img src="<?= e(upload_url($editStudent['photo_path'])) ?>" style="width:48px;height:48px;border-radius:50%;object-fit:cover;">
            <label style="font-weight:400;color:var(--color-text-muted);font-size:0.85rem;display:flex;align-items:center;gap:6px;">
              <input type="checkbox" name="remove_photo" value="1" style="width:auto;"> Remove photo
            </label>
          </div>
        <?php endif; ?>
        <input id="photo_path" name="photo_path" type="file" accept="image/jpeg,image/png,image/webp">
      </div>
      <div class="form-group"><label for="sort_order">Display Order</label><input id="sort_order" name="sort_order" type="number" min="0" value="<?= e($editStudent['sort_order'] ?? $_POST['sort_order'] ?? 0) ?>"></div>
    </div>
    <div style="display:flex;gap:10px;">
      <button type="submit" class="btn btn-primary"><?= $editStudent ? 'Update Student' : 'Add Student' ?></button>
      <?php if ($editStudent): ?><a href="<?= url('/admin/academics/best_students.php?year=' . $selectedYear) ?>" class="btn btn-ghost">Cancel</a><?php endif; ?>
    </div>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
