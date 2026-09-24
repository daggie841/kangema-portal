<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/attendance.php';
require_role(['teacher']);

$pageTitle = 'My Students';
$activeSidebar = 'teacherStudents';
$uid = (int) current_user()['id'];

$term = (int) ($_GET['term'] ?? att_current_term()['term']);
$year = (int) ($_GET['year'] ?? att_current_term()['year']);
if ($term < 1 || $term > 3) $term = att_current_term()['term'];
if ($year < 2020 || $year > 2100) $year = (int) date('Y');

$classes = att_classes_for_term($uid, $term, $year);
$counts = [];
foreach ($classes as $cl) {
    $counts[$cl] = count(att_active_enrollments($cl, $term, $year));
}
$selected = $_GET['class'] ?? ($classes[0] ?? '');
if (!in_array($selected, $classes, true)) $selected = $classes[0] ?? '';
$students = $selected !== '' ? att_active_enrollments($selected, $term, $year) : [];
$selectedSince = $selected !== '' ? att_class_teacher_assignment_year($uid, $selected) : null;

$termLabel = [1 => 'Term 1', 2 => 'Term 2', 3 => 'Term 3'];
$urlReg = url('/admin/attendance/index.php');
$urlRoster = url('/admin/attendance/students.php');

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
            <thead><tr><th>#</th><th>Student</th><th>Adm no</th><th>UPI</th><th>Gender</th><th>Date of birth</th></tr></thead>
            <tbody>
            <?php $i = 0; foreach ($students as $s): $i++; ?>
              <tr>
                <td data-label="#"><?= $i ?></td>
                <td data-label="Student"><?= e($s['full_name']) ?></td>
                <td data-label="Adm no"><?= e($s['admission_no'] ?? '—') ?></td>
                <td data-label="UPI"><?= e($s['upi'] ?? '—') ?></td>
                <td data-label="Gender"><?= e(ucfirst($s['gender'] ?? '—')) ?></td>
                <td data-label="Date of birth"><?= $s['date_of_birth'] ? e(format_date($s['date_of_birth'])) : '—' ?></td>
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