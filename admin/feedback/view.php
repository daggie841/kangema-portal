<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];

try {
    $fb = db_query(
        'SELECT f.*, u.full_name AS assignee FROM feedback_submissions f
         LEFT JOIN users u ON u.id = f.assigned_to WHERE f.id = ?',
        [$id]
    )->fetch();
    $staff = db_query('SELECT id, full_name FROM users WHERE is_active = 1 ORDER BY full_name')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Feedback view query failed: ' . $e->getMessage());
    $fb = null; $staff = [];
}

if (!$fb) {
    flash_set('error', 'Submission not found.');
    redirect('/admin/feedback/list.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'assign') {
        $assignee = (int) ($_POST['assigned_to'] ?? 0) ?: null;
        try {
            db_query('UPDATE feedback_submissions SET assigned_to = ? WHERE id = ?', [$assignee, $id]);
            audit('assign', 'feedback_submissions', $id, 'Assigned to user #' . (string) $assignee);
            flash_set('success', 'Submission assigned.');
        } catch (Throwable $e) {
            khs_log('database', 'Feedback assign failed: ' . $e->getMessage());
            $errors[] = 'Could not save the assignment.';
        }
    }

    if ($action === 'transition') {
        $to = $_POST['to_status'] ?? '';
        $note = clean($_POST['note'] ?? '');
        if (!in_array($to, wf_next('feedback', $fb['status']), true)) {
            $errors[] = 'That status change is not allowed from the current stage.';
        } elseif ($to === 'resolved' && $note === '') {
            $errors[] = 'A resolution summary is required when marking a matter resolved — the submitter will see it in the public tracker.';
        } else {
            $extra = $to === 'resolved' ? ['resolution_note' => $note] : [];
            if (wf_transition('feedback', $id, $to, $extra, $note)) {
                flash_set('success', 'Status updated to "' . wf_label($to) . '".');
                redirect('/admin/feedback/view.php?id=' . $id);
            }
            $errors[] = 'The status change failed and has been logged.';
        }
    }

    $fb = db_query(
        'SELECT f.*, u.full_name AS assignee FROM feedback_submissions f
         LEFT JOIN users u ON u.id = f.assigned_to WHERE f.id = ?',
        [$id]
    )->fetch();
}

$pageTitle = 'Feedback ' . $fb['tracking_code'];
$activeSidebar = 'feedback';
$nexts = wf_next('feedback', $fb['status']);
$history = wf_history('feedback', $id);
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3><code><?= e($fb['tracking_code']) ?></code> &middot; <?= e($fb['subject']) ?></h3>
    <div><?= wf_badge($fb['status']) ?> &nbsp;<a href="<?= url('/admin/feedback/list.php') ?>" class="card-link">&larr; All submissions</a></div>
  </div>

  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>

  <div class="admin-grid-2" style="align-items:flex-start;">
    <div>
      <table class="data-table responsive-cards" style="min-width:0;">
        <tbody>
          <tr><th>Type</th><td><?= e(ucfirst($fb['type'])) ?></td></tr>
          <tr><th>Submitter</th><td><?= $fb['is_anonymous'] ? '<em>Anonymous</em>' : e($fb['submitter_name'] ?? '—') ?></td></tr>
          <tr><th>Email</th><td><?= $fb['contact_email'] ? '<a href="mailto:' . e($fb['contact_email']) . '">' . e($fb['contact_email']) . '</a>' : '—' ?></td></tr>
          <tr><th>Phone</th><td><?= e($fb['contact_phone'] ?? '—') ?></td></tr>
          <tr><th>Received</th><td><?= e(format_date($fb['created_at'], 'd M Y, g:i A')) ?></td></tr>
          <?php if ($fb['resolved_at']): ?><tr><th>Resolved</th><td><?= e(format_date($fb['resolved_at'], 'd M Y, g:i A')) ?></td></tr><?php endif; ?>
          <tr><th>Details</th><td><?= nl2br(e($fb['message'])) ?></td></tr>
          <?php if ($fb['resolution_note']): ?><tr><th>Resolution</th><td><?= nl2br(e($fb['resolution_note'])) ?></td></tr><?php endif; ?>
        </tbody>
      </table>
      <p class="form-note">The submitter can follow this matter on the public tracker using the code above; the resolution note becomes visible to them once resolved.</p>
    </div>

    <div style="display:flex;flex-direction:column;gap:20px;">
      <div class="form-panel" style="padding:22px;">
        <h3 style="font-size:1rem;margin-bottom:14px;">Assign to staff member</h3>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $id ?>">
          <input type="hidden" name="action" value="assign">
          <div class="form-row">
            <select name="assigned_to" style="flex:1;">
              <option value="">— Unassigned —</option>
              <?php foreach ($staff as $s): ?>
                <option value="<?= (int) $s['id'] ?>" <?= $fb['assigned_to'] == $s['id'] ? 'selected' : '' ?>><?= e($s['full_name']) ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Save</button>
          </div>
        </form>
      </div>

      <?php if ($nexts): ?>
      <div class="form-panel" style="padding:22px;">
        <h3 style="font-size:1rem;margin-bottom:14px;">Move this submission forward</h3>
        <p class="form-note">Pipeline: Submitted &rarr; Assigned &rarr; Investigating &rarr; Resolved &rarr; Closed. The note written when resolving is shown to the submitter.</p>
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
          <div class="form-group"><label for="note">Note (required when resolving)</label><textarea id="note" name="note" rows="4" maxlength="300"></textarea></div>
          <button type="submit" class="btn btn-primary btn-sm">Update Status</button>
        </form>
      </div>
      <?php else: ?>
      <p class="form-note">This submission is closed.</p>
      <?php endif; ?>

      <div class="form-panel" style="padding:22px;">
        <h3 style="font-size:1rem;margin-bottom:14px;">Status history</h3>
        <?= wf_history_html($history) ?>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
