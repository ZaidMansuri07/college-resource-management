<?php
/**
 * Sign-in page. Blocks an email after 5 wrong passwords in 15 minutes and an IP after 20.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

use App\Services\Container;

if (current_user()) { redirect(url(current_user()['role'] . '/dashboard.php')); }

const LOGIN_MAX_PER_EMAIL = 5;
const LOGIN_MAX_PER_IP = 20;
const LOGIN_WINDOW_SECONDS = 15 * 60;

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim($_POST['email'] ?? '');
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $limiter = Container::rateLimiter();
    if ($limiter->tooMany('login', $email, LOGIN_MAX_PER_EMAIL, LOGIN_WINDOW_SECONDS)
        || $limiter->tooMany('login-ip', $ip, LOGIN_MAX_PER_IP, LOGIN_WINDOW_SECONDS)) {
        $error = 'Too many failed attempts. Please wait 15 minutes and try again.';
    } else {
        $user = q1("SELECT * FROM users WHERE email = ? AND status = 'active'", [$email]);
        if ($user && password_verify($_POST['password'] ?? '', $user['password'])) {
            session_regenerate_id(true);                       // new session id: stops session fixation
            $_SESSION['user'] = ['id' => (int)$user['id'], 'name' => $user['name'], 'role' => $user['role']];
            $limiter->clear('login', $email);
            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($_POST['password'], PASSWORD_DEFAULT), $user['id']]);
            }
            log_activity('login', $user['role'] . ' signed in');
            redirect(url($user['role'] . '/dashboard.php'));
        }
        $limiter->hit('login', $email);
        $limiter->hit('login-ip', $ip);
        $error = 'Email or password is incorrect.';
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign in · <?= e(setting('college_name', 'College Resource Management')) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Schibsted+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body class="login-body">
<div class="login">
    <section class="login-board">
        <span class="brand-mark">CR</span>
        <h1><?= e(setting('college_name', 'College Resource Management')) ?></h1>
        <p>Rooms, labs, equipment, timetables, faculty workload and attendance in one place.</p>
        <?php if (APP_DEMO): ?>
        <ul class="demo">
            <li><strong>Admin</strong> admin@college.test</li>
            <li><strong>Faculty</strong> meera@college.test</li>
            <li><strong>Student</strong> aarav@student.test</li>
            <li>Demo password for all: <strong>password</strong></li>
        </ul>
        <?php endif; ?>
    </section>
    <section class="login-form">
        <form method="post">
            <h2>Sign in</h2>
            <?php if (!empty($_SESSION['flash'])) show_flash(); ?>
            <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
            <?= csrf_field() ?>
            <label>Email<input type="email" name="email" required autofocus autocomplete="username" value="<?= e($_POST['email'] ?? '') ?>"></label>
            <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
            <button class="btn btn-primary btn-block" type="submit">Sign in</button>
            <p class="login-help"><a href="<?= url('forgot_password.php') ?>">Forgot password?</a></p>
        </form>
    </section>
</div>
</body>
</html>
