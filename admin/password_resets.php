<?php
/**
 * Admin: handle "forgot password" requests. After checking who the person is, generate a one-time link
 * (valid 60 minutes) and hand it over. The link is shown only once and only its hash is stored.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

use App\Core\ValidationException;
use App\Services\Container;
use App\Services\PasswordResetService;

$resets = Container::passwordResets();
$link = null; $linkFor = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        if (($_POST['do'] ?? '') === 'user') {
            $user = q1("SELECT id, name FROM users WHERE email = ?", [trim($_POST['email'] ?? '')]);
            if (!$user) throw new ValidationException('No account uses that email.');
            $token = $resets->issueForUser((int)$user['id']);
            $linkFor = $user['name'];
        } else {
            $row = q1("SELECT r.id, u.name FROM password_resets r JOIN users u ON u.id = r.user_id WHERE r.id = ?", [(int)($_POST['id'] ?? 0)]);
            if (!$row) throw new ValidationException('Request not found.');
            $token = $resets->issue((int)$row['id']);
            $linkFor = $row['name'];
        }
        if (APP_URL !== '') {
            $link = rtrim(APP_URL, '/') . '/reset_password.php?token=' . $token;
        } else {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $link = $scheme . '://' . $_SERVER['HTTP_HOST'] . url('reset_password.php?token=' . $token);
        }
        log_activity('password_reset', 'Reset link issued for ' . $linkFor);
    } catch (ValidationException $ex) {
        flash('error', $ex->getMessage());
        redirect('password_resets.php');
    }
}

$pageTitle = 'Password resets';
include __DIR__ . '/../includes/header.php';
$rows = $resets->openRequests();
?>
<?php if ($link): ?>
<div class="alert alert-success"><strong>One-time link for <?= e($linkFor) ?></strong> (valid <?= PasswordResetService::LINK_MINUTES ?> minutes, shown only now). Give it to the person directly:
  <input type="text" readonly value="<?= e($link) ?>" onclick="this.select()" style="margin-top:8px" aria-label="Reset link"></div>
<?php endif; ?>
<div class="card"><div class="card-head"><h2>Requests from the sign-in page</h2><span class="muted">Check the person's identity before you issue a link.</span></div>
<div class="table-wrap"><table class="table"><thead><tr><th>User</th><th>Role</th><th>Asked</th><th>Status</th><th class="right">Action</th></tr></thead><tbody>
<?php if (!$rows): ?><tr><td colspan="5" class="empty">No open requests.</td></tr><?php endif; ?>
<?php foreach ($rows as $r): ?>
  <tr><td><strong><?= e($r['name']) ?></strong><br><small class="muted"><?= e($r['email']) ?></small></td><td><?= e(ucfirst($r['role'])) ?></td>
    <td><?= e(date('d M Y H:i', strtotime($r['created_at']))) ?></td>
    <td><?= status_badge($r['status']) ?><?= $r['status'] === 'issued' ? '<br><small class="muted">expires ' . e(date('H:i', strtotime($r['expires_at']))) . '</small>' : '' ?></td>
    <td class="right"><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-primary" type="submit"><?= $r['status'] === 'issued' ? 'New link' : 'Generate link' ?></button></form></td></tr>
<?php endforeach; ?></tbody></table></div></div>
<div class="card"><div class="card-head"><h2>Reset someone's password directly</h2></div>
<form method="post" class="filters"><?= csrf_field() ?><input type="hidden" name="do" value="user">
  <label>Email<input type="email" name="email" required></label><button class="btn btn-accent" type="submit">Generate link</button></form></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
