<?php
/**
 * Admin: every maintenance ticket, assign it, move it through open -> in progress -> resolved.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

use App\Services\Container;
use App\Services\MaintenanceService;

$service = Container::maintenance();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['do'] ?? '') === 'report') {
        handle_action(fn() => $service->report((int)current_user()['id'], $_POST), 'Issue logged.');
    } else {
        $id = (int)($_POST['id'] ?? 0);
        handle_action(function () use ($service, $id) {
            $service->update($id, (string)($_POST['status'] ?? ''), (string)($_POST['assigned_to'] ?? ''), (string)($_POST['resolution'] ?? ''));
            log_activity('ticket', 'Ticket #' . $id . ' set to ' . ($_POST['status'] ?? ''));
        }, 'Ticket updated.');
    }
    redirect('maintenance.php' . (isset($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
}

$pageTitle = 'Maintenance';
include __DIR__ . '/../includes/header.php';
$stats = $service->stats();
$filter = $_GET['status'] ?? 'active';
$where = ['active' => "t.status IN ('open', 'in_progress')", 'resolved' => "t.status IN ('resolved', 'closed')", 'all' => '1 = 1'][$filter] ?? "t.status IN ('open', 'in_progress')";
$rows = q("SELECT t.*, c.name AS room, a.asset_tag, a.name AS asset, u.name AS reporter, u.role
           FROM maintenance_tickets t LEFT JOIN classrooms c ON c.id = t.classroom_id LEFT JOIN assets a ON a.id = t.asset_id
           JOIN users u ON u.id = t.reported_by WHERE $where
           ORDER BY FIELD(t.status, 'open', 'in_progress', 'resolved', 'closed'), FIELD(t.priority, 'high', 'medium', 'low'), t.created_at LIMIT 300");
?>
<div class="stats">
  <div class="stat"><b><?= (int)$stats['open'] ?></b><span>Open</span></div>
  <div class="stat"><b><?= (int)$stats['in_progress'] ?></b><span>In progress</span></div>
  <div class="stat"><b><?= (int)$stats['resolved'] ?></b><span>Resolved</span></div>
  <div class="stat"><b><?= $stats['avg_hours'] === null ? '–' : e($stats['avg_hours']) . 'h' ?></b><span>Average time to fix</span></div>
</div>
<div class="toolbar"><div class="seg">
  <?php foreach (['active' => 'Active', 'resolved' => 'Resolved', 'all' => 'All'] as $k => $l): ?><a class="<?= $filter === $k ? 'on' : '' ?>" href="?status=<?= e($k) ?>"><?= e($l) ?></a><?php endforeach; ?>
</div><input type="search" class="search" data-filter="#mt" placeholder="Search tickets…" aria-label="Search tickets"></div>

<div class="card"><div class="table-wrap"><table class="table" id="mt">
  <thead><tr><th>#</th><th>Issue</th><th>Where</th><th>Reported by</th><th>Priority</th><th>Status</th><th>Update</th></tr></thead><tbody>
  <?php if (!$rows): ?><tr><td colspan="7" class="empty">No tickets here.</td></tr><?php endif; ?>
  <?php foreach ($rows as $t): ?>
    <tr><td><?= (int)$t['id'] ?></td>
      <td><strong><?= e($t['title']) ?></strong><?= $t['description'] ? '<br><small class="muted">' . e($t['description']) . '</small>' : '' ?><br><small class="muted"><?= e(date('d M Y H:i', strtotime($t['created_at']))) ?></small></td>
      <td><?= e($t['room'] ?? '-') ?><?= $t['asset_tag'] ? '<br><small class="muted">' . e($t['asset_tag'] . ' ' . $t['asset']) . '</small>' : '' ?></td>
      <td><?= e($t['reporter']) ?><br><small class="muted"><?= e(ucfirst($t['role'])) ?></small></td>
      <td><?= status_badge($t['priority']) ?></td><td><?= status_badge($t['status']) ?></td>
      <td><form method="post" class="ticket-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
        <select name="status" aria-label="Status"><?php foreach (MaintenanceService::STATUSES as $s): ?><option value="<?= e($s) ?>" <?= $s === $t['status'] ? 'selected' : '' ?>><?= e(ucfirst(str_replace('_', ' ', $s))) ?></option><?php endforeach; ?></select>
        <input type="text" name="assigned_to" value="<?= e($t['assigned_to']) ?>" placeholder="Assigned to" aria-label="Assigned to">
        <input type="text" name="resolution" value="<?= e($t['resolution']) ?>" placeholder="What was done" aria-label="Resolution">
        <button class="btn btn-sm btn-primary" type="submit">Save</button></form></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
