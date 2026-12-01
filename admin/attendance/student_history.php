<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/attendance.php';
require_once __DIR__ . '/../../includes/attendance_report.php';
require_role(['teacher', 'academic_manager']);

$pageTitle = 'Student Academic History';
$activeSidebar = 'attStudents';

$uid = (int) current_user()['id'];
$id = (int) ($_GET['id'] ?? 0);
$student = db_query('SELECT * FROM attendance_students WHERE id = ?', [$id])->fetch();
if (!$student) {
    flash_set('error', 'Student not found.');
    redirect('/admin/attendance/students.php');
}

$term = (int) ($_GET['term'] ?? att_current_term()['term']);
$year = (int) ($_GET['year'] ?? att_current_term()['year']);
$class = clean($_GET['class'] ?? '');

// Teachers may only open history from a class they manage; admins may view any student.
$fromMyRoster = $class !== '' && att_can_manage_students($uid, $class, $term, $year);
if (!$fromMyRoster && !att_is_admin()) {
    flash_set('error', 'Only the class teacher or an administrator can view this student’s history.');
    redirect($class !== '' ? '/admin/attendance/students.php?class=' . urlencode($class) . '&term=' . $term . '&year=' . $year : '/admin/attendance/students.php');
}

$history = att_student_history_rows($id);
$back = url('/admin/attendance/students.php');
if ($class !== '') $back .= '?class=' . urlencode($class) . '&term=' . $term . '&year=' . $year;

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel-head" style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
  <h3 style="margin:0;"><?= e($student['full_name']) ?></h3>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <a href="<?= url('/admin/attendance/student.php') ?>?id=<?= (int) $student['id'] ?><?= $class !== '' ? '&class=' . urlencode($class) . '&term=' . $term . '&year=' . $year : '' ?>" class="btn btn-primary btn-sm">Edit details</a>
    <a href="<?= e($back) ?>" class="btn btn-ghost btn-sm">&larr; Back to roster</a>
  </div>
</div>

<div class="panel">
  <div class="form-row" style="gap:18px;align-items:center;flex-wrap:wrap;">
    <div><span class="badge badge-neutral">Adm no</span> <strong><?= e($student['admission_no'] ?? '—') ?></strong></div>
    <div><span class="badge badge-neutral">UPI</span> <?= e($student['upi'] ?? '—') ?></div>
    <div><span class="badge badge-neutral">Gender</span> <?= e(ucfirst((string) $student['gender'])) ?></div>
    <?php if ($student['date_of_birth']): ?><div><span class="badge badge-neutral">D.O.B</span> <?= e(date('d M Y', strtotime($student['date_of_birth']))) ?></div><?php endif; ?>
  </div>
  <p class="form-note" style="margin-top:10px;">One row per enrollment. Enrollments are never overwritten — promotion creates a new row and preserves the old one.</p>
</div>

<div class="panel">
  <div class="panel-head"><h3>Academic History</h3></div>
  <?php if (!$history): ?>
    <p class="form-note" style="margin:0;">This student has no enrollment records yet.</p>
  <?php else: ?>
    <?php
      $shownYears = [];
      $histByYear = [];
      foreach ($history as $row) $histByYear[(int) $row['year']][] = $row;
      krsort($histByYear);
    ?>
    <table class="data-table compact keep-table">
      <thead><tr>
        <th>Academic year</th><th>Class</th><th>Stream</th><th>Class teacher</th>
        <th>Attendance</th><th>Status</th><th>Period</th>
      </tr></thead>
      <tbody>
      <?php foreach ($histByYear as $yearNo => $rows): $stats = att_student_year_stats($id, $yearNo); ?>
        <?php foreach ($rows as $i => $row): ?>
          <tr>
            <td data-label="Year"><?= (int) $yearNo ?></td>
            <td data-label="Class"><?= e(att_forms()[(int) $row['form']] ?? ('Form ' . $row['form'])) ?></td>
            <td data-label="Stream"><?= e($row['stream'] ?: '—') ?></td>
            <td data-label="Teacher"><?= e($row['teacher_name'] ?: '—') ?></td>
            <td data-label="Attendance">
              <?php if ($i === 0): ?>
                <?= $stats['marked'] > 0 ? ($stats['pct'] . '% (' . $stats['present'] + $stats['excused'] . '/' . $stats['marked'] . ' marked)') : 'No records' ?>
              <?php else: ?>—<?php endif; ?>
            </td>
            <td data-label="Status"><?= e(att_status_label($row['status'])) ?></td>
            <td data-label="Period"><?= e(date('d M Y', strtotime($row['enrolled_on']))) ?><?= $row['left_on'] ? ' → ' . e(date('d M Y', strtotime($row['left_on']))) : '' ?><?= $row['leave_reason'] ? ' — ' . e($row['leave_reason']) : '' ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php if ($history): ?>
<div class="panel">
  <div class="panel-head"><h3>Attendance by academic year</h3></div>
  <table class="data-table compact keep-table">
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

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>