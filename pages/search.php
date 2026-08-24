<?php
require_once __DIR__ . '/../config/bootstrap.php';
$q = trim($_GET['q'] ?? '');
$pageTitle = $q !== '' ? "Search results for \"{$q}\"" : 'Search';
$pageDescription = 'Search news, events, facilities, documents and more across the ' . setting('school_name') . ' website.';
$activeNav = '';
$like = "%$q%";
$results = [];

// Every section only surfaces content that is already approved for
// publication; each query is capped so one section can't flood the page.
if ($q !== '' && mb_strlen($q) >= 2) {
    try {
        $results['news'] = db_query(
            "SELECT title, slug, content AS body, published_at AS sort_date FROM news
             WHERE status = 'published' AND (title LIKE ? OR content LIKE ? OR seo_description LIKE ?)
             ORDER BY published_at DESC LIMIT 8",
            [$like, $like, $like]
        )->fetchAll();

        $results['events'] = db_query(
            "SELECT name AS title, description AS body, event_date AS sort_date FROM events
             WHERE name LIKE ? OR description LIKE ?
             ORDER BY event_date DESC LIMIT 6",
            [$like, $like]
        )->fetchAll();

        $results['facilities'] = db_query(
            "SELECT name AS title, description AS body, date_added AS sort_date FROM facilities
             WHERE name LIKE ? OR description LIKE ? LIMIT 6",
            [$like, $like]
        )->fetchAll();

        $results['documents'] = db_query(
            "SELECT title, description AS body, COALESCE(published_at, uploaded_at) AS sort_date FROM documents
             WHERE status = 'published' AND access_level = 'public'
               AND (expiry_date IS NULL OR expiry_date >= CURDATE())
               AND (title LIKE ? OR description LIKE ?)
             ORDER BY COALESCE(published_at, uploaded_at) DESC LIMIT 6",
            [$like, $like]
        )->fetchAll();

        $results['achievements'] = db_query(
            "SELECT title, description AS body, created_at AS sort_date FROM achievements
             WHERE title LIKE ? OR description LIKE ? ORDER BY year DESC LIMIT 6",
            [$like, $like]
        )->fetchAll();

        $results['alumni'] = db_query(
            "SELECT full_name AS title, story AS body, created_at AS sort_date FROM alumni
             WHERE is_public = 1 AND (full_name LIKE ? OR story LIKE ?) LIMIT 6",
            [$like, $like]
        )->fetchAll();
    } catch (Throwable $e) {
        khs_log('app', 'Search query failed: ' . $e->getMessage());
    }
}

/** Trim a body to a snippet around the first match (plain text; caller escapes). */
function search_snippet(string $text, string $q): string {
    $text = trim(preg_replace('/\s+/', ' ', strip_tags($text)) ?? '');
    if (mb_stripos($text, $q) !== false) {
        $pos = max(0, mb_stripos($text, $q) - 60);
        return ($pos > 0 ? "\u{2026}" : '') . mb_substr($text, $pos, 180) . "\u{2026}";
    }
    return mb_substr($text, 0, 160) . (mb_strlen($text) > 160 ? "\u{2026}" : '');
}

$sectionMeta = [
    'news' => ['News Articles', '/pages/news.php', 'article'],
    'events' => ['Events', '/pages/events.php', 'event'],
    'facilities' => ['Facilities', '/pages/facilities.php', 'facility'],
    'documents' => ['Documents', '/pages/documents.php', 'document'],
    'achievements' => ['Achievements', '/pages/academics.php', 'achievement'],
    'alumni' => ['Alumni Stories', '/pages/alumni.php', 'profile'],
];
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / Search</p>
    <h1>Search</h1>
  </div>
</section>

<section class="section">
  <div class="container" style="max-width:820px;">
    <form method="get" class="form-row" style="margin-bottom:30px;">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search the school website..." style="flex:1;" required minlength="2">
      <button type="submit" class="btn btn-primary">Search</button>
    </form>

    <?php if ($q === ''): ?>
      <p class="form-note">Enter at least two characters to search across news, events, facilities, documents, achievements and alumni stories.</p>
    <?php elseif (!$results || !array_filter($results)): ?>
      <div class="card"><div class="card-body">
        <h3>No results for &ldquo;<?= e($q) ?>&rdquo;</h3>
        <p>Try different keywords, or <a href="<?= url('/pages/contact.php') ?>">contact the school office</a> directly.</p>
      </div></div>
    <?php else: ?>
      <?php $totalFound = array_sum(array_map('count', array_filter($results))); ?>
      <p class="form-note"><?= (int) $totalFound ?> result<?= $totalFound === 1 ? '' : 's' ?> for &ldquo;<strong><?= e($q) ?></strong>&rdquo;</p>
      <?php foreach ($results as $key => $items): if (!$items) continue; [$label, , ] = $sectionMeta[$key]; ?>
        <h2 style="margin:28px 0 12px;font-size:1.2rem;"><?= e($label) ?></h2>
        <?php foreach ($items as $item): ?>
          <div class="panel" style="padding:18px 22px;margin-bottom:14px;">
            <h3 style="font-size:1rem;margin-bottom:4px;"><?= e($item['title']) ?></h3>
            <?php if (!empty($item['body'])): ?><p style="font-size:0.9rem;color:var(--color-text-muted);margin-bottom:6px;"><?= e(search_snippet((string) $item['body'], $q)) ?></p><?php endif; ?>
            <?php if (!empty($item['sort_date'])): ?><small style="color:var(--color-text-muted);"><?= e(format_date((string) $item['sort_date'])) ?></small><?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php endforeach; ?>
      <p class="form-note">Looking for something specific? The <a href="<?= url('/pages/documents.php') ?>">document centre</a> and <a href="<?= url('/pages/contact.php') ?>">contact page</a> may help.</p>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
