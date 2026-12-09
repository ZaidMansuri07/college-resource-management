<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('student');

use App\Services\Container;

const CHECKIN_MAX_WRONG = 5;          // wrong codes allowed ...
const CHECKIN_WINDOW_SECONDS = 600;   // ... per 10 minutes, so the 6-digit code cannot be guessed
$s = current_student();
$sid = (int)($s['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $s) {
    csrf_check();
    $code = preg_replace('/\D/', '', (string)($_POST['code'] ?? ''));
    $today = date('Y-m-d');
    $limiter = Container::rateLimiter();
    if ($limiter->tooMany('checkin', (string)$sid, CHECKIN_MAX_WRONG, CHECKIN_WINDOW_SECONDS)) {
        flash('error', 'Too many wrong codes. Wait 10 minutes, then ask your faculty for the code again.');
        redirect('checkin.php');
    }
    $c = $code === '' ? null : q1("SELECT c.* FROM attendance_codes c JOIN subjects sb ON sb.id = c.subject_id
        WHERE c.code = ? AND c.att_date = ? AND c.expires_at >= ? AND sb.semester_id = ? ORDER BY c.id DESC LIMIT 1", [$code, $today, date('Y-m-d H:i:s'), (int)$s['semester_id']]);
    if (!$c) {
        $limiter->hit('checkin', (string)$sid);
        flash('error', 'That code is wrong, expired, or not for your class.');
    } elseif (holiday_title($today)) {
        flash('error', 'Today is a holiday.');
    } else {
        try {
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO attendance_checkins (code_id, student_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE student_id = student_id")->execute([(int)$c['id'], $sid]);
            $pdo->prepare("INSERT INTO attendance (student_id, subject_id, faculty_id, att_date, status) VALUES (?, ?, ?, ?, 'present') ON DUPLICATE KEY UPDATE status = 'present'")
                ->execute([$sid, (int)$c['subject_id'], (int)$c['faculty_id'], $today]);
            $pdo->commit();
            log_activity('checkin', 'Student checked in for subject #' . (int)$c['subject_id']);
            flash('success', 'You are marked present. Thank you!');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('error', 'Could not check you in: ' . $ex->getMessage());
        }
    }
    redirect('checkin.php');
}
$pageTitle = 'Check in';
include __DIR__ . '/../includes/header.php';
$done = $s ? q("SELECT CONCAT(sb.code, ' - ', sb.name) AS label, k.created_at FROM attendance_checkins k JOIN attendance_codes c ON c.id = k.code_id JOIN subjects sb ON sb.id = c.subject_id WHERE k.student_id = ? ORDER BY k.id DESC LIMIT 8", [$sid]) : [];
?>
<div class="card"><div class="card-head"><h2>Enter the attendance code</h2></div>
<p class="muted">Your faculty shows a 6-digit code in class. Enter it before it expires to be marked present.</p>
<form method="post" class="filters"><?= csrf_field() ?>
  <label>Code<input type="text" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="123456" required autofocus style="font-size:22px;letter-spacing:6px;width:200px"></label>
  <button class="btn btn-accent" type="submit">Mark me present</button></form></div>
<div class="card"><div class="card-head"><h2>My recent check-ins</h2></div>
<?php if (!$done): ?><p class="empty">No check-ins yet.</p><?php endif; ?>
<?php foreach ($done as $d): ?><div class="notice-line"><strong><?= e($d['label']) ?></strong> <span class="muted">· <?= e(date('d M Y H:i', strtotime($d['created_at']))) ?></span></div><?php endforeach; ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
