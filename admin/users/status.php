<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin']);

$id = (int) ($_POST['id'] ?? 0);
$to = ($_POST['to'] ?? '') === '1' ? 1 : 0;

try {
    $user = db_query(
        'SELECT u.id, u.full_name, u.username, r.name AS role FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?',
        [$id]
    )->fetch();
} catch (Throwable $e) {
    khs_log('app', 'User status load failed: ' . $e->getMessage());
    $user = null;
}

if (!$user || $user['role'] === 'super_admin') {
    flash_set('error', $user ? 'Super Admin accounts are protected and cannot be changed here.' : 'User not found.');
    redirect('/admin/users/list.php');
}

if ($user['id'] === (current_user()['id'] ?? 0)) {
    flash_set('error', 'You cannot change your own account status.');
    redirect('/admin/users/list.php');
}

try {
    db_query('UPDATE users SET is_active = ?, failed_login_attempts = 0, locked_until = NULL WHERE id = ?', [$to, $id]);
    audit('status', 'users', $id, ($to ? 'Activated' : 'Deactivated') . ' — ' . $user['full_name'] . ' (' . $user['username'] . ')');
    if ($to) {
        // Reactivation also clears any login lockout.
        flash_set('success', "Account for {$user['full_name']} activated.");
    } else {
        flash_set('success', "Account for {$user['full_name']} deactivated — they can no longer log in.");
    }
} catch (Throwable $e) {
    khs_log('database', 'User status update failed: ' . $e->getMessage());
    flash_set('error', 'Could not update the account. The error has been logged.');
}

redirect('/admin/users/list.php');
