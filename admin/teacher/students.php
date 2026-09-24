<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/attendance.php';
require_role(['teacher']);

$pageTitle = 'My Students';
$activeSidebar = 'teacherStudents';
$uid = (int) current_user()['id'];
$errors = [];
$ok = '';

$term = (int) ($_GET['term'] ?? $_POST['term'] ?? att_current_term()['term']);
$year = (int) ($_GET['year'] ?? $_POST['year'] ?? att_current_term()['year']);
if ($term < 1 || $term > 3) $term = att_current_term()['term'];
if ($year < 2020 || $year > 2100) $year = (int) date('Y');

$classes = att_classes_for_term($uid, $term, $year);
$selected = $_GET['class'] ?? ($classes[0] ?? '');
if (!in_array($selected, $classes, true)) $selected = $classes[0] ?? '';

$action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $selClass = clean($_POST['class'] ?? $selected);
    $pTerm = (int) ($_POST['term'] ?? $term);
    $pYear = (int) ($_POST['year'] ?? $year);
    if ($pTerm < 1 || $pTerm > 3) { $pTerm = $term; }
    if ($pYear < 2020 || $pYear > 2100) { $pYear = $year; }

    if (!att_can_manage_students($uid, $selClass, $pTerm, $pYear)) {
        $errors[] = 'Only the class teacher or an administrator can manage this roster.';
    } else {
        try {
            if ($action === 'transfer') {
                $enrollId = (int) ($_POST['enrollment_id'] ?? 0);
                $targetClass = clean($_POST['target_class'] ?? '');
                if ($targetClass === '') $targetClass = clean($_POST['target_class_custom'] ?? '');
                $targetTerm = (int) ($_POST['target_term'] ?? $pTerm);
                $targetYear = (int) ($_POST['target_year'] ?? $pYear);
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
            } elseif ($action === 'softdelete') {
                $enrollId = (int) ($_POST['enrollment_id'] ?? 0);
                $reason = trim((string) $_POST['leave_reason']);
                $status = $_POST['remove_status'] ?? 'withdrawn';
                if (!in_array($status, ['withdrawn', 'transferred', 'expelled'], true)) { $status = 'withdrawn'; }
                if ($reason === '') { $errors[] = 'A reason is required when removing a student.'; }
                else {
                    $row = db_query('SELECT * FROM attendance_enrollments WHERE id = ?', [$enrollId])->fetch();
                    if ($row && $row['class_label'] === $selClass && (int) $row['term'] === $pTerm && (int) $row['year'] === $pYear) {
                        db_query(
                            'UPDATE attendance_enrollments SET status = ?, left_on = ?, leave_reason = ? WHERE id = ?',
                            [$status, date('Y-m-d'), mb_substr($reason, 0, 200), $enrollId]
                        );
                        audit('update', 'attendance_enrollment', $enrollId, 'Removed ' . $row['student_id'] . ' from ' . $selClass . ' (' . $status . '): ' . $reason);
                        $ok = 'Student removed from ' . $selClass . ' with status &quot;' . $status . '&quot;. History is preserved.';
                    } else { $errors[] = 'Enrollment not found.'; }
                }
            } else {
                $errors[] = 'Invalid action.';
            }
        } catch (Throwable $e) {
            khs_log('attendance', 'My Students action failed: ' . $e->getMessage());
            $errors[] = 'Could not complete that action. The error has been logged.';
        }
    }
}

$counts = [];
foreach ($classes as $cl) {
    $counts[$cl] = count(att_active_enrollments($cl, $term, $year));
}
$students = $selected !== '' ? att_active_enrollments($selected, $term, $year) : [];
$selectedSince = $selected !== '' ? att_class_teacher_assignment_year($uid, $selected) : null;
$manageOk = $selected !== '' && att_can_manage_students($uid, $selected, $term, $year);

$historyMap = [];
$classesList = [];
if ($selected !== '' && $manageOk) {
    try {
        $allEnrollments = db_query(
            'SELECT e.*, s.full_name FROM attendance_enrollments e JOIN attendance_students s ON s.id = e.student_id
             WHERE e.student_id IN (SELECT student_id FROM attendance_enrollments WHERE class_label = ? AND term = ? AND year = ?)
             ORDER BY s.full_name, e.year DESC, e.term DESC',
            [$selected, $term, $year]
        )->fetchAll();
        foreach ($allEnrollments as $row) $historyMap[(int) $row['student_id']][] = $row;
        $classesList = att_classes_for_term($uid, $term, $year);
    } catch (Throwable $e) {
        khs_log('attendance', 'My Students history load failed: ' . $e->getMessage());
    }
}

$termLabel = [1 => 'Term 1', 2 => 'Term 2', 3 => 'Term 3'];
$urlReg = url('/admin/attendance/index.php');
$urlRoster = url('/admin/attendance/students.php');
$urlHistory = url('/admin/attendance/student_history');

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>My students</h3>
    <div style="display:flex;gap:8px;">
      <a href="<?= url('/admin/teacher/index.php') ?>" class="btn btn-ghost btn-sm">&larr; My Dashboard</a>
    </div>
  </div>
</div>

<?php foreach ($errors as $err): ?><?= khs_alert('error', $err) ?><?php endforeach; ?>
<?php if ($ok !== ''): ?><div class="alert show"><?= $ok ?></div><?php endif; ?>

<div class="panel">
  <div class="panel-head"><h3><?= e($termLabel[$term] ?? ('Term ' . $term)) ?> <?= (int) $year ?></h3></div>
  <form method="get" class="filter-inline">
    <div class="form-group"><label for="mn-term">Term</label>
      <select id="mn-term" name="term"><?php foreach ([1, 2, 3] as $tn): ?><option value="<?= $tn ?>" <?= $term === $tn ? 'selected' : '' ?>>Term <?= $tn ?></option><?php endforeach; ?></select>
    </div>
    <div class="form-group"><label for="mn-year">Year</label>
      <input id="mn-year" name="year" type="number" min="2020" max="2100" value="<?= (int) $year ?>">
    </div>
    <button type="submit" class="btn btn-ghost btn-sm">Show students</button>
  </form>

  <?php if (!$classes): ?>
    <p class="form-note" style="margin-top:14px;">No classes assigned for this term/year. An administrator assigns class-teacher duties or delegations — assignments carry over between terms.</p>
  <?php else: ?>
    <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:14px;">
      <?php foreach ($classes as $cl): ?>
        <a href="<?= url('/admin/teacher/students.php') ?>?term=<?= $term ?>&year=<?= $year ?>&class=<?= urlencode($cl) ?>"
           class="btn btn-sm <?= $cl === $selected ? 'btn-primary' : 'btn-ghost' ?>"
           style="font-size:0.78rem;padding:2px 10px;">
          <?= e($cl) ?> &middot; <?= (int) ($counts[$cl] ?? 0) ?>
        </a>
      <?php endforeach; ?>
    </div>

    <?php if ($selected === ''): ?>
      <p class="form-note" style="margin-top:14px;">No students are enrolled in your classes for <?= e($termLabel[$term] ?? ('Term ' . $term)) ?> <?= (int) $year ?> yet.</p>
    <?php else: ?>
      <div style="border-top:1px solid var(--color-border);margin-top:16px;padding-top:12px;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
          <h3 style="margin:0;"><?= e($selected) ?> <span class="badge badge-neutral"><?= count($students) ?> student<?= count($students) === 1 ? '' : 's' ?></span>
            <?php if ($selectedSince): ?><span class="badge badge-neutral" style="font-size:0.68rem;">class-teacher since <?= (int) $selectedSince ?></span><?php endif; ?>
          </h3>
          <div class="row-actions">
            <a href="<?= $urlRoster ?>?class=<?= urlencode($selected) ?>&term=<?= $term ?>&year=<?= $year ?>" class="card-link">Roster</a>
            <a href="<?= $urlReg ?>?class=<?= urlencode($selected) ?>&term=<?= $term ?>&year=<?= $year ?>&date=<?= e(date('Y-m-d')) ?>" class="card-link">Mark register</a>
          </div>
        </div>
        <?php if ($students): ?>
        <div class="table-wrap" style="margin-top:10px;border:none;">
          <table class="data-table compact keep-table">
            <thead><tr><th>#</th><th>Student</th><th>Adm no</th><th>UPI</th><th>Gender</th><th>Date of birth</th><th>Actions</th></tr></thead>
            <tbody>
            <?php $i = 0; foreach ($students as $s): $i++; ?>
              <tr>
                <td data-label="#"><?= $i ?></td>
                <td data-label="Student"><?= e($s['full_name']) ?></td>
                <td data-label="Adm no"><?= e($s['admission_no'] ?? '—') ?></td>
                <td data-label="UPI"><?= e($s['upi'] ?? '—') ?></td>
                <td data-label="Gender"><?= e(ucfirst($s['gender'] ?? '—')) ?></td>
                <td data-label="Date of birth"><?= $s['date_of_birth'] ? e(format_date($s['date_of_birth'])) : '—' ?></td>
                <td data-label="Actions">
                  <?php if ($manageOk): ?>
                    <button type="button" class="card-link" data-open-modal="modal-manage-<?= (int) $s['id'] ?>" style="background:none;border:none;padding:0;cursor:pointer;">Manage</button>
                    &middot;
                  <?php endif; ?>
                  <a class="card-link" href="<?= e($urlHistory . '?id=' . (int) $s['student_id'] . '&class=' . urlencode($selected) . '&term=' . $term . '&year=' . $year) ?>">History</a>

                  <?php if ($manageOk): ?>
                  <?= khs_modal_open('modal-manage-' . (int) $s['id'], 'Manage — ' . $s['full_name']) ?>
                  <div class="form-stack">
                    <div>
                      <label class="field-label" style="margin-bottom:4px;">History</label>
                      <div class="manage-hist">
                        <?php foreach ($historyMap[(int) $s['student_id']] ?? [] as $row): ?>
                          &bull; <?= e($row['class_label']) ?> — T<?= (int) $row['term'] ?> <?= (int) $row['year'] ?> (<?= e($row['status']) ?>)<br>
                        <?php endforeach; ?>
                        <a href="<?= e($urlHistory . '?id=' . (int) $s['student_id'] . '&class=' . urlencode($selected) . '&term=' . $term . '&year=' . $year) ?>" class="card-link">Full academic history &rarr;</a>
                      </div>
                    </div>
                    <form method="post" action="<?= url('/admin/teacher/students.php') ?>">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="transfer">
                      <input type="hidden" name="class" value="<?= e($selected) ?>"><input type="hidden" name="term" value="<?= $term ?>"><input type="hidden" name="year" value="<?= $year ?>">
                      <input type="hidden" name="enrollment_id" value="<?= (int) $s['id'] ?>">
                      <label class="field-label" style="margin-bottom:4px;">Move to class</label>
                      <select name="target_class" required style="width:100%;"><?php foreach ($classesList as $c): if ($c === $selected) continue; ?><option value="<?= e($c) ?>"><?= e($c) ?></option><?php endforeach; ?><option value="">Custom&hellip;</option></select>
                      <input type="text" name="target_class_custom" placeholder="Custom class" maxlength="80" value="" style="margin-top:6px;width:100%;">
                      <button type="submit" class="btn btn-ghost btn-sm" style="margin-top:8px;width:100%;">Move</button>
                    </form>
                    <form method="post" action="<?= url('/admin/teacher/students.php') ?>" onsubmit="return confirm('Remove this student from the active register? History is kept.');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="softdelete">
                      <input type="hidden" name="class" value="<?= e($selected) ?>"><input type="hidden" name="term" value="<?= $term ?>"><input type="hidden" name="year" value="<?= $year ?>">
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
        <?php else: ?>
          <p class="form-note" style="margin-top:8px;">No students enrolled in this class for this term.</p>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>