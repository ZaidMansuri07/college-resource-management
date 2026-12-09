<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('faculty');

$f = current_faculty();
$fid = $f ? (int)$f['id'] : 0;
$subjects = [];
$dbError = '';

try {
    if ($fid) {
        $subjects = q("SELECT s.id, CONCAT(s.code, ' - ', s.name) AS label, s.semester_id, CONCAT(c.name, ' - ', sem.name) AS class_name
            FROM faculty_subjects fs
            JOIN subjects s ON s.id = fs.subject_id
            JOIN semesters sem ON sem.id = s.semester_id
            JOIN courses c ON c.id = sem.course_id
            WHERE fs.faculty_id = ? ORDER BY s.code", [$fid]);
    }
} catch (Throwable $ex) {
    $dbError = $ex->getMessage();
}

$subId = (int)($_GET['subject_id'] ?? 0);
$date = $_GET['date'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { $date = date('Y-m-d'); }
$curSubject = null;
foreach ($subjects as $row) {
    if ((int)$row['id'] === $subId) { $curSubject = $row; }
}
if ($curSubject === null && count($subjects) > 0) {
    $curSubject = $subjects[0];
    $subId = (int)$curSubject['id'];
}

// ---------- Save attendance ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $dbError === '') {
    csrf_check();
    $date = $_POST['date'] ?? $date;
    $subId = (int)($_POST['subject_id'] ?? $subId);
    $curSubject = null;
    foreach ($subjects as $row) {
        if ((int)$row['id'] === $subId) { $curSubject = $row; }
    }
    if ($curSubject === null) {
        flash('error', 'Choose one of the subjects assigned to you.');
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date > date('Y-m-d')) {
        flash('error', 'Choose today or an earlier date.');
    } elseif (holiday_title($date)) {
        flash('error', date('d M Y', strtotime($date)) . ' is a holiday (' . holiday_title($date) . '). Attendance cannot be marked.');
    } elseif ((strtotime(date('Y-m-d')) - strtotime($date)) / 86400 > (int)setting('attendance_lock_days', 7)) {
        flash('error', 'Attendance older than ' . (int)setting('attendance_lock_days', 7) . ' days is locked. Ask the admin to raise the lock period in Settings if a correction is needed.');
    } else {
        try {
            $validRows = q("SELECT id FROM students WHERE semester_id = ?", [$curSubject['semester_id']]);
            $valid = [];
            foreach ($validRows as $vr) { $valid[] = (int)$vr['id']; }
            $posted = (isset($_POST['status']) && is_array($_POST['status'])) ? $_POST['status'] : [];
            $st = $pdo->prepare("INSERT INTO attendance (student_id, subject_id, faculty_id, att_date, status) VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE status = ?, faculty_id = ?");
            $n = 0;
            $pdo->beginTransaction();
            foreach ($posted as $sid => $val) {
                if (!in_array((int)$sid, $valid, true)) { continue; }
                $status = ($val === 'absent') ? 'absent' : 'present';
                $st->execute([(int)$sid, $subId, $fid, $date, $status, $status, $fid]);
                $n++;
            }
            $pdo->commit();
            if ($n === 0) {
                flash('error', 'No students were saved. This class has no students, or nothing was selected.');
            } else {
                flash('success', 'Attendance saved for ' . $n . ' student(s) on ' . date('d M Y', strtotime($date)) . '.');
                log_activity('attendance', 'Saved ' . $n . ' marks for subject #' . $subId . ' on ' . $date);
            }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            flash('error', 'Could not save attendance: ' . $ex->getMessage());
        }
    }
    redirect('attendance.php?subject_id=' . $subId . '&date=' . urlencode($date));
}

// ---------- Load students and existing marks ----------
$students = [];
$marked = [];
if ($dbError === '' && $curSubject !== null) {
    try {
        $students = q("SELECT st.id, st.roll_no, u.name FROM students st JOIN users u ON u.id = st.user_id WHERE st.semester_id = ? ORDER BY st.roll_no", [$curSubject['semester_id']]);
        $markRows = q("SELECT student_id, status FROM attendance WHERE subject_id = ? AND att_date = ?", [$subId, $date]);
        foreach ($markRows as $mr) { $marked[(int)$mr['student_id']] = $mr['status']; }
    } catch (Throwable $ex) {
        $dbError = $ex->getMessage();
    }
}

$pageTitle = 'Take attendance';
include __DIR__ . '/../includes/header.php';

if ($dbError !== '') {
    echo '<div class="alert alert-error"><strong>Database error:</strong> ' . e($dbError) . '<br>Open <a href="' . e(url('check.php')) . '">check.php</a> to see which table or column is missing, then import <code>database/college_resource_management.sql</code> again.</div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}
if (!$fid) {
    echo '<div class="alert alert-error">Your faculty profile was not found. Ask the admin to open Faculty and save your record again.</div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}
if (count($subjects) === 0) {
    echo '<div class="alert alert-info">No subjects are assigned to you yet. Ask the admin to assign subjects under Faculty subjects.</div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}

// Filters
echo '<form method="get" class="filters"><label>Subject<select name="subject_id" onchange="this.form.submit()">';
foreach ($subjects as $row) {
    echo '<option value="' . (int)$row['id'] . '"' . ((int)$row['id'] === $subId ? ' selected' : '') . '>' . e($row['label']) . ' (' . e($row['class_name']) . ')</option>';
}
echo '</select></label><label>Date<input type="date" name="date" value="' . e($date) . '" max="' . date('Y-m-d') . '" onchange="this.form.submit()"></label></form>';

$holNow = holiday_title($date);
if ($holNow) { echo '<div class="alert alert-info">' . e(date('d M Y', strtotime($date))) . ' is a holiday: ' . e($holNow) . '.</div>'; }
// Attendance form
$isMarked = count($marked) > 0;
echo '<form method="post" class="card">' . csrf_field();
echo '<input type="hidden" name="date" value="' . e($date) . '"><input type="hidden" name="subject_id" value="' . $subId . '">';
echo '<div class="card-head"><h2>' . e($curSubject['label']) . '</h2><span>';
echo $isMarked ? '<span class="badge">Already marked: you can edit</span>' : '<span class="muted">Not marked yet</span>';
echo '</span></div>';
echo '<div class="table-wrap"><table class="table"><thead><tr><th>Roll no.</th><th>Student</th><th>Status</th></tr></thead><tbody>';
if (count($students) === 0) {
    echo '<tr><td colspan="3" class="empty">No students in this class. Add students to ' . e($curSubject['class_name']) . ' first.</td></tr>';
}
foreach ($students as $stu) {
    $sid = (int)$stu['id'];
    $val = isset($marked[$sid]) ? $marked[$sid] : 'present';
    echo '<tr><td>' . e($stu['roll_no']) . '</td><td>' . e($stu['name']) . '</td><td><span class="mark">';
    echo '<label><input type="radio" name="status[' . $sid . ']" value="present"' . ($val === 'present' ? ' checked' : '') . '> Present</label>';
    echo '<label><input type="radio" name="status[' . $sid . ']" value="absent"' . ($val === 'absent' ? ' checked' : '') . '> Absent</label>';
    echo '</span></td></tr>';
}
echo '</tbody></table></div>';
if (count($students) > 0) {
    echo '<div class="form-actions" style="margin-top:16px"><button class="btn btn-primary" type="submit">Save attendance</button>';
    echo '<button class="btn" type="button" data-mark-all="present">Mark all present</button>';
    echo '<button class="btn" type="button" data-mark-all="absent">Mark all absent</button></div>';
}
echo '</form>';
echo '<p class="muted" style="margin-top:14px">Want students to mark themselves? <a href="checkin.php">Generate an attendance code</a>.</p>';

include __DIR__ . '/../includes/footer.php';
