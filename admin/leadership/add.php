<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

$pageTitle = 'Add Leadership Profile';
$activeSidebar = 'leadership';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name = clean($_POST['full_name'] ?? '');
    $position = clean($_POST['position'] ?? '');
    $category = in_array($_POST['category'] ?? '', ['administration', 'department', 'board'], true) ? $_POST['category'] : 'administration';
    $bio = clean($_POST['biography'] ?? '');
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);

    if ($name === '' || $position === '') {
        $errors[] = 'Full name and position are required.';
    }

    if (!$errors) {
        $image = handle_upload('photo', 'facilities', ALLOWED_IMAGE_TYPES);
        $photoPath = $image ? UPLOAD_URL . '/' . $image : null;
        try {
            db_query('INSERT INTO leadership (full_name, position, category, photo_path, biography, sort_order) VALUES (?,?,?,?,?,?)',
                [$name, $position, $category, $photoPath, $bio ?: null, $sortOrder]);
            audit('create', 'leadership', (int) db()->lastInsertId(), $name);
            flash_set('success', 'Leadership profile added.');
            redirect('/admin/leadership/list.php');
        } catch (Throwable $e) {
            khs_log('database', 'Leadership insert failed: ' . $e->getMessage());
            $errors[] = 'Could not save the profile. The error has been logged.';
        }
    }
}
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Add Leadership Profile</h3><a href="<?= url('/admin/leadership/list.php') ?>" class="card-link">&larr; Back to list</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data" style="max-width:560px;">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group"><label for="full_name">Full Name</label><input id="full_name" name="full_name" type="text" maxlength="80" required></div>
      <div class="form-group"><label for="position">Position</label><input id="position" name="position" type="text" maxlength="80" required></div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="category">Category</label>
        <select id="category" name="category">
          <option value="administration">Administration</option>
          <option value="department">Department Head</option>
          <option value="board">Board of Management</option>
        </select>
      </div>
      <div class="form-group"><label for="sort_order">Display Order</label><input id="sort_order" name="sort_order" type="number" value="0"></div>
    </div>
    <div class="form-group"><label for="photo">Photo</label><input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" data-preview="#preview"><img id="preview" style="display:none;max-width:160px;margin-top:10px;border-radius:50%;"></div>
    <div class="form-group"><label for="biography">Biography</label><textarea id="biography" name="biography" rows="4" maxlength="500"></textarea></div>
    <button type="submit" class="btn btn-primary">Save Profile</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
