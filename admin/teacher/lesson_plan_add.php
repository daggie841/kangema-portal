<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['teacher']);

$pageTitle = 'New Lesson Plan';
$activeSidebar = 'teacherLessonPlans';
$errors = [];
$values = ['title' => '', 'subject' => '', 'topic' => '', 'class_label' => '', 'lesson_date' => '', 'duration_min' => ''];

try {
    $subjects = db_query('SELECT DISTINCT subject FROM assignments ORDER BY subject')->fetchAll();
} catch (Throwable $e) {
    $subjects = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach ($values as $k => $_) { $values[$k] = clean($_POST[$k] ?? ''); }
    $content = sanitize_rich_html((string) ($_POST['lesson_content'] ?? ''));
    $isPublished = isset($_POST['is_published']) ? 1 : 0;

    if ($values['title'] === '') { $errors[] = 'A lesson plan title is required.'; }
    if ($values['subject'] === '') { $errors[] = 'The subject is required.'; }
    if ($values['lesson_date'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $values['lesson_date'])) {
        $errors[] = 'The lesson date is not valid.';
    }
    if ($values['duration_min'] !== '' && ((int) $values['duration_min'] < 1 || (int) $values['duration_min'] > 1200)) {
        $errors[] = 'Duration must be between 1 and 1200 minutes.';
    }
    if ($content === '') {
        $errors[] = 'Write the lesson plan content before saving.';
    }

    if (!$errors) {
        try {
            db_query(
                'INSERT INTO lesson_plans (teacher_id, title, subject, topic, class_label, lesson_date, duration_min, content, is_published) VALUES (?,?,?,?,?,?,?,?,?)',
                [
                    (int) current_user()['id'],
                    $values['title'],
                    $values['subject'],
                    $values['topic'] ?: null,
                    $values['class_label'] ?: null,
                    $values['lesson_date'] ?: null,
                    $values['duration_min'] !== '' ? (int) $values['duration_min'] : null,
                    $content,
                    $isPublished,
                ]
            );
            $newId = (int) db()->lastInsertId();
            audit('create', 'lesson_plans', $newId, "Lesson plan: {$values['subject']} — {$values['title']}");
            flash_set('success', $isPublished
                ? "Lesson plan \"{$values['title']}\" saved and published."
                : "Lesson plan \"{$values['title']}\" saved as a draft.");
            redirect('/admin/teacher/lesson_plans.php');
        } catch (Throwable $e) {
            khs_log('database', 'Lesson plan insert failed: ' . $e->getMessage());
            $errors[] = 'Could not save the lesson plan. The error has been logged.';
        }
    }
}

$editorHtml = $values['title'] !== '' ? '' : '';
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>Create Lesson Plan</h3>
    <a href="<?= url('/admin/teacher/lesson_plans.php') ?>" class="card-link">&larr; My lesson plans</a>
  </div>

  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>

  <form method="post" style="max-width:860px;">
    <?= csrf_field() ?>
    <div class="form-group"><label for="lp-title">Plan Title</label><input id="lp-title" name="title" type="text" maxlength="200" required value="<?= e($values['title']) ?>" placeholder="e.g. Quadratic Equations — Lesson 1"></div>
    <div class="form-row">
      <div class="form-group">
        <label for="lp-subject">Subject</label>
        <input id="lp-subject" name="subject" type="text" maxlength="100" list="lp-subject-list" required value="<?= e($values['subject']) ?>">
        <datalist id="lp-subject-list">
          <?php foreach ($subjects as $s): ?><option value="<?= e($s['subject']) ?>"><?php endforeach; ?>
        </datalist>
      </div>
      <div class="form-group"><label for="lp-topic">Topic</label><input id="lp-topic" name="topic" type="text" maxlength="200" value="<?= e($values['topic']) ?>"></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label for="lp-class">Class / Stream</label><input id="lp-class" name="class_label" type="text" maxlength="80" value="<?= e($values['class_label']) ?>" placeholder="e.g. Form 2 East"></div>
      <div class="form-group"><label for="lp-date">Lesson Date</label><input id="lp-date" name="lesson_date" type="date" value="<?= e($values['lesson_date']) ?>"></div>
      <div class="form-group"><label for="lp-length">Duration (minutes)</label><input id="lp-length" name="duration_min" type="number" min="1" max="1200" value="<?= e($values['duration_min']) ?>" placeholder="e.g. 40"></div>
    </div>

    <div class="form-group">
      <label>Lesson Content</label>
      <div class="rte-wrap">
        <div class="rte-toolbar">
          <ul>
            <li><button type="button" class="rte-btn rte-label" data-cmd="bold" title="Bold"><b>B</b></button></li>
            <li><button type="button" class="rte-btn rte-label" data-cmd="italic" title="Italic"><i>I</i></button></li>
            <li><button type="button" class="rte-btn rte-label" data-cmd="underline" title="Underline"><u>U</u></button></li>
            <li><button type="button" class="rte-btn rte-label" data-cmd="strikeThrough" title="Strikethrough"><s>S</s></button></li>
            <li class="rte-sep"></li>
            <li><select class="rte-select" data-cmd="fontSize" title="Font size">
              <option value="">Size</option>
              <option value="1">Small</option>
              <option value="2">Smaller</option>
              <option value="3" selected>Normal</option>
              <option value="4">Larger</option>
              <option value="5">Large</option>
              <option value="6">X-Large</option>
              <option value="7">Huge</option>
            </select></li>
            <li><select class="rte-select" data-cmd="fontName" title="Font family">
              <option value="">Font</option>
              <option value="Georgia, 'Times New Roman', serif">Serif</option>
              <option value="'Source Sans 3', Segoe UI, Arial, sans-serif">Sans-serif</option>
              <option value="Courier New, monospace">Monospace</option>
            </select></li>
            <li class="rte-sep"></li>
            <li><button type="button" class="rte-btn rte-label" data-cmd="h1" title="Heading 1">H1</button></li>
            <li><button type="button" class="rte-btn rte-label" data-cmd="h2" title="Heading 2">H2</button></li>
            <li><button type="button" class="rte-btn rte-label" data-cmd="h3" title="Heading 3">H3</button></li>
            <li><button type="button" class="rte-btn rte-label" data-cmd="formatBlock" data-value="blockquote" title="Quote">&ldquo;&rdquo;</button></li>
            <li><button type="button" class="rte-btn rte-label" data-cmd="formatBlock" data-value="pre" title="Code block">&lt;/&gt;</button></li>
            <li class="rte-sep"></li>
            <li><button type="button" class="rte-btn" data-cmd="insertUnorderedList" title="Bulleted list">• List</button></li>
            <li><button type="button" class="rte-btn" data-cmd="insertOrderedList" title="Numbered list">1. List</button></li>
            <li class="rte-sep"></li>
            <li>
              <select class="rte-select" data-cmd="foreColor" title="Text colour">
                <option value="">Colour</option>
                <option value="#0b4a3a">Green</option>
                <option value="#c9972c">Gold</option>
                <option value="#dc2626">Red</option>
                <option value="#1d4ed8">Blue</option>
                <option value="#111827">Black</option>
              </select>
            </li>
            <li><button type="button" class="rte-btn" data-cmd="createLink" title="Insert link">🔗 Link</button></li>
            <li><button type="button" class="rte-btn" data-cmd="removeFormat" title="Remove formatting">∅</button></li>
            <li class="rte-sep"></li>
            <li><button type="button" class="rte-btn" data-cmd="undo" title="Undo">↶</button></li>
            <li><button type="button" class="rte-btn" data-cmd="redo" title="Redo">↷</button></li>
          </ul>
        </div>
        <div id="lpEditor" class="rte-editor" contenteditable="true" data-placeholder="Learning objectives, teaching activities, learner tasks, assessment, homework..."></div>
        <textarea id="lpContent" name="lesson_content" style="display:none;"></textarea>
        <span class="rte-counter" data-rte-counter>0 words</span>
      </div>
      <p class="form-note">Format your lesson plan with bold, italics, headings, lists and colours. Everything auto-saves into the form on submit.</p>
    </div>

    <div class="form-group">
      <label style="display:flex;align-items:center;gap:8px;font-weight:400;color:var(--color-text-muted);">
        <input type="checkbox" name="is_published" style="width:auto;" checked> Publish (visible to other teachers)
      </label>
    </div>
    <button type="submit" class="btn btn-primary">Save Lesson Plan</button>
  </form>
</div>
<script src="<?= url('/assets/js/editor.js') ?>"></script>
<script>document.addEventListener('DOMContentLoaded', function(){ KHSEditor.init('lpEditor','lpContent'); });</script>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>