<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

$pageTitle = 'Edit Leadership Profile';
$activeSidebar = 'leadership';
$errors = [];
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

try {
    $leader = db_query('SELECT * FROM leadership WHERE id = ?', [$id])->fetch();
} catch (Throwable $e) {
    khs_log('app', 'Load leadership for edit failed: ' . $e->getMessage());
    $leader = null;
}
if (!$leader) {
    flash_set('error', 'Profile not found.');
    redirect('/admin/leadership/list.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name = clean($_POST['full_name'] ?? '');
    $position = clean($_POST['position'] ?? '');
    $category = in_array($_POST['category'] ?? '', ['administration', 'department', 'board'], true) ? $_POST['category'] : 'administration';
    $bio = clean($_POST['biography'] ?? '');
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if ($name === '' || $position === '') {
        $errors[] = 'Full name and position are required.';
    }

    if (!$errors) {
        $photoPath = $leader['photo_path'];
        $newImage = handle_upload('photo', 'facilities', ALLOWED_IMAGE_TYPES);
        if ($newImage) $photoPath = UPLOAD_URL . '/' . $newImage;
        try {
            db_query('UPDATE leadership SET full_name=?, position=?, category=?, photo_path=?, biography=?, sort_order=?, is_active=? WHERE id=?',
                [$name, $position, $category, $photoPath, $bio ?: null, $sortOrder, $isActive, $id]);
            audit('update', 'leadership', $id, $name);
            flash_set('success', 'Profile updated.');
            redirect('/admin/leadership/list.php');
        } catch (Throwable $e) {
            khs_log('database', 'Leadership update failed: ' . $e->getMessage());
            $errors[] = 'Could not update the profile. The error has been logged.';
        }
    }
    $leader = array_merge($leader, $_POST);
}
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Edit: <?= e($leader['full_name']) ?></h3><a href="<?= url('/admin/leadership/list.php') ?>" class="card-link">&larr; Back to list</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data" style="max-width:560px;">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <div class="form-row">
      <div class="form-group"><label for="full_name">Full Name</label><input id="full_name" name="full_name" type="text" maxlength="80" required value="<?= e($leader['full_name']) ?>"></div>
      <div class="form-group"><label for="position">Position</label><input id="position" name="position" type="text" maxlength="80" required value="<?= e($leader['position']) ?>"></div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="category">Category</label>
        <select id="category" name="category">
          <option value="administration" <?= $leader['category'] === 'administration' ? 'selected' : '' ?>>Administration</option>
          <option value="department" <?= $leader['category'] === 'department' ? 'selected' : '' ?>>Department Head</option>
          <option value="board" <?= $leader['category'] === 'board' ? 'selected' : '' ?>>Board of Management</option>
        </select>
      </div>
      <div class="form-group"><label for="sort_order">Display Order</label><input id="sort_order" name="sort_order" type="number" value="<?= e($leader['sort_order']) ?>"></div>
    </div>
    <div class="form-group">
      <label for="photo">Photo</label>
      <?php if ($leader['photo_path']): ?><img src="<?= e(upload_url($leader['photo_path'])) ?>" style="max-width:120px;border-radius:50%;margin-bottom:10px;display:block;"><?php endif; ?>
      <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
    </div>
    <div class="form-group"><label for="biography">Biography</label><textarea id="biography" name="biography" rows="4" maxlength="500"><?= e($leader['biography'] ?? '') ?></textarea></div>
    <label style="display:flex;align-items:center;gap:8px;font-weight:400;color:var(--color-text-muted);margin-bottom:16px;">
      <input type="checkbox" name="is_active" style="width:auto;" <?= $leader['is_active'] ? 'checked' : '' ?>> Visible on public site
    </label>
    <button type="submit" class="btn btn-primary">Update Profile</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
