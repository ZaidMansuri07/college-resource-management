<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$pageTitle = 'Attendance';
include __DIR__ . '/../includes/header.php';

$sems = q(SEM_SQL);
$semId = (int)($_GET['semester_id'] ?? 0);
if (!$semId && $sems) $semId = (int)array_values($sems[0])[0];
$subId = (int)($_GET['subject_id'] ?? 0);
$subjects = q("SELECT id, CONCAT(code, ' - ', name) AS label FROM subjects WHERE semester_id = ? ORDER BY code", [$semId]);
$min = (float)setting('min_attendance', 75);
?>
<form method="get" class="filters">
  <label>Class
    <select name="semester_id" onchange="this.form.submit()">
      <?php foreach ($sems as $r): $a = array_values($r); ?>
        <option value="<?= (int)$a[0] ?>" <?= (int)$a[0] === $semId ? 'selected' : '' ?>><?= e($a[1]) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Subject
    <select name="subject_id" onchange="this.form.submit()">
      <option value="0">All subjects</option>
      <?php foreach ($subjects as $s): ?>
        <option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === $subId ? 'selected' : '' ?>><?= e($s['label']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
</form>
<?php
$sql = "SELECT st.roll_no, u.name, COALESCE(SUM(a.status = 'present'), 0) AS p, COUNT(a.id) AS tot
        FROM students st JOIN users u ON u.id = st.user_id
        LEFT JOIN attendance a ON a.student_id = st.id" . ($subId ? " AND a.subject_id = ?" : "") . "
        WHERE st.semester_id = ? GROUP BY st.id, st.roll_no, u.name ORDER BY st.roll_no";
$rows = q($sql, $subId ? [$subId, $semId] : [$semId]);
?>
<div class="card"><div class="table-wrap"><table class="table">
  <thead><tr><th>Roll no.</th><th>Student</th><th>Present</th><th>Held</th><th>Attendance</th><th>Status</th></tr></thead>
  <tbody>
  <?php if (!$rows): ?><tr><td colspan="6" class="empty">No students in this class.</td></tr><?php endif; ?>
  <?php foreach ($rows as $r): $v = pct($r['p'], $r['tot']); ?>
    <tr>
      <td><?= e($r['roll_no']) ?></td><td><?= e($r['name']) ?></td><td><?= (int)$r['p'] ?></td><td><?= (int)$r['tot'] ?></td>
      <td style="min-width:170px"><span class="pct"><?= $v ?>%</span><?= bar($v) ?></td>
      <td><?= $r['tot'] == 0 ? '<span class="muted">No data</span>' : ($v >= $min ? '<span class="badge">OK</span>' : '<span class="badge low">Below ' . e($min) . '%</span>') ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
