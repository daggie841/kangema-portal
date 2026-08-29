<?php
require 'config/bootstrap.php';
require_once __DIR__ . '/../config/config.php';
// Render the nav markup logic without a session by re-declaring minimal state:
$_SESSION['user'] = ['id' => 1, 'name' => 'Admin', 'role' => 'super_admin', 'roles' => ['super_admin']];
$pageTitle = 'Test';
$activeSidebar = 'alumni';
$user = current_user();
// copy sb helpers inline
function sb_active2(string $key, string $active): string { return $key === $active ? 'active' : ''; }
function sb_can2($roles): bool {
    if ($roles === '*') return true;
    if (has_role(['super_admin'])) return true;
    return (array) $roles !== [] && has_role((array) $roles);
}
$HTML = new ReflectionFunction('file_get_contents');
ob_start();
// replicate group render header portion (trimmed) for verification
require 'includes/admin_header.php';
ob_end_clean();
echo "rendered without fatal\n";