<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/attendance.php';
require_once __DIR__ . '/../../includes/attendance_report.php';
require_role(['teacher', 'academic_manager']);

$pageTitle = 'Weekly Attendance Grid';
$activeSidebar = 'attWeekly';
$uid = (int) current_user()['id'];

$term = (int) ($_GET['term'] ?? att_current_term()['term']);
$year = (int) ($_GET['year'] ?? att_current_term()['year']);
$classes = att_classes_for_term($uid, $term, $year);
$class = $_GET['class'] ?? ($classes[0] ?? '');
$weekMonday = $_GET['week'] ?? date('Y-m-d', strtotime('monday this week'));

if (strtotime($weekMonday) === false) { $weekMonday = date('Y-m-d'); }
$weekMonday = date('Y-m-d', strtotime($weekMonday));

if ($class !== '' && !in_array($class, $classes, true)) {
    flash_set('error', 'You do not have access to that class register.');
    redirect('/admin/attendance/weekly.php');
}

$grid = ['days' => [], 'rows' => []];
if ($class !== '') {
    if (!att_can_mark($uid, $class, $term, $year)) {
        flash_set('error', 'You are not authorised to view this class register.');
        redirect('/admin/attendance/weekly.php');
    }
    $grid = att_week_grid($class, $term, $year, $weekMonday);
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>Weekly Grid — <?= e($class === '' ? 'No class' : $class) ?> (Term <?= $term ?> <?= $year ?>)</h3>
    <a href="<?= url('/admin/attendance/index.php') ?>?class=<?= e($class) ?>&term=<?= $term ?>&year=<?= $year ?>" class="btn btn-ghost btn-sm">Daily Register</a>
  </div>

  <form method="get" class="form-row" style="align-items:flex-end;gap:10px;flex-wrap:wrap;">
    <div class="form-group" style="margin:0;">
      <label for="att-class">Class</label>
      <select id="att-class" name="class" style="min-width:160px;">
        <?php foreach ($classes as $c): ?>
          <option value="<?= e($c) ?>" <?= $c === $class ? 'selected' : '' ?>><?= e($c) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group" style="margin:0;">
      <label for="att-term">Term</label>
      <select id="att-term" name="term">
        <?php foreach ([1, 2, 3] as $t): ?>
          <option value="<?= $t ?>" <?= $t === $term ? 'selected' : '' ?>>Term <?= $t ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group" style="margin:0;">
      <label for="att-year">Year</label>
      <select id="att-year" name="year">
        <?php for ($y = (int) date('Y'); $y >= (int) date('Y') - 4; $y--): ?>
          <option value="<?= $y ?>" <?= $y === $year ? 'selected' : '' ?>><?= $y ?></option>
        <?php endfor; ?>
      </select>
    </div>
    <div class="form-group" style="margin:0;">
      <label for="att-week">Week of (Mon)</label>
      <input id="att-week" name="week" type="date" value="<?= e($weekMonday) ?>">
    </div>
    <button type="submit" class="btn btn-ghost btn-sm">View</button>
  </form>
</div>

<?php if ($class === ''): ?>
  <div class="panel"><p class="form-note" style="margin:0;">No classes are assigned to you for this term.</p></div>
<?php else: ?>
  <div class="panel">
    <div style="margin-bottom:12px;">
      <a class="card-link" href="<?= url('/admin/attendance/weekly.php') ?>?class=<?= e($class) ?>&term=<?= $term ?>&year=<?= $year ?>&week=<?= e(date('Y-m-d', strtotime($weekMonday . ' -7 day'))) ?>">&#8592; Prev week</a>
      &nbsp;&nbsp;<a class="card-link" href="<?= url('/admin/attendance/weekly.php') ?>?class=<?= e($class) ?>&term=<?= $term ?>&year=<?= $year ?>&week=<?= e(date('Y-m-d', strtotime($weekMonday . ' +7 day'))) ?>">Next week &#8594;</a>
      <span style="float:right;" class="form-note">Green = present · Red = absent · Amber = late · Blue = excused · Grey = left early</span>
    </div>
    <div class="table-wrap">
      <table class="data-table keep-table">
        <thead>
          <tr>
            <th>Student</th>
            <th>Absences</th>
            <?php foreach ($grid['days'] as $d): ?>
              <th><?= e(format_date($d, 'D d M')) ?></th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($grid['rows'] as $row): ?>
          <tr>
            <td data-label="Student"><?= e($row['full_name']) ?></td>
            <td data-label="Absences">
              <?php if ($row['absent_days']): ?>
                <span class="badge badge-danger"><?= count($row['absent_days']) ?></span>
              <?php else: ?>
                <span class="badge badge-success">0</span>
              <?php endif; ?>
            </td>
            <?php foreach ($row['cells'] as $cell): ?>
              <td data-label="Day">
                <?php if ($cell && $cell !== 'present'): ?>
                  <span class="badge badge-<?= ($cell === 'absent' ? 'danger' : ($cell === 'late' ? 'warning' : ($cell === 'excused' ? 'info' : 'neutral'))) ?>"><?= e(att_status_label($cell)) ?></span>
                <?php elseif ($cell === 'present'): ?>
                  <span class="badge badge-success">Present</span>
                <?php else: ?>
                  <span class="form-note">—</span>
                <?php endif; ?>
              </td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="form-note" style="margin-top:12px;">
      A student absent every Monday shows a red Monday column the whole week — click a row link to see that student's daily record.
    </p>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>