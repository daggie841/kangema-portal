<?php
/**
 * includes/mailer.php
 * Outbound email helper. Sends through SMTP when the MAIL_* settings are
 * configured (.env), otherwise falls back to PHP's built-in mail()
 * transport. Every attempt is logged to logs/mail.log so delivery
 * problems can be diagnosed without exposing anything to visitors.
 *
 * Configure via environment variables (see .env.example):
 *   MAIL_FROM       sender address used in the From header
 *   NOTIFY_EMAIL    staff address that receives internal alerts
 *   MAIL_HOST       SMTP server, e.g. smtp.gmail.com (empty = use mail())
 *   MAIL_PORT       465 for implicit TLS ('ssl'), 587 for STARTTLS ('tls')
 *   MAIL_ENCRYPTION 'ssl' or 'tls'
 *   MAIL_USERNAME   SMTP login
 *   MAIL_PASSWORD   SMTP password / app password
 *   MAIL_TIMEOUT    connection timeout in seconds (default 10)
 */

/**
 * Send a plain-text email.
 *
 * @return bool true if the message was handed to the transport.
 */
function khs_mail(string $to, string $subject, string $body): bool {
    $from = MAIL_FROM !== '' ? MAIL_FROM : (MAIL_USERNAME !== '' ? MAIL_USERNAME : 'webmaster@localhost');
    $replyTo = setting('email_primary', MAIL_FROM);
    $fromName = setting('school_name', 'Kangema High School');
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

    try {
        if (MAIL_HOST !== '' && MAIL_USERNAME !== '' && MAIL_PASSWORD !== '') {
            return khs_smtp_send($to, $from, $fromName, $replyTo, $encodedSubject, $body, $subject);
        }

        $headers = implode("\r\n", [
            'From: ' . ($fromName !== '' ? "{$fromName} <{$from}>" : $from),
            'Reply-To: ' . $replyTo,
            'X-Mailer: KHS-Portal',
            'Content-Type: text/plain; charset=UTF-8',
        ]);
        $sent = @mail($to, $encodedSubject, $body, $headers);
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
 * Minimal SMTP client (no external dependencies). Supports implicit TLS
 * ('ssl', e.g. Gmail port 465) and STARTTLS ('tls', port 587) with
 * AUTH LOGIN. Reads server replies line-by-line and times out via
 * MAIL_TIMEOUT so a bad host/credentials fail fast instead of hanging.
 */
function khs_smtp_send(string $to, string $from, string $fromName, string $replyTo, string $encodedSubject, string $body, string $subject): bool {
    $host = MAIL_HOST;
    $port = MAIL_PORT;
    $enc = MAIL_ENCRYPTION === 'ssl' ? 'ssl' : 'tls';
    $scheme = $enc === 'ssl' ? 'ssl' : 'tcp';

    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'allow_self_signed' => false]]);
    $conn = @stream_socket_client($scheme . '://' . $host . ':' . $port, $errno, $errstr, MAIL_TIMEOUT, STREAM_CLIENT_CONNECT, $ctx);
    if (!$conn) {
        khs_log('mail', "SMTP connect failed ($scheme://$host:$port): $errstr", ['code' => $errno]);
        return false;
    }
    stream_set_timeout($conn, MAIL_TIMEOUT);

    $code = 0;

    // 1) Greeting (unexpected) then EHLO.
    if (!khs_smtp_read($conn, $code) || $code !== 220) {
        khs_log('mail', "SMTP no greeting from $host ({$code})");
        fclose($conn);
        return false;
    }
    if (!khs_smtp_cmd($conn, 'EHLO ' . (gethostname() ?: 'localhost'), $code, [250])) {
        khs_log('mail', "SMTP EHLO failed ($code) on $host");
        fclose($conn);
        return false;
    }

    // 2) Upgrade to TLS when using STARTTLS.
    if ($enc === 'tls') {
        if (!khs_smtp_cmd($conn, 'STARTTLS', $code, [220])) {
            khs_log('mail', "SMTP STARTTLS refused ($code) on $host");
            fclose($conn);
            return false;
        }
        if (!stream_socket_enable_crypto($conn, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            khs_log('mail', 'SMTP TLS handshake failed on ' . $host);
            fclose($conn);
            return false;
        }
        if (!khs_smtp_cmd($conn, 'EHLO ' . (gethostname() ?: 'localhost'), $code, [250])) {
            khs_log('mail', "SMTP EHLO (post-TLS) failed ($code) on $host");
            fclose($conn);
            return false;
        }
    }

    // 3) AUTH LOGIN.
    if (!khs_smtp_cmd($conn, 'AUTH LOGIN', $code, [334])) {
        khs_log('mail', 'SMTP AUTH not accepted (' . $code . ') on ' . $host);
        fclose($conn);
        return false;
    }
    if (!khs_smtp_raw($conn, base64_encode(MAIL_USERNAME), $code, [334])
        || !khs_smtp_raw($conn, base64_encode(MAIL_PASSWORD), $code, [235])) {
        khs_log('mail', 'SMTP authentication rejected (' . $code . ') for ' . MAIL_USERNAME . '@' . $host);
        fclose($conn);
        return false;
    }

    // 4) Envelope + message.
    if (!khs_smtp_cmd($conn, 'MAIL FROM:<' . $from . '>', $code, [250, 251])) {
        khs_log('mail', "SMTP MAIL FROM rejected ($code) for $from");
        fclose($conn);
        return false;
    }
    if (!khs_smtp_cmd($conn, 'RCPT TO:<' . $to . '>', $code, [250, 251])) {
        khs_log('mail', "SMTP RCPT TO rejected ($code) for $to");
        fclose($conn);
        return false;
    }
    if (!khs_smtp_cmd($conn, 'DATA', $code, [354])) {
        khs_log('mail', "SMTP DATA refused ($code)");
        fclose($conn);
        return false;
    }

    $message = "From: " . ($fromName !== '' ? "{$fromName} <{$from}>" : $from) . "\r\n"
        . "Reply-To: {$replyTo}\r\n"
        . "To: {$to}\r\n"
        . "Subject: {$encodedSubject}\r\n"
        . "X-Mailer: KHS-Portal\r\n"
        . "Date: " . date('r') . "\r\n"
        . "MIME-Version: 1.0\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "\r\n"
        . $body . "\r\n." ;

    $ok = @fwrite($conn, $message . "\r\n");
    if ($ok === false || !khs_smtp_read($conn, $code) || $code !== 250) {
        khs_log('mail', 'SMTP message data rejected (' . $code . ') for ' . $to);
        fclose($conn);
        return false;
    }

    @fwrite($conn, "QUIT\r\n");
    fclose($conn);
    khs_log('mail', "SMTP sent to $to via " . $host . ':' . $port, ['subject' => $subject]);
    return true;
}

/** Write a command and read the reply, expecting one of $codes. */
function khs_smtp_cmd($conn, string $cmd, int &$code, array $codes): bool {
    if (@fwrite($conn, $cmd . "\r\n") === false) return false;
    return khs_smtp_read($conn, $code) && in_array($code, $codes, true);
}

/** Write a raw (already-encoded) payload line and expect one of $codes. */
function khs_smtp_raw($conn, string $payload, int &$code, array $codes): bool {
    if (@fwrite($conn, $payload . "\r\n") === false) return false;
    return khs_smtp_read($conn, $code) && in_array($code, $codes, true);
}

/**
 * Read the full SMTP reply (multi-line "NNN-... / NNN final" replies are
 * collapsed to their final code). Returns bool success and sets $code.
 */
function khs_smtp_read($conn, int &$code): bool {
    $code = 0;
    do {
        $line = @fgets($conn, 515);
        if ($line === false) return false;
        $line = rtrim($line, "\r\n");
        if (strlen($line) < 3 || !ctype_digit(substr($line, 0, 3))) {
            return false;
        }
        $code = (int) substr($line, 0, 3);
        $more = substr($line, 3, 1) === '-';
    } while ($more);
    return true;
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