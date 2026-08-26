<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'academic_manager']);

$pageTitle = 'KCSE Results Publishing';
$activeSidebar = 'results';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $year = (int) ($_POST['year'] ?? 0);
    $remarks = clean($_POST['principal_remarks'] ?? '');
    $publish = isset($_POST['publish']);

    try {
        $exists = db_query('SELECT id FROM results_publication WHERE year = ?', [$year])->fetch();
        if ($exists) {
            db_query('UPDATE results_publication SET is_published=?, principal_remarks=?, published_at=? WHERE year=?',
                [$publish ? 1 : 0, $remarks ?: null, $publish ? date('Y-m-d H:i:s') : null, $year]);
        } else {
            db_query('INSERT INTO results_publication (year, is_published, principal_remarks, published_at) VALUES (?,?,?,?)',
                [$year, $publish ? 1 : 0, $remarks ?: null, $publish ? date('Y-m-d H:i:s') : null]);
        }
        audit($publish ? 'publish' : 'unpublish', 'results_publication', $year, "Year $year");
        flash_set('success', "Results for $year " . ($publish ? 'published' : 'saved as unpublished') . '.');
        redirect('/admin/academics/results_list.php');
    } catch (Throwable $e) {
        khs_log('database', 'Results publish save failed: ' . $e->getMessage());
        $errors[] = 'Could not save. The error has been logged.';
    }
}

try {
    $rows = db_query(
        "SELECT ap.year, ap.mean_score, ap.mean_grade, rp.is_published, rp.principal_remarks
         FROM academic_performance ap
         LEFT JOIN results_publication rp ON rp.year = ap.year
         ORDER BY ap.year DESC"
    )->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Admin results list query failed: ' . $e->getMessage());
    $rows = [];
}
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Publish / Unpublish Results</h3></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <?php if ($rows): foreach ($rows as $r): ?>
    <form method="post" class="panel" style="margin-bottom:16px;border:1px solid var(--color-border);">
      <?= csrf_field() ?>
      <input type="hidden" name="year" value="<?= (int) $r['year'] ?>">
      <div class="flex-between">
        <h3 style="font-size:1.05rem;margin:0;">Year <?= e($r['year']) ?> &mdash; Mean Score <?= e($r['mean_score']) ?> (<?= e($r['mean_grade']) ?>)</h3>
        <span class="badge <?= $r['is_published'] ? 'badge-success' : 'badge-warning' ?>"><?= $r['is_published'] ? 'Published' : 'Unpublished' ?></span>
      </div>
      <div class="form-group" style="margin-top:14px;">
        <label>Principal's Remarks</label>
        <textarea name="principal_remarks" rows="2" maxlength="200"><?= e($r['principal_remarks'] ?? '') ?></textarea>
      </div>
      <label style="display:flex;align-items:center;gap:8px;font-weight:400;color:var(--color-text-muted);margin-bottom:12px;">
        <input type="checkbox" name="publish" style="width:auto;" <?= $r['is_published'] ? 'checked' : '' ?>> Publish this year's results to the public site
      </label>
      <button type="submit" class="btn btn-ghost btn-sm">Save</button>
    </form>
  <?php endforeach; else: ?>
    <p class="form-note">Add academic performance records first (Admin &rarr; KCSE Performance), then publish them here.</p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
