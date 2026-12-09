<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $from = (int)($_POST['from'] ?? 0); $to = (int)($_POST['to'] ?? 0);
    if (!$from || !$to || $from === $to) {
        flash('error', 'Choose two different classes.');
    } else {
        $st = $pdo->prepare("UPDATE students SET semester_id = ? WHERE semester_id = ?");
        $st->execute([$to, $from]);
        log_activity('promotion', $st->rowCount() . ' students moved from class #' . $from . ' to #' . $to);
        flash('success', $st->rowCount() . ' student(s) moved to the new class. Their old attendance records are kept.');
    }
    redirect('promotion.php');
}
$pageTitle = 'Semester promotion';
include __DIR__ . '/../includes/header.php';
$sems = q(SEM_SQL);
$counts = [];
foreach (q("SELECT semester_id, COUNT(*) AS n FROM students GROUP BY semester_id") as $r) $counts[(int)$r['semester_id']] = (int)$r['n'];
?>
<div class="card"><div class="card-head"><h2>Move a whole class to the next semester</h2></div>
<p class="muted">Create the next semester first (Semesters page). All students of the “from” class move to the “to” class. Run the timetable generator again afterwards.</p>
<form method="post" class="filters" data-confirm="Move all students of the selected class? This changes their class."><?= csrf_field() ?>
  <label>From class<select name="from" required><option value="">Select…</option>
    <?php foreach ($sems as $r): $a = array_values($r); ?><option value="<?= (int)$a[0] ?>"><?= e($a[1]) ?> (<?= $counts[(int)$a[0]] ?? 0 ?> students)</option><?php endforeach; ?></select></label>
  <label>To class<select name="to" required><option value="">Select…</option>
    <?php foreach ($sems as $r): $a = array_values($r); ?><option value="<?= (int)$a[0] ?>"><?= e($a[1]) ?></option><?php endforeach; ?></select></label>
  <button class="btn btn-primary" type="submit">Promote students</button>
</form></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
