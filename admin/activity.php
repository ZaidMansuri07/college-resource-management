<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$pageTitle = 'Activity log';
include __DIR__ . '/../includes/header.php';
$rows = q("SELECT a.created_at, a.action, a.detail, a.ip, u.name, u.role FROM activity_log a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 200");
?>
<div class="toolbar"><input type="search" class="search" data-filter="#dt" placeholder="Search the log…" aria-label="Search"><span class="muted">Latest 200 actions</span></div>
<div class="card"><div class="table-wrap"><table class="table" id="dt">
  <thead><tr><th>When</th><th>User</th><th>Action</th><th>Details</th><th>IP</th></tr></thead><tbody>
  <?php if (!$rows): ?><tr><td colspan="5" class="empty">Nothing has been logged yet.</td></tr><?php endif; ?>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= e(date('d M Y H:i', strtotime($r['created_at']))) ?></td><td><?= e($r['name'] ?? 'Unknown') ?><br><small class="muted"><?= e($r['role'] ?? '') ?></small></td><td><span class="badge"><?= e($r['action']) ?></span></td><td><?= e($r['detail']) ?></td><td><?= e($r['ip']) ?></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
