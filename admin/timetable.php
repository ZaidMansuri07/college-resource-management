<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$by = $_GET['by'] ?? 'class';
if (isset($_GET['semester_id'])) { $by = 'class'; $_GET['id'] = $_GET['semester_id']; }   // link from the generator
if (!in_array($by, ['class', 'room', 'faculty'], true)) $by = 'class';
$optSql = [
    'class' => SEM_SQL,
    'room' => "SELECT id, name FROM classrooms ORDER BY name",
    'faculty' => "SELECT f.id, u.name FROM faculty f JOIN users u ON u.id = f.user_id ORDER BY u.name",
][$by];
$opts = q($optSql);
$ids = array_map(fn($r) => (int)array_values($r)[0], $opts);
$id = (int)($_GET['id'] ?? 0);
if (!in_array($id, $ids, true)) $id = $ids[0] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = $_POST['do'] ?? '';
    if ($do === 'delete') {
        $pdo->prepare("DELETE FROM timetable WHERE id = ?")->execute([(int)($_POST['pid'] ?? 0)]);
        flash('success', 'Period removed.');
    } elseif ($do === 'clear') {
        $pdo->prepare("DELETE FROM timetable WHERE semester_id = ?")->execute([(int)($_POST['semester_id'] ?? 0)]);
        flash('success', 'Timetable cleared for this class.');
    } elseif ($do === 'add') {
        $sem = (int)($_POST['semester_id'] ?? 0); $sub = (int)($_POST['subject_id'] ?? 0); $fac = (int)($_POST['faculty_id'] ?? 0);
        $room = (int)($_POST['classroom_id'] ?? 0); $slot = (int)($_POST['timeslot_id'] ?? 0);
        $subRow = q1("SELECT semester_id FROM subjects WHERE id = ?", [$sub]);
        $msg = '';
        if (!$sem || !$sub || !$fac || !$room || !$slot) $msg = 'Please fill every field.';
        elseif (!$subRow || (int)$subRow['semester_id'] !== $sem) $msg = 'Choose a subject that belongs to the selected class.';
        elseif (!q1("SELECT 1 FROM faculty_subjects WHERE faculty_id = ? AND subject_id = ?", [$fac, $sub])) $msg = 'This faculty member is not assigned to the subject. Assign it first under Faculty subjects.';
        else $msg = tt_conflict($sem, $fac, $room, $slot, 0, $sub);
        if ($msg !== '') {
            flash('error', $msg);
        } else {
            try {
                $pdo->prepare("INSERT INTO timetable (semester_id, subject_id, faculty_id, classroom_id, timeslot_id) VALUES (?, ?, ?, ?, ?)")->execute([$sem, $sub, $fac, $room, $slot]);
                flash('success', 'Period added.');
            } catch (PDOException $ex) { flash('error', 'Could not add the period: that slot is already taken.'); }
        }
    }
    redirect(basename($_SERVER['PHP_SELF']) . '?' . $_SERVER['QUERY_STRING']);
}

$pageTitle = 'Timetable';
include __DIR__ . '/../includes/header.php';
$labels = ['class' => 'Class', 'room' => 'Classroom', 'faculty' => 'Faculty'];
?>
<form method="get" class="filters">
  <label>View by
    <select name="by" onchange="this.form.submit()">
      <?php foreach ($labels as $k => $l): ?><option value="<?= $k ?>" <?= $k === $by ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
    </select>
  </label>
  <label><?= $labels[$by] ?>
    <select name="id" onchange="this.form.submit()">
      <?php foreach ($opts as $r): $a = array_values($r); ?>
        <option value="<?= (int)$a[0] ?>" <?= (int)$a[0] === $id ? 'selected' : '' ?>><?= e($a[1]) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <input type="hidden" name="view" value="<?= e($_GET['view'] ?? 'week') ?>"><input type="hidden" name="date" value="<?= e($_GET['date'] ?? date('Y-m-d')) ?>">
  <a class="btn btn-accent" href="timetable_generate.php">Generate</a>
  <button class="btn" type="button" onclick="window.print()">Print</button>
</form>
<?php
$where = ['class' => 't.semester_id = ?', 'room' => 't.classroom_id = ?', 'faculty' => 't.faculty_id = ?'][$by];
$mode = ['class' => 'admin', 'room' => 'room', 'faculty' => 'faculty'][$by];
$items = tt_items($where, [$id], $mode);
if (!$items) echo '<div class="alert alert-info">No periods yet for this selection. Use “Generate” or add a period below.</div>';
render_timetable($items, ['by' => $by, 'id' => $id]);

$pick = function ($name, $sql, $pre = 0) {
    $h = '<select name="' . $name . '" required><option value="">Select…</option>';
    foreach (q($sql) as $r) { $a = array_values($r); $h .= '<option value="' . (int)$a[0] . '"' . ((int)$a[0] === (int)$pre ? ' selected' : '') . '>' . e($a[1]) . '</option>'; }
    return $h . '</select>';
};
?>
<div class="card" style="margin-top:22px">
  <div class="card-head"><h2>Add a period manually</h2><span class="muted">A classroom, faculty member or class can have only one lecture in a time slot.</span></div>
  <form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="do" value="add">
    <label>Class<?= $pick('semester_id', SEM_SQL, $by === 'class' ? $id : 0) ?></label>
    <label>Subject<?= $pick('subject_id', "SELECT s.id, CONCAT(s.code, ' - ', s.name, ' (', sem.name, ')') FROM subjects s JOIN semesters sem ON sem.id = s.semester_id ORDER BY s.code") ?></label>
    <label>Faculty<?= $pick('faculty_id', "SELECT f.id, u.name FROM faculty f JOIN users u ON u.id = f.user_id ORDER BY u.name", $by === 'faculty' ? $id : 0) ?></label>
    <label>Classroom<?= $pick('classroom_id', "SELECT id, CONCAT(name, ' (', capacity, ' seats)') FROM classrooms ORDER BY name", $by === 'room' ? $id : 0) ?></label>
    <label>Day and time<?= $pick('timeslot_id', "SELECT id, CONCAT(day, ' ', LEFT(start_time, 5), ' - ', LEFT(end_time, 5)) FROM timeslots ORDER BY FIELD(day,'Mon','Tue','Wed','Thu','Fri','Sat'), start_time") ?></label>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Add period</button></div>
  </form>
</div>

<div class="card">
  <div class="card-head"><h2>Periods in this view (<?= count($items) ?>)</h2>
    <?php if ($by === 'class' && $items): ?>
      <form method="post" class="inline" data-confirm="Clear the whole timetable for this class?"><?= csrf_field() ?><input type="hidden" name="do" value="clear"><input type="hidden" name="semester_id" value="<?= $id ?>"><button class="btn btn-sm btn-danger" type="submit">Clear this class</button></form>
    <?php endif; ?>
  </div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Day</th><th>Time</th><th>Subject</th><th>Faculty</th><th>Classroom</th><th>Class</th><th class="right">Action</th></tr></thead><tbody>
    <?php if (!$items): ?><tr><td colspan="7" class="empty">Nothing scheduled.</td></tr><?php endif; ?>
    <?php foreach ($items as $it): ?>
      <tr><td><?= e($it['day']) ?></td><td><?= hhmm($it['start_time']) ?> – <?= hhmm($it['end_time']) ?></td><td><?= e($it['subject']) ?></td><td><?= e($it['fac']) ?></td><td><?= e($it['room']) ?></td><td><?= e($it['semname']) ?></td>
        <td class="right"><form method="post" class="inline" data-confirm="Remove this period?"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="pid" value="<?= (int)$it['pid'] ?>"><button class="btn btn-sm btn-danger" type="submit">Delete</button></form></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
