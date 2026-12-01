<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/calendar.php';
require_role(['academic_manager']);

$pageTitle = 'Guardian Contacts';
$activeSidebar = 'calGuardians';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'save') {
            $gid = (int) ($_POST['id'] ?? 0);
            $studentId = (int) ($_POST['student_id'] ?? 0);
            $name = trim((string) ($_POST['full_name'] ?? ''));
            $relationship = trim((string) ($_POST['relationship'] ?? 'Guardian'));
            $phone = trim((string) ($_POST['phone'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            $primary = isset($_POST['is_primary']) ? 1 : 0;

            if (!cal_student($studentId)) {
                $errors[] = 'Choose the student this guardian belongs to.';
            }
            if ($name === '') {
                $errors[] = 'Enter the guardian\'s full name.';
            }
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Enter a valid email address for the guardian.';
            }
            if ($phone === '' && $email === '') {
                $errors[] = 'Enter at least one contact: a phone number or an email address.';
            }
            if ($email === '' && $phone !== '') {
                $errors[] = 'An email address is required so the parent can activate their account. Add an email even if the phone number is the main contact.';
            }
            if (mb_strlen($name) > 120) {
                $errors[] = 'The guardian name is too long.';
            }

            if (!$errors) {
                if ($primary) {
                    db_query('UPDATE student_guardians SET is_primary = 0 WHERE student_id = ?', [$studentId]);
                }
                if ($gid > 0) {
                    db_query(
                        'UPDATE student_guardians SET student_id = ?, full_name = ?, relationship = ?, phone = ?, email = ?, is_primary = ? WHERE id = ?',
                        [$studentId, $name, mb_substr($relationship !== '' ? $relationship : 'Guardian', 0, 40), $phone !== '' ? mb_substr($phone, 0, 30) : null, $email !== '' ? mb_substr($email, 0, 150) : null, $primary, $gid]
                    );
                    audit('update', 'student_guardian', $gid, 'Updated guardian ' . $name . ' for student #' . $studentId);
                } else {
                    db_query(
                        'INSERT INTO student_guardians (student_id, full_name, relationship, phone, email, is_primary) VALUES (?, ?, ?, ?, ?, ?)',
                        [$studentId, $name, mb_substr($relationship !== '' ? $relationship : 'Guardian', 0, 40), $phone !== '' ? mb_substr($phone, 0, 30) : null, $email !== '' ? mb_substr($email, 0, 150) : null, $primary]
                    );
                    $gid = (int) db()->lastInsertId();
                    audit('create', 'student_guardian', $gid, 'Added guardian ' . $name . ' for student #' . $studentId);
                }
                flash_set('success', 'Guardian contact saved.');
                redirect('/admin/calendar/guardians.php?student_id=' . $studentId);
            }
        }

        if ($action === 'delete') {
            $gid = (int) ($_POST['id'] ?? 0);
            $row = db_query('SELECT * FROM student_guardians WHERE id = ? LIMIT 1', [$gid])->fetch();
            if ($row) {
                $linked = db_query(
                    'SELECT COUNT(*) AS c FROM parent_students WHERE student_id = ? AND verified_at IS NOT NULL',
                    [(int) $row['student_id']]
                )->fetch();
                db_query('DELETE FROM student_guardians WHERE id = ?', [$gid]);
                audit('delete', 'student_guardian', $gid, 'Removed guardian ' . $row['full_name']);
                flash_set('success', 'Guardian contact removed.' . ((int) ($linked['c'] ?? 0) > 0 ? ' Existing verified parent links were kept.' : ''));
                redirect('/admin/calendar/guardians.php?student_id=' . (int) $row['student_id']);
            }
        }
    } catch (Throwable $e) {
        khs_log('calendar', 'Guardian save failed: ' . $e->getMessage());
        $errors[] = 'Could not save that guardian contact. The error has been logged.';
    }
}

$q = trim((string) ($_GET['q'] ?? ''));
$studentId = (int) ($_GET['student_id'] ?? 0);
$students = [];
try {
    if ($q !== '') {
        $students = db_query(
            'SELECT id, full_name, admission_no FROM attendance_students WHERE full_name LIKE ? OR admission_no LIKE ? ORDER BY full_name LIMIT 40',
            ['%' . $q . '%', '%' . $q . '%']
        )->fetchAll();
    } else {
        $students = db_query('SELECT id, full_name, admission_no FROM attendance_students ORDER BY full_name LIMIT 60')->fetchAll();
    }
} catch (Throwable $e) {
    khs_log('calendar', 'Guardian student search failed: ' . $e->getMessage());
}

$selected = $studentId > 0 ? cal_student($studentId) : null;
$guardians = [];
if ($selected) {
    try {
        $guardians = db_query('SELECT * FROM student_guardians WHERE student_id = ? ORDER BY is_primary DESC, full_name', [$studentId])->fetchAll();
    } catch (Throwable $e) {
        khs_log('calendar', 'Guardian list failed: ' . $e->getMessage());
    }
}

$editId = (int) ($_GET['edit'] ?? 0);
$form = ['id' => 0, 'student_id' => $studentId, 'full_name' => '', 'relationship' => 'Parent', 'phone' => '', 'email' => '', 'is_primary' => 1];
foreach ($guardians as $g) {
    if ((int) $g['id'] === $editId) {
        $form = $g;
        break;
    }
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<?= khs_alerts($errors) ?>

<div class="panel">
  <div class="panel-head">
    <h3>Guardian Contacts</h3>
    <a href="<?= url('/admin/calendar/index.php') ?>" class="card-link">&larr; Calendar overview</a>
  </div>
  <p class="form-note">Parent accounts are verified against the guardian email recorded here. An email address is required; the phone number is stored for future SMS messaging.</p>
  <form method="get" class="filter-bar" style="margin-bottom:14px;">
    <div class="form-group"><label for="g-q">Find a student</label><input id="g-q" name="q" type="search" value="<?= e($q) ?>" placeholder="Name or admission number"></div>
    <button type="submit" class="btn btn-primary btn-sm">Search</button>
    <?php if ($q !== ''): ?><a class="btn btn-ghost btn-sm" href="<?= url('/admin/calendar/guardians.php') ?>">Clear</a><?php endif; ?>
  </form>

  <?php if (!$selected): ?>
    <div class="table-wrap">
      <table class="data-table responsive-cards">
        <thead><tr><th>Student</th><th>Admission No.</th><th>Guardians on file</th><th></th></tr></thead>
        <tbody>
        <?php
        $counts = [];
        try {
            foreach (db_query('SELECT student_id, COUNT(*) AS c, MAX(email IS NOT NULL) AS has_email FROM student_guardians GROUP BY student_id') as $r) {
                $counts[(int) $r['student_id']] = $r;
            }
        } catch (Throwable $e) {
            khs_log('calendar', 'Guardian count failed: ' . $e->getMessage());
        }
        ?>
        <?php foreach ($students as $s): $c = $counts[(int) $s['id']] ?? null; ?>
          <tr>
            <td data-label="Student"><a href="<?= url('/admin/calendar/guardians.php') ?>?student_id=<?= (int) $s['id'] ?>"><?= e($s['full_name']) ?></a></td>
            <td data-label="Admission No."><?= e($s['admission_no'] ?: '—') ?></td>
            <td data-label="Guardians on file">
              <?php if ($c): ?>
                <span class="badge badge-<?= !empty($c['has_email']) ? 'success' : 'warning' ?>"><?= (int) $c['c'] ?> contact<?= (int) $c['c'] === 1 ? '' : 's' ?></span>
                <?php if (empty($c['has_email'])): ?><span class="form-note">No email — parents cannot activate yet</span><?php endif; ?>
              <?php else: ?>
                <span class="badge badge-neutral">None</span>
              <?php endif; ?>
            </td>
            <td><a class="card-link" href="<?= url('/admin/calendar/guardians.php') ?>?student_id=<?= (int) $s['id'] ?>">Manage</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$students): ?><tr><td colspan="4">No students match “<?= e($q) ?>”.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p><a class="card-link" href="<?= url('/admin/calendar/guardians.php') ?>">&larr; Choose another student</a></p>
    <h4 style="margin-top:0;"><?= e($selected['full_name']) ?><?= $selected['admission_no'] ? ' <span class="form-note">' . e($selected['admission_no']) . '</span>' : '' ?> <a class="card-link" href="<?= url('/admin/attendance/student.php') ?>?id=<?= (int) $selected['id'] ?>">View full profile &rarr;</a></h4>

    <?php if ($guardians): ?>
      <div class="table-wrap" style="margin-bottom:16px;">
        <table class="data-table responsive-cards">
          <thead><tr><th>Name</th><th>Relationship</th><th>Phone</th><th>Email</th><th>Primary</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($guardians as $g): ?>
            <tr>
              <td data-label="Name"><?= e($g['full_name']) ?></td>
              <td data-label="Relationship"><?= e($g['relationship']) ?></td>
              <td data-label="Phone"><?= e($g['phone'] ?: '—') ?></td>
              <td data-label="Email"><?= e($g['email'] ?: '—') ?></td>
              <td data-label="Primary"><?= !empty($g['is_primary']) ? '<span class="badge badge-success">Primary</span>' : '—' ?></td>
              <td style="white-space:nowrap;">
                <a class="card-link" href="<?= url('/admin/calendar/guardians.php') ?>?student_id=<?= $studentId ?>&edit=<?= (int) $g['id'] ?>">Edit</a>
                <form method="post" style="display:inline;" onsubmit="return confirm('Remove this guardian contact?');">
                  <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
                  <button type="submit" class="card-link" style="background:none;border:none;padding:0;font:inherit;cursor:pointer;">Remove</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="form-note">No guardian contacts recorded for this student yet.</p>
    <?php endif; ?>

    <h4><?= (int) $form['id'] > 0 ? 'Edit guardian' : 'Add a guardian' ?></h4>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
      <input type="hidden" name="student_id" value="<?= $studentId ?>">
      <div class="form-row">
        <div class="form-group"><label for="g-name">Full name</label><input id="g-name" name="full_name" type="text" maxlength="120" value="<?= e($form['full_name']) ?>" required></div>
        <div class="form-group"><label for="g-rel">Relationship</label><input id="g-rel" name="relationship" type="text" maxlength="40" value="<?= e($form['relationship']) ?>" placeholder="Mother, Father, Guardian"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label for="g-phone">Phone</label><input id="g-phone" name="phone" type="tel" maxlength="30" value="<?= e($form['phone'] ?? '') ?>"></div>
        <div class="form-group"><label for="g-email">Email (required for parent activation)</label><input id="g-email" name="email" type="email" maxlength="150" value="<?= e($form['email'] ?? '') ?>"></div>
      </div>
      <div class="form-group"><label style="display:flex;gap:8px;align-items:center;"><input type="checkbox" name="is_primary" value="1" <?= !empty($form['is_primary']) ? 'checked' : '' ?>> Primary contact for this student</label></div>
      <button type="submit" class="btn btn-primary"><?= (int) $form['id'] > 0 ? 'Save Guardian' : 'Add Guardian' ?></button>
      <?php if ((int) $form['id'] > 0): ?><a class="btn btn-ghost" href="<?= url('/admin/calendar/guardians.php') ?>?student_id=<?= $studentId ?>">Cancel</a><?php endif; ?>
    </form>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
