<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'academic_manager']);

$pageTitle = 'KCSE Performance';
$activeSidebar = 'academics';

try {
    $rows = db_query('SELECT * FROM academic_performance ORDER BY year DESC')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Admin performance list query failed: ' . $e->getMessage());
    $rows = [];
}
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Academic Performance Records</h3><a href="<?= url('/admin/academics/performance_add.php') ?>" class="btn btn-primary btn-sm">+ Add Year</a></div>
  <?php if ($rows): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Year</th><th>Mean Score</th><th>Mean Grade</th><th>Candidates</th><th>Transition %</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td data-label="Year"><?= e($r['year']) ?></td>
          <td data-label="Mean Score"><?= e($r['mean_score']) ?></td>
          <td data-label="Mean Grade"><?= e($r['mean_grade']) ?></td>
          <td data-label="Candidates"><?= e($r['candidates']) ?></td>
          <td data-label="Transition"><?= $r['university_transition_rate'] !== null ? e($r['university_transition_rate']) . '%' : '—' ?></td>
          <td>
            <a href="<?= url('/admin/academics/performance_edit.php?id=') ?><?= (int) $r['id'] ?>" class="card-link">Edit</a>
            &nbsp;|&nbsp;
            <a href="<?= url('/admin/academics/performance_delete.php?id=') ?><?= (int) $r['id'] ?>" class="card-link" style="color:var(--color-danger);" data-confirm="Delete this record?">Delete</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?><p class="form-note">No performance records yet.</p><?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
