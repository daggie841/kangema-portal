<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../includes/parent_auth.php';

$pageTitle = 'Verify Your Code';
$pageDescription = 'Enter the one-time code sent to your registered email address.';
$activeNav = 'parents';
$errors = [];

$pending = parent_pending();
if (!$pending) {
    flash_set('info', 'Start again to receive a new verification code.');
    redirect(parent_logged_in() ? '/parent/index.php' : '/parent/login.php');
}
$mode = (string) ($pending['mode'] ?? 'login');
$email = (string) ($pending['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? 'verify';

    if ($action === 'resend') {
        $sent = parent_deliver_otp();
        if ($sent['ok']) {
            flash_set('success', 'A new code was sent to ' . parent_mask_email($email) . '.');
            redirect('/parent/verify.php');
        }
        $errors[] = $sent['error'];
    } else {
        $result = parent_check_otp((string) ($_POST['otp'] ?? ''));
        if ($result === 'ok') {
            try {
                if ($mode === 'login') {
                    $account = db_query('SELECT * FROM parent_accounts WHERE id = ? AND is_active = 1 LIMIT 1', [(int) ($pending['parent_id'] ?? 0)])->fetch();
                    if (!$account) {
                        throw new RuntimeException('That parent account is no longer active. Please contact the school office.');
                    }
                    parent_sign_in((int) $account['id']);
                    parent_pending_clear();
                    flash_set('success', 'Welcome back, ' . $account['full_name'] . '.');
                    $next = (string) ($_SESSION['parent_after_login'] ?? '');
                    unset($_SESSION['parent_after_login']);
                    if ($next !== '' && str_starts_with($next, '/') && !str_starts_with($next, '//') && !preg_match('/[\r\n]/', $next)) {
                        header('Location: ' . $next);
                        exit;
                    }
                    redirect('/parent/index.php');
                }

                if ($mode === 'activate') {
                    $studentId = (int) ($pending['student_id'] ?? 0);
                    $student = cal_student($studentId);
                    if (!$student) {
                        throw new RuntimeException('That student record could not be found. Please contact the school office.');
                    }
                    $parentId = (int) ($pending['parent_id'] ?? 0);
                    if ($parentId <= 0) {
                        $account = parent_account_by_email($email);
                        $parentId = $account ? (int) $account['id'] : parent_create_account($email, (string) ($pending['name'] ?? 'Parent / Guardian'));
                    }
                    db_query('UPDATE parent_accounts SET is_active = 1, email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id = ?', [$parentId]);
                    $ids = $pending['student_ids'] ?? [$studentId];
                    if (!is_array($ids) || !$ids) $ids = [$studentId];
                    $linkedNames = [];
                    foreach ($ids as $sid) {
                        $sid = (int) $sid;
                        if ($sid <= 0) continue;
                        $s = cal_student($sid);
                        if (!$s) continue;
                        parent_link_student($parentId, $sid, (string) ($pending['relationship'] ?? 'Parent'));
                        $linkedNames[] = $s['full_name'];
                    }
                    parent_sign_in($parentId);
                    parent_pending_clear();
                    flash_set('success', 'Your account is active. ' . count($linkedNames) . ' child' . (count($linkedNames) === 1 ? '' : 'ren') . ' added: ' . implode(', ', $linkedNames) . '.');
                    audit('parent_activate', 'parent_account', $parentId, 'Parent activated account and linked students #' . implode(',', $ids));
                    redirect('/parent/index.php');
                }

                if ($mode === 'link') {
                    parent_require_login();
                    $parent = parent_current();
                    $parentId = (int) ($pending['parent_id'] ?? 0);
                    if (!$parent || (int) $parent['id'] !== $parentId) {
                        throw new RuntimeException('Please sign in again to add a child.');
                    }
                    $ids = $pending['student_ids'] ?? [($pending['student_id'] ?? 0)];
                    if (!is_array($ids) || !$ids) $ids = [(int) ($pending['student_id'] ?? 0)];
                    $linkedNames = [];
                    foreach ($ids as $sid) {
                        $sid = (int) $sid;
                        if ($sid <= 0) continue;
                        $s = cal_student($sid);
                        if (!$s) continue;
                        parent_link_student($parentId, $sid, (string) ($pending['relationship'] ?? 'Parent'));
                        $linkedNames[] = $s['full_name'];
                    }
                    if (!$linkedNames) {
                        throw new RuntimeException('That student record could not be found.');
                    }
                    parent_pending_clear();
                    $_SESSION['parent_child_id'] = (int) ($pending['student_id'] ?? $ids[0]);
                    audit('parent_link_child', 'parent_account', $parentId, 'Linked students #' . implode(',', $ids));
                    flash_set('success', implode(', ', $linkedNames) . ' added to your account.');
                    redirect('/parent/index.php');
                }

                throw new RuntimeException('That verification step is no longer valid. Please start again.');
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            } catch (Throwable $e) {
                khs_log('parent', 'OTP completion failed: ' . $e->getMessage());
                $errors[] = 'We could not complete the verification. The error has been logged. Please try again.';
            }
        } elseif ($result === 'expired') {
            $errors[] = 'That code has expired. Request a new one below.';
        } elseif ($result === 'attempts') {
            $errors[] = 'Too many incorrect attempts. Request a new code below.';
        } else {
            $errors[] = 'That code is not correct. Check the email and try again.';
        }
    }
    $pending = parent_pending() ?: $pending;
}

$purpose = [
    'activate' => 'Activate your parent account',
    'login' => 'Sign in to the parent portal',
    'link' => 'Add a child to your account',
][$mode] ?? 'Verify your parent account';

require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / <a href="<?= url('/parent/login.php') ?>">Parent Portal</a> / Verify</p>
    <h1>Enter your code</h1>
    <p><?= e($purpose) ?></p>
  </div>
</section>

<section class="section">
  <div class="container" style="max-width:560px;">
    <?= khs_alerts($errors) ?>
    <div class="panel">
      <p>We sent a 6-digit code to <strong><?= e(parent_mask_email($email)) ?></strong>.</p>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="verify">
        <div class="form-group">
          <label for="p-otp">Verification code</label>
          <input id="p-otp" name="otp" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required style="letter-spacing:0.35em;font-size:1.25rem;font-weight:700;">
        </div>
        <button type="submit" class="btn btn-primary btn-block">Verify and continue</button>
      </form>

      <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-top:16px;">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="resend">
          <button type="submit" class="btn btn-ghost btn-sm">Send a new code</button>
        </form>
        <a class="card-link" href="<?= url($mode === 'link' ? '/parent/link_child.php' : '/parent/login.php') ?>">Start again</a>
      </div>
      <p class="form-note" style="margin-top:16px;">The code expires 10 minutes after it is sent. If the email does not arrive, check the spam folder or contact the school office.</p>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
