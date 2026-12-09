<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('student');
$pageTitle = 'Notes';
include __DIR__ . '/../includes/header.php';
$s = current_student();
$notes = q("SELECT n.*, CONCAT(sb.code, ' - ', sb.name) AS subject, u.name AS faculty
    FROM notes n JOIN subjects sb ON sb.id = n.subject_id JOIN faculty f ON f.id = n.faculty_id JOIN users u ON u.id = f.user_id
    WHERE sb.semester_id = ? ORDER BY n.created_at DESC", [(int)$s['semester_id']]);
?>
<div class="notes">
<?php if (!$notes): ?><p class="empty">No notes have been shared for your class yet.</p><?php endif; ?>
<?php foreach ($notes as $n): ?>
  <article class="note"><h3><?= e($n['title']) ?></h3>
    <span class="muted"><?= e($n['subject']) ?> · <?= e($n['faculty']) ?> · <?= e(date('d M Y', strtotime($n['created_at']))) ?></span>
    <p><?= e($n['description']) ?></p>
    <a class="btn btn-sm" href="<?= url('uploads/notes/' . $n['file_name']) ?>" download="<?= e($n['original_name']) ?>">Download</a>
  </article>
<?php endforeach; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
