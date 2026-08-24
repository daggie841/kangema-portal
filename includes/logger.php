<?php
/**
 * includes/logger.php
 * Central logging utility. Every error, warning and notable security
 * event in the application is written here so problems can be
 * diagnosed quickly from the /logs folder without exposing details
 * to site visitors.
 *
 * Channels (each writes to its own file under /logs):
 *   app        general application events
 *   php-errors PHP runtime errors/warnings/notices (via set_error_handler)
 *   exceptions uncaught exceptions (via set_exception_handler)
 *   database   PDO / SQL errors
 *   auth       login/logout/lockout events
 *   upload     file upload errors
 *   mail       email/SMTP errors (reserved for future use)
 *   api        AJAX/API errors
 *   security   CSRF failures, permission denials, suspicious input
 */

function khs_log(string $channel, string $message, array $context = []): void {
    $allowed = ['app', 'php-errors', 'exceptions', 'database', 'auth', 'upload', 'mail', 'api', 'security'];
    if (!in_array($channel, $allowed, true)) {
        $channel = 'app';
    }

    if (!is_dir(LOG_PATH)) {
        @mkdir(LOG_PATH, 0750, true);
    }

    $file = LOG_PATH . '/' . $channel . '.log';
    $timestamp = date('Y-m-d H:i:s');
    $contextStr = empty($context) ? '' : ' ' . json_encode($context, JSON_UNESCAPED_SLASHES);
    $line = sprintf("[%s] %s%s%s", $timestamp, $message, $contextStr, PHP_EOL);

    // error_log() with 3rd param appends to the given file — simple,
    // dependency-free, and safe under concurrent requests for this scale.
    error_log($line, 3, $file);
}

/** Register global handlers so nothing goes unlogged. Call once, early. */
function khs_register_error_handlers(): void {
    set_error_handler(function ($severity, $message, $file, $line) {
        khs_log('php-errors', "$message in $file on line $line", ['severity' => $severity]);
        // Let PHP's internal handler continue as well (so fatals still surface in dev)
        return false;
    });

    set_exception_handler(function (Throwable $e) {
        khs_log('exceptions', $e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => APP_DEBUG ? $e->getTraceAsString() : 'hidden',
        ]);
        http_response_code(500);
        if (APP_DEBUG) {
            echo '<h1>Application Error</h1><p>' . htmlspecialchars($e->getMessage()) . '</p>';
            echo '<p>Logged to /logs/exceptions.log</p>';
        } else {
            echo '<h1>Something went wrong</h1><p>Our team has been notified. Please try again shortly.</p>';
        }
    });

    register_shutdown_function(function () {
        $error = error_get_last();
        if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            khs_log('php-errors', "FATAL: {$error['message']} in {$error['file']} on line {$error['line']}");
        }
    });
}
