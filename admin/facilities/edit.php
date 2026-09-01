<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

require_once __DIR__ . '/../../email/newsletter.php';

$pageTitle = 'Edit Facility';
$activeSidebar = 'facilities';
$errors = [];
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

try {
    $facility = db_query('SELECT * FROM facilities WHERE id = ?', [$id])->fetch();
} catch (Throwable $e) {
    khs_log('app', 'Load facility for edit failed: ' . $e->getMessage());
    $facility = null;
}
if (!$facility) {
    flash_set('error', 'Facility not found.');
    redirect('/admin/facilities/list.php');
}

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
        $imagePath = $facility['cover_image'];
        $newImage = handle_upload('cover_image', 'facilities', ALLOWED_IMAGE_TYPES);
        if ($newImage) $imagePath = $newImage;
        try {
            db_query('UPDATE facilities SET name=?, description=?, status=?, cover_image=?, date_added=? WHERE id=?',
                [$name, $description ?: null, $status, $imagePath, $dateAdded, $id]);
            audit('update', 'facilities', $id, $name);
            if ($status !== 'planned') {
                nl_notify("Facility updated: {$name}", "Kangema High School updated a facility:\n\n{$name}\nStatus: " . ucfirst(str_replace('_', ' ', $status)) . "\n\nSee the facilities page for details.");
            }
            flash_set('success', 'Facility updated.');
            redirect('/admin/facilities/list.php');
        } catch (Throwable $e) {
            khs_log('database', 'Facility update failed: ' . $e->getMessage());
            $errors[] = 'Could not update the facility. The error has been logged.';
        }
    }
    $facility = array_merge($facility, $_POST);
}
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Edit: <?= e($facility['name']) ?></h3><a href="<?= url('/admin/facilities/list.php') ?>" class="card-link">&larr; Back to list</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data" style="max-width:560px;">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <div class="form-group"><label for="name">Facility Name</label><input id="name" name="name" type="text" maxlength="80" required value="<?= e($facility['name']) ?>"></div>
    <div class="form-group"><label for="description">Description</label><textarea id="description" name="description" rows="4" maxlength="300"><?= e($facility['description'] ?? '') ?></textarea></div>
    <div class="form-row">
      <div class="form-group">
        <label for="status">Status</label>
        <select id="status" name="status">
          <option value="operational" <?= $facility['status'] === 'operational' ? 'selected' : '' ?>>Operational</option>
          <option value="upgrade_in_progress" <?= $facility['status'] === 'upgrade_in_progress' ? 'selected' : '' ?>>Upgrade in Progress</option>
          <option value="planned" <?= $facility['status'] === 'planned' ? 'selected' : '' ?>>Planned</option>
        </select>
      </div>
      <div class="form-group"><label for="date_added">Date Added</label><input id="date_added" name="date_added" type="date" value="<?= e($facility['date_added'] ?? '') ?>"></div>
    </div>
    <div class="form-group">
      <label for="cover_image">Cover Image</label>
      <?php if ($facility['cover_image']): ?><img src="<?= e(upload_url($facility['cover_image'])) ?>" style="max-width:200px;border-radius:8px;margin-bottom:10px;display:block;"><?php endif; ?>
      <input id="cover_image" name="cover_image" type="file" accept="image/jpeg,image/png,image/webp">
    </div>
    <button type="submit" class="btn btn-primary">Update Facility</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
