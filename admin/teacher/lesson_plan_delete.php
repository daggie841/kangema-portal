<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['teacher']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/teacher/lesson_plans.php');
}
require_csrf();

$uid = (int) current_user()['id'];
$id = (int) ($_POST['id'] ?? 0);

try {
    $plan = db_query('SELECT * FROM lesson_plans WHERE id = ? AND teacher_id = ?', [$id, $uid])->fetch();
    if ($plan) {
        db_query('DELETE FROM lesson_plans WHERE id = ? AND teacher_id = ?', [$id, $uid]);
        audit('delete', 'lesson_plans', $id, "Lesson plan: {$plan['subject']} — {$plan['title']} (teacher: {$uid})");
        flash_set('success', "Lesson plan \"{$plan['title']}\" deleted.");
    } else {
        flash_set('error', 'Lesson plan not found or you do not have permission to delete it.');
    }
} catch (Throwable $e) {
    khs_log('database', 'Lesson plan delete failed: ' . $e->getMessage());
    flash_set('error', 'Could not delete the lesson plan. The error has been logged.');
}

redirect('/admin/teacher/lesson_plans.php');