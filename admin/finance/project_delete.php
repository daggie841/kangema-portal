<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'finance_manager']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $id = (int) ($_POST['id'] ?? 0);

    try {
        $project = db_query('SELECT id, name FROM development_projects WHERE id = ?', [$id])->fetch();
        if ($project) {
            db_query('DELETE FROM development_projects WHERE id = ?', [$id]);
            audit('delete', 'development_projects', $id, $project['name']);
            flash_set('success', 'Project "' . $project['name'] . '" deleted.');
            redirect('/admin/finance/index.php#projects');
        }
        flash_set('error', 'Project not found.');
    } catch (Throwable $e) {
        khs_log('database', 'Project delete failed: ' . $e->getMessage());
        flash_set('error', 'Could not delete the project. The error has been logged.');
    }
} else {
    flash_set('error', 'Invalid request.');
}

redirect('/admin/finance/index.php#projects');