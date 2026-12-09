<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('student');
$pageTitle = 'My timetable';
include __DIR__ . '/../includes/header.php';
$s = current_student();
$items = tt_items("t.semester_id = ?", [(int)$s['semester_id']], 'student');
if (!$items) echo '<div class="alert alert-info">Your class timetable has not been published yet.</div>';
render_timetable($items);
echo '<p style="margin-top:16px"><button class="btn" onclick="window.print()">Print</button></p>';
include __DIR__ . '/../includes/footer.php';
