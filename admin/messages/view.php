<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

$pageTitle = 'View Message';
$activeSidebar = 'messages';
$id = (int) ($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $status = in_array($_POST['status'] ?? '', ['unread', 'read', 'replied'], true) ? $_POST['status'] : 'read';
    try {
        db_query('UPDATE contact_messages SET status = ? WHERE id = ?', [$status, $id]);
        audit('update', 'contact_messages', $id, "status=$status");
        flash_set('success', 'Message status updated.');
    } catch (Throwable $e) {
        khs_log('database', 'Message status update failed: ' . $e->getMessage());
        flash_set('error', 'Could not update the message. The error has been logged.');
    }
    redirect('/admin/messages/list.php');
}

try {
    $message = db_query('SELECT * FROM contact_messages WHERE id = ?', [$id])->fetch();
    if ($message && $message['status'] === 'unread') {
        db_query("UPDATE contact_messages SET status='read' WHERE id=?", [$id]);
        $message['status'] = 'read';
    }
} catch (Throwable $e) {
    khs_log('database', 'Load message failed: ' . $e->getMessage());
    $message = null;
}
if (!$message) {
    flash_set('error', 'Message not found.');
    redirect('/admin/messages/list.php');
}
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel" style="max-width:640px;">
  <div class="panel-head"><h3><?= e($message['subject']) ?></h3><a href="<?= url('/admin/messages/list.php') ?>" class="card-link">&larr; Back to list</a></div>
  <p><strong>From:</strong> <?= e($message['full_name']) ?> &lt;<?= e($message['email']) ?>&gt;<?= $message['phone'] ? ' &middot; ' . e($message['phone']) : '' ?></p>
  <p><strong>Received:</strong> <?= e(format_date($message['created_at'], 'd M Y, g:i A')) ?></p>
  <div class="panel" style="background:var(--color-surface-alt);margin:16px 0;"><?= nl2br(e($message['message'])) ?></div>
  <form method="post">
    <?= csrf_field() ?>
    <div class="form-group">
      <label for="status">Status</label>
      <select id="status" name="status">
        <option value="unread" <?= $message['status'] === 'unread' ? 'selected' : '' ?>>Unread</option>
        <option value="read" <?= $message['status'] === 'read' ? 'selected' : '' ?>>Read</option>
        <option value="replied" <?= $message['status'] === 'replied' ? 'selected' : '' ?>>Replied</option>
      </select>
    </div>
    <button type="submit" class="btn btn-primary">Update Status</button>
    <a href="mailto:<?= e($message['email']) ?>?subject=Re: <?= rawurlencode($message['subject']) ?>" class="btn btn-ghost">Reply by Email</a>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
