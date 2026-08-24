<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'Feedback & Complaints';
$pageDescription = 'Submit a complaint, compliment or suggestion to ' . setting('school_name') . ' and track its resolution.';
$activeNav = 'services';

// ---- Public progress tracker (?code=KHS-FB-XXXXX) ----
$tracked = null;
$stages = ['submitted', 'assigned', 'investigating', 'resolved', 'closed'];
$code = strtoupper(trim($_GET['code'] ?? ''));
if ($code !== '') {
    try {
        $tracked = db_query('SELECT * FROM feedback_submissions WHERE tracking_code = ?', [$code])->fetch();
    } catch (Throwable $e) {
        khs_log('app', 'Feedback tracker query failed: ' . $e->getMessage());
    }
}

require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / Services / Feedback</p>
    <h1>Feedback &amp; Complaints</h1>
  </div>
</section>

<?php if ($code !== ''): ?>
<section class="section">
  <div class="container" style="max-width:760px;">
    <?php if ($tracked): ?>
      <div class="track-result">
        <span class="eyebrow">Tracking <?= e($tracked['tracking_code']) ?></span>
        <h2 style="margin-bottom:8px;"><?= e($tracked['subject']) ?></h2>
        <p class="form-note">Submitted <?= e(format_date($tracked['created_at'], 'd M Y')) ?></p>
        <div class="status-tabs" style="margin-top:18px;">
          <?php
          $currentIdx = array_search($tracked['status'], $stages, true);
          foreach ($stages as $i => $stage): ?>
            <span class="btn btn-sm <?= $i <= $currentIdx ? 'btn-primary' : 'btn-ghost' ?>"><?= e(wf_label($stage)) ?></span>
          <?php endforeach; ?>
        </div>
        <?php if (in_array($tracked['status'], ['resolved', 'closed'], true) && $tracked['resolution_note']): ?>
          <div style="margin-top:18px;">
            <strong>Resolution:</strong>
            <p><?= nl2br(e($tracked['resolution_note'])) ?></p>
            <p class="form-note">Resolved <?= e(format_date($tracked['resolved_at'], 'd M Y')) ?></p>
          </div>
        <?php else: ?>
          <p class="form-note" style="margin-top:14px;">Current stage: <strong><?= e(wf_label($tracked['status'])) ?></strong>. You will see a full resolution summary here once the matter is resolved.</p>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="track-result">
        <h2>No matching submission</h2>
        <p>The tracking code <strong><?= e($code) ?></strong> was not found. Check the code and try again.</p>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <div class="card-grid cols-2" style="align-items:flex-start;">
      <div>
        <span class="eyebrow">We listen</span>
        <h2>Raise a complaint or share feedback</h2>
        <p>Every submission receives a <strong>tracking code</strong>. Keep it safe &mdash; enter it below any time to follow your matter from receipt through investigation to resolution.</p>
        <ol style="line-height:2;color:var(--color-text-muted);">
          <li><strong>Submitted</strong> &mdash; received by the administration office.</li>
          <li><strong>Assigned</strong> &mdash; handed to a responsible staff member.</li>
          <li><strong>Investigating</strong> &mdash; the matter is being looked into.</li>
          <li><strong>Resolved</strong> &mdash; outcome recorded.</li>
          <li><strong>Closed</strong> &mdash; file complete.</li>
        </ol>
        <form class="form-panel" method="get" style="margin-top:20px;">
          <h3 style="margin-bottom:12px;">Track an existing submission</h3>
          <div class="form-row">
            <input type="text" name="code" placeholder="e.g. KHS-FB-7K2Q9" value="<?= e($code) ?>" required style="flex:1;text-transform:uppercase;">
            <button type="submit" class="btn btn-primary btn-sm">Track</button>
          </div>
        </form>
      </div>
      <div>
        <form class="form-panel" method="post" action="<?= url('/pages/save_feedback.php') ?>">
          <?= csrf_field() ?>
          <h3 style="margin-bottom:18px;">New Submission</h3>
          <div class="form-row">
            <div class="form-group">
              <label for="fb-type">Type</label>
              <select id="fb-type" name="type">
                <option value="complaint">Complaint</option>
                <option value="compliment">Compliment</option>
                <option value="suggestion">Suggestion</option>
              </select>
            </div>
            <div class="form-group"><label for="fb-subject">Subject</label><input id="fb-subject" name="subject" type="text" required></div>
          </div>
          <div class="form-group">
            <label style="display:flex;align-items:center;gap:8px;font-weight:400;color:var(--color-text-muted);">
              <input type="checkbox" name="is_anonymous" value="1" style="width:auto;"> Submit anonymously
            </label>
          </div>
          <div class="form-row">
            <div class="form-group"><label for="fb-name">Your Name</label><input id="fb-name" name="submitter_name" type="text"></div>
            <div class="form-group"><label for="fb-email">Email (for updates)</label><input id="fb-email" name="contact_email" type="email"></div>
          </div>
          <div class="form-group"><label for="fb-phone">Phone (optional)</label><input id="fb-phone" name="contact_phone" type="tel"></div>
          <!-- Honeypot spam trap -->
          <div style="position:absolute;left:-9999px;" aria-hidden="true"><label>Leave blank<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
          <div class="form-group"><label for="fb-message">Details</label><textarea id="fb-message" name="message" rows="6" required></textarea></div>
          <button type="submit" class="btn btn-primary btn-block">Submit</button>
          <p class="form-note">Anonymous submissions are welcome. A valid email is optional but lets us reach you with questions.</p>
        </form>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
