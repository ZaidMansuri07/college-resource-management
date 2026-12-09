<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$pageTitle = 'Feedback';
include __DIR__ . '/../includes/header.php';
$rows = q("SELECT u.name AS faculty, CONCAT(s.code, ' - ', s.name) AS subject, ROUND(AVG(f.rating), 2) AS avg_rating, COUNT(*) AS n
    FROM feedback f JOIN faculty fa ON fa.id = f.faculty_id JOIN users u ON u.id = fa.user_id JOIN subjects s ON s.id = f.subject_id
    GROUP BY f.faculty_id, f.subject_id, u.name, s.code, s.name ORDER BY avg_rating DESC");
$comments = q("SELECT f.rating, f.comment, f.created_at, CONCAT(s.code, ' - ', u.name) AS who FROM feedback f JOIN subjects s ON s.id = f.subject_id JOIN faculty fa ON fa.id = f.faculty_id JOIN users u ON u.id = fa.user_id WHERE f.comment IS NOT NULL AND f.comment <> '' ORDER BY f.id DESC LIMIT 10");
?>
<div class="card"><div class="card-head"><h2>Average rating by faculty and subject</h2><span class="muted">Student names are not shown</span></div>
<?php if (!$rows): ?><p class="empty">No feedback has been submitted yet.</p><?php else: chart_hbars(array_map(fn($r) => [$r['faculty'] . ' · ' . mb_strimwidth($r['subject'], 0, 18, '…'), $r['avg_rating']], $rows), ' / 5'); endif; ?></div>
<div class="card"><div class="card-head"><h2>Recent comments</h2></div>
<?php if (!$comments): ?><p class="empty">No comments yet.</p><?php endif; ?>
<?php foreach ($comments as $c): ?><div class="notice-line"><strong><?= (int)$c['rating'] ?>/5</strong> <span class="muted">· <?= e($c['who']) ?> · <?= e(date('d M', strtotime($c['created_at']))) ?></span><br><?= e($c['comment']) ?></div><?php endforeach; ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
