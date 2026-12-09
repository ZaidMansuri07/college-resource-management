<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('student');
$s = current_student();
$sid = (int)($s['id'] ?? 0);
$subjects = $s ? q("SELECT sb.id, sb.code, sb.name,
        (SELECT fs.faculty_id FROM faculty_subjects fs WHERE fs.subject_id = sb.id ORDER BY fs.id LIMIT 1) AS fid,
        (SELECT u.name FROM faculty_subjects fs JOIN faculty fa ON fa.id = fs.faculty_id JOIN users u ON u.id = fa.user_id WHERE fs.subject_id = sb.id ORDER BY fs.id LIMIT 1) AS fname,
        fb.rating, fb.comment
    FROM subjects sb LEFT JOIN feedback fb ON fb.subject_id = sb.id AND fb.student_id = ?
    WHERE sb.semester_id = ? ORDER BY sb.code", [$sid, (int)$s['semester_id']]) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $s) {
    csrf_check();
    $st = $pdo->prepare("INSERT INTO feedback (student_id, subject_id, faculty_id, rating, comment) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE rating = ?, comment = ?, faculty_id = ?");
    $n = 0;
    foreach ($subjects as $sb) {
        $r = (int)($_POST['rating'][$sb['id']] ?? 0);
        if ($r < 1 || $r > 5 || !$sb['fid']) continue;
        $c = mb_substr(trim((string)($_POST['comment'][$sb['id']] ?? '')), 0, 255);
        $st->execute([$sid, $sb['id'], $sb['fid'], $r, $c, $r, $c, $sb['fid']]);
        $n++;
    }
    flash($n ? 'success' : 'info', $n ? 'Thank you! Your feedback was saved.' : 'Choose a rating for at least one subject.');
    redirect('feedback.php');
}
$pageTitle = 'Feedback';
include __DIR__ . '/../includes/header.php';
?>
<form method="post" class="card"><?= csrf_field() ?>
  <div class="card-head"><h2>Rate your subjects</h2><span class="muted">Your name is not shown to faculty</span></div>
  <div class="table-wrap"><table class="table"><thead><tr><th>Subject</th><th>Faculty</th><th>Rating</th><th>Comment (optional)</th></tr></thead><tbody>
  <?php if (!$subjects): ?><tr><td colspan="4" class="empty">No subjects found for your class.</td></tr><?php endif; ?>
  <?php foreach ($subjects as $sb): ?>
    <tr><td><?= e($sb['code']) ?> · <?= e($sb['name']) ?></td><td><?= e($sb['fname'] ?? 'Not assigned') ?></td>
    <td class="stars"><?php if ($sb['fid']): ?><select name="rating[<?= (int)$sb['id'] ?>]"><option value="0">Rate…</option>
      <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>" <?= (int)$sb['rating'] === $i ? 'selected' : '' ?>><?= $i ?> / 5</option><?php endfor; ?></select><?php else: ?><span class="muted">-</span><?php endif; ?></td>
    <td><?php if ($sb['fid']): ?><input type="text" name="comment[<?= (int)$sb['id'] ?>]" maxlength="255" value="<?= e($sb['comment']) ?>"><?php endif; ?></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <?php if ($subjects): ?><div class="form-actions" style="margin-top:16px"><button class="btn btn-primary" type="submit">Save feedback</button></div><?php endif; ?>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
