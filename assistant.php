<?php
require_once __DIR__ . '/includes/auth.php';
if (!current_user()) { redirect(url('login.php')); }
$pageTitle = 'Assistant';
$noChatWidget = true;
include __DIR__ . '/includes/header.php';
$ai = defined('CLAUDE_API_KEY') && CLAUDE_API_KEY !== '';
?>
<div class="card">
  <div class="card-head"><h2>College assistant</h2><span class="badge"><?= $ai ? 'AI mode: Claude' : 'Built-in answers' ?></span></div>
  <p class="muted">Ask about attendance, timetable, marks, notices, holidays<?= current_user()['role'] === 'admin' ? ', free rooms and counts' : '' ?>. The assistant only sees your own data.<?= $ai ? '' : ' To enable Claude-powered answers, set CLAUDE_API_KEY in config/local.php (or as an environment variable).' ?></p>
  <?php $embedded = true; include __DIR__ . '/includes/chat_box.php'; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
