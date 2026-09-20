<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/attendance.php';
require_role(['teacher', 'academic_manager']);

$pageTitle = 'Register Delegations';
$activeSidebar = 'attDelegations';
$uid = (int) current_user()['id'];

$term = (int) ($_GET['term'] ?? $_POST['term'] ?? att_current_term()['term']);
$year = (int) ($_GET['year'] ?? $_POST['year'] ?? att_current_term()['year']);
$classes = att_classes_for_term($uid, $term, $year);
$class = $_GET['class'] ?? $_POST['class'] ?? ($classes[0] ?? '');
$errors = [];
$ok = '';

if ($class !== '' && !in_array($class, $classes, true)) {
    flash_set('error', 'You do not have access to that class register.');
    redirect('/admin/attendance/delegations.php');
}

$action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (!att_can_delegate($uid, $class, $term, $year)) {
        $errors[] = 'Only the class teacher or an administrator can grant or revoke delegations.';
    } else {
        try {
            if ($action === 'grant') {
                $teacherId = (int) ($_POST['teacher_id'] ?? 0);
                $scope = $_POST['scope'] ?? 'week';
                if (!in_array($scope, ['day', 'week', 'until_revoked'], true)) $scope = 'week';
                $from = (string) ($_POST['valid_from'] ?? date('Y-m-d'));
                $until = (string) ($_POST['valid_until'] ?? '');
                if ($from === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $from = date('Y-m-d'); }
                $until = ($until !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $until)) ? $until : null;
                if ($until !== null && $until < $from) $until = $from;
                if ($scope === 'day' && $until === null) $until = $from;

                $staff = db_query('SELECT id, teacher_id FROM attendance_teaching_staff WHERE class_label = ? AND term = ? AND year = ?', [$class, $term, $year])->fetchAll();
                $validTarget = false;
                foreach ($staff as $st) if ((int) $st['teacher_id'] === $teacherId && (int) $st['id'] > 0) { $validTarget = true; break; }
                if (!$validTarget) { $errors[] = 'That teacher is not listed as a subject teacher for this class this term.'; }
                elseif ($teacherId === $uid) { $errors[] = 'You cannot delegate a register to yourself.'; }
                else {
                    db_query(
                        'INSERT INTO attendance_delegations (class_label, term, year, teacher_id, granted_by, scope, valid_from, valid_until)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                        [
                            $class,
                            $term,
                            $year,
                            $teacherId,
                            $uid,
                            $scope,
                            $from,
                            $until,
                        ]
                    );
                    $did = (int) db()->lastInsertId();
                    audit('create', 'attendance_delegation', $did, 'Granted ' . $scope . ' scope to user ' . $teacherId . ' for ' . $class . ' from ' . $from);
                    $ok = 'Delegation granted. The teacher can now mark this class within the chosen scope.';
                }
            } elseif ($action === 'revoke') {
                $delId = (int) ($_POST['delegation_id'] ?? 0);
                $row = db_query('SELECT * FROM attendance_delegations WHERE id = ?', [$delId])->fetch();
                if ($row && $row['class_label'] === $class && (int) $row['term'] === $term && (int) $row['year'] === $year) {
                    $giver = (int) $row['granted_by'];
                    if ($giver !== $uid && !att_is_admin()) {
                        $errors[] = 'Only the teacher who granted this delegation (or an administrator) can revoke it.';
                    } else {
                        db_query('UPDATE attendance_delegations SET revoked_at = NOW(), revoked_by = ? WHERE id = ?', [$uid, $delId]);
                        audit('update', 'attendance_delegation', $delId, 'Revoked delegation for ' . $class . ' user ' . (int) $row['teacher_id'] . ' by ' . $uid);
                        $ok = 'Delegation revoked. The teacher no longer has register access for this class.';
                    }
                } else { $errors[] = 'Delegation not found.'; }
            }
        } catch (Throwable $e) {
            khs_log('attendance', 'Delegation action failed: ' . $e->getMessage());
            $errors[] = 'Could not complete that action. The error has been logged.';
        }
    }
}

$delegations = [];
$staffList = [];
if ($class !== '') {
    try {
        $delegations = db_query(
            'SELECT d.*, u.full_name AS teacher_name, g.full_name AS granted_by_name
             FROM attendance_delegations d
             JOIN users u ON u.id = d.teacher_id
             LEFT JOIN users g ON g.id = d.granted_by
             WHERE d.class_label = ? AND d.term = ? AND d.year = ?
             ORDER BY d.created_at DESC',
            [$class, $term, $year]
        )->fetchAll();
        $staffList = att_teaching_staff($class, $term, $year);
    } catch (Throwable $e) {
        khs_log('attendance', 'Delegation load failed: ' . $e->getMessage());
    }
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>Register Delegations — <?= e($class === '' ? 'No class' : $class) ?> (Term <?= $term ?> <?= $year ?>)</h3>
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
    <button type="submit" class="btn btn-ghost btn-sm" style="margin-bottom:1px;flex:0 0 auto;">View</button>
  </form>
</div>

<div class="panel">
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <?php if ($ok !== ''): ?><div class="alert show"><?= $ok ?></div><?php endif; ?>

  <?php if ($class === ''): ?>
    <p class="form-note" style="margin:0;">No class selected.</p>
  <?php else: ?>
    <?php if (att_can_delegate($uid, $class, $term, $year)): ?>
      <div class="panel-head"><h3>Grant access to a subject teacher</h3></div>
      <form method="post" class="form-row" style="align-items:flex-end;gap:10px;flex-wrap:wrap;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="grant">
        <input type="hidden" name="class" value="<?= e($class) ?>">
        <input type="hidden" name="term" value="<?= $term ?>">
        <input type="hidden" name="year" value="<?= $year ?>">
        <div class="form-group" style="margin:0;">
          <label for="d-teacher">Teacher</label>
          <select id="d-teacher" name="teacher_id" required>
            <option value="">Choose…</option>
            <?php foreach ($staffList as $st): ?><option value="<?= (int) $st['teacher_id'] ?>" <?= (int) $st['teacher_id'] === $uid ? 'disabled' : '' ?>><?= e($st['full_name']) ?> (<?= e($st['subject'] ?? 'subject') ?>)</option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group" style="margin:0;">
          <label for="d-scope">Scope</label>
          <select id="d-scope" name="scope">
            <option value="day">One day</option>
            <option value="week">One week</option>
            <option value="until_revoked">Until revoked</option>
          </select>
        </div>
        <div class="form-group" style="margin:0;"><label for="d-from">From</label><input id="d-from" name="valid_from" type="date" value="<?= e(date('Y-m-d')) ?>"></div>
        <div class="form-group" style="margin:0;"><label for="d-until">Until (optional)</label><input id="d-until" name="valid_until" type="date"></div>
        <button type="submit" class="btn btn-primary btn-sm">Grant</button>
      </form>
      <p class="form-note">Delegated teachers can mark and edit this register but cannot manage the roster, edit a locked register, grant further delegations, or see sensitive absence reasons.</p>
    <?php else: ?>
      <p class="form-note" style="margin:0;">You have access to this register by delegation, so you cannot manage delegations here. Ask the class teacher or an administrator.</p>
    <?php endif; ?>

    <div class="panel-head" style="border-top:1px solid var(--color-border);margin-top:18px;"><h3>Current &amp; past grants (<?= count($delegations) ?>)</h3></div>
    <?php if ($delegations): ?>
      <div class="table-wrap">
        <table class="data-table keep-table">
          <thead><tr><th>Teacher</th><th>Scope</th><th>Valid from</th><th>Valid until</th><th>Granted by</th><th>Status</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($delegations as $d): $activeD = !$d['revoked_at'] && $d['valid_from'] <= date('Y-m-d') && ($d['valid_until'] === null || $d['valid_until'] >= date('Y-m-d')); ?>
            <tr>
              <td data-label="Teacher"><?= e($d['teacher_name']) ?></td>
              <td data-label="Scope"><?= e($d['scope']) ?></td>
              <td data-label="From"><?= e(format_date($d['valid_from'])) ?></td>
              <td data-label="Until"><?= $d['valid_until'] ? e(format_date($d['valid_until'])) : '—' ?></td>
              <td data-label="Granted by"><?= e($d['granted_by_name'] ?? 'Admin') ?></td>
              <td data-label="Status">
                <?php if ($d['revoked_at']): ?><span class="badge badge-neutral">Revoked <?= e(format_date($d['revoked_at'], 'd M Y H:i')) ?></span>
                <?php elseif (!$activeD): ?><span class="badge badge-warning">Not yet active / expired</span>
                <?php else: ?><span class="badge badge-success">Active</span><?php endif; ?>
              </td>
              <td data-label="Actions">
                <?php if (!$d['revoked_at'] && (att_is_admin() || (int) $d['granted_by'] === $uid)): ?>
                  <form method="post" action="<?= url('/admin/attendance/delegations.php') ?>" onsubmit="return confirm('Revoke this delegation?');" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="revoke">
                    <input type="hidden" name="class" value="<?= e($class) ?>">
                    <input type="hidden" name="term" value="<?= $term ?>">
                    <input type="hidden" name="year" value="<?= $year ?>">
                    <input type="hidden" name="delegation_id" value="<?= (int) $d['id'] ?>">
                    <button type="submit" class="card-link" style="background:none;border:none;padding:0;cursor:pointer;color:var(--color-danger);">Revoke</button>
                  </form>
                <?php else: ?><span class="form-note">—</span><?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="form-note" style="margin:0;">No delegations have been created for this class yet.</p>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>