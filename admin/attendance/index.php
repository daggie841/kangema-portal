<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/attendance.php';
require_once __DIR__ . '/../../includes/attendance_report.php';
require_role(['teacher', 'academic_manager']);

$pageTitle = 'Mark Class Register';
$activeSidebar = 'attMark';
$uid = (int) current_user()['id'];

$term = (int) ($_GET['term'] ?? $_POST['term'] ?? att_current_term()['term']);
$year = (int) ($_GET['year'] ?? $_POST['year'] ?? att_current_term()['year']);
$classes = att_classes_for_term($uid, $term, $year);
$class = $_GET['class'] ?? $_POST['class'] ?? ($classes[0] ?? '');
$date = $_GET['date'] ?? $_POST['attendance_date'] ?? date('Y-m-d');
$register = att_register($class, $term, $year, $date);
$canSensitive = att_can_view_sensitive($uid, $class, $term, $year);
$reasons = att_reason_codes($canSensitive);

if ($class !== '' && !in_array($class, $classes, true)) {
    flash_set('error', 'You do not have access to that class register.');
    redirect('/admin/attendance/index.php');
}

$students = [];
$day = [];
if ($class !== '') {
    if (!att_can_mark($uid, $class, $term, $year, $date)) {
        flash_set('error', 'You are not authorised to take attendance for this class on this date.');
        redirect('/admin/attendance/index.php?term=' . $term . '&year=' . $year);
    }
    $students = att_active_enrollments($class, $term, $year, $date);
    $day = att_school_day_status($term, $year, $date);
    $records = att_records_map($class, $term, $year, $date);
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'register') {
    require_csrf();
    $class = clean($_POST['class'] ?? '');
    $term = (int) ($_POST['term'] ?? $term);
    $year = (int) ($_POST['year'] ?? $year);
    $date = clean($_POST['attendance_date'] ?? '');
    $session = clean($_POST['session'] ?? 'FULL');
    $day = att_school_day_status($term, $year, $date);

    if (!$class || !in_array($class, att_classes_for_term($uid, $term, $year), true)) {
        $errors[] = 'Invalid class selected.';
    } elseif (!att_can_mark($uid, $class, $term, $year, $date)) {
        $errors[] = 'You are not authorised to take attendance for this class on this date.';
    } elseif (!$day['is_school_day']) {
        $errors[] = 'Cannot mark attendance: ' . $day['label'];
    }

    if (!$errors) {
        $existingRegister = att_register($class, $term, $year, $date);
        $locked = $existingRegister && $existingRegister['status'] === 'locked';
        if ($locked && !att_can_edit_locked($uid, $class, $term, $year)) {
            $errors[] = 'This register is locked. Only the class teacher or an administrator may edit it.';
        }
        $editReason = trim((string) ($_POST['edit_reason'] ?? ''));
        if ($locked && $editReason === '') {
            $errors[] = 'Editing a locked register requires a reason.';
        }
        if (strtotime($date) > strtotime(date('Y-m-d'))) {
            $errors[] = 'You cannot mark attendance for a future date.';
        }
    }

    if (!$errors) {
        $students = att_active_enrollments($class, $term, $year, $date);
        $statuses = ['present', 'absent', 'late', 'left_early', 'excused'];
        $given = $_POST['status'] ?? [];
        $reasonsGiven = $_POST['reason_code'] ?? [];
        $detailsGiven = $_POST['reason_detail'] ?? [];
        $absentForNotify = [];

        $registerId = $existingRegister ? (int) $existingRegister['id'] : null;
        $changes = 0;
        foreach ($students as $s) {
            $sid = (int) $s['student_id'];
            $status = isset($given[$sid]) ? (string) $given[$sid] : '';
            if (!in_array($status, $statuses, true)) continue;
            $rcode = isset($reasonsGiven[$sid]) ? (string) $reasonsGiven[$sid] : '';
            $rdetail = isset($detailsGiven[$sid]) ? trim((string) $detailsGiven[$sid]) : '';
            if (!in_array($rcode, ['', 'sick', 'fees', 'family_emergency', 'suspension', 'unexcused', 'other'], true)) $rcode = 'other';
            $rdetail = mb_substr($rdetail, 0, 500);

            $existing = $records[$sid] ?? null;
            if ($existing) {
                db_query(
                    'UPDATE attendance_records SET status = ?, reason_code = ?, reason_detail = ?, recorded_by = ?, edit_count = edit_count + 1, last_edited_by = ?, last_edited_at = NOW(), edit_reason = ? WHERE id = ?',
                    [$status, $rcode !== '' ? $rcode : null, $rdetail !== '' ? $rdetail : null, $uid, $uid, $locked ? $editReason : null, (int) $existing['id']]
                );
                $changes++;
            } else {
                db_query(
                    'INSERT INTO attendance_records (register_id, student_id, class_label, form, term, year, attendance_date, session, status, reason_code, reason_detail, recorded_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE
                       status = VALUES(status),
                       reason_code = VALUES(reason_code),
                       reason_detail = VALUES(reason_detail),
                       recorded_by = VALUES(recorded_by),
                       edit_count = edit_count + 1,
                       last_edited_by = VALUES(recorded_by),
                       last_edited_at = NOW()',
                    [$registerId, $sid, $class, (int) $s['form'], $term, $year, $date, $session, $status, $rcode !== '' ? $rcode : null, $rdetail !== '' ? $rdetail : null, $uid]
                );
                $changes++;
            }
            if (in_array($status, ['absent', 'late'], true)) {
                $absentForNotify[$sid] = [
                    'date' => $date,
                    'reason_code' => $rcode !== '' ? $rcode : null,
                    'reason_detail' => $rdetail !== '' ? $rdetail : null,
                    'status' => $status,
                ];
            }
        }

        $isBackfilled = $date < date('Y-m-d');
        if (!$registerId) {
            db_query(
                'INSERT INTO attendance_registers (class_label, form, term, year, register_date, status, is_backfilled, submitted_by, submitted_at, backfilled_by)
                 VALUES (?, ?, ?, ?, ?, "locked", ?, ?, NOW(), ?)',
                [$class, isset($students[0]) ? (int) $students[0]['form'] : 0, $term, $year, $date, $isBackfilled ? 1 : 0, $uid, $isBackfilled ? $uid : null]
            );
            $registerId = (int) db()->lastInsertId();
            db_query('UPDATE attendance_records SET register_id = ? WHERE class_label = ? AND term = ? AND year = ? AND attendance_date = ? AND register_id IS NULL', [$registerId, $class, $term, $year, $date]);
            audit('create', 'attendance_register', $registerId, ($isBackfilled ? 'Late entry: ' : 'Register: ') . $class . ' ' . $date . ' submitted by ' . $uid);
        } else {
            db_query(
                'UPDATE attendance_registers SET status = "locked", submitted_by = ?, submitted_at = NOW(), is_backfilled = ? WHERE id = ?',
                [$uid, $isBackfilled ? 1 : 0, $registerId]
            );
            audit('update', 'attendance_register', $registerId, ($isBackfilled ? 'Late entry: ' : 'Register: ') . $class . ' ' . $date . ' re-submitted by ' . $uid . ($editReason !== '' ? ' (' . $editReason . ')' : ''));
        }

        att_notify_parent_absences($class, $term, $year, $absentForNotify);
        att_absenteeism_alerts($class, $term, $year, $uid);
        if ($changes > 15) {
            foreach (array_slice($students, 0, 1) as $s) {
                att_notice_insert((int) $s['student_id'], $class, $term, $year, $date, 'edit_anomaly', null, 'Batch of ' . $changes . ' records changed at once by user ' . $uid);
            }
        }

        flash_set('success', 'Register for ' . $class . ' on ' . format_date($date) . ' saved' . ($isBackfilled ? ' (late entry)' : '') . '.');
        redirect('/admin/attendance/index.php?class=' . urlencode($class) . '&term=' . $term . '&year=' . $year . '&date=' . $date);
    }
    foreach ($errors as $er) {
        flash_set('error', $er);
    }
}

$locked = $register && $register['status'] === 'locked';
$canEditLocked = $locked && att_can_edit_locked($uid, $class, $term, $year);
$editingLocked = $canEditLocked && ($_GET['edit'] ?? '') === '1';
if ($editingLocked) {
    flash_set('warning', 'This register is already submitted. Your edits will be recorded with your name, the time and the reason you provide.');
}
if ($class !== '' && $day['is_school_day'] && $date < date('Y-m-d') && !$register) {
    flash_set('warning', 'This is a past date with no submitted register — filling it now will be flagged as a late entry.');
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>Class Attendance Register</h3>
    <div style="display:flex;gap:8px;">
      <a href="<?= url('/admin/attendance/weekly.php') ?>?class=<?= e($class) ?>&term=<?= $term ?>&year=<?= $year ?>" class="btn btn-ghost btn-sm">Weekly View</a>
      <a href="<?= url('/admin/attendance/report.php') ?>?class=<?= e($class) ?>&term=<?= $term ?>&year=<?= $year ?>" class="btn btn-ghost btn-sm">Term Report</a>
    </div>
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
      <select id="att-term" name="term" style="min-width:58px;font-size:0.85rem;padding:5px 9px;font-weight:600;">
        <?php foreach ([1, 2, 3] as $t): ?>
          <option value="<?= $t ?>" <?= $t === $term ? 'selected' : '' ?>>T<?= $t ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group" style="margin:0;flex:0 1 auto;min-width:0;">
      <label for="att-year" style="display:block;font-size:0.68rem;text-transform:uppercase;letter-spacing:0.05em;color:var(--color-text-muted);margin-bottom:3px;font-weight:700;">Year</label>
      <select id="att-year" name="year" style="min-width:70px;font-size:0.85rem;padding:5px 9px;font-weight:600;">
        <?php for ($y = (int) date('Y'); $y >= (int) date('Y') - 4; $y--): ?>
          <option value="<?= $y ?>" <?= $y === $year ? 'selected' : '' ?>><?= $y ?></option>
        <?php endfor; ?>
      </select>
    </div>
    <div class="form-group" style="margin:0;flex:0 1 auto;min-width:0;">
      <label for="att-date" style="display:block;font-size:0.68rem;text-transform:uppercase;letter-spacing:0.05em;color:var(--color-text-muted);margin-bottom:3px;font-weight:700;">Date</label>
      <input id="att-date" name="date" type="date" value="<?= e($date) ?>" style="font-size:0.85rem;padding:5px 9px;font-weight:600;">
    </div>
    <button type="submit" class="btn btn-ghost btn-sm" style="margin-bottom:1px;flex:0 0 auto;">Open</button>
  </form>
</div>

<?php if ($class === ''): ?>
  <div class="panel"><p class="form-note" style="margin:0;">No classes are assigned to you for this term, and no register access has been granted yet. Contact the school administrator or the class teacher.</p></div>
<?php elseif ($register && $register['status'] === 'locked' && !$editingLocked): ?>
  <div class="panel">
    <div class="panel-head">
      <h3><?= e($class) ?> — <?= e(format_date($date)) ?> (read-only)</h3>
      <span class="badge badge-success">Submitted <?= $register['submitted_at'] ? e(format_date($register['submitted_at'], 'd M Y H:i')) : '' ?></span>
      <?php if ($canEditLocked): ?>
        <a href="<?= url('/admin/attendance/index.php') ?>?class=<?= urlencode($class) ?>&term=<?= $term ?>&year=<?= $year ?>&date=<?= urlencode($date) ?>&edit=1" class="btn btn-ghost btn-sm">Edit Register</a>
      <?php endif; ?>
    </div>
    <?php $records = att_records_for_day($term, $year, $date, array_column($students, 'student_id')); ?>
    <table class="data-table keep-table">
      <thead><tr><th>#</th><th>Admission No</th><th>Student</th><th>Status</th><th>Reason</th></tr></thead>
      <tbody>
      <?php foreach ($students as $i => $s): $r = $records[$s['student_id']] ?? null; ?>
        <tr>
          <td data-label="#"><?= $i + 1 ?></td>
          <td data-label="Admission No"><?= e($s['admission_no'] ?? '—') ?></td>
          <td data-label="Student"><?= e($s['full_name']) ?></td>
          <td data-label="Status"><span class="badge badge-<?= $r ? (($r['status'] === 'absent') ? 'danger' : (($r['status'] === 'late' || $r['status'] === 'left_early') ? 'warning' : (($r['status'] === 'excused') ? 'info' : 'success'))) : 'neutral' ?>"><?= $r ? e(att_status_label($r['status'])) : '—' ?></span></td>
          <td data-label="Reason"><?= $r ? e(att_reason_label($r['reason_code'], $r['reason_detail'], $canSensitive)) : '—' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php elseif (!$day['is_school_day'] && !$register): ?>
  <div class="panel"><p class="form-note" style="margin:0;"><?= e($day['label']) ?>. No register is open for this date.</p></div>
<?php else: ?>
  <?php $locked = $register && $register['status'] === 'locked'; ?>
  <div class="panel">
    <?php if ($editingLocked): ?>
      <div style="margin-bottom:12px;">
        <a href="<?= url('/admin/attendance/index.php') ?>?class=<?= urlencode($class) ?>&term=<?= $term ?>&year=<?= $year ?>&date=<?= urlencode($date) ?>" class="btn btn-ghost btn-sm">&larr; Back to read-only view</a>
      </div>
    <?php endif; ?>
    <form method="post" id="att-register-form" action="<?= url('/admin/attendance/index.php') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="form" value="register">
      <input type="hidden" name="class" value="<?= e($class) ?>">
      <input type="hidden" name="term" value="<?= $term ?>">
      <input type="hidden" name="year" value="<?= $year ?>">
      <input type="hidden" name="attendance_date" value="<?= e($date) ?>">
      <input type="hidden" name="session" value="FULL">

      <?php if ($locked): ?>
        <div class="form-group">
          <label for="att-edit-reason">Reason for editing the submitted register</label>
          <input id="att-edit-reason" name="edit_reason" type="text" maxlength="300" required placeholder="e.g. Corrected one student's status">
        </div>
      <?php endif; ?>

      <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:14px;">
        <button type="button" class="btn btn-ghost btn-sm" id="att-mark-all">Mark all present</button>
        <span class="form-note" style="margin:0;">Or use the bulk bar below for a selection.</span>
      </div>

      <div id="att-bulk-bar" style="display:none;background:var(--color-surface-alt);border:1px solid var(--color-border);border-radius:8px;padding:10px 12px;margin-bottom:14px;gap:8px;align-items:center;flex-wrap:wrap;"
           data-count="0">
        <strong data-bulk-label>0 selected</strong>
        <select id="att-bulk-status" style="width:150px;">
          <option value="present">Present</option>
          <option value="absent">Absent</option>
          <option value="late">Late</option>
          <option value="left_early">Left early</option>
          <option value="excused">Excused</option>
        </select>
        <select id="att-bulk-reason" style="width:190px;">
          <option value="">— reason —</option>
          <?php foreach ($reasons as $r): ?><option value="<?= e($r['code']) ?>"><?= e($r['label']) ?></option><?php endforeach; ?>
        </select>
        <button type="button" class="btn btn-primary btn-sm" id="att-bulk-apply">Apply to selected</button>
      </div>

      <div class="table-wrap">
        <table class="data-table keep-table">
          <thead>
            <tr>
              <th style="width:36px;"><input type="checkbox" id="att-check-all"></th>
              <th>#</th>
              <th>Admission No</th>
              <th>Student</th>
              <th>Status</th>
              <th>Reason</th>
              <th>Detail</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($students as $i => $s): $sid = (int) $s['student_id']; $existing = $records[$sid] ?? null; ?>
            <tr class="att-row">
              <td><input type="checkbox" class="att-sel" value="<?= $sid ?>"></td>
              <td data-label="#"><?= $i + 1 ?></td>
              <td data-label="Admission No"><?= e($s['admission_no'] ?? '—') ?></td>
              <td data-label="Student"><?= e($s['full_name']) ?></td>
              <td data-label="Status">
                <select name="status[<?= $sid ?>]" class="att-status" style="min-width:130px;">
                  <?php foreach (['present', 'absent', 'late', 'left_early', 'excused'] as $st): ?>
                    <option value="<?= $st ?>" <?= ($existing && $existing['status'] === $st) ? 'selected' : '' ?>><?= att_status_label($st) ?></option>
                  <?php endforeach; ?>
                </select>
              </td>
              <td data-label="Reason">
                <select name="reason_code[<?= $sid ?>]" class="att-reason" style="min-width:170px;">
                  <option value="">— reason —</option>
                  <?php foreach ($reasons as $r): ?>
                    <option value="<?= e($r['code']) ?>" <?= ($existing && $existing['reason_code'] === $r['code']) ? 'selected' : '' ?>><?= e($r['label']) ?></option>
                  <?php endforeach; ?>
                </select>
              </td>
              <td data-label="Detail">
                <input type="text" name="reason_detail[<?= $sid ?>]" maxlength="500" class="att-detail" style="min-width:140px;" value="<?= e($existing['reason_detail'] ?? '') ?>">
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div style="margin-top:14px;">
        <button type="submit" class="btn btn-primary"><?= $locked ? 'Save edits' : 'Submit register' ?></button>
      </div>
    </form>
  </div>

  <script>
  document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('att-register-form');
    if (!form) return;

    var statuses = form.querySelectorAll('.att-status');
    var reasons = form.querySelectorAll('.att-reason');
    var details = form.querySelectorAll('.att-detail');
    var sels = form.querySelectorAll('.att-sel');
    var checkAll = document.getElementById('att-check-all');
    var bulkBar = document.getElementById('att-bulk-bar');
    var bulkStatus = document.getElementById('att-bulk-status');
    var bulkReason = document.getElementById('att-bulk-reason');
    var bulkLabel = bulkBar.querySelector('[data-bulk-label]');

    function toggleReasonState() {
      for (var i = 0; i < statuses.length; i++) {
        var show = statuses[i].value !== 'present';
        reasons[i].style.display = show ? '' : 'none';
        details[i].style.display = show ? '' : 'none';
      }
    }
    for (var i = 0; i < statuses.length; i++) {
      statuses[i].addEventListener('change', toggleReasonState);
    }
    toggleReasonState();

    var markAll = document.getElementById('att-mark-all');
    markAll.addEventListener('click', function () {
      for (var i = 0; i < statuses.length; i++) {
        statuses[i].value = 'present';
        reasons[i].value = '';
        details[i].value = '';
      }
      toggleReasonState();
    });

    function refreshBulk() {
      var n = 0;
      for (var i = 0; i < sels.length; i++) if (sels[i].checked) n++;
      bulkBar.style.display = n > 0 ? 'flex' : 'none';
      bulkBar.setAttribute('data-count', String(n));
      bulkLabel.textContent = n + ' selected';
    }
    for (var i = 0; i < sels.length; i++) sels[i].addEventListener('change', refreshBulk);
    if (checkAll) checkAll.addEventListener('change', function () {
      for (var i = 0; i < sels.length; i++) sels[i].checked = checkAll.checked;
      refreshBulk();
    });

    document.getElementById('att-bulk-apply').addEventListener('click', function () {
      for (var i = 0; i < sels.length; i++) {
        if (!sels[i].checked) continue;
        var idx = Array.prototype.indexOf.call(sels, sels[i]);
        statuses[idx].value = bulkStatus.value;
        reasons[idx].value = bulkReason.value;
        details[idx].value = '';
      }
      toggleReasonState();
      refreshBulk();
    });
  });
  </script>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>