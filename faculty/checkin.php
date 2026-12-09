<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('faculty');
$f = current_faculty();
$fid = (int)($f['id'] ?? 0);
$subjects = $fid ? q("SELECT s.id, CONCAT(s.code, ' - ', s.name) AS label FROM faculty_subjects fs JOIN subjects s ON s.id = fs.subject_id WHERE fs.faculty_id = ? ORDER BY s.code", [$fid]) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $fid) {
    csrf_check();
    $subId = (int)($_POST['subject_id'] ?? 0); $mins = max(1, min(60, (int)($_POST['minutes'] ?? 10)));
    $mine = array_map('intval', array_column($subjects, 'id'));
    if (!in_array($subId, $mine, true)) {
        flash('error', 'Choose one of your subjects.');
    } elseif (holiday_title(date('Y-m-d'))) {
        flash('error', 'Today is a holiday. Attendance cannot be marked.');
    } else {
        $code = (string)random_int(100000, 999999);
        $pdo->prepare("INSERT INTO attendance_codes (faculty_id, subject_id, att_date, code, expires_at) VALUES (?, ?, ?, ?, ?)")
            ->execute([$fid, $subId, date('Y-m-d'), $code, date('Y-m-d H:i:s', time() + $mins * 60)]);
        log_activity('checkin', 'Attendance code started for subject #' . $subId);
        flash('success', 'Attendance code created. Show it to the class.');
    }
    redirect('checkin.php');
}
$pageTitle = 'Attendance code';
include __DIR__ . '/../includes/header.php';
if (!$subjects) { echo '<div class="alert alert-info">No subjects are assigned to you yet.</div>'; include __DIR__ . '/../includes/footer.php'; exit; }
$active = q("SELECT c.*, CONCAT(s.code, ' - ', s.name) AS label FROM attendance_codes c JOIN subjects s ON s.id = c.subject_id WHERE c.faculty_id = ? AND c.att_date = ? ORDER BY c.id DESC LIMIT 5", [$fid, date('Y-m-d')]);
?>
<div class="card"><div class="card-head"><h2>Let students mark themselves present</h2></div>
<p class="muted">Start a code, show it on the board, and students enter it under <strong>Check in</strong> within the time limit. Students who do not check in stay unmarked; use Take attendance to mark the rest.</p>
<form method="post" class="filters"><?= csrf_field() ?>
  <label>Subject<select name="subject_id" required><?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['label']) ?></option><?php endforeach; ?></select></label>
  <label>Valid for (minutes)<input type="number" name="minutes" value="10" min="1" max="60" required style="width:110px"></label>
  <button class="btn btn-accent" type="submit">Start code</button></form></div>
<?php foreach ($active as $c):
    $live = strtotime($c['expires_at']) >= time();
    $in = q("SELECT u.name, st.roll_no FROM attendance_checkins k JOIN students st ON st.id = k.student_id JOIN users u ON u.id = st.user_id WHERE k.code_id = ? ORDER BY k.created_at", [(int)$c['id']]);
?>
<div class="card"><div class="card-head"><h2><?= e($c['label']) ?></h2><span class="badge <?= $live ? '' : 'low' ?>"><?= $live ? 'Open until ' . e(date('H:i', strtotime($c['expires_at']))) : 'Closed' ?></span></div>
  <p><span class="big-code"><?= e($c['code']) ?></span></p>
  <p><strong><?= count($in) ?></strong> student(s) checked in<?= $in ? ': ' . e(implode(', ', array_map(fn($r) => $r['name'], $in))) : '' ?></p>
</div>
<?php endforeach;
include __DIR__ . '/../includes/footer.php'; ?>
