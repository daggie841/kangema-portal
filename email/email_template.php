<?php
/**
 * email/email_template.php
 * Branded, responsive HTML email layout for Kangema High School.
 *
 * Uses only inline styles (max client compatibility). Builds a self-contained
 * HTML document with a header band, the subscriber-facing message body, a
 * call-to-action button (with a plain-text fallback link beneath it), and a
 * marketing/info block that keeps the email looking full even when the message
 * itself is short.
 *
 * Returns an HTML string. Also exposes a plain-text companion function,
 * khs_email_text(), so multipart emails always carry a readable fallback.
 */

/**
 * Build a fully styled HTML email body.
 *
 * @param string $heading   Big title shown at the top of the message area.
 * @param string $bodyHtml  Rich summary text (may contain <p>, <br>). Short or empty is fine — marketing block fills it out.
 * @param array{url:string,label:string}|null $cta Button rendered as a link.
 * @param string $subBody   One-liner shown under the CTA (e.g. "or copy this link").
 * @return string full <html> document.
 */
function khs_email_html(string $heading, string $bodyHtml, array $cta = null, string $subBody = '', string $unsubscribeUrl = ''): string {
    $schoolName = e(setting('school_name', 'Kangema High School'));
    $tagline = e(setting('school_tagline', 'Excellence · Discipline · Service'));
    $motto = e(setting('school_motto', 'Discipline, Diligence, Distinction'));
    $phone = e(setting('phone_primary', ''));
    $email = e(setting('email_primary', ''));
    $address = e(setting('physical_address', 'Kangema, Murang\'a County, Kenya'));
    $portal = e(url('/'));

    $unsubLink = $unsubscribeUrl !== ''
        ? '<a href="' . e($unsubscribeUrl) . '" style="color:#9ca3af;text-decoration:underline;">Unsubscribe from these emails</a> · '
        : '';

    $ctaBlock = '';
    if ($cta !== null && ($cta['url'] ?? '') !== '') {
        $btn = e($cta['url']);
        $label = e($cta['label'] ?? 'View details');
        $ctaBlock = <<<HTML
          <tr>
            <td align="center" style="padding:8px 32px 4px 32px;">
              <a href="{$btn}" style="display:inline-block;background:#0a5c36;color:#ffffff;text-decoration:none;padding:13px 34px;border-radius:8px;font-weight:600;font-size:15px;letter-spacing:.3px;">{$label}</a>
            </td>
          </tr>
          <tr>
            <td align="center" style="padding:6px 32px 0 32px;">
              <a href="{$btn}" style="color:#0a5c36;font-size:12px;text-decoration:none;word-break:break-all;">{$btn}</a>
            </td>
          </tr>
HTML;
    }

    $marketingBlock = <<<HTML
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#0a5c36;border-radius:12px;">
        <tr>
          <td style="padding:22px 26px;color:#ffffff;">
            <p style="margin:0 0 6px 0;font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#cfe8db;">Why {$schoolName}?</p>
            <p style="margin:0 0 10px 0;font-size:16px;line-height:1.5;color:#ffffff;">A centre of academic excellence, discipline and integrity &mdash; nurturing every learner's full potential.</p>
            <p style="margin:0;font-size:13px;color:#e7f4ee;">{$tagline}</p>
          </td>
        </tr>
      </table>
HTML;

    $subLine = $subBody !== '' ? "<p style=\"margin:4px 0 0 0;font-size:12px;color:#6b7280;\">{$subBody}</p>" : '';

    $contactHtml = '';
    if ($phone !== '') $contactHtml .= "<div>📞 <span>{$phone}</span></div>";
    if ($email !== '') $contactHtml .= "<div>✉️ <span>{$email}</span></div>";
    if ($address !== '') $contactHtml .= "<div>📍 <span>{$address}</span></div>";
    if ($contactHtml === '') $contactHtml = "<div>{$schoolName}</div>";

    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{$schoolName}</title>
</head>
<body style="margin:0;padding:0;background:#f0f2f4;font-family:'Segoe UI',Helvetica,Arial,sans-serif;color:#1f2937;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f0f2f4;padding:24px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e5e7eb;">
          <!-- Header band -->
          <tr>
            <td style="background:#0a5c36;padding:26px 32px;color:#ffffff;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                  <td>
                    <div style="font-size:20px;font-weight:700;letter-spacing:.4px;">{$schoolName}</div>
                    <div style="font-size:12px;color:#cfe8db;margin-top:3px;letter-spacing:1px;">{$tagline}</div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <!-- Message body -->
          <tr>
            <td style="padding:28px 32px 22px 32px;">
              <h1 style="margin:0 0 12px 0;font-size:22px;line-height:1.3;color:#0a5c36;">{$heading}</h1>
              <div style="font-size:14px;line-height:1.65;color:#374151;">{$bodyHtml}</div>
            </td>
          </tr>
          {$ctaBlock}
          <tr>
            <td style="padding:18px 32px 4px 32px;">
              {$subLine}
            </td>
          </tr>
          <!-- Marketing / filler block -->
          <tr>
            <td style="padding:18px 32px 26px 32px;">
              {$marketingBlock}
            </td>
          </tr>
          <!-- Footer -->
          <tr>
            <td style="background:#f4f4f5;padding:20px 32px;border-top:1px solid #e5e7eb;">
              <div style="font-size:13px;line-height:1.9;color:#4b5563;">{$contactHtml}</div>
              <div style="font-size:12px;color:#9ca3af;margin-top:8px;line-height:1.6;">
                You are receiving this because you subscribed to updates from {$schoolName}.<br>
                {$unsubLink}<a href="{$portal}" style="color:#9ca3af;text-decoration:underline;">Visit our website</a>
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