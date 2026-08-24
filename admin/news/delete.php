<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager']);

$id = (int) ($_GET['id'] ?? 0);

try {
    $article = db_query('SELECT title FROM news WHERE id = ?', [$id])->fetch();
    if ($article) {
        db_query('DELETE FROM news WHERE id = ?', [$id]);
        audit('delete', 'news', $id, $article['title']);
        flash_set('success', 'Article deleted.');
    } else {
        flash_set('error', 'Article not found.');
    }
} catch (Throwable $e) {
    khs_log('database', 'News delete failed: ' . $e->getMessage());
    flash_set('error', 'Could not delete the article. The error has been logged.');
}

redirect('/admin/news/list.php');
