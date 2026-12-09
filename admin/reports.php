<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$min = (float)setting('min_attendance', 75);

if (($_GET['export'] ?? '') === 'attendance') {
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="attendance-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Roll no', 'Student', 'Class', 'Subject', 'Present', 'Held', 'Percent']);
    $rows = q("SELECT st.roll_no, u.name, CONCAT(c.name, ' - ', sem.name) AS class, CONCAT(s.code, ' ', s.name) AS subject,
        SUM(a.status = 'present') AS p, COUNT(a.id) AS tot
        FROM attendance a JOIN students st ON st.id = a.student_id JOIN users u ON u.id = st.user_id
        JOIN subjects s ON s.id = a.subject_id JOIN semesters sem ON sem.id = st.semester_id JOIN courses c ON c.id = sem.course_id
        GROUP BY st.id, s.id, st.roll_no, u.name, c.name, sem.name, s.code, s.name ORDER BY st.roll_no, s.code");
    foreach ($rows as $r) fputcsv($out, [$r['roll_no'], $r['name'], $r['class'], $r['subject'], $r['p'], $r['tot'], pct($r['p'], $r['tot'])]);
    exit;
}

$pageTitle = 'Reports';
include __DIR__ . '/../includes/header.php';

$defaulters = q("SELECT st.roll_no, u.name, CONCAT(c.name, ' - ', sem.name) AS class, SUM(a.status = 'present') AS p, COUNT(a.id) AS tot
    FROM students st JOIN users u ON u.id = st.user_id JOIN semesters sem ON sem.id = st.semester_id JOIN courses c ON c.id = sem.course_id
    JOIN attendance a ON a.student_id = st.id
    GROUP BY st.id, st.roll_no, u.name, c.name, sem.name
    HAVING SUM(a.status = 'present') * 100 / COUNT(a.id) < ? ORDER BY SUM(a.status = 'present') / COUNT(a.id)", [$min]);
$load = q("SELECT u.name, d.name AS dept, (SELECT COUNT(*) FROM faculty_subjects fs WHERE fs.faculty_id = f.id) AS subjects,
    (SELECT COUNT(*) FROM timetable t WHERE t.faculty_id = f.id) AS periods
    FROM faculty f JOIN users u ON u.id = f.user_id LEFT JOIN departments d ON d.id = f.department_id ORDER BY periods DESC, u.name");
$rooms = q("SELECT c.name, c.type, c.capacity, (SELECT COUNT(*) FROM timetable t WHERE t.classroom_id = c.id) AS used,
    (SELECT COUNT(*) FROM timeslots) AS total FROM classrooms c ORDER BY c.name");
?>
<div class="toolbar"><span class="muted">Attendance requirement: <?= e($min) ?>% (change in Settings)</span>
  <span><a class="btn" href="?export=attendance">Download attendance CSV</a> <button class="btn" onclick="window.print()">Print</button></span></div>

<div class="card"><div class="card-head"><h2>Attendance defaulters</h2></div>
<div class="table-wrap"><table class="table"><thead><tr><th>Roll no.</th><th>Student</th><th>Class</th><th>Attendance</th></tr></thead><tbody>
<?php if (!$defaulters): ?><tr><td colspan="4" class="empty">Nobody is below the requirement.</td></tr><?php endif; ?>
<?php foreach ($defaulters as $r): $v = pct($r['p'], $r['tot']); ?>
  <tr><td><?= e($r['roll_no']) ?></td><td><?= e($r['name']) ?></td><td><?= e($r['class']) ?></td><td style="min-width:170px"><span class="pct"><?= $v ?>%</span><?= bar($v) ?></td></tr>
<?php endforeach; ?></tbody></table></div></div>

<div class="grid-2">
<div class="card"><div class="card-head"><h2>Faculty workload</h2></div>
<table class="table"><thead><tr><th>Faculty</th><th>Subjects</th><th>Periods / week</th></tr></thead><tbody>
<?php foreach ($load as $r): ?><tr><td><?= e($r['name']) ?><br><small class="muted"><?= e($r['dept']) ?></small></td><td><?= (int)$r['subjects'] ?></td><td><?= (int)$r['periods'] ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<div class="card"><div class="card-head"><h2>Classroom usage</h2></div>
<table class="table"><thead><tr><th>Room</th><th>Capacity</th><th>Used slots</th></tr></thead><tbody>
<?php foreach ($rooms as $r): $v = pct($r['used'], $r['total']); ?>
  <tr><td><?= e($r['name']) ?><br><small class="muted"><?= e($r['type']) ?></small></td><td><?= (int)$r['capacity'] ?></td><td style="min-width:150px"><span class="pct"><?= (int)$r['used'] ?>/<?= (int)$r['total'] ?></span><div class="bar"><span style="width:<?= min(100, $v) ?>%"></span></div></td></tr>
<?php endforeach; ?></tbody></table></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
