<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/calendar.php';
require_role(['teacher', 'academic_manager']);

$pageTitle = 'Calendar Activities';
$activeSidebar = 'calEvents';
$isManager = cal_is_manager();

$statuses = cal_statuses();
$filters = [
    'status' => (string) ($_GET['status'] ?? ''),
    'year' => (int) ($_GET['year'] ?? 0),
    'term' => (int) ($_GET['term'] ?? 0),
    'category' => (int) ($_GET['category'] ?? 0),
    'visibility' => (string) ($_GET['visibility'] ?? ''),
    'q' => trim((string) ($_GET['q'] ?? '')),
    'mine' => isset($_GET['mine']) ? 1 : 0,
];
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;

$where = [];
$params = [];
if (!$isManager) {
    $where[] = 'e.created_by = ?';
    $params[] = (int) (current_user()['id'] ?? 0);
} elseif ($filters['mine']) {
    $where[] = 'e.created_by = ?';
    $params[] = (int) (current_user()['id'] ?? 0);
}
if ($filters['status'] !== '' && isset($statuses[$filters['status']])) {
    $where[] = 'e.status = ?';
    $params[] = $filters['status'];
}
if ($filters['year'] > 0) {
    $where[] = 'e.year = ?';
    $params[] = $filters['year'];
}
if ($filters['term'] > 0) {
    $where[] = 'e.term = ?';
    $params[] = $filters['term'];
}
if ($filters['category'] > 0) {
    $where[] = 'e.category_id = ?';
    $params[] = $filters['category'];
}
if (in_array($filters['visibility'], ['public', 'parents'], true)) {
    $where[] = 'e.visibility = ?';
    $params[] = $filters['visibility'];
}
if ($filters['q'] !== '') {
    $where[] = '(e.title LIKE ? OR e.description LIKE ? OR e.venue LIKE ?)';
    $like = '%' . $filters['q'] . '%';
    array_push($params, $like, $like, $like);
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
try {
    $total = (int) db_query('SELECT COUNT(*) AS c FROM calendar_events e' . $whereSql, $params)->fetch()['c'];
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $pages);
    $offset = ($page - 1) * $perPage;
    $events = db_query(
        'SELECT e.*, c.name AS category_name, c.color AS category_color, u.full_name AS creator_name
         FROM calendar_events e
         LEFT JOIN calendar_event_categories c ON c.id = e.category_id
         LEFT JOIN users u ON u.id = e.created_by' . $whereSql .
        ' ORDER BY e.start_date DESC, e.id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset,
        $params
    )->fetchAll();
} catch (Throwable $e) {
    khs_log('calendar', 'Admin event list failed: ' . $e->getMessage());
    $events = [];
    $total = 0;
    $pages = 1;
}

$years = cal_academic_years();
$categories = cal_categories(false);
$termList = cal_terms();
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3><?= $isManager ? 'All Calendar Activities' : 'My Calendar Activities' ?> (<?= $total ?>)</h3>
    <div>
      <a class="btn btn-primary btn-sm" href="<?= url('/admin/calendar/event_edit.php') ?>">+ New Activity</a>
      <?php if ($isManager): ?><a class="btn btn-ghost btn-sm" href="<?= url('/admin/calendar/approvals.php') ?>">Approval Queue</a><?php endif; ?>
    </div>
  </div>

  <form method="get" class="filter-bar" style="flex-wrap:wrap;margin-bottom:14px;">
    <div class="form-group"><label for="f-q">Search</label><input id="f-q" name="q" type="search" value="<?= e($filters['q']) ?>" placeholder="Title, venue…"></div>
    <div class="form-group"><label for="f-status">Status</label>
      <select id="f-status" name="status">
        <option value="">Any status</option>
        <?php foreach ($statuses as $k => $label): ?><option value="<?= e($k) ?>" <?= $filters['status'] === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><label for="f-year">Year</label>
      <select id="f-year" name="year">
        <option value="0">Any</option>
        <?php foreach ($years as $y): ?><option value="<?= (int) $y['year'] ?>" <?= $filters['year'] === (int) $y['year'] ? 'selected' : '' ?>><?= (int) $y['year'] ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><label for="f-term">Term</label>
      <select id="f-term" name="term">
        <option value="0">Any</option>
        <?php foreach ([1, 2, 3] as $t): ?><option value="<?= $t ?>" <?= $filters['term'] === $t ? 'selected' : '' ?>>Term <?= $t ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><label for="f-cat">Category</label>
      <select id="f-cat" name="category">
        <option value="0">Any</option>
        <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $filters['category'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><label for="f-vis">Visibility</label>
      <select id="f-vis" name="visibility">
        <option value="">Any</option>
        <option value="public" <?= $filters['visibility'] === 'public' ? 'selected' : '' ?>>Public</option>
        <option value="parents" <?= $filters['visibility'] === 'parents' ? 'selected' : '' ?>>Parents only</option>
      </select>
    </div>
    <?php if ($isManager): ?>
      <div class="form-group" style="display:flex;align-items:flex-end;"><label style="display:flex;gap:6px;align-items:center;text-transform:none;letter-spacing:0;"><input type="checkbox" name="mine" value="1" <?= $filters['mine'] ? 'checked' : '' ?>> Only mine</label></div>
    <?php endif; ?>
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <a href="<?= url('/admin/calendar/events.php') ?>" class="btn btn-ghost btn-sm">Clear</a>
  </form>

  <div class="table-wrap">
    <table class="data-table responsive-cards">
      <thead><tr><th>Date</th><th>Activity</th><th>Category</th><th>Period</th><th>Visibility</th><th>Status</th><th>Organiser</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($events as $ev): ?>
        <tr>
          <td data-label="Date"><?= e(format_date($ev['start_date'], 'd M Y')) ?><?= !empty($ev['end_date']) && $ev['end_date'] !== $ev['start_date'] ? '<br><span class="form-note">to ' . e(format_date($ev['end_date'], 'd M Y')) . '</span>' : '' ?></td>
          <td data-label="Activity"><a href="<?= url('/admin/calendar/event_view.php') ?>?id=<?= (int) $ev['id'] ?>"><strong><?= e($ev['title']) ?></strong></a><?php if ($ev['venue']): ?><div class="form-note"><?= e($ev['venue']) ?></div><?php endif; ?></td>
          <td data-label="Category"><?php if ($ev['category_name']): ?><span class="badge" style="background:<?= e($ev['category_color'] ?: '#5c6560') ?>;color:#fff;"><?= e($ev['category_name']) ?></span><?php else: ?>—<?php endif; ?></td>
          <td data-label="Period">Term <?= (int) $ev['term'] ?> · <?= (int) $ev['year'] ?></td>
          <td data-label="Visibility"><?= e(cal_visibility_label($ev['visibility'])) ?></td>
          <td data-label="Status"><span class="badge badge-<?= e(cal_status_class($ev['status'])) ?>"><?= e(cal_status_label($ev['status'])) ?></span></td>
          <td data-label="Organiser"><?= e($ev['creator_name'] ?? '—') ?></td>
          <td><a class="card-link" href="<?= url('/admin/calendar/event_view.php') ?>?id=<?= (int) $ev['id'] ?>">Open</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$events): ?><tr><td colspan="8">No activities match those filters.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($pages > 1): ?>
    <?php
      $qs = $_GET;
      $link = static function (int $p) use ($qs): string {
          $qs['page'] = $p;
          return url('/admin/calendar/events.php') . '?' . http_build_query($qs);
      };
    ?>
    <nav class="pagination" aria-label="Pagination" style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap;">
      <?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="<?= e($link($page - 1)) ?>">&larr; Previous</a><?php endif; ?>
      <span class="form-note" style="align-self:center;">Page <?= $page ?> of <?= $pages ?></span>
      <?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= e($link($page + 1)) ?>">Next &rarr;</a><?php endif; ?>
    </nav>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
