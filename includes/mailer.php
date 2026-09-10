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
 * Send an email.
 *
 * Plain text by default. Pass `html` to send a styled HTML message (a plain
 * text fallback is always included), and `attachment` (an absolute file path)
 * to attach a file (e.g. a fee-structure PDF).
 *
 * @return bool true if the message was handed to the transport.
 */
function khs_mail(string $to, string $subject, string $body, array $opts = []): bool {
    $from = MAIL_FROM !== '' ? MAIL_FROM : (MAIL_USERNAME !== '' ? MAIL_USERNAME : 'webmaster@localhost');
    $replyTo = setting('email_primary', MAIL_FROM);
    $fromName = setting('school_name', 'Kangema High School');
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

    $html = $opts['html'] ?? null;
    $attachment = $opts['attachment'] ?? null;
    if ($attachment !== null) {
        $attachment = realpath($attachment) ?: null;
        if ($attachment === null || !is_file($attachment)) {
            khs_log('mail', 'Attachment missing, sending without it: ' . ($opts['attachment'] ?? ''));
            $attachment = null;
        }
    }

    try {
        $message = khs_build_message($from, $fromName, $replyTo, $to, $encodedSubject, $body, $html, $attachment);

        if (MAIL_HOST !== '' && MAIL_USERNAME !== '' && MAIL_PASSWORD !== '') {
            return khs_smtp_send($to, $from, $fromName, $replyTo, $encodedSubject, $message, $subject);
        }

        // Split headers (up to the first blank line) from the body for mail().
        $sep = strpos($message, "\r\n\r\n");
        $headersLine = ($sep !== false) ? substr($message, 0, $sep) : $message;
        $mailBody = ($sep !== false) ? substr($message, $sep + 4) : '';
        $sent = @mail($to, $encodedSubject, $mailBody, $headersLine);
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
 * Build the complete RFC-2822 message (headers + body) for a given mail.
 * Supports plain text, HTML (with plain fallback) and an optional attachment.
 */
function khs_build_message(string $from, string $fromName, string $replyTo, string $to, string $encodedSubject, string $body, ?string $html, ?string $attachment): string {
    $base = "From: " . ($fromName !== '' ? "{$fromName} <{$from}>" : $from) . "\r\n"
        . "Reply-To: {$replyTo}\r\n"
        . "To: {$to}\r\n"
        . "Subject: {$encodedSubject}\r\n"
        . "X-Mailer: KHS-Portal\r\n"
        . "Date: " . date('r') . "\r\n"
        . "MIME-Version: 1.0\r\n";

    // Simple plain-text message (no HTML, no attachment).
    if ($html === null && $attachment === null) {
        return $base . "Content-Type: text/plain; charset=UTF-8\r\n\r\n"
            . $body . "\r\n";
    }

    // Multipart: an outer mixed envelope, an inner alternative (text+html),
    // and an optional attachment part. Text and HTML are base64-encoded so
    // there are no QP/line-length pitfalls and every client decodes them.
    $outer = 'khs_' . bin2hex(random_bytes(10));
    $mix = 'khs_' . bin2hex(random_bytes(10));

    $b64Body = chunk_split(base64_encode($body), 76, "\r\n");
    $b64Html = chunk_split(base64_encode($html), 76, "\r\n");

    $msg = $base . "Content-Type: multipart/mixed; boundary=\"{$outer}\"\r\n"
        . "MIME-Version: 1.0\r\n\r\n"
        . "--{$outer}\r\n"
        . "Content-Type: multipart/alternative; boundary=\"{$mix}\"\r\n\r\n"
        . "--{$mix}\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: base64\r\n\r\n"
        . $b64Body . "\r\n"
        . "--{$mix}\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: base64\r\n\r\n"
        . $b64Html . "\r\n"
        . "--{$mix}--\r\n";

    if ($attachment !== null) {
        $data = base64_encode((string) file_get_contents($attachment));
        $fname = basename($attachment);
        $msg .= "--{$outer}\r\n"
            . "Content-Type: application/pdf; name=\"{$fname}\"\r\n"
            . "Content-Transfer-Encoding: base64\r\n"
            . "Content-Disposition: attachment; filename=\"{$fname}\"\r\n\r\n"
            . chunk_split($data, 76, "\r\n")
            . "--{$outer}--\r\n";
    } else {
        $msg .= "--{$outer}--\r\n";
    }

    return $msg;
}

/**
 * Minimal SMTP client (no external dependencies). Supports implicit TLS
 * ('ssl', e.g. Gmail port 465) and STARTTLS ('tls', port 587) with
 * AUTH LOGIN. Reads server replies line-by-line and times out via
 * MAIL_TIMEOUT so a bad host/credentials fail fast instead of hanging.
 */
function khs_smtp_send(string $to, string $from, string $fromName, string $replyTo, string $encodedSubject, string $message, string $subject): bool {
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

    // SMTP transparency: any line starting with "." must be dot-stuffed,
    // then the end-of-message terminator is a lone "." on its own line.
    $stuffed = preg_replace('/^\./m', '..', $message);
    $ok = @fwrite($conn, $stuffed . "\r\n.\r\n");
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
        $schoolName = setting('school_name', 'Kangema High School');
        try {
            require_once __DIR__ . '/../email/email_template.php';
            $bodyHtml = '<p style="margin:0 0 14px 0;color:#374151;">' . nl2br(e($body !== '' ? $body : $title)) . '</p>';
            $html = khs_email_html(
                $title,
                $bodyHtml,
                $link ? ['url' => url($link), 'label' => 'View details'] : null,
                '',
                ''
            );
            $sent = khs_mail(NOTIFY_EMAIL, "{$schoolName} — {$title}", $body, ['html' => $html]);
            if (!$sent) {
                khs_log('mail', 'notify_admins email to ' . NOTIFY_EMAIL . ' reported failure', ['title' => $title]);
            }
        } catch (Throwable $e) {
            khs_log('mail', 'notify_admins email build failed: ' . $e->getMessage(), ['title' => $title]);
        }
    }
}

/**
 * Email a branded copy of a contact-form message to the school mailbox
 * (NOTIFY_EMAIL). Never throws on failure.
 */
function send_contact_message_email(string $name, string $email, string $phone, string $subject, string $message): void {
    $schoolName = setting('school_name', 'Kangema High School');
    if (!defined('NOTIFY_EMAIL') || NOTIFY_EMAIL === '') return;

    $plain = "Subject: {$subject}\nFrom: {$name} <{$email}>" . ($phone !== '' ? "\nPhone: {$phone}" : '') . "\n\n{$message}";

    $sendTo = NOTIFY_EMAIL;
    $bodyHtml = '<p style="margin:0 0 14px 0;color:#374151;">A new message was submitted through the '
        . '<a href="' . e(url('/pages/contact.php')) . '" style="color:#0b4a3a;">website contact form</a>.</p>'
        . '<style>'
        . '.cm-row{width:100%;border-collapse:collapse;margin:14px 0;font-family:\'Source Sans 3\',Segoe UI,Arial,sans-serif;}'
        . '.cm-row th,.cm-row td{text-align:left;vertical-align:top;padding:9px 12px;border-bottom:1px solid #e5e7eb;font-size:14px;}'
        . '.cm-row th{width:110px;font-weight:700;color:#0b4a3a;white-space:nowrap;}'
        . '.cm-msg{background:#f6f8f7;border:1px solid #e5e7eb;border-left:4px solid #c9972c;border-radius:8px;padding:14px 16px;color:#1f2937;line-height:1.6;white-space:pre-line;}'
        . '</style>'
        . '<table role="presentation" class="cm-row" width="100%" cellpadding="0" cellspacing="0">'
        . '<tr><th>Name</th><td>' . e($name) . '</td></tr>'
        . '<tr><th>Email</th><td><a href="mailto:' . e($email) . '" style="color:#0b4a3a;">' . e($email) . '</a></td></tr>'
        . ($phone !== '' ? '<tr><th>Phone</th><td>' . e($phone) . '</td></tr>' : '')
        . '<tr><th>Subject</th><td>' . e($subject) . '</td></tr>'
        . '</table>'
        . '<div class="cm-msg">' . e($message) . '</div>';

    try {
        require_once __DIR__ . '/../email/email_template.php';
        $html = khs_email_html(
            'New contact message',
            $bodyHtml,
            ['url' => url('/admin/messages/list.php'), 'label' => 'View in admin'],
            'Reply to ' . $name . ' at ' . $email . ' within two working days.',
            ''
        );
        $ok = khs_mail($sendTo, "{$schoolName} — New message from {$name}", $plain, ['html' => $html]);
        if (!$ok) {
            khs_log('mail', "Contact message email to {$sendTo} reported failure");
        }
    } catch (Throwable $e) {
        khs_log('mail', 'Contact message email failed: ' . $e->getMessage());
    }
}

/**
 * Email a short branded acknowledgement to the person who submitted a
 * contact-form message. Never throws on failure.
 */
function send_contact_acknowledgement_email(string $name, string $to, string $subject): void {
    $schoolName = setting('school_name', 'Kangema High School');
    $mailbox = setting('email_primary', MAIL_FROM);

    $plain = "Hello {$name},\n\n"
        . "Thank you for contacting {$schoolName}. We have received your message"
        . ($subject !== '' ? " \"" . $subject . "\"" : '') . " and our administration office will respond within two working days.\n\n"
        . "You can reach us directly by replying to this email or calling the school office.\n\n"
        . "- The {$schoolName} team";

    $bodyHtml = '<p style="margin:0 0 14px 0;color:#374151;">Thank you for contacting '
        . e($schoolName) . '.</p>'
        . '<p style="margin:0 0 14px 0;color:#374151;">We have received your message'
        . ($subject !== '' ? ' (<strong>' . e($subject) . '</strong>)' : '')
        . ' and our administration office will respond within <strong>two working days</strong>.</p>'
        . '<p style="margin:0 0 14px 0;color:#374151;">If your enquiry is urgent, reply to this email or call the school office and we will assist as soon as possible.</p>';

    try {
        require_once __DIR__ . '/../email/email_template.php';
        $html = khs_email_html(
            'We received your message',
            $bodyHtml,
            $mailbox !== '' ? ['url' => 'mailto:' . e($mailbox), 'label' => 'Reply by email'] : null,
            'Our office is open Monday to Friday, 8:00 AM – 5:00 PM.',
            ''
        );
        $ok = khs_mail($to, "{$schoolName} — we received your message", $plain, ['html' => $html]);
        if (!$ok) {
            khs_log('mail', "Contact acknowledgement email to {$to} reported failure");
        }
    } catch (Throwable $e) {
        khs_log('mail', 'Contact acknowledgement email failed: ' . $e->getMessage());
    }
}

/** Build an inline-styled key/value table for use inside branded HTML emails. */
function khs_service_details_table(array $rows): string {
    $out = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse;margin:14px 0;font-family:\'Source Sans 3\',Segoe UI,Arial,sans-serif;">';
    foreach ($rows as $label => $value) {
        $out .= '<tr>'
            . '<th style="text-align:left;vertical-align:top;padding:9px 12px;border-bottom:1px solid #e5e7eb;font-size:14px;font-weight:700;color:#0b4a3a;white-space:nowrap;width:140px;">' . e((string) $label) . '</th>'
            . '<td style="text-align:left;vertical-align:top;padding:9px 12px;border-bottom:1px solid #e5e7eb;font-size:14px;color:#1f2937;">' . ($value !== null && $value !== '' ? e((string) $value) : '<span style="color:#9ca3af;">—</span>') . '</td>'
            . '</tr>';
    }
    return $out . '</table>';
}

/** Wrap a free-text message in a highlighted inline-styled box for HTML emails. */
function khs_service_message_box(string $message): string {
    return '<div style="background:#f6f8f7;border:1px solid #e5e7eb;border-left:4px solid #c9972c;border-radius:8px;padding:14px 16px;color:#1f2937;line-height:1.6;white-space:pre-line;">' . e($message) . '</div>';
}

/** Insert an in-app admin notification (bell) without sending any email. */
function notify_admins_bell(string $title, string $body, string $type, ?string $link, ?string $targetRole = null): void {
    try {
        db_query(
            'INSERT INTO notifications (type, title, body, link, target_role) VALUES (?, ?, ?, ?, ?)',
            [$type, mb_substr($title, 0, 150), $body !== '' ? $body : null, $link, $targetRole]
        );
    } catch (Throwable $e) {
        khs_log('database', 'Notification insert failed: ' . $e->getMessage(), ['type' => $type]);
    }
}

/**
 * Branded HTML email alerting the school mailbox (NOTIFY_EMAIL) about a new
 * admissions enquiry, with full details and a link to the admin view.
 */
function send_enquiry_email(
    string $studentName, ?string $dob, ?string $gender, ?string $currentSchool,
    string $typeLabel, ?int $form, int $term, ?int $year,
    string $parentName, string $email, string $phone, string $message, int $enquiryId
): void {
    if (!defined('NOTIFY_EMAIL') || NOTIFY_EMAIL === '') return;
    $schoolName = setting('school_name', 'Kangema High School');
    $termWord = ['', 'Term 1', 'Term 2', 'Term 3'][$term] ?? 'Term ' . $term;

    $rows = [
        'Student'       => $studentName,
        'Date of birth' => $dob,
        'Gender'        => $gender ? ucfirst($gender) : '',
        'Current school'=> $currentSchool,
        'Enquiry type'  => $typeLabel,
        'Admission'     => ($form ? 'Form ' . $form : '') . ($year ? (($form ? ' · ' : '') . $year) : '') . ($termWord ? ($year || $form ? ' · ' : '') . $termWord : ''),
        'Parent'        => $parentName,
        'Contact email' => $email,
        'Phone'         => $phone,
    ];
    if ($rows['Admission'] === '') unset($rows['Admission']);

    $plain = "Student: {$studentName}\n"
        . "Enquiry: {$typeLabel}, {$termWord} " . ($year ?: date('Y')) . ", Form " . ($form ?: '?') . "\n"
        . "From: {$parentName} <{$email}>" . ($phone !== '' ? " / {$phone}" : '') . "\n\n{$message}";

    $bodyHtml = '<p style="margin:0 0 14px 0;color:#374151;">A new admissions enquiry was submitted through the '
        . '<a href="' . e(url('/pages/admissions.php')) . '" style="color:#0b4a3a;">admissions form</a> on the website.</p>'
        . khs_service_details_table($rows)
        . khs_service_message_box($message);

    try {
        require_once __DIR__ . '/../email/email_template.php';
        $html = khs_email_html(
            'New admissions enquiry',
            $bodyHtml,
            ['url' => url('/admin/enquiries/view.php?id=' . $enquiryId), 'label' => 'View in admin'],
            'Respond to ' . $parentName . ' at ' . $email . '.',
            ''
        );
        $ok = khs_mail(NOTIFY_EMAIL, "{$schoolName} — New enquiry: {$studentName}", $plain, ['html' => $html]);
        if (!$ok) {
            khs_log('mail', 'Admissions enquiry email to ' . NOTIFY_EMAIL . ' reported failure');
        }
    } catch (Throwable $e) {
        khs_log('mail', 'Admissions enquiry email failed: ' . $e->getMessage());
    }
}

/** Branded acknowledgement to the parent after an admissions enquiry is received. */
function send_enquiry_acknowledgement_email(string $parentName, string $to): void {
    $schoolName = setting('school_name', 'Kangema High School');
    $mailbox = setting('email_primary', MAIL_FROM);

    $plain = "Hello {$parentName},\n\n"
        . "Thank you for your admissions enquiry at {$schoolName}. The admissions office has received it and will respond by email shortly.\n\n"
        . "You can also call the school office or reply to this email for a faster response.\n\n"
        . "- The {$schoolName} admissions office";

    $bodyHtml = '<p style="margin:0 0 14px 0;color:#374151;">Thank you for your admissions enquiry at '
        . e($schoolName) . '.</p>'
        . '<p style="margin:0 0 14px 0;color:#374151;">Our admissions office has received it and will respond to this email address shortly. Please keep an eye on your inbox (and spam folder if needed).</p>'
        . '<p style="margin:0 0 14px 0;color:#374151;">If your enquiry is urgent, reply to this email or call the school office directly.</p>';

    try {
        require_once __DIR__ . '/../email/email_template.php';
        $html = khs_email_html(
            'We received your enquiry',
            $bodyHtml,
            $mailbox !== '' ? ['url' => 'mailto:' . e($mailbox), 'label' => 'Reply by email'] : null,
            'Our admissions office is open Monday to Friday, 8:00 AM – 5:00 PM.',
            ''
        );
        $ok = khs_mail($to, "{$schoolName} — we received your admissions enquiry", $plain, ['html' => $html]);
        if (!$ok) {
            khs_log('mail', 'Admissions acknowledgement email to ' . $to . ' reported failure');
        }
    } catch (Throwable $e) {
        khs_log('mail', 'Admissions acknowledgement email failed: ' . $e->getMessage());
    }
}

/**
 * Branded HTML email alerting the school mailbox (NOTIFY_EMAIL) about new
 * feedback (complaint / compliment / suggestion), with the tracking code.
 */
function send_feedback_email(string $type, string $subject, string $trackingCode, bool $anonymous, ?string $name, ?string $email, ?string $phone, string $message): void {
    if (!defined('NOTIFY_EMAIL') || NOTIFY_EMAIL === '') return;
    $schoolName = setting('school_name', 'Kangema High School');

    $rows = [
        'Type'          => ucfirst($type),
        'Subject'       => $subject,
        'Tracking code' => $trackingCode,
        'Submitted by'  => $anonymous ? 'Anonymous' : ($name ?? ''),
        'Contact email' => $anonymous ? '' : ($email ?? ''),
        'Phone'         => ($anonymous ? '' : $phone) ?? '',
    ];

    $plain = "Type: {$type}\nSubject: {$subject}\nTracking code: {$trackingCode}\n"
        . ($anonymous ? 'Submitted anonymously.' : "From: " . ($name ?? '') . " <" . ($email ?? 'no email') . ">") . "\n\n{$message}";

    $bodyHtml = '<p style="margin:0 0 14px 0;color:#374151;">New feedback was submitted through the website feedback form'
        . ($anonymous ? ' — submitted anonymously.' : '') . '</p>'
        . khs_service_details_table($rows)
        . khs_service_message_box($message);

    try {
        require_once __DIR__ . '/../email/email_template.php';
        $html = khs_email_html(
            'New ' . $type . ' received',
            $bodyHtml,
            ['url' => url('/admin/feedback/list.php'), 'label' => 'View in admin'],
            'Tracking code: ' . $trackingCode,
            ''
        );
        $ok = khs_mail(NOTIFY_EMAIL, "{$schoolName} — New {$type}: {$subject}", $plain, ['html' => $html]);
        if (!$ok) {
            khs_log('mail', 'Feedback email to ' . NOTIFY_EMAIL . ' reported failure');
        }
    } catch (Throwable $e) {
        khs_log('mail', 'Feedback email failed: ' . $e->getMessage());
    }
}

/** Branded acknowledgement to the submitter, carrying the feedback tracking code. */
function send_feedback_acknowledgement_email(string $to, string $trackingCode, string $type): void {
    $schoolName = setting('school_name', 'Kangema High School');

    $plain = "Hello,\n\n"
        . "Thank you for your {$type} submitted to {$schoolName}.\n\n"
        . "Your tracking code is: {$trackingCode}\n\n"
        . "Use this code on the Feedback & Complaints page to follow progress. The school will contact you using the details you provided.\n\n"
        . "- The {$schoolName} team";

    $bodyHtml = '<p style="margin:0 0 14px 0;color:#374151;">Thank you for submitting your '
        . e($type) . ' to ' . e($schoolName) . '.</p>'
        . '<p style="margin:0 0 14px 0;color:#374151;">Your tracking code is <strong style="color:#0b4a3a;">' . e($trackingCode) . '</strong> — keep it safe. Use it on the Feedback &amp; Complaints page to follow the progress of your submission.</p>'
        . '<p style="margin:0 0 14px 0;color:#374151;">The school will update you using the contact details you provided.</p>';

    try {
        require_once __DIR__ . '/../email/email_template.php';
        $cta = [
            'url' => url('/pages/feedback.php'),
            'label' => 'Track your submission',
        ];
        $html = khs_email_html(
            'We received your ' . $type,
            $bodyHtml,
            $cta,
            'Tracking code: ' . $trackingCode,
            ''
        );
        $ok = khs_mail($to, "{$schoolName} — we received your {$type}", $plain, ['html' => $html]);
        if (!$ok) {
            khs_log('mail', 'Feedback acknowledgement email to ' . $to . ' reported failure');
        }
    } catch (Throwable $e) {
        khs_log('mail', 'Feedback acknowledgement email failed: ' . $e->getMessage());
    }
}

/**
 * Branded HTML email alerting the school mailbox (NOTIFY_EMAIL) about a new
 * maintenance/issue report, with reference code, priority and description.
 */
function send_issue_email(string $title, string $ref, string $priority, ?string $location, ?int $facilityId, ?string $name, ?string $phone, string $description): void {
    if (!defined('NOTIFY_EMAIL') || NOTIFY_EMAIL === '') return;
    $schoolName = setting('school_name', 'Kangema High School');

    $rows = [
        'Title'        => $title,
        'Reference'    => $ref,
        'Priority'     => ucfirst($priority),
        'Location'     => $location !== null ? $location : ($facilityId ? 'Facility #' . $facilityId : ''),
        'Reported by'  => $name ?? '',
        'Phone'        => $phone ?? '',
    ];

    $plain = "{$title} — ref {$ref} [" . strtoupper($priority) . "]\n"
        . "Location: " . ($location ?? ('facility #' . ($facilityId ?: 'not given'))) . "\n"
        . "Reported by: " . ($name ?? 'Not given') . ($phone ? " / {$phone}" : '') . "\n\n{$description}";

    $bodyHtml = '<p style="margin:0 0 14px 0;color:#374151;">A maintenance issue was reported through the school website.</p>'
        . khs_service_details_table($rows)
        . khs_service_message_box($description);

    try {
        require_once __DIR__ . '/../email/email_template.php';
        $html = khs_email_html(
            'New maintenance report',
            $bodyHtml,
            ['url' => url('/admin/maintenance/list.php'), 'label' => 'View in admin'],
            'Reference: ' . $ref,
            ''
        );
        $ok = khs_mail(NOTIFY_EMAIL, "{$schoolName} — New maintenance report ({$priority}): {$title}", $plain, ['html' => $html]);
        if (!$ok) {
            khs_log('mail', 'Maintenance report email to ' . NOTIFY_EMAIL . ' reported failure');
        }
    } catch (Throwable $e) {
        khs_log('mail', 'Maintenance report email failed: ' . $e->getMessage());
    }
}

/**
 * Branded welcome email to a newly approved teacher, carrying their
 * username and a link to the staff sign-in page. Never throws.
 */
function send_teacher_approved_email(string $to, string $name, string $username): void {
    $schoolName = setting('school_name', 'Kangema High School');
    $mailbox = setting('email_primary', MAIL_FROM);
    $loginUrl = url('/admin/login.php');

    $plain = "Hello {$name},\n\n"
        . "Your teacher account at {$schoolName} has been approved. You can now sign in to the Teacher Portal and upload assignments for students.\n\n"
        . "Username: {$username}\n"
        . "Sign-in page: {$loginUrl}\n\n"
        . "Remember to use the password you chose when you registered.\n\n"
        . "If you have questions, reply to this email or contact the school office.\n\n"
        . "- The {$schoolName} team";

    $bodyHtml = '<p style="margin:0 0 14px 0;color:#374151;">Dear '
        . e($name) . ',</p>'
        . '<p style="margin:0 0 14px 0;color:#374151;">Your teacher account at '
        . e($schoolName) . ' has been <strong>approved</strong>. You can now sign in to the Teacher Portal and upload assignments for students.</p>'
        . '<p style="margin:0 0 14px 0;color:#374151;">Your username is <strong style="color:#0b4a3a;">'
        . e($username) . '</strong> — use it together with the password you chose when you registered.</p>'
        . '<p style="margin:0 0 14px 0;color:#374151;">If you did not request this account or need help, reply to this email and the school office will assist you.</p>';

    try {
        require_once __DIR__ . '/../email/email_template.php';
        $html = khs_email_html(
            'Your teacher account is approved',
            $bodyHtml,
            ['url' => $loginUrl, 'label' => 'Sign in to the Teacher Portal'],
            ($mailbox !== '' ? 'Questions? Reply to ' . e($mailbox) . '.' : ''),
            ''
        );
        $ok = khs_mail($to, "{$schoolName} — your teacher account is approved", $plain, ['html' => $html]);
        if (!$ok) {
            khs_log('mail', 'Teacher approval email to ' . $to . ' reported failure');
        }
    } catch (Throwable $e) {
        khs_log('mail', 'Teacher approval email failed: ' . $e->getMessage());
    }
}