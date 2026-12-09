<?php
/**
 * Admin: how well rooms and equipment are used — occupancy, bookings, open issues, warranty alerts.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

use App\Services\Container;

$util = Container::utilisation();
$rooms = $util->rooms();

if (isset($_GET['export'])) {
    while (ob_get_level() > 0) { ob_end_clean(); }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="room-utilisation-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Room', 'Type', 'Capacity', 'Periods per week', 'Weekly slots', 'Occupancy %', 'Bookings next 30 days', 'Equipment', 'Open issues']);
    foreach ($rooms as $r) fputcsv($out, [$r['name'], $r['type'], $r['capacity'], $r['periods'], $r['slots'], $r['occupancy'], $r['bookings'], $r['assets'], $r['open_tickets']]);
    exit;
}

$pageTitle = 'Resource utilisation';
include __DIR__ . '/../includes/header.php';
$avg = $rooms ? round(array_sum(array_column($rooms, 'occupancy')) / count($rooms), 1) : 0;
$idle = array_filter($rooms, fn($r) => $r['occupancy'] < 20);
$maint = Container::maintenance()->stats();
$byCat = $util->assetsByCategory();
$warranty = $util->warrantyExpiring(60);
?>
<div class="stats">
  <div class="stat"><b><?= e($avg) ?>%</b><span>Average room occupancy</span></div>
  <div class="stat"><b><?= count($idle) ?></b><span>Rooms under 20% used</span></div>
  <a class="stat" href="maintenance.php"><b><?= (int)$maint['open'] + (int)$maint['in_progress'] ?></b><span>Open maintenance issues</span></a>
  <a class="stat" href="assets.php"><b><?= (int)array_sum(array_column($byCat, 'n')) ?></b><span>Equipment in use</span></a>
</div>
<div class="grid-2">
  <div class="card"><div class="card-head"><h2>Room occupancy</h2><span class="muted">timetable periods ÷ weekly slots</span></div>
    <?php if (!$rooms): ?><p class="empty">No rooms yet.</p><?php else: chart_hbars(array_map(fn($r) => [$r['name'], $r['occupancy']], $rooms), '%'); endif; ?></div>
  <div class="card"><div class="card-head"><h2>Equipment by category</h2></div>
    <?php if (!$byCat): ?><p class="empty">No equipment recorded.</p><?php else: chart_hbars(array_map(fn($r) => [$r['category'], $r['n']], $byCat)); endif; ?></div>
</div>
<div class="card" style="margin-top:20px"><div class="card-head"><h2>Room by room</h2><a class="btn btn-sm" href="?export=1">Export CSV</a></div>
<div class="table-wrap"><table class="table"><thead><tr><th>Room</th><th>Type</th><th>Seats</th><th>Periods / week</th><th>Occupancy</th><th>Bookings (30 days)</th><th>Equipment</th><th>Open issues</th></tr></thead><tbody>
<?php foreach ($rooms as $r): ?>
  <tr><td><strong><?= e($r['name']) ?></strong></td><td><?= e($r['type']) ?></td><td><?= (int)$r['capacity'] ?></td><td><?= (int)$r['periods'] ?> / <?= (int)$r['slots'] ?></td>
    <td style="min-width:150px"><span class="pct"><?= e($r['occupancy']) ?>%</span><div class="bar ok"><span style="width:<?= min(100, (float)$r['occupancy']) ?>%"></span></div></td>
    <td><?= (int)$r['bookings'] ?></td><td><?= (int)$r['assets'] ?></td><td><?= (int)$r['open_tickets'] ? '<span class="badge warn">' . (int)$r['open_tickets'] . '</span>' : '0' ?></td></tr>
<?php endforeach; ?></tbody></table></div></div>
<div class="card"><div class="card-head"><h2>Warranty ending in the next 60 days</h2></div>
<?php if (!$warranty): ?><p class="empty">No warranties end soon.</p><?php else: ?>
<table class="table"><tbody><?php foreach ($warranty as $w): ?><tr><td><strong><?= e($w['asset_tag']) ?></strong> <?= e($w['name']) ?></td><td><?= e($w['room'] ?? 'Store room') ?></td><td><span class="badge warn"><?= e(date('d M Y', strtotime($w['warranty_until']))) ?></span></td></tr><?php endforeach; ?></tbody></table>
<?php endif; ?></div>
<?php if ($idle): ?><div class="alert alert-info">Under-used rooms: <?= e(implode(', ', array_column($idle, 'name'))) ?>. Consider them for bookings, exams or merging small classes.</div><?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
