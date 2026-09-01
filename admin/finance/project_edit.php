<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'finance_manager']);

$pageTitle = 'Edit Project';
$activeSidebar = 'finance';
$errors = [];
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

try {
    $project = db_query('SELECT * FROM development_projects WHERE id = ?', [$id])->fetch();
} catch (Throwable $e) {
    khs_log('database', 'Project load failed: ' . $e->getMessage());
    $project = null;
}

if (!$project) {
    flash_set('error', 'Project not found.');
    redirect('/admin/finance/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name = clean($_POST['name'] ?? '');
    $description = clean($_POST['description'] ?? '');
    $cost = (float) ($_POST['estimated_cost'] ?? 0);
    $raised = (float) ($_POST['amount_raised'] ?? 0);
    $isPublic = isset($_POST['is_public']) ? 1 : 0;

    if ($name === '') {
        $errors[] = 'Project name is required.';
    }
    if ($cost < 0) {
        $errors[] = 'Estimated cost cannot be negative.';
    }
    if ($raised < 0) {
        $errors[] = 'Amount raised cannot be negative.';
    }

    if (!$errors) {
        try {
            db_query(
                'UPDATE development_projects SET name=?, description=?, estimated_cost=?, amount_raised=?, is_public=? WHERE id=?',
                [$name, $description !== '' ? $description : null, $cost, $raised, $isPublic, $id]
            );
            audit('update', 'development_projects', $id, $name);
            flash_set('success', 'Project "' . $name . '" updated.');
            redirect('/admin/finance/index.php');
        } catch (Throwable $e) {
            khs_log('database', 'Project update failed: ' . $e->getMessage());
            $errors[] = 'Could not update the project. The error has been logged.';
        }
    }
    $project = array_merge($project, ['name' => $name, 'description' => $description, 'estimated_cost' => $cost, 'amount_raised' => $raised, 'is_public' => $isPublic]);
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Edit Project</h3><a href="<?= url('/admin/finance/index.php') ?>" class="card-link">&larr; Back to finance</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" style="max-width:560px;">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $project['id'] ?>">
    <div class="form-group"><label for="name">Project Name</label><input id="name" name="name" type="text" maxlength="100" value="<?= e($project['name']) ?>" required></div>
    <div class="form-group"><label for="description">Description</label><textarea id="description" name="description" rows="3" maxlength="300"><?= e((string) $project['description']) ?></textarea></div>
    <div class="form-row">
      <div class="form-group"><label for="estimated_cost">Estimated Cost (KES)</label><input id="estimated_cost" name="estimated_cost" type="number" step="0.01" min="0" value="<?= e(number_format((float) $project['estimated_cost'], 2, '.', '')) ?>"></div>
      <div class="form-group"><label for="amount_raised">Amount Raised (KES)</label><input id="amount_raised" name="amount_raised" type="number" step="0.01" min="0" value="<?= e(number_format((float) $project['amount_raised'], 2, '.', '')) ?>"></div>
    </div>
    <div class="form-group">
      <label style="display:flex;align-items:center;gap:8px;font-weight:400;color:var(--color-text-muted);">
        <input type="checkbox" name="is_public" style="width:auto;" <?= (int) $project['is_public'] === 1 ? 'checked' : '' ?>> Show on public site
      </label>
      <p class="form-note">Stage is managed with the workflow controls on the finance page.</p>
    </div>
    <button type="submit" class="btn btn-primary">Update Project</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>