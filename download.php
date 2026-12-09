<?php
/**
 * Serves an uploaded note only to people allowed to see it:
 * the admin, the faculty member who uploaded it, and students of that subject's class.
 * Files in uploads/notes are blocked from direct access (.htaccess and router.php).
 */
require_once __DIR__ . '/includes/auth.php';

$u = current_user();
if (!$u) redirect(url('login.php'));

$note = q1("SELECT n.*, s.semester_id, f.user_id AS owner_user FROM notes n JOIN subjects s ON s.id = n.subject_id JOIN faculty f ON f.id = n.faculty_id WHERE n.id = ?", [(int)($_GET['id'] ?? 0)]);
$allowed = false;
if ($note) {
    if ($u['role'] === 'admin') {
        $allowed = true;
    } elseif ($u['role'] === 'faculty') {
        $allowed = (int)$note['owner_user'] === (int)$u['id']
            || (bool)qv("SELECT 1 FROM faculty_subjects fs JOIN faculty f ON f.id = fs.faculty_id WHERE f.user_id = ? AND fs.subject_id = ?", [$u['id'], $note['subject_id']]);
    } else {
        $st = current_student();
        $allowed = $st && (int)$st['semester_id'] === (int)$note['semester_id'];
    }
}
$path = $note ? BASE_PATH . '/uploads/notes/' . basename($note['file_name']) : '';
if (!$allowed || !is_file($path)) {
    http_response_code(404);
    exit('File not found.');
}

while (ob_get_level() > 0) { ob_end_clean(); }
$name = preg_replace('/[^A-Za-z0-9._ -]/', '_', $note['original_name']);
header('Content-Type: application/octet-stream');
header('Content-Length: ' . filesize($path));
header('Content-Disposition: attachment; filename="' . $name . '"');
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;
