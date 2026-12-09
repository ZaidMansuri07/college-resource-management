<?php
/**
 * Step 3 of the password reset: the user opens the one-time link from the admin and chooses a new password.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/public_layout.php';

use App\Core\ValidationException;
use App\Services\Container;
use App\Services\PasswordResetService;

$token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
$resets = Container::passwordResets();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $resets->complete($token, (string)($_POST['password'] ?? ''), (string)($_POST['confirm'] ?? ''));
        log_activity('password_reset', 'Password reset completed');
        flash('success', 'Your password was changed. Sign in with the new password.');
        redirect(url('login.php'));
    } catch (ValidationException $ex) {
        $error = $ex->getMessage();
    }
}
$row = $resets->findValid($token);

public_page_start('Choose a new password');
?>
<form method="post">
    <h2>Choose a new password</h2>
    <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?php if (!$row): ?>
        <div class="alert alert-error" role="alert">This link is invalid, already used, or expired. Ask the admin for a new one.</div>
        <p><a class="btn btn-block" href="<?= url('login.php') ?>">Back to sign in</a></p>
    <?php else: ?>
        <p class="muted">Account: <strong><?= e($row['name']) ?></strong> (<?= e($row['email']) ?>)</p>
        <?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
        <label>New password <small>(at least <?= PasswordResetService::MIN_PASSWORD ?> characters, with a letter and a number)</small>
            <input type="password" name="password" minlength="<?= PasswordResetService::MIN_PASSWORD ?>" required autocomplete="new-password" autofocus></label>
        <label>Confirm new password<input type="password" name="confirm" minlength="<?= PasswordResetService::MIN_PASSWORD ?>" required autocomplete="new-password"></label>
        <button class="btn btn-primary btn-block" type="submit">Save new password</button>
    <?php endif; ?>
</form>
<?php public_page_end();
