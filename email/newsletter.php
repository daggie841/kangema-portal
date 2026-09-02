<?php
/**
 * email/newsletter.php
 * Bulk newsletter dispatch to every active subscriber.
 *
 * The actual SMTP transport lives in includes/mailer.php (khs_mail). This
 * module is a thin layer tailored for the newsletter list: it loads the
 * active subscribers, sends the message to each one, and records the run in
 * the newsletter_dispatches + newsletter_dispatch_recipients log tables so
 * admins can see what was sent, to whom, and whether deliveries failed.
 *
 * All sending is wrapped in try/catch: a bad address must never stop the
 * remaining recipients from getting their newsletter.
 */

/**
 * Send a short, auto-generated, styled update to every active subscriber.
 * Convenience wrapper around nl_dispatch_newsletter() for use right after an
 * admin publishes or changes public-facing content (news, events, blogs,
 * facilities, financial reports, etc.).
 *
 * @param string      $subject    short headline, e.g. "New announcement: ..."
 * @param string      $body       plain-text/markup summary the subscribers should read.
 * @param array|null  $opts       optional: ['link'=>url, 'link_label'=>text, 'attachment'=>abs path to a PDF]
 * @return array{total:int, sent:int, failed:int, first_error:?string}
 */
function nl_notify(string $subject, string $body, array $opts = []): array {
    $sender = 'admin';
    try {
        $u = current_user();
        $sender = $u['username'] ?? ($u['name'] ?? 'admin');
    } catch (Throwable $e) {
        // CLI or unauthenticated context — keep the default sender.
    }

    // Build a branded, styled HTML message (plus plain fallback).
    require_once __DIR__ . '/email_template.php';
    $link = $opts['link'] ?? null;
    $cta = $link !== null ? ['url' => $link, 'label' => $opts['link_label'] ?? 'View details'] : null;
    $plainText = khs_email_text($subject, $body, $link);
    $mailOpts = [
        'html' => khs_email_html($subject, $body, $cta, 'You can also open the link above in your browser.', '%UNSUB_LINK%'),
        'attachment' => $opts['attachment'] ?? null,
    ];

    return nl_dispatch_newsletter($sender, $subject, $plainText, $mailOpts);
}

/**
 * Build a personalized unsubscribe link for a recipient address.
 */
function nl_unsubscribe_url(string $email): string {
    return url('/pages/unsubscribe.php?email=' . rawurlencode($email));
}

/**
 * Fetch every active subscriber email.
 * @return list<string> e.g. ["a@x.com","b@y.com"]
 */
function nl_active_subscribers(): array {
    try {
        $rows = db_query('SELECT email FROM newsletter_subscribers WHERE is_active = 1')->fetchAll();
        return array_values(array_unique(array_map(fn($r) => (string) $r['email'], $rows)));
    } catch (Throwable $e) {
        khs_log('database', 'newsletter subscribers query failed: ' . $e->getMessage());
        return [];
    }
}

/**
 * Send a newsletter to all active subscribers and log the dispatch.
 *
 * @param string $sentBy      admin username/id used to attribute the run.
 * @param string $subject     subject line (plain text).
 * @param string $body        plain-text body.
 * @param array  $mailOpts    opts passed to khs_mail: html (may contain the
 *                            literal placeholder "%UNSUB_LINK%") and attachment.
 * @return array{total:int, sent:int, failed:int, first_error:?string}
 */
function nl_dispatch_newsletter(string $sentBy, string $subject, string $body, array $mailOpts = []): array {
    $emails = nl_active_subscribers();
    $result = ['total' => count($emails), 'sent' => 0, 'failed' => 0, 'first_error' => null];
    if (!$emails) {
        return $result;
    }

    // Record the run first so the log exists even if a recipient fails.
    $dispatchId = null;
    try {
        db_query(
            'INSERT INTO newsletter_dispatches (subject, sender, recipient_count) VALUES (?, ?, ?)',
            [$subject, $sentBy, count($emails)]
        );
        $dispatchId = (int) db()->lastInsertId();
    } catch (Throwable $e) {
        khs_log('database', 'newsletter dispatch insert failed: ' . $e->getMessage());
    }

    foreach ($emails as $email) {
        $ok = false;
        $error = null;
        $recipientOpts = $mailOpts;
        // Personalize the unsubscribe link for this recipient.
        if (isset($recipientOpts['html']) && is_string($recipientOpts['html'])) {
            $recipientOpts['html'] = str_replace('%UNSUB_LINK%', nl_unsubscribe_url($email), $recipientOpts['html']);
        }
        try {
            $ok = khs_mail($email, $subject, $body, $recipientOpts);
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
        if ($ok) {
            $result['sent']++;
        } else {
            $result['failed']++;
            if ($result['first_error'] === null) {
                $result['first_error'] = "Failed to deliver to {$email}" . ($error ? ": {$error}" : '');
            }
        }
        if ($dispatchId !== null) {
            try {
                db_query(
                    'INSERT INTO newsletter_dispatch_recipients (dispatch_id, email, status) VALUES (?, ?, ?)',
                    [$dispatchId, $email, $ok ? 'sent' : 'failed']
                );
            } catch (Throwable $e) {
                khs_log('database', 'newsletter recipient log failed: ' . $e->getMessage());
            }
        }
        // A tiny pause keeps volume-based SMTP rate limits happy when sending big lists.
        usleep(50000); // 50ms
    }

    // Update the run totals now that we know the outcome.
    if ($dispatchId !== null) {
        try {
            db_query(
                'UPDATE newsletter_dispatches SET sent_count = ?, failed_count = ? WHERE id = ?',
                [$result['sent'], $result['failed'], $dispatchId]
            );
        } catch (Throwable $e) {
            khs_log('database', 'newsletter dispatch update failed: ' . $e->getMessage());
        }
    }

    return $result;
}

/**
 * Latest dispatches for the admin log view.
 * @return array{list: list<array>, page:int, pages:int}
 */
function nl_recent_dispatches(int $page = 1, int $perPage = 10): array {
    $page = max(1, $page);
    try {
        $total = (int) db_query('SELECT COUNT(*) c FROM newsletter_dispatches')->fetch()['c'];
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        $offset = ($page - 1) * $perPage;
        $list = db_query(
            'SELECT * FROM newsletter_dispatches ORDER BY id DESC LIMIT ? OFFSET ?',
            [$perPage, $offset]
        )->fetchAll();
        return ['list' => $list, 'page' => $page, 'pages' => $pages];
    } catch (Throwable $e) {
        khs_log('database', 'newsletter dispatch history failed: ' . $e->getMessage());
        return ['list' => [], 'page' => 1, 'pages' => 1];
    }
}