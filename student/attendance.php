<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('student');
$pageTitle = 'My attendance';
include __DIR__ . '/../includes/header.php';
$s = current_student();
$sid = (int)$s['id'];
$min = (float)setting('min_attendance', 75);

$month = $_GET['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) $month = date('Y-m');
$first = $month . '-01';
$prevM = date('Y-m', strtotime($first . ' -1 month')); $nextM = date('Y-m', strtotime($first . ' +1 month'));

// ---- subject-wise summary ----
$rows = q("SELECT sb.code, sb.name, COALESCE(SUM(a.status = 'present'), 0) AS p, COUNT(a.id) AS tot
    FROM subjects sb LEFT JOIN attendance a ON a.subject_id = sb.id AND a.student_id = ?
    WHERE sb.semester_id = ? GROUP BY sb.id, sb.code, sb.name ORDER BY sb.code", [$sid, (int)$s['semester_id']]);
?>
<div class="card"><div class="card-head"><h2>By subject</h2><span class="muted">Required: <?= e($min) ?>%</span></div>
<div class="table-wrap"><table class="table"><thead><tr><th>Subject</th><th>Present</th><th>Held</th><th>Attendance</th><th>Status</th><th>Plan</th></tr></thead><tbody>
<?php foreach ($rows as $r): $v = pct($r['p'], $r['tot']); ?>
  <tr><td><?= e($r['code']) ?> · <?= e($r['name']) ?></td><td><?= (int)$r['p'] ?></td><td><?= (int)$r['tot'] ?></td>
  <td style="min-width:170px"><span class="pct"><?= $v ?>%</span><?= bar($v) ?></td>
  <td><?= $r['tot'] == 0 ? '<span class="muted">No data</span>' : ($v >= $min ? '<span class="badge">OK</span>' : '<span class="badge low">Low</span>') ?></td>
  <td class="muted"><?= e(att_plan_text($r['p'], $r['tot'], $min)) ?></td></tr>
<?php endforeach; ?></tbody></table></div></div>
<?php
// ---- day-by-day ----
$days = [];
foreach (q("SELECT a.att_date, a.status, sb.code, sb.name FROM attendance a JOIN subjects sb ON sb.id = a.subject_id WHERE a.student_id = ? ORDER BY a.att_date, sb.code", [$sid]) as $r) {
    $d = $r['att_date'];
    if (!isset($days[$d])) $days[$d] = ['p' => 0, 't' => 0, 'subs' => []];
    $days[$d]['t']++;
    if ($r['status'] === 'present') $days[$d]['p']++;
    $days[$d]['subs'][] = $r;
}
$cp = $ct = 0;
foreach ($days as $d => $x) { $cp += $x['p']; $ct += $x['t']; $days[$d]['cum'] = pct($cp, $ct); }
?>
<div class="card">
  <div class="card-head"><h2>Day-by-day attendance</h2>
    <span class="nav-month"><a class="btn btn-sm" href="?month=<?= $prevM ?>">&lsaquo; Prev</a>
      <strong><?= e(date('F Y', strtotime($first))) ?></strong>
      <a class="btn btn-sm" href="?month=<?= $nextM ?>">Next &rsaquo;</a>
      <a class="btn btn-sm" href="?month=<?= date('Y-m') ?>">This month</a></span></div>
  <p class="legend"><span class="key full"></span> All present <span class="key part"></span> Some absent <span class="key miss"></span> All absent <span class="key none"></span> No class recorded</p>
  <div class="cal-wrap"><table class="cal att"><thead><tr><?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $nm) echo '<th>' . $nm . '</th>'; ?></tr></thead><tbody><tr>
<?php
$lead = (int)date('N', strtotime($first)) - 1; $n = (int)date('t', strtotime($first));
for ($i = 0; $i < $lead; $i++) echo '<td class="blank"></td>';
$col = $lead;
for ($d = 1; $d <= $n; $d++) {
    if ($col === 7) { echo '</tr><tr>'; $col = 0; }
    $ds = $month . '-' . sprintf('%02d', $d); $x = $days[$ds] ?? null;
    $cls = 'none';
    if ($x) $cls = $x['p'] === $x['t'] ? 'full' : ($x['p'] === 0 ? 'miss' : 'part');
    echo '<td class="' . $cls . ($ds === date('Y-m-d') ? ' today' : '') . '"><span class="dn">' . $d . '</span>';
    if ($x) echo '<b>' . $x['p'] . '/' . $x['t'] . '</b><small>present</small>';
    echo '</td>'; $col++;
}
while ($col > 0 && $col < 7) { echo '<td class="blank"></td>'; $col++; }
?>
  </tr></tbody></table></div>

  <div class="table-wrap" style="margin-top:18px"><table class="table">
    <thead><tr><th>Date</th><th>Subjects (P = present, A = absent)</th><th>Present / held</th><th>That day</th><th>Overall till this day</th></tr></thead><tbody>
<?php
$shown = 0;
foreach (array_reverse($days, true) as $d => $x) {
    if (strpos($d, $month) !== 0) continue;
    $shown++;
    $v = pct($x['p'], $x['t']);
    echo '<tr><td>' . e(date('D, d M Y', strtotime($d))) . '</td><td>';
    foreach ($x['subs'] as $sb) {
        $ok = $sb['status'] === 'present';
        echo '<span class="chip ' . ($ok ? 'p' : 'a') . '" title="' . e($sb['name'] . ': ' . $sb['status']) . '">' . e($sb['code']) . ' · ' . ($ok ? 'P' : 'A') . '</span> ';
    }
    echo '</td><td>' . $x['p'] . ' / ' . $x['t'] . '</td><td style="min-width:150px"><span class="pct">' . $v . '%</span>' . bar($v) . '</td><td><strong>' . $x['cum'] . '%</strong></td></tr>';
}
if (!$shown) echo '<tr><td colspan="5" class="empty">No attendance was recorded in ' . e(date('F Y', strtotime($first))) . '.</td></tr>';
?>
    </tbody></table></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
