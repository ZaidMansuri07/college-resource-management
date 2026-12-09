<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0); $dec = $_POST['decision'] ?? '';
    if ($id && in_array($dec, ['approved', 'rejected'], true)) {
        $pdo->prepare("UPDATE leave_requests SET status = ?, admin_note = ? WHERE id = ? AND status = 'pending'")->execute([$dec, trim($_POST['note'] ?? ''), $id]);
        log_activity('leave', 'Leave #' . $id . ' ' . $dec);
        flash('success', 'Leave request ' . $dec . '.');
    }
    redirect('leaves.php');
}
$pageTitle = 'Leave requests';
include __DIR__ . '/../includes/header.php';
$rows = q("SELECT l.*, u.name FROM leave_requests l JOIN faculty f ON f.id = l.faculty_id JOIN users u ON u.id = f.user_id ORDER BY FIELD(l.status, 'pending', 'approved', 'rejected'), l.from_date DESC");
?>
<div class="card"><div class="table-wrap"><table class="table">
  <thead><tr><th>Faculty</th><th>From</th><th>To</th><th>Reason</th><th>Status</th><th>Decision</th></tr></thead><tbody>
  <?php if (!$rows): ?><tr><td colspan="6" class="empty">No leave requests yet.</td></tr><?php endif; ?>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= e($r['name']) ?></td><td><?= e(date('d M Y', strtotime($r['from_date']))) ?></td><td><?= e(date('d M Y', strtotime($r['to_date']))) ?></td><td><?= e($r['reason']) ?></td>
    <td><span class="badge <?= $r['status'] === 'approved' ? '' : ($r['status'] === 'pending' ? 'warn' : 'low') ?>"><?= e(ucfirst($r['status'])) ?></span><?= $r['admin_note'] ? '<br><small class="muted">' . e($r['admin_note']) . '</small>' : '' ?></td>
    <td><?php if ($r['status'] === 'pending'): ?>
      <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <input type="text" name="note" placeholder="Note (optional)" style="width:150px">
        <button class="btn btn-sm btn-primary" name="decision" value="approved" type="submit">Approve</button>
        <button class="btn btn-sm btn-danger" name="decision" value="rejected" type="submit">Reject</button></form>
    <?php else: ?><span class="muted">Done</span><?php endif; ?></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
