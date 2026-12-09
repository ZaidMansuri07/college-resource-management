<?php
require_once __DIR__ . "/../includes/auth.php";
require_role("admin");
$pageTitle = "Classrooms";
include __DIR__ . "/../includes/header.php";
crud([
    'table' => 'classrooms', 'title' => 'Classrooms', 'singular' => 'Classroom',
    'fields' => [
        'name' => ['label' => 'Room name', 'required' => true],
        'capacity' => ['label' => 'Seating capacity', 'type' => 'number', 'default' => 60, 'required' => true],
        'type' => ['label' => 'Type', 'type' => 'select', 'options' => ['Lecture Hall' => 'Lecture Hall', 'Laboratory' => 'Laboratory', 'Seminar Room' => 'Seminar Room'], 'required' => true],
    ],
    'columns' => ['name' => 'Room', 'capacity' => 'Capacity', 'type' => 'Type'],
    'list_sql' => "SELECT id, name, capacity, type FROM classrooms ORDER BY name",
]);
include __DIR__ . '/../includes/footer.php';
