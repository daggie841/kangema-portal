<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/attendance.php';
require_role(['super_admin']);

$id = (int) ($_GET['id'] ?? $_POST['teacher_id'] ?? 0);

$teacher = null;
try {
    $teacher = db_query(
        'SELECT u.id, u.full_name, u.username, u.email, u.is_active, r.name AS role, tp.staff_no, tp.designation
         FROM users u
         JOIN roles r ON r.id = u.role_id
         LEFT JOIN teacher_profiles tp ON tp.user_id = u.id
         WHERE u.id = ?',
        [$id]
    )->fetch();
} catch (Throwable $e) {
    khs_log('app', 'Teacher assignment load failed: ' . $e->getMessage());
    $teacher = null;
}

if (!$teacher) {
    flash_set('error', 'User not found.');
    redirect('/admin/users/list.php');
}
if ($teacher['role'] !== 'teacher') {
    flash_set('error', 'Class assignments can only be set for teacher accounts.');
    redirect('/admin/users/list.php');
}

$pageTitle = 'Assign ' . $teacher['full_name'];
$activeSidebar = 'users';
$errors = [];
$ok = '';

$currentTerm = att_current_term();
$selTerm = (int) ($_POST['term'] ?? $_GET['term'] ?? $currentTerm['term']);
$selYear = (int) ($_POST['year'] ?? $_GET['year'] ?? $currentTerm['year']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'profile') {
            $staffNo = trim((string) ($_POST['staff_no'] ?? ''));
            $designation = trim((string) ($_POST['designation'] ?? ''));
            db_query(
                'INSERT INTO teacher_profiles (user_id, staff_no, designation) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE staff_no = VALUES(staff_no), designation = VALUES(designation)',
                [$id, $staffNo !== '' ? mb_substr($staffNo, 0, 40) : null, $designation !== '' ? mb_substr($designation, 0, 80) : null]
            );
            audit('update', 'teacher_profile', $id, 'Set designation "' . $designation . '" for ' . $teacher['full_name']);
            $ok = 'Teacher role / designation saved.';
        } elseif ($action === 'assign_classes') {
            $term = max(1, min(3, (int) ($_POST['term'] ?? $selTerm)));
            $year = (int) ($_POST['year'] ?? $selYear);
            if ($year < 2020 || $year > 2100) $year = (int) date('Y');
            $selected = array_values(array_filter((array) ($_POST['classes'] ?? []), 'is_string'));

            $allowed = [];
            foreach (att_defined_classes(true) as $c) {
                $allowed[att_class_label((int) $c['form'], $c['stream'])] = 1;
            }
            $final = [];
            foreach ($selected as $label) {
                if (isset($allowed[$label])) $final[$label] = 1;
            }

            foreach (array_keys($final) as $label) {
                db_query(
                    'INSERT INTO attendance_class_teachers (class_label, term, year, teacher_id, created_by)
                     VALUES (?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE teacher_id = VALUES(teacher_id), created_by = VALUES(created_by)',
                    [$label, $term, $year, $id, (int) current_user()['id']]
                );
            }
            $unsetSql = 'DELETE FROM attendance_class_teachers WHERE term = ? AND year = ? AND teacher_id = ?';
            $unsetParams = [$term, $year, $id];
            if ($final) {
                $unsetSql .= ' AND class_label NOT IN (' . implode(',', array_fill(0, count($final), '?')) . ')';
                foreach (array_keys($final) as $label) $unsetParams[] = $label;
            }
            db_query($unsetSql, $unsetParams);
            audit('update', 'teacher_class_assignments', $id, 'Set class teacher assignments for Term ' . $term . ' ' . $year . ': ' . implode(', ', array_keys($final)));
            $ok = 'Class assignments saved for Term ' . $term . ' ' . $year . '.';
        }
    } catch (Throwable $e) {
        khs_log('app', 'Teacher assignment save failed: ' . $e->getMessage());
        $errors[] = 'Could not save that change. The error has been logged.';
    }
}

$designations = ['Class Teacher', 'Subject Teacher', 'Head of Department', 'Dean of Students', 'Deputy Head', 'Academic Mentor', 'School Counsellor'];

$defined = att_defined_classes(true);
$assignments = [];
try {
    $assignments = db_query(
        'SELECT class_label FROM attendance_class_teachers WHERE teacher_id = ? AND term = ? AND year = ? ORDER BY class_label',
        [$id, $selTerm, $selYear]
    )->fetchAll();
} catch (Throwable $e) { $assignments = []; }
$assignedSet = [];
foreach ($assignments as $a) $assignedSet[$a['class_label']] = 1;

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <div>
      <h3><?= e($teacher['full_name']) ?></h3>
      <span class="form-note" style="margin:0;"><?= e($teacher['username']) ?> &middot; <?= e($teacher['email'] ?? '—') ?> &middot;
        <span class="badge <?= $teacher['is_active'] ? 'badge-success' : 'badge-neutral' ?>"><?= $teacher['is_active'] ? 'Active' : 'Inactive' ?></span>
        <?= $teacher['designation'] !== null && $teacher['designation'] !== '' ? '&middot; <strong>' . e($teacher['designation']) . '</strong>' : '' ?>
      </span>
    </div>
    <a href="<?= url('/admin/users/list.php') ?>" class="btn btn-ghost btn-sm">&larr; Users</a>
  </div>
</div>

<?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
<?php if ($ok !== ''): ?><div class="alert show"><?= e($ok) ?></div><?php endif; ?>

<div class="panel">
  <div class="panel-head"><h3>Teacher role / designation</h3></div>
  <form method="post" class="form-row" style="align-items:flex-end;gap:10px;flex-wrap:wrap;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="profile">
    <input type="hidden" name="teacher_id" value="<?= (int) $id ?>">
    <div class="form-group" style="margin:0;flex:1;min-width:220px;">
      <label for="d-designation">Role / designation</label>
      <input id="d-designation" name="designation" maxlength="80" list="d-designation-list" value="<?= e($teacher['designation'] ?? '') ?>" placeholder="e.g. Class Teacher">
      <datalist id="d-designation-list">
        <?php foreach ($designations as $d): ?><option value="<?= e($d) ?>"><?php endforeach; ?>
      </datalist>
    </div>
    <div class="form-group" style="margin:0;">
      <label for="d-staffno">Staff No. (optional)</label>
      <input id="d-staffno" name="staff_no" maxlength="40" value="<?= e($teacher['staff_no'] ?? '') ?>" placeholder="e.g. KHS/023">
    </div>
    <button type="submit" class="btn btn-primary btn-sm">Save role</button>
  </form>
</div>

<div class="panel">
  <div class="panel-head"><h3>Class teacher assignments</h3></div>
  <form method="get" class="form-row" style="align-items:flex-end;gap:10px;flex-wrap:wrap;margin-bottom:14px;">
    <div class="form-group" style="margin:0;"><label for="t-term">Term</label>
      <select id="t-term" name="term"><?php foreach ([1, 2, 3] as $tn): ?><option value="<?= $tn ?>" <?= $selTerm === $tn ? 'selected' : '' ?>>Term <?= $tn ?></option><?php endforeach; ?></select>
    </div>
    <div class="form-group" style="margin:0;"><label for="t-year">Year</label>
      <input id="t-year" name="year" type="number" min="2020" max="2100" value="<?= (int) $selYear ?>">
    </div>
    <button type="submit" class="btn btn-ghost btn-sm">Change term/year</button>
  </form>

  <?php if ($defined): ?>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="assign_classes">
      <input type="hidden" name="teacher_id" value="<?= (int) $id ?>">
      <input type="hidden" name="term" value="<?= (int) $selTerm ?>">
      <input type="hidden" name="year" value="<?= (int) $selYear ?>">
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:8px;margin-bottom:14px;">
        <?php foreach ($defined as $c):
            $label = att_class_label((int) $c['form'], $c['stream']);
            $checked = isset($assignedSet[$label]);
        ?>
          <label style="display:flex;align-items:center;gap:7px;padding:8px 10px;border:1px solid var(--color-border);border-radius:8px;<?= $checked ? 'background:var(--color-primary-tint);' : 'background:#fff;' ?>">
            <input type="checkbox" name="classes[]" value="<?= e($label) ?>" <?= $checked ? 'checked' : '' ?>> <?= e($label) ?>
          </label>
        <?php endforeach; ?>
      </div>
      <button type="submit" class="btn btn-primary btn-sm">Save class assignments</button>
      <span class="form-note" style="margin-left:10px;">Classes ticked below become this teacher's registers for the selected term/year.</span>
    </form>
  <?php else: ?>
    <p class="form-note">No classes have been defined yet. <a href="<?= url('/admin/attendance/classes.php') ?>" class="card-link">Add classes first</a>.</p>
  <?php endif; ?>

  <?php if ($assignments): ?>
    <div style="margin-top:16px;border-top:1px solid var(--color-border);padding-top:12px;">
      <strong>Currently assigned as class teacher (Term <?= (int) $selTerm ?> <?= (int) $selYear ?>):</strong>
      <ul style="margin:8px 0 0 18px;">
        <?php foreach ($assignments as $a): ?><li><?= e($a['class_label']) ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>