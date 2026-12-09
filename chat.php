<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/chatbot.php';
while (ob_get_level() > 0) { ob_end_clean(); }
header('Content-Type: application/json; charset=utf-8');
if (!current_user()) { http_response_code(401); echo json_encode(['reply' => 'Your session ended. Please sign in again.']); exit; }
$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in) || !hash_equals($_SESSION['csrf'] ?? '', (string)($in['csrf'] ?? ''))) { http_response_code(419); echo json_encode(['reply' => 'Please refresh the page and try again.']); exit; }
$msg = trim((string)($in['message'] ?? ''));
if ($msg === '') { echo json_encode(['reply' => 'Please type a question.']); exit; }
if (mb_strlen($msg) > 500) { $msg = mb_substr($msg, 0, 500); }
try {
    $reply = chatbot_reply($msg);
} catch (Throwable $ex) {
    $reply = 'Sorry, something went wrong while looking that up.';
}
echo json_encode(['reply' => $reply], JSON_UNESCAPED_UNICODE);
