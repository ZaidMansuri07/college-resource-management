<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$pageTitle = 'Holidays';
include __DIR__ . '/../includes/header.php';
echo '<p class="muted">On a holiday the timetable shows no lectures and faculty cannot mark attendance.</p>';
crud([
    'table' => 'holidays', 'title' => 'Holidays', 'singular' => 'Holiday',
    'fields' => [
        'hdate' => ['label' => 'Date', 'type' => 'date', 'required' => true],
        'title' => ['label' => 'Holiday name', 'required' => true],
    ],
    'columns' => ['hdate' => 'Date', 'day' => 'Day', 'title' => 'Holiday'],
    'list_sql' => "SELECT id, hdate, DAYNAME(hdate) AS day, title FROM holidays ORDER BY hdate DESC",
]);
include __DIR__ . '/../includes/footer.php';
