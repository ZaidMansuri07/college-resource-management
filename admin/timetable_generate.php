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
    // The scheduling algorithm lives in src/Services/TimetableGenerator.php
    $result = \App\Services\Container::generator()->generate($semIds, false);
    ['placed' => $placed, 'unplaced' => $unplaced, 'noFaculty' => $noFaculty] = $result;
    log_activity('timetable', "Generated: $placed placed, $unplaced not placed");
    flash($unplaced ? 'info' : 'success', "Scheduled $placed period(s)." . ($unplaced ? " $unplaced period(s) could not be placed. Add rooms or time slots." : '') . ($noFaculty ? " $noFaculty subject(s) have no faculty assigned." : ''));
    redirect('timetable.php' . ($semId ? '?semester_id=' . $semId : ''));
}

$pageTitle = 'Generate timetable';
include __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <div class="card-head"><h2>Automatic timetable</h2></div>
  <p class="muted">Each subject gets as many periods per week as its credits (maximum 5). The generator avoids clashes for faculty, classrooms and classes, spreads a subject over different days where it can, picks a room that fits the class size, and puts lab subjects only in laboratories.</p>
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
