<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'finance_manager']);

$pageTitle = 'Finance';
$activeSidebar = 'finance';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_project') {
        $name = clean($_POST['name'] ?? '');
        $description = clean($_POST['description'] ?? '');
        $cost = (float) ($_POST['estimated_cost'] ?? 0);
        $raised = (float) ($_POST['amount_raised'] ?? 0);
        $status = in_array($_POST['status'] ?? '', ['planned', 'in_progress', 'completed'], true) ? $_POST['status'] : 'planned';
        $isPublic = isset($_POST['is_public']) ? 1 : 0;

        if ($name === '') {
            $errors[] = 'Project name is required.';
        } else {
            try {
                db_query('INSERT INTO development_projects (name, description, estimated_cost, amount_raised, status, is_public) VALUES (?,?,?,?,?,?)',
                    [$name, $description ?: null, $cost, $raised, $status, $isPublic]);
                audit('create', 'development_projects', (int) db()->lastInsertId(), $name);
                flash_set('success', 'Project added.');
            } catch (Throwable $e) {
                khs_log('database', 'Project insert failed: ' . $e->getMessage());
                $errors[] = 'Could not save the project. The error has been logged.';
            }
        }
    }

    if (!$errors) {
        redirect('/admin/finance/index.php');
    }
}

// ---- Fee structure: filter by year (partition-pruned query) ----
$currentYear = (int) date('Y');
$selectedYear = (int) ($_GET['year'] ?? $currentYear);
if ($selectedYear < 2000 || $selectedYear > $currentYear + 5) {
    $selectedYear = $currentYear;
}

try {
    $fees = db_query(
        'SELECT id, form_level, year, term, amount, document_path FROM fees_structure WHERE year = ? ORDER BY term, form_level',
        [$selectedYear]
    )->fetchAll();
    $feeYears = db_query('SELECT DISTINCT year FROM fees_structure ORDER BY year DESC')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Admin finance query failed: ' . $e->getMessage());
    $fees = [];
    $feeYears = [];
}

try {
    $projects = db_query('SELECT * FROM development_projects ORDER BY created_at DESC')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Admin projects query failed: ' . $e->getMessage());
    $projects = [];
}

$termLabel = [1 => 'Term 1', 2 => 'Term 2', 3 => 'Term 3'];
require __DIR__ . '/../../includes/admin_header.php';
?>
<?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>

<div class="panel" style="margin-bottom:20px;">
  <div class="panel-head">
    <h3>Fees Structure</h3>
    <a href="<?= url('/admin/finance/fees_add.php') ?>" class="btn btn-primary btn-sm">+ Add Fee Entry</a>
  </div>

  <form method="get" class="form-row" style="align-items:flex-end;max-width:420px;margin-bottom:16px;">
    <div class="form-group" style="margin-bottom:0;">
      <label for="year">Filter by year</label>
      <select id="year" name="year" onchange="this.form.submit()">
        <?php
        // Years present in DB first (desc), then the selected year if it has no entries yet.
        $seen = [];
        foreach ($feeYears as $y) { $seen[(int) $y['year']] = true; }
        foreach (array_keys($seen) as $y): ?>
          <option value="<?= $y ?>" <?= $y === $selectedYear ? 'selected' : '' ?>><?= $y ?></option>
        <?php endforeach; ?>
        <?php if (!isset($seen[$selectedYear])): ?><option value="<?= $selectedYear ?>" selected><?= $selectedYear ?> (no entries)</option><?php endif; ?>
      </select>
    </div>
    <noscript><button type="submit" class="btn btn-ghost btn-sm">Go</button></noscript>
  </form>

  <?php if ($fees): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Form</th><th>Term</th><th>Amount</th><th>PDF</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($fees as $f): ?>
        <tr>
          <td data-label="Form">Form <?= (int) $f['form_level'] ?></td>
          <td data-label="Term"><?= e($termLabel[(int) $f['term']] ?? ('Term ' . $f['term'])) ?></td>
          <td data-label="Amount"><strong><?= e(money_kes((float) $f['amount'])) ?></strong></td>
          <td data-label="PDF">
            <?php if ($f['document_path']): ?>
              <a href="<?= e(upload_url($f['document_path'])) ?>" target="_blank" rel="noopener" download>View PDF</a>
            <?php else: ?><span class="badge badge-warning">None</span><?php endif; ?>
          </td>
          <td data-label="Actions" style="display:flex;gap:8px;">
            <a href="<?= url('/admin/finance/fees_edit.php?id=' . (int) $f['id']) ?>" class="card-link">Edit</a>
            <a href="<?= url('/admin/finance/fees_delete.php?id=' . (int) $f['id']) ?>"
               onclick="return confirm('Delete Form <?= (int) $f['form_level'] ?> Term <?= (int) $f['term'] ?> <?= (int) $f['year'] ?> permanently?');"
               style="color:var(--color-danger);">Delete</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
  <p class="form-note">No fee entries for <?= $selectedYear ?> yet. Click &ldquo;Add Fee Entry&rdquo; to create one.</p>
  <?php endif; ?>
</div>

<div class="panel">
  <div class="panel-head"><h3>Development Projects (<?= count($projects) ?>)</h3></div>
  <?php if ($projects): ?>
  <div class="table-wrap" style="border:none;margin-bottom:24px;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Project</th><th>Status</th><th>Raised / Target</th><th>Public</th></tr></thead>
      <tbody>
      <?php foreach ($projects as $p): ?>
        <tr>
          <td data-label="Project"><?= e($p['name']) ?></td>
          <td data-label="Status"><?= e(ucwords(str_replace('_', ' ', $p['status']))) ?></td>
          <td data-label="Raised/Target"><?= e(money_kes((float)$p['amount_raised'])) ?> / <?= e(money_kes((float)$p['estimated_cost'])) ?></td>
          <td data-label="Public"><span class="badge <?= $p['is_public'] ? 'badge-success' : 'badge-warning' ?>"><?= $p['is_public'] ? 'Public' : 'Hidden' ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>

  <h3 style="font-size:1rem;margin-bottom:12px;">Add New Project</h3>
  <form method="post" style="max-width:560px;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add_project">
    <div class="form-group"><label for="name">Project Name</label><input id="name" name="name" type="text" required></div>
    <div class="form-group"><label for="description">Description</label><textarea id="description" name="description" rows="3"></textarea></div>
    <div class="form-row">
      <div class="form-group"><label for="estimated_cost">Estimated Cost (KES)</label><input id="estimated_cost" name="estimated_cost" type="number" step="0.01" min="0"></div>
      <div class="form-group"><label for="amount_raised">Amount Raised (KES)</label><input id="amount_raised" name="amount_raised" type="number" step="0.01" min="0"></div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="status">Status</label>
        <select id="status" name="status">
          <option value="planned">Planned</option>
          <option value="in_progress">In Progress</option>
          <option value="completed">Completed</option>
        </select>
      </div>
      <div class="form-group" style="align-self:flex-end;">
        <label style="display:flex;align-items:center;gap:8px;font-weight:400;color:var(--color-text-muted);">
          <input type="checkbox" name="is_public" style="width:auto;" checked> Show on public site
        </label>
      </div>
    </div>
    <button type="submit" class="btn btn-primary">Add Project</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
