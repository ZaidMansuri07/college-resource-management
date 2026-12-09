<?php
require_once __DIR__ . "/../includes/auth.php";
require_role("admin");
$pageTitle = "Subjects";
include __DIR__ . "/../includes/header.php";
crud([
    'table' => 'subjects', 'title' => 'Subjects', 'singular' => 'Subject',
    'fields' => [
        'semester_id' => ['label' => 'Course and semester', 'type' => 'select', 'options' => SEM_SQL, 'required' => true],
        'code' => ['label' => 'Subject code', 'required' => true],
        'name' => ['label' => 'Subject name', 'required' => true],
        'credits' => ['label' => 'Credits (also = periods per week)', 'type' => 'number', 'default' => 3, 'required' => true],
    ],
    'columns' => ['code' => 'Code', 'name' => 'Subject', 'class' => 'Class', 'credits' => 'Credits'],
    'list_sql' => "SELECT s.id, s.code, s.name, CONCAT(c.name, ' - ', sem.name) AS class, s.credits FROM subjects s JOIN semesters sem ON sem.id = s.semester_id JOIN courses c ON c.id = sem.course_id ORDER BY c.name, sem.number, s.code",
]);
include __DIR__ . '/../includes/footer.php';
