<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$pageTitle = 'Search';
include __DIR__ . '/../includes/header.php';
$term = trim($_GET['q'] ?? '');
?>
<form method="get" class="filters"><label>Search students, faculty, subjects and classrooms<input type="search" name="q" value="<?= e($term) ?>" placeholder="Name, e-mail, roll number or code" autofocus></label><button class="btn btn-primary" type="submit">Search</button></form>
<?php
if (mb_strlen($term) >= 2) {
    $like = '%' . $term . '%';
    $stu = q("SELECT st.roll_no, u.name, u.email, CONCAT(c.name, ' - ', sem.name) AS cls FROM students st JOIN users u ON u.id = st.user_id JOIN semesters sem ON sem.id = st.semester_id JOIN courses c ON c.id = sem.course_id WHERE u.name LIKE ? OR u.email LIKE ? OR st.roll_no LIKE ? ORDER BY st.roll_no LIMIT 30", [$like, $like, $like]);
    $fac = q("SELECT u.name, u.email, d.name AS dept FROM faculty f JOIN users u ON u.id = f.user_id LEFT JOIN departments d ON d.id = f.department_id WHERE u.name LIKE ? OR u.email LIKE ? ORDER BY u.name LIMIT 30", [$like, $like]);
    $sub = q("SELECT s.code, s.name, CONCAT(c.name, ' - ', sem.name) AS cls FROM subjects s JOIN semesters sem ON sem.id = s.semester_id JOIN courses c ON c.id = sem.course_id WHERE s.code LIKE ? OR s.name LIKE ? ORDER BY s.code LIMIT 30", [$like, $like]);
    $rooms = q("SELECT name, capacity, type FROM classrooms WHERE name LIKE ? ORDER BY name LIMIT 30", [$like]);
    $block = function ($title, $head, $rows, $link) {
        echo '<div class="card"><div class="card-head"><h2>' . e($title) . ' (' . count($rows) . ')</h2><a href="' . e($link) . '">Open list</a></div>';
        if (!$rows) { echo '<p class="empty">No matches.</p></div>'; return; }
        echo '<div class="table-wrap"><table class="table"><thead><tr>';
        foreach ($head as $h) echo '<th>' . e($h) . '</th>';
        echo '</tr></thead><tbody>';
        foreach ($rows as $r) { echo '<tr>'; foreach ($r as $v) echo '<td>' . e($v) . '</td>'; echo '</tr>'; }
        echo '</tbody></table></div></div>';
    };
    $block('Students', ['Roll no.', 'Name', 'Email', 'Class'], $stu, 'students.php');
    $block('Faculty', ['Name', 'Email', 'Department'], $fac, 'faculty.php');
    $block('Subjects', ['Code', 'Subject', 'Class'], $sub, 'subjects.php');
    $block('Classrooms', ['Room', 'Capacity', 'Type'], $rooms, 'classrooms.php');
} elseif ($term !== '') {
    echo '<div class="alert alert-info">Type at least 2 characters.</div>';
}
include __DIR__ . '/../includes/footer.php'; ?>
