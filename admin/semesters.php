<?php
require_once __DIR__ . "/../includes/auth.php";
require_role("admin");
$pageTitle = "Semesters";
include __DIR__ . "/../includes/header.php";
crud([
    'table' => 'semesters', 'title' => 'Semesters', 'singular' => 'Semester',
    'fields' => [
        'course_id' => ['label' => 'Course', 'type' => 'select', 'options' => 'SELECT id, name FROM courses ORDER BY name', 'required' => true],
        'number' => ['label' => 'Semester number', 'type' => 'number', 'required' => true],
        'name' => ['label' => 'Display name (e.g. Semester 3)', 'required' => true],
    ],
    'columns' => ['course' => 'Course', 'number' => 'No.', 'name' => 'Name', 'students' => 'Students'],
    'list_sql' => "SELECT s.id, c.name AS course, s.number, s.name, (SELECT COUNT(*) FROM students st WHERE st.semester_id = s.id) AS students FROM semesters s JOIN courses c ON c.id = s.course_id ORDER BY c.name, s.number",
]);
include __DIR__ . '/../includes/footer.php';
