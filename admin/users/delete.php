<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin']);

$id = (int) ($_GET['id'] ?? 0);

try {
    $user = db_query(
        'SELECT u.id, u.full_name, u.username, r.name AS role FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?',
        [$id]
    )->fetch();
} catch (Throwable $e) {
    khs_log('app', 'User delete load failed: ' . $e->getMessage());
    $user = null;
}

if (!$user || $user['role'] === 'super_admin') {
    flash_set('error', $user ? 'Super Admin accounts are protected and cannot be deleted here.' : 'User not found.');
    redirect('/admin/users/list.php');
}

try {
    // Referencing rows keep their history: author/assignee/owner FKs are SET NULL.
    db_query('DELETE FROM users WHERE id = ?', [$id]);
    audit('delete', 'users', $id, $user['full_name'] . ' (' . $user['username'] . ')');
    flash_set('success', "Account for {$user['full_name']} permanently deleted.");
} catch (Throwable $e) {
    khs_log('database', 'User delete failed: ' . $e->getMessage());
    flash_set('error', 'Could not delete the account. The error has been logged.');
}

redirect('/admin/users/list.php');
