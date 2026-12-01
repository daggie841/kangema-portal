<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../includes/parent_auth.php';
require_once __DIR__ . '/../includes/attendance.php';
parent_require_login();

$parent = parent_current();
if (isset($_GET['child'])) {
    parent_set_child((int) $_GET['child']);
}
$child = parent_active_child();
$children = parent_children();

$parentNav = 'attendance';
$pageTitle = 'Attendance';
$pageDescription = 'Your child’s attendance record.';
$activeNav = 'parents';

$term = att_current_term();
$year = (int) ($_GET['year'] ?? $term['year']);
$termNo = (int) ($_GET['term'] ?? $term['term']);
$attTerm = att_terms();
// validate
$validTerm = false;
foreach ($attTerm as $t) {
    if ((int) $t['year'] === $year && (int) $t['term'] === $termNo) { $validTerm = true; break; }
}
if (!$validTerm) {
    $year = (int) $term['year'];
    $termNo = (int) $term['term'];
}

$stats = ['marked' => 0, 'present' => 0, 'absent' => 0, 'late' => 0, 'left_early' => 0, 'excused' => 0];
$records = [];
if ($child) {
    try {
        $r = db_query(
            'SELECT COUNT(*) AS marked,
                    SUM(status = "present") AS present,
                    SUM(status = "absent") AS absent,
                    SUM(status = "late") AS late,
                    SUM(status = "left_early") AS left_early,
                    SUM(status = "excused") AS excused
             FROM attendance_records
             WHERE student_id = ? AND year = ? AND term = ?',
            [(int) $child['id'], $year, $termNo]
        )->fetch();
        if ($r) {
            foreach (['marked', 'present', 'absent', 'late', 'left_early', 'excused'] as $k) {
                $stats[$k] = (int) ($r[$k] ?? 0);
            }
        }
        $records = db_query(
            'SELECT attendance_date, status, session, reason_code, reason_detail
             FROM attendance_records
             WHERE student_id = ? AND year = ? AND term = ?
             ORDER BY attendance_date DESC, id DESC
             LIMIT 200',
            [(int) $child['id'], $year, $termNo]
        )->fetchAll();
    } catch (Throwable $e) {
        khs_log('parent', 'Attendance query failed: ' . $e->getMessage());
    }
}
$rate = $stats['marked'] > 0 ? round(($stats['present'] + $stats['excused']) * 100 / $stats['marked'], 1) : null;

$yearsList = [];
foreach ($attTerm as $t) { $yearsList[(int) $t['year']] = (int) $t['year']; }
krsort($yearsList);

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/parent_nav.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / <a href="<?= url('/parent/index.php') ?>">Parent Portal</a> / Attendance</p>
    <h1>Attendance</h1>
    <p><?= $child ? e($child['full_name']) . ' · ' . e($child['class_label'] ?: 'Class not yet recorded') : 'No child selected' ?></p>
  </div>
</section>

<section class="section">
  <div class="container">
    <?php if (!$children): ?>
      <div class="panel">
        <h3>No children are linked yet</h3>
        <p>Link your child first to view their attendance.</p>
        <a class="btn btn-primary" href="<?= url('/parent/link_child.php') ?>">Add a child</a>
      </div>
    <?php elseif (!$child): ?>
      <div class="panel"><p class="form-note">Select a child to view attendance.</p></div>
    <?php else: ?>
      <div class="cal-toolbar" style="margin-bottom:18px;">
        <form method="get" action="<?= url('/parent/attendance.php') ?>" class="cal-filters">
          <?php if (isset($_GET['child'])): ?><input type="hidden" name="child" value="<?= (int) $_GET['child'] ?>"><?php endif; ?>
          <div class="form-group">
            <label for="a-year">Academic year</label>
            <select id="a-year" name="year">
              <?php foreach ($yearsList as $y): ?>
                <option value="<?= $y ?>" <?= $year === $y ? 'selected' : '' ?>><?= $y ?></option>
              <?php endforeach; ?>
              <?php if (!$yearsList): ?><option value="<?= (int) $term['year'] ?>"><?= (int) $term['year'] ?></option><?php endif; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="a-term">Term</label>
            <select id="a-term" name="term">
              <?php foreach ([1, 2, 3] as $t): ?>
                <option value="<?= $t ?>" <?= $termNo === $t ? 'selected' : '' ?>>Term <?= $t ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" class="btn btn-primary btn-sm">Apply</button>
        </form>
      </div>

      <div class="stats-strip" style="margin-top:0;margin-bottom:24px;grid-template-columns:repeat(4,1fr);">
        <div class="stat-card"><div class="stat-value"><?= $stats['marked'] ?></div><div class="stat-label">Days marked</div></div>
        <div class="stat-card"><div class="stat-value"><?= $stats['present'] ?></div><div class="stat-label">Present</div></div>
        <div class="stat-card"><div class="stat-value"><?= $stats['absent'] ?></div><div class="stat-label">Absent</div></div>
        <div class="stat-card"><div class="stat-value"><?= $stats['late'] ?></div><div class="stat-label">Late</div></div>
      </div>
      <div class="stats-strip" style="margin-top:0;margin-bottom:24px;grid-template-columns:repeat(4,1fr);">
        <div class="stat-card"><div class="stat-value"><?= $stats['left_early'] ?></div><div class="stat-label">Left early</div></div>
        <div class="stat-card"><div class="stat-value"><?= $stats['excused'] ?></div><div class="stat-label">Excused</div></div>
        <div class="stat-card"><div class="stat-value"><?= $rate !== null ? $rate . '%' : '—' ?></div><div class="stat-label">Attendance rate</div></div>
        <div class="stat-card"><div class="stat-value"><?= $stats['marked'] > 0 ? ($stats['present'] + $stats['excused']) . '/' . $stats['marked'] : '—' ?></div><div class="stat-label">Present + excused</div></div>
      </div>

      <?php if ($stats['marked'] === 0): ?>
        <p class="form-note">No attendance records have been captured for <?= e($child['full_name']) ?> in Term <?= $termNo ?>, <?= $year ?>.</p>
      <?php else: ?>
        <div class="panel">
          <div class="panel-head"><h3>Daily record</h3><span class="form-note"><?= count($records) ?> entr<?= count($records) === 1 ? 'y' : 'ies' ?></span></div>
          <div class="table-wrap">
            <table class="data-table responsive-cards">
              <thead><tr><th>Date</th><th>Status</th><th>Session</th><th>Reason</th></tr></thead>
              <tbody>
                <?php foreach ($records as $rec): ?>
                  <tr>
                    <td data-label="Date"><?= e(format_date($rec['attendance_date'], 'D, d M Y')) ?></td>
                    <td data-label="Status">
                      <span class="badge badge-<?= in_array($rec['status'], ['absent','late'], true) ? 'danger' : ($rec['status'] === 'left_early' ? 'warning' : 'success') ?>">
                        <?= e(att_status_label($rec['status'])) ?>
                      </span>
                    </td>
                    <td data-label="Session"><?= e(ucfirst($rec['session'] ?? 'Full')) ?></td>
                    <td data-label="Reason"><?= e(att_reason_label($rec['reason_code'] ?? null, $rec['reason_detail'] ?? null, true)) ?: '—' ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>

      <p class="form-note" style="margin-top:16px;">Attendance is recorded by the class teacher during roll call. If a record looks wrong, contact the school office — parents cannot edit attendance.</p>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>