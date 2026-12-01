<?php
/**
 * includes/parent_auth.php
 * Parent portal authentication.
 *
 * Parents are a separate audience from staff: they never use the users/roles
 * tables. An account is verified against a guardian contact recorded by the
 * school, then signed in with a one-time code sent to that registered email.
 * Phone numbers are stored so SMS delivery can be added later without
 * changing the verification rules.
 *
 * Security rules:
 *  - An admission number alone never grants access.
 *  - The guardian email/phone must match an existing student_guardians row.
 *  - The student's class is always read from the database, never from input.
 *  - OTP codes are hashed, expire after 10 minutes and allow 5 attempts.
 */
require_once __DIR__ . '/calendar.php';

const PARENT_OTP_TTL = 600;
const PARENT_OTP_MAX_ATTEMPTS = 5;
const PARENT_OTP_RESEND_SECONDS = 45;

function parent_current(): ?array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $id = (int) ($_SESSION['parent_id'] ?? 0);
    if ($id <= 0) {
        return null;
    }
    try {
        $row = db_query('SELECT * FROM parent_accounts WHERE id = ? AND is_active = 1 LIMIT 1', [$id])->fetch();
    } catch (Throwable $e) {
        khs_log('parent', 'Parent session lookup failed: ' . $e->getMessage());
        $row = null;
    }
    if (!$row) {
        unset($_SESSION['parent_id'], $_SESSION['parent_child_id']);
        return null;
    }
    $cache = $row;
    return $cache;
}

function parent_logged_in(): bool
{
    return parent_current() !== null;
}

function parent_require_login(): void
{
    if (!parent_logged_in()) {
        $next = $_SERVER['REQUEST_URI'] ?? '';
        $_SESSION['parent_after_login'] = $next;
        flash_set('info', 'Please sign in to the parent portal.');
        redirect('/parent/login.php');
    }
}

function parent_sign_in(int $parentId): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        @session_regenerate_id(true);
    }
    $_SESSION['parent_id'] = $parentId;
    unset($_SESSION['parent_child_id']);
    try {
        db_query('UPDATE parent_accounts SET last_login_at = NOW() WHERE id = ?', [$parentId]);
    } catch (Throwable $e) {
        khs_log('parent', 'Parent last-login update failed: ' . $e->getMessage());
    }
}

function parent_sign_out(): void
{
    unset($_SESSION['parent_id'], $_SESSION['parent_child_id'], $_SESSION['parent_pending']);
}

function parent_children(): array
{
    $parent = parent_current();
    if (!$parent) {
        return [];
    }
    return cal_parent_children((int) $parent['id']);
}

function parent_active_child(): ?array
{
    $children = parent_children();
    if (!$children) {
        return null;
    }
    $wanted = (int) ($_SESSION['parent_child_id'] ?? 0);
    foreach ($children as $c) {
        if ((int) $c['id'] === $wanted) {
            return $c;
        }
    }
    $_SESSION['parent_child_id'] = (int) $children[0]['id'];
    return $children[0];
}

function parent_set_child(int $studentId): bool
{
    foreach (parent_children() as $c) {
        if ((int) $c['id'] === $studentId) {
            $_SESSION['parent_child_id'] = $studentId;
            return true;
        }
    }
    return false;
}

function parent_account_by_email(string $email): ?array
{
    try {
        $row = db_query('SELECT * FROM parent_accounts WHERE email = ? LIMIT 1', [mb_strtolower(trim($email))])->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        khs_log('parent', 'Parent lookup failed: ' . $e->getMessage());
        return null;
    }
}

function parent_mask_email(string $email): string
{
    [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');
    if ($domain === '') {
        return $email;
    }
    $shown = mb_substr($name, 0, 1);
    return $shown . str_repeat('•', max(2, mb_strlen($name) - 1)) . '@' . $domain;
}

function parent_mask_phone(?string $phone): string
{
    $digits = preg_replace('/\D+/', '', (string) $phone);
    if ($digits === '') {
        return '';
    }
    return str_repeat('•', max(0, strlen($digits) - 3)) . substr($digits, -3);
}

function parent_norm_phone(?string $phone): string
{
    $digits = preg_replace('/\D+/', '', (string) $phone);
    // Kenyan numbers are written 07..., 2547... or +2547... — compare the last 9 digits.
    return strlen($digits) > 9 ? substr($digits, -9) : $digits;
}

/**
 * Find a student and a guardian whose recorded contact matches.
 * Returns null when anything does not match, so the caller can show one
 * generic message without revealing which detail was wrong.
 */
function parent_find_guardian_match(string $admissionNo, string $contact): ?array
{
    $admissionNo = trim($admissionNo);
    $contact = trim($contact);
    if ($admissionNo === '' || $contact === '') {
        return null;
    }
    try {
        $student = db_query(
            'SELECT * FROM attendance_students WHERE UPPER(admission_no) = UPPER(?) ORDER BY id DESC LIMIT 1',
            [$admissionNo]
        )->fetch();
        if (!$student) {
            return null;
        }
        $guardians = db_query('SELECT * FROM student_guardians WHERE student_id = ? ORDER BY is_primary DESC, id', [(int) $student['id']])->fetchAll();
    } catch (Throwable $e) {
        khs_log('parent', 'Guardian match query failed: ' . $e->getMessage());
        return null;
    }

    $isEmail = filter_var($contact, FILTER_VALIDATE_EMAIL) !== false;
    $contactPhone = parent_norm_phone($contact);
    foreach ($guardians as $g) {
        if ($isEmail) {
            if (!empty($g['email']) && mb_strtolower($g['email']) === mb_strtolower($contact)) {
                return ['student' => $student, 'guardian' => $g];
            }
        } elseif ($contactPhone !== '' && !empty($g['phone']) && parent_norm_phone($g['phone']) === $contactPhone) {
            return ['student' => $student, 'guardian' => $g];
        }
    }
    return null;
}

/** A guardian email matching the signed-in parent's account email. */
/**
 * All students whose guardian record uses this email address.
 */
function parent_students_by_guardian_email(string $email): array {
    $email = mb_strtolower(trim($email));
    if ($email === '') return [];
    try {
        return db_query(
            'SELECT s.* FROM attendance_students s
             JOIN student_guardians g ON g.student_id = s.id
             WHERE LOWER(g.email) = ?
             GROUP BY s.id ORDER BY s.full_name',
            [$email]
        )->fetchAll();
    } catch (Throwable $e) {
        khs_log('parent', 'students_by_guardian_email failed: ' . $e->getMessage());
        return [];
    }
}

function parent_can_link_student(int $parentId, string $admissionNo): ?array
{
    $parent = parent_current();
    if (!$parent || (int) $parent['id'] !== $parentId) {
        return null;
    }
    try {
        $student = db_query(
            'SELECT * FROM attendance_students WHERE UPPER(admission_no) = UPPER(?) ORDER BY id DESC LIMIT 1',
            [trim($admissionNo)]
        )->fetch();
        if (!$student) {
            return null;
        }
        $match = db_query(
            'SELECT * FROM student_guardians WHERE student_id = ? AND LOWER(email) = LOWER(?) ORDER BY is_primary DESC, id DESC LIMIT 1',
            [(int) $student['id'], (string) $parent['email']]
        )->fetch();
        return $match ? ['student' => $student, 'guardian' => $match] : null;
    } catch (Throwable $e) {
        khs_log('parent', 'Child link match failed: ' . $e->getMessage());
        return null;
    }
}

/**
 * All unlinked students a signed-in parent may add, sharing the parent's email.
 */
function parent_linkable_students(int $parentId): array {
    $parent = parent_current();
    if (!$parent || (int) $parent['id'] !== $parentId) return [];
    $email = mb_strtolower(trim((string) $parent['email']));
    $linked = array_map(static fn($x) => (int) $x['id'], parent_children());
    $out = [];
    foreach (parent_students_by_guardian_email($email) as $s) {
        if (!in_array((int) $s['id'], $linked, true)) $out[] = $s;
    }
    return $out;
}

function parent_create_account(string $email, string $name): int
{
    $email = mb_strtolower(trim($email));
    $name = trim($name);
    if ($name === '') {
        $name = 'Parent / Guardian';
    }
    db_query(
        'INSERT INTO parent_accounts (full_name, email, password_hash, is_active, email_verified_at) VALUES (?, ?, ?, 1, NOW())',
        [mb_substr($name, 0, 120), $email, password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)]
    );
    return (int) db()->lastInsertId();
}

function parent_link_student(int $parentId, int $studentId, string $relationship = 'Parent'): void
{
    db_query(
        'INSERT INTO parent_students (parent_id, student_id, relationship, verified_at) VALUES (?, ?, ?, NOW())
         ON DUPLICATE KEY UPDATE verified_at = COALESCE(verified_at, NOW()), relationship = VALUES(relationship)',
        [$parentId, $studentId, mb_substr($relationship !== '' ? $relationship : 'Parent', 0, 40)]
    );
}

function parent_account_children_count(int $parentId): int
{
    try {
        $row = db_query('SELECT COUNT(*) AS c FROM parent_students WHERE parent_id = ? AND verified_at IS NOT NULL', [$parentId])->fetch();
        return (int) ($row['c'] ?? 0);
    } catch (Throwable $e) {
        return 0;
    }
}

/* ------------------------------------------------------------------ OTP */

/**
 * Start a pending verification. The OTP itself is only kept in the session
 * (hashed), never written to the browser.
 */
function parent_pending_start(array $data): void
{
    $_SESSION['parent_pending'] = array_merge($data, [
        'otp_hash' => '',
        'otp_expires' => 0,
        'otp_attempts' => 0,
        'otp_sent_at' => 0,
        'started_at' => time(),
    ]);
}

function parent_pending(): ?array
{
    $p = $_SESSION['parent_pending'] ?? null;
    return is_array($p) ? $p : null;
}

function parent_pending_ready(): bool
{
    $p = parent_pending();
    return $p !== null && ($p['otp_expires'] ?? 0) >= time();
}

function parent_pending_clear(): void
{
    unset($_SESSION['parent_pending']);
}

function parent_pending_expired(): bool
{
    $p = parent_pending();
    return $p === null || ($p['otp_expires'] ?? 0) < time();
}

/**
 * Send the pending OTP. Currently email-only; the phone number is kept in the
 * pending record so an SMS adapter can be added later.
 */
function parent_deliver_otp(): array
{
    $p = $_SESSION['parent_pending'] ?? null;
    if (!is_array($p)) {
        return ['ok' => false, 'error' => 'Start the verification again.'];
    }
    if (($p['otp_sent_at'] ?? 0) > 0 && ($p['otp_sent_at'] ?? 0) > time() - PARENT_OTP_RESEND_SECONDS) {
        return ['ok' => false, 'error' => 'Please wait a moment before requesting another code.'];
    }
    $otp = (string) random_int(100000, 999999);
    $p['otp_hash'] = password_hash($otp, PASSWORD_DEFAULT);
    $p['otp_expires'] = time() + PARENT_OTP_TTL;
    $p['otp_attempts'] = 0;
    $p['otp_sent_at'] = time();
    $_SESSION['parent_pending'] = $p;

    $email = (string) ($p['email'] ?? '');
    $name = (string) ($p['name'] ?? 'Parent');
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'There is no valid email address on file for this account. Please contact the school office.'];
    }

    $purpose = [
        'activate' => 'Activate your parent account',
        'login' => 'Sign in to the parent portal',
        'link' => 'Add another child to your account',
    ][$p['mode'] ?? 'login'] ?? 'Parent portal verification';

    $school = setting('school_name', APP_NAME);
    $body = 'Dear ' . $name . ",\n\n"
          . $purpose . " for " . $school . ".\n\n"
          . 'Your one-time verification code is: ' . $otp . "\n\n"
          . 'The code expires in 10 minutes. If you did not request it, you can ignore this email.' . "\n\n"
          . 'For your security, never share this code with anyone.' . "\n\n"
          . $school;

    $sent = false;
    try {
        require_once __DIR__ . '/../email/email_template.php';
        $verifyUrl = url('/parent/verify.php');
        $bodyHtml = '<p style="margin:0 0 14px 0;color:#374151;">Dear ' . e($name) . ',</p>'
            . '<p style="margin:0 0 14px 0;color:#374151;">' . e($purpose) . ' for ' . e($school) . '.</p>'
            . '<p style="margin:0 0 8px 0;color:#374151;">Your one-time verification code is:</p>'
            . '<p style="margin:0 0 16px 0;text-align:center;font-size:32px;letter-spacing:0.35em;font-weight:700;color:#0b4a3a;">' . e($otp) . '</p>'
            . '<p style="margin:0 0 14px 0;color:#374151;">The code expires in 10 minutes. If you did not request it, you can ignore this email.</p>'
            . '<p style="margin:0;color:#6b7280;font-size:12px;">For your security, never share this code with anyone.</p>';
        $html = khs_email_html(
            'Your verification code',
            $bodyHtml,
            ['url' => $verifyUrl, 'label' => 'Enter your code'],
            $school
        );
        $sent = khs_mail($email, $school . ' — parent verification code', $body, ['html' => $html]);
    } catch (Throwable $e) {
        khs_log('parent', 'OTP email failed: ' . $e->getMessage());
    }
    unset($_SESSION['parent_pending']['otp_plain_once']);
    if (!$sent) {
        return ['ok' => false, 'error' => 'We could not send the email just now. Please try again in a moment or contact the school office.'];
    }
    return ['ok' => true, 'email' => $email];
}

/** @return string ok|expired|attempts|bad|empty */
function parent_check_otp(string $otp): string
{
    $p = $_SESSION['parent_pending'] ?? null;
    if (!is_array($p)) {
        return 'expired';
    }
    if (($p['otp_expires'] ?? 0) < time()) {
        return 'expired';
    }
    if (($p['otp_attempts'] ?? 0) >= PARENT_OTP_MAX_ATTEMPTS) {
        return 'attempts';
    }
    $otp = preg_replace('/\D+/', '', $otp);
    if (strlen($otp) !== 6) {
        $_SESSION['parent_pending']['otp_attempts'] = (int) ($p['otp_attempts'] ?? 0) + 1;
        return 'bad';
    }
    if (!password_verify($otp, (string) ($p['otp_hash'] ?? ''))) {
        $_SESSION['parent_pending']['otp_attempts'] = (int) ($p['otp_attempts'] ?? 0) + 1;
        return 'bad';
    }
    return 'ok';
}

/* --------------------------------------------------- Visible activities */

/**
 * Published activities a parent may see for one child: all public activities
 * plus parent-restricted activities targeted at that child's class or record.
 * Student names are never needed to decide visibility here.
 */
function parent_visible_events(int $studentId, int $year, int $term, ?string $from = null, ?string $to = null, string $q = '', int $categoryId = 0): array
{
    $where = [
        "e.status IN ('published','postponed','cancelled')",
        'e.year = ?',
        'e.term = ?',
    ];
    $params = [$year, $term];
    if ($categoryId > 0) {
        $where[] = 'e.category_id = ?';
        $params[] = $categoryId;
    }
    if ($q !== '') {
        $where[] = '(e.title LIKE ? OR e.description LIKE ? OR e.venue LIKE ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like);
    }
    if ($from !== null && $to !== null) {
        $where[] = 'e.start_date <= ? AND COALESCE(e.end_date, e.start_date) >= ?';
        array_push($params, $to, $from);
    }
    try {
        $rows = db_query(
            "SELECT e.*, c.name AS category_name, c.slug AS category_slug, c.color AS category_color
             FROM calendar_events e
             LEFT JOIN calendar_event_categories c ON c.id = e.category_id
             WHERE " . implode(' AND ', $where) . '
             ORDER BY e.start_date ASC, e.start_time ASC, e.id ASC',
            $params
        )->fetchAll();
    } catch (Throwable $e) {
        khs_log('parent', 'Visible events query failed: ' . $e->getMessage());
        return [];
    }

    $out = [];
    foreach ($rows as $ev) {
        if (($ev['visibility'] ?? 'public') === 'public') {
            $out[] = $ev;
            continue;
        }
        if ($studentId > 0 && cal_event_matches_student($ev, $studentId)) {
            $out[] = $ev;
        }
    }
    return $out;
}

/** Target description that never reveals other students' names. */
function parent_target_label(array $event, ?array $child = null): string
{
    $scope = $event['audience_scope'] ?? 'school';
    if ($scope === 'school') {
        return 'Entire school';
    }
    if ($scope === 'classes') {
        $targets = cal_event_targets((int) $event['id']);
        return $targets['classes'] ? implode(', ', $targets['classes']) : 'Selected classes';
    }
    return $child ? 'Selected for ' . $child['full_name'] : 'Selected students';
}

/* ------------------------------------------------------- Notifications */
function parent_unread_notifications(int $parentId): int
{
    try {
        $row = db_query(
            "SELECT COUNT(*) AS c FROM calendar_notifications WHERE parent_id = ? AND channel = 'portal' AND read_at IS NULL",
            [$parentId]
        )->fetch();
        return (int) ($row['c'] ?? 0);
    } catch (Throwable $e) {
        khs_log('parent', 'Unread notification count failed: ' . $e->getMessage());
        return 0;
    }
}

function parent_notifications(int $parentId, int $limit = 100): array
{
    try {
        return db_query(
            "SELECT n.*, e.title, e.slug, e.start_date, e.end_date, e.start_time, e.end_time, e.all_day, e.status AS event_status, e.visibility
             FROM calendar_notifications n
             JOIN calendar_events e ON e.id = n.event_id
             WHERE n.parent_id = ? AND n.channel = 'portal'
             ORDER BY n.created_at DESC, n.id DESC LIMIT " . (int) $limit,
            [$parentId]
        )->fetchAll();
    } catch (Throwable $e) {
        khs_log('parent', 'Notification list failed: ' . $e->getMessage());
        return [];
    }
}

/** Mark every portal notification for an event (or all) as read. */
function parent_mark_notifications_read(int $parentId, ?int $eventId = null): void
{
    try {
        if ($eventId === null) {
            db_query("UPDATE calendar_notifications SET read_at = NOW() WHERE parent_id = ? AND channel = 'portal' AND read_at IS NULL", [$parentId]);
        } else {
            db_query("UPDATE calendar_notifications SET read_at = NOW() WHERE parent_id = ? AND channel = 'portal' AND event_id = ? AND read_at IS NULL", [$parentId, $eventId]);
        }
    } catch (Throwable $e) {
        khs_log('parent', 'Mark notifications read failed: ' . $e->getMessage());
    }
}
