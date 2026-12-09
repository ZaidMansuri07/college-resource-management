<?php
require_once __DIR__ . "/../includes/auth.php";
require_role("admin");
$pageTitle = "Faculty subjects";
include __DIR__ . "/../includes/header.php";
echo '<p class="muted">Assign each subject to the faculty member who teaches it. The timetable generator uses the first faculty member listed for a subject.</p>';
crud([
    'table' => 'faculty_subjects', 'title' => 'Faculty subjects', 'singular' => 'Assignment',
    'fields' => [
        'faculty_id' => ['label' => 'Faculty member', 'type' => 'select', 'options' => 'SELECT f.id, u.name FROM faculty f JOIN users u ON u.id = f.user_id ORDER BY u.name', 'required' => true],
        'subject_id' => ['label' => 'Subject', 'type' => 'select', 'options' => "SELECT id, CONCAT(code, ' - ', name) FROM subjects ORDER BY code", 'required' => true],
    ],
    'columns' => ['faculty' => 'Faculty', 'subject' => 'Subject', 'class' => 'Class'],
    'list_sql' => "SELECT fs.id, u.name AS faculty, CONCAT(s.code, ' - ', s.name) AS subject, CONCAT(c.name, ' - ', sem.name) AS class FROM faculty_subjects fs JOIN faculty f ON f.id = fs.faculty_id JOIN users u ON u.id = f.user_id JOIN subjects s ON s.id = fs.subject_id JOIN semesters sem ON sem.id = s.semester_id JOIN courses c ON c.id = sem.course_id ORDER BY u.name, s.code",
]);
include __DIR__ . '/../includes/footer.php';
