<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

$pageTitle = 'Alumni Stories';
$activeSidebar = 'alumniStories';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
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
                khs_mail($owner['email'], 'Your alumni story is published', "Dear {$owner['full_name']},\n\nYour story \"{$story['title']}\" has been approved and is now live on the " . setting('school_name') . " alumni page.\n\nAsante sana!\n— " . setting('school_name'));
            }
            flash_set('success', 'Story approved and published.');
        } elseif ($action === 'reject') {
            db_query("UPDATE alumni_stories SET status = 'rejected', review_note = ?, published_at = NULL WHERE id = ?", [$note ?: 'Needs revision', $id]);
            audit('reject', 'alumni_stories', $id, 'Story rejected: ' . ($note ?: ''));
            $owner = db_query('SELECT full_name, email FROM alumni WHERE id = ?', [$story['alumni_id']])->fetch();
            if ($owner) {
                khs_mail($owner['email'], 'Your alumni story needs revision', "Dear {$owner['full_name']},\n\nYour story \"{$story['title']}\" needs some changes before it can be published.\n\nFeedback: " . ($note ?: 'No specific feedback given.') . "\n\nPlease sign in and update it, then resubmit.\n\n— " . setting('school_name'));
            }
            flash_set('success', 'Story rejected with feedback sent to the alumnus.');
        }
    } catch (Throwable $e) {
        khs_log('app', 'Alumni story action failed: ' . $e->getMessage());
        flash_set('error', 'Action failed. The error has been logged.');
    }
    redirect('/admin/alumni/stories.php');
}

try {
    $stories = db_query(
        'SELECT s.*, a.full_name, a.graduation_year, a.class_stream, a.email
         FROM alumni_stories s JOIN alumni a ON a.id = s.alumni_id
         ORDER BY FIELD(s.status, "submitted", "draft", "rejected", "published"), s.updated_at DESC'
    )->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Alumni stories list query failed: ' . $e->getMessage());
    $stories = [];
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>Alumni Stories (<?= count($stories) ?>)</h3>
    <a href="<?= url('/admin/alumni/list.php') ?>" class="btn btn-ghost btn-sm">Applications</a>
  </div>
  <p class="form-note">Review stories submitted by alumni. Only <strong>published</strong> stories are shown publicly. Rejected stories go back to the alumnus for revision with your feedback.</p>
  <?php if ($stories): foreach ($stories as $s):
    $badge = match ($s['status']) {
        'published' => 'badge-success',
        'rejected' => 'badge-danger',
        'submitted' => 'badge-warning',
        default => 'badge-info',
    };
  ?>
  <div class="panel" style="margin-bottom:14px;box-shadow:none;">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;">
      <div>
        <h3 style="margin:0;"><?= e($s['title']) ?></h3>
        <p style="margin:4px 0 0;color:var(--color-text-muted);font-size:0.85rem;">
          <?= e($s['full_name']) ?> &middot; Class of <?= e($s['graduation_year']) ?><?= $s['class_stream'] ? ' &middot; ' . e($s['class_stream']) : '' ?><?= $s['published_at'] ? ' &middot; Published ' . e(format_date($s['published_at'], 'd M Y')) : '' ?>
        </p>
      </div>
      <span class="badge <?= $badge ?>"><?= ucfirst($s['status']) ?></span>
    </div>
    <?php if ($s['photo_path']): ?><img src="<?= e(upload_url($s['photo_path'])) ?>" alt="" style="max-width:160px;border-radius:8px;margin:10px 0;"><?php endif; ?>
    <p style="margin:10px 0 0;font-size:0.95rem;"><?= nl2br(e($s['content'])) ?></p>
    <?php if ($s['status'] === 'rejected' && $s['review_note']): ?>
      <p class="form-note" style="margin-top:8px;"><strong>Feedback sent:</strong> <?= e($s['review_note']) ?></p>
    <?php endif; ?>
    <div style="display:flex;gap:14px;margin-top:12px;align-items:center;flex-wrap:wrap;">
      <?php if ($s['status'] !== 'published'): ?>
        <form method="post" style="display:inline;">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
          <input type="hidden" name="action" value="approve">
          <button type="submit" class="btn btn-primary btn-sm" data-confirm="Approve and publish this story publicly?">Approve &amp; Publish</button>
        </form>
      <?php endif; ?>
      <form method="post" style="display:flex;gap:8px;align-items:center;flex:1;max-width:480px;" onsubmit="return confirm('Reject this story and send feedback to the alumnus?');">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
        <input type="hidden" name="action" value="reject">
        <input type="text" name="review_note" placeholder="Feedback for revision (required on rejection)" maxlength="255" value="" style="flex:1;min-width:180px;">
        <button type="submit" class="btn btn-ghost btn-sm">Reject</button>
      </form>
    </div>
  </div>
  <?php endforeach; else: ?><p class="form-note">No alumni stories yet.</p><?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>