<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager']);

$id = (int) ($_GET['id'] ?? 0);

try {
    $post = db_query('SELECT title FROM blogs WHERE id = ?', [$id])->fetch();
    if ($post) {
        db_query('DELETE FROM blogs WHERE id = ?', [$id]);
        audit('delete', 'blogs', $id, $post['title']);
        flash_set('success', 'Blog post deleted.');
    } else {
        flash_set('error', 'Blog post not found.');
    }
} catch (Throwable $e) {
    khs_log('database', 'Blog delete failed: ' . $e->getMessage());
    flash_set('error', 'Could not delete the post. The error has been logged.');
}

redirect('/admin/blogs/list.php');
