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
 * Heuristic detector for common SQL-injection payloads seen in login forms
 * (e.g. `' OR '1'='1`, `0 or 1=1`, `admin'--`). If a field looks like one,
 * we bail out silently, log a security alert, and never even query the DB.
 */
function looks_like_sqli_attack(string ...$inputs): bool {
    $patterns = [
        "/(\bOR|\bAND)\s+\d+\s*=\s*\d+/i",   // OR 1=1, AND 2=2
        "/'(\s*(OR|AND)\s*)?'[^']*'/i",        // ' OR '1'='1
        "/--/",                                // comment terminator
        "/;\s*(DROP|DELETE|UPDATE|INSERT|SELECT|UNION)\b/i",
        "/\*\s*\*/",                           // ** jointure trick
        "/\bUNION\b.*\bSELECT\b/i",
    ];
    foreach ($inputs as $value) {
        if ($value === '') continue;
        foreach ($patterns as $p) {
            if (preg_match($p, $value)) return true;
        }
    }
    return false;
}

/**
 * Generate a fresh 6-digit unlock OTP, store only its bcrypt hash (plus a
 * 10-minute expiry) on the user row, and return the raw code to email.
 * Returns null if the code could not be stored.
 */
function issue_login_otp(int $userId): ?string {
    $otp = (string) random_int(100000, 999999);
    $hash = password_hash($otp, PASSWORD_DEFAULT);
    $expires = date('Y-m-d H:i:s', time() + LOGIN_OTP_TTL) ?: null;
    try {
        db_query(
            'UPDATE users SET login_unlock_otp_hash = ?, login_unlock_otp_expires_at = ? WHERE id = ?',
            [$hash, $expires, $userId]
        );
        return $otp;
    } catch (Throwable $e) {
        khs_log('database', 'Issue login OTP failed: ' . $e->getMessage());
        return null;
    }
}

/** Email the 6-digit unlock code to the account holder. Never throws on failure. */
function send_unlock_otp_email(string $email, string $acctName, string $otp, string $username): void {
    $schoolName  = setting('school_name', 'Kangema High School');
    $subject     = "Your {$schoolName} account unlock code";
    $minutes     = (int) (LOGIN_OTP_TTL / 60);
    // Absolute URL so the button/tap works inside an email client.
    $origin      = preg_match('#^https?://[^/]+#i', (string) APP_URL, $om) ? $om[0] : APP_URL;
    $loginUrl    = $origin . url('/admin/login.php');
    $acctNameE   = e($acctName);
    $otpE        = e($otp);
    $minutesE    = (int) $minutes;
    $usernameE   = e($username);

    // Plain-text fallback (multipart) part.
    $plainBody = "Hello {$acctName},\n\n"
        . "Your {$schoolName} admin account ('{$username}') was locked after too many failed "
        . "sign-in attempts.\n\n"
        . "Your unlock code is: {$otp}\n\n"
        . "Enter this code on the sign-in page to unlock your account. It expires in {$minutes} minutes.\n\n"
        . "Unlock page: {$loginUrl}\n\n"
        . "If you did not try to sign in, someone else may have your username — please change your "
        . "password and let the school administration know.\n\n"
        . "- The {$schoolName} portal";

    // Branded HTML body with a prominent unlock-code badge.
    $bodyHtml = <<<HTML
<p style="margin:0 0 14px 0;">Hello {$acctNameE},</p>
<p style="margin:0 0 14px 0;color:#374151;">Your {$schoolName} admin account (<strong>{$usernameE}</strong>) was locked after too many failed sign-in attempts. To unlock it, enter the code below on the sign-in page.</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:22px 0;">
  <tr>
    <td align="center" style="background:#f3f8f5;border:2px dashed #0b4a3a;border-radius:12px;padding:20px 24px;">
      <div style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#0b4a3a;font-weight:700;margin-bottom:8px;">Your unlock code</div>
      <div style="font-size:34px;font-weight:800;letter-spacing:12px;color:#0b4a3a;font-family:Consolas,Menlo,monospace;padding-left:12px;">{$otpE}</div>
      <div style="font-size:12px;color:#6b7280;margin-top:8px;">Valid for {$minutesE} minutes</div>
    </td>
  </tr>
</table>
<p style="margin:0 0 14px 0;color:#374151;">If you did not try to sign in, someone else may have your username — please change your password and let the school administration know.</p>
HTML;

    try {
        require_once __DIR__ . '/../email/email_template.php';
        $html = khs_email_html(
            'Account unlock',
            $bodyHtml,
            ['url' => $loginUrl, 'label' => 'Go to sign-in'],
            'Copy the code above and enter it on the sign-in page.',
            ''
        );
        $ok = khs_mail($email, $subject, $plainBody, ['html' => $html]);
        if (!$ok) {
            khs_log('mail', "Unlock OTP email to {$email} reported failure");
        }
    } catch (Throwable $e) {
        khs_log('mail', 'Unlock OTP email failed: ' . $e->getMessage());
    }
}

/** Verify an OTP against the user's stored hash + expiry. Clears it on success. */
function verify_login_otp(int $userId, string $otp): bool {
    try {
        $row = db_query('SELECT login_unlock_otp_hash, login_unlock_otp_expires_at FROM users WHERE id = ?', [$userId])->fetch();
        $hash = (string) ($row['login_unlock_otp_hash'] ?? '');
        $expires = (string) ($row['login_unlock_otp_expires_at'] ?? '');
        if ($hash === '' || $expires === '' || strtotime($expires) < time()) {
            return false;
        }
        if (!password_verify($otp, $hash)) {
            return false;
        }
        db_query('UPDATE users SET login_unlock_otp_hash = NULL, login_unlock_otp_expires_at = NULL WHERE id = ?', [$userId]);
        return true;
    } catch (Throwable $e) {
        khs_log('database', 'Verify login OTP failed: ' . $e->getMessage());
        return false;
    }
}

/** Is the account currently locked (lock window still active)? */
function user_is_locked(array $user): bool {
    return !empty($user['locked_until']) && strtotime($user['locked_until']) > time();
}

/** Human-friendly label for the fail-fast sentinel. */
function is_locked_now(array $user): bool {
    return user_is_locked($user);
}

/**
 * Attempt to log a user in. Returns 'ok' on success, or a short failure
 * code ('no_user', 'bad_password', 'locked', 'bad_otp', 'attack', 'error')
 * so callers can tell the user exactly what went wrong.
 *
 * Security behaviour:
 *  - Whitelist-free, parameterised queries (no string interpolation of input).
 *  - After MAX_LOGIN_ATTEMPTS failures the account is locked for
 *    LOCKOUT_MINUTES AND a 6-digit OTP is emailed to the account holder.
 *  - The OTP (verified against a bcrypt hash, valid for LOGIN_OTP_TTL seconds)
 *    unlocks the account; it can then be logged into with the correct password.
 *  - SQL-injection payloads in the form fields short-circuit before any query.
 */
function attempt_login(string $username, string $password, ?string $otp = null) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    // Harden: refuse obvious injection payloads outright.
    if (looks_like_sqli_attack($username, $password)) {
        khs_log('security', 'Blocked SQL-injection-style payload on login form', ['ip' => $ip, 'username' => $username]);
        return 'attack';
    }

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

        // Unlock path: correct OTP clears the lock so a valid password can follow.
        if (user_is_locked($user)) {
            if ($otp === null || $otp === '') {
                khs_log('security', "Login blocked — account locked for '$username'", ['ip' => $ip]);
                return 'locked';
            }
            if (!verify_login_otp((int) $user['id'], $otp)) {
                khs_log('auth', "Invalid unlock OTP for '$username'", ['ip' => $ip]);
                return 'bad_otp';
            }
            db_query(
                'UPDATE users SET failed_login_attempts = 0, locked_until = NULL WHERE id = ?',
                [(int) $user['id']]
            );
            khs_log('auth', "Account unlocked via OTP for '$username'", ['ip' => $ip]);
            $user['failed_login_attempts'] = 0;
            $user['locked_until'] = null;
        }

        if (!password_verify($password, $user['password_hash'])) {
            $attempts = (int) $user['failed_login_attempts'] + 1;
            $lockedUntil = null;
            if ($attempts >= MAX_LOGIN_ATTEMPTS) {
                // Lock AND email a 6-digit unlock code.
                $lockedUntil = date('Y-m-d H:i:s', time() + (LOCKOUT_MINUTES * 60));
                $otp = issue_login_otp((int) $user['id']);
                if ($otp !== null) {
                    send_unlock_otp_email((string) $user['email'], (string) $user['full_name'], $otp, $username);
                }
                khs_log('security', "Account locked after $attempts failed attempts for '$username'; OTP sent", ['ip' => $ip]);
                notify_admins(
                    "Admin account locked: '$username'",
                    "Locked after $attempts failed password attempts from IP $ip. An unlock code was emailed to the account holder.",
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
            // If this attempt just crossed the threshold, the caller should
            // show the "we emailed you a code" screen.
            return $attempts >= MAX_LOGIN_ATTEMPTS ? 'locked_otp_sent' : 'bad_password';
        }

        // Success: reset throttling + any stale OTP, refresh session id, store minimal user data
        db_query(
            'UPDATE users SET failed_login_attempts = 0, locked_until = NULL, login_unlock_otp_hash = NULL, login_unlock_otp_expires_at = NULL, last_login_at = NOW() WHERE id = ?',
            [(int) $user['id']]
        );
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
