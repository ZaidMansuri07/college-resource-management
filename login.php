<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if (current_user()) { redirect(url(current_user()['role'] . '/dashboard.php')); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim($_POST['email'] ?? '');
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $since = date('Y-m-d H:i:s', time() - 15 * 60);
    try { $fails = (int)qv("SELECT COUNT(*) FROM login_attempts WHERE email = ? AND created_at >= ?", [$email, $since]); } catch (Throwable $x) { $fails = 0; }   // table missing on an old database
    if ($fails >= 5) {
        $error = 'Too many failed attempts. Please wait 15 minutes and try again.';
    } else {
        $user = q1("SELECT * FROM users WHERE email = ? AND status = 'active'", [$email]);
        if ($user && password_verify($_POST['password'] ?? '', $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)$user['id'], 'name' => $user['name'], 'role' => $user['role']];
            try { $pdo->prepare("DELETE FROM login_attempts WHERE email = ?")->execute([$email]); } catch (Throwable $x) {}
            log_activity('login', $user['role'] . ' signed in');
            redirect(url($user['role'] . '/dashboard.php'));
        }
        try { $pdo->prepare("INSERT INTO login_attempts (email, ip, created_at) VALUES (?, ?, ?)")->execute([$email, $ip, date('Y-m-d H:i:s')]); } catch (Throwable $x) {}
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
        <p>Timetables, classrooms, faculty workload and attendance in one place.</p>
        <ul class="demo">
            <li><strong>Admin</strong> admin@college.test</li>
            <li><strong>Faculty</strong> meera@college.test</li>
            <li><strong>Student</strong> aarav@student.test</li>
            <li>Demo password for all: <strong>password</strong></li>
        </ul>
    </section>
    <section class="login-form">
        <form method="post">
            <h2>Sign in</h2>
            <?php if (!empty($_SESSION['flash'])) show_flash(); ?>
            <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
            <?= csrf_field() ?>
            <label>Email<input type="email" name="email" required autofocus value="<?= e($_POST['email'] ?? '') ?>"></label>
            <label>Password<input type="password" name="password" required></label>
            <button class="btn btn-primary btn-block" type="submit">Sign in</button>
        </form>
    </section>
</div>
</body>
</html>
