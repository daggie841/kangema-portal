<?php
/**
 * admin/notifications/api.php
 * JSON endpoint behind the admin bell.
 *   GET  → { unread: n, items: [...] }   latest notifications for this role
 *   POST → { action: "read"|"read_all", id? }   mark read, returns fresh count
 */
require_once __DIR__ . '/../../config/bootstrap.php';
require_login();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$role = current_user()['role'] ?? '';

// Security alerts are for super admins only; everything else is shared.
$visible = "WHERE (target_role IS NULL OR target_role = ?)";

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();
        $action = $_POST['action'] ?? '';
        if ($action === 'read_all') {
            db_query("UPDATE notifications SET is_read = 1 WHERE is_read = 0 AND (target_role IS NULL OR target_role = ?)", [$role]);
        } elseif ($action === 'read') {
            $id = (int) ($_POST['id'] ?? 0);
            db_query("UPDATE notifications SET is_read = 1 WHERE id = ? AND (target_role IS NULL OR target_role = ?)", [$id, $role]);
        }
    }

    $unread = (int) db_query(
        "SELECT COUNT(*) c FROM notifications $visible AND is_read = 0",
        [$role]
    )->fetch()['c'];

    $rows = db_query(
        "SELECT id, type, title, body, link, is_read, created_at
         FROM notifications $visible
         ORDER BY created_at DESC, id DESC
         LIMIT 8",
        [$role]
    )->fetchAll();

    echo json_encode([
        'unread' => $unread,
        'items' => array_map(function ($r) {
            return [
                'id' => (int) $r['id'],
                'type' => $r['type'],
                'title' => $r['title'],
                'body' => $r['body'],
                'link' => $r['link'] ? url($r['link']) : null,
                'unread' => (bool) $r['is_read'] === false,
                'created_at' => $r['created_at'],
            ];
        }, $rows),
    ]);
} catch (Throwable $e) {
    khs_log('database', 'Notification API failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['unread' => 0, 'items' => [], 'error' => 'Notification feed unavailable.']);
}
