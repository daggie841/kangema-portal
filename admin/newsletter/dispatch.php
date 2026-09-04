<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

require_once __DIR__ . '/../../email/newsletter.php';

$pageTitle = 'Newsletter Email Dispatch';
$activeSidebar = 'newsletter';
$errors = [];

// Count active subscribers up front for the form header.
$activeCount = count(nl_active_subscribers());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (($_POST['action'] ?? '') === 'send') {
        $subject = clean($_POST['subject'] ?? '');
        $body = clean($_POST['body'] ?? '');

        if ($subject === '') {
            $errors[] = 'Please provide a subject line.';
        }
        if (mb_strlen($subject) > 240) {
            $errors[] = 'Subject must be 240 characters or fewer.';
        }
        if ($body === '') {
            $errors[] = 'Please write a message body.';
        }
        if ($activeCount === 0) {
            $errors[] = 'There are no active subscribers to email yet.';
        }

        if (!$errors) {
            $sentBy = (current_user()['username'] ?? current_user()['name'] ?? 'admin');
            try {
                // Build a branded, styled message: brand header, the composed
                // body, a "Visit our website" button, and a plain-text fallback.
                require_once __DIR__ . '/../../email/email_template.php';
                $siteUrl = url('/');
                $plainText = khs_email_text($subject, $body, $siteUrl);
                $mailOpts = [
                    'html' => khs_email_html(
                        $subject,
                        '<div style="white-space:pre-line;">' . e($body) . '</div>',
                        ['url' => $siteUrl, 'label' => 'Visit our website'],
                        'Having trouble? Copy the link below into your browser, or tap the button above.',
                        '%UNSUB_LINK%'
                    ),
                ];
                $result = nl_dispatch_newsletter($sentBy, $subject, $plainText, $mailOpts);
                audit('create', 'newsletter_dispatches', 0, "Dispatch \"{$subject}\" to {$result['total']} subscribers");
                if ($result['failed'] > 0) {
                    flash_set('success', 'Newsletter sent to ' . $result['sent'] . " of {$result['total']} subscribers. " . $result['failed'] . ' failed.');
                } else {
                    flash_set('success', 'Newsletter sent to all ' . $result['sent'] . ' subscribers.');
                }
            } catch (Throwable $e) {
                khs_log('database', 'Newsletter dispatch failed: ' . $e->getMessage());
                $errors[] = 'Could not send the newsletter. The error has been logged.';
            }
            if (!$errors) {
                redirect('/admin/newsletter/dispatch.php');
            }
        }
    }
}

$history = nl_recent_dispatches((int) ($_GET['page'] ?? 1));

require __DIR__ . '/../../includes/admin_header.php';
?>
<?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>

<div class="kpi-grid" style="margin-bottom:20px;">
  <div class="panel" style="margin:0;"><div class="stat-value"><?= e($activeCount) ?></div><div class="stat-label">Active subscribers</div></div>
</div>

<div class="panel" style="margin-bottom:20px;">
  <div class="panel-head"><h3>Compose Newsletter</h3></div>
  <?php if ($activeCount === 0): ?>
    <p class="form-note">No subscribers yet. Ask visitors to sign up using the homepage updates box.</p>
  <?php else: ?>
  <form method="post" style="max-width:640px;" onsubmit="return confirm('Send this newsletter to <?= e($activeCount) ?> subscriber(s)?');">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="send">
    <div class="form-group">
      <label for="nl-subject">Subject line</label>
      <input id="nl-subject" name="subject" type="text" maxlength="240" value="<?= e($_POST['subject'] ?? '') ?>" required>
    </div>
    <div class="form-group">
      <label for="nl-body">Message (plain text)</label>
      <textarea id="nl-body" name="body" rows="8" maxlength="8000" placeholder="Write your update... It will be emailed to <?= e($activeCount) ?> active subscribers." required><?= e($_POST['body'] ?? '') ?></textarea>
    </div>
    <button type="submit" class="btn btn-primary">Send to <?= e($activeCount) ?> subscriber<?= $activeCount !== 1 ? 's' : '' ?></button>
    <p class="form-note">Sending uses the configured SMTP/mail transport. A log of each run is kept below.</p>
  </form>
  <?php endif; ?>
</div>

<div class="panel">
  <div class="panel-head"><h3>Dispatch history</h3></div>
  <?php if ($history['list']): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Subject</th><th>Sent by</th><th>Sent / Failed</th><th>When</th></tr></thead>
      <tbody>
      <?php foreach ($history['list'] as $d): ?>
        <tr>
          <td data-label="Subject"><?= e($d['subject']) ?></td>
          <td data-label="Sent by"><?= e($d['sender']) ?></td>
          <td data-label="Result"><span class="badge badge-success"><?= (int) $d['sent_count'] ?> sent</span><?php if ((int) $d['failed_count'] > 0): ?> <span class="badge badge-warning"><?= (int) $d['failed_count'] ?> failed</span><?php endif; ?></td>
          <td data-label="When"><?= e(format_date($d['dispatched_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($history['pages'] > 1): ?>
  <div class="form-row" style="gap:6px;margin-top:14px;">
    <?php for ($p = 1; $p <= $history['pages']; $p++): ?>
      <a href="?page=<?= $p ?>" class="btn btn-ghost btn-sm" style="<?= $p === $history['page'] ? 'background:var(--color-primary);color:#fff;' : '' ?>"><?= $p ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
  <?php else: ?>
  <p class="form-note">No newsletter dispatches yet.</p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>