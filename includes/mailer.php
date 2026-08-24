<?php
/**
 * includes/mailer.php
 * Outbound email helper. Uses PHP's built-in mail() transport; every
 * attempt is logged to logs/mail.log so delivery problems can be
 * diagnosed without exposing anything to visitors.
 *
 * Configure via environment variables (see .env.example):
 *   MAIL_FROM     envelope/sender address
 *   NOTIFY_EMAIL  staff address that receives internal alerts
 */

function khs_mail(string $to, string $subject, string $body): bool {
    $headers = implode("\r\n", [
        'From: ' . MAIL_FROM,
        'Reply-To: ' . setting('email_primary', MAIL_FROM),
        'X-Mailer: KHS-Portal',
        'Content-Type: text/plain; charset=UTF-8',
    ]);

    try {
        $sent = @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
        if (!$sent) {
            khs_log('mail', "mail() returned false for '$to'", ['subject' => $subject]);
        }
        return $sent;
    } catch (Throwable $e) {
        khs_log('mail', 'Mail exception: ' . $e->getMessage(), ['to' => $to, 'subject' => $subject]);
        return false;
    }
}

/**
 * Notify the school's monitored inbox about an important event.
 * No-op unless NOTIFY_EMAIL is configured — the workflows keep working
 * without email, notifications are an extra layer, never a dependency.
 */
function notify_admins(string $subject, string $body): void {
    if (!defined('NOTIFY_EMAIL') || NOTIFY_EMAIL === '') {
        return;
    }
    khs_mail(NOTIFY_EMAIL, "[KHS Portal] $subject", $body);
}
