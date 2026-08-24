<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'Admissions Enquiries';
$pageDescription = 'Ask about joining ' . setting('school_name') . ' — admissions enquiries, intake forms and responses.';
$activeNav = 'services';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / Services / Admissions</p>
    <h1>Admissions Enquiries</h1>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="card-grid cols-2" style="align-items:flex-start;">
      <div>
        <span class="eyebrow">How it works</span>
        <h2>Enquire about a place at <?= e(setting('school_name')) ?></h2>
        <p>Submit the form and our admissions office will review your enquiry and respond. Every enquiry is tracked from receipt to resolution &mdash; you can be sure nothing goes missing.</p>
        <ol style="line-height:2;color:var(--color-text-muted);">
          <li><strong>New</strong> &mdash; your enquiry is received.</li>
          <li><strong>Under Review</strong> &mdash; the admissions office is assessing availability and requirements.</li>
          <li><strong>Responded</strong> &mdash; an official reply is sent to your email.</li>
          <li><strong>Closed</strong> &mdash; the enquiry is complete.</li>
        </ol>
        <p class="form-note">Transfer applicants should attach their most recent result slip or report card below &mdash; a clear photo or PDF is fine. Original certificates are verified in person during admission.</p>
      </div>
      <div>
        <form class="form-panel" method="post" action="<?= url('/pages/save_enquiry.php') ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <h3 style="margin-bottom:18px;">Enquiry Form</h3>
          <fieldset class="form-group" style="border:none;padding:0;margin:0 0 4px;">
            <legend style="padding:0;font-size:.85rem;color:var(--color-text-muted);margin-bottom:8px;">Type of Admission</legend>
            <div style="display:flex;gap:22px;flex-wrap:wrap;">
              <label style="display:flex;align-items:center;gap:8px;font-weight:500;cursor:pointer;">
                <input type="radio" name="enquiry_type" value="new_joiner" checked> New Joiner
              </label>
              <label style="display:flex;align-items:center;gap:8px;font-weight:500;cursor:pointer;">
                <input type="radio" name="enquiry_type" value="transfer"> Transfer Student
              </label>
            </div>
          </fieldset>
          <div class="form-row">
            <div class="form-group"><label for="e-student">Student Full Name</label><input id="e-student" name="student_name" type="text" required></div>
            <div class="form-group"><label for="e-dob">Date of Birth</label><input id="e-dob" name="date_of_birth" type="date"></div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="e-gender">Gender</label>
              <select id="e-gender" name="gender"><option value="">—</option><option value="male">Male</option><option value="female">Female</option></select>
            </div>
            <div class="form-group"><label for="e-school">Current / Previous School</label><input id="e-school" name="current_school" type="text"></div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="e-form">Intended Form</label>
              <select id="e-form" name="intended_form">
                <option value="">—</option>
                <?php foreach ([1, 2, 3, 4] as $f): ?><option value="<?= $f ?>">Form <?= $f ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="e-term">Intended Term</label>
              <select id="e-term" name="intended_term" required>
                <option value="">— Select term —</option>
                <?php foreach ([1, 2, 3] as $t): ?><option value="<?= $t ?>">Term <?= $t ?></option><?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="e-year">Intake Year</label>
              <select id="e-year" name="intended_year" required>
                <option value="">— Select year —</option>
                <?php foreach ([date('Y'), date('Y') + 1] as $y): ?><option value="<?= $y ?>"><?= $y ?></option><?php endforeach; ?>
              </select>
            </div>
            <div id="result-slip-field" class="form-group" style="display:none;">
              <label for="e-result-slip">Last Result Slip / Report Card <span style="color:var(--color-accent);">(required for transfers)</span></label>
              <input id="e-result-slip" name="result_slip" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf">
              <small class="form-note">JPG, PNG or PDF, max 5&nbsp;MB.</small>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group"><label for="e-parent">Parent / Guardian Name</label><input id="e-parent" name="parent_name" type="text" required></div>
            <div class="form-group"><label for="e-email">Email Address</label><input id="e-email" name="parent_email" type="email" required></div>
          </div>
          <div class="form-group"><label for="e-phone">Phone Number</label><input id="e-phone" name="parent_phone" type="tel"></div>
          <!-- Honeypot spam trap -->
          <div style="position:absolute;left:-9999px;" aria-hidden="true"><label>Leave blank<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
          <div class="form-group"><label for="e-message">Your Questions</label><textarea id="e-message" name="message" rows="5" required></textarea></div>
          <button type="submit" class="btn btn-primary btn-block">Submit Enquiry</button>
          <p class="form-note">Protected by CSRF verification, spam-trap and server-side validation.</p>
        </form>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
