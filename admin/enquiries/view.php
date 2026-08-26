<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];

try {
    $enquiry = db_query(
        'SELECT e.*, u.full_name AS assignee FROM enquiries e
         LEFT JOIN users u ON u.id = e.assigned_to WHERE e.id = ?',
        [$id]
    )->fetch();
    $staff = db_query('SELECT id, full_name FROM users WHERE is_active = 1 ORDER BY full_name')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Enquiry view query failed: ' . $e->getMessage());
    $enquiry = null; $staff = [];
}

if (!$enquiry) {
    flash_set('error', 'Enquiry not found.');
    redirect('/admin/enquiries/list.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'assign') {
        $assignee = (int) ($_POST['assigned_to'] ?? 0) ?: null;
        try {
            db_query('UPDATE enquiries SET assigned_to = ? WHERE id = ?', [$assignee, $id]);
            audit('assign', 'enquiries', $id, 'Assigned to user #' . (string) $assignee);
            flash_set('success', 'Enquiry assigned.');
        } catch (Throwable $e) {
            khs_log('database', 'Enquiry assign failed: ' . $e->getMessage());
            $errors[] = 'Could not save the assignment.';
        }
    }

    if ($action === 'transition') {
        $to = $_POST['to_status'] ?? '';
        $note = clean($_POST['note'] ?? '');
        if (!in_array($to, wf_next('enquiry', $enquiry['status']), true)) {
            $errors[] = 'That status change is not allowed from the current stage.';
        } elseif ($to !== 'closed' && $note === '') {
            $errors[] = 'Please record a note describing the review/response for the history.';
        } else {
            if (wf_transition('enquiry', $id, $to, [], $note)) {
                flash_set('success', 'Status updated to "' . wf_label($to) . '".');
                redirect('/admin/enquiries/view.php?id=' . $id);
            }
            $errors[] = 'The status change failed and has been logged.';
        }
    }

    // Refresh state after any successful action
    $enquiry = db_query(
        'SELECT e.*, u.full_name AS assignee FROM enquiries e
         LEFT JOIN users u ON u.id = e.assigned_to WHERE e.id = ?',
        [$id]
    )->fetch();
}

$pageTitle = 'Admissions Enquiry — ' . $enquiry['student_name'];
$activeSidebar = 'enquiries';
$nexts = wf_next('enquiry', $enquiry['status']);
$history = wf_history('enquiry', $id);
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>Enquiry #<?= (int) $id ?> &middot; <?= e($enquiry['student_name']) ?></h3>
    <div><?= wf_badge($enquiry['status']) ?> &nbsp;<a href="<?= url('/admin/enquiries/list.php') ?>" class="card-link">&larr; All enquiries</a></div>
  </div>

  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>

  <div class="admin-grid-2" style="align-items:flex-start;">
    <div>
      <table class="data-table responsive-cards" style="min-width:0;">
        <tbody>
          <tr><th>Student</th><td><?= e($enquiry['student_name']) ?></td></tr>
          <tr><th>Date of birth</th><td><?= $enquiry['date_of_birth'] ? e(format_date($enquiry['date_of_birth'])) : '—' ?></td></tr>
          <tr><th>Gender</th><td><?= $enquiry['gender'] ? e(ucfirst($enquiry['gender'])) : '—' ?></td></tr>
          <tr><th>Current school</th><td><?= e($enquiry['current_school'] ?? '—') ?></td></tr>
          <tr><th>Admission type</th><td>
            <?php if ($enquiry['enquiry_type'] === 'transfer'): ?>
              <strong style="color:var(--color-accent);">Transfer Student</strong>
              <?php if ($enquiry['result_slip_path']): ?>
                <?php $ext = strtolower(pathinfo($enquiry['result_slip_path'], PATHINFO_EXTENSION)); ?>
                &nbsp;&middot;&nbsp;<a href="<?= e(upload_url($enquiry['result_slip_path'])) ?>" target="_blank" rel="noopener">View result slip (<?= e($ext) ?>)</a>
                <?php if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)): ?><br><a href="<?= e(upload_url($enquiry['result_slip_path'])) ?>" target="_blank" rel="noopener"><img src="<?= e(upload_url($enquiry['result_slip_path'])) ?>" style="max-width:240px;margin-top:8px;border-radius:8px;" alt="Uploaded result slip"></a><?php endif; ?>
              <?php else: ?><span class="form-note">No result slip attached</span><?php endif; ?>
            <?php else: ?>
              New Joiner
            <?php endif; ?>
          </td></tr>
          <tr><th>Intended intake</th><td><?= $enquiry['intended_form'] ? 'Form ' . (int) $enquiry['intended_form'] : '—' ?><?= $enquiry['intended_term'] ? ', Term ' . (int) $enquiry['intended_term'] : '' ?><?= $enquiry['intended_year'] ? ', ' . (int) $enquiry['intended_year'] : '' ?></td></tr>
          <tr><th>Parent / guardian</th><td><?= e($enquiry['parent_name']) ?></td></tr>
          <tr><th>Email</th><td><a href="mailto:<?= e($enquiry['parent_email']) ?>"><?= e($enquiry['parent_email']) ?></a></td></tr>
          <tr><th>Phone</th><td><?= e($enquiry['parent_phone'] ?? '—') ?></td></tr>
          <tr><th>Received</th><td><?= e(format_date($enquiry['created_at'], 'd M Y, g:i A')) ?></td></tr>
          <tr><th>Message</th><td><?= nl2br(e($enquiry['message'])) ?></td></tr>
        </tbody>
      </table>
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
                <option value="<?= (int) $s['id'] ?>" <?= $enquiry['assigned_to'] == $s['id'] ? 'selected' : '' ?>><?= e($s['full_name']) ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Save</button>
          </div>
        </form>
      </div>

      <?php if ($nexts): ?>
      <div class="form-panel" style="padding:22px;">
        <h3 style="font-size:1rem;margin-bottom:14px;">Move this enquiry forward</h3>
        <p class="form-note">Pipeline: New &rarr; Under Review &rarr; Responded &rarr; Closed. A note is required for each step and is kept in the history below.</p>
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
          <div class="form-group"><label for="note">Note / response summary</label><textarea id="note" name="note" rows="4" maxlength="300"></textarea></div>
          <button type="submit" class="btn btn-primary btn-sm">Update Status</button>
        </form>
      </div>
      <?php else: ?>
      <p class="form-note">This enquiry is closed.</p>
      <?php endif; ?>

      <div class="form-panel" style="padding:22px;">
        <h3 style="font-size:1rem;margin-bottom:14px;">Status history</h3>
        <?= wf_history_html($history) ?>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
