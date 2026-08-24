<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'KCSE Results';
$pageDescription = 'Officially published KCSE results for ' . setting('school_name');
$activeNav = 'academics';

try {
    $results = db_query(
        "SELECT ap.year, ap.mean_score, ap.mean_grade, ap.candidates, ap.university_transition_rate, rp.principal_remarks
         FROM results_publication rp
         JOIN academic_performance ap ON ap.year = rp.year
         WHERE rp.is_published = 1
         ORDER BY ap.year DESC"
    )->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Results page query failed: ' . $e->getMessage());
    $results = [];
}
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / <a href="<?= url('/pages/academics.php') ?>">Academics</a> / Results</p>
    <h1>KCSE Results</h1>
    <p>Officially published results by academic year.</p>
  </div>
</section>
<section class="section">
  <div class="container">
    <?php if ($results): ?>
    <div class="table-wrap">
      <table class="data-table responsive-cards">
        <thead><tr><th>Year</th><th>Candidates</th><th>Mean Score</th><th>Mean Grade</th><th>University Transition</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($results as $r): ?>
          <tr>
            <td data-label="Year"><?= e($r['year']) ?></td>
            <td data-label="Candidates"><?= e($r['candidates']) ?></td>
            <td data-label="Mean Score"><?= e($r['mean_score']) ?></td>
            <td data-label="Mean Grade"><?= e($r['mean_grade']) ?></td>
            <td data-label="Transition"><?= $r['university_transition_rate'] !== null ? e($r['university_transition_rate']) . '%' : '—' ?></td>
            <td data-label="Status"><span class="badge badge-success">Published</span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="form-note">Only results marked &ldquo;Published&rdquo; by an Academic Manager are visible to the public.</p>
    <?php foreach ($results as $r): if (empty($r['principal_remarks'])) continue; ?>
      <div class="panel" style="margin-top:20px;">
        <span class="eyebrow"><?= e($r['year']) ?> Cohort</span>
        <h2 style="font-size:1.3rem;">Principal&rsquo;s remarks</h2>
        <p><?= e($r['principal_remarks']) ?></p>
      </div>
    <?php endforeach; ?>
    <?php else: ?>
      <p class="form-note text-center">No results have been published yet.</p>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
