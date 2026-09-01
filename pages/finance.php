<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'Financial Information';
$pageDescription = 'Search fees structure by year and term, development projects and published financial reports for ' . setting('school_name');
$activeNav = 'finance';

// ---- Fee structure search: WHERE year/term keeps queries partition-pruned ----
$currentYear = (int) date('Y');
$searchYear = (int) ($_GET['year'] ?? $currentYear);
$searchTerm = (int) ($_GET['term'] ?? 0); // 0 = all terms

try {
    $feeYears = db_query('SELECT DISTINCT year FROM fees_structure ORDER BY year DESC')->fetchAll();
    if ($searchYear < 2000 || $searchYear > $currentYear + 1) {
        $searchYear = $currentYear;
    }
    if (!in_array($searchTerm, [0, 1, 2, 3], true)) {
        $searchTerm = 0;
    }

    // Partition pruning: filtering on `year` lets MySQL scan only that
    // year's partition instead of the whole fee history.
    $sql = 'SELECT form_level, year, term, amount, document_path FROM fees_structure WHERE year = ?';
    $params = [$searchYear];
    if ($searchTerm > 0) {
        $sql .= ' AND term = ?';
        $params[] = $searchTerm;
    }
    $fees = db_query($sql . ' ORDER BY term, form_level', $params)->fetchAll();

    $projects = db_query("SELECT name, description, estimated_cost, amount_raised, status FROM development_projects WHERE is_public = 1 ORDER BY created_at DESC")->fetchAll();
    $documents = db_query("SELECT title, period, file_path, uploaded_at FROM financial_documents WHERE is_public = 1 ORDER BY uploaded_at DESC")->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Finance page query failed: ' . $e->getMessage());
    $fees = $projects = $documents = [];
    $feeYears = [];
}

// Build the year dropdown options (DB years first, always include searched/current year).
$yearOptions = [];
foreach ($feeYears as $y) { $yearOptions[] = (int) $y['year']; }
if (!in_array($currentYear, $yearOptions, true)) { $yearOptions[] = $currentYear; }
if (!in_array($searchYear, $yearOptions, true)) { $yearOptions[] = $searchYear; }
rsort($yearOptions);

$termLabel = [1 => 'Term 1', 2 => 'Term 2', 3 => 'Term 3'];
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / Finance</p>
    <h1>Financial Information</h1>
    <p>Transparent, board-approved information on fees, budgets and development projects. Private student billing records are never published here.</p>
  </div>
</section>

<section class="section" id="fees" style="scroll-margin-top:calc(var(--header-height) + 20px);">
  <div class="container">
    <div class="section-head"><span class="eyebrow">Fees Structure</span><h2>Search fees by year &amp; term</h2></div>

    <form method="get" class="fees-search" action="<?= url('/pages/finance.php') ?>#fees">
      <div class="form-group">
        <label for="year">Year</label>
        <select id="year" name="year">
          <?php foreach ($yearOptions as $y): ?><option value="<?= $y ?>" <?= $y === $searchYear ? 'selected' : '' ?>><?= $y ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="term">Term</label>
        <select id="term" name="term">
          <option value="0" <?= $searchTerm === 0 ? 'selected' : '' ?>>All Terms</option>
          <?php foreach ([1, 2, 3] as $t): ?><option value="<?= $t ?>" <?= $searchTerm === $t ? 'selected' : '' ?>>Term <?= $t ?></option><?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-primary">Search</button>
    </form>

    <?php if ($fees): ?>
      <p class="form-note">Showing fees for <strong><?= $searchYear ?></strong><?= $searchTerm > 0 ? ' — ' . e($termLabel[$searchTerm]) : ' (all terms)' ?>:</p>
      <div class="table-wrap" style="margin-top:14px;">
        <table class="data-table responsive-cards">
          <thead><tr><th>Form</th><th>Term</th><th>Fees Per Term</th><th>Fee Structure PDF</th></tr></thead>
          <tbody>
          <?php foreach ($fees as $f): ?>
            <tr>
              <td data-label="Form"><strong>Form <?= (int) $f['form_level'] ?></strong></td>
              <td data-label="Term"><?= e($termLabel[(int) $f['term']] ?? ('Term ' . $f['term'])) ?></td>
              <td data-label="Amount" style="color:var(--color-primary);font-weight:700;"><?= e(money_kes((float)$f['amount'])) ?></td>
              <td data-label="Download">
                <?php if ($f['document_path']): ?>
                  <?php $feeLabel = 'Form ' . (int) $f['form_level'] . ' ' . ($termLabel[(int) $f['term']] ?? ('Term ' . $f['term'])) . ' ' . (int) $f['year'] . ' Fees'; ?>
                  <a href="<?= e(upload_url($f['document_path'])) ?>" class="card-link" download="<?= e(download_filename($feeLabel, $f['document_path'])) ?>">Download PDF &rarr;</a>
                <?php else: ?><span class="form-note">Not uploaded yet</span><?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="form-note">No fee structure published for this selection yet. Try another year or term.</p>
    <?php endif; ?>
  </div>
</section>

<section class="section section-alt">
  <div class="container">
    <div class="section-head"><span class="eyebrow">Development</span><h2>Development projects</h2></div>
    <?php if ($projects): ?>
    <div class="card-grid cols-3">
      <?php foreach ($projects as $p): $pct = $p['estimated_cost'] > 0 ? min(100, round(($p['amount_raised'] / $p['estimated_cost']) * 100)) : 0; ?>
        <div class="card"><div class="card-body">
          <span class="card-tag"><?= e(wf_label($p['status'])) ?></span>
          <h3><?= e($p['name']) ?></h3>
          <p><?= e($p['description']) ?></p>
          <div class="progress-track"><div class="progress-fill" data-percent="<?= (int)$pct ?>"></div></div>
          <div class="fund-figures"><span>Raised: <strong><?= e(money_kes((float)$p['amount_raised'])) ?></strong></span><span>Target: <strong><?= e(money_kes((float)$p['estimated_cost'])) ?></strong></span></div>
        </div></div>
      <?php endforeach; ?>
    </div>
    <?php else: ?><p class="form-note">No public development projects listed yet.</p><?php endif; ?>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head"><span class="eyebrow">Reports</span><h2>Financial reports</h2></div>
    <?php if ($documents): ?>
    <div class="table-wrap">
      <table class="data-table responsive-cards">
        <thead><tr><th>Report</th><th>Period</th><th>Published</th><th>Document</th></tr></thead>
        <tbody>
        <?php foreach ($documents as $d): ?>
          <tr><td data-label="Report"><?= e($d['title']) ?></td><td data-label="Period"><?= e($d['period']) ?></td><td data-label="Published"><?= e(format_date($d['uploaded_at'])) ?></td><td data-label="Document"><a href="<?= e(upload_url($d['file_path'])) ?>" class="card-link" download="<?= e(download_filename(trim($d['title'] . ' - ' . $d['period']), $d['file_path'])) ?>">Download &rarr;</a></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?><p class="form-note">No financial reports published yet.</p><?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
