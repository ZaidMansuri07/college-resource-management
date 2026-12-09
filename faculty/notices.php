<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('faculty');
$f = current_faculty();
$fid = (int)($f['id'] ?? 0);
$classes = q("SELECT DISTINCT sem.id, CONCAT(c.name, ' - ', sem.name) AS label FROM faculty_subjects fs JOIN subjects s ON s.id = fs.subject_id JOIN semesters sem ON sem.id = s.semester_id JOIN courses c ON c.id = sem.course_id WHERE fs.faculty_id = ? ORDER BY label", [$fid]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['do'] ?? '') === 'delete') {
        $pdo->prepare("DELETE FROM notices WHERE id = ? AND author_id = ?")->execute([(int)($_POST['id'] ?? 0), current_user()['id']]);
        flash('success', 'Notice deleted.');
    } else {
        $title = trim($_POST['title'] ?? ''); $body = trim($_POST['body'] ?? ''); $sem = (int)($_POST['semester_id'] ?? 0);
        $mine = array_map('intval', array_column($classes, 'id'));
        if ($title === '' || $body === '') {
            flash('error', 'Title and message are required.');
        } elseif (!in_array($sem, $mine, true)) {
            flash('error', 'Choose one of your classes.');
        } else {
            $pdo->prepare("INSERT INTO notices (author_id, title, body, audience, semester_id) VALUES (?, ?, ?, 'class', ?)")->execute([current_user()['id'], $title, $body, $sem]);
            log_activity('notice', 'Posted: ' . $title);
            flash('success', 'Notice posted to the class.');
        }
    }
    redirect('notices.php');
}
$pageTitle = 'Notices';
include __DIR__ . '/../includes/header.php';
?>
<div class="card"><div class="card-head"><h2>Post a notice to your class</h2></div>
<?php if (!$classes): ?><p class="empty">You can post notices once subjects are assigned to you.</p><?php else: ?>
<form method="post" class="form-grid"><?= csrf_field() ?>
  <label>Title<input type="text" name="title" maxlength="160" required></label>
  <label>Class<select name="semester_id" required><option value="">Select…</option>
    <?php foreach ($classes as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['label']) ?></option><?php endforeach; ?></select></label>
  <label style="grid-column:1/-1">Message<textarea name="body" rows="3" required></textarea></label>
  <div class="form-actions"><button class="btn btn-primary" type="submit">Post notice</button></div>
</form><?php endif; ?></div>
<?php render_notice_cards(visible_notices(50), true);
include __DIR__ . '/../includes/footer.php'; ?>
