<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/calendar.php';
require_role(['academic_manager']);

$pageTitle = 'Approval Queue';
$activeSidebar = 'calApprovals';

$pending = [];
$approved = [];
try {
    $pending = db_query(
        "SELECT e.*, c.name AS category_name, c.color AS category_color, u.full_name AS creator_name
         FROM calendar_events e
         LEFT JOIN calendar_event_categories c ON c.id = e.category_id
         LEFT JOIN users u ON u.id = e.created_by
         WHERE e.status = 'pending'
         ORDER BY e.submitted_at ASC, e.start_date ASC"
    )->fetchAll();
    $approved = db_query(
        "SELECT e.*, c.name AS category_name, c.color AS category_color, u.full_name AS creator_name
         FROM calendar_events e
         LEFT JOIN calendar_event_categories c ON c.id = e.category_id
         LEFT JOIN users u ON u.id = e.created_by
         WHERE e.status = 'approved'
         ORDER BY e.start_date ASC"
    )->fetchAll();
} catch (Throwable $e) {
    khs_log('calendar', 'Approval queue query failed: ' . $e->getMessage());
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>Awaiting Review (<?= count($pending) ?>)</h3>
    <a class="card-link" href="<?= url('/admin/calendar/events.php') ?>">All activities</a>
  </div>
  <p class="form-note">Approving confirms the activity is correct. Publishing is a separate step that makes it visible on the school calendar and notifies parents when enabled.</p>

  <?php foreach ($pending as $ev): $targets = cal_event_targets((int) $ev['id']); ?>
    <div class="panel" style="background:var(--color-surface-alt);box-shadow:none;margin-bottom:14px;">
      <div class="panel-head" style="margin-bottom:6px;">
        <h4 style="margin:0;"><a href="<?= url('/admin/calendar/event_view.php') ?>?id=<?= (int) $ev['id'] ?>"><?= e($ev['title']) ?></a></h4>
        <span class="badge badge-<?= e(cal_status_class($ev['status'])) ?>"><?= e(cal_status_label($ev['status'])) ?></span>
      </div>
      <p class="form-note" style="margin-top:0;">
        Submitted <?= e(format_date($ev['submitted_at'], 'd M Y H:i')) ?> by <?= e($ev['creator_name'] ?? 'Unknown') ?> ·
        <?= e(cal_event_when($ev)) ?> · <?= e(cal_term_label((int) $ev['term'], (int) $ev['year'])) ?> ·
        <?= e(cal_visibility_label($ev['visibility'])) ?> · <?= e(cal_target_summary($ev, $targets)) ?>
        <?php if ($ev['category_name']): ?> · <span class="badge" style="background:<?= e($ev['category_color'] ?: '#5c6560') ?>;color:#fff;"><?= e($ev['category_name']) ?></span><?php endif; ?>
      </p>
      <?php if (!empty($ev['description'])): ?><p style="white-space:pre-line;"><?= e($ev['description']) ?></p><?php endif; ?>
      <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-start;">
        <form method="post" action="<?= url('/admin/calendar/action.php') ?>">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $ev['id'] ?>"><input type="hidden" name="action" value="approve"><input type="hidden" name="return" value="approvals">
          <button type="submit" class="btn btn-primary btn-sm">Approve</button>
        </form>
        <form method="post" action="<?= url('/admin/calendar/action.php') ?>">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $ev['id'] ?>"><input type="hidden" name="action" value="publish"><input type="hidden" name="return" value="approvals">
          <button type="submit" class="btn btn-danger btn-sm">Approve &amp; Publish</button>
        </form>
        <form method="post" action="<?= url('/admin/calendar/action.php') ?>" style="display:flex;gap:8px;align-items:center;">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $ev['id'] ?>"><input type="hidden" name="action" value="reject"><input type="hidden" name="return" value="approvals">
          <input type="text" name="reason" placeholder="Reason for rejection" required style="min-width:220px;">
          <button type="submit" class="btn btn-ghost btn-sm">Reject</button>
        </form>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (!$pending): ?><p class="form-note">Nothing is waiting for review.</p><?php endif; ?>
</div>

<div class="panel" style="margin-top:20px;">
  <div class="panel-head"><h3>Approved, Not Yet Published (<?= count($approved) ?>)</h3></div>
  <?php if ($approved): ?>
    <div class="table-wrap">
      <table class="data-table responsive-cards">
        <thead><tr><th>Dates</th><th>Activity</th><th>Period</th><th>Visibility</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($approved as $ev): ?>
          <tr>
            <td data-label="Dates"><?= e(cal_event_when($ev)) ?></td>
            <td data-label="Activity"><a href="<?= url('/admin/calendar/event_view.php') ?>?id=<?= (int) $ev['id'] ?>"><?= e($ev['title']) ?></a></td>
            <td data-label="Period">Term <?= (int) $ev['term'] ?> · <?= (int) $ev['year'] ?></td>
            <td data-label="Visibility"><?= e(cal_visibility_label($ev['visibility'])) ?></td>
            <td>
              <form method="post" action="<?= url('/admin/calendar/action.php') ?>">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $ev['id'] ?>"><input type="hidden" name="action" value="publish"><input type="hidden" name="return" value="approvals">
                <button type="submit" class="btn btn-danger btn-sm">Publish</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="form-note">No approved activities are waiting to be published.</p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
