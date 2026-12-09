<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $semId = (int)($_POST['semester_id'] ?? 0);
    $semIds = $semId ? [$semId] : array_column(q("SELECT id FROM semesters"), 'id');
    if (!empty($_POST['clear']) && $semIds) {
        $in = implode(',', array_map('intval', $semIds));
        $pdo->exec("DELETE FROM timetable WHERE semester_id IN ($in)");
    }
    $slots = q("SELECT id, day, start_time FROM timeslots ORDER BY FIELD(day,'Mon','Tue','Wed','Thu','Fri','Sat'), start_time");
    $rooms = q("SELECT id, capacity FROM classrooms ORDER BY capacity, name");
    $busyF = $busyR = $busyS = [];
    foreach (q("SELECT * FROM timetable") as $t) {
        $busyF[$t['faculty_id']][$t['timeslot_id']] = 1;
        $busyR[$t['classroom_id']][$t['timeslot_id']] = 1;
        $busyS[$t['semester_id']][$t['timeslot_id']] = 1;
    }
    $ins = $pdo->prepare("INSERT INTO timetable (semester_id, subject_id, faculty_id, classroom_id, timeslot_id) VALUES (?, ?, ?, ?, ?)");
    $placed = $unplaced = $noFaculty = 0;

    foreach ($semIds as $sid) {
        $strength = (int)qv("SELECT COUNT(*) FROM students WHERE semester_id = ?", [$sid]);
        $subjects = q("SELECT s.id, s.credits, (SELECT fs.faculty_id FROM faculty_subjects fs WHERE fs.subject_id = s.id ORDER BY fs.id LIMIT 1) AS fid FROM subjects s WHERE s.semester_id = ? ORDER BY s.credits DESC", [$sid]);
        foreach ($subjects as $sub) {
            if (!$sub['fid']) { $noFaculty++; continue; }
            $fid = (int)$sub['fid'];
            $have = (int)qv("SELECT COUNT(*) FROM timetable WHERE semester_id = ? AND subject_id = ?", [$sid, $sub['id']]);
            $need = max(1, min(5, (int)$sub['credits'])) - $have;
            $days = [];
            foreach (q("SELECT ts.day FROM timetable t JOIN timeslots ts ON ts.id = t.timeslot_id WHERE t.semester_id = ? AND t.subject_id = ?", [$sid, $sub['id']]) as $d) $days[$d['day']] = 1;
            for ($pass = 0; $pass < 2 && $need > 0; $pass++) {
                shuffle($slots);
                foreach ($slots as $sl) {
                    if ($need <= 0) break;
                    $slId = (int)$sl['id'];
                    if ($pass === 0 && isset($days[$sl['day']])) continue;
                    if (isset($busyS[$sid][$slId]) || isset($busyF[$fid][$slId])) continue;
                    $roomId = null;
                    foreach ($rooms as $r) {
                        if ($r['capacity'] >= $strength && empty($busyR[$r['id']][$slId])) { $roomId = (int)$r['id']; break; }
                    }
                    if (!$roomId) continue;
                    $ins->execute([$sid, $sub['id'], $fid, $roomId, $slId]);
                    $busyS[$sid][$slId] = 1; $busyF[$fid][$slId] = 1; $busyR[$roomId][$slId] = 1;
                    $days[$sl['day']] = 1; $need--; $placed++;
                }
            }
            if ($need > 0) $unplaced += $need;
        }
    }
    log_activity('timetable', "Generated: $placed placed, $unplaced not placed");
    flash($unplaced ? 'info' : 'success', "Scheduled $placed period(s)." . ($unplaced ? " $unplaced period(s) could not be placed. Add rooms or time slots." : '') . ($noFaculty ? " $noFaculty subject(s) have no faculty assigned." : ''));
    redirect('timetable.php' . ($semId ? '?semester_id=' . $semId : ''));
}

$pageTitle = 'Generate timetable';
include __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <div class="card-head"><h2>Automatic timetable</h2></div>
  <p class="muted">Each subject gets as many periods per week as its credits (maximum 5). The generator avoids clashes for faculty, classrooms and classes, spreads a subject over different days where it can, and picks a room that fits the class size.</p>
  <form method="post" class="filters">
    <?= csrf_field() ?>
    <label>Class
      <select name="semester_id">
        <option value="0">All classes</option>
        <?php foreach (q(SEM_SQL) as $r): $a = array_values($r); ?>
          <option value="<?= (int)$a[0] ?>"><?= e($a[1]) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label style="flex-direction:row;align-items:center;gap:8px;font-weight:500"><input type="checkbox" name="clear" value="1" checked style="width:auto"> Replace the existing timetable</label>
    <button class="btn btn-accent" type="submit">Generate</button>
  </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
