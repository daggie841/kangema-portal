<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['alumni']);

$pageTitle = 'My Story';
$activeSidebar = 'myStory';
$errors = [];

$me = current_user();
$alumnus = null;
try {
    $alumnus = db_query('SELECT * FROM alumni WHERE user_id = ?', [$me['id']])->fetch();
} catch (Throwable $e) {
    khs_log('app', 'My story alumnus lookup failed: ' . $e->getMessage());
}
if (!$alumnus) {
    http_response_code(403);
    require __DIR__ . '/../../includes/admin_header.php';
    echo '<div class="panel"><p class="form-note">Your alumni record could not be found. Contact the school office.</p></div>';
    require __DIR__ . '/../../includes/admin_footer.php';
    exit;
}

$story = null;
try {
    $story = db_query('SELECT * FROM alumni_stories WHERE alumni_id = ?', [$alumnus['id']])->fetch();
} catch (Throwable $e) {
    khs_log('app', 'My story load failed: ' . $e->getMessage());
}

$isLocked = false;
if ($story && $story['status'] === 'submitted') {
    $isLocked = true; // waiting for school review; editing disabled
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $title = clean($_POST['title'] ?? '');
    $content = clean($_POST['content'] ?? '');
    $submit = isset($_POST['submit_for_review']);

    if ($story && $story['status'] === 'submitted') {
        $errors[] = 'Your story is already under review. You can edit it again once the school responds.';
    } elseif (trim($title) === '') {
        $errors[] = 'Please give your story a title.';
    } elseif (trim($content) === '') {
        $errors[] = 'Please write your story.';
    }

    if (!$errors) {
        $photo = $story['photo_path'] ?? null;
        $newPhoto = handle_upload('photo', 'alumni', ALLOWED_IMAGE_TYPES);
        if ($newPhoto) {
            $photo = $newPhoto;
        }
        // Keep editing photos-only change as draft unless they hit submit.
        $newStatus = $submit ? 'submitted' : ($story['status'] ?? 'draft');

        try {
            if (!$story) {
                db_query(
                    'INSERT INTO alumni_stories (alumni_id, title, content, photo_path, status, review_note) VALUES (?, ?, ?, ?, ?, NULL)',
                    [$alumnus['id'], $title, $content, $photo, $newStatus]
                );
                audit('create', 'alumni_stories', (int) db()->lastInsertId(), 'Story by ' . $alumnus['full_name']);
            } else {
                db_query(
                    'UPDATE alumni_stories SET title = ?, content = ?, photo_path = ?, status = ?, review_note = NULL WHERE id = ?',
                    [$title, $content, $photo, $newStatus, $story['id']]
                );
                audit('update', 'alumni_stories', $story['id'], 'Story updated by ' . $alumnus['full_name']);
            }
            if ($submit) {
                notify_admins(
                    "New alumni story submitted: " . mb_substr($title, 0, 80),
                    $alumnus['full_name'] . " (Class of " . (int) $alumnus['graduation_year'] . ") submitted a story for review.",
                    'general',
                    '/admin/alumni/stories.php',
                    'content_manager'
                );
                flash_set('success', 'Your story has been submitted for review. The school will review and publish it.');
            } else {
                flash_set('success', 'Your story has been saved.');
            }
            redirect('/admin/alumni/my_story.php');
        } catch (Throwable $e) {
            khs_log('app', 'My story save failed: ' . $e->getMessage());
            $errors[] = 'Could not save your story. The error has been logged.';
        }
    }
}

$statusBadge = match ($story['status'] ?? 'draft') {
    'published' => 'badge-success',
    'submitted' => 'badge-warning',
    'rejected' => 'badge-danger',
    default => 'badge-info',
};

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>My Alumni Story</h3>
    <span class="badge <?= $statusBadge ?>"><?= ucfirst($story['status'] ?? 'draft') ?></span>
  </div>

  <?php if ($story && $story['status'] === 'published'): ?>
    <p class="form-note" style="margin-bottom:16px;">Your story is published and visible on the Alumni page. You can still edit it — changes apply after the school approves them again.</p>
  <?php elseif ($story && $story['status'] === 'submitted'): ?>
    <p class="form-note" style="margin-bottom:16px;">Your story is with the school for review. Editing is temporarily locked until they respond.</p>
  <?php endif; ?>

  <?php if ($story && $story['status'] === 'rejected' && $story['review_note']): ?>
    <div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);">
      School feedback: <?= e($story['review_note']) ?>. Please revise your story and resubmit.
    </div>
  <?php endif; ?>

  <?php foreach ($errors as $err): ?>
    <div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div>
  <?php endforeach; ?>

  <form method="post" enctype="multipart/form-data" style="max-width:720px;">
    <?= csrf_field() ?>
    <div class="form-group">
      <label for="t-title">Story Title</label>
      <input id="t-title" name="title" type="text" maxlength="200" required value="<?= e($_POST['title'] ?? $story['title'] ?? '') ?>" <?= $isLocked ? 'disabled' : '' ?>>
    </div>
    <div class="form-group">
      <label for="t-photo">Photo (optional)</label>
      <?php $curPhoto = $_POST['photo'] ?? ($story['photo_path'] ?? ''); ?>
      <?php if ($curPhoto): ?><img src="<?= e(upload_url($curPhoto)) ?>" alt="" style="max-width:160px;border-radius:8px;margin-bottom:8px;display:block;"><?php endif; ?>
      <input id="t-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" <?= $isLocked ? 'disabled' : '' ?>>
    </div>
    <div class="form-group">
      <label for="t-content">Your Story</label>
      <textarea id="t-content" name="content" rows="8" maxlength="5000" required placeholder="Share your journey since leaving Kangema High School..." <?= $isLocked ? 'disabled' : '' ?>><?= e($_POST['content'] ?? $story['content'] ?? '') ?></textarea>
      <p class="form-note">You have one story. It will be reviewed by the school before it is published.</p>
    </div>
    <?php if (!$isLocked): ?>
      <button type="submit" class="btn btn-ghost">Save Draft</button>
      <button type="submit" name="submit_for_review" value="1" class="btn btn-primary" style="margin-left:10px;" <?= $story && $story['status'] === 'published' ? 'onclick="return confirm(\'Resubmit your published story for review after these changes?\');"' : '' ?>>Submit for Review</button>
    <?php endif; ?>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>