<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'academic_manager', 'content_manager']);

require_once __DIR__ . '/../../email/newsletter.php';

$pageTitle = 'Achievements';
$activeSidebar = 'academics';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $title = clean($_POST['title'] ?? '');
        $description = clean($_POST['description'] ?? '');
        $year = $_POST['year'] !== '' ? (int) $_POST['year'] : null;
        $category = clean($_POST['category'] ?? '');

        if ($title === '') {
            $errors[] = 'Please provide a title for the achievement.';
        } else {
            try {
                db_query('INSERT INTO achievements (title, description, year, category) VALUES (?,?,?,?)',
                    [$title, $description ?: null, $year, $category ?: null]);
                audit('create', 'achievements', (int) db()->lastInsertId(), $title);
                nl_notify("School achievement: {$title}", "Kangema High School announced a new achievement:\n\n{$title}\n\n" . ($description ?: '') . "\n\nCelebrate our learners' success on the homepage.");
                flash_set('success', 'Achievement added.');
                redirect('/admin/academics/achievements.php');
            } catch (Throwable $e) {
                khs_log('database', 'Achievement insert failed: ' . $e->getMessage());
                $errors[] = 'Could not save the achievement. The error has been logged.';
            }
        }
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        try {
            $a = db_query('SELECT title FROM achievements WHERE id = ?', [$id])->fetch();
            db_query('DELETE FROM achievements WHERE id = ?', [$id]);
            audit('delete', 'achievements', $id, $a['title'] ?? '');
            flash_set('success', 'Achievement deleted.');
        } catch (Throwable $e) {
            khs_log('database', 'Achievement delete failed: ' . $e->getMessage());
            flash_set('error', 'Could not delete the achievement. The error has been logged.');
        }
        redirect('/admin/academics/achievements.php');
    }
}

try {
    $achievements = db_query('SELECT * FROM achievements ORDER BY created_at DESC')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Admin achievements list query failed: ' . $e->getMessage());
    $achievements = [];
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel" style="margin-bottom:20px;">
  <div class="panel-head"><h3>Achievements (<?= count($achievements) ?>)</h3></div>
  <?php if ($achievements): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Title</th><th>Category</th><th>Year</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($achievements as $a): ?>
        <tr>
          <td data-label="Title"><?= e($a['title']) ?></td>
          <td data-label="Category"><?= e($a['category'] ?? '—') ?></td>
          <td data-label="Year"><?= e($a['year'] ?? '—') ?></td>
          <td>
            <form method="post" style="display:inline;" onsubmit="return confirm('Delete this achievement?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
              <button type="submit" style="background:none;border:none;padding:0;cursor:pointer;color:var(--color-danger);font-size:0.88rem;font-weight:700;">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?><p class="form-note">No achievements added yet.</p><?php endif; ?>
</div>

<div class="panel">
  <h3 style="font-size:1rem;margin-bottom:12px;">Add Achievement</h3>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" style="max-width:560px;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <div class="form-group"><label for="title">Title</label><input id="title" name="title" type="text" maxlength="100" required placeholder="e.g. Top 3 in County"></div>
    <div class="form-group"><label for="description">Description</label><textarea id="description" name="description" rows="3" maxlength="300"></textarea></div>
    <div class="form-row">
      <div class="form-group"><label for="year">Year (optional)</label><input id="year" name="year" type="number" min="1980" max="2100"></div>
      <div class="form-group"><label for="category">Category (optional)</label><input id="category" name="category" type="text" maxlength="50" placeholder="e.g. academic, sports, stem"></div>
    </div>
    <button type="submit" class="btn btn-primary">Add Achievement</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
