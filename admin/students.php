<?php
require_once __DIR__ . "/../includes/auth.php";
require_role("admin");
$pageTitle = "Students";
include __DIR__ . "/../includes/header.php";
crud([
    'table' => 'students', 'title' => 'Students', 'singular' => 'Student', 'user_role' => 'student',
    'fields' => [
        'roll_no' => ['label' => 'Roll number', 'required' => true],
        'semester_id' => ['label' => 'Course and semester', 'type' => 'select', 'options' => SEM_SQL, 'required' => true],
        'phone' => ['label' => 'Phone'],
    ],
    'columns' => ['roll_no' => 'Roll no.', 'name' => 'Name', 'email' => 'Email', 'class' => 'Class', 'phone' => 'Phone', 'account' => 'Account'],
    'list_sql' => "SELECT t.id, t.roll_no, u.name, u.email, CONCAT(c.name, ' - ', sem.name) AS class, t.phone, IF(u.status = 'active', 'Active', 'Inactive') AS account FROM students t JOIN users u ON u.id = t.user_id JOIN semesters sem ON sem.id = t.semester_id JOIN courses c ON c.id = sem.course_id ORDER BY t.roll_no",
]);
include __DIR__ . '/../includes/footer.php';
