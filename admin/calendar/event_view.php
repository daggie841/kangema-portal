<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/calendar.php';
require_role(['teacher', 'academic_manager']);

$id = (int) ($_GET['id'] ?? 0);
$event = cal_event($id);
if (!$event) {
    flash_set('error', 'That activity could not be found.');
    redirect('/admin/calendar/events.php');
}
if (!cal_can_view_admin_event($event)) {
    flash_set('error', 'You do not have access to that activity.');
    redirect('/admin/calendar/events.php');
}

$pageTitle = 'Calendar Activity';
$activeSidebar = 'calEvents';
$targets = cal_event_targets($id);
$category = cal_category((int) ($event['category_id'] ?? 0));
$history = cal_event_history($id, 100);
$attachments = cal_event_attachments($id);
$isManager = cal_is_manager();
$canEdit = cal_can_edit_event($event);

$notifications = [];
if ($isManager) {
    try {
        $notifications = db_query(
            'SELECT n.*, p.full_name AS parent_name FROM calendar_notifications n LEFT JOIN parent_accounts p ON p.id = n.parent_id WHERE n.event_id = ? ORDER BY n.created_at DESC, n.id DESC LIMIT 50',
            [$id]
        )->fetchAll();
    } catch (Throwable $e) {
        khs_log('calendar', 'Event notification list failed: ' . $e->getMessage());
    }
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3><?= e($event['title']) ?></h3>
    <div>
      <?php if ($canEdit): ?><a class="btn btn-ghost btn-sm" href="<?= url('/admin/calendar/event_edit.php') ?>?id=<?= $id ?>">Edit</a>&nbsp;<?php endif; ?>
      <a class="card-link" href="<?= url('/admin/calendar/events.php') ?>">All activities</a>
    </div>
  </div>

  <p style="margin-top:0;">
    <span class="badge badge-<?= e(cal_status_class($event['status'])) ?>"><?= e(cal_status_label($event['status'])) ?></span>
    <span class="badge badge-neutral"><?= e(cal_visibility_label($event['visibility'])) ?></span>
    <?php if ($category): ?><span class="badge" style="background:<?= e($category['color']) ?>;color:#fff;"><?= e($category['name']) ?></span><?php endif; ?>
    <?php if (!empty($event['notify_parents'])): ?><span class="badge badge-info">Parent notifications on</span><?php endif; ?>
  </p>

  <div class="form-row">
    <div>
      <p><strong>When:</strong><br><?= e(cal_event_when($event)) ?></p>
      <p><strong>Venue:</strong><br><?= e($event['venue'] ?: '—') ?></p>
      <p><strong>Department:</strong><br><?= e($event['department'] ?: '—') ?></p>
    </div>
    <div>
      <p><strong>Academic period:</strong><br><?= e(cal_term_label((int) $event['term'], (int) $event['year'])) ?></p>
      <p><strong>Audience:</strong><br><?= e(cal_scope_label($event['audience_scope'])) ?></p>
      <p><strong>Targets:</strong><br><?= e(cal_target_summary($event, $targets)) ?></p>
    </div>
  </div>

  <?php if (!empty($event['description'])): ?>
    <h4>Description</h4>
    <p style="white-space:pre-line;"><?= e($event['description']) ?></p>
  <?php endif; ?>

  <?php if (!empty($event['instructions'])): ?>
    <h4>Parent instructions</h4>
    <p style="white-space:pre-line;"><?= e($event['instructions']) ?></p>
  <?php endif; ?>

  <?php if ($event['status'] === 'rejected' && !empty($event['rejection_reason'])): ?>
    <div class="alert show alert-error" role="status"><strong>Rejected:</strong> <?= e($event['rejection_reason']) ?></div>
  <?php endif; ?>
  <?php if ($event['status'] === 'cancelled' && !empty($event['cancellation_reason'])): ?>
    <div class="alert show alert-error" role="status"><strong>Cancelled:</strong> <?= e($event['cancellation_reason']) ?></div>
  <?php endif; ?>

  <?php if ($attachments): ?>
    <h4>Attachments</h4>
    <ul>
      <?php foreach ($attachments as $a): ?>
        <li><a href="<?= e(url('/admin/calendar/download.php') . '?id=' . (int) $a['id']) ?>" target="_blank" rel="noopener"><?= e($a['original_name']) ?></a></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <p class="form-note">
    Created <?= e(format_date($event['created_at'], 'd M Y H:i')) ?> ·
    Submitted <?= $event['submitted_at'] ? e(format_date($event['submitted_at'], 'd M Y H:i')) : '—' ?> ·
    Approved <?= $event['approved_at'] ? e(format_date($event['approved_at'], 'd M Y H:i')) : '—' ?> ·
    Published <?= $event['published_at'] ? e(format_date($event['published_at'], 'd M Y H:i')) : '—' ?>
  </p>
</div>

<?php if ($isManager || $canEdit): ?>
<div class="panel" style="margin-top:20px;">
  <div class="panel-head"><h3>Workflow Actions</h3></div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-start;">
    <?php if (in_array($event['status'], ['draft', 'rejected'], true)): ?>
      <form method="post" action="<?= url('/admin/calendar/action.php') ?>">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="submit">
        <button type="submit" class="btn btn-primary">Submit for Approval</button>
      </form>
    <?php endif; ?>

    <?php if ($isManager && $event['status'] === 'pending'): ?>
      <form method="post" action="<?= url('/admin/calendar/action.php') ?>">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="approve">
        <button type="submit" class="btn btn-primary">Approve</button>
      </form>
    <?php endif; ?>

    <?php if ($isManager && in_array($event['status'], ['pending', 'approved'], true)): ?>
      <form method="post" action="<?= url('/admin/calendar/action.php') ?>">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="publish">
        <button type="submit" class="btn btn-danger">Publish</button>
      </form>
    <?php endif; ?>

    <?php if ($isManager && $event['status'] === 'published'): ?>
      <form method="post" action="<?= url('/admin/calendar/action.php') ?>" style="display:flex;gap:8px;align-items:center;">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="unpublish">
        <input type="text" name="reason" placeholder="Reason for taking it down" required style="min-width:220px;">
        <button type="submit" class="btn btn-ghost btn-sm">Take Down</button>
      </form>
    <?php endif; ?>

    <?php if ($isManager && in_array($event['status'], ['cancelled', 'postponed'], true)): ?>
      <form method="post" action="<?= url('/admin/calendar/action.php') ?>">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="restore">
        <button type="submit" class="btn btn-ghost">Restore</button>
      </form>
    <?php endif; ?>
  </div>

  <?php if ($isManager && in_array($event['status'], ['pending', 'approved'], true)): ?>
    <form method="post" action="<?= url('/admin/calendar/action.php') ?>" style="margin-top:16px;border-top:1px solid var(--color-border);padding-top:16px;">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="reject">
      <div class="form-row">
        <div class="form-group" style="grid-column:1/-1;"><label for="reject-reason">Rejection reason (the organiser will see this)</label><input id="reject-reason" name="reason" type="text" maxlength="500" required></div>
      </div>
      <button type="submit" class="btn btn-ghost">Reject Activity</button>
    </form>
  <?php endif; ?>

  <?php if ($isManager && in_array($event['status'], ['approved', 'published', 'postponed'], true)): ?>
    <div class="form-row" style="margin-top:16px;border-top:1px solid var(--color-border);padding-top:16px;">
      <form method="post" action="<?= url('/admin/calendar/action.php') ?>">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="postpone">
        <h4 style="margin-top:0;">Postpone</h4>
        <p class="form-note">The activity stays visible with a clear “Postponed” badge. Affected parents are notified.</p>
        <div class="form-group"><label for="p-start">New start date</label><input id="p-start" name="start_date" type="date" value="<?= e($event['start_date']) ?>" required></div>
        <div class="form-group"><label for="p-end">New end date</label><input id="p-end" name="end_date" type="date" value="<?= e($event['end_date'] ?? '') ?>"></div>
        <div class="form-group"><label for="p-reason">Reason</label><input id="p-reason" name="reason" type="text" maxlength="500" required></div>
        <button type="submit" class="btn btn-primary">Postpone Activity</button>
      </form>

      <form method="post" action="<?= url('/admin/calendar/action.php') ?>">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="cancel">
        <h4 style="margin-top:0;">Cancel</h4>
        <p class="form-note">The activity stays visible with a clear “Cancelled” badge. Affected parents are notified.</p>
        <div class="form-group"><label for="c-reason">Reason</label><input id="c-reason" name="reason" type="text" maxlength="500" required></div>
        <button type="submit" class="btn btn-danger">Cancel Activity</button>
      </form>
    </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<div class="panel" style="margin-top:20px;">
  <div class="panel-head"><h3>Change History</h3><span class="form-note"><?= count($history) ?> record<?= count($history) === 1 ? '' : 's' ?></span></div>
  <?php if ($history): ?>
    <div class="table-wrap" style="border:none;">
      <table class="data-table compact responsive-cards">
        <thead><tr><th>When</th><th>By</th><th>Change</th><th>Status</th><th>Dates</th><th>Reason / details</th></tr></thead>
        <tbody>
        <?php foreach ($history as $h): ?>
          <tr>
            <td data-label="When"><?= e(format_date($h['created_at'], 'd M Y H:i')) ?></td>
            <td data-label="By"><?= e($h['actor_name'] ?? 'System') ?></td>
            <td data-label="Change"><?= e(ucfirst(str_replace('_', ' ', $h['change_type']))) ?></td>
            <td data-label="Status"><?= e($h['old_status'] ? cal_status_label($h['old_status']) : '—') ?><?= $h['new_status'] ? ' → ' . e(cal_status_label($h['new_status'])) : '' ?></td>
            <td data-label="Dates">
              <?php if ($h['old_start_date'] || $h['new_start_date']): ?>
                <?= $h['old_start_date'] ? e(format_date($h['old_start_date'], 'd M Y')) : '—' ?><?= $h['old_end_date'] ? ' – ' . e(format_date($h['old_end_date'], 'd M Y')) : '' ?>
                <?php if ($h['new_start_date']): ?> → <?= e(format_date($h['new_start_date'], 'd M Y')) ?><?= $h['new_end_date'] ? ' – ' . e(format_date($h['new_end_date'], 'd M Y')) : '' ?><?php endif; ?>
              <?php else: ?>—<?php endif; ?>
            </td>
            <td data-label="Reason"><?= e(trim(($h['reason'] ?? '') . ' ' . ($h['details'] ?? ''))) ?: '—' ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="form-note">No changes recorded yet.</p>
  <?php endif; ?>
</div>

<?php if ($isManager): ?>
<div class="panel" style="margin-top:20px;">
  <div class="panel-head"><h3>Parent Notifications</h3><span class="form-note"><?= count($notifications) ?> record<?= count($notifications) === 1 ? '' : 's' ?></span></div>
  <?php if ($notifications): ?>
    <div class="table-wrap" style="border:none;">
      <table class="data-table compact responsive-cards">
        <thead><tr><th>Parent</th><th>Channel</th><th>Update</th><th>Status</th><th>Sent</th><th>Error</th></tr></thead>
        <tbody>
        <?php foreach ($notifications as $n): ?>
          <tr>
            <td data-label="Parent"><?= e($n['parent_name'] ?? ('Parent #' . $n['parent_id'])) ?></td>
            <td data-label="Channel"><?= e(ucfirst($n['channel'])) ?></td>
            <td data-label="Update"><?= e(ucfirst($n['kind'])) ?></td>
            <td data-label="Status"><span class="badge badge-<?= $n['status'] === 'sent' ? 'success' : ($n['status'] === 'failed' ? 'danger' : 'warning') ?>"><?= e(ucfirst($n['status'])) ?></span></td>
            <td data-label="Sent"><?= $n['sent_at'] ? e(format_date($n['sent_at'], 'd M Y H:i')) : '—' ?></td>
            <td data-label="Error"><?= e($n['error_message'] ?? '—') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="form-note">No notifications have been sent for this activity.</p>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
