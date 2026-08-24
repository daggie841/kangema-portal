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
 * Always records an in-app notification (admin bell); additionally
 * emails NOTIFY_EMAIL when configured — email is an extra layer,
 * never a dependency.
 */
function notify_admins(string $title, string $body = '', string $type = 'general', ?string $link = null, ?string $targetRole = null): void {
    try {
        // Security alerts are de-duplicated: brute-force attempts would
        // otherwise flood the bell with identical rows.
        if ($type === 'security') {
            $dupe = db_query(
                "SELECT id FROM notifications WHERE type = 'security' AND title = ? AND created_at > NOW() - INTERVAL 10 MINUTE LIMIT 1",
                [$title]
            )->fetch();
            if ($dupe) return;
        }
        db_query(
            'INSERT INTO notifications (type, title, body, link, target_role) VALUES (?, ?, ?, ?, ?)',
            [$type, mb_substr($title, 0, 150), $body !== '' ? $body : null, $link, $targetRole]
        );
    } catch (Throwable $e) {
        khs_log('database', 'Notification insert failed: ' . $e->getMessage(), ['type' => $type]);
    }

    if (defined('NOTIFY_EMAIL') && NOTIFY_EMAIL !== '') {
        khs_mail(NOTIFY_EMAIL, "[KHS Portal] $title", $body);
    }
}
