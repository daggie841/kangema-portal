<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['teacher']);

$pageTitle = 'My Lesson Plans';
$activeSidebar = 'teacherLessonPlans';
$uid = (int) current_user()['id'];

$subjectFilter = trim($_GET['subject'] ?? '');
$where = ['teacher_id = ?'];
$params = [$uid];
if ($subjectFilter !== '') {
    $where[] = 'subject = ?';
    $params[] = $subjectFilter;
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

try {
    $plans = db_query(
        "SELECT id, title, subject, topic, class_label, lesson_date, is_published, updated_at
         FROM lesson_plans $whereSql ORDER BY updated_at DESC",
        $params
    )->fetchAll();
    $subjects = db_query('SELECT DISTINCT subject FROM lesson_plans WHERE teacher_id = ? ORDER BY subject', [$uid])->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Lesson plans list failed: ' . $e->getMessage());
    $plans = []; $subjects = [];
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>My Lesson Plans (<?= count($plans) ?>)</h3>
    <a href="<?= url('/admin/teacher/lesson_plan_add.php') ?>" class="btn btn-primary btn-sm">+ New Lesson Plan</a>
  </div>

  <?php if ($subjects): ?>
  <form method="get" class="form-row" style="align-items:flex-end;gap:10px;max-width:420px;margin-bottom:18px;">
    <div class="form-group" style="margin:0;flex:1;">
      <label for="lp-subject">Filter by subject</label>
      <select id="lp-subject" name="subject">
        <option value="">All subjects</option>
        <?php foreach ($subjects as $s): ?>
          <option value="<?= e($s['subject']) ?>" <?= $subjectFilter === $s['subject'] ? 'selected' : '' ?>><?= e($s['subject']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-ghost btn-sm">Filter</button>
    <?php if ($subjectFilter !== ''): ?><a href="<?= url('/admin/teacher/lesson_plans.php') ?>" class="btn btn-ghost btn-sm">Clear</a><?php endif; ?>
  </form>
  <?php endif; ?>

  <?php if ($plans): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table keep-table">
      <thead><tr><th>Title</th><th>Subject</th><th>Class</th><th>Date</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($plans as $p): ?>
        <tr>
          <td data-label="Title"><?= e($p['title']) ?></td>
          <td data-label="Subject"><?= e($p['subject']) ?></td>
          <td data-label="Class"><?= e($p['class_label'] ?? '—') ?></td>
          <td data-label="Date"><?= $p['lesson_date'] ? e(format_date($p['lesson_date'], 'd M Y')) : '—' ?></td>
          <td data-label="Status"><span class="badge <?= $p['is_published'] ? 'badge-success' : 'badge-neutral' ?>"><?= $p['is_published'] ? 'Published' : 'Draft' ?></span></td>
          <td data-label="Actions">
            <div class="row-actions">
              <a href="<?= url('/admin/teacher/lesson_plan_view.php?id=') . (int) $p['id'] ?>" class="card-link">View</a>
              <a href="<?= url('/admin/teacher/lesson_plan_edit.php?id=') . (int) $p['id'] ?>" class="card-link">Edit</a>
              <form method="post" action="<?= url('/admin/teacher/lesson_plan_delete.php') ?>"
                    onsubmit="return confirm('Delete lesson plan &quot;<?= e($p['title']) ?>&quot; permanently?');">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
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
    <p class="form-note">No lesson plans yet. <a href="<?= url('/admin/teacher/lesson_plan_add.php') ?>" class="card-link">Create your first lesson plan &rarr;</a></p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>