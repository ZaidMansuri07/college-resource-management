<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('faculty');
$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/header.php';
$f = current_faculty();
$fid = (int)$f['id'];
$tiles = [
    ['Subjects taught', qv("SELECT COUNT(*) FROM faculty_subjects WHERE faculty_id = ?", [$fid]), 'reports.php'],
    ['Periods per week', qv("SELECT COUNT(*) FROM timetable WHERE faculty_id = ?", [$fid]), 'timetable.php'],
    ['Notes shared', qv("SELECT COUNT(*) FROM notes WHERE faculty_id = ?", [$fid]), 'notes.php'],
];
echo '<div class="stats">';
foreach ($tiles as $t) echo '<a class="stat" href="' . e($t[2]) . '"><b>' . (int)$t[1] . '</b><span>' . e($t[0]) . '</span></a>';
echo '</div>';
today_table(tt_items("t.faculty_id = ? AND ts.day = ?", [$fid, date('D')], 'faculty'), 'faculty');
$min = (float)setting('min_attendance', 75);
$lowRows = q("SELECT u.name, st.roll_no, s.code, SUM(a.status = 'present') AS p, COUNT(a.id) AS tot
    FROM attendance a JOIN students st ON st.id = a.student_id JOIN users u ON u.id = st.user_id JOIN subjects s ON s.id = a.subject_id
    JOIN faculty_subjects fs ON fs.subject_id = s.id AND fs.faculty_id = ?
    GROUP BY a.student_id, a.subject_id, u.name, st.roll_no, s.code
    HAVING SUM(a.status = 'present') * 100 / COUNT(a.id) < ? ORDER BY SUM(a.status = 'present') / COUNT(a.id) LIMIT 8", [$fid, $min]);
?>
<div class="grid-2">
  <div class="card"><div class="card-head"><h2>Low attendance in my subjects</h2><span class="muted">below <?= e($min) ?>%</span></div>
    <?php if (!$lowRows): ?><p class="empty">Nobody is below the requirement.</p><?php endif; ?>
    <table class="table"><tbody><?php foreach ($lowRows as $r): $v = pct($r['p'], $r['tot']); ?><tr><td><?= e($r['name']) ?><br><small class="muted"><?= e($r['roll_no']) ?> · <?= e($r['code']) ?></small></td><td style="width:40%"><span class="pct"><?= $v ?>%</span><?= bar($v) ?></td></tr><?php endforeach; ?></tbody></table></div>
  <?php notices_card(3); ?>
</div>
<p><a class="btn btn-accent" href="attendance.php">Take attendance</a> <a class="btn" href="notes.php">Upload notes</a></p>
<?php include __DIR__ . '/../includes/footer.php'; ?>
