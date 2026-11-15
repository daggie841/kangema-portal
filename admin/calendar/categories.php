<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/calendar.php';
require_role(['academic_manager']);

$pageTitle = 'Calendar Categories';
$activeSidebar = 'calCategories';
$errors = [];
$ok = '';

function cal_category_unique_slug(string $base, int $ignoreId = 0): string {
    $slug = slugify($base);
    if ($slug === '') {
        $slug = 'category';
    }
    $candidate = $slug;
    $n = 2;
    while (true) {
        try {
            $row = db_query('SELECT id FROM calendar_event_categories WHERE slug = ? AND id <> ? LIMIT 1', [$candidate, $ignoreId])->fetch();
        } catch (Throwable $e) {
            return $candidate;
        }
        if (!$row) {
            return $candidate;
        }
        $candidate = $slug . '-' . $n;
        $n++;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $name = trim((string) ($_POST['name'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $color = strtolower(trim((string) ($_POST['color'] ?? '#0b4a3a')));
            $notify = isset($_POST['notify_parents']) ? 1 : 0;
            $sort = (int) ($_POST['sort_order'] ?? 100);
            $active = isset($_POST['is_active']) ? 1 : 0;

            if ($name === '') {
                $errors[] = 'Give the category a name.';
            }
            if (mb_strlen($name) > 100) {
                $errors[] = 'Category names cannot be longer than 100 characters.';
            }
            if (!preg_match('/^#[0-9a-f]{6}$/', $color)) {
                $errors[] = 'Choose a valid colour (for example #0b4a3a).';
            }
            if ($sort < 0 || $sort > 9999) {
                $sort = 100;
            }

            if (!$errors) {
                $slug = cal_category_unique_slug($name, $id);
                if ($id > 0) {
                    db_query(
                        'UPDATE calendar_event_categories SET name = ?, slug = ?, description = ?, color = ?, notify_parents = ?, sort_order = ?, is_active = ? WHERE id = ?',
                        [$name, $slug, $description !== '' ? mb_substr($description, 0, 255) : null, $color, $notify, $sort, $active, $id]
                    );
                    audit('update', 'calendar_category', $id, 'Updated calendar category ' . $name);
                } else {
                    db_query(
                        'INSERT INTO calendar_event_categories (name, slug, description, color, notify_parents, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)',
                        [$name, $slug, $description !== '' ? mb_substr($description, 0, 255) : null, $color, $notify, $sort, $active]
                    );
                    $id = (int) db()->lastInsertId();
                    audit('create', 'calendar_category', $id, 'Created calendar category ' . $name);
                }
                flash_set('success', 'Category saved.');
                redirect('/admin/calendar/categories.php');
            }
        }
    } catch (Throwable $e) {
        khs_log('calendar', 'Category save failed: ' . $e->getMessage());
        $errors[] = 'Could not save that category. The error has been logged.';
    }
}

$editId = (int) ($_GET['edit'] ?? 0);
$form = ['id' => 0, 'name' => '', 'description' => '', 'color' => '#0b4a3a', 'notify_parents' => 1, 'sort_order' => 100, 'is_active' => 1];
foreach (cal_categories(false) as $c) {
    if ((int) $c['id'] === $editId) {
        $form = $c;
        break;
    }
}

$categories = cal_categories(false);
require __DIR__ . '/../../includes/admin_header.php';
?>
<?= khs_alerts($errors) ?>

<div class="panel">
  <div class="panel-head">
    <h3>Activity Categories</h3>
    <a href="<?= url('/admin/calendar/index.php') ?>" class="card-link">&larr; Calendar overview</a>
  </div>
  <p class="form-note">Categories colour-code the calendar. A category can add parent notifications only when the activity also has notifications enabled.</p>
  <div class="table-wrap">
    <table class="data-table responsive-cards">
      <thead><tr><th>Colour</th><th>Name</th><th>Parent emails</th><th>Order</th><th>Status</th><th>Activities</th><th></th></tr></thead>
      <tbody>
      <?php
      $counts = [];
      try {
          foreach (db_query('SELECT category_id, COUNT(*) AS c FROM calendar_events GROUP BY category_id') as $r) {
              $counts[(int) $r['category_id']] = (int) $r['c'];
          }
      } catch (Throwable $e) {
          khs_log('calendar', 'Category counts failed: ' . $e->getMessage());
      }
      ?>
      <?php foreach ($categories as $c): ?>
        <tr>
          <td data-label="Colour"><span class="cal-swatch" style="background:<?= e($c['color']) ?>;"></span></td>
          <td data-label="Name"><strong><?= e($c['name']) ?></strong><?php if (!empty($c['description'])): ?><div class="form-note" style="margin:2px 0 0;"><?= e($c['description']) ?></div><?php endif; ?></td>
          <td data-label="Parent emails"><?= !empty($c['notify_parents']) ? '<span class="badge badge-success">Yes</span>' : '<span class="badge badge-neutral">No</span>' ?></td>
          <td data-label="Order"><?= (int) $c['sort_order'] ?></td>
          <td data-label="Status"><?= !empty($c['is_active']) ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-neutral">Hidden</span>' ?></td>
          <td data-label="Activities"><?= (int) ($counts[(int) $c['id']] ?? 0) ?></td>
          <td><a class="card-link" href="<?= url('/admin/calendar/categories.php') ?>?edit=<?= (int) $c['id'] ?>#edit-category">Edit</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$categories): ?><tr><td colspan="7">No categories yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="panel" id="edit-category" style="margin-top:20px;scroll-margin-top:80px;">
  <div class="panel-head">
    <h3><?= (int) $form['id'] > 0 ? 'Edit Category' : 'Add a Category' ?></h3>
    <?php if ((int) $form['id'] > 0): ?><a class="card-link" href="<?= url('/admin/calendar/categories.php') ?>">Cancel edit</a><?php endif; ?>
  </div>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
    <div class="form-row">
      <div class="form-group"><label for="c-name">Name</label><input id="c-name" name="name" type="text" maxlength="100" value="<?= e($form['name']) ?>" required></div>
      <div class="form-group"><label for="c-description">Description (optional)</label><input id="c-description" name="description" type="text" maxlength="255" value="<?= e($form['description'] ?? '') ?>"></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label for="c-color">Colour</label><input id="c-color" name="color" type="color" value="<?= e($form['color']) ?>" style="height:42px;padding:4px;"></div>
      <div class="form-group"><label for="c-sort">Sort order</label><input id="c-sort" name="sort_order" type="number" min="0" max="9999" value="<?= (int) $form['sort_order'] ?>"></div>
    </div>
    <div class="form-group" style="display:flex;gap:22px;flex-wrap:wrap;">
      <label style="display:flex;gap:8px;align-items:center;margin:0;"><input type="checkbox" name="notify_parents" value="1" <?= !empty($form['notify_parents']) ? 'checked' : '' ?>> Email parents for activities in this category</label>
      <label style="display:flex;gap:8px;align-items:center;margin:0;"><input type="checkbox" name="is_active" value="1" <?= !empty($form['is_active']) ? 'checked' : '' ?>> Show this category in the calendar filters</label>
    </div>
    <button type="submit" class="btn btn-primary"><?= (int) $form['id'] > 0 ? 'Save Category' : 'Add Category' ?></button>
  </form>
</div>
<?php if ($editId > 0): ?>
<script>
  (function () {
    if (window.location.hash !== '#edit-category') {
      window.location.replace(window.location.pathname + window.location.search + '#edit-category');
    }
    function revealForm() {
      var panel = document.getElementById('edit-category');
      if (panel) panel.scrollIntoView({ block: 'start' });
      var name = document.getElementById('c-name');
      if (name) name.focus({ preventScroll: true });
    }
    if (document.readyState === 'complete') {
      revealForm();
    } else {
      window.addEventListener('load', revealForm);
    }
  })();
</script>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
