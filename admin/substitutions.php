<?php
/**
 * Admin: for an approved leave, list every lecture the faculty member would miss and assign a free substitute.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

use App\Services\Container;

$subs = Container::substitutions();
$leaves = q("SELECT l.id, l.from_date, l.to_date, l.reason, u.name,
             (SELECT COUNT(*) FROM substitutions s WHERE s.leave_id = l.id) AS arranged
             FROM leave_requests l JOIN faculty f ON f.id = l.faculty_id JOIN users u ON u.id = f.user_id
             WHERE l.status = 'approved' AND l.to_date >= CURDATE() - INTERVAL 7 DAY ORDER BY l.from_date");
$leaveId = (int)($_GET['leave'] ?? ($leaves[0]['id'] ?? 0));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $tid = (int)($_POST['timetable_id'] ?? 0);
    $date = (string)($_POST['date'] ?? '');
    if (($_POST['do'] ?? '') === 'remove') {
        handle_action(fn() => $subs->remove($tid, $date), 'Substitution removed.');
    } else {
        handle_action(function () use ($subs, $tid, $date, $leaveId) {
            $subs->assign($tid, $date, (int)($_POST['substitute_id'] ?? 0), $leaveId);
            log_activity('substitution', 'Substitute assigned for period #' . $tid . ' on ' . $date);
        }, 'Substitute assigned and notified.');
    }
    redirect('substitutions.php?leave=' . $leaveId);
}

$pageTitle = 'Substitutions';
include __DIR__ . '/../includes/header.php';
$lectures = $leaveId ? $subs->affectedLectures($leaveId) : [];
?>
<div class="card"><div class="card-head"><h2>Approved leave</h2><a href="leaves.php">All leave requests</a></div>
<?php if (!$leaves): ?><p class="empty">No approved leave in the coming days.</p><?php else: ?>
<form method="get" class="filters"><label>Faculty on leave
  <select name="leave" onchange="this.form.submit()">
  <?php foreach ($leaves as $l): ?><option value="<?= (int)$l['id'] ?>" <?= (int)$l['id'] === $leaveId ? 'selected' : '' ?>><?= e($l['name']) ?> · <?= e(date('d M', strtotime($l['from_date']))) ?> – <?= e(date('d M', strtotime($l['to_date']))) ?> (<?= (int)$l['arranged'] ?> arranged)</option><?php endforeach; ?>
  </select></label><noscript><button class="btn" type="submit">Show</button></noscript></form>
<?php endif; ?></div>

<?php if ($leaveId): ?>
<div class="card"><div class="card-head"><h2>Lectures to cover</h2><span class="muted"><?= count($lectures) ?> lecture(s); holidays are skipped</span></div>
<div class="table-wrap"><table class="table"><thead><tr><th>Date</th><th>Time</th><th>Subject</th><th>Class · Room</th><th>Substitute</th></tr></thead><tbody>
<?php if (!$lectures): ?><tr><td colspan="5" class="empty">No timetable lectures fall in this leave. Generate the timetable first if it is empty.</td></tr><?php endif; ?>
<?php foreach ($lectures as $l): ?>
  <tr><td><?= e(date('D d M', strtotime($l['date']))) ?></td><td><?= hhmm($l['start_time']) ?> – <?= hhmm($l['end_time']) ?></td>
    <td><?= e($l['code']) ?> <span class="muted"><?= e($l['subject']) ?></span></td><td><?= e($l['cls']) ?> · <?= e($l['room']) ?></td>
    <td>
    <?php if ($l['substitution_id']): ?>
      <span class="badge"><?= e($l['substitute']) ?></span>
      <form method="post" class="inline" data-confirm="Remove this substitute?"><?= csrf_field() ?><input type="hidden" name="do" value="remove"><input type="hidden" name="timetable_id" value="<?= (int)$l['timetable_id'] ?>"><input type="hidden" name="date" value="<?= e($l['date']) ?>"><button class="btn btn-sm btn-danger" type="submit">Remove</button></form>
    <?php else: $free = $subs->availableSubstitutes((int)$l['timetable_id'], $l['date']); ?>
      <?php if (!$free): ?><span class="badge low">Nobody is free</span><?php else: ?>
      <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="timetable_id" value="<?= (int)$l['timetable_id'] ?>"><input type="hidden" name="date" value="<?= e($l['date']) ?>">
        <select name="substitute_id" aria-label="Substitute"><?php foreach ($free as $f): ?><option value="<?= (int)$f['id'] ?>"><?= e($f['name']) ?> (<?= (int)$f['weekly_load'] ?>/wk<?= $f['same_dept'] ? ', same dept' : '' ?>)</option><?php endforeach; ?></select>
        <button class="btn btn-sm btn-primary" type="submit">Assign</button></form>
      <?php endif; ?>
    <?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div></div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
