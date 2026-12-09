<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        if (($_POST['do'] ?? '') === 'settings') {
            $st = $pdo->prepare("INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)");
            foreach (['college_name', 'academic_year', 'min_attendance', 'attendance_lock_days'] as $k) {
                $v = trim($_POST[$k] ?? '');
                if ($v === '') throw new RuntimeException('All settings are required.');
                $st->execute([$k, $v]);
            }
            flash('success', 'Settings saved.');
        } else {
            $u = current_user();
            $row = q1("SELECT password FROM users WHERE id = ?", [$u['id']]);
            if (!password_verify($_POST['current'] ?? '', $row['password'])) throw new RuntimeException('Current password is incorrect.');
            \App\Services\PasswordResetService::assertStrongPassword((string)($_POST['new'] ?? ''), (string)($_POST['confirm'] ?? ''));
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($_POST['new'], PASSWORD_DEFAULT), $u['id']]);
            flash('success', 'Password changed.');
        }
    } catch (Throwable $ex) { flash('error', $ex->getMessage()); }
    redirect('settings.php');
}

$pageTitle = 'Settings';
include __DIR__ . '/../includes/header.php';
?>
<div class="grid-2">
  <div class="card"><div class="card-head"><h2>College</h2></div>
    <form method="post" class="form-grid one"><?= csrf_field() ?><input type="hidden" name="do" value="settings">
      <label>College name<input type="text" name="college_name" value="<?= e(setting('college_name')) ?>" required></label>
      <label>Academic year<input type="text" name="academic_year" value="<?= e(setting('academic_year')) ?>" required></label>
      <label>Minimum attendance (%)<input type="number" name="min_attendance" min="1" max="100" value="<?= e(setting('min_attendance', 75)) ?>" required></label>
      <label>Faculty can edit attendance up to (days back)<input type="number" name="attendance_lock_days" min="0" max="365" value="<?= e(setting('attendance_lock_days', 7)) ?>" required></label>
      <div class="form-actions"><button class="btn btn-primary" type="submit">Save settings</button></div>
    </form></div>
  <div class="card"><div class="card-head"><h2>Change your password</h2></div>
    <form method="post" class="form-grid one"><?= csrf_field() ?><input type="hidden" name="do" value="password">
      <label>Current password<input type="password" name="current" required></label>
      <label>New password <small>(8+ characters, a letter and a number)</small><input type="password" name="new" minlength="8" required autocomplete="new-password"></label>
      <label>Confirm new password<input type="password" name="confirm" minlength="8" required autocomplete="new-password"></label>
      <div class="form-actions"><button class="btn btn-primary" type="submit">Change password</button></div>
    </form></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
