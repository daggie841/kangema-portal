<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$pageTitle = 'My Profile';
$activeSidebar = 'myProfile';
$errors = [];
$me = current_user();
$storedPath = '';

try {
    $row = db_query('SELECT profile_photo FROM users WHERE id = ?', [(int) $me['id']])->fetch();
    $storedPath = (string) ($row['profile_photo'] ?? '');
} catch (Throwable $e) {
    khs_log('database', 'Profile photo load failed: ' . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'remove') {
        // Clear the photo (no file upload involved).
        try {
            db_query('UPDATE users SET profile_photo = NULL WHERE id = ?', [(int) $me['id']]);
            audit('update', 'users', (int) $me['id'], 'Profile photo removed by self');
            flash_set('success', 'Your profile photo was removed.');
        } catch (Throwable $e) {
            khs_log('database', 'Profile photo remove failed: ' . $e->getMessage());
            $errors[] = 'Could not remove your photo. The error has been logged.';
        }
        if (!$errors) {
            redirect('/admin/my_profile.php');
        }
    } else { // save / change photo
        $uploaded = handle_upload('photo', 'profiles', ALLOWED_IMAGE_TYPES);
        if (!empty($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE && $uploaded === null) {
            $errors[] = 'The photo could not be uploaded. Please use a valid JPEG, PNG, or WEBP image (max ' . round(MAX_UPLOAD_BYTES / (1024 * 1024)) . 'MB).';
        }
        if ($uploaded !== null) {
            try {
                db_query('UPDATE users SET profile_photo = ?, updated_at = NOW() WHERE id = ?', [$uploaded, (int) $me['id']]);
                audit('update', 'users', (int) $me['id'], 'Profile photo uploaded by self');
                flash_set('success', 'Your profile photo was saved.');
            } catch (Throwable $e) {
                khs_log('database', 'Profile photo save failed: ' . $e->getMessage());
                $errors[] = 'Could not save your photo. The error has been logged.';
            }
        } elseif (empty($_FILES['photo'])) {
            $errors[] = 'Please choose a photo to upload.';
        }
        if (!$errors) {
            redirect('/admin/my_profile.php');
        }
    }
}

require __DIR__ . '/../includes/admin_header.php';
$hadPhoto = $storedPath !== '';
?>
<div class="panel">
  <div class="panel-head"><h3>My Profile</h3></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data" style="max-width:520px;">
    <?= csrf_field() ?>
    <div class="form-group">
      <label>Profile photo (shown in the admin menu bar)</label>
      <div style="display:flex;align-items:center;gap:16px;margin-bottom:10px;">
        <?php if ($hadPhoto): ?>
          <img src="<?= e(upload_url($storedPath)) ?>" alt="Current profile photo" style="width:72px;height:72px;border-radius:50%;object-fit:cover;border:1px solid var(--color-border);">
        <?php else: ?>
          <div style="width:72px;height:72px;border-radius:50%;background:var(--color-primary-tint);color:var(--color-primary);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.2rem;"><?= e(strtoupper(substr($me['name'] ?? '?', 0, 2))) ?></div>
        <?php endif; ?>
        <div style="display:flex;flex-direction:column;gap:8px;">
          <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
          <button type="submit" name="action" value="save" class="btn btn-primary btn-sm" style="align-self:flex-start;">Upload photo</button>
        </div>
      </div>
      <?php if ($hadPhoto): ?>
        <button type="submit" name="action" value="remove" class="btn btn-sm btn-ghost" style="color:var(--color-danger);" onclick="return confirm('Remove your profile photo?')">Remove photo</button>
      <?php endif; ?>
      <p class="form-note">JPEG, PNG, or WEBP. The photo will be resized to fit and shown as a round thumbnail.</p>
    </div>
  </form>
</div>
<div class="panel">
  <div class="panel-head"><h3>Account</h3></div>
  <p style="margin:0 0 12px 0;">Name: <strong><?= e($me['name'] ?? '') ?></strong></p>
  <p style="margin:0 0 12px 0;">Username: <strong><?= e($me['username'] ?? '') ?></strong></p>
  <p style="margin:0 0 12px 0;">Role: <strong><?= e(ucwords(str_replace('_', ' ', $me['role'] ?? ''))) ?></strong></p>
  <a href="<?= url('/admin/my_password.php') ?>" class="btn btn-ghost btn-sm">Change Password</a>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>