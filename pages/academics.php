<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'Academic Performance';
$pageDescription = 'KCSE performance trends and results for ' . setting('school_name');
$activeNav = 'academics';

try {
    $performance = db_query('SELECT year, mean_score, mean_grade, candidates, university_transition_rate FROM academic_performance ORDER BY year')->fetchAll();
    $latestYear = $performance ? end($performance)['year'] : null;
    $yearList = array_column($performance, 'year');
    $prevYear = count($yearList) > 1 ? $yearList[count($yearList) - 2] : null;
    $compareYears = array_values(array_filter([$latestYear, $prevYear]));

    $gradeDist = [];
    foreach ($compareYears as $gy) {
        $gradeDist[$gy] = db_query(
            'SELECT grade_band, student_count FROM academic_results WHERE year = ? ORDER BY FIELD(grade_band,"A","A-","B+","B","B-","C+","C","C-","D+","D","D-","E")',
            [$gy]
        )->fetchAll();
    }
    $subjects = $latestYear
        ? db_query('SELECT name, mean_grade, trend FROM subjects WHERE year = ? ORDER BY name', [$latestYear])->fetchAll()
        : [];
    $achievements = db_query('SELECT title, description FROM achievements ORDER BY created_at DESC LIMIT 3')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Academics page query failed: ' . $e->getMessage());
    $performance = $gradeDist = $subjects = $achievements = [];
    $latestYear = $prevYear = null;
    $yearList = $compareYears = [];
}

$years = $yearList;
$scores = array_map('floatval', array_column($performance, 'mean_score'));

// University Transition Rate: years with no rate stay null (chart skips them, no blank/zero bars).
$transition = array_map(
    fn($p) => $p['university_transition_rate'] !== null ? (float) $p['university_transition_rate'] : null,
    $performance
);

// Grade Distribution: latest two years grouped bar color per year, zero-filled bands so bars stay aligned.
$gradeOrder = ['A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'C-', 'D+', 'D', 'D-', 'E'];
$gradeLabels = [];
foreach ($compareYears as $gy) {
    foreach ($gradeDist[$gy] ?? [] as $row) {
        if (!in_array($row['grade_band'], $gradeLabels, true)) {
            $gradeLabels[] = $row['grade_band'];
        }
    }
}
$gradeDatasets = [];
foreach ($compareYears as $gy) {
    $counts = [];
    foreach ($gradeDist[$gy] ?? [] as $row) {
        $counts[$row['grade_band']] = (int) $row['student_count'];
    }
    $gradeDatasets[] = [
        'label' => (string) $gy,
        'data' => array_map(fn($g) => $counts[$g] ?? 0, $gradeLabels),
        'color' => $gy === $latestYear ? 'accent' : 'primary',
    ];
}

$latest = $performance ? end($performance) : null;

require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / Academics</p>
    <h1>Academic Performance</h1>
    <p>KCSE results and trends, updated each results season from the admin dashboard.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="stats-strip" style="margin-top:0;">
      <div class="stat-card"><div class="stat-value"><?= e($latest['mean_score'] ?? '—') ?></div><div class="stat-label"><?= e($latest['year'] ?? '') ?> Mean Score</div></div>
      <div class="stat-card"><div class="stat-value"><?= e($latest['mean_grade'] ?? '—') ?></div><div class="stat-label">Mean Grade</div></div>
      <div class="stat-card"><div class="stat-value"><?= $latest && $latest['university_transition_rate'] !== null ? e($latest['university_transition_rate']) . '%' : '—' ?></div><div class="stat-label">University Transition</div></div>
      <div class="stat-card"><div class="stat-value"><?= e($latest['candidates'] ?? '—') ?></div><div class="stat-label">Candidates</div></div>
    </div>
  </div>
</section>

<section class="section section-alt">
  <div class="container">
    <?php if ($years): ?>
    <div class="card-grid cols-2">
      <div class="chart-panel">
        <h3>Mean Score by Year</h3>
        <div class="chart-box"><canvas data-chart="line" data-label="Mean Score" data-labels='<?= json_encode($years) ?>' data-values='<?= json_encode($scores) ?>'></canvas></div>
      </div>
      <div class="chart-panel">
        <h3>University Transition Rate</h3>
        <div class="chart-box"><canvas data-chart="bar" data-color="navy" data-label="Transition %" data-labels='<?= json_encode($years) ?>' data-values='<?= json_encode($transition) ?>'></canvas></div>
      </div>
    </div>
    <?php if ($gradeLabels): ?>
    <div class="chart-panel" style="margin-top:24px;">
      <h3>Grade Distribution<?= $gradeDatasets ? ' — ' . implode(' vs ', array_column($gradeDatasets, 'label')) : '' ?></h3>
      <div class="chart-box" style="height:280px;"><canvas data-chart="bar" data-labels='<?= json_encode($gradeLabels) ?>' data-datasets='<?= json_encode($gradeDatasets) ?>'></canvas></div>
    </div>
    <?php endif; ?>
    <?php else: ?>
      <p class="form-note text-center">No academic performance records published yet.</p>
    <?php endif; ?>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="card-grid cols-2" style="align-items:flex-start;">
      <div>
        <div class="section-head" style="text-align:left;"><span class="eyebrow">Strengths</span><h2>Best-performing subjects (<?= e($latestYear) ?>)</h2></div>
        <?php if ($subjects): ?>
        <div class="table-wrap">
          <table class="data-table responsive-cards">
            <thead><tr><th>Subject</th><th>Mean Grade</th><th>Trend</th></tr></thead>
            <tbody>
              <?php foreach ($subjects as $s): $badge = ['up'=>'badge-success','stable'=>'badge-info','down'=>'badge-warning'][$s['trend']]; $arrow = ['up'=>'&uarr;','stable'=>'&rarr;','down'=>'&darr;'][$s['trend']]; ?>
              <tr><td data-label="Subject"><?= e($s['name']) ?></td><td data-label="Mean Grade"><?= e($s['mean_grade']) ?></td><td data-label="Trend"><span class="badge <?= $badge ?>"><?= $arrow ?> <?= ucfirst($s['trend']) ?></span></td></tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php else: ?><p class="form-note">No subject records for this year yet.</p><?php endif; ?>
      </div>
      <div>
        <div class="section-head" style="text-align:left;"><span class="eyebrow">Recognition</span><h2>Top achievements</h2></div>
        <?php if ($achievements): ?>
        <div class="card-grid cols-1" style="gap:14px;">
          <?php foreach ($achievements as $a): ?>
            <div class="panel"><h3 style="font-size:1rem;"><?= e($a['title']) ?></h3><p style="margin:0;color:var(--color-text-muted);"><?= e($a['description']) ?></p></div>
          <?php endforeach; ?>
        </div>
        <?php else: ?><p class="form-note">No achievements added yet.</p><?php endif; ?>
      </div>
    </div>
    <div class="text-center" style="margin-top:32px;"><a href="<?= url('/pages/results.php') ?>" class="btn btn-primary">View Published KCSE Results &rarr;</a></div>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
