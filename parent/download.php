<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../includes/parent_auth.php';

$parent = parent_current();
$id = (int) ($_GET['id'] ?? 0);
if (!$parent || $id <= 0) {
    http_response_code(403);
    exit('Access denied.');
}

try {
    $attachment = db_query('SELECT * FROM calendar_event_attachments WHERE id = ? LIMIT 1', [$id])->fetch();
} catch (Throwable $e) {
    khs_log('parent', 'Attachment lookup failed: ' . $e->getMessage());
    $attachment = null;
}
$event = $attachment ? cal_event((int) $attachment['event_id']) : null;
if (!$attachment || !$event || !cal_parent_can_view_event($event, (int) $parent['id'])) {
    http_response_code(404);
    exit('File not found.');
}

$stored = (string) $attachment['file_path'];
$rel = ltrim(str_replace('/uploads', '', $stored), '/');
$base = realpath(UPLOAD_PATH . '/calendar');
$full = realpath(UPLOAD_PATH . '/' . $rel);
if (!$base || !$full || !str_starts_with($full, $base . DIRECTORY_SEPARATOR) || !is_file($full)) {
    http_response_code(404);
    exit('File not found.');
}

while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . str_replace('"', '', (string) $attachment['original_name']) . '"');
header('Content-Length: ' . filesize($full));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($full);
exit;
