<?php
/**
 * includes/auth.php
 * Session-based admin authentication with bcrypt password hashing,
 * login-attempt throttling, role-based access control, and audit logging.
 */

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool {
    return isset($_SESSION['user']);
}

function has_role(array $allowedRoles): bool {
    $user = current_user();
    return $user && in_array($user['role'], $allowedRoles, true);
}

/** Call at the top of every protected admin page. */
function require_login(): void {
    if (!is_logged_in()) {
        redirect('/admin/login.php');
    }
}

function require_role(array $allowedRoles): void {
    require_login();
    if (!has_role($allowedRoles) && !has_role(['super_admin'])) {
        khs_log('security', 'Permission denied', [
            'user' => current_user()['username'] ?? 'unknown',
            'required' => $allowedRoles,
            'uri' => $_SERVER['REQUEST_URI'] ?? '',
        ]);
        http_response_code(403);
        die('<h1>403 Forbidden</h1><p>You do not have permission to access this page.</p>');
    }
}

function audit(string $action, string $entity = null, ?int $entityId = null, string $details = ''): void {
    try {
        db_query(
            'INSERT INTO audit_logs (user_id, action, entity, entity_id, details, ip_address) VALUES (?, ?, ?, ?, ?, ?)',
            [current_user()['id'] ?? null, $action, $entity, $entityId, $details, $_SERVER['REMOTE_ADDR'] ?? null]
        );
    } catch (Throwable $e) {
        khs_log('database', 'Audit log insert failed: ' . $e->getMessage());
    }
}

/**
 * Attempt to log a user in. Returns 'ok' on success, or a short failure
 * code ('no_user', 'bad_password', 'locked', 'error') so callers can tell
 * the user exactly what went wrong. Locks the account after MAX_LOGIN_ATTEMPTS
 * failures for LOCKOUT_MINUTES, and logs every attempt (success or failure).
 */
function attempt_login(string $username, string $password) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    try {
        $stmt = db_query(
            'SELECT u.*, r.name AS role_name FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.username = ? AND u.is_active = 1 LIMIT 1',
            [$username]
        );
        $user = $stmt->fetch();

        if (!$user) {
            khs_log('auth', "Login failed — unknown username '$username'", ['ip' => $ip]);
            return 'no_user';
        }

        if (!empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
            khs_log('security', "Login blocked — account locked for '$username'", ['ip' => $ip]);
            return 'locked';
        }

        if (!password_verify($password, $user['password_hash'])) {
            $attempts = (int) $user['failed_login_attempts'] + 1;
            $lockedUntil = null;
            if ($attempts >= MAX_LOGIN_ATTEMPTS) {
                $lockedUntil = date('Y-m-d H:i:s', strtotime('+' . LOCKOUT_MINUTES . ' minutes'));
                khs_log('security', "Account locked after $attempts failed attempts for '$username'", ['ip' => $ip]);
                notify_admins(
                    "Admin account locked: '$username'",
                    "Locked after $attempts failed password attempts from IP $ip.",
                    'security',
                    '/admin/users/list.php',
                    'super_admin'
                );
            } elseif ($attempts >= 3) {
                notify_admins(
                    "Failed admin logins: '$username'",
                    "$attempts wrong password attempts from IP $ip.",
                    'security',
                    '/admin/users/list.php',
                    'super_admin'
                );
            }
            db_query('UPDATE users SET failed_login_attempts = ?, locked_until = ? WHERE id = ?',
                [$attempts, $lockedUntil, $user['id']]);
            khs_log('auth', "Login failed — wrong password for '$username'", ['ip' => $ip, 'attempt' => $attempts]);
            return 'bad_password';
        }

        // Success: reset throttling, refresh session id, store minimal user data
        db_query('UPDATE users SET failed_login_attempts = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?', [$user['id']]);
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => $user['full_name'],
            'username' => $user['username'],
            'role' => $user['role_name'],
        ];
        khs_log('auth', "Login success for '$username'", ['ip' => $ip]);
        audit('login', 'users', (int) $user['id']);
        return 'ok';

    } catch (Throwable $e) {
        khs_log('database', 'attempt_login query failed: ' . $e->getMessage());
        return 'error';
    }
}

function do_logout(): void {
    $user = current_user();
    if ($user) {
        khs_log('auth', "Logout for '{$user['username']}'");
        audit('logout', 'users', $user['id']);
    }
    $_SESSION = [];
    session_destroy();
}
