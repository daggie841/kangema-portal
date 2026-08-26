<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

$pageTitle = 'Add History Milestone';
$activeSidebar = 'leadership';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $era = clean($_POST['era_label'] ?? '');
    $title = clean($_POST['title'] ?? '');
    $description = clean($_POST['description'] ?? '');
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);

    if ($era === '' || $title === '' || $description === '') {
        $errors[] = 'Era, title and description are required.';
    }

    if (!$errors) {
        try {
            db_query('INSERT INTO school_history (era_label, title, description, sort_order) VALUES (?,?,?,?)',
                [$era, $title, $description, $sortOrder]);
            audit('create', 'school_history', (int) db()->lastInsertId(), $title);
            flash_set('success', 'History milestone added.');
            redirect('/admin/leadership/list.php');
        } catch (Throwable $e) {
            khs_log('database', 'History insert failed: ' . $e->getMessage());
            $errors[] = 'Could not save the milestone. The error has been logged.';
        }
    }
}
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Add History Milestone</h3><a href="<?= url('/admin/leadership/list.php') ?>" class="card-link">&larr; Back to list</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" style="max-width:560px;">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group"><label for="era_label">Era Label</label><input id="era_label" name="era_label" type="text" maxlength="40" placeholder="e.g. 1962 or Founding Years" required></div>
      <div class="form-group"><label for="sort_order">Display Order</label><input id="sort_order" name="sort_order" type="number" value="0"></div>
    </div>
    <div class="form-group"><label for="title">Title</label><input id="title" name="title" type="text" maxlength="100" required></div>
    <div class="form-group"><label for="description">Description</label><textarea id="description" name="description" rows="4" maxlength="800" required></textarea></div>
    <button type="submit" class="btn btn-primary">Save Milestone</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
