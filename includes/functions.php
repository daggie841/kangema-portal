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
 * Sanitize rich-text HTML produced by the lesson-plan editor.
 * Allows formatting tags only; strips scripts, event handlers,
 * javascript: URLs and unknown tags. Returns cleaned markup.
 */
function sanitize_rich_html(?string $html): string {
    if ($html === null || $html === '') return '';

    // Strip UTF-8 BOM / zero-width characters that break HTML parsing.
    $html = str_replace("\xEF\xBB\xBF", '', $html);
    $html = str_replace("\xFEFF", '', $html);

    $allowedTags = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'sub', 'sup',
        'h1', 'h2', 'h3', 'h4', 'blockquote', 'pre', 'code', 'div',
        'ul', 'ol', 'li', 'a', 'span', 'font', 'img', 'table', 'thead', 'tbody',
        'tr', 'th', 'td', 'hr',
    ];
    $allowedAttrs = [
        'href', 'target', 'rel', 'title', 'style', 'src', 'alt', 'width', 'height', 'color', 'face',
    ];

    try {
        $html = mb_encode_numericentity('<?xml encoding="UTF-8">' . $html, [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8');
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML($html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        foreach ($xpath->query('//*') as $node) {
            if (!$node instanceof DOMElement) continue;
            if (!in_array(strtolower($node->tagName), $allowedTags, true)) {
                $node->parentNode->replaceChild($dom->createTextNode($node->textContent), $node);
                continue;
            }
            foreach ($node->attributes as $attr) {
                $attrName = strtolower($attr->nodeName);
                if (in_array($attrName, ['onclick', 'onerror', 'onload', 'onmouseover', 'onfocus', 'onblur', 'onsubmit', 'onchange'], true)) {
                    $node->removeAttribute($attr->nodeName);
                    continue;
                }
                if (!in_array($attrName, $allowedAttrs, true)) {
                    $node->removeAttribute($attr->nodeName);
                    continue;
                }
                if (($attrName === 'href' || $attrName === 'src')
                    && preg_match('#^\s*(javascript:|data:)#i', (string) $attr->nodeValue)) {
                    $node->removeAttribute($attr->nodeName);
                }
            }
        }

        $clean = $dom->saveHTML();
        $clean = preg_replace('#^<\?xml encoding="UTF-8">#i', '', $clean ?: '');
        return trim((string) $clean);
    } catch (Throwable $e) {
        return htmlspecialchars($html, ENT_QUOTES, 'UTF-8');
    }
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

// ---------------- Reusable alert messages ----------------
function khs_alert(string $type, string $message): string {
    $type = strtolower($type);
    if (!in_array($type, ['success', 'error', 'warning', 'info', 'neutral'], true)) $type = 'info';
    return '<div class="alert show alert-' . $type . '" role="status">' . e($message) . '</div>' . PHP_EOL;
}

function khs_alerts(array $errors = [], string $ok = '', array $warnings = []): string {
    $out = '';
    foreach ($warnings as $w) $out .= khs_alert('warning', $w);
    foreach ($errors as $er) $out .= khs_alert('error', $er);
    if ($ok !== '') $out .= khs_alert('success', $ok);
    return $out;
}

// ---------------- Reusable modal popups ----------------
function khs_modal_open(string $id, string $title): string {
    return '<div class="khs-modal" id="' . e($id) . '" role="dialog" aria-modal="true" aria-labelledby="' . e($id) . '-title">' . PHP_EOL
         . '  <div class="khs-modal-box">' . PHP_EOL
         . '    <div class="khs-modal-head"><h3 id="' . e($id) . '-title">' . e($title) . '</h3><button type="button" class="khs-modal-close" aria-label="Close">&times;</button></div>' . PHP_EOL
         . '    <div class="khs-modal-body">' . PHP_EOL;
}

function khs_modal_close(string $foot = ''): string {
    $out = PHP_EOL . '    </div>' . PHP_EOL;
    if ($foot !== '') {
        $out .= '    <div class="khs-modal-foot"><button type="button" class="btn btn-ghost btn-sm" data-close-modal>Cancel</button>' . PHP_EOL . $foot . PHP_EOL . '    </div>' . PHP_EOL;
    }
    return $out . '  </div>' . PHP_EOL . '</div>' . PHP_EOL;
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
