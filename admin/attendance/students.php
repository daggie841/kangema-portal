<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/attendance.php';
require_once __DIR__ . '/../../includes/attendance_report.php';
require_role(['teacher', 'academic_manager']);

$pageTitle = 'Class Roster';
$activeSidebar = 'attStudents';
$uid = (int) current_user()['id'];

$term = (int) ($_GET['term'] ?? $_POST['term'] ?? att_current_term()['term']);
$year = (int) ($_GET['year'] ?? $_POST['year'] ?? att_current_term()['year']);
$classes = att_classes_for_term($uid, $term, $year);
$class = $_GET['class'] ?? $_POST['class'] ?? ($classes[0] ?? '');
$errors = [];
$ok = '';

if ($class !== '') {
    if (!att_can_manage_students($uid, $class, $term, $year)) {
        flash_set('error', 'Only the class teacher or an administrator can manage this roster.');
        redirect('/admin/attendance/index.php');
    }
}

$action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $class = clean($_POST['class'] ?? $class);
    $term = (int) ($_POST['term'] ?? $term);
    $year = (int) ($_POST['year'] ?? $year);

    if (!in_array($class, att_classes_for_term($uid, $term, $year), true)) {
        $errors[] = 'Invalid class selected.';
    } elseif (!att_can_manage_students($uid, $class, $term, $year)) {
        $errors[] = 'Only the class teacher or an administrator can manage this roster.';
    }

    if (!$errors) {
        try {
            if ($action === 'add') {
                $name = trim((string) $_POST['full_name']);
                $admission = trim((string) $_POST['admission_no']) ?: null;
                $upi = trim((string) $_POST['upi']) ?: null;
                $gender = in_array($_POST['gender'] ?? '', ['male', 'female', 'other'], true) ? $_POST['gender'] : 'other';
                $dob = (string) ($_POST['date_of_birth'] ?? '');
                $enrolledOn = (string) ($_POST['enrolled_on'] ?? date('Y-m-d'));
                if ($name === '') { $errors[] = 'Student name is required.'; }
                else {
                    $parse = att_parse_class($class);
                    db_query(
                        'INSERT INTO attendance_students (full_name, admission_no, upi, gender, date_of_birth, created_by) VALUES (?, ?, ?, ?, ?, ?)',
                        [$name, $admission, $upi, $gender, $dob !== '' ? $dob : null, $uid]
                    );
                    $sid = (int) db()->lastInsertId();
                    db_query(
                        'INSERT INTO attendance_enrollments (student_id, class_label, form, stream, term, year, enrolled_on, status, created_by)
                         VALUES (?, ?, ?, ?, ?, ?, ?, "active", ?)',
                        [$sid, $class, $parse['form'] ?: 0, $parse['stream'], $term, $year, $enrolledOn, $uid]
                    );
                    audit('create', 'attendance_student', $sid, 'Added ' . $name . ' to ' . $class . ' T' . $term . ' ' . $year);
                    $ok = 'Student ' . $name . ' added to ' . $class . '.';
                }
            } elseif ($action === 'softdelete') {
                $enrollId = (int) ($_POST['enrollment_id'] ?? 0);
                $reason = trim((string) $_POST['leave_reason']);
                $status = $_POST['remove_status'] ?? 'withdrawn';
                if (!in_array($status, ['withdrawn', 'transferred', 'expelled'], true)) { $status = 'withdrawn'; }
                if ($reason === '') { $errors[] = 'A reason is required when removing a student.'; }
                else {
                    $row = db_query('SELECT * FROM attendance_enrollments WHERE id = ?', [$enrollId])->fetch();
                    if ($row && $row['class_label'] === $class && (int) $row['term'] === $term && (int) $row['year'] === $year) {
                        db_query(
                            'UPDATE attendance_enrollments SET status = ?, left_on = ?, leave_reason = ? WHERE id = ?',
                            [$status, date('Y-m-d'), mb_substr($reason, 0, 200), $enrollId]
                        );
                        audit('update', 'attendance_enrollment', $enrollId, 'Removed ' . $row['student_id'] . ' from ' . $class . ' (' . $status . '): ' . $reason);
                        $ok = 'Student removed from ' . $class . ' with status &quot;' . $status . '&quot;. History is preserved.';
                    } else { $errors[] = 'Enrollment not found.'; }
                }
            } elseif ($action === 'restore') {
                $enrollId = (int) ($_POST['enrollment_id'] ?? 0);
                $row = db_query('SELECT * FROM attendance_enrollments WHERE id = ?', [$enrollId])->fetch();
                if ($row && $row['class_label'] === $class && (int) $row['term'] === $term && (int) $row['year'] === $year) {
                    db_query('UPDATE attendance_enrollments SET status = "active", left_on = NULL, leave_reason = NULL WHERE id = ?', [$enrollId]);
                    audit('update', 'attendance_enrollment', $enrollId, 'Restored student ' . $row['student_id'] . ' to ' . $class);
                    $ok = 'Student restored to the active register.';
                } else { $errors[] = 'Enrollment not found.'; }
            } elseif ($action === 'transfer') {
                $enrollId = (int) ($_POST['enrollment_id'] ?? 0);
                $targetClass = clean($_POST['target_class'] ?? '');
                if ($targetClass === '') $targetClass = clean($_POST['target_class_custom'] ?? '');
                $targetTerm = (int) ($_POST['target_term'] ?? $term);
                $targetYear = (int) ($_POST['target_year'] ?? $year);
                $targetDate = (string) ($_POST['target_date'] ?? date('Y-m-d'));
                if ($targetClass === '') { $errors[] = 'A target class is required.'; }
                else {
                    $row = db_query('SELECT e.*, s.full_name FROM attendance_enrollments e JOIN attendance_students s ON s.id = e.student_id WHERE e.id = ?', [$enrollId])->fetch();
                    if ($row) {
                        $targetParse = att_parse_class($targetClass);
                        if (att_enrollment((int) $row['student_id'], $targetClass, $targetTerm, $targetYear)) {
                            $errors[] = 'That student already has an enrollment dated ' . $targetTerm . '/' . $targetYear . ' in ' . $targetClass . '.';
                        } else {
                            db_query(
                                'INSERT INTO attendance_enrollments (student_id, class_label, form, stream, term, year, enrolled_on, status, created_by)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, "active", ?)',
                                [(int) $row['student_id'], $targetClass, $targetParse['form'] ?: 0, $targetParse['stream'], $targetTerm, $targetYear, $targetDate, $uid]
                            );
                            db_query('UPDATE attendance_enrollments SET status = "transferred", left_on = ?, leave_reason = ? WHERE id = ?', [date('Y-m-d'), 'Moved to ' . $targetClass . ' T' . $targetTerm . ' ' . $targetYear, $enrollId]);
                            $newEnrollId = (int) db()->lastInsertId();
                            audit('create', 'attendance_enrollment', $newEnrollId, 'Moved ' . $row['full_name'] . ' to ' . $targetClass . ' T' . $targetTerm . ' ' . $targetYear);
                            $ok = $row['full_name'] . ' moved to ' . $targetClass . '. Old term history is untouched.';
                        }
                    } else { $errors[] = 'Enrollment not found.'; }
                }
            } elseif ($action === 'promote') {
                $targetForm = (int) ($_POST['target_form'] ?? 0);
                $targetStream = trim((string) ($_POST['target_stream'] ?? '')) ?: null;
                $targetTerm = (int) ($_POST['target_term'] ?? $term + 1);
                $targetYear = (int) ($_POST['target_year'] ?? $year);
                $targetDate = (string) ($_POST['target_date'] ?? date('Y-m-d'));
                if ($targetYear < $year) { $targetYear = $year; }
                if ($targetTerm > 3) { $targetYear++; $targetTerm = 1; }
                if ($targetForm < 1) { $errors[] = 'A valid target form is required.'; }
                elseif ($targetStream === 'all') {
                    $parse = att_parse_class($class);
                    $groups = db_query(
                        'SELECT DISTINCT class_label, form, stream FROM attendance_enrollments WHERE term = ? AND year = ? AND form = ? ORDER BY stream',
                        [$term, $year, $parse['form']]
                    )->fetchAll();
                    $moved = 0;
                    foreach ($groups as $g) {
                        $gTargetClass = att_class_label($targetForm, $g['stream'] ?: null);
                        $srcTeacherId = att_class_teacher_id($g['class_label'], $term, $year);
                        if ($srcTeacherId && !att_class_teacher_id($gTargetClass, $targetTerm, $targetYear)) {
                            db_query(
                                'INSERT INTO attendance_class_teachers (class_label, term, year, teacher_id, created_by) VALUES (?, ?, ?, ?, ?)',
                                [$gTargetClass, $targetTerm, $targetYear, $srcTeacherId, $uid]
                            );
                            audit('create', 'attendance_class_teacher', (int) db()->lastInsertId(), 'Carried class teacher of ' . $g['class_label'] . ' to ' . $gTargetClass . ' on promotion.');
                        }
                        foreach (att_active_enrollments($g['class_label'], $term, $year) as $s) {
                            if (att_enrollment((int) $s['student_id'], $gTargetClass, $targetTerm, $targetYear)) continue;
                            db_query(
                                'INSERT INTO attendance_enrollments (student_id, class_label, form, stream, term, year, enrolled_on, status, created_by)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, "active", ?)',
                                [(int) $s['student_id'], $gTargetClass, $targetForm, $g['stream'], $targetTerm, $targetYear, $targetDate, $uid]
                            );
                            $moved++;
                        }
                    }
                    audit('create', 'attendance_enrollment', $targetForm, 'Bulk promotion of all streams of ' . $class . ': ' . $moved . ' students to ' . (att_forms()[$targetForm] ?? 'next class') . ' T' . $targetTerm . ' ' . $targetYear);
                    $ok = 'Bulk promotion complete across all streams: ' . $moved . ' student(s) advanced to ' . (att_forms()[$targetForm] ?? 'next class') . ' (Term ' . $targetTerm . ' ' . $targetYear . '), each keeping their stream.';
                    if ($moved === 0) $ok .= ' No students were moved — either the Term ' . $term . ' ' . $year . ' roster for this class is empty, or every active student is already enrolled in the target class/term.';
                } else {
                    $targetClass = att_class_label($targetForm, $targetStream);
                    $srcTeacherId = att_class_teacher_id($class, $term, $year);
                    if ($srcTeacherId && !att_class_teacher_id($targetClass, $targetTerm, $targetYear)) {
                        db_query(
                            'INSERT INTO attendance_class_teachers (class_label, term, year, teacher_id, created_by) VALUES (?, ?, ?, ?, ?)',
                            [$targetClass, $targetTerm, $targetYear, $srcTeacherId, $uid]
                        );
                        audit('create', 'attendance_class_teacher', (int) db()->lastInsertId(), 'Carried class teacher of ' . $class . ' to ' . $targetClass . ' on promotion.');
                    }
                    $students = att_active_enrollments($class, $term, $year);
                    $moved = 0;
                    foreach ($students as $s) {
                        if (att_enrollment((int) $s['student_id'], $targetClass, $targetTerm, $targetYear)) continue;
                        db_query(
                            'INSERT INTO attendance_enrollments (student_id, class_label, form, stream, term, year, enrolled_on, status, created_by)
                             VALUES (?, ?, ?, ?, ?, ?, ?, "active", ?)',
                            [(int) $s['student_id'], $targetClass, $targetForm, $targetStream, $targetTerm, $targetYear, $targetDate, $uid]
                        );
                        $moved++;
                    }
                    audit('create', 'attendance_enrollment', $targetForm, 'Bulk promotion of ' . $class . ': ' . $moved . ' students to ' . $targetClass . ' T' . $targetTerm . ' ' . $targetYear);
                    $ok = 'Bulk promotion complete: ' . $moved . ' student(s) advanced to ' . $targetClass . ' (Term ' . $targetTerm . ' ' . $targetYear . ').';
                    if ($moved === 0) $ok .= ' No students were moved — either the Term ' . $term . ' ' . $year . ' roster for this class is empty, or every active student is already enrolled in the target class/term.';
                }
            } elseif ($action === 'csv') {
                $moved = att_import_csv($class, $term, $year, $uid);
                if (is_array($moved)) { $errors = $moved; } else { $ok = 'Roster import complete: ' . $moved . ' student(s) added.'; }
            }
        } catch (Throwable $e) {
            khs_log('attendance', 'Roster action failed: ' . $e->getMessage());
            $errors[] = 'Could not complete that action. The error has been logged.';
        }
    }
}

$active = [];
$removed = [];
$allEnrollments = [];
if ($class !== '') {
    $active = att_active_enrollments($class, $term, $year);
    $prevEnrollHint = null;
    if (count($active) === 0) {
        $prevTerm = $term > 1 ? $term - 1 : 3;
        $prevYear = $term > 1 ? $year : $year - 1;
        $prevCount = count(att_active_enrollments($class, $prevTerm, $prevYear));
        if ($prevCount > 0) {
            $prevEnrollHint = [
                'count' => $prevCount,
                'term' => $prevTerm,
                'year' => $prevYear,
                'url' => url('/admin/attendance/students') . '?class=' . urlencode($class) . '&term=' . $prevTerm . '&year=' . $prevYear,
            ];
        }
    }
    try {
        $removed = db_query(
            'SELECT e.*, s.full_name, s.admission_no FROM attendance_enrollments e JOIN attendance_students s ON s.id = e.student_id
             WHERE e.class_label = ? AND e.term = ? AND e.year = ? AND (e.status <> "active" OR e.left_on IS NOT NULL)
             ORDER BY e.left_on DESC',
            [$class, $term, $year]
        )->fetchAll();
        $parse = att_parse_class($class);
        $nextForm = att_next_form($parse['form']) ?? ($parse['form'] > 0 ? $parse['form'] : 1);
        $nextTerm = $term >= 3 ? 1 : $term + 1;
        $nextTermYear = $term >= 3 ? $year + 1 : $year;
        $nextTermRow = db_query('SELECT starts_on FROM attendance_terms WHERE term = ? AND year = ? ORDER BY is_active DESC, year DESC LIMIT 1', [$nextTerm, $nextTermYear])->fetch();
        $nextTermDate = $nextTermRow && !empty($nextTermRow['starts_on']) ? $nextTermRow['starts_on'] : date('Y-m-d');
        $allEnrollments = db_query(
            'SELECT e.*, s.full_name FROM attendance_enrollments e JOIN attendance_students s ON s.id = e.student_id
             WHERE e.student_id IN (SELECT student_id FROM attendance_enrollments WHERE class_label = ? AND term = ? AND year = ?)
             ORDER BY s.full_name, e.year DESC, e.term DESC',
            [$class, $term, $year]
        )->fetchAll();
    } catch (Throwable $e) {
        khs_log('attendance', 'Roster load failed: ' . $e->getMessage());
    }
    $historyMap = [];
    foreach ($allEnrollments as $row) $historyMap[(int) $row['student_id']][] = $row;
    $classesList = att_classes_for_term($uid, $term, $year);
    $streams = [];
    try {
        $streams = db_query(
            'SELECT stream FROM (
                 SELECT stream FROM attendance_classes WHERE stream IS NOT NULL AND stream <> ""
                 UNION
                 SELECT stream FROM attendance_enrollments WHERE stream IS NOT NULL AND stream <> "" AND term = ? AND year = ?
             ) t ORDER BY stream',
            [$term, $year]
        )->fetchAll();
    } catch (Throwable $e) {
        khs_log('attendance', 'Stream list load failed: ' . $e->getMessage());
    }
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>Class Roster — <?= e($class === '' ? 'No class' : $class) ?> (Term <?= $term ?> <?= $year ?>)</h3>
  </div>

  <form method="get" class="filter-bar" style="display:flex;align-items:flex-end;gap:8px;flex-wrap:nowrap;">
    <div class="form-group" style="margin:0;flex:0 1 auto;min-width:0;">
      <label for="att-class" style="display:block;font-size:0.68rem;text-transform:uppercase;letter-spacing:0.05em;color:var(--color-text-muted);margin-bottom:3px;font-weight:700;">Class</label>
      <select id="att-class" name="class" style="min-width:150px;font-size:0.85rem;padding:5px 9px;font-weight:600;">
        <?php foreach ($classes as $c): ?>
          <option value="<?= e($c) ?>" <?= $c === $class ? 'selected' : '' ?>><?= e($c) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group" style="margin:0;flex:0 1 auto;min-width:0;">
      <label for="att-term" style="display:block;font-size:0.68rem;text-transform:uppercase;letter-spacing:0.05em;color:var(--color-text-muted);margin-bottom:3px;font-weight:700;">Term</label>
      <select id="att-term" name="term" style="min-width:58px;font-size:0.85rem;padding:5px 9px;font-weight:600;"><?php foreach ([1, 2, 3] as $t): ?><option value="<?= $t ?>" <?= $t === $term ? 'selected' : '' ?>>T<?= $t ?></option><?php endforeach; ?></select>
    </div>
    <div class="form-group" style="margin:0;flex:0 1 auto;min-width:0;">
      <label for="att-year" style="display:block;font-size:0.68rem;text-transform:uppercase;letter-spacing:0.05em;color:var(--color-text-muted);margin-bottom:3px;font-weight:700;">Year</label>
      <select id="att-year" name="year" style="min-width:70px;font-size:0.85rem;padding:5px 9px;font-weight:600;"><?php for ($y = (int) date('Y'); $y >= (int) date('Y') - 4; $y--): ?><option value="<?= $y ?>" <?= $y === $year ? 'selected' : '' ?>><?= $y ?></option><?php endfor; ?></select>
    </div>
    <button type="submit" class="btn btn-ghost btn-sm" style="margin-bottom:1px;flex:0 0 auto;">View</button>
  </form>
</div>

<?php if ($class === ''): ?>
  <div class="panel"><p class="form-note" style="margin:0;">No class selected.</p></div>
<?php else: ?>
  <?php foreach ($errors as $err): ?><?= khs_alert('error', $err) ?><?php endforeach; ?>
  <?php if ($ok !== ''): ?><div class="alert show"><?= $ok ?></div><?php endif; ?>
  <?php if ($prevEnrollHint): ?>
    <div class="alert show alert-warning" style="margin-bottom:14px;">
      <strong>No enrollments for <?= e($class) ?> yet (Term <?= $term ?> <?= $year ?>).</strong>
      <?= (int) $prevEnrollHint['count'] ?> active student(s) are still enrolled in Term <?= (int) $prevEnrollHint['term'] ?> <?= (int) $prevEnrollHint['year'] ?>.
      <a href="<?= e($prevEnrollHint['url']) ?>" style="font-weight:600;text-decoration:underline;">Open the Term <?= (int) $prevEnrollHint['term'] ?> <?= (int) $prevEnrollHint['year'] ?> roster</a> to promote them with the Bulk Promotion panel below.
    </div>
  <?php endif; ?>

  <div class="panel">
    <div class="panel-head"><h3>Add Student</h3></div>
    <form method="post" class="form-row" style="align-items:flex-end;gap:10px;flex-wrap:wrap;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add">
      <input type="hidden" name="class" value="<?= e($class) ?>">
      <input type="hidden" name="term" value="<?= $term ?>">
      <input type="hidden" name="year" value="<?= $year ?>">
      <div class="form-group" style="margin:0;"><label for="s-name">Full name</label><input id="s-name" name="full_name" type="text" maxlength="120" required></div>
      <div class="form-group" style="margin:0;"><label for="s-adm">Admission no</label><input id="s-adm" name="admission_no" maxlength="40"></div>
      <div class="form-group" style="margin:0;"><label for="s-upi">UPI</label><input id="s-upi" name="upi" maxlength="40"></div>
      <div class="form-group" style="margin:0;"><label for="s-gender">Gender</label><select id="s-gender" name="gender"><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option></select></div>
      <div class="form-group" style="margin:0;"><label for="s-dob">D.O.B</label><input id="s-dob" name="date_of_birth" type="date"></div>
      <div class="form-group" style="margin:0;"><label for="s-enroll">Enrolled on</label><input id="s-enroll" name="enrolled_on" type="date" value="<?= e(date('Y-m-d')) ?>"></div>
      <button type="submit" class="btn btn-primary btn-sm">Add</button>
    </form>

    <details style="margin-top:14px;">
      <summary class="card-link" style="cursor:pointer;">Import a full roster from CSV (or spreadsheet)</summary>
      <form method="post" enctype="multipart/form-data" class="form-row" style="align-items:flex-end;gap:10px;flex-wrap:wrap;margin-top:10px;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="csv">
        <input type="hidden" name="class" value="<?= e($class) ?>">
        <input type="hidden" name="term" value="<?= $term ?>">
        <input type="hidden" name="year" value="<?= $year ?>">
        <div class="form-group" style="margin:0;">
          <label for="s-csv">CSV file (columns: name, admission_no, upi, gender, dob, enrolled_on)</label>
          <input id="s-csv" type="file" name="roster_csv" accept=".csv,text/csv">
        </div>
        <button type="submit" class="btn btn-ghost btn-sm">Import</button>
      </form>
    </details>
  </div>

  <div class="panel">
    <div class="panel-head">
      <h3>Active Register (<?= count($active) ?>)</h3>
      <a href="<?= url('/admin/attendance/index.php') ?>?class=<?= e($class) ?>&term=<?= $term ?>&year=<?= $year ?>" class="card-link">Open register</a>
    </div>
    <div class="table-wrap table-wrap-scroll">
      <table class="data-table keep-table compact">
        <thead><tr><th style="width:44px;">#</th><th>Student</th><th>Adm no</th><th>UPI</th><th style="width:90px;">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($active as $i => $s): ?>
          <tr>
            <td data-label="#"><?= $i + 1 ?></td>
            <td data-label="Student"><?= e($s['full_name']) ?></td>
            <td data-label="Adm no"><?= e($s['admission_no'] ?? '—') ?></td>
            <td data-label="UPI"><?= e($s['upi'] ?? '—') ?></td>
            <td data-label="Actions">
              <?php if (att_is_admin()): ?>
                <button type="button" class="card-link" data-open-modal="modal-manage-<?= (int) $s['id'] ?>" style="background:none;border:none;padding:0;cursor:pointer;">Manage</button>
                &middot;
              <?php endif; ?>
              <a class="card-link" href="<?= e(url('/admin/attendance/student_history') . '?id=' . (int) $s['id'] . '&class=' . urlencode($class) . '&term=' . $term . '&year=' . $year) ?>">History</a>

              <?php if (att_is_admin()): ?>
              <?= khs_modal_open('modal-manage-' . (int) $s['id'], 'Manage — ' . $s['full_name']) ?>
              <div class="form-stack">
                <div>
                  <label class="field-label" style="margin-bottom:4px;">History</label>
                  <div class="manage-hist">
                    <?php foreach ($historyMap[(int) $s['student_id']] ?? [] as $row): ?>
                      &bull; <?= e($row['class_label']) ?> — T<?= (int) $row['term'] ?> <?= (int) $row['year'] ?> (<?= e($row['status']) ?>)<br>
                    <?php endforeach; ?>
                    <a href="<?= e(url('/admin/attendance/student_history') . '?id=' . (int) $s['id'] . '&class=' . urlencode($class) . '&term=' . $term . '&year=' . $year) ?>" class="card-link">Full academic history &rarr;</a>
                  </div>
                </div>
                <form method="post" action="<?= url('/admin/attendance/students.php') ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="transfer">
                  <input type="hidden" name="class" value="<?= e($class) ?>"><input type="hidden" name="term" value="<?= $term ?>"><input type="hidden" name="year" value="<?= $year ?>">
                  <input type="hidden" name="enrollment_id" value="<?= (int) $s['id'] ?>">
                  <label class="field-label" style="margin-bottom:4px;">Move to class</label>
                  <select name="target_class" required style="width:100%;"><?php foreach ($classesList as $c): if ($c === $class) continue; ?><option value="<?= e($c) ?>"><?= e($c) ?></option><?php endforeach; ?><option value="">Custom&hellip;</option></select>
                  <input type="text" name="target_class_custom" placeholder="Custom class" maxlength="80" value="" style="margin-top:6px;width:100%;">
                  <button type="submit" class="btn btn-ghost btn-sm" style="margin-top:8px;width:100%;">Move</button>
                </form>
                <form method="post" action="<?= url('/admin/attendance/students.php') ?>" onsubmit="return confirm('Remove this student from the active register? History is kept.');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="softdelete">
                  <input type="hidden" name="class" value="<?= e($class) ?>"><input type="hidden" name="term" value="<?= $term ?>"><input type="hidden" name="year" value="<?= $year ?>">
                  <input type="hidden" name="enrollment_id" value="<?= (int) $s['id'] ?>">
                  <label class="field-label" style="margin-bottom:4px;">Remove from register</label>
                  <select name="remove_status" required style="width:100%;">
                    <option value="withdrawn">Withdrawn</option>
                    <option value="transferred">Transferred</option>
                    <option value="expelled">Expelled</option>
                  </select>
                  <input type="text" name="leave_reason" placeholder="Reason (required)" required maxlength="200" style="margin-top:6px;width:100%;">
                  <button type="submit" class="btn btn-danger btn-sm" style="margin-top:8px;width:100%;">Remove</button>
                </form>
              </div>
              <?= khs_modal_close() ?>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head"><h3>Bulk Promotion (whole class)</h3></div>
    <form method="post" class="form-row" style="align-items:flex-end;gap:10px;flex-wrap:wrap;"
          onsubmit="return confirm('Advance all active students to the next class and term? This creates a new enrollment for everyone — no history is overwritten.');">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="promote">
      <input type="hidden" name="class" value="<?= e($class) ?>"><input type="hidden" name="term" value="<?= $term ?>"><input type="hidden" name="year" value="<?= $year ?>">
      <div class="form-group" style="margin:0;"><label for="p-form">To form</label><select id="p-form" name="target_form"><?php foreach (att_forms() as $f => $lbl): ?><option value="<?= $f ?>" <?= $f === $nextForm ? 'selected' : '' ?>><?= $lbl ?></option><?php endforeach; ?></select></div>
      <div class="form-group" style="margin:0;"><label for="p-stream">Stream</label><select id="p-stream" name="target_stream"><option value="all" selected>All streams</option><?php foreach ($streams as $g): ?><option value="<?= e($g['stream']) ?>"><?= e($g['stream']) ?></option><?php endforeach; ?></select></div>
      <div class="form-group" style="margin:0;"><label for="p-term">To term</label><select id="p-term" name="target_term"><?php foreach ([1, 2, 3] as $t): ?><option value="<?= $t ?>" <?= $t === $nextTerm ? 'selected' : '' ?>>Term <?= $t ?></option><?php endforeach; ?></select></div>
      <div class="form-group" style="margin:0;"><label for="p-year">To year</label><select id="p-year" name="target_year"><?php for ($y = (int) date('Y') + 1; $y >= (int) date('Y') - 4; $y--): ?><option value="<?= $y ?>" <?= $y === $nextTermYear ? 'selected' : '' ?>><?= $y ?></option><?php endfor; ?></select></div>
      <div class="form-group" style="margin:0;"><label for="p-date">Effective date</label><input id="p-date" name="target_date" type="date" value="<?= e($nextTermDate) ?>"></div>
      <button type="submit" class="btn btn-primary btn-sm">Promote class</button>
      <span style="color:var(--muted);font-size:0.75rem;">Defaults: next class, next term — adjust if promoting mid-term.</span>
    </form>
  </div>

  <div class="panel">
    <div class="panel-head"><h3>Removed from Register (<?= count($removed) ?>)</h3></div>
    <?php if ($removed): ?>
      <div class="table-wrap table-wrap-scroll">
        <table class="data-table keep-table compact">
          <thead><tr><th>Student</th><th>Status</th><th>Left on</th><th>Reason</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($removed as $s): ?>
            <tr>
              <td data-label="Student"><?= e($s['full_name']) ?></td>
              <td data-label="Status"><span class="badge badge-neutral"><?= e($s['status']) ?></span></td>
              <td data-label="Left on"><?= $s['left_on'] ? e(format_date($s['left_on'])) : '—' ?></td>
              <td data-label="Reason"><?= e($s['leave_reason'] ?? '—') ?></td>
              <td data-label="Actions"><form method="post" action="<?= url('/admin/attendance/students.php') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="restore"><input type="hidden" name="class" value="<?= e($class) ?>"><input type="hidden" name="term" value="<?= $term ?>"><input type="hidden" name="year" value="<?= $year ?>"><input type="hidden" name="enrollment_id" value="<?= (int) $s['id'] ?>"><button type="submit" class="card-link" style="background:none;border:none;padding:0;cursor:pointer;">Restore</button></form></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="form-note" style="margin:0;">No students have been removed this term.</p>
    <?php endif; ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>