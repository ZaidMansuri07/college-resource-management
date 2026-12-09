<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/header.php';

$min = (float)setting('min_attendance', 75);
$tiles = [
    ['Students', qv("SELECT COUNT(*) FROM students"), 'students.php'],
    ['Faculty', qv("SELECT COUNT(*) FROM faculty"), 'faculty.php'],
    ['Departments', qv("SELECT COUNT(*) FROM departments"), 'departments.php'],
    ['Courses', qv("SELECT COUNT(*) FROM courses"), 'courses.php'],
    ['Subjects', qv("SELECT COUNT(*) FROM subjects"), 'subjects.php'],
    ['Classrooms', qv("SELECT COUNT(*) FROM classrooms"), 'classrooms.php'],
    ['Scheduled periods', qv("SELECT COUNT(*) FROM timetable"), 'timetable.php'],
    ['Pending leaves', qv("SELECT COUNT(*) FROM leave_requests WHERE status = 'pending'"), 'leaves.php'],
    ['Pending room bookings', qv("SELECT COUNT(*) FROM room_bookings WHERE status = 'pending'"), 'bookings.php'],
    ['Open maintenance issues', qv("SELECT COUNT(*) FROM maintenance_tickets WHERE status IN ('open', 'in_progress')"), 'maintenance.php'],
    ['Equipment items', qv("SELECT COUNT(*) FROM assets WHERE status <> 'retired'"), 'assets.php'],
    ['Password reset requests', qv("SELECT COUNT(*) FROM password_resets WHERE status = 'requested'"), 'password_resets.php'],
];
echo '<div class="stats">';
foreach ($tiles as $t) echo '<a class="stat" href="' . e($t[2]) . '"><b>' . (int)$t[1] . '</b><span>' . e($t[0]) . '</span></a>';
echo '</div>';

$sems = q("SELECT CONCAT(c.name, ' - ', sem.name) AS label,
    SUM(a.status = 'present') AS p, COUNT(a.id) AS tot
    FROM semesters sem JOIN courses c ON c.id = sem.course_id
    LEFT JOIN students st ON st.semester_id = sem.id
    LEFT JOIN attendance a ON a.student_id = st.id
    GROUP BY sem.id, c.name, sem.name, sem.number ORDER BY c.name, sem.number");
$low = qv("SELECT COUNT(*) FROM (SELECT st.id FROM students st JOIN attendance a ON a.student_id = st.id GROUP BY st.id HAVING SUM(a.status = 'present') * 100 / COUNT(a.id) < ?) x", [$min]);

$from = date('Y-m-d', strtotime('-9 days'));
$trendRows = q("SELECT att_date, ROUND(100 * SUM(status = 'present') / COUNT(*), 1) AS pct FROM attendance WHERE att_date >= ? GROUP BY att_date ORDER BY att_date", [$from]);
$trend = [];
foreach ($trendRows as $r) $trend[] = [date('d M', strtotime($r['att_date'])), $r['pct']];

$load = q("SELECT u.name, COUNT(t.id) AS n FROM faculty f JOIN users u ON u.id = f.user_id LEFT JOIN timetable t ON t.faculty_id = f.id GROUP BY f.id, u.name ORDER BY n DESC, u.name LIMIT 8");
$sizes = q("SELECT CONCAT(c.name, ' ', sem.name) AS label, COUNT(st.id) AS n FROM semesters sem JOIN courses c ON c.id = sem.course_id LEFT JOIN students st ON st.semester_id = sem.id GROUP BY sem.id, c.name, sem.name, sem.number ORDER BY c.name, sem.number");
?>
<div class="grid-2">
  <div class="card">
    <div class="card-head"><h2>Attendance by class</h2><a href="attendance.php">Open attendance</a></div>
    <?php if (!$sems): ?><p class="empty">No classes yet.</p><?php endif; ?>
    <table class="table"><tbody>
    <?php foreach ($sems as $s): $v = pct($s['p'], $s['tot']); ?>
      <tr><td><?= e($s['label']) ?></td><td style="width:45%"><span class="pct"><?= $v ?>%</span><?= bar($v) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table>
  </div>
  <div class="card">
    <div class="card-head"><h2>Needs attention</h2></div>
    <p><strong><?= (int)$low ?></strong> student(s) are below the <?= e($min) ?>% attendance requirement.</p>
    <p><a class="btn btn-accent" href="reports.php">View defaulter report</a></p>
    <div class="card-head" style="margin-top:22px"><h2>Quick actions</h2></div>
    <p><a class="btn btn-primary" href="timetable_generate.php">Generate timetable</a>
       <a class="btn" href="notices.php">Post notice</a>
       <a class="btn" href="students.php?action=new">Add student</a>
       <a class="btn" href="free_rooms.php?now=1">Free rooms now</a>
       <a class="btn" href="bookings.php">Room bookings</a>
       <a class="btn" href="utilisation.php">Utilisation report</a></p>
  </div>
</div>
<div class="grid-2" style="margin-top:20px">
  <div class="card"><div class="card-head"><h2>Attendance, last 10 days</h2><span class="muted">% present per day</span></div>
    <?php if (!$trend): ?><p class="empty">No attendance recorded in the last 10 days.</p><?php else: chart_bars($trend, '%', 100); endif; ?></div>
  <div class="card"><div class="card-head"><h2>Faculty workload</h2><span class="muted">periods per week</span></div>
    <?php if (!$load): ?><p class="empty">No faculty yet.</p><?php else: chart_hbars(array_map(fn($r) => [$r['name'], $r['n']], $load)); endif; ?></div>
</div>
<div class="grid-2" style="margin-top:20px">
  <div class="card"><div class="card-head"><h2>Students per class</h2></div>
    <?php if (!$sizes): ?><p class="empty">No classes yet.</p><?php else: chart_hbars(array_map(fn($r) => [$r['label'], $r['n']], $sizes)); endif; ?></div>
  <?php notices_card(3); ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
