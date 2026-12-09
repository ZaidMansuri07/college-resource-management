<?php
require_once __DIR__ . "/../includes/auth.php";
require_role("admin");
$pageTitle = "Departments";
include __DIR__ . "/../includes/header.php";
crud([
    'table' => 'departments', 'title' => 'Departments', 'singular' => 'Department',
    'fields' => [
        'name' => ['label' => 'Department name', 'required' => true],
        'code' => ['label' => 'Short code', 'required' => true],
    ],
    'columns' => ['name' => 'Department', 'code' => 'Code', 'courses' => 'Courses'],
    'list_sql' => "SELECT d.id, d.name, d.code, (SELECT COUNT(*) FROM courses c WHERE c.department_id = d.id) AS courses FROM departments d ORDER BY d.name",
]);
include __DIR__ . '/../includes/footer.php';
