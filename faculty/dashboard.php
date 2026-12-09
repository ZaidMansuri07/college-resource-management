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
    ['Upcoming room bookings', qv("SELECT COUNT(*) FROM room_bookings WHERE requested_by = ? AND booking_date >= CURDATE() AND status IN ('pending', 'approved')", [current_user()['id']]), 'bookings.php'],
];
echo '<div class="stats">';
foreach ($tiles as $t) echo '<a class="stat" href="' . e($t[2]) . '"><b>' . (int)$t[1] . '</b><span>' . e($t[0]) . '</span></a>';
echo '</div>';
today_table(tt_items("t.faculty_id = ? AND ts.day = ?", [$fid, date('D')], 'faculty'), 'faculty');
$duties = \App\Services\Container::substitutions()->dutiesFor($fid, date('Y-m-d'));
if ($duties): ?>
<div class="card"><div class="card-head"><h2>Substitution duties</h2><span class="muted">lectures you cover for colleagues on leave</span></div>
<div class="table-wrap"><table class="table"><thead><tr><th>Date</th><th>Time</th><th>Subject</th><th>Class · Room</th><th>Instead of</th></tr></thead><tbody>
<?php foreach ($duties as $d): ?><tr><td><?= e(date('D d M', strtotime($d['sub_date']))) ?></td><td><?= hhmm($d['start_time']) ?> – <?= hhmm($d['end_time']) ?></td><td><?= e($d['code']) ?> <span class="muted"><?= e($d['subject']) ?></span></td><td><?= e($d['cls']) ?> · <?= e($d['room']) ?></td><td><?= e($d['original']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php endif;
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
<p><a class="btn btn-accent" href="attendance.php">Take attendance</a> <a class="btn" href="notes.php">Upload notes</a> <a class="btn" href="bookings.php">Book a room</a> <a class="btn" href="maintenance.php">Report an issue</a></p>
<?php include __DIR__ . '/../includes/footer.php'; ?>
