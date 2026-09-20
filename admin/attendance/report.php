<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/attendance.php';
require_once __DIR__ . '/../../includes/attendance_report.php';
require_role(['teacher', 'academic_manager']);

$pageTitle = 'Term Report';
$activeSidebar = 'attReport';
$uid = (int) current_user()['id'];

$term = (int) ($_GET['term'] ?? att_current_term()['term']);
$year = (int) ($_GET['year'] ?? att_current_term()['year']);
$classes = att_classes_for_term($uid, $term, $year);
$class = $_GET['class'] ?? ($classes[0] ?? '');
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$format = $_GET['format'] ?? 'html';

if ($class !== '' && !in_array($class, $classes, true)) {
    flash_set('error', 'You do not have access to that class register.');
    redirect('/admin/attendance/report.php');
}

$summary = [];
if ($class !== '' && att_can_mark($uid, $class, $term, $year)) {
    $summary = att_term_summary($class, $term, $year, $from !== '' ? $from : null, $to !== '' ? $to : null);
}

if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="attendance-' . preg_replace('/[^A-Za-z0-9]+/', '-', $class) . '-t' . $term . '-' . $year . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Student', 'Present', 'Absent', 'Late', 'Left early', 'Excused', 'Marked', 'Attendance %']);
    foreach ($summary as $r) {
        fputcsv($out, [$r['full_name'], $r['present'], $r['absent'], $r['late'], $r['left_early'], $r['excused'], $r['marked'], $r['attendance_pct'] ?? '']);
    }
    fclose($out);
    exit;
}

$courseEvents = [];
if ($class !== '') {
    $courseEvents = $summary;
}

if ($format === 'print') {
    ?><!doctype html><html><head><meta charset="utf-8"><title>Term Report</title><style>
      body{font-family:Arial,sans-serif;margin:24px;} h1{font-size:18px;} table{width:100%;border-collapse:collapse;margin-top:12px;}
      th,td{border:1px solid #999;padding:6px 8px;font-size:13px;text-align:left;} th{background:#eee;}</style></head><body>
    <h1>Attendance Report — <?= e($class) ?> (Term <?= $term ?> <?= $year ?>)</h1>
    <p>Period: <?= e($from !== '' ? format_date($from) : 'Term start') ?> to <?= e($to !== '' ? format_date($to) : 'Today') ?></p>
    <?php if (!$summary): ?><p>No attendance records yet.</p><?php else: ?>
    <table><thead><tr><th>Student</th><th>Present</th><th>Absent</th><th>Late</th><th>Left early</th><th>Excused</th><th>Marked</th><th>%</th></tr></thead><tbody>
    <?php foreach ($summary as $r): ?><tr><td><?= e($r['full_name']) ?></td><td><?= $r['present'] ?></td><td><?= $r['absent'] ?></td><td><?= $r['late'] ?></td><td><?= $r['left_early'] ?></td><td><?= $r['excused'] ?></td><td><?= $r['marked'] ?></td><td><?= $r['attendance_pct'] ?? '—' ?></td></tr><?php endforeach; ?>
    </tbody></table><?php endif; ?>
    <script>window.onload=function(){window.print();}</script></body></html><?php
    exit;
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>Attendance Reports</h3>
    <div style="display:flex;gap:8px;">
      <a href="<?= url('/admin/attendance/report.php') ?>?class=<?= e($class) ?>&term=<?= $term ?>&year=<?= $year ?>&from=<?= e($from) ?>&to=<?= e($to) ?>&format=print" class="btn btn-ghost btn-sm" target="_blank">Print</a>
      <a href="<?= url('/admin/attendance/report.php') ?>?class=<?= e($class) ?>&term=<?= $term ?>&year=<?= $year ?>&from=<?= e($from) ?>&to=<?= e($to) ?>&format=csv" class="btn btn-ghost btn-sm">CSV</a>
    </div>
  </div>

  <form method="get" class="filter-bar" style="display:flex;align-items:flex-end;gap:8px;flex-wrap:nowrap;">
    <div class="form-group" style="margin:0;flex:0 1 auto;min-width:0;">
      <label for="att-class" style="display:block;font-size:0.68rem;text-transform:uppercase;letter-spacing:0.05em;color:var(--color-text-muted);margin-bottom:3px;font-weight:700;">Class</label>
      <select id="att-class" name="class" style="min-width:150px;font-size:0.85rem;padding:5px 9px;font-weight:600;"><?php foreach ($classes as $c): ?><option value="<?= e($c) ?>" <?= $c === $class ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
    </div>
    <div class="form-group" style="margin:0;flex:0 1 auto;min-width:0;">
      <label for="att-term" style="display:block;font-size:0.68rem;text-transform:uppercase;letter-spacing:0.05em;color:var(--color-text-muted);margin-bottom:3px;font-weight:700;">Term</label>
      <select id="att-term" name="term" style="min-width:58px;font-size:0.85rem;padding:5px 9px;font-weight:600;"><?php foreach ([1, 2, 3] as $t): ?><option value="<?= $t ?>" <?= $t === $term ? 'selected' : '' ?>>T<?= $t ?></option><?php endforeach; ?></select>
    </div>
    <div class="form-group" style="margin:0;flex:0 1 auto;min-width:0;">
      <label for="att-year" style="display:block;font-size:0.68rem;text-transform:uppercase;letter-spacing:0.05em;color:var(--color-text-muted);margin-bottom:3px;font-weight:700;">Year</label>
      <select id="att-year" name="year" style="min-width:70px;font-size:0.85rem;padding:5px 9px;font-weight:600;"><?php for ($y = (int) date('Y'); $y >= (int) date('Y') - 4; $y--): ?><option value="<?= $y ?>" <?= $y === $year ? 'selected' : '' ?>><?= $y ?></option><?php endfor; ?></select>
    </div>
    <div class="form-group" style="margin:0;flex:0 1 auto;min-width:0;"><label for="att-from" style="display:block;font-size:0.68rem;text-transform:uppercase;letter-spacing:0.05em;color:var(--color-text-muted);margin-bottom:3px;font-weight:700;">From</label><input id="att-from" name="from" type="date" value="<?= e($from) ?>" style="font-size:0.85rem;padding:5px 9px;font-weight:600;"></div>
    <div class="form-group" style="margin:0;flex:0 1 auto;min-width:0;"><label for="att-to" style="display:block;font-size:0.68rem;text-transform:uppercase;letter-spacing:0.05em;color:var(--color-text-muted);margin-bottom:3px;font-weight:700;">To</label><input id="att-to" name="to" type="date" value="<?= e($to) ?>" style="font-size:0.85rem;padding:5px 9px;font-weight:600;"></div>
    <button type="submit" class="btn btn-ghost btn-sm" style="margin-bottom:1px;flex:0 0 auto;">Run</button>
  </form>
</div>

<?php if ($class === ''): ?>
  <div class="panel"><p class="form-note" style="margin:0;">No class selected — you have no class access this term.</p></div>
<?php elseif (!att_can_mark($uid, $class, $term, $year)): ?>
  <div class="panel"><p class="form-note" style="margin:0;">You do not have access to this class register.</p></div>
<?php elseif (!$courseEvents): ?>
  <div class="panel"><p class="form-note" style="margin:0;">No attendance records yet for the selected period.</p></div>
<?php else: ?>
  <div class="panel">
    <div class="panel-head"><h3><?= e($class) ?> — Term <?= $term ?> <?= $year ?></h3><span class="badge badge-neutral"><?= count($courseEvents) ?> students</span></div>
    <div class="table-wrap">
      <table class="data-table keep-table">
        <thead><tr><th>Student</th><th>Absences</th><th>Hits threshold?</th><th>Present</th><th>Late</th><th>Left early</th><th>Excused</th><th>% attended</th></tr></thead>
        <tbody>
        <?php foreach ($courseEvents as $r): $flag = $r['absent'] >= att_threshold(); ?>
          <tr>
            <td data-label="Student"><?= e($r['full_name']) ?></td>
            <td data-label="Absences"><span class="badge badge-<?= $flag ? 'danger' : 'neutral' ?>"><?= $r['absent'] ?></span></td>
            <td data-label="Hits threshold?"><?= $flag ? '<span class="badge badge-danger">YES</span>' : 'No' ?></td>
            <td data-label="Present"><?= $r['present'] ?></td>
            <td data-label="Late"><?= $r['late'] ?></td>
            <td data-label="Left early"><?= $r['left_early'] ?></td>
            <td data-label="Excused"><?= $r['excused'] ?></td>
            <td data-label="% attended"><?= $r['attendance_pct'] ?? '—' ?>%</td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>