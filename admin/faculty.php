<?php
require_once __DIR__ . "/../includes/auth.php";
require_role("admin");
$pageTitle = "Faculty";
include __DIR__ . "/../includes/header.php";
crud([
    'table' => 'faculty', 'title' => 'Faculty', 'singular' => 'Faculty member', 'user_role' => 'faculty',
    'fields' => [
        'department_id' => ['label' => 'Department', 'type' => 'select', 'options' => 'SELECT id, name FROM departments ORDER BY name'],
        'designation' => ['label' => 'Designation'],
        'phone' => ['label' => 'Phone'],
    ],
    'columns' => ['name' => 'Name', 'email' => 'Email', 'department' => 'Department', 'designation' => 'Designation', 'phone' => 'Phone', 'account' => 'Account'],
    'list_sql' => "SELECT t.id, u.name, u.email, d.name AS department, t.designation, t.phone, IF(u.status = 'active', 'Active', 'Inactive') AS account FROM faculty t JOIN users u ON u.id = t.user_id LEFT JOIN departments d ON d.id = t.department_id ORDER BY u.name",
]);
include __DIR__ . '/../includes/footer.php';
