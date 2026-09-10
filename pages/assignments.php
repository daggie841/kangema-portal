<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'Assignments';
$pageDescription = 'Download assignments uploaded by teachers at ' . setting('school_name') . '. Search by year, term and subject.';
$activeNav = 'assignments';

$currentYear = (int) date('Y');
$searchYear = (int) ($_GET['year'] ?? $currentYear);
$searchTerm = (int) ($_GET['term'] ?? 0); // 0 = all terms
$searchSubject = trim($_GET['subject'] ?? '');

try {
    $yearOptionsRows = db_query('SELECT DISTINCT year FROM assignments WHERE status = \'published\' ORDER BY year DESC')->fetchAll();
    $subjectOptions = db_query('SELECT DISTINCT subject FROM assignments WHERE status = \'published\' ORDER BY subject')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Assignments filter query failed: ' . $e->getMessage());
    $yearOptionsRows = $subjectOptions = [];
}

if ($searchYear < 2000 || $searchYear > $currentYear + 1) { $searchYear = $currentYear; }
if (!in_array($searchTerm, [0, 1, 2, 3], true)) { $searchTerm = 0; }

$yearOptions = [];
foreach ($yearOptionsRows as $y) { $yearOptions[] = (int) $y['year']; }
rsort($yearOptions);
if (!in_array($searchYear, $yearOptions, true)) { $yearOptions[] = $searchYear; }
sort($yearOptions);

$sql = "SELECT title, subject, year, term, description, file_path, COALESCE(published_at, created_at) AS pub_at
        FROM assignments WHERE status = 'published' AND year = ?";
$params = [$searchYear];
if ($searchTerm > 0) { $sql .= ' AND term = ?'; $params[] = $searchTerm; }
if ($searchSubject !== '') { $sql .= ' AND subject = ?'; $params[] = $searchSubject; }
$sql .= ' ORDER BY term, subject, COALESCE(published_at, created_at) DESC';

try {
    $assignments = db_query($sql, $params)->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Assignments page query failed: ' . $e->getMessage());
    $assignments = [];
}

$termLabel = [1 => 'Term 1', 2 => 'Term 2', 3 => 'Term 3'];
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / Academics / Assignments</p>
    <h1>Assignments</h1>
    <p>Download assignment papers and instructions uploaded by your teachers. Pick a year, term and subject below.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head"><span class="eyebrow">Student downloads</span><h2>Search assignments</h2></div>

    <form method="get" class="fees-search" action="<?= url('/pages/assignments.php') ?>">
      <div class="form-group">
        <label for="year">Year</label>
        <select id="year" name="year">
          <?php foreach ($yearOptions as $y): ?><option value="<?= $y ?>" <?= $y === $searchYear ? 'selected' : '' ?>><?= $y ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="term">Term</label>
        <select id="term" name="term">
          <option value="0" <?= $searchTerm === 0 ? 'selected' : '' ?>>All Terms</option>
          <?php foreach ([1, 2, 3] as $t): ?><option value="<?= $t ?>" <?= $searchTerm === $t ? 'selected' : '' ?>>Term <?= $t ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="subject">Subject</label>
        <select id="subject" name="subject">
          <option value="" <?= $searchSubject === '' ? 'selected' : '' ?>>All Subjects</option>
          <?php foreach ($subjectOptions as $s): ?><option value="<?= e($s['subject']) ?>" <?= $searchSubject === $s['subject'] ? 'selected' : '' ?>><?= e($s['subject']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-primary">Search</button>
    </form>

    <?php if ($assignments): ?>
      <p class="form-note" style="margin-top:14px;">Showing <strong><?= count($assignments) ?></strong> assignment<?= count($assignments) === 1 ? '' : 's' ?> for <strong><?= $searchYear ?></strong><?= $searchTerm > 0 ? ' — ' . e($termLabel[$searchTerm]) : ' (all terms)' ?><?= $searchSubject !== '' ? ' — ' . e($searchSubject) : '' ?>:</p>
      <div class="table-wrap" style="margin-top:14px;">
        <table class="data-table keep-table">
          <thead><tr><th>Subject</th><th>Assignment</th><th>Term</th><th>Download</th></tr></thead>
          <tbody>
          <?php foreach ($assignments as $a): ?>
            <tr>
              <td data-label="Subject"><strong><?= e($a['subject']) ?></strong></td>
              <td data-label="Assignment"><?= e($a['title']) ?><?= $a['description'] ? '<br><small style="color:var(--color-text-muted);">' . e($a['description']) . '</small>' : '' ?></td>
              <td data-label="Term"><?= e($termLabel[(int) $a['term']] ?? ('Term ' . $a['term'])) ?></td>
              <td data-label="Download">
                <?php $label = trim($a['subject'] . ' ' . $a['title'] . ' ' . $termLabel[(int) $a['term']] . ' ' . (int) $a['year']); ?>
                <a href="<?= e(upload_url($a['file_path'])) ?>" target="_blank" rel="noopener" class="card-link" download="<?= e(download_filename($label, $a['file_path'])) ?>">Download PDF &darr;</a>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="form-note">No assignments published for this selection yet. Try another year, term or subject.</p>
    <?php endif; ?>
  </div>
</section>

<section class="section section-alt" id="assignment-message">
  <div class="container">
    <div class="panel assignment-message">
      <span class="eyebrow">A word to our learners</span>
      <h2 style="font-size:1.5rem;margin:6px 0 14px;">Assignments are stepping stones, not punishment</h2>
      <p>Dear student, whenever you download an assignment, remember this: your teachers do not give you work to punish you. Every assignment is a <strong>bridge between what you learned today and what you will master tomorrow</strong>. Think of the mathematician who solves problems again and again so numbers finally obey her; the footballer who drills the same pass until it feels effortless; the chef who repeats a recipe until it wins him praise. Practice is what turns a struggle into strength.</p>
      <p>The school day is only a small window — assignments give you a <strong>quiet room where your mind stretches</strong>, without loud competition, without fear of being wrong. You are allowed to be stuck. Being stuck is the first step to getting unstuck. A few honest attempts at a hard problem will teach you more than a whole day of easy ones.</p>
      <p>So do not see the paper as a sentence. See it as a <strong>training ground</strong> where you sharpen the skills that will carry you through KCSE, through college and through life. The one who does today's work calmly is the one who walks into tomorrow's examination room with a smile.</p>
      <blockquote class="assignment-quote">&ldquo;The roots of education are bitter, but the fruit is sweet.&rdquo;<cite>— Aristotle</cite></blockquote>
      <blockquote class="assignment-quote">&ldquo;I am not discouraged, because every wrong attempt discarded is another step forward.&rdquo;<cite>— Thomas Edison</cite></blockquote>
      <p class="form-note" style="margin-top:6px;"><strong>Example:</strong> A Form Two student who struggled with quadratic expressions completed every assignment from Term One to Term Three, checking each correction. By the end-of-year exam she had stopped fearing the topic and was helping her classmates. Her secret? She treated each assignment not as a chore to finish, but as a chance to <em>become</em>.</p>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>