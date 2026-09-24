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

$teacherClasses = [];
try {
    $tRows = db_query(
        'SELECT class_label FROM attendance_class_teachers WHERE teacher_id = ? AND revoked_at IS NULL GROUP BY class_label ORDER BY class_label',
        [$id]
    )->fetchAll();
    foreach ($tRows as $tr) $teacherClasses[] = $tr['class_label'];
} catch (Throwable $e) { $teacherClasses = []; }

$rosterClass = $teacherClasses[0] ?? '';
$postedClass = trim((string) ($_POST['class'] ?? ''));
if ($postedClass !== '' && in_array($postedClass, $teacherClasses, true)) $rosterClass = $postedClass;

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

            // Ticked classes become this teacher's class-teacher jobs, saved for the
            // selected ACADEMIC YEAR (term is normalised to 1 — one teacher per class
            // and year). Duties persist across terms and years until revoked/reassigned.
            foreach (array_keys($final) as $label) {
                db_query(
                    'INSERT INTO attendance_class_teachers (class_label, term, year, teacher_id, created_by)
                     VALUES (?, 1, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE teacher_id = VALUES(teacher_id), created_by = VALUES(created_by),
                       revoked_at = NULL, revoked_by = NULL',
                    [$label, $year, $id, (int) current_user()['id']]
                );
            }
            // Un-ticking a class revokes this teacher's access to it everywhere —
            // that is the "access denied" action for class-teacher duties.
            $activeLabels = [];
            foreach (db_query('SELECT DISTINCT class_label FROM attendance_class_teachers WHERE teacher_id = ? AND revoked_at IS NULL', [$id])->fetchAll() as $ar) {
                $activeLabels[] = $ar['class_label'];
            }
            $toRevoke = array_values(array_diff($activeLabels, array_keys($final)));
            if ($toRevoke) {
                $ph = implode(',', array_fill(0, count($toRevoke), '?'));
                db_query(
                    'UPDATE attendance_class_teachers SET revoked_at = NOW(), revoked_by = ?
                     WHERE teacher_id = ? AND revoked_at IS NULL AND class_label IN (' . $ph . ')',
                    array_merge([(int) current_user()['id'], $id], $toRevoke)
                );
            }
            audit('update', 'teacher_class_assignments', $id, 'Set class teacher duties for academic year ' . $year . ': ' . implode(', ', array_keys($final)));
            $ok = 'Class teacher assignments saved for academic year ' . $year . '. This teacher keeps these classes across term/year changes until they are revoked, reassigned, or the account is deactivated.';
        } elseif ($action === 'revoke_class') {
            $rClass = trim((string) ($_POST['class'] ?? ''));
            if ($rClass !== '') {
                db_query(
                    'UPDATE attendance_class_teachers SET revoked_at = NOW(), revoked_by = ?
                     WHERE teacher_id = ? AND class_label = ? AND revoked_at IS NULL',
                    [(int) current_user()['id'], $id, $rClass]
                );
                audit('update', 'teacher_class_assignments', $id, 'Revoked class teacher access for ' . $rClass . '');
                $ok = 'Class teacher access revoked for ' . $rClass . '.';
            }
        } elseif ($action === 'add_student') {
            $rClass = clean($_POST['class'] ?? '');
            if (!in_array($rClass, $teacherClasses, true)) {
                $errors[] = 'Pick one of this teacher\u2019s classes first.';
            } else {
                $name = trim((string) ($_POST['full_name'] ?? ''));
                $admission = trim((string) ($_POST['admission_no'] ?? '')) ?: null;
                $upi = trim((string) ($_POST['upi'] ?? '')) ?: null;
                $gender = in_array($_POST['gender'] ?? '', ['male', 'female', 'other'], true) ? $_POST['gender'] : 'other';
                $dob = (string) ($_POST['date_of_birth'] ?? '');
                $enrolledOn = (string) ($_POST['enrolled_on'] ?? date('Y-m-d'));
                if ($name === '') {
                    $errors[] = 'Student name is required.';
                } else {
                    $parse = att_parse_class($rClass);
                    db_query(
                        'INSERT INTO attendance_students (full_name, admission_no, upi, gender, date_of_birth, created_by) VALUES (?, ?, ?, ?, ?, ?)',
                        [$name, $admission, $upi, $gender, $dob !== '' ? $dob : null, (int) current_user()['id']]
                    );
                    $sid = (int) db()->lastInsertId();
                    db_query(
                        'INSERT INTO attendance_enrollments (student_id, class_label, form, stream, term, year, enrolled_on, status, created_by)
                         VALUES (?, ?, ?, ?, ?, ?, ?, "active", ?)',
                        [$sid, $rClass, $parse['form'] ?: 0, $parse['stream'], $selTerm, $selYear, $enrolledOn, (int) current_user()['id']]
                    );
                    audit('create', 'attendance_student', $sid, 'Added ' . $name . ' to ' . $rClass . ' T' . $selTerm . ' ' . $selYear . ' for ' . $teacher['full_name']);
                    $ok = 'Student ' . $name . ' added to ' . $rClass . '.';
                }
            }
        } elseif ($action === 'transfer_student') {
            $enrollId = (int) ($_POST['enrollment_id'] ?? 0);
            $targetClass = trim((string) ($_POST['target_class'] ?? ''));
            if ($targetClass === '') $targetClass = trim((string) ($_POST['target_class_custom'] ?? ''));
            $targetDate = (string) ($_POST['target_date'] ?? date('Y-m-d'));
            if ($targetClass === '') {
                $errors[] = 'A target class or stream is required.';
            } else {
                $row = db_query(
                    'SELECT e.*, s.full_name FROM attendance_enrollments e JOIN attendance_students s ON s.id = e.student_id WHERE e.id = ?',
                    [$enrollId]
                )->fetch();
                $sourceOk = $row && in_array($row['class_label'], $teacherClasses, true)
                    && (int) $row['term'] === $selTerm && (int) $row['year'] === $selYear;
                if (!$sourceOk) {
                    $errors[] = 'Enrollment not found in this teacher\u2019s classes.';
                } elseif (att_enrollment((int) $row['student_id'], $targetClass, $selTerm, $selYear)) {
                    $errors[] = 'That student already has an enrollment this term in ' . $targetClass . '.';
                } else {
                    $targetParse = att_parse_class($targetClass);
                    db_query(
                        'INSERT INTO attendance_enrollments (student_id, class_label, form, stream, term, year, enrolled_on, status, created_by)
                         VALUES (?, ?, ?, ?, ?, ?, ?, "active", ?)',
                        [(int) $row['student_id'], $targetClass, $targetParse['form'] ?: 0, $targetParse['stream'], $selTerm, $selYear, $targetDate, (int) current_user()['id']]
                    );
                    db_query(
                        'UPDATE attendance_enrollments SET status = "transferred", left_on = ?, leave_reason = ? WHERE id = ?',
                        [date('Y-m-d'), 'Moved to ' . $targetClass . ' T' . $selTerm . ' ' . $selYear, $enrollId]
                    );
                    $newEnrollId = (int) db()->lastInsertId();
                    audit('create', 'attendance_enrollment', $newEnrollId, 'Admin moved ' . $row['full_name'] . ' to ' . $targetClass . ' T' . $selTerm . ' ' . $selYear);
                    $ok = $row['full_name'] . ' moved to ' . $targetClass . '.';
                }
            }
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
        'SELECT class_label, term, year FROM attendance_class_teachers WHERE teacher_id = ? AND revoked_at IS NULL ORDER BY class_label, year',
        [$id]
    )->fetchAll();
} catch (Throwable $e) { $assignments = []; }
$assignedSet = [];
$assignedYear = [];
foreach ($assignments as $a) {
    $assignedSet[$a['class_label']] = 1;
    $assignedYear[$a['class_label']] = max($assignedYear[$a['class_label']] ?? 0, (int) $a['year']);
}

$rosterStudents = [];
if ($rosterClass !== '') {
    $rosterStudents = att_active_enrollments($rosterClass, $selTerm, $selYear);
}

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

<?php foreach ($errors as $err): ?><?= khs_alert('error', $err) ?><?php endforeach; ?>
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
  <div class="panel-head"><h3>Class teacher assignments — academic year <?= (int) $selYear ?></h3></div>
  <form method="get" class="form-row" style="align-items:flex-end;gap:10px;flex-wrap:wrap;margin-bottom:14px;">
    <div class="form-group" style="margin:0;"><label for="t-term">Roster view: term</label>
      <select id="t-term" name="term"><?php foreach ([1, 2, 3] as $tn): ?><option value="<?= $tn ?>" <?= $selTerm === $tn ? 'selected' : '' ?>>Term <?= $tn ?></option><?php endforeach; ?></select>
    </div>
    <div class="form-group" style="margin:0;"><label for="t-year">Academic year</label>
      <input id="t-year" name="year" type="number" min="2020" max="2100" value="<?= (int) $selYear ?>">
    </div>
    <button type="submit" class="btn btn-ghost btn-sm">Change year</button>
    <span class="form-note" style="margin-left:10px;">New class-teacher assignments are saved against the academic year selected above (one teacher per class &amp; year; duties persist across terms/years until revoked).</span>
  </form>

  <?php if ($defined): ?>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="assign_classes">
      <input type="hidden" name="teacher_id" value="<?= (int) $id ?>">
      <input type="hidden" name="year" value="<?= (int) $selYear ?>">
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:8px;margin-bottom:14px;">
        <?php foreach ($defined as $c):
            $label = att_class_label((int) $c['form'], $c['stream']);
            $checked = isset($assignedSet[$label]);
        ?>
          <label style="display:flex;align-items:center;gap:7px;padding:8px 10px;border:1px solid var(--color-border);border-radius:8px;<?= $checked ? 'background:var(--color-primary-tint);' : 'background:#fff;' ?>">
            <input type="checkbox" name="classes[]" value="<?= e($label) ?>" <?= $checked ? 'checked' : '' ?>> <?= e($label) ?>
            <?php if (isset($assignedSet[$label])): ?><span class="badge badge-neutral" style="font-size:0.68rem;">since <?= isset($assignedYear[$label]) ? (int) $assignedYear[$label] : '–' ?></span><?php endif; ?>
          </label>
        <?php endforeach; ?>
      </div>
      <button type="submit" class="btn btn-primary btn-sm">Save class assignments for <?= (int) $selYear ?></button>
      <span class="form-note" style="margin-left:10px;">Tick the classes this teacher is class teacher of for <?= (int) $selYear ?>. A ticked class applies for all terms of the year and carries over until revoked here, reassigned, or the account is deactivated. Un-ticking revokes access.</span>
    </form>
  <?php else: ?>
    <p class="form-note">No classes have been defined yet. <a href="<?= url('/admin/attendance/classes.php') ?>" class="card-link">Add classes first</a>.</p>
  <?php endif; ?>

  <?php if ($assignments): ?>
    <?php $seenLabels = []; ?>
    <div style="margin-top:16px;border-top:1px solid var(--color-border);padding-top:12px;">
      <strong>Currently class teacher of (persists across terms/years):</strong>
      <ul style="margin:8px 0 0 18px;">
        <?php foreach ($assignments as $a): if (isset($seenLabels[$a['class_label']])) continue; $seenLabels[$a['class_label']] = 1; ?>
          <li style="margin-bottom:6px;">
            <?= e($a['class_label']) ?> <span class="badge badge-neutral" style="font-size:0.68rem;">since <?= isset($assignedYear[$a['class_label']]) ? (int) $assignedYear[$a['class_label']] : '–' ?></span>
            <form method="post" style="display:inline;" onsubmit="return confirm('Revoke class teacher access to &quot;<?= e($a['class_label']) ?>&quot;? This teacher will no longer edit this class register until reassigned.');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="revoke_class">
              <input type="hidden" name="teacher_id" value="<?= (int) $id ?>">
              <input type="hidden" name="class" value="<?= e($a['class_label']) ?>">
              <button type="submit" class="card-link" style="background:none;border:none;padding:0;cursor:pointer;color:var(--color-danger);">Revoke</button>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>
</div>

<div class="panel">
  <div class="panel-head"><h3>Roster &amp; transfers (Term <?= (int) $selTerm ?> <?= (int) $selYear ?>)</h3></div>
  <?php if (!$teacherClasses): ?>
    <p class="form-note" style="margin:0;">This teacher has no classes assigned yet. Tick classes above first — assignments last across term/year changes.</p>
  <?php else: ?>
    <form method="get" class="form-row" style="align-items:flex-end;gap:10px;flex-wrap:wrap;margin-bottom:14px;">
      <input type="hidden" name="id" value="<?= (int) $id ?>">
      <input type="hidden" name="term" value="<?= (int) $selTerm ?>">
      <input type="hidden" name="year" value="<?= (int) $selYear ?>">
      <div class="form-group" style="margin:0;"><label for="r-class">Class register</label>
        <select id="r-class" name="class" style="min-width:180px;" onchange="this.form.submit()">
          <?php foreach ($teacherClasses as $tc): ?>
            <option value="<?= e($tc) ?>" <?= $tc === $rosterClass ? 'selected' : '' ?>><?= e($tc) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </form>

    <div style="border-top:1px solid var(--color-border);padding-top:14px;">
      <strong>Add a student to <?= e($rosterClass) ?></strong>
      <form method="post" class="form-row" style="align-items:flex-end;gap:10px;flex-wrap:wrap;margin-top:8px;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_student">
        <input type="hidden" name="teacher_id" value="<?= (int) $id ?>">
        <input type="hidden" name="class" value="<?= e($rosterClass) ?>">
        <input type="hidden" name="term" value="<?= (int) $selTerm ?>">
        <input type="hidden" name="year" value="<?= (int) $selYear ?>">
        <div class="form-group" style="margin:0;"><label>Full name</label><input name="full_name" type="text" maxlength="120" required></div>
        <div class="form-group" style="margin:0;"><label>Adm no</label><input name="admission_no" maxlength="40"></div>
        <div class="form-group" style="margin:0;"><label>UPI</label><input name="upi" maxlength="40"></div>
        <div class="form-group" style="margin:0;"><label>Gender</label><select name="gender"><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option></select></div>
        <div class="form-group" style="margin:0;"><label>Enrolled on</label><input name="enrolled_on" type="date" value="<?= e(date('Y-m-d')) ?>"></div>
        <button type="submit" class="btn btn-primary btn-sm">Add</button>
      </form>
    </div>

    <div style="border-top:1px solid var(--color-border);margin-top:16px;padding-top:14px;">
      <strong>Active register in <?= e($rosterClass) ?> (<?= count($rosterStudents) ?>)</strong>
      <?php if ($rosterStudents): ?>
      <div class="table-wrap" style="margin-top:8px;border:none;">
        <table class="data-table compact keep-table">
          <thead><tr><th>Student</th><th>Adm no</th><th>UPI</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($rosterStudents as $s): ?>
            <tr>
              <td data-label="Student"><?= e($s['full_name']) ?></td>
              <td data-label="Adm no"><?= e($s['admission_no'] ?? '—') ?></td>
              <td data-label="UPI"><?= e($s['upi'] ?? '—') ?></td>
              <td data-label="Actions">
                <form method="post" class="form-row" style="align-items:center;gap:8px;flex-wrap:wrap;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="transfer_student">
                  <input type="hidden" name="teacher_id" value="<?= (int) $id ?>">
                  <input type="hidden" name="class" value="<?= e($rosterClass) ?>">
                  <input type="hidden" name="term" value="<?= (int) $selTerm ?>">
                  <input type="hidden" name="year" value="<?= (int) $selYear ?>">
                  <input type="hidden" name="enrollment_id" value="<?= (int) $s['id'] ?>">
                  <select name="target_class">
                    <?php foreach ($defined as $dc):
                        $dl = att_class_label((int) $dc['form'], $dc['stream']);
                        if ($dl === $rosterClass) continue; ?>
                      <option value="<?= e($dl) ?>"><?= e($dl) ?></option>
                    <?php endforeach; ?>
                    <option value="">Custom…</option>
                  </select>
                  <input type="text" name="target_class_custom" placeholder="e.g. Form 2 North" maxlength="80">
                  <input type="date" name="target_date" value="<?= e(date('Y-m-d')) ?>" title="Effective date">
                  <button type="submit" class="card-link" style="background:none;border:none;padding:0;cursor:pointer;">Move</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?>
        <p class="form-note" style="margin-top:8px;margin-bottom:0;">No active students in this class yet.</p>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>