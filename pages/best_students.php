<?php
require_once __DIR__ . '/../config/bootstrap.php';

$pageTitle = 'Best KCSE Students';
$activeNav = 'academics';

$years = db_query('SELECT DISTINCT year FROM best_students ORDER BY year DESC')->fetchAll();
$yearParam = trim($_GET['year'] ?? '');
$selectedYear = $yearParam !== '' ? (int) $yearParam : null;

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 6;
$offset = ($page - 1) * $perPage;

if ($selectedYear !== null) {
    $total = db_query('SELECT COUNT(*) c FROM best_students WHERE year = ?', [$selectedYear])->fetch()['c'];
    $students = db_query(
        'SELECT * FROM best_students WHERE year = ? ORDER BY year DESC, sort_order, full_name LIMIT ' . $perPage . ' OFFSET ' . $offset,
        [$selectedYear]
    )->fetchAll();
} else {
    $total = db_query('SELECT COUNT(*) c FROM best_students')->fetch()['c'];
    $students = db_query(
        'SELECT * FROM best_students ORDER BY year DESC, sort_order, full_name LIMIT ' . $perPage . ' OFFSET ' . $offset
    )->fetchAll();
}
$totalPages = max(1, (int) ceil($total / $perPage));

require __DIR__ . '/../includes/header.php';
?>

<section class="section" style="padding-top:calc(var(--header-height) + 30px);">
  <div class="container">
    <div class="section-head"><span class="eyebrow">Excellence</span><h2>Best KCSE Students</h2></div>

    <form method="get" style="margin-bottom:28px;max-width:260px;">
      <div class="form-group">
        <label for="year">Filter by Year</label>
        <select id="year" name="year" onchange="this.form.submit()">
          <option value="">All Years</option>
          <?php foreach ($years as $y): ?>
            <option value="<?= (int) $y['year'] ?>" <?= (int) $y['year'] === $selectedYear ? 'selected' : '' ?>><?= (int) $y['year'] ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </form>

    <?php if ($students): ?>
    <div style="display:grid;gap:20px;">
      <?php foreach ($students as $s): ?>
        <div class="best-card-horiz">
          <div class="best-card-media-horiz">
            <?php if ($s['photo_path']): ?>
              <img src="<?= e(upload_url($s['photo_path'])) ?>" alt="<?= e($s['full_name']) ?>">
            <?php else: ?>
              <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;"><span style="font-size:3.5rem;">&#127891;</span></div>
            <?php endif; ?>
          </div>
          <div style="padding:22px 26px;flex:1;display:flex;flex-direction:column;justify-content:center;text-align:left;">
            <div style="font-size:0.8rem;color:var(--color-text-muted);margin-bottom:4px;">Class of <?= e($s['year']) ?></div>
            <h3 style="margin:0;font-size:1.1rem;"><?= e($s['full_name']) ?></h3>
            <div style="margin:8px 0 6px;"><span class="badge badge-success" style="font-size:0.95rem;"><?= e($s['grade']) ?></span><?php if ($s['points'] !== null): ?><span style="margin-left:10px;color:var(--color-primary);font-weight:700;"><?= e(number_format($s['points'], 1)) ?> points</span><?php endif; ?></div>
            <?php if ($s['course']): ?><p style="font-size:0.92rem;margin:4px 0 0;color:var(--color-text-muted);">&#127891; <?= e($s['course']) ?></p><?php endif; ?>
            <?php if ($s['description']): ?><p style="font-size:0.88rem;margin:10px 0 0;font-style:italic;"><?= e($s['description']) ?></p><?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php if ($totalPages > 1): ?>
      <div class="flex-between" style="margin-top:28px;">
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
          <a href="?year=<?= e($selectedYear ?? '') ?>&page=<?= $p ?>" class="btn btn-ghost btn-sm" style="<?= $p === $page ? 'background:var(--color-primary);color:#fff;' : '' ?>"><?= $p ?></a>
        <?php endfor; ?>
      </div>
    <?php endif; ?>
    <?php else: ?>
    <p class="form-note">No best students recorded yet.</p>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>