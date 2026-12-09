<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('faculty');
$f = current_faculty();
$fid = (int)($f['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $fid) {
    csrf_check();
    $from = $_POST['from_date'] ?? ''; $to = $_POST['to_date'] ?? ''; $reason = trim($_POST['reason'] ?? '');
    $okDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to);
    if (!$okDate || $to < $from) {
        flash('error', 'Choose a valid date range.');
    } elseif ($reason === '') {
        flash('error', 'Please give a reason.');
    } else {
        $pdo->prepare("INSERT INTO leave_requests (faculty_id, from_date, to_date, reason) VALUES (?, ?, ?, ?)")->execute([$fid, $from, $to, $reason]);
        log_activity('leave', 'Applied ' . $from . ' to ' . $to);
        flash('success', 'Leave request sent to the admin.');
    }
    redirect('leave.php');
}
$pageTitle = 'Leave';
include __DIR__ . '/../includes/header.php';
$rows = $fid ? q("SELECT * FROM leave_requests WHERE faculty_id = ? ORDER BY id DESC", [$fid]) : [];
?>
<div class="card"><div class="card-head"><h2>Apply for leave</h2></div>
<form method="post" class="form-grid"><?= csrf_field() ?>
  <label>From<input type="date" name="from_date" value="<?= date('Y-m-d') ?>" required></label>
  <label>To<input type="date" name="to_date" value="<?= date('Y-m-d') ?>" required></label>
  <label style="grid-column:1/-1">Reason<input type="text" name="reason" maxlength="255" required></label>
  <div class="form-actions"><button class="btn btn-primary" type="submit">Send request</button></div>
</form></div>
<div class="card"><div class="card-head"><h2>My requests</h2></div>
<div class="table-wrap"><table class="table"><thead><tr><th>From</th><th>To</th><th>Reason</th><th>Status</th></tr></thead><tbody>
<?php if (!$rows): ?><tr><td colspan="4" class="empty">You have not applied for leave.</td></tr><?php endif; ?>
<?php foreach ($rows as $r): ?><tr><td><?= e(date('d M Y', strtotime($r['from_date']))) ?></td><td><?= e(date('d M Y', strtotime($r['to_date']))) ?></td><td><?= e($r['reason']) ?></td>
<td><span class="badge <?= $r['status'] === 'approved' ? '' : ($r['status'] === 'pending' ? 'warn' : 'low') ?>"><?= e(ucfirst($r['status'])) ?></span><?= $r['admin_note'] ? '<br><small class="muted">' . e($r['admin_note']) . '</small>' : '' ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
