<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/attendance.php';
require_once __DIR__ . '/../../includes/attendance_report.php';

$uid = (int) current_user()['id'];
$role = current_user()['role'] ?? '';
$isAdmin = att_is_admin();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$student = null;
try {
    $student = db_query('SELECT * FROM attendance_students WHERE id = ?', [$id])->fetch();
} catch (Throwable $e) {
    khs_log('attendance', 'Student load failed: ' . $e->getMessage());
}
if (!$student) {
    flash_set('error', 'Student not found.');
    redirect('/admin/attendance/students.php');
}

$enrollments = att_student_history_rows($id);

// Permission: admin, or a teacher who manages at least one of the student's classes.
$canEdit = $isAdmin;
if (!$canEdit) {
    foreach ($enrollments as $e) {
        if (att_can_manage_students($uid, $e['class_label'], (int) $e['term'], (int) $e['year'])) {
            $canEdit = true;
            break;
        }
    }
}
if (!$canEdit) {
    flash_set('error', 'You do not have permission to view this student.');
    redirect('/admin/attendance/index.php');
}

$errors = [];
$ok = '';
$editing = isset($_GET['edit']) && $_GET['edit'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? 'save';
    if ($action === 'save') {
        $name = trim((string) ($_POST['full_name'] ?? ''));
        $admission = trim((string) ($_POST['admission_no'] ?? '')) ?: null;
        $upi = trim((string) ($_POST['upi'] ?? '')) ?: null;
        $gender = in_array($_POST['gender'] ?? '', ['male', 'female', 'other'], true) ? $_POST['gender'] : 'other';
        $dob = (string) ($_POST['date_of_birth'] ?? '');
        if ($name === '') {
            $errors[] = 'Student name is required.';
        } else {
            // admission_no uniqueness check
            if ($admission !== null) {
                $dup = db_query('SELECT id FROM attendance_students WHERE admission_no = ? AND id <> ? LIMIT 1', [$admission, $id])->fetch();
                if ($dup) { $errors[] = 'That admission number is already used by another student.'; }
            }
            if (!$errors) {
                db_query(
                    'UPDATE attendance_students SET full_name = ?, admission_no = ?, upi = ?, gender = ?, date_of_birth = ?, updated_at = NOW() WHERE id = ?',
                    [$name, $admission, $upi, $gender, $dob !== '' ? $dob : null, $id]
                );
                audit('update', 'attendance_student', $id, 'Updated student details: ' . $name);
                $ok = 'Student details saved.';
                $editing = false;
                $student = db_query('SELECT * FROM attendance_students WHERE id = ?', [$id])->fetch();
            }
        }
    } elseif ($action === 'guardian_save') {
        $gid = (int) ($_POST['guardian_id'] ?? 0);
        $gName = trim((string) ($_POST['g_full_name'] ?? ''));
        $gRel = trim((string) ($_POST['g_relationship'] ?? 'Parent'));
        $gPhone = trim((string) ($_POST['g_phone'] ?? ''));
        $gEmail = trim((string) ($_POST['g_email'] ?? ''));
        $primary = isset($_POST['g_is_primary']) ? 1 : 0;
        if ($gName === '') { $errors[] = 'Enter the guardian\'s full name.'; }
        elseif ($gEmail === '' || !filter_var($gEmail, FILTER_VALIDATE_EMAIL)) { $errors[] = 'A valid guardian email is required so the parent can activate their account.'; }
        if (!$errors) {
            if ($primary) {
                db_query('UPDATE student_guardians SET is_primary = 0 WHERE student_id = ?', [$id]);
            }
            if ($gid > 0) {
                $row = db_query('SELECT * FROM student_guardians WHERE id = ? AND student_id = ? LIMIT 1', [$gid, $id])->fetch();
                if (!$row) { $errors[] = 'Guardian not found.'; }
                else {
                    db_query(
                        'UPDATE student_guardians SET full_name = ?, relationship = ?, phone = ?, email = ?, is_primary = ? WHERE id = ?',
                        [mb_substr($gName, 0, 120), mb_substr($gRel !== '' ? $gRel : 'Guardian', 0, 40), $gPhone !== '' ? mb_substr($gPhone, 0, 30) : null, mb_substr($gEmail, 0, 150), $primary, $gid]
                    );
                    audit('update', 'student_guardian', $gid, 'Updated guardian ' . $gName . ' for student #' . $id);
                    $ok = 'Guardian contact updated.';
                }
            } else {
                db_query(
                    'INSERT INTO student_guardians (student_id, full_name, relationship, phone, email, is_primary) VALUES (?, ?, ?, ?, ?, ?)',
                    [$id, mb_substr($gName, 0, 120), mb_substr($gRel !== '' ? $gRel : 'Guardian', 0, 40), $gPhone !== '' ? mb_substr($gPhone, 0, 30) : null, mb_substr($gEmail, 0, 150), $primary]
                );
                $gid = (int) db()->lastInsertId();
                audit('create', 'student_guardian', $gid, 'Added guardian ' . $gName . ' for student #' . $id);
                $ok = 'Guardian contact added.';
            }
        }
    } elseif ($action === 'guardian_delete') {
        $gid = (int) ($_POST['guardian_id'] ?? 0);
        $row = db_query('SELECT * FROM student_guardians WHERE id = ? AND student_id = ? LIMIT 1', [$gid, $id])->fetch();
        if ($row) {
            db_query('DELETE FROM student_guardians WHERE id = ?', [$gid]);
            audit('delete', 'student_guardian', $gid, 'Removed guardian ' . $row['full_name'] . ' for student #' . $id);
            $ok = 'Guardian contact removed.';
        } else {
            $errors[] = 'Guardian not found.';
        }
    }
}

$guardians = [];
try {
    $guardians = db_query('SELECT * FROM student_guardians WHERE student_id = ? ORDER BY is_primary DESC, full_name', [$id])->fetchAll();
} catch (Throwable $e) {
    khs_log('attendance', 'Guardian load failed: ' . $e->getMessage());
}

$histByYear = [];
foreach ($enrollments as $row) { $histByYear[(int) $row['year']][] = $row; }
krsort($histByYear);

$back = url('/admin/attendance/students.php');
if (!empty($_GET['class'])) { $back .= '?class=' . urlencode($_GET['class']) . '&term=' . (int) ($_GET['term'] ?? 0) . '&year=' . (int) ($_GET['year'] ?? 0); }

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel-head" style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
  <h3 style="margin:0;"><?= e($student['full_name']) ?></h3>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <?php if ($canEdit && !$editing): ?>
      <a href="<?= e(url('/admin/attendance/student.php') . '?id=' . $id . '&edit=1' . (!empty($_GET['class']) ? '&class=' . urlencode($_GET['class']) . '&term=' . (int) $_GET['term'] . '&year=' . (int) $_GET['year'] : '')) ?>" class="btn btn-primary btn-sm">Edit details</a>
    <?php endif; ?>
    <a href="<?= e($back) ?>" class="btn btn-ghost btn-sm">&larr; Back</a>
  </div>
</div>

<?= khs_alerts($errors) ?>
<?php if ($ok !== ''): ?><div class="alert show alert-success" role="status"><?= e($ok) ?></div><?php endif; ?>

<div class="panel">
  <div class="panel-head"><h3>Student details</h3></div>
  <?php if ($editing): ?>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= $id ?>">
      <div class="form-row">
        <div class="form-group"><label for="s-name">Full name</label><input id="s-name" name="full_name" type="text" maxlength="120" value="<?= e($student['full_name']) ?>" required></div>
        <div class="form-group"><label for="s-adm">Admission no.</label><input id="s-adm" name="admission_no" type="text" maxlength="40" value="<?= e($student['admission_no'] ?? '') ?>"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label for="s-upi">UPI</label><input id="s-upi" name="upi" type="text" maxlength="40" value="<?= e($student['upi'] ?? '') ?>"></div>
        <div class="form-group"><label for="s-gender">Gender</label>
          <select id="s-gender" name="gender">
            <?php foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $v => $lbl): ?>
              <option value="<?= $v ?>" <?= ($student['gender'] ?? 'other') === $v ? 'selected' : '' ?>><?= $lbl ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group"><label for="s-dob">Date of birth</label><input id="s-dob" name="date_of_birth" type="date" value="<?= e($student['date_of_birth'] ?? '') ?>"></div>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <button type="submit" class="btn btn-primary">Save changes</button>
        <a class="btn btn-ghost" href="<?= e(url('/admin/attendance/student.php') . '?id=' . $id . (!empty($_GET['class']) ? '&class=' . urlencode($_GET['class']) . '&term=' . (int) $_GET['term'] . '&year=' . (int) $_GET['year'] : '')) ?>">Cancel</a>
      </div>
    </form>
  <?php else: ?>
    <div class="form-row" style="gap:18px;align-items:center;flex-wrap:wrap;">
      <div><span class="badge badge-neutral">Admission no.</span> <strong><?= e($student['admission_no'] ?: '—') ?></strong></div>
      <div><span class="badge badge-neutral">UPI</span> <?= e($student['upi'] ?: '—') ?></div>
      <div><span class="badge badge-neutral">Gender</span> <?= e(ucfirst((string) $student['gender'])) ?></div>
      <?php if ($student['date_of_birth']): ?><div><span class="badge badge-neutral">D.O.B</span> <?= e(date('d M Y', strtotime($student['date_of_birth']))) ?></div><?php endif; ?>
      <div><span class="badge badge-neutral">Added</span> <?= e(format_date($student['created_at'], 'd M Y')) ?></div>
    </div>
  <?php endif; ?>
</div>

<div class="panel">
  <div class="panel-head"><h3>Enrollment history</h3><span class="form-note"><?= count($enrollments) ?> record<?= count($enrollments) === 1 ? '' : 's' ?></span></div>
  <?php if (!$enrollments): ?>
    <p class="form-note" style="margin:0;">No enrollment records yet.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table responsive-cards">
        <thead><tr><th>Year</th><th>Term</th><th>Class</th><th>Stream</th><th>Status</th><th>Enrolled on</th><th>Left on</th><th>Reason</th></tr></thead>
        <tbody>
        <?php foreach ($enrollments as $e): ?>
          <tr>
            <td data-label="Year"><?= (int) $e['year'] ?></td>
            <td data-label="Term">Term <?= (int) $e['term'] ?></td>
            <td data-label="Class"><?= e($e['class_label']) ?></td>
            <td data-label="Stream"><?= e($e['stream'] ?: '—') ?></td>
            <td data-label="Status"><span class="badge badge-<?= $e['status'] === 'active' ? 'success' : 'neutral' ?>"><?= e($e['status']) ?></span></td>
            <td data-label="Enrolled on"><?= e(format_date($e['enrolled_on'])) ?></td>
            <td data-label="Left on"><?= $e['left_on'] ? e(format_date($e['left_on'])) : '—' ?></td>
            <td data-label="Reason"><?= e($e['leave_reason'] ?? '—') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="panel">
  <div class="panel-head"><h3>Guardian contacts</h3><a class="card-link" href="<?= url('/admin/calendar/guardians.php') ?>?student_id=<?= $id ?>">Open full guardian manager &rarr;</a></div>
  <?php if (!$guardians): ?>
    <p class="form-note" style="margin:0 0 12px 0;">No guardian contacts recorded. Add one so the parent can activate their portal account.</p>
  <?php else: ?>
    <div class="table-wrap" style="margin-bottom:16px;">
      <table class="data-table responsive-cards">
        <thead><tr><th>Name</th><th>Relationship</th><th>Phone</th><th>Email</th><th>Primary</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($guardians as $g): ?>
          <tr>
            <td data-label="Name"><?= e($g['full_name']) ?></td>
            <td data-label="Relationship"><?= e($g['relationship']) ?></td>
            <td data-label="Phone"><?= e($g['phone'] ?: '—') ?></td>
            <td data-label="Email"><?= e($g['email'] ?: '—') ?></td>
            <td data-label="Primary"><?= !empty($g['is_primary']) ? '<span class="badge badge-success">Primary</span>' : '—' ?></td>
            <td style="white-space:nowrap;">
              <button type="button" class="card-link" style="background:none;border:none;padding:0;font:inherit;cursor:pointer;"
                      onclick="document.getElementById('g-edit-<?= (int) $g['id'] ?>').style.display='block';">Edit</button>
              <form method="post" style="display:inline;" onsubmit="return confirm('Remove this guardian contact?');">
                <?= csrf_field() ?><input type="hidden" name="action" value="guardian_delete"><input type="hidden" name="guardian_id" value="<?= (int) $g['id'] ?>">
                <button type="submit" class="card-link" style="background:none;border:none;padding:0;font:inherit;cursor:pointer;">Remove</button>
              </form>
            </td>
          </tr>
          <tr id="g-edit-<?= (int) $g['id'] ?>" style="display:none;">
            <td colspan="6" style="padding:0;">
              <form method="post" class="form-row" style="align-items:flex-end;gap:10px;flex-wrap:wrap;padding:12px;background:var(--color-surface-alt);">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="guardian_save">
                <input type="hidden" name="guardian_id" value="<?= (int) $g['id'] ?>">
                <div class="form-group" style="margin:0;"><label>Name</label><input name="g_full_name" type="text" maxlength="120" value="<?= e($g['full_name']) ?>" required></div>
                <div class="form-group" style="margin:0;"><label>Relationship</label><input name="g_relationship" type="text" maxlength="40" value="<?= e($g['relationship']) ?>"></div>
                <div class="form-group" style="margin:0;"><label>Phone</label><input name="g_phone" type="tel" maxlength="30" value="<?= e($g['phone'] ?? '') ?>"></div>
                <div class="form-group" style="margin:0;"><label>Email</label><input name="g_email" type="email" maxlength="150" value="<?= e($g['email'] ?? '') ?>" required></div>
                <div class="form-group" style="margin:0;display:flex;align-items:flex-end;"><label style="display:flex;gap:6px;align-items:center;margin:0;"><input type="checkbox" name="g_is_primary" value="1" <?= !empty($g['is_primary']) ? 'checked' : '' ?>> Primary</label></div>
                <button type="submit" class="btn btn-primary btn-sm">Save</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <h4 style="margin-top:0;"><?= empty($guardians) ? 'Add a guardian' : 'Add another guardian' ?></h4>
  <form method="post" class="form-row" style="align-items:flex-end;gap:10px;flex-wrap:wrap;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="guardian_save">
    <input type="hidden" name="guardian_id" value="0">
    <div class="form-group" style="margin:0;"><label for="g-name2">Full name</label><input id="g-name2" name="g_full_name" type="text" maxlength="120" required></div>
    <div class="form-group" style="margin:0;"><label for="g-rel2">Relationship</label><input id="g-rel2" name="g_relationship" type="text" maxlength="40" value="Parent"></div>
    <div class="form-group" style="margin:0;"><label for="g-phone2">Phone</label><input id="g-phone2" name="g_phone" type="tel" maxlength="30"></div>
    <div class="form-group" style="margin:0;"><label for="g-email2">Email (required)</label><input id="g-email2" name="g_email" type="email" maxlength="150" required></div>
    <div class="form-group" style="margin:0;display:flex;align-items:flex-end;"><label style="display:flex;gap:6px;align-items:center;margin:0;"><input type="checkbox" name="g_is_primary" value="1" <?= empty($guardians) ? 'checked' : '' ?>> Primary</label></div>
    <button type="submit" class="btn btn-primary btn-sm">Add guardian</button>
  </form>
</div>

<div class="panel">
  <div class="panel-head"><h3>Attendance by academic year</h3></div>
  <?php if (!$histByYear): ?>
    <p class="form-note" style="margin:0;">No enrollment history yet.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table compact responsive-cards">
        <thead><tr><th>Academic year</th><th>Marked</th><th>Present</th><th>Absent</th><th>Late</th><th>Left early</th><th>Excused</th><th>Rate</th></tr></thead>
        <tbody>
        <?php foreach ($histByYear as $yearNo => $rows): $stats = att_student_year_stats($id, $yearNo); ?>
          <tr>
            <td data-label="Year"><?= (int) $yearNo ?></td>
            <td data-label="Marked"><?= $stats['marked'] ?></td>
            <td data-label="Present"><?= $stats['present'] ?></td>
            <td data-label="Absent"><?= $stats['absent'] ?></td>
            <td data-label="Late"><?= $stats['late'] ?></td>
            <td data-label="Left early"><?= $stats['left_early'] ?></td>
            <td data-label="Excused"><?= $stats['excused'] ?></td>
            <td data-label="Rate"><?= $stats['marked'] > 0 ? $stats['pct'] . '%' : '—' ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>