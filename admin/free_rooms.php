<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$pageTitle = 'Free rooms';
include __DIR__ . '/../includes/header.php';

$slotId = (int)($_GET['slot'] ?? 0);
$msg = '';
if (isset($_GET['now'])) {
    $row = q1("SELECT id FROM timeslots WHERE day = ? AND start_time <= ? AND end_time > ? LIMIT 1", [date('D'), date('H:i:s'), date('H:i:s')]);
    if ($row) { $slotId = (int)$row['id']; } else { $msg = 'No lecture slot is running at this moment. Pick a slot below.'; }
}
$slots = q("SELECT id, day, start_time, end_time FROM timeslots ORDER BY FIELD(day,'Mon','Tue','Wed','Thu','Fri','Sat'), start_time");
if ($msg) echo '<div class="alert alert-info">' . e($msg) . '</div>';
?>
<form method="get" class="filters">
  <label>Time slot
    <select name="slot" onchange="this.form.submit()"><option value="0">Select…</option>
      <?php foreach ($slots as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === $slotId ? 'selected' : '' ?>><?= e($s['day']) ?> <?= hhmm($s['start_time']) ?> - <?= hhmm($s['end_time']) ?></option><?php endforeach; ?>
    </select></label>
  <button class="btn btn-accent" type="submit" name="now" value="1">Right now</button>
</form>
<?php
if ($slotId) {
    $free = q("SELECT name, capacity, type FROM classrooms WHERE id NOT IN (SELECT classroom_id FROM timetable WHERE timeslot_id = ?) ORDER BY capacity, name", [$slotId]);
    $busy = q("SELECT c.name, u.name AS fac, CONCAT(co.name, ' ', sem.name) AS cls FROM timetable t JOIN classrooms c ON c.id = t.classroom_id JOIN faculty f ON f.id = t.faculty_id JOIN users u ON u.id = f.user_id JOIN semesters sem ON sem.id = t.semester_id JOIN courses co ON co.id = sem.course_id WHERE t.timeslot_id = ? ORDER BY c.name", [$slotId]);
?>
<div class="grid-2">
  <div class="card"><div class="card-head"><h2>Free classrooms (<?= count($free) ?>)</h2></div>
    <?php if (!$free): ?><p class="empty">Every classroom is in use in this slot.</p><?php endif; ?>
    <table class="table"><tbody><?php foreach ($free as $r): ?><tr><td><strong><?= e($r['name']) ?></strong></td><td><?= (int)$r['capacity'] ?> seats</td><td><?= e($r['type']) ?></td></tr><?php endforeach; ?></tbody></table></div>
  <div class="card"><div class="card-head"><h2>In use (<?= count($busy) ?>)</h2></div>
    <?php if (!$busy): ?><p class="empty">No class is scheduled in this slot.</p><?php endif; ?>
    <table class="table"><tbody><?php foreach ($busy as $r): ?><tr><td><strong><?= e($r['name']) ?></strong></td><td><?= e($r['fac']) ?></td><td><?= e($r['cls']) ?></td></tr><?php endforeach; ?></tbody></table></div>
</div>
<?php }
include __DIR__ . '/../includes/footer.php'; ?>
