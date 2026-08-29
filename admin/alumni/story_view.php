<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

$pageTitle = 'Story Review';
$activeSidebar = 'alumniStories';

$id = max(0, (int) ($_GET['id'] ?? 0));
$backPage = max(1, (int) ($_GET['page'] ?? 1));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    $note = clean($_POST['review_note'] ?? '');
    try {
        $story = db_query('SELECT * FROM alumni_stories WHERE id = ?', [$id])->fetch();
        if (!$story) {
            throw new RuntimeException('Story not found');
        }
        if ($action === 'approve') {
            db_query("UPDATE alumni_stories SET status = 'published', review_note = NULL, published_at = COALESCE(published_at, NOW()) WHERE id = ?", [$id]);
            audit('approve', 'alumni_stories', $id, 'Story published');
            $owner = db_query('SELECT full_name, email FROM alumni WHERE id = ?', [$story['alumni_id']])->fetch();
            if ($owner) {
                khs_mail($owner['email'], 'Your alumni story is published', "Dear {$owner['full_name']},\n\nYour story \"" . $story['title'] . "\" has been approved and is now live on the " . setting('school_name') . " alumni page.\n\nAsante sana!\n— " . setting('school_name'));
            }
            flash_set('success', 'Story approved and published.');
        } elseif ($action === 'reject') {
            db_query("UPDATE alumni_stories SET status = 'rejected', review_note = ?, published_at = NULL WHERE id = ?", [$note ?: 'Needs revision', $id]);
            audit('reject', 'alumni_stories', $id, 'Story rejected: ' . ($note ?: ''));
            $owner = db_query('SELECT full_name, email FROM alumni WHERE id = ?', [$story['alumni_id']])->fetch();
            if ($owner) {
                khs_mail($owner['email'], 'Your alumni story needs revision', "Dear {$owner['full_name']},\n\nYour story \"" . $story['title'] . "\" needs some changes before it can be published.\n\nFeedback: " . ($note ?: 'No specific feedback given.') . "\n\nPlease sign in and update it, then resubmit.\n\n— " . setting('school_name'));
            }
            flash_set('success', 'Story rejected with feedback sent to the alumnus.');
        }
    } catch (Throwable $e) {
        khs_log('app', 'Alumni story action failed: ' . $e->getMessage());
        flash_set('error', 'Action failed. The error has been logged.');
    }
    redirect('/admin/alumni/story_view.php?id=' . $id . '&page=' . $backPage);
}

try {
    $s = db_query(
        'SELECT s.*, a.full_name, a.email, a.graduation_year, a.class_stream
         FROM alumni_stories s JOIN alumni a ON a.id = s.alumni_id
         WHERE s.id = ?',
        [$id]
    )->fetch();
} catch (Throwable $e) {
    khs_log('app', 'Alumni story detail query failed: ' . $e->getMessage());
    $s = false;
}

if (!$s) {
    flash_set('error', 'Story not found.');
    redirect('/admin/alumni/stories.php?page=' . $backPage);
}

$badge = match ($s['status']) {
    'published' => 'badge-success',
    'rejected' => 'badge-danger',
    'submitted' => 'badge-warning',
    default => 'badge-info',
};

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3><?= e($s['title']) ?></h3>
    <a href="<?= url('/admin/alumni/stories.php?page=' . $backPage) ?>" class="btn btn-ghost btn-sm">&larr; Back to stories</a>
  </div>
  <p style="color:var(--color-text-muted);font-size:0.85rem;">
    <?= e($s['full_name']) ?> &middot; Class of <?= e($s['graduation_year']) ?><?= $s['class_stream'] ? ' &middot; ' . e($s['class_stream']) : '' ?>
    <?= $s['published_at'] ? ' &middot; Published ' . e(format_date($s['published_at'], 'd M Y')) : '' ?>
    &middot; Last updated <?= e(format_date($s['updated_at'], 'd M Y')) ?>
  </p>
  <p><span class="badge <?= $badge ?>"><?= ucfirst($s['status']) ?></span></p>
  <?php if ($s['photo_path']): ?>
    <img src="<?= e(upload_url($s['photo_path'])) ?>" alt="<?= e($s['title']) ?>" style="max-width:220px;border-radius:8px;margin:10px 0;">
  <?php endif; ?>
  <p style="margin:10px 0 0;font-size:1rem;line-height:1.7;"><?= nl2br(e($s['content'])) ?></p>
  <?php if ($s['status'] === 'rejected' && $s['review_note']): ?>
    <p class="form-note" style="margin-top:12px;"><strong>Feedback sent:</strong> <?= e($s['review_note']) ?></p>
  <?php endif; ?>
  <?php if ($s['status'] === 'published'): ?>
    <div style="margin-top:16px;">
      <a href="<?= url('/pages/alumni.php') ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm">View on site</a>
    </div>
  <?php else: ?>
  <hr style="border:none;border-top:1px solid var(--color-border);margin:18px 0;">
  <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap;">
    <form method="post" style="display:inline;">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
      <input type="hidden" name="action" value="approve">
      <button type="submit" class="btn btn-primary btn-sm" data-confirm="Approve and publish this story publicly?">Approve &amp; Publish</button>
    </form>
    <form method="post" style="display:flex;gap:8px;align-items:center;flex:1;max-width:480px;" onsubmit="return confirm('Reject this story and send feedback to the alumnus?');">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
      <input type="hidden" name="action" value="reject">
      <input type="text" name="review_note" placeholder="Feedback for revision (required on rejection)" maxlength="255" value="" style="flex:1;min-width:180px;">
      <button type="submit" class="btn btn-ghost btn-sm">Reject</button>
    </form>
  </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>