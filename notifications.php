<?php
/**
 * Any signed-in user: list of in-app notifications. Opening the page marks them as read.
 */
require_once __DIR__ . '/includes/auth.php';
if (!current_user()) redirect(url('login.php'));

use App\Services\Container;

$u = current_user();
$service = Container::notifications();
$items = $service->latest((int)$u['id'], 60);
$service->markAllRead((int)$u['id']);

$pageTitle = 'Notifications';
include __DIR__ . '/includes/header.php';
?>
<div class="card"><div class="card-head"><h2>Recent notifications</h2></div>
<?php if (!$items): ?><p class="empty">Nothing yet. You will be told here when a booking, leave or issue you raised changes.</p><?php endif; ?>
<?php foreach ($items as $n): ?>
  <div class="notice-line<?= $n['is_read'] ? '' : ' unread' ?>">
    <?php if ($n['link']): ?><a href="<?= e(url($n['link'])) ?>"><?= e($n['message']) ?></a><?php else: ?><?= e($n['message']) ?><?php endif; ?>
    <span class="muted"> · <?= e(date('d M Y H:i', strtotime($n['created_at']))) ?></span></div>
<?php endforeach; ?></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
