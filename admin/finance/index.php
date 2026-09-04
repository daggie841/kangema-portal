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
        $projectStages = array_keys(WF_FLOWS['project']['transitions'] ?? []);
        $status = in_array($_POST['status'] ?? '', $projectStages, true) ? $_POST['status'] : 'proposed';
        $isPublic = isset($_POST['is_public']) ? 1 : 0;

        if ($name === '') {
            $errors[] = 'Project name is required.';
        } else {
            try {
                db_query('INSERT INTO development_projects (name, description, estimated_cost, amount_raised, status, is_public) VALUES (?,?,?,?,?,?)',
                    [$name, $description ?: null, $cost, $raised, $status, $isPublic]);
                $projectId = (int) db()->lastInsertId();
                wf_record_intake('project', $projectId);
                // Fast-track through the pipeline so the history mirrors the full lifecycle.
                $stepOrder = array_keys(WF_FLOWS['project']['transitions']);
                $startIdx = array_search('proposed', $stepOrder, true);
                $endIdx = array_search($status, $stepOrder, true);
                for ($i = $startIdx + 1; $i <= $endIdx; $i++) {
                    wf_transition('project', $projectId, $stepOrder[$i], [], 'Set when the project was registered');
                }
                audit('create', 'development_projects', $projectId, $name);
                flash_set('success', 'Project added.');
            } catch (Throwable $e) {
                khs_log('database', 'Project insert failed: ' . $e->getMessage());
                $errors[] = 'Could not save the project. The error has been logged.';
            }
        }
    }

    if ($action === 'advance_project') {
        $projectId = (int) ($_POST['project_id'] ?? 0);
        try {
            $project = db_query('SELECT id, name, status FROM development_projects WHERE id = ?', [$projectId])->fetch();
            if ($project && in_array($_POST['to_status'] ?? '', wf_next('project', $project['status']), true)) {
                wf_transition('project', $projectId, $_POST['to_status'], [], clean($_POST['note'] ?? ''));
                flash_set('success', 'Project "' . $project['name'] . '" moved to "' . wf_label($_POST['to_status']) . '".');
            } else {
                flash_set('error', 'That project stage change was rejected.');
            }
        } catch (Throwable $e) {
            khs_log('database', 'Project advance failed: ' . $e->getMessage());
            flash_set('error', 'Could not update the project. The error has been logged.');
        }
        redirect('/admin/finance/index.php');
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

try {
    $reports = db_query('SELECT * FROM financial_documents ORDER BY uploaded_at DESC')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Admin reports query failed: ' . $e->getMessage());
    $reports = [];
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
              <a href="<?= e(upload_url($f['document_path'])) ?>" target="_blank" rel="noopener" download="<?= e(download_filename('Form ' . (int) $f['form_level'] . ' ' . ($termLabel[(int) $f['term']] ?? ('Term ' . $f['term'])) . ' ' . (int) $f['year'] . ' Fees', $f['document_path'])) ?>">View PDF</a>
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

<div class="panel" id="projects" style="scroll-margin-top:calc(var(--header-height) + 20px);">
  <?php if ($projects): ?>
  <div class="table-wrap" style="border:none;margin-bottom:24px;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Project</th><th>Status</th><th>Raised / Target</th><th>Public</th><th>Actions</th><th>Advance stage</th></tr></thead>
      <tbody>
      <?php foreach ($projects as $p): ?>
        <tr>
          <td data-label="Project"><?= e($p['name']) ?></td>
          <td data-label="Status"><?= wf_badge($p['status']) ?></td>
          <td data-label="Raised/Target"><?= e(money_kes((float)$p['amount_raised'])) ?> / <?= e(money_kes((float)$p['estimated_cost'])) ?></td>
          <td data-label="Public"><span class="badge <?= $p['is_public'] ? 'badge-success' : 'badge-warning' ?>"><?= $p['is_public'] ? 'Public' : 'Hidden' ?></span></td>
          <td data-label="Actions" style="display:flex;gap:10px;align-items:center;">
            <a href="<?= url('/admin/finance/project_edit.php?id=' . (int) $p['id']) ?>" class="card-link">Edit</a>
            <form method="post" action="<?= url('/admin/finance/project_delete.php') ?>"
                  onsubmit="return confirm('Delete project &quot;<?= e($p['name']) ?>&quot; permanently? This cannot be undone.');">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
              <button type="submit" class="card-link" style="background:none;border:none;padding:0;cursor:pointer;color:var(--color-danger);">Delete</button>
            </form>
          </td>
          <td data-label="Advance">
            <?php $nexts = wf_next('project', $p['status']); ?>
            <?php if ($nexts): ?>
            <form method="post" class="form-row" style="gap:6px;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="advance_project">
              <input type="hidden" name="project_id" value="<?= (int) $p['id'] ?>">
              <select name="to_status" style="width:auto;font-size:0.85rem;padding:6px 10px;">
                <?php foreach ($nexts as $n): ?><option value="<?= e($n) ?>">&rarr; <?= e(wf_label($n)) ?></option><?php endforeach; ?>
              </select>
              <button type="submit" class="btn btn-ghost btn-sm">Move</button>
            </form>
            <?php else: ?><span class="form-note">Complete</span><?php endif; ?>
          </td>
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
    <div class="form-group"><label for="name">Project Name</label><input id="name" name="name" type="text" maxlength="100" required></div>
    <div class="form-group"><label for="description">Description</label><textarea id="description" name="description" rows="3" maxlength="300"></textarea></div>
    <div class="form-row">
      <div class="form-group"><label for="estimated_cost">Estimated Cost (KES)</label><input id="estimated_cost" name="estimated_cost" type="number" step="0.01" min="0"></div>
      <div class="form-group"><label for="amount_raised">Amount Raised (KES)</label><input id="amount_raised" name="amount_raised" type="number" step="0.01" min="0"></div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="status">Starting Stage</label>
        <select id="status" name="status">
          <?php
          $stages = array_keys(WF_FLOWS['project']['transitions'] ?? []);
          foreach ($stages as $s): ?>
            <option value="<?= e($s) ?>" <?= $s === 'proposed' ? 'selected' : '' ?>><?= e(wf_label($s)) ?><?= $s === 'proposed' ? ' (starts normal pipeline)' : ' (fast-tracked)' ?></option>
          <?php endforeach; ?>
        </select>
        <p class="form-note">Lifecycle: Proposed &rarr; Approved &rarr; Funded &rarr; In Progress &rarr; Completed.</p>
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

<div class="panel" id="reports" style="scroll-margin-top:calc(var(--header-height) + 20px);">
  <div class="panel-head"><h3>Financial Reports (<?= count($reports) ?>)</h3><a href="<?= url('/admin/finance/reports_add.php') ?>" class="btn btn-primary btn-sm">+ Add Financial Report</a></div>
  <?php if ($reports): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Report</th><th>Period</th><th>Published</th><th>Public</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($reports as $r): ?>
        <tr>
          <td data-label="Report"><?= e($r['title']) ?></td>
          <td data-label="Period"><?= e((string) $r['period']) ?></td>
          <td data-label="Published"><?= e(format_date($r['uploaded_at'])) ?></td>
          <td data-label="Public"><span class="badge <?= $r['is_public'] ? 'badge-success' : 'badge-warning' ?>"><?= $r['is_public'] ? 'Public' : 'Hidden' ?></span></td>
          <td data-label="Actions" style="display:flex;gap:10px;align-items:center;">
            <a href="<?= url('/admin/finance/reports_edit.php?id=' . (int) $r['id']) ?>" class="card-link">Edit</a>
            <form method="post" action="<?= url('/admin/finance/reports_delete.php') ?>"
                  onsubmit="return confirm('Delete report &quot;<?= e($r['title']) ?>&quot; permanently, including its PDF?');">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
              <button type="submit" class="card-link" style="background:none;border:none;padding:0;cursor:pointer;color:var(--color-danger);">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
  <p class="form-note">No financial reports yet. Click &ldquo;Add Financial Report&rdquo; to upload one.</p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
