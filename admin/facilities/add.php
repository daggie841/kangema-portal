<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

require_once __DIR__ . '/../../email/newsletter.php';

$pageTitle = 'Add Facility';
$activeSidebar = 'facilities';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name = clean($_POST['name'] ?? '');
    $description = clean($_POST['description'] ?? '');
    $status = in_array($_POST['status'] ?? '', ['operational', 'upgrade_in_progress', 'planned'], true) ? $_POST['status'] : 'operational';
    $dateAdded = $_POST['date_added'] ?: null;

    if ($name === '') {
        $errors[] = 'Facility name is required.';
    }

    if (!$errors) {
        $image = handle_upload('cover_image', 'facilities', ALLOWED_IMAGE_TYPES);
        $imagePath = $image ?: null;
        try {
            db_query('INSERT INTO facilities (name, description, status, cover_image, date_added) VALUES (?,?,?,?,?)',
                [$name, $description ?: null, $status, $imagePath, $dateAdded]);
            audit('create', 'facilities', (int) db()->lastInsertId(), $name);
            nl_notify("Facility added: {$name}", "Kangema High School added a facility:\n\n{$name}\n\n" . ($description ?: '') . "\n\nFind out more on the facilities page.");
            flash_set('success', 'Facility added.');
            redirect('/admin/facilities/list.php');
        } catch (Throwable $e) {
            khs_log('database', 'Facility insert failed: ' . $e->getMessage());
            $errors[] = 'Could not save the facility. The error has been logged.';
        }
    }
}
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Add Facility</h3><a href="<?= url('/admin/facilities/list.php') ?>" class="card-link">&larr; Back to list</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data" style="max-width:560px;">
    <?= csrf_field() ?>
    <div class="form-group"><label for="name">Facility Name</label><input id="name" name="name" type="text" maxlength="80" required></div>
    <div class="form-group"><label for="description">Description</label><textarea id="description" name="description" rows="4" maxlength="300"></textarea></div>
    <div class="form-row">
      <div class="form-group">
        <label for="status">Status</label>
        <select id="status" name="status">
          <option value="operational">Operational</option>
          <option value="upgrade_in_progress">Upgrade in Progress</option>
          <option value="planned">Planned</option>
        </select>
      </div>
      <div class="form-group"><label for="date_added">Date Added</label><input id="date_added" name="date_added" type="date"></div>
    </div>
    <div class="form-group"><label for="cover_image">Cover Image</label><input id="cover_image" name="cover_image" type="file" accept="image/jpeg,image/png,image/webp" data-preview="#preview"><img id="preview" style="display:none;max-width:220px;margin-top:10px;border-radius:8px;"></div>
    <button type="submit" class="btn btn-primary">Save Facility</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
