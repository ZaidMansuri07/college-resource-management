<?php
/**
 * Step 1 of the password reset: the user asks for help. The admin is notified.
 * The reply is the same whether or not the email exists, so nobody can probe for accounts.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/public_layout.php';

use App\Services\Container;

if (current_user()) { redirect(url(current_user()['role'] . '/dashboard.php')); }

$sent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $limiter = Container::rateLimiter();
    if (!$limiter->tooMany('reset-request', $ip, 5, 3600)) {
        $limiter->hit('reset-request', $ip);
        Container::passwordResets()->request((string)($_POST['email'] ?? ''));
    }
    $sent = true;
}

public_page_start('Forgot password');
?>
<form method="post">
    <h2>Forgot your password?</h2>
    <?php if ($sent): ?>
        <div class="alert alert-success" role="status">If that email belongs to an account, the admin has been told. Visit the college office (or contact the admin) with your ID; they will give you a one-time reset link.</div>
        <p><a class="btn btn-block" href="<?= url('login.php') ?>">Back to sign in</a></p>
    <?php else: ?>
        <p class="muted">Enter the email you sign in with. The admin will check it is you and give you a reset link.</p>
        <?= csrf_field() ?>
        <label>Email<input type="email" name="email" required autofocus></label>
        <button class="btn btn-primary btn-block" type="submit">Ask for a reset</button>
        <p class="login-help"><a href="<?= url('login.php') ?>">Back to sign in</a></p>
    <?php endif; ?>
</form>
<?php public_page_end();
