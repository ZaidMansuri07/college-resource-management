<?php
require_once __DIR__ . "/../includes/auth.php";
require_role("admin");
$pageTitle = "Time slots";
include __DIR__ . "/../includes/header.php";
crud([
    'table' => 'timeslots', 'title' => 'Time slots', 'singular' => 'Time slot',
    'fields' => [
        'day' => ['label' => 'Day', 'type' => 'select', 'options' => ['Mon' => 'Monday', 'Tue' => 'Tuesday', 'Wed' => 'Wednesday', 'Thu' => 'Thursday', 'Fri' => 'Friday', 'Sat' => 'Saturday'], 'required' => true],
        'start_time' => ['label' => 'Starts', 'type' => 'time', 'required' => true],
        'end_time' => ['label' => 'Ends', 'type' => 'time', 'required' => true],
    ],
    'columns' => ['day' => 'Day', 'start' => 'Starts', 'finish' => 'Ends'],
    'list_sql' => "SELECT id, day, LEFT(start_time, 5) AS start, LEFT(end_time, 5) AS finish FROM timeslots ORDER BY FIELD(day,'Mon','Tue','Wed','Thu','Fri','Sat'), start_time",
]);
include __DIR__ . '/../includes/footer.php';
