<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['teacher']);

$pageTitle = 'My Dashboard';
$activeSidebar = 'teacherDashboard';

$uid = (int) current_user()['id'];

try {
    $myUploads = db_query(
        'SELECT id, title, subject, year, term, status, COALESCE(published_at, created_at) AS pub_at
         FROM assignments WHERE uploaded_by = ? ORDER BY created_at DESC LIMIT 10',
        [$uid]
    )->fetchAll();
    $stats = [
        'published' => (int) db_query("SELECT COUNT(*) c FROM assignments WHERE uploaded_by = ? AND status = 'published'", [$uid])->fetch()['c'],
        'drafts' => (int) db_query("SELECT COUNT(*) c FROM assignments WHERE uploaded_by = ? AND status = 'draft'", [$uid])->fetch()['c'],
        'archived' => (int) db_query("SELECT COUNT(*) c FROM assignments WHERE uploaded_by = ? AND status = 'archived'", [$uid])->fetch()['c'],
    ];
} catch (Throwable $e) {
    khs_log('app', 'Teacher dashboard query failed: ' . $e->getMessage());
    $myUploads = []; $stats = ['published' => 0, 'drafts' => 0, 'archived' => 0];
}

$statusBadge = ['draft' => 'badge-neutral', 'published' => 'badge-success', 'archived' => 'badge-neutral'];
$termLabel = [1 => 'Term 1', 2 => 'Term 2', 3 => 'Term 3'];

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>Welcome, <?= e(current_user()['name'] ?? '') ?> 👋</h3>
    <div style="display:flex;gap:8px;">
      <a href="<?= url('/admin/teacher/lesson_plan_add.php') ?>" class="btn btn-ghost btn-sm">+ New Lesson Plan</a>
      <a href="<?= url('/admin/teacher/upload.php') ?>" class="btn btn-primary btn-sm">+ Upload Assignment</a>
    </div>
  </div>
  <p class="form-note" style="margin:0;">Upload assignment papers and build formatted lesson plans. Published items appear across the portal.</p>
</div>

<div class="kpi-grid" style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin:18px 0;">
  <div class="kpi-card"><span class="kpi-value" style="color:var(--color-success);"><?= (int) $stats['published'] ?></span><span class="kpi-label">Published</span></div>
  <div class="kpi-card"><span class="kpi-value"><?= (int) $stats['drafts'] ?></span><span class="kpi-label">Drafts</span></div>
  <div class="kpi-card"><span class="kpi-value" style="color:var(--color-text-muted);"><?= (int) $stats['archived'] ?></span><span class="kpi-label">Archived</span></div>
</div>

<div class="panel">
  <div class="panel-head"><h3>My Recent Uploads</h3><a href="<?= url('/admin/teacher/my_assignments.php') ?>" class="card-link">View all &rarr;</a></div>
  <?php if ($myUploads): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table keep-table">
      <thead><tr><th>Title</th><th>Subject</th><th>Year / Term</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($myUploads as $a): ?>
        <tr>
          <td data-label="Title"><?= e($a['title']) ?></td>
          <td data-label="Subject"><?= e($a['subject']) ?></td>
          <td data-label="Year/Term"><?= (int) $a['year'] ?> / <?= e($termLabel[(int) $a['term']] ?? ('Term ' . $a['term'])) ?></td>
          <td data-label="Status"><span class="badge <?= $statusBadge[$a['status']] ?>"><?= e(wf_label($a['status'])) ?></span></td>
          <td data-label="Actions">
            <div class="row-actions">
              <a href="<?= url('/admin/teacher/edit.php?id=') . (int) $a['id'] ?>" class="card-link">Edit</a>
              <form method="post" action="<?= url('/admin/teacher/delete.php') ?>"
                    onsubmit="return confirm('Delete assignment &quot;<?= e($a['title']) ?>&quot; permanently? This also removes its PDF.');">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                <button type="submit" class="card-link" style="background:none;border:none;padding:0;cursor:pointer;color:var(--color-danger);">Delete</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <p class="form-note">You have not uploaded any assignments yet. <a href="<?= url('/admin/teacher/upload.php') ?>" class="card-link">Upload your first one &rarr;</a></p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>