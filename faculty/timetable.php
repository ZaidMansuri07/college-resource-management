<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('faculty');
$pageTitle = 'My timetable';
include __DIR__ . '/../includes/header.php';
$f = current_faculty();
$items = tt_items("t.faculty_id = ?", [(int)$f['id']], 'faculty');
if (!$items) echo '<div class="alert alert-info">Your timetable has not been generated yet. Ask the admin to generate it.</div>';
render_timetable($items);
echo '<p style="margin-top:16px"><button class="btn" onclick="window.print()">Print</button></p>';
include __DIR__ . '/../includes/footer.php';
