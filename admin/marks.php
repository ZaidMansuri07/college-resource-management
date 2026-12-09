<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$pageTitle = 'Marks';
include __DIR__ . '/../includes/header.php';
$sems = q(SEM_SQL);
$semId = (int)($_GET['semester_id'] ?? 0);
if (!$semId && $sems) $semId = (int)array_values($sems[0])[0];
?>
<form method="get" class="filters"><label>Class
  <select name="semester_id" onchange="this.form.submit()"><?php foreach ($sems as $r): $a = array_values($r); ?><option value="<?= (int)$a[0] ?>" <?= (int)$a[0] === $semId ? 'selected' : '' ?>><?= e($a[1]) ?></option><?php endforeach; ?></select></label></form>
<?php
$avg = q("SELECT CONCAT(s.code, ' ', m.exam_name) AS label, ROUND(AVG(m.marks * 100 / m.max_marks), 1) AS pct FROM marks m JOIN subjects s ON s.id = m.subject_id WHERE s.semester_id = ? GROUP BY s.id, s.code, m.exam_name ORDER BY s.code", [$semId]);
$rows = q("SELECT st.roll_no, u.name, s.code, m.exam_name, m.marks, m.max_marks FROM marks m JOIN students st ON st.id = m.student_id JOIN users u ON u.id = st.user_id JOIN subjects s ON s.id = m.subject_id WHERE s.semester_id = ? ORDER BY st.roll_no, s.code, m.exam_name", [$semId]);
?>
<div class="card"><div class="card-head"><h2>Class average by exam</h2></div>
<?php if (!$avg): ?><p class="empty">No marks entered for this class.</p><?php else: chart_hbars(array_map(fn($r) => [$r['label'], $r['pct']], $avg), '%'); endif; ?></div>
<div class="card"><div class="table-wrap"><table class="table"><thead><tr><th>Roll no.</th><th>Student</th><th>Subject</th><th>Exam</th><th>Marks</th><th>%</th></tr></thead><tbody>
<?php if (!$rows): ?><tr><td colspan="6" class="empty">Nothing to show.</td></tr><?php endif; ?>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['roll_no']) ?></td><td><?= e($r['name']) ?></td><td><?= e($r['code']) ?></td><td><?= e($r['exam_name']) ?></td><td><?= e($r['marks']) ?> / <?= e($r['max_marks']) ?></td><td><?= pct($r['marks'], $r['max_marks']) ?>%</td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
