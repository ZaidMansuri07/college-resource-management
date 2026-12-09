<?php
// Chat panel markup. Expects $embedded (bool) to be set before including; defaults to false.
$embedded = !empty($embedded);
$role = current_user()['role'];
$chips = [
    'student' => ['How is my attendance?', 'How many classes can I miss?', 'Classes today', 'Next class', 'My marks'],
    'faculty' => ['Lectures today', 'Low attendance students', 'My subjects', 'Is my leave approved?'],
    'admin' => ['Free rooms now', 'Who has low attendance?', 'How many students?', 'Pending leave requests'],
][$role];
$hello = 'Hi ' . current_user()['name'] . '! I am your college assistant. Ask me about attendance, timetable, notices and holidays.';
?>
<div id="chatBox" class="chat-box<?= $embedded ? ' embedded open' : '' ?>" data-url="<?= e(url('chat.php')) ?>" data-csrf="<?= e(csrf_token()) ?>" data-hello="<?= e($hello) ?>">
  <div class="chat-head"><strong>Assistant</strong><button type="button" id="chatClose" aria-label="Close">&times;</button></div>
  <div id="chatLog" class="chat-log" aria-live="polite"></div>
  <div class="chat-chips">
    <?php foreach ($chips as $c): ?><button type="button" class="chip-btn"><?= e($c) ?></button><?php endforeach; ?>
  </div>
  <form id="chatForm" class="chat-form" autocomplete="off">
    <input id="chatInput" type="text" maxlength="500" placeholder="Type your question…" aria-label="Your question">
    <button class="btn btn-primary" type="submit">Send</button>
  </form>
</div>
