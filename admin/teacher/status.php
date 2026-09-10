<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'academic_manager']);
require_csrf();

$id = (int) ($_POST['id'] ?? 0);
$to = $_POST['to'] ?? '';

if ($id <= 0 || !in_array($to, ['0', '1'], true)) {
    flash_set('error', 'Invalid request.');
    redirect('/admin/teacher/list.php');
}

try {
    $teacher = db_query(
        'SELECT u.id, u.full_name, u.username, u.email, u.is_active FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? AND r.name = ? LIMIT 1',
        [$id, 'teacher']
    )->fetch();
    if (!$teacher) {
        flash_set('error', 'Teacher account not found.');
    } else {
        db_query('UPDATE users SET is_active = ? WHERE id = ?', [(int) $to, $id]);
        audit('update', 'users', $id, 'Teacher account ' . ($to === '1' ? 'approved/activated' : 'deactivated') . ' for ' . $teacher['full_name']);
        if ($to === '1' && !empty($teacher['email'])) {
            send_teacher_approved_email($teacher['email'], $teacher['full_name'], $teacher['username']);
        }
        flash_set('success', $to === '1'
            ? "Teacher account for {$teacher['full_name']} is now active and can sign in."
            : "Teacher account for {$teacher['full_name']} was deactivated.");
    }
} catch (Throwable $e) {
    khs_log('database', 'Teacher status update failed: ' . $e->getMessage());
    flash_set('error', 'Could not update the account. The error has been logged.');
}

redirect('/admin/teacher/list.php');