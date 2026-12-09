<?php
function render_sidebar() {
$u = current_user();
$role = $u['role'];
$menus = [
    'admin' => [
        'Overview' => [['dashboard', 'Dashboard'], ['notices', 'Notices'], ['search', 'Search']],
        'Academic setup' => [['departments', 'Departments'], ['courses', 'Courses'], ['semesters', 'Semesters'], ['subjects', 'Subjects'], ['holidays', 'Holidays']],
        'People' => [['faculty', 'Faculty'], ['students', 'Students'], ['faculty_subjects', 'Faculty subjects'], ['import_students', 'Import students'], ['promotion', 'Semester promotion']],
        'Resources' => [['classrooms', 'Classrooms & labs'], ['bookings', 'Room bookings'], ['free_rooms', 'Free rooms'], ['assets', 'Equipment'], ['maintenance', 'Maintenance'], ['utilisation', 'Utilisation'], ['timeslots', 'Time slots']],
        'Scheduling' => [['timetable_generate', 'Generate timetable'], ['timetable', 'Timetable'], ['attendance', 'Attendance'], ['leaves', 'Leave requests'], ['substitutions', 'Substitutions']],
        'Insights' => [['reports', 'Reports'], ['marks', 'Marks'], ['feedback', 'Feedback'], ['activity', 'Activity log']],
        'System' => [['settings', 'Settings'], ['password_resets', 'Password resets'], ['backup', 'Backup'], ['assistant', 'AI assistant']],
    ],
    'faculty' => [
        'Teaching' => [['dashboard', 'Dashboard'], ['timetable', 'My timetable'], ['attendance', 'Take attendance'], ['checkin', 'Attendance code'], ['marks', 'Marks'], ['notes', 'Notes'], ['reports', 'Reports']],
        'Resources' => [['bookings', 'Book a room'], ['maintenance', 'Report an issue']],
        'Communication' => [['notices', 'Notices'], ['leave', 'Leave']],
        'Account' => [['profile', 'Profile'], ['assistant', 'AI assistant']],
    ],
    'student' => [
        'Learning' => [['dashboard', 'Dashboard'], ['timetable', 'My timetable'], ['attendance', 'My attendance'], ['checkin', 'Check in'], ['marks', 'My marks'], ['notes', 'Notes']],
        'Communication' => [['notices', 'Notices'], ['feedback', 'Feedback'], ['maintenance', 'Report an issue']],
        'Account' => [['profile', 'Profile'], ['assistant', 'AI assistant']],
    ],
];
$current = basename($_SERVER['PHP_SELF'], '.php');
?>
<aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= url($role . '/dashboard.php') ?>">
        <span class="brand-mark">CR</span>
        <span><?= e(setting('college_name', 'College Resource Management')) ?></span>
    </a>
    <nav>
    <?php foreach ($menus[$role] as $group => $links): ?>
        <p class="nav-group"><?= e($group) ?></p>
        <?php foreach ($links as $l): ?>
            <a href="<?= $l[0] === 'assistant' ? url('assistant.php') : url($role . '/' . $l[0] . '.php') ?>" class="<?= $current === $l[0] ? 'active' : '' ?>"><?= e($l[1]) ?></a>
        <?php endforeach; ?>
    <?php endforeach; ?>
    </nav>
    <a class="logout" href="<?= url('logout.php') ?>">Sign out</a>
</aside>
<?php } ?>
