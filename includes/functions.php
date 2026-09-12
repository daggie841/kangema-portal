<?php
/**
 * includes/functions.php
 * General-purpose helpers shared by public pages and the admin panel.
 */

/** Escape output for safe HTML rendering (XSS protection). */
function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Build a friendly filename for the `download` attribute.
 * Files stay stored under random names; this only controls what the
 * browser names the file when the user saves it, e.g.
 * "Form 4 Term 3 2026 Fees.pdf".
 */
function download_filename(string $label, string $storedPath): string {
    $ext = strtolower((string) pathinfo($storedPath, PATHINFO_EXTENSION));
    if (!preg_match('/^[a-z0-9]{1,5}$/', $ext)) {
        $ext = '';
    }
    $base = trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z0-9 _-]/', '', $label)));
    if ($base === '') {
        $base = 'document';
    }
    return $base . ($ext !== '' ? '.' . $ext : '');
}

/** Trim + strip tags from user-submitted text input. */
function clean(?string $value): string {
    return trim(strip_tags($value ?? ''));
}

/**
 * Build a correct site URL for any internal path, whether the app is
 * deployed at the domain root or in a subfolder. Always use this (or
 * redirect(), which calls it automatically) instead of hardcoding paths
 * like "/admin/index.php" directly in href/action/src attributes.
 *
*  url('/admin/index.php')  ->  '/admin/index'          (root deploy)
 *  url('/admin/index.php')  ->  '/kangema-app/admin/index' (subfolder)
 *  url('/admin/teacher/edit.php?id=3') -> '/admin/teacher/edit?id=3'
 */
function url(string $path): string {
    $clean = preg_replace('/\.(php|html)(?=[?#]|$)/i', '', (string) $path);
    return BASE_URL . '/' . ltrim(($clean !== null ? $clean : $path), '/');
}

/**
 * Resolve a file path stored in the database (e.g. an uploaded image or
 * document path like '/uploads/gallery/xxx.jpg') into a correct URL.
 * Leaves absolute external URLs (http/https, used for placeholder stock
 * images) untouched. Returns '' for empty values.
 */
function upload_url(?string $storedPath): string {
    if (!$storedPath) {
        return '';
    }
    if (preg_match('#^https?://#i', $storedPath)) {
        return $storedPath;
    }
    return url($storedPath);
}

function redirect(string $path): void {
    header('Location: ' . url($path));
    exit;
}

// ---------------- CSRF protection ----------------
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): bool {
    $token = $_POST['csrf_token'] ?? '';
    $valid = !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    if (!$valid) {
        khs_log('security', 'CSRF token mismatch', [
            'uri' => $_SERVER['REQUEST_URI'] ?? '',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
        ]);
    }
    return $valid;
}

function require_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_verify()) {
        http_response_code(419);
        die('Your session expired or the form was resubmitted. Please go back and try again.');
    }
}

// ---------------- Flash messages ----------------
function flash_set(string $type, string $message): void {
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_all(): array {
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

// ---------------- Misc ----------------
function slugify(string $text): string {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}

function format_date(?string $datetime, string $format = 'd M Y'): string {
    if (!$datetime) return '';
    try {
        return (new DateTime($datetime))->format($format);
    } catch (Exception $e) {
        return '';
    }
}

function money_kes(?float $amount): string {
    return 'KES ' . number_format((float) $amount, 0);
}

/**
 * Fetch a single school_settings value by key, with a fallback default.
 * Cached per-request to avoid repeat queries on the same page.
 */
function setting(string $key, string $default = ''): string {
    static $cache = null;
    if ($cache === null) {
        try {
            $rows = db_query('SELECT setting_key, setting_value FROM school_settings')->fetchAll();
            $cache = [];
            foreach ($rows as $row) {
                $cache[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Throwable $e) {
            khs_log('app', 'Failed loading school_settings: ' . $e->getMessage());
            $cache = [];
        }
    }
    return $cache[$key] ?? $default;
}

/**
 * Validate and store an uploaded file. Returns the stored relative path
 * on success, or null on failure (with the reason logged to upload.log).
 * Files are renamed to a random name and stored outside of any PHP
 * execution context assumptions — the uploads folder's .htaccess also
 * blocks script execution as defense in depth.
 */
function handle_upload(string $inputName, string $subfolder, array $allowedTypes): ?string {
    if (empty($_FILES[$inputName]) || $_FILES[$inputName]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES[$inputName];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        khs_log('upload', 'Upload error code ' . $file['error'], ['field' => $inputName]);
        return null;
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        khs_log('upload', 'File exceeds max size', ['field' => $inputName, 'size' => $file['size']]);
        return null;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, $allowedTypes, true)) {
        khs_log('upload', 'Rejected MIME type: ' . $mime, ['field' => $inputName]);
        return null;
    }

    $ext = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', pathinfo($file['name'], PATHINFO_EXTENSION)));
    if ($ext === '') {
        $ext = 'bin';
    }

    $base = pathinfo($file['name'], PATHINFO_FILENAME);
    $base = trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $base), '-');
    if ($base === '') {
        $base = bin2hex(random_bytes(6));
    }
    $base = substr($base, 0, 60);

    $newName = $base . '.' . $ext;
    $destDir = UPLOAD_PATH . '/' . $subfolder;

    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }

    if (file_exists($destDir . '/' . $newName)) {
        $newName = $base . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    }
    $destPath = $destDir . '/' . $newName;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        khs_log('upload', 'move_uploaded_file failed', ['field' => $inputName, 'dest' => $destPath]);
        return null;
    }

    return UPLOAD_URL . '/' . $subfolder . '/' . $newName;
}

/**
 * Record one page view for the admin traffic graph.
 * Called from includes/header.php on every public page; failures are
 * logged and never interrupt the request.
 */
function track_page_view(string $page, string $path = ''): bool {
    try {
        db_query('INSERT INTO page_visits (page, path) VALUES (?, ?)', [$page, $path]);
        return true;
    } catch (Throwable $e) {
        khs_log('database', 'Page view tracking failed: ' . $e->getMessage());
        return false;
    }
}
