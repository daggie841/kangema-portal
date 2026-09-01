<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

require_once __DIR__ . '/../../email/newsletter.php';

$pageTitle = 'Upload Photo';
$activeSidebar = 'gallery';
$errors = [];

try {
    $categories = db_query('SELECT id, name FROM gallery_categories ORDER BY name')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Load gallery categories failed: ' . $e->getMessage());
    $categories = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $title = clean($_POST['title'] ?? '');
    $description = clean($_POST['description'] ?? '');
    $categoryId = (int) ($_POST['category_id'] ?? 0) ?: null;

    if ($title === '') {
        $errors[] = 'Please provide a title for the photo.';
    }

    $image = handle_upload('image', 'gallery', ALLOWED_IMAGE_TYPES);
    if (!$image) {
        $errors[] = 'Please choose a valid image file (JPEG, PNG or WEBP, max 5MB).';
    }

    if (!$errors) {
        try {
            db_query(
                'INSERT INTO gallery (title, description, image_path, category_id, uploaded_by) VALUES (?,?,?,?,?)',
                [$title, $description ?: null, $image, $categoryId, current_user()['id']]
            );
            audit('create', 'gallery', (int) db()->lastInsertId(), $title);
            nl_notify("New photo added: {$title}", "Kangema High School added a new photo to the gallery:\n\n{$title}\n\nView the gallery for more.");
            flash_set('success', 'Photo uploaded.');
            redirect('/admin/gallery/list.php');
        } catch (Throwable $e) {
            khs_log('database', 'Gallery insert failed: ' . $e->getMessage());
            $errors[] = 'Could not save the photo record. The error has been logged.';
        }
    }
}
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Upload Photo</h3><a href="<?= url('/admin/gallery/list.php') ?>" class="card-link">&larr; Back to gallery</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data" style="max-width:520px;">
    <?= csrf_field() ?>
    <div class="form-group"><label for="title">Title</label><input id="title" name="title" type="text" maxlength="100" required></div>
    <div class="form-group">
      <label for="category_id">Category</label>
      <select id="category_id" name="category_id">
        <option value="">— Uncategorised —</option>
        <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><label for="description">Description (optional)</label><input id="description" name="description" type="text" maxlength="120"></div>
    <div class="form-group"><label for="image">Image File</label><input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" required data-preview="#preview"><img id="preview" style="display:none;max-width:240px;margin-top:10px;border-radius:8px;"></div>
    <button type="submit" class="btn btn-primary">Upload</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
