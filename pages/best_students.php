<?php
require_once __DIR__ . '/../config/bootstrap.php';

$pageTitle = 'Best KCSE Students';
$activeNav = 'academics';

$years = db_query('SELECT DISTINCT year FROM best_students ORDER BY year DESC')->fetchAll();
$selectedYear = (int) ($_GET['year'] ?? ($years[0]['year'] ?? date('Y')));
$students = db_query('SELECT * FROM best_students WHERE year = ? ORDER BY sort_order, full_name', [$selectedYear])->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<section class="section" style="padding-top:calc(var(--header-height) + 30px);">
  <div class="container">
    <div class="section-head"><span class="eyebrow">Excellence</span><h2>Best KCSE Students</h2></div>

    <form method="get" style="margin-bottom:28px;max-width:260px;">
      <div class="form-group">
        <label for="year">Select Year</label>
        <select id="year" name="year" onchange="this.form.submit()">
          <?php foreach ($years as $y): ?>
            <option value="<?= (int) $y['year'] ?>" <?= (int) $y['year'] === $selectedYear ? 'selected' : '' ?>><?= (int) $y['year'] ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </form>

    <?php if ($students): ?>
    <div style="display:grid;gap:20px;">
      <?php foreach ($students as $s): ?>
        <div style="display:flex;background:var(--color-surface);border:1px solid var(--color-border);border-radius:var(--radius-md);overflow:hidden;min-height:180px;">
          <div style="width:200px;min-width:200px;flex-shrink:0;background:var(--color-surface-alt);display:flex;align-items:center;justify-content:center;">
            <?php if ($s['photo_path']): ?>
              <img src="<?= e(upload_url($s['photo_path'])) ?>" alt="<?= e($s['full_name']) ?>" style="width:100%;height:100%;object-fit:cover;">
            <?php else: ?>
              <span style="font-size:3.5rem;">&#127891;</span>
            <?php endif; ?>
          </div>
          <div style="padding:24px 28px;flex:1;display:flex;flex-direction:column;justify-content:center;">
            <h3 style="margin:0;font-size:1.1rem;"><?= e($s['full_name']) ?></h3>
            <div style="margin:8px 0 6px;"><span class="badge badge-success" style="font-size:0.95rem;"><?= e($s['grade']) ?></span><?php if ($s['points'] !== null): ?><span style="margin-left:10px;color:var(--color-primary);font-weight:700;"><?= e(number_format($s['points'], 1)) ?> points</span><?php endif; ?></div>
            <?php if ($s['course']): ?><p style="font-size:0.92rem;margin:4px 0 0;color:var(--color-text-muted);">&#127891; <?= e($s['course']) ?></p><?php endif; ?>
            <?php if ($s['description']): ?><p style="font-size:0.88rem;margin:10px 0 0;font-style:italic;"><?= e($s['description']) ?></p><?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <p class="form-note">No best students recorded for <?= $selectedYear ?> yet.</p>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
