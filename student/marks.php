<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('student');
$pageTitle = 'My marks';
include __DIR__ . '/../includes/header.php';
$s = current_student();
$rows = $s ? q("SELECT sb.code, sb.name, m.exam_name, m.marks, m.max_marks FROM marks m JOIN subjects sb ON sb.id = m.subject_id WHERE m.student_id = ? ORDER BY sb.code, m.exam_name", [(int)$s['id']]) : [];
$avg = $s ? q("SELECT sb.code AS label, ROUND(AVG(m.marks * 100 / m.max_marks), 1) AS pct FROM marks m JOIN subjects sb ON sb.id = m.subject_id WHERE m.student_id = ? GROUP BY sb.id, sb.code ORDER BY sb.code", [(int)$s['id']]) : [];
?>
<div class="card"><div class="card-head"><h2>Average by subject</h2></div>
<?php if (!$avg): ?><p class="empty">No marks have been entered for you yet.</p><?php else: chart_bars(array_map(fn($r) => [$r['label'], $r['pct']], $avg), '%', 100); endif; ?></div>
<div class="card"><div class="card-head"><h2>All marks</h2></div><div class="table-wrap"><table class="table">
<thead><tr><th>Subject</th><th>Exam</th><th>Marks</th><th>Percentage</th></tr></thead><tbody>
<?php if (!$rows): ?><tr><td colspan="4" class="empty">Nothing to show.</td></tr><?php endif; ?>
<?php foreach ($rows as $r): $v = pct($r['marks'], $r['max_marks']); ?>
  <tr><td><?= e($r['code']) ?> · <?= e($r['name']) ?></td><td><?= e($r['exam_name']) ?></td><td><strong><?= e($r['marks'] + 0) ?></strong> / <?= e($r['max_marks'] + 0) ?></td><td style="min-width:150px"><span class="pct"><?= $v ?>%</span><?= bar($v) ?></td></tr>
<?php endforeach; ?></tbody></table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
