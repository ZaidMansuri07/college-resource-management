</main>
<footer class="foot"><?= e(setting('college_name', 'College Resource Management')) ?> · <?= e(setting('academic_year', '')) ?></footer>
</div>
</div>
<?php if (current_user() && empty($noChatWidget)): ?>
<button type="button" id="chatToggle" class="chat-fab" aria-label="Open assistant">Ask AI</button>
<?php include __DIR__ . '/chat_box.php'; ?>
<?php endif; ?>
<script src="<?= url('assets/js/script.js') ?>"></script>
<script src="<?= url('assets/js/chat.js') ?>"></script>
</body>
</html>
