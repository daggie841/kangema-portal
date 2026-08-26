<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'operations_manager']);

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];

try {
    $r = db_query(
        'SELECT m.*, u.full_name AS assignee, f.name AS facility, a.name AS asset_name
         FROM maintenance_reports m
         LEFT JOIN users u ON u.id = m.assigned_to
         LEFT JOIN facilities f ON f.id = m.facility_id
         LEFT JOIN assets a ON a.id = m.asset_id
         WHERE m.id = ?',
        [$id]
    )->fetch();
    $staff = db_query('SELECT id, full_name FROM users WHERE is_active = 1 ORDER BY full_name')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Maintenance view query failed: ' . $e->getMessage());
    $r = null; $staff = [];
}

if (!$r) {
    flash_set('error', 'Work order not found.');
    redirect('/admin/maintenance/list.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'assign') {
        $assignee = (int) ($_POST['assigned_to'] ?? 0) ?: null;
        try {
            db_query('UPDATE maintenance_reports SET assigned_to = ? WHERE id = ?', [$assignee, $id]);
            audit('assign', 'maintenance_reports', $id, 'Assigned to user #' . (string) $assignee);
            flash_set('success', 'Work order assigned.');
        } catch (Throwable $e) {
            khs_log('database', 'Maintenance assign failed: ' . $e->getMessage());
            $errors[] = 'Could not save the assignment.';
        }
    }

    if ($action === 'link_asset' || $action === 'set_priority') {
        $assetId = (int) ($_POST['asset_id'] ?? 0) ?: null;
        $priority = in_array($_POST['priority'] ?? '', ['low', 'medium', 'high', 'urgent'], true) ? $_POST['priority'] : $r['priority'];
        try {
            db_query('UPDATE maintenance_reports SET asset_id = ?, priority = ? WHERE id = ?', [$assetId, $priority, $id]);
            audit('update', 'maintenance_reports', $id);
            flash_set('success', 'Work order updated.');
        } catch (Throwable $e) {
            khs_log('database', 'Maintenance update failed: ' . $e->getMessage());
            $errors[] = 'Could not save the changes.';
        }
    }

    if ($action === 'transition') {
        $to = $_POST['to_status'] ?? '';
        $note = clean($_POST['note'] ?? '');
        if (!in_array($to, wf_next('maintenance', $r['status']), true)) {
            $errors[] = 'That status change is not allowed from the current stage.';
        } elseif ($to === 'completed' && $note === '') {
            $errors[] = 'Describe the work done before marking this completed.';
        } else {
            // The verifier is recorded automatically when a supervisor verifies.
            $extra = [];
            if ($to === 'verified' && ($uid = current_user()['id'] ?? null)) $extra['verified_by'] = (int) $uid;
            if ($to === 'completed') $extra['completion_note'] = $note;
            if (wf_transition('maintenance', $id, $to, $extra, $note)) {
                flash_set('success', 'Status updated to "' . wf_label($to) . '".');
                redirect('/admin/maintenance/view.php?id=' . $id);
            }
            $errors[] = 'The status change failed and has been logged.';
        }
    }

    $r = db_query(
        'SELECT m.*, u.full_name AS assignee, f.name AS facility, a.name AS asset_name
         FROM maintenance_reports m
         LEFT JOIN users u ON u.id = m.assigned_to
         LEFT JOIN facilities f ON f.id = m.facility_id
         LEFT JOIN assets a ON a.id = m.asset_id
         WHERE m.id = ?',
        [$id]
    )->fetch();
}

$pageTitle = 'Work Order ' . $r['reference_code'];
$activeSidebar = 'maintenance';
$nexts = wf_next('maintenance', $r['status']);
$history = wf_history('maintenance', $id);
$priorityBadge = ['low' => 'badge-neutral', 'medium' => 'badge-info', 'high' => 'badge-warning', 'urgent' => 'badge-danger'];
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3><code><?= e($r['reference_code']) ?></code> &middot; <?= e($r['title']) ?></h3>
    <div><?= wf_badge($r['status']) ?> <span class="badge <?= $priorityBadge[$r['priority']] ?>"><?= e(ucfirst($r['priority'])) ?></span> &nbsp;<a href="<?= url('/admin/maintenance/list.php') ?>" class="card-link">&larr; All work orders</a></div>
  </div>

  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>

  <div class="admin-grid-2" style="align-items:flex-start;">
    <div>
      <table class="data-table responsive-cards" style="min-width:0;">
        <tbody>
          <tr><th>Source</th><td><?= e(ucfirst($r['source'])) ?><?= $r['reporter_name'] ? ' — ' . e($r['reporter_name']) : '' ?></td></tr>
          <tr><th>Reporter phone</th><td><?= e($r['reporter_phone'] ?? '—') ?></td></tr>
          <tr><th>Facility</th><td><?= e($r['facility'] ?? '—') ?></td></tr>
          <tr><th>Exact location</th><td><?= e($r['location_text'] ?? '—') ?></td></tr>
          <tr><th>Linked asset</th><td><?= $r['asset_name'] ? e($r['asset_name']) : '—' ?></td></tr>
          <tr><th>Reported</th><td><?= e(format_date($r['created_at'], 'd M Y, g:i A')) ?></td></tr>
          <?php if ($r['completed_at']): ?><tr><th>Completed</th><td><?= e(format_date($r['completed_at'], 'd M Y, g:i A')) ?></td></tr><?php endif; ?>
          <?php if ($r['verified_at']): ?><tr><th>Verified</th><td><?= e(format_date($r['verified_at'], 'd M Y, g:i A')) ?></td></tr><?php endif; ?>
          <tr><th>Description</th><td><?= nl2br(e($r['description'])) ?></td></tr>
          <?php if ($r['photo_path']): ?><tr><th>Photo</th><td><a href="<?= e(upload_url($r['photo_path'])) ?>" target="_blank" rel="noopener"><img src="<?= e(upload_url($r['photo_path'])) ?>" style="max-width:260px;border-radius:8px;" alt="Report photo"></a></td></tr><?php endif; ?>
          <?php if ($r['completion_note']): ?><tr><th>Work done</th><td><?= nl2br(e($r['completion_note'])) ?></td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>

    <div style="display:flex;flex-direction:column;gap:20px;">
      <div class="form-panel" style="padding:22px;">
        <h3 style="font-size:1rem;margin-bottom:14px;">Assignment &amp; details</h3>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $id ?>">
          <input type="hidden" name="action" value="assign">
          <div class="form-row">
            <select name="assigned_to" style="flex:1;">
              <option value="">— Unassigned —</option>
              <?php foreach ($staff as $s): ?>
                <option value="<?= (int) $s['id'] ?>" <?= $r['assigned_to'] == $s['id'] ? 'selected' : '' ?>><?= e($s['full_name']) ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Save</button>
          </div>
        </form>
        <form method="post" style="margin-top:12px;">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $id ?>">
          <input type="hidden" name="action" value="set_priority">
          <div class="form-row">
            <select name="priority" style="flex:1;">
              <?php foreach (['low', 'medium', 'high', 'urgent'] as $p): ?>
                <option value="<?= $p ?>" <?= $r['priority'] === $p ? 'selected' : '' ?>><?= ucfirst($p) ?> priority</option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-ghost btn-sm">Update</button>
          </div>
        </form>
      </div>

      <?php if ($nexts): ?>
      <div class="form-panel" style="padding:22px;">
        <h3 style="font-size:1rem;margin-bottom:14px;">Move this work order forward</h3>
        <p class="form-note">Pipeline: Reported &rarr; Assigned &rarr; In Progress &rarr; Completed &rarr; Verified. A work description is required on completion; verification confirms the repair was inspected.</p>
        <form method="post" style="margin-top:10px;">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $id ?>">
          <input type="hidden" name="action" value="transition">
          <div class="form-group">
            <label for="to_status">Next stage</label>
            <select id="to_status" name="to_status">
              <?php foreach ($nexts as $n): ?><option value="<?= e($n) ?>"><?= e(wf_label($n)) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group"><label for="note">Note / work description</label><textarea id="note" name="note" rows="4" maxlength="300"></textarea></div>
          <button type="submit" class="btn btn-primary btn-sm">Update Status</button>
        </form>
      </div>
      <?php else: ?>
      <p class="form-note">This work order is verified and closed.</p>
      <?php endif; ?>

      <div class="form-panel" style="padding:22px;">
        <h3 style="font-size:1rem;margin-bottom:14px;">Status history</h3>
        <?= wf_history_html($history) ?>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
