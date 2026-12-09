<?php
// Database health check for setup. Open http://localhost/college-resource-management/check.php
// Works only from this computer (localhost) or when APP_DEBUG is on, so it never leaks details on a live server.
require_once __DIR__ . '/config/db.php';
if (!APP_DEBUG && !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(404); exit('Not found'); }

$expected = [
    'users' => ['id', 'name', 'email', 'password', 'role', 'status'],
    'settings' => ['skey', 'svalue'],
    'departments' => ['id', 'name', 'code'],
    'courses' => ['id', 'department_id', 'name', 'duration_years'],
    'semesters' => ['id', 'course_id', 'number', 'name'],
    'subjects' => ['id', 'semester_id', 'code', 'name', 'credits', 'needs_lab'],
    'faculty' => ['id', 'user_id', 'department_id', 'designation', 'phone'],
    'students' => ['id', 'user_id', 'semester_id', 'roll_no', 'phone'],
    'classrooms' => ['id', 'name', 'capacity', 'type'],
    'timeslots' => ['id', 'day', 'start_time', 'end_time'],
    'faculty_subjects' => ['id', 'faculty_id', 'subject_id'],
    'timetable' => ['id', 'semester_id', 'subject_id', 'faculty_id', 'classroom_id', 'timeslot_id'],
    'attendance' => ['id', 'student_id', 'subject_id', 'faculty_id', 'att_date', 'status'],
    'notes' => ['id', 'faculty_id', 'subject_id', 'title', 'description', 'file_name', 'original_name', 'created_at'],
    'notices' => ['id', 'author_id', 'title', 'body', 'audience', 'semester_id', 'created_at'],
    'holidays' => ['id', 'hdate', 'title'],
    'leave_requests' => ['id', 'faculty_id', 'from_date', 'to_date', 'reason', 'status', 'admin_note'],
    'attendance_codes' => ['id', 'faculty_id', 'subject_id', 'att_date', 'code', 'expires_at'],
    'attendance_checkins' => ['id', 'code_id', 'student_id'],
    'marks' => ['id', 'student_id', 'subject_id', 'exam_name', 'marks', 'max_marks'],
    'feedback' => ['id', 'student_id', 'subject_id', 'faculty_id', 'rating', 'comment'],
    'activity_log' => ['id', 'user_id', 'action', 'detail', 'ip'],
    'room_bookings' => ['id', 'classroom_id', 'requested_by', 'title', 'booking_date', 'start_time', 'end_time', 'attendees', 'status'],
    'assets' => ['id', 'asset_tag', 'name', 'category', 'classroom_id', 'status', 'warranty_until'],
    'maintenance_tickets' => ['id', 'classroom_id', 'asset_id', 'reported_by', 'title', 'priority', 'status', 'resolved_at'],
    'substitutions' => ['id', 'timetable_id', 'sub_date', 'original_faculty_id', 'substitute_faculty_id'],
    'notifications' => ['id', 'user_id', 'message', 'link', 'is_read'],
    'password_resets' => ['id', 'user_id', 'token_hash', 'status', 'expires_at'],
    'rate_limit_hits' => ['id', 'bucket', 'hit_key', 'created_at'],
];
$have = [];
foreach ($pdo->query("SELECT TABLE_NAME AS t, COLUMN_NAME AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()")->fetchAll() as $r) {
    $have[strtolower($r['t'])][] = strtolower($r['c']);
}
$problems = 0;
function h($s) { return htmlspecialchars((string)$s); }
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Database check</title>
<style>body{font-family:Arial,sans-serif;max-width:820px;margin:30px auto;padding:0 16px;color:#16231f}table{border-collapse:collapse;width:100%}td,th{border:1px solid #d9e2de;padding:8px;text-align:left}th{background:#17302c;color:#fff}.ok{color:#1d7a46;font-weight:700}.bad{color:#b3261e;font-weight:700}code{background:#eef2f0;padding:2px 5px;border-radius:4px}</style></head><body>
<h1>Database check</h1>
<p>PHP <?= h(PHP_VERSION) ?> &middot; time zone <?= h(date_default_timezone_get()) ?> &middot; database <code><?= h(DB_NAME) ?></code> &middot; base URL <code><?= h(BASE_URL ?: '/') ?></code></p>
<table><tr><th>Table</th><th>Status</th><th>Rows</th></tr>
<?php foreach ($expected as $table => $cols):
    if (!isset($have[$table])) { $problems++; echo '<tr><td>' . h($table) . '</td><td class="bad">Table is missing</td><td>-</td></tr>'; continue; }
    $missing = array_diff($cols, $have[$table]);
    if ($missing) { $problems++; echo '<tr><td>' . h($table) . '</td><td class="bad">Missing column(s): ' . h(implode(', ', $missing)) . '</td><td>-</td></tr>'; continue; }
    $count = (int)$pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
    echo '<tr><td>' . h($table) . '</td><td class="ok">OK</td><td>' . $count . '</td></tr>';
endforeach; ?>
</table>
<?php if ($problems): ?>
<p class="bad"><?= $problems ?> problem(s) found.</p>
<p><strong>Fix:</strong> on an older database run <code>database/upgrade_v9.sql</code> (keeps your data), or in phpMyAdmin choose <em>Import</em> and import <code>database/college_resource_management.sql</code> again. It drops and recreates every table with the demo data (your old data in these tables is replaced).</p>
<?php else: ?>
<p class="ok">All tables and columns are correct.</p>
<p><a href="login.php">Go to login</a></p>
<?php endif; ?>
<p style="color:#777">This page answers only on localhost (or with APP_DEBUG on).</p>
</body></html>
