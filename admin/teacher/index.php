<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/attendance.php';
require_role(['teacher']);

$pageTitle = 'My Dashboard';
$activeSidebar = 'teacherDashboard';

$uid = (int) current_user()['id'];
$today = date('Y-m-d');

$myUploads = [];
$stats = ['published' => 0, 'drafts' => 0, 'archived' => 0];
$lessonPlans = [];
$lessonStats = ['published' => 0, 'drafts' => 0];
$profile = ['staff_no' => '', 'designation' => ''];
$activeTerm = att_current_term();
$atTerm = (int) $activeTerm['term'];
$atYear = (int) $activeTerm['year'];
$todayStatus = att_school_day_status($atTerm, $atYear, $today);

try {
    $myUploads = db_query(
        'SELECT id, title, subject, year, term, status, COALESCE(published_at, created_at) AS pub_at
         FROM assignments WHERE uploaded_by = ? ORDER BY created_at DESC LIMIT 8',
        [$uid]
    )->fetchAll();
    $stats = [
        'published' => (int) db_query("SELECT COUNT(*) c FROM assignments WHERE uploaded_by = ? AND status = 'published'", [$uid])->fetch()['c'],
        'drafts' => (int) db_query("SELECT COUNT(*) c FROM assignments WHERE uploaded_by = ? AND status = 'draft'", [$uid])->fetch()['c'],
        'archived' => (int) db_query("SELECT COUNT(*) c FROM assignments WHERE uploaded_by = ? AND status = 'archived'", [$uid])->fetch()['c'],
    ];
    $lessonPlans = db_query(
        'SELECT id, title, subject, topic, class_label, lesson_date, is_published
         FROM lesson_plans WHERE teacher_id = ? ORDER BY COALESCE(updated_at, created_at) DESC LIMIT 6',
        [$uid]
    )->fetchAll();
    $lp = db_query('SELECT SUM(is_published = 1) p, SUM(is_published = 0) d FROM lesson_plans WHERE teacher_id = ?', [$uid])->fetch();
    $lessonStats = ['published' => (int) ($lp['p'] ?? 0), 'drafts' => (int) ($lp['d'] ?? 0)];
    $profileRow = db_query('SELECT staff_no, designation FROM teacher_profiles WHERE user_id = ?', [$uid])->fetch();
    if ($profileRow) $profile = ['staff_no' => (string) $profileRow['staff_no'], 'designation' => (string) $profileRow['designation']];
} catch (Throwable $e) {
    khs_log('app', 'Teacher dashboard query failed: ' . $e->getMessage());
}

try {
    $tStaff = [];
    foreach (db_query('SELECT class_label, subject FROM attendance_teaching_staff WHERE teacher_id = ? AND term = ? AND year = ?', [$uid, $atTerm, $atYear])->fetchAll() as $srow) {
        $tStaff[$srow['class_label']][] = $srow['subject'];
    }
} catch (Throwable $e) { $tStaff = []; }

$myClasses = att_classes_for_term($uid, $atTerm, $atYear);
$classesData = [];
$totals = ['students' => 0, 'registers' => 0, 'pending' => 0];
foreach ($myClasses as $cl) {
    $assignedSince = att_class_teacher_assignment_year($uid, $cl);
    $enrolled = count(att_active_enrollments($cl, $atTerm, $atYear));
    $regsTotal = 0;
    $lastReg = null;
    try {
        $agg = db_query(
            'SELECT COUNT(*) c, MAX(register_date) last_date FROM attendance_registers WHERE class_label = ? AND term = ? AND year = ?',
            [$cl, $atTerm, $atYear]
        )->fetch();
        $regsTotal = (int) $agg['c'];
        if ($agg['last_date']) {
            $lastReg = db_query(
                'SELECT register_date, status FROM attendance_registers WHERE class_label = ? AND term = ? AND year = ? ORDER BY register_date DESC LIMIT 1',
                [$cl, $atTerm, $atYear]
            )->fetch();
        }
    } catch (Throwable $e) {}

    $todayReg = att_register($cl, $atTerm, $atYear, $today);
    if ($todayStatus['is_school_day'] && !$todayReg) $totals['pending']++;

    if (att_is_class_teacher($uid, $cl, $atTerm, $atYear)) {
        $role = ['Class teacher', 'badge-success'];
        if ($assignedSince) $role[0] .= ' · since ' . $assignedSince;
    }
    elseif (isset($tStaff[$cl])) $role = ['Subject · ' . implode(', ', $tStaff[$cl]), 'badge-neutral'];
    else $role = ['Delegated', 'badge-warning'];

    $classesData[] = [
        'class' => $cl, 'role' => $role, 'students' => $enrolled,
        'registers' => $regsTotal, 'lastReg' => $lastReg, 'todayReg' => $todayReg,
    ];
    $totals['students'] += $enrolled;
    $totals['registers'] += $regsTotal;
}

$statusBadge = ['draft' => 'badge-neutral', 'published' => 'badge-success', 'archived' => 'badge-neutral'];
$termLabel = [1 => 'Term 1', 2 => 'Term 2', 3 => 'Term 3'];
$urlReg = url('/admin/attendance/index.php');
$urlRoster = url('/admin/attendance/students.php');

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel" style="border-left:4px solid var(--color-primary);">
  <div class="panel-head">
    <div>
      <h3>Welcome, <?= e(current_user()['name'] ?? '') ?></h3>
      <p class="form-note" style="margin:4px 0 0;">
        <?= e($profile['designation'] !== '' ? $profile['designation'] : 'Teacher') ?>
        <?= $profile['staff_no'] !== '' ? '&middot; Staff ' . e($profile['staff_no']) : '' ?>
        &middot; <?= e($termLabel[$atTerm] ?? ('Term ' . $atTerm)) ?> <?= (int) $atYear ?>
        <?php if ($activeTerm['starts_on'] && $activeTerm['ends_on']): ?>
          (<?= e(format_date($activeTerm['starts_on'])) ?> &rarr; <?= e(format_date($activeTerm['ends_on'])) ?>)
        <?php endif; ?>
      </p>
      <p class="form-note" style="margin:2px 0 0;">
        Today: <?= $todayStatus['is_school_day'] ? '<span class="badge badge-success">School day</span>' : '<span class="badge badge-warning">Not a school day</span>' ?>
        <?= e($todayStatus['label']) ?><?= !$todayStatus['is_school_day'] && $todayStatus['reason'] === 'outside_term' ? ' — the active term calendar is set by an administrator.' : '' ?>
      </p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
      <a href="<?= url('/admin/teacher/lesson_plan_add.php') ?>" class="btn btn-ghost btn-sm">+ New Lesson Plan</a>
      <a href="<?= url('/admin/teacher/upload.php') ?>" class="btn btn-ghost btn-sm">+ Upload Assignment</a>
      <a href="<?= $urlReg ?>" class="btn btn-primary btn-sm">Mark Register</a>
    </div>
  </div>
</div>

<div class="kpi-grid">
  <div class="kpi-card"><span class="kpi-value" style="color:var(--color-success);"><?= (int) $stats['published'] ?></span><span class="kpi-label">Assignments published</span></div>
  <div class="kpi-card"><span class="kpi-value"><?= (int) $stats['drafts'] ?></span><span class="kpi-label">Assignment drafts</span></div>
  <div class="kpi-card"><span class="kpi-value"><?= (int) ($lessonStats['published'] + $lessonStats['drafts']) ?></span><span class="kpi-label">Lesson plans</span></div>
  <div class="kpi-card"><span class="kpi-value" style="color:var(--color-primary);"><?= count($classesData) ?></span><span class="kpi-label">My classes</span></div>
  <div class="kpi-card"><span class="kpi-value"><?= $totals['registers'] ?></span><span class="kpi-label">Registers this term</span></div>
  <div class="kpi-card"><span class="kpi-value"><?= $totals['students'] ?></span><span class="kpi-label">Students in my classes</span></div>
</div>

<div class="panel">
  <div class="panel-head"><h3>My classes — <?= e($termLabel[$atTerm] ?? ('Term ' . $atTerm)) ?> <?= (int) $atYear ?></h3><a href="<?= $urlReg ?>" class="card-link">Mark register &rarr;</a></div>
  <?php if ($classesData): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table keep-table">
      <thead><tr><th>Class</th><th>Role</th><th>Students</th><th>Registers</th><th>Last register</th><th>Today</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($classesData as $cd): ?>
        <tr>
          <td data-label="Class" style="font-weight:700;"><?= e($cd['class']) ?></td>
          <td data-label="Role"><span class="badge <?= $cd['role'][1] ?>"><?= e($cd['role'][0]) ?></span></td>
          <td data-label="Students"><?= (int) $cd['students'] ?></td>
          <td data-label="Registers"><?= (int) $cd['registers'] ?></td>
          <td data-label="Last register">
            <?php if ($cd['lastReg']): ?>
              <?= e(format_date($cd['lastReg']['register_date'])) ?>
              <span class="badge <?= $cd['lastReg']['status'] === 'locked' ? 'badge-neutral' : 'badge-success' ?>"><?= e($cd['lastReg']['status']) ?></span>
            <?php else: ?><span class="form-note">No registers yet</span><?php endif; ?>
          </td>
          <td data-label="Today">
            <?php if (!$todayStatus['is_school_day']): ?><span class="form-note">N/A</span>
            <?php elseif ($cd['todayReg']): ?><span class="badge <?= $cd['todayReg']['status'] === 'locked' ? 'badge-neutral' : 'badge-success' ?>"><?= e($cd['todayReg']['status']) ?></span>
            <?php else: ?><span class="badge badge-warning">Not marked</span><?php endif; ?>
          </td>
          <td data-label="Actions">
            <div class="row-actions">
              <a href="<?= $urlReg ?>?class=<?= urlencode($cd['class']) ?>&term=<?= $atTerm ?>&year=<?= $atYear ?>&date=<?= e($today) ?>" class="card-link">Mark</a>
              <a href="<?= $urlRoster ?>?class=<?= urlencode($cd['class']) ?>&term=<?= $atTerm ?>&year=<?= $atYear ?>" class="card-link">Roster</a>
              <?php if ($cd['registers'] > 0): ?><a href="<?= url('/admin/attendance/report.php') ?>?class=<?= urlencode($cd['class']) ?>&term=<?= $atTerm ?>&year=<?= $atYear ?>" class="card-link">Report</a><?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <p class="form-note">You have no classes assigned yet. An administrator assigns class-teacher duties or daily delegations, which carry over between terms.</p>
  <?php endif; ?>
</div>

<div class="panel">
  <div class="panel-head"><h3>Recent lesson plans</h3><a href="<?= url('/admin/teacher/lesson_plans.php') ?>" class="card-link">View all &rarr;</a></div>
  <?php if ($lessonPlans): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table keep-table">
      <thead><tr><th>Title</th><th>Subject</th><th>Class</th><th>Lesson date</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($lessonPlans as $p): ?>
        <tr>
          <td data-label="Title"><?= e($p['title']) ?></td>
          <td data-label="Subject"><?= e($p['subject']) ?></td>
          <td data-label="Class"><?= e($p['class_label'] ?? '—') ?></td>
          <td data-label="Lesson date"><?= $p['lesson_date'] ? e(format_date($p['lesson_date'])) : '—' ?></td>
          <td data-label="Status"><span class="badge <?= (int) $p['is_published'] === 1 ? 'badge-success' : 'badge-neutral' ?>"><?= (int) $p['is_published'] === 1 ? 'Published' : 'Draft' ?></span></td>
          <td data-label="Actions"><a href="<?= url('/admin/teacher/lesson_plan_edit.php?id=') . (int) $p['id'] ?>" class="card-link">Edit</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <p class="form-note">No lesson plans yet. <a href="<?= url('/admin/teacher/lesson_plan_add.php') ?>" class="card-link">Create your first one &rarr;</a></p>
  <?php endif; ?>
</div>

<div class="panel">
  <div class="panel-head"><h3>My recent uploads</h3><a href="<?= url('/admin/teacher/my_assignments.php') ?>" class="card-link">View all &rarr;</a></div>
  <?php if ($myUploads): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table keep-table">
      <thead><tr><th>Title</th><th>Subject</th><th>Year / Term</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($myUploads as $a): ?>
        <tr>
          <td data-label="Title"><?= e($a['title']) ?></td>
          <td data-label="Subject"><?= e($a['subject']) ?></td>
          <td data-label="Year/Term"><?= (int) $a['year'] ?> / <?= e($termLabel[(int) $a['term']] ?? ('Term ' . $a['term'])) ?></td>
          <td data-label="Status"><span class="badge <?= $statusBadge[$a['status']] ?>"><?= e(wf_label($a['status'])) ?></span></td>
          <td data-label="Actions">
            <div class="row-actions">
              <a href="<?= url('/admin/teacher/edit.php?id=') . (int) $a['id'] ?>" class="card-link">Edit</a>
              <form method="post" action="<?= url('/admin/teacher/delete.php') ?>"
                    onsubmit="return confirm('Delete assignment &quot;<?= e($a['title']) ?>&quot; permanently? This also removes its PDF.');">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                <button type="submit" class="card-link" style="background:none;border:none;padding:0;cursor:pointer;color:var(--color-danger);">Delete</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <p class="form-note">You have not uploaded any assignments yet. <a href="<?= url('/admin/teacher/upload.php') ?>" class="card-link">Upload your first one &rarr;</a></p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>