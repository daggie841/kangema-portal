<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['teacher']);

$uid = (int) current_user()['id'];
$id = (int) ($_GET['id'] ?? 0);

try {
    $plan = db_query(
        'SELECT lp.*, u.full_name AS teacher_name FROM lesson_plans lp JOIN users u ON u.id = lp.teacher_id WHERE lp.id = ? AND lp.teacher_id = ?',
        [$id, $uid]
    )->fetch();
} catch (Throwable $e) {
    khs_log('app', 'Lesson plan view failed: ' . $e->getMessage());
    $plan = null;
}

if (!$plan) {
    flash_set('error', 'Lesson plan not found or you do not have permission to view it.');
    redirect('/admin/teacher/lesson_plans.php');
}

$pageTitle = $plan['title'];
$activeSidebar = 'teacherLessonPlans';
$bodyHtml = sanitize_rich_html($plan['content']);

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <div>
      <h3><?= e($plan['title']) ?></h3>
      <span class="badge <?= $plan['is_published'] ? 'badge-success' : 'badge-neutral' ?>" style="margin-top:8px;"><?= $plan['is_published'] ? 'Published' : 'Draft' ?></span>
    </div>
    <div style="display:flex;gap:8px;">
      <a href="<?= url('/admin/teacher/lesson_plans.php') ?>" class="btn btn-ghost btn-sm">&larr; All plans</a>
      <a href="<?= url('/admin/teacher/lesson_plan_edit.php?id=') . (int) $plan['id'] ?>" class="btn btn-primary btn-sm">Edit</a>
    </div>
  </div>

  <div class="lp-meta-grid">
    <div class="lp-cell"><span class="lp-key">Subject</span><span class="lp-val"><?= e($plan['subject']) ?></span></div>
    <div class="lp-cell"><span class="lp-key">Topic</span><span class="lp-val"><?= e($plan['topic'] ?? '—') ?></span></div>
    <div class="lp-cell"><span class="lp-key">Class / Stream</span><span class="lp-val"><?= e($plan['class_label'] ?? '—') ?></span></div>
    <div class="lp-cell"><span class="lp-key">Lesson Date</span><span class="lp-val"><?= $plan['lesson_date'] ? e(format_date($plan['lesson_date'], 'd M Y')) : '—' ?></span></div>
    <div class="lp-cell"><span class="lp-key">Duration</span><span class="lp-val"><?= $plan['duration_min'] ? (int) $plan['duration_min'] . ' min' : '—' ?></span></div>
    <div class="lp-cell"><span class="lp-key">Last Updated</span><span class="lp-val"><?= e(format_date($plan['updated_at'], 'd M Y H:i')) ?></span></div>
  </div>

  <div class="lp-body" style="border-top:1px solid var(--color-border);padding-top:18px;">
    <?= $bodyHtml ?>
  </div>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>