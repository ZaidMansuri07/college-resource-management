<?php
require_once __DIR__ . "/../includes/auth.php";
require_role("admin");
$pageTitle = "Courses";
include __DIR__ . "/../includes/header.php";
crud([
    'table' => 'courses', 'title' => 'Courses', 'singular' => 'Course',
    'fields' => [
        'department_id' => ['label' => 'Department', 'type' => 'select', 'options' => 'SELECT id, name FROM departments ORDER BY name', 'required' => true],
        'name' => ['label' => 'Course name', 'required' => true],
        'duration_years' => ['label' => 'Duration (years)', 'type' => 'number', 'default' => 4, 'required' => true],
    ],
    'columns' => ['name' => 'Course', 'department' => 'Department', 'duration_years' => 'Years'],
    'list_sql' => "SELECT c.id, c.name, d.name AS department, c.duration_years FROM courses c JOIN departments d ON d.id = c.department_id ORDER BY d.name, c.name",
]);
include __DIR__ . '/../includes/footer.php';
