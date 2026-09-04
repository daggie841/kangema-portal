<?php
/**
 * config/config.php
 * Central application configuration.
 * Reads from environment variables when available (recommended for
 * production) and falls back to local development defaults otherwise.
 * Never commit real production credentials to source control — use
 * a .env file or real environment variables instead.
 */

// Load a local .env file (if present) into the environment so env()
// picks it up. Real credentials should live there — .env is gitignored.
(function () {
    $envFile = __DIR__ . '/../.env';
    if (!is_file($envFile)) return;
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        $pos = strpos($line, '=');
        if ($pos === false) continue;
        $key = trim(substr($line, 0, $pos));
        $value = trim(substr($line, $pos + 1));
        if ($key !== '' && getenv($key) === false) {
            putenv("$key=$value");
        }
    }
})();

function env(string $key, $default = null) {
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
}

// ---- Database ----
define('DB_HOST', env('DB_HOST', '127.0.0.1'));
define('DB_PORT', env('DB_PORT', '3306'));
define('DB_NAME', env('DB_NAME', 'kangema_highschool'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));

// ---- Paths (filesystem) ----
define('BASE_PATH', dirname(__DIR__));
define('LOG_PATH', BASE_PATH . '/logs');
define('UPLOAD_PATH', BASE_PATH . '/uploads');

// ---- Base URL path (auto-detected) ----
// The app may be deployed at the domain root (https://example.com/) or in
// a subfolder (e.g. XAMPP's http://localhost/kangema-app/). Every internal
// link, redirect and asset path must be prefixed with this so the site
// works correctly in either case without manual editing.
//
// Detection order:
//   1. Explicit override via APP_BASE_PATH env var (e.g. '/kangema-app'),
//      useful behind proxies or unusual server setups.
//   2. Auto-detected by comparing the app's filesystem path against the
//      web server's DOCUMENT_ROOT.
//   3. Falls back to '' (deployed at the domain root) if neither is available
//      (e.g. running under CLI).
function detect_base_url(): string {
    $override = getenv('APP_BASE_PATH');
    if ($override !== false && $override !== '') {
        return '/' . trim($override, '/');
    }

    if (empty($_SERVER['DOCUMENT_ROOT'])) {
        return '';
    }

    $docRoot = realpath($_SERVER['DOCUMENT_ROOT']);
    $appRoot = realpath(BASE_PATH);
    if ($docRoot === false || $appRoot === false) {
        return '';
    }

    $docRoot = str_replace('\\', '/', $docRoot);
    $appRoot = str_replace('\\', '/', $appRoot);

    if ($appRoot === $docRoot) {
        return '';
    }
    if (strpos($appRoot, $docRoot . '/') === 0) {
        return rtrim(substr($appRoot, strlen($docRoot)), '/');
    }
    return '';
}

define('BASE_URL', detect_base_url()); // e.g. '' or '/kangema-app' — no trailing slash

// Stored in the database as-is (root-relative, NOT environment-specific).
// BASE_URL is applied only at render time via the upload_url() helper, so
// stored paths keep working even if the site moves between a subfolder
// and the domain root later.
define('UPLOAD_URL', '/uploads');

// ---- App ----
define('APP_ENV', env('APP_ENV', 'local'));            // local | production
define('APP_DEBUG', APP_ENV !== 'production');           // never show raw errors in production
define('APP_NAME', 'Kangema High School');
// APP_URL is the scheme+host only (e.g. https://example.com) — used as the
// domain for canonical/OG tags, which are combined with REQUEST_URI
// (already includes BASE_URL as seen by the browser). Do NOT append
// BASE_URL here or canonical URLs will double up the subfolder path.
define('APP_URL', env('APP_URL', (!empty($_SERVER['HTTP_HOST']) ? (empty($_SERVER['HTTPS']) ? 'http://' : 'https://') . $_SERVER['HTTP_HOST'] : 'http://localhost')));

// ---- Uploads ----
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);
define('ALLOWED_DOCUMENT_TYPES', ['application/pdf']);

// ---- Session / security ----
define('SESSION_NAME', 'khs_admin_session');
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_MINUTES', 15);
define('LOGIN_OTP_TTL', 600); // seconds an unlock code stays valid (10 minutes)

// ---- Mail / notifications ----
define('MAIL_FROM', env('MAIL_FROM', 'no-reply@kangemahighschool.ac.ke'));
// Staff inbox for internal alerts (new enquiries, complaints, fault reports).
// Leave empty to disable notifications — workflows never depend on email.
define('NOTIFY_EMAIL', env('NOTIFY_EMAIL', ''));

// ---- SMTP outbound mail ----
// When MAIL_HOST + MAIL_USERNAME + MAIL_PASSWORD are set, khs_mail()
// sends through SMTP instead of PHP's mail(). MAIL_ENCRYPTION is
// 'ssl' for implicit TLS (port 465) or 'tls' for STARTTLS (port 587).
define('MAIL_HOST', env('MAIL_HOST', ''));
define('MAIL_PORT', (int) env('MAIL_PORT', 587));
define('MAIL_ENCRYPTION', strtolower(env('MAIL_ENCRYPTION', 'tls')));
define('MAIL_USERNAME', env('MAIL_USERNAME', ''));
define('MAIL_PASSWORD', env('MAIL_PASSWORD', ''));
define('MAIL_TIMEOUT', (int) env('MAIL_TIMEOUT', 10));
