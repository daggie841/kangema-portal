<?php
/**
 * email/email_template.php
 * Branded, responsive HTML email layout for Kangema High School.
 *
 * Uses only inline styles and table-based layouts (maximum client
 * compatibility: Gmail, Outlook, Apple Mail, etc.). Builds a self-contained
 * HTML document with a header band, the message body, a call-to-action
 * button, a "Why Kangema?" info block, and a full contact + compliance footer.
 *
 * Returns an HTML string. Also exposes a plain-text companion function,
 * khs_email_text(), so multipart emails always carry a readable fallback.
 */

/**
 * Build a fully styled HTML email body.
 *
 * @param string $heading   Big title shown at the top of the message area.
 * @param string $bodyHtml  Rich summary text (may contain <p>, <br>). Short or empty is fine — the info block fills it out.
 * @param array{url:string,label:string}|null $cta Button rendered as a link.
 * @param string $subBody   One-liner shown under the CTA (e.g. "or copy this link").
 * @param string $unsubscribeUrl Optional per-recipient unsubscribe URL.
 * @return string full <html> document.
 */
function khs_email_html(string $heading, string $bodyHtml, array $cta = null, string $subBody = '', string $unsubscribeUrl = ''): string {
    $schoolName = e(setting('school_name', 'Kangema High School'));
    $tagline    = e(setting('school_tagline', 'Excellence · Discipline · Service'));
    $motto      = e(setting('school_motto', 'Discipline, Diligence, Distinction'));
    $phone      = e(setting('phone_primary', ''));
    $email      = e(setting('email_primary', ''));
    $address    = e(setting('physical_address', 'Kangema, Murang\'a County, Kenya'));
    $portalUrl  = url('/');

    // Absolute asset URL for the crest shown in the email header.
    $origin = preg_match('#^https?://[^/]+#i', (string) APP_URL, $m) ? $m[0] : APP_URL;
    $crest = $origin . upload_url('uploads/images.png');

    $unsubLink = '';
    if ($unsubscribeUrl !== '') {
        $unsubLink = '<a href="' . e($unsubscribeUrl) . '" style="color:#5b6b61;text-decoration:underline;">Unsubscribe</a> &nbsp;&middot;&nbsp; ';
    }

    // --- Call-to-action button + plain-text fallback ---
    $ctaBlock = '';
    if ($cta !== null && ($cta['url'] ?? '') !== '') {
        $btn  = e($cta['url']);
        $label = e($cta['label'] ?? 'View details');
        $ctaBlock = <<<HTML
          <tr>
            <td align="center" style="padding:24px 32px 4px 32px;">
              <a href="{$btn}" style="display:inline-block;background:#c9972c;background:linear-gradient(180deg,#d5a63a 0%,#c9972c 100%);color:#ffffff;text-decoration:none;padding:14px 38px;border-radius:50px;font-weight:700;font-size:15px;letter-spacing:.4px;border:1px solid #b88625;box-shadow:0 2px 6px rgba(0,0,0,0.15);">{$label}</a>
            </td>
          </tr>
          <tr>
            <td align="center" style="padding:8px 32px 0 32px;">
              <a href="{$btn}" style="color:#0b4a3a;font-size:12px;font-weight:600;text-decoration:none;word-break:break-all;">{$btn}</a>
            </td>
          </tr>
HTML;
    }

    // --- "Why Kangema?" information / filler block ---
    $marketingBlock = <<<HTML
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#154a3a;border-radius:10px;">
        <tr>
          <td style="border-left:4px solid #c9972c;padding:20px 24px;color:#ffffff;">
            <p style="margin:0 0 8px 0;font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#e6c876;font-weight:700;">Why Kangema High School?</p>
            <p style="margin:0 0 10px 0;font-size:15px;line-height:1.55;color:#ffffff;">A centre of academic excellence, discipline and integrity &mdash; nurturing every learner&rsquo;s full potential.</p>
            <p style="margin:0;font-size:12px;color:#bfd8cb;font-style:italic;">&ldquo;{$motto}&rdquo;</p>
          </td>
        </tr>
      </table>
HTML;

    $subLine = $subBody !== '' ? "<p style=\"margin:10px 0 0 0;font-size:12px;color:#6b7280;\">{$subBody}</p>" : '';

    // --- Footer contact information ---
    $contactHtml = '';
    if ($phone   !== '') $contactHtml .= '<td style="padding:0 6px 8px 6px;font-size:13px;color:#4b5563;">📞 ' . $phone . '</td>';
    if ($email   !== '') $contactHtml .= '<td style="padding:0 6px 8px 6px;font-size:13px;color:#4b5563;">✉️ ' . $email . '</td>';
    if ($address !== '') $contactHtml .= '<td style="padding:0 6px 8px 6px;font-size:13px;color:#4b5563;">📍 ' . $address . '</td>';
    if ($contactHtml === '') $contactHtml = '<td style="padding:0 6px 8px 6px;font-size:13px;color:#4b5563;">' . $schoolName . '</td>';

    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{$schoolName}</title>
</head>
<body style="margin:0;padding:0;background:#eef1f0;font-family:'Segoe UI',Helvetica,Arial,sans-serif;color:#1f2937;">
  <!-- Preheader hidden text -->
  <div style="display:none;max-height:0;overflow:hidden;mso-hide:all;">
    {$heading}&nbsp;&nbsp;&middot;&nbsp;&nbsp;{$schoolName}&nbsp;&nbsp;&middot;&nbsp;&nbsp;{$tagline}
  </div>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef1f0;padding:28px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="620" cellpadding="0" cellspacing="0" style="max-width:620px;width:100%;margin:0 auto;">
          <!-- Header band -->
          <tr>
            <td style="background:#063027;border-top-left-radius:14px;border-top-right-radius:14px;padding:0;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                  <td style="padding:26px 30px 18px 30px;color:#ffffff;">
                    <table role="presentation" cellpadding="0" cellspacing="0">
                      <tr>
                        <td style="vertical-align:middle;padding-right:14px;">
                          <img src="{$crest}" width="54" height="54" alt="" style="display:block;width:54px;height:54px;border-radius:50%;border:2px solid #c9972c;">
                        </td>
                        <td style="vertical-align:middle;">
                          <div style="font-size:21px;font-weight:700;letter-spacing:.3px;font-family:Georgia,'Times New Roman',serif;">{$schoolName}</div>
                          <div style="font-size:12px;color:#e6c876;margin-top:4px;letter-spacing:1.5px;text-transform:uppercase;">{$tagline}</div>
                        </td>
                      </tr>
                    </table>
                  </td>
                </tr>
              </table>
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                  <td style="height:4px;background:#c9972c;line-height:0;font-size:0;"></td>
                </tr>
              </table>
            </td>
          </tr>
          <!-- Message body -->
          <tr>
            <td style="background:#ffffff;padding:34px 34px 8px 34px;">
              <h1 style="margin:0 0 14px 0;font-size:23px;line-height:1.3;color:#0b4a3a;font-family:Georgia,'Times New Roman',serif;">{$heading}</h1>
              <div style="font-size:15px;line-height:1.7;color:#374151;">{$bodyHtml}</div>
            </td>
          </tr>
          {$ctaBlock}
          <tr>
            <td style="background:#ffffff;padding:0 34px 24px 34px;">
              {$subLine}
            </td>
          </tr>
          <!-- Info / filler block -->
          <tr>
            <td style="background:#ffffff;padding:6px 34px 34px 34px;">
              {$marketingBlock}
            </td>
          </tr>
          <!-- Footer -->
          <tr>
            <td style="background:#f3f5f4;border-top:1px solid #dfe5e2;border-bottom-left-radius:14px;border-bottom-right-radius:14px;padding:24px 34px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                <tr>{$contactHtml}</tr>
              </table>
              <div style="height:1px;background:#dfe5e2;margin:8px 0 14px 0;"></div>
              <div style="font-size:12px;color:#6b7280;line-height:1.7;">
                <a href="{$portalUrl}" style="color:#0b4a3a;font-weight:600;text-decoration:none;">Visit our website</a>
                <span style="color:#9aa6a0;">&nbsp;&middot;&nbsp;{$schoolName}</span>
              </div>
              <div style="font-size:11px;color:#9aa6a0;margin-top:8px;line-height:1.6;">
                You are receiving this because you subscribed to updates from {$schoolName}.<br>
                {$unsubLink}<a href="{$portalUrl}" style="color:#9aa6a0;text-decoration:underline;">Manage your preferences here</a>
              </div>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
}

/**
 * Plain-text companion to khs_email_html() for multipart fallback.
 * @return string readable plain text.
 */
function khs_email_text(string $heading, string $bodyText, ?string $ctaUrl = null): string {
    $schoolName = setting('school_name', 'Kangema High School');
    $text = $schoolName . "\n";
    $text .= str_repeat('=', mb_strlen($schoolName)) . "\n\n";
    $text .= $heading . "\n\n";
    $text .= strip_tags($bodyText) . "\n";
    if ($ctaUrl !== null && $ctaUrl !== '') {
        $text .= "\nView in browser: {$ctaUrl}\n";
    }
    $text .= "\n" . str_repeat('-', 40) . "\n";
    $text .= setting('school_tagline', 'Excellence · Discipline · Service') . "\n";
    $text .= "{$schoolName} · " . setting('physical_address', 'Kangema, Murang\'a County, Kenya') . "\n";
    return $text;
}