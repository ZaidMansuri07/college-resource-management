<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('faculty');
$pageTitle = 'Reports';
include __DIR__ . '/../includes/header.php';
$f = current_faculty();
$min = (float)setting('min_attendance', 75);

$subjects = q("SELECT s.id, CONCAT(s.code, ' - ', s.name) AS label, s.semester_id FROM faculty_subjects fs JOIN subjects s ON s.id = fs.subject_id WHERE fs.faculty_id = ? ORDER BY s.code", [(int)$f['id']]);
if (!$subjects) echo '<div class="alert alert-info">No subjects are assigned to you yet.</div>';
foreach ($subjects as $s):
    $held = (int)qv("SELECT COUNT(DISTINCT att_date) FROM attendance WHERE subject_id = ?", [$s['id']]);
    $rows = q("SELECT st.roll_no, u.name, COALESCE(SUM(a.status = 'present'), 0) AS p, COUNT(a.id) AS tot
        FROM students st JOIN users u ON u.id = st.user_id
        LEFT JOIN attendance a ON a.student_id = st.id AND a.subject_id = ?
        WHERE st.semester_id = ? GROUP BY st.id, st.roll_no, u.name ORDER BY st.roll_no", [$s['id'], $s['semester_id']]);
    $totP = $totT = $below = 0;
    foreach ($rows as $r) { $totP += $r['p']; $totT += $r['tot']; if ($r['tot'] > 0 && pct($r['p'], $r['tot']) < $min) $below++; }
?>
<div class="card">
  <div class="card-head"><h2><?= e($s['label']) ?></h2>
    <span class="muted"><?= $held ?> class day(s) recorded · average <?= pct($totP, $totT) ?>% · <?= $below ?> below <?= e($min) ?>%</span></div>
  <div class="table-wrap"><table class="table"><thead><tr><th>Roll no.</th><th>Student</th><th>Present</th><th>Attendance</th></tr></thead><tbody>
  <?php if (!$rows): ?><tr><td colspan="4" class="empty">No students in this class.</td></tr><?php endif; ?>
  <?php foreach ($rows as $r): $v = pct($r['p'], $r['tot']); ?>
    <tr><td><?= e($r['roll_no']) ?></td><td><?= e($r['name']) ?></td><td><?= (int)$r['p'] ?>/<?= (int)$r['tot'] ?></td><td style="min-width:170px"><span class="pct"><?= $v ?>%</span><?= bar($v) ?></td></tr>
  <?php endforeach; ?></tbody></table></div>
</div>
<?php endforeach;
include __DIR__ . '/../includes/footer.php'; ?>
