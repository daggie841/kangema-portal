<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/attendance.php';
require_once __DIR__ . '/../../includes/attendance_report.php';
require_role(['teacher', 'academic_manager']);
if (!att_is_admin()) {
    flash_set('error', 'The attendance overview is for administrators only.');
    redirect('/admin/attendance/index.php');
}

$pageTitle = 'Attendance Overview';
$activeSidebar = 'attOverview';

$term = (int) ($_GET['term'] ?? att_current_term()['term']);
$year = (int) ($_GET['year'] ?? att_current_term()['year']);

$classes = [];
$classStats = [];
$chronic = [];
$notices = [];
$today = date('Y-m-d');

try {
    $classes = db_query(
        'SELECT e.class_label, e.form, e.stream, COUNT(*) AS n
         FROM attendance_enrollments e
         WHERE e.term = ? AND e.year = ? AND (e.status = "active" OR e.left_on IS NULL OR e.left_on >= ?)
         GROUP BY e.class_label, e.form, e.stream ORDER BY e.form, e.stream',
        [$term, $year, $today]
    )->fetchAll();
    $classStats = db_query(
        'SELECT class_label,
                COUNT(*) AS days_logged,
                SUM(status IN ("present", "excused")) AS attended,
                COUNT(*) AS marked_total
         FROM attendance_records GROUP BY class_label'
    )->fetchAll();
    $chronic = db_query(
        'SELECT r.class_label, s.full_name, r.student_id, COUNT(*) AS absences
         FROM attendance_records r JOIN attendance_students s ON s.id = r.student_id
         WHERE r.term = ? AND r.year = ?
         GROUP BY r.class_label, r.student_id
         HAVING absences >= ?
         ORDER BY absences DESC LIMIT 20',
        [$term, $year, att_threshold()]
    )->fetchAll();
    $notices = db_query(
        'SELECT n.*, s.full_name FROM attendance_notices n JOIN attendance_students s ON s.id = n.student_id
         WHERE n.term = ? AND n.year = ? ORDER BY n.notice_date DESC, n.id DESC LIMIT 15',
        [$term, $year]
    )->fetchAll();
} catch (Throwable $e) {
    khs_log('attendance', 'Overview load failed: ' . $e->getMessage());
}

$statsByClass = [];
foreach ($classStats as $cs) $statsByClass[$cs['class_label']] = $cs;

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Attendance Overview — Term <?= $term ?> <?= $year ?></h3></div>
  <form method="get" class="filter-bar" style="display:flex;align-items:flex-end;gap:8px;flex-wrap:nowrap;">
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

<div class="grid gw2">
  <div class="panel">
    <div class="panel-head"><h3>Classes (<?= count($classes) ?>)</h3></div>
    <div class="table-wrap">
      <table class="data-table keep-table">
        <thead><tr><th>Class</th><th>Enrolled</th><th>Avg attendance</th></tr></thead>
        <tbody>
        <?php foreach ($classes as $c): $st = $statsByClass[$c['class_label']] ?? null; $pct = $st && (int) $st['marked_total'] > 0 ? round($st['attended'] * 100 / $st['marked_total'], 1) : null; ?>
          <tr>
            <td data-label="Class"><a class="card-link" href="<?= url('/admin/attendance/index.php') ?>?class=<?= e($c['class_label']) ?>&term=<?= $term ?>&year=<?= $year ?>"><?= e($c['class_label']) ?></a></td>
            <td data-label="Enrolled"><?= (int) $c['n'] ?></td>
            <td data-label="Avg"><?= $pct !== null ? e($pct) . '%' : '—' ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$classes): ?><tr><td colspan="3" class="form-note">No enrollments for this term yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head"><h3>Students at the chronic-absence threshold (<?= att_threshold() ?>+ absences)</h3></div>
    <?php if ($chronic): ?>
      <div class="table-wrap">
        <table class="data-table keep-table">
          <thead><tr><th>Student</th><th>Class</th><th>Absences</th></tr></thead>
          <tbody>
          <?php foreach ($chronic as $c): ?>
            <tr><td data-label="Student"><?= e($c['full_name']) ?></td><td data-label="Class"><?= e($c['class_label']) ?></td><td data-label="Absences"><span class="badge badge-danger"><?= (int) $c['absences'] ?></span></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="form-note" style="margin:0;">No student is currently at the threshold.</p>
    <?php endif; ?>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h3>Latest notices / parent messages (<?= count($notices) ?>)</h3></div>
  <?php if ($notices): ?>
    <div class="table-wrap">
      <table class="data-table keep-table">
        <thead><tr><th>Date</th><th>Student</th><th>Type</th><th>Detail</th></tr></thead>
        <tbody>
        <?php foreach ($notices as $n): ?>
          <tr>
            <td data-label="Date"><?= e(format_date($n['notice_date'])) ?></td>
            <td data-label="Student"><?= e($n['full_name']) ?> (<?= e($n['class_label']) ?>)</td>
            <td data-label="Type"><span class="badge badge-neutral"><?= e($n['notice_type']) ?></span></td>
            <td data-label="Detail"><?= e($n['detail'] ?? '') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="form-note" style="margin:0;">No notices have been generated this term.</p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>