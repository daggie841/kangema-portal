<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../includes/parent_auth.php';
parent_require_login();

$parent = parent_current();
$parentNav = 'children';
$pageTitle = 'My Children';
$pageDescription = 'Manage the children linked to your parent account.';
$activeNav = 'parents';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $admission = clean($_POST['admission_no'] ?? '');
    if ($admission === '') {
        $errors[] = 'Enter the admission number of your child.';
    } else {
        $match = parent_can_link_student((int) $parent['id'], $admission);
        if (!$match) {
            $errors[] = 'We could not match that admission number to the guardian email on your account. The email the school holds for that child must be the same one you use here. Please contact the school office if it needs updating.';
        } else {
            $linked = array_map(static fn($c) => (int) $c['id'], parent_children());
            $targets = parent_linkable_students((int) $parent['id']);
            // Always include the matched student.
            $ids = [(int) $match['student']['id']];
            foreach ($targets as $t) {
                if (!in_array((int) $t['id'], $ids, true)) $ids[] = (int) $t['id'];
            }
            // Remove already-linked.
            $ids = array_values(array_filter($ids, static fn($i) => !in_array($i, $linked, true)));
            if (!$ids) {
                flash_set('info', $match['student']['full_name'] . ' is already linked to your account.');
                redirect('/parent/link_child.php');
            }
            parent_pending_start([
                'mode' => 'link',
                'email' => (string) $parent['email'],
                'name' => (string) $parent['full_name'],
                'parent_id' => (int) $parent['id'],
                'student_id' => (int) $match['student']['id'],
                'student_ids' => $ids,
                'admission_no' => (string) $match['student']['admission_no'],
                'relationship' => (string) ($match['guardian']['relationship'] ?? 'Parent'),
            ]);
            $sent = parent_deliver_otp();
            if ($sent['ok']) {
                $n = count($ids);
                flash_set('success', 'We sent a 6-digit code to ' . parent_mask_email((string) $parent['email']) . ' to confirm ' . $n . ' child' . ($n === 1 ? '' : 'ren') . '.');
                redirect('/parent/verify.php');
            }
            $errors[] = $sent['error'];
        }
    }
}

$children = parent_children();
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/parent_nav.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / <a href="<?= url('/parent/index.php') ?>">Parent Portal</a> / My Children</p>
    <h1>My Children</h1>
    <p>One account can hold several children. Classes are always read from the school's records.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <?= khs_alerts($errors) ?>
    <div class="form-row" style="align-items:start;">
      <div class="panel">
        <div class="panel-head"><h3>Linked children (<?= count($children) ?>)</h3></div>
        <?php if ($children): ?>
          <div class="table-wrap" style="border:none;">
            <table class="data-table responsive-cards">
              <thead><tr><th>Child</th><th>Admission number</th><th>Current class</th><th></th></tr></thead>
              <tbody>
              <?php foreach ($children as $c): ?>
                <tr>
                  <td data-label="Child"><?= e($c['full_name']) ?></td>
                  <td data-label="Admission number"><?= e($c['admission_no'] ?: '—') ?></td>
                  <td data-label="Current class"><?= e($c['class_label'] ?: 'Not yet recorded') ?></td>
                  <td><a class="card-link" href="<?= url('/parent/calendar.php') ?>?child=<?= (int) $c['id'] ?>">Open calendar</a></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <p class="form-note">No children are linked yet. Add one using the form on the right.</p>
        <?php endif; ?>
        <p class="form-note" style="margin-bottom:0;">To remove a child or correct a name or class, contact the school office. The portal does not let parents edit official student records.</p>
      </div>

      <?php $linkable = parent_linkable_students((int) $parent['id']); ?>
      <?php if ($linkable): ?>
      <div class="panel" style="margin-bottom:16px;">
        <div class="panel-head"><h3>Children registered under your email (not yet linked)</h3></div>
        <p class="form-note">These students have your email as a guardian contact. Enter any one of their admission numbers below to link <strong>all</strong> of them at once (one verification code).</p>
        <ul class="cal-day-list">
          <?php foreach ($linkable as $s): ?>
            <li><strong><?= e($s['full_name']) ?></strong> <span class="form-note">— <?= e($s['admission_no'] ?: 'no admission no.') ?></span></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>
      <div class="panel">
        <h3>Add another child</h3>
        <p class="form-note">Enter any one of your children's admission numbers. For safety, the guardian email on their record must be the same email used for this account, and we will send a one-time code before linking. If several children share this email, they are all linked together.</p>
        <form method="post">
          <?= csrf_field() ?>
          <div class="form-group">
            <label for="link-admission">Child's admission number</label>
            <input id="link-admission" name="admission_no" type="text" maxlength="40" value="<?= e($_POST['admission_no'] ?? '') ?>" required autocomplete="off">
          </div>
          <button type="submit" class="btn btn-primary btn-block">Send confirmation code</button>
        </form>
        <p class="form-note" style="margin-top:16px;">Using a different email? The school must add it to the child's guardian record first.</p>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
