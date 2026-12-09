<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('student');
$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/header.php';
$s = current_student();
$min = (float)setting('min_attendance', 75);
$att = q1("SELECT COALESCE(SUM(status = 'present'), 0) AS p, COUNT(*) AS tot FROM attendance WHERE student_id = ?", [(int)$s['id']]);
$v = pct($att['p'], $att['tot']);
$noteCount = qv("SELECT COUNT(*) FROM notes n JOIN subjects sb ON sb.id = n.subject_id WHERE sb.semester_id = ?", [(int)$s['semester_id']]);
?>
<div class="stats">
  <div class="stat"><b><?= $v ?>%</b><span>Overall attendance</span></div>
  <div class="stat"><b><?= (int)$s['semester_id'] ? e($s['sem_name']) : '' ?></b><span><?= e($s['course_name']) ?></span></div>
  <a class="stat" href="notes.php"><b><?= (int)$noteCount ?></b><span>Notes available</span></a>
</div>
<?php if ($att['tot'] > 0 && $v < $min): ?>
  <div class="alert alert-error">Your attendance is below the required <?= e($min) ?>%. Attend upcoming classes to stay eligible.</div>
<?php endif;
today_table(tt_items("t.semester_id = ? AND ts.day = ?", [(int)$s['semester_id'], date('D')], 'student'), 'student');
$todayAtt = q("SELECT a.status, sb.code, sb.name FROM attendance a JOIN subjects sb ON sb.id = a.subject_id WHERE a.student_id = ? AND a.att_date = ? ORDER BY sb.code", [(int)$s['id'], date('Y-m-d')]);
?>
<?php
$upHol = holiday_title(date('Y-m-d'));
if ($upHol) echo '<div class="alert alert-info">Today is a holiday: ' . e($upHol) . '.</div>';
notices_card(3);
?>
<div class="card"><div class="card-head"><h2>Today’s attendance</h2><a href="attendance.php">Day-by-day view</a></div>
<?php if (!$todayAtt): ?><p class="empty">No attendance has been marked for today yet.</p><?php endif; ?>
<?php foreach ($todayAtt as $r): $ok = $r['status'] === 'present'; ?>
  <span class="chip <?= $ok ? 'p' : 'a' ?>" title="<?= e($r['name']) ?>"><?= e($r['code']) ?> · <?= $ok ? 'Present' : 'Absent' ?></span>
<?php endforeach; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
