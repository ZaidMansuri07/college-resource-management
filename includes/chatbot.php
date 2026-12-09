<?php
// College assistant: answers from the database (always) and optionally through Claude (if an API key is set in config/local.php or the CLAUDE_API_KEY environment variable).
require_once __DIR__ . '/../config/ai.php';

function chat_has($m, array $words) {
    foreach ($words as $w) { if (strpos($m, $w) !== false) return true; }
    return false;
}
function chat_today_items() {
    $u = current_user();
    if ($u['role'] === 'student') { $s = current_student(); return $s ? tt_items("t.semester_id = ? AND ts.day = ?", [(int)$s['semester_id'], date('D')], 'student') : []; }
    if ($u['role'] === 'faculty') { $f = current_faculty(); return $f ? tt_items("t.faculty_id = ? AND ts.day = ?", [(int)$f['id'], date('D')], 'faculty') : []; }
    return [];
}
function chat_lines_items(array $items, $role) {
    $out = [];
    foreach ($items as $r) {
        $who = $role === 'faculty' ? $r['semname'] : $r['fac'];
        $out[] = hhmm($r['start_time']) . '-' . hhmm($r['end_time']) . '  ' . $r['subject'] . ' (' . $who . ', ' . $r['room'] . ')';
    }
    return $out;
}
function chat_student_subjects() {
    $s = current_student(); if (!$s) return [];
    return q("SELECT sb.id, sb.code, sb.name, COALESCE(SUM(a.status = 'present'), 0) AS p, COUNT(a.id) AS tot
              FROM subjects sb LEFT JOIN attendance a ON a.subject_id = sb.id AND a.student_id = ?
              WHERE sb.semester_id = ? GROUP BY sb.id, sb.code, sb.name ORDER BY sb.code", [(int)$s['id'], (int)$s['semester_id']]);
}
function chat_holidays($n = 3) {
    $rows = q("SELECT hdate, title FROM holidays WHERE hdate >= ? ORDER BY hdate LIMIT " . (int)$n, [date('Y-m-d')]);
    $out = [];
    foreach ($rows as $r) $out[] = date('D, d M Y', strtotime($r['hdate'])) . ' - ' . $r['title'];
    return $out;
}
function chat_notice_lines($n = 3) {
    $out = [];
    foreach (visible_notices($n) as $x) $out[] = '- ' . $x['title'] . ' (' . date('d M', strtotime($x['created_at'])) . '): ' . mb_strimwidth($x['body'], 0, 90, '...');
    return $out;
}
function chat_free_rooms_now() {
    $row = q1("SELECT start_time, end_time FROM timeslots WHERE day = ? AND start_time <= ? AND end_time > ? LIMIT 1", [date('D'), date('H:i:s'), date('H:i:s')]);
    if (!$row) return null;
    // Same rules as booking: weekly lectures, today's holidays and approved bookings.
    return \App\Services\Container::bookings()->freeRooms(date('Y-m-d'), $row['start_time'], $row['end_time']);
}

// ---------- Facts given to Claude (only the signed-in user's own data) ----------
function chat_context($role) {
    $u = current_user(); $min = setting('min_attendance', 75);
    $t = 'College: ' . setting('college_name', 'the college') . '. Today is ' . date('l, d M Y H:i') . '. Minimum attendance: ' . $min . "%.\nUser: " . $u['name'] . ' (' . $role . ").\n";
    if ($role === 'student') {
        $s = current_student();
        if ($s) {
            $t .= 'Class: ' . $s['course_name'] . ' ' . $s['sem_name'] . '. Roll: ' . $s['roll_no'] . ".\nAttendance by subject:\n";
            foreach (chat_student_subjects() as $r) $t .= '- ' . $r['code'] . ' ' . $r['name'] . ': ' . $r['p'] . '/' . $r['tot'] . ' (' . pct($r['p'], $r['tot']) . '%) ' . att_plan_text($r['p'], $r['tot'], $min) . "\n";
            $t .= "Today's classes:\n" . implode("\n", chat_lines_items(chat_today_items(), 'student')) . "\nMarks:\n";
            foreach (q("SELECT sb.code, m.exam_name, m.marks, m.max_marks FROM marks m JOIN subjects sb ON sb.id = m.subject_id WHERE m.student_id = ? ORDER BY sb.code LIMIT 30", [(int)$s['id']]) as $m) $t .= '- ' . $m['code'] . ' ' . $m['exam_name'] . ': ' . $m['marks'] . '/' . $m['max_marks'] . "\n";
        }
    } elseif ($role === 'faculty') {
        $f = current_faculty();
        if ($f) {
            $t .= "Subjects taught:\n";
            foreach (q("SELECT CONCAT(s.code, ' ', s.name) AS n FROM faculty_subjects fs JOIN subjects s ON s.id = fs.subject_id WHERE fs.faculty_id = ?", [(int)$f['id']]) as $r) $t .= '- ' . $r['n'] . "\n";
            $t .= "Today's lectures:\n" . implode("\n", chat_lines_items(chat_today_items(), 'faculty')) . "\n";
            $t .= 'Pending leave requests: ' . (int)qv("SELECT COUNT(*) FROM leave_requests WHERE faculty_id = ? AND status = 'pending'", [(int)$f['id']]) . "\n";
        }
    } else {
        $t .= 'Students: ' . (int)qv("SELECT COUNT(*) FROM students") . '; faculty: ' . (int)qv("SELECT COUNT(*) FROM faculty") . '; classrooms: ' . (int)qv("SELECT COUNT(*) FROM classrooms") . '; timetable periods: ' . (int)qv("SELECT COUNT(*) FROM timetable") . '; pending leave requests: ' . (int)qv("SELECT COUNT(*) FROM leave_requests WHERE status = 'pending'") . ".\n";
    }
    $t .= "Notices:\n" . implode("\n", chat_notice_lines(5)) . "\nUpcoming holidays:\n" . implode("\n", chat_holidays(3)) . "\n";
    return mb_substr($t, 0, 6000);
}

function chat_ai($message, $role, $facts) {
    if (!function_exists('curl_init')) return null;
    $hist = (isset($_SESSION['chat']) && is_array($_SESSION['chat'])) ? $_SESSION['chat'] : [];
    $messages = $hist;
    $messages[] = ['role' => 'user', 'content' => $message];
    $system = "You are the friendly assistant of a college resource management system. Answer in short, clear sentences (Hindi, Gujarati or English: reply in the language the user writes). "
        . "Use ONLY the facts below. If the answer is not in the facts, say you do not have that information and suggest which page of the portal to open. "
        . "Never reveal information about other students or staff and never make up numbers.\n\nFACTS:\n" . $facts;
    $payload = json_encode(['model' => CLAUDE_MODEL, 'max_tokens' => 500, 'system' => $system, 'messages' => $messages]);
    $ch = curl_init('https://api.anthropic.com/v1/messages');
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => ['content-type: application/json', 'x-api-key: ' . CLAUDE_API_KEY, 'anthropic-version: 2023-06-01']]);
    $res = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    if ($res === false || $code !== 200) return null;
    $j = json_decode($res, true);
    $text = $j['content'][0]['text'] ?? null;
    if (!$text) return null;
    $_SESSION['chat'] = array_slice(array_merge($hist, [['role' => 'user', 'content' => $message], ['role' => 'assistant', 'content' => $text]]), -8);
    return $text;
}

function chatbot_reply($message) {
    $u = current_user(); $role = $u['role'];
    $m = strtolower(trim($message));
    if (defined('CLAUDE_API_KEY') && CLAUDE_API_KEY !== '') {
        $ai = chat_ai($message, $role, chat_context($role));
        if ($ai !== null) return $ai;
    }
    return chat_rules($m, $role);
}

function chat_help($role) {
    $ex = [
        'student' => ["How is my attendance?", "How many classes can I miss?", "What are my classes today?", "What is my next class?", "Show my marks", "Any notices or holidays?"],
        'faculty' => ["What are my lectures today?", "Which subjects do I teach?", "Which students have low attendance?", "Is my leave approved?", "Any notices or holidays?"],
        'admin' => ["How many students and faculty are there?", "Which rooms are free now?", "Who has low attendance?", "Any pending leave requests?", "Any notices or holidays?"],
    ][$role];
    return "I can answer from your college data. Try:\n- " . implode("\n- ", $ex);
}

function chat_rules($m, $role) {
    $min = (float)setting('min_attendance', 75);
    if (chat_has($m, ['hello', 'hi ', 'hey', 'namaste', 'namaskar']) || $m === 'hi') return 'Hello ' . current_user()['name'] . "! I am your college assistant.\n" . chat_help($role);
    if (chat_has($m, ['help', 'what can you', 'kya kar', 'options'])) return chat_help($role);
    if (chat_has($m, ['thank', 'thanks', 'shukriya', 'dhanyavad'])) return 'You are welcome!';
    if (chat_has($m, ['holiday', 'chhutti', 'vacation'])) { $h = chat_holidays(4); return $h ? "Upcoming holidays:\n- " . implode("\n- ", $h) : 'No upcoming holidays are listed.'; }
    if (chat_has($m, ['notice', 'announcement', 'circular'])) { $n = chat_notice_lines(4); return $n ? "Latest notices:\n" . implode("\n", $n) : 'There are no notices right now.'; }
    if (chat_has($m, ['minimum attendance', 'required attendance', 'attendance rule', 'attendance requirement'])) return 'The minimum required attendance is ' . $min . '%.';

    if ($role === 'student') {
        $s = current_student();
        if (!$s) return 'Your student profile was not found. Please contact the admin.';
        if (chat_has($m, ['miss', 'bunk', 'skip', 'need to attend', 'how many classes', 'safe', 'leave kar', 'kitni class'])) {
            $lines = [];
            foreach (chat_student_subjects() as $r) { if ($r['tot'] > 0) $lines[] = '- ' . $r['code'] . ': ' . att_plan_text($r['p'], $r['tot'], $min); }
            return $lines ? "Based on " . $min . "% required:\n" . implode("\n", $lines) : 'No attendance has been recorded yet.';
        }
        if (chat_has($m, ['attendance', 'present', 'absent', 'hajri', 'haziri'])) {
            $rows = chat_student_subjects(); $p = $t = 0; $lines = [];
            foreach ($rows as $r) { $p += $r['p']; $t += $r['tot']; if ($r['tot'] > 0) $lines[] = '- ' . $r['code'] . ' ' . $r['name'] . ': ' . pct($r['p'], $r['tot']) . '% (' . $r['p'] . '/' . $r['tot'] . ')'; }
            if (!$t) return 'No attendance has been recorded for you yet.';
            $overall = pct($p, $t);
            return 'Your overall attendance is ' . $overall . '% (' . ($overall >= $min ? 'above' : 'below') . ' the required ' . $min . "%).\n" . implode("\n", $lines);
        }
        if (chat_has($m, ['next class', 'next lecture', 'agli class', 'next period'])) {
            $now = date('H:i:s');
            foreach (chat_today_items() as $r) { if ($r['start_time'] > $now) return 'Your next class is ' . $r['subject'] . ' at ' . hhmm($r['start_time']) . ' with ' . $r['fac'] . ' in ' . $r['room'] . '.'; }
            return 'You have no more classes today.';
        }
        if (chat_has($m, ['today', 'aaj', 'schedule', 'timetable', 'lecture', 'class'])) {
            $l = chat_lines_items(chat_today_items(), 'student');
            return $l ? "Your classes today:\n" . implode("\n", $l) : 'You have no classes scheduled today. Open My timetable for the full week or month.';
        }
        if (chat_has($m, ['mark', 'result', 'score', 'grade', 'marks'])) {
            $rows = q("SELECT sb.code, m.exam_name, m.marks, m.max_marks FROM marks m JOIN subjects sb ON sb.id = m.subject_id WHERE m.student_id = ? ORDER BY sb.code, m.exam_name", [(int)$s['id']]);
            if (!$rows) return 'No marks have been entered for you yet.';
            $l = []; foreach ($rows as $r) $l[] = '- ' . $r['code'] . ' ' . $r['exam_name'] . ': ' . $r['marks'] . '/' . $r['max_marks'];
            return "Your marks:\n" . implode("\n", $l);
        }
        if (chat_has($m, ['note', 'study material'])) {
            $rows = q("SELECT n.title, sb.code FROM notes n JOIN subjects sb ON sb.id = n.subject_id WHERE sb.semester_id = ? ORDER BY n.created_at DESC LIMIT 5", [(int)$s['semester_id']]);
            if (!$rows) return 'No notes have been shared for your class yet.';
            $l = []; foreach ($rows as $r) $l[] = '- ' . $r['code'] . ': ' . $r['title'];
            return "Latest notes (open Notes to download):\n" . implode("\n", $l);
        }
    } elseif ($role === 'faculty') {
        $f = current_faculty();
        if (!$f) return 'Your faculty profile was not found. Please contact the admin.';
        if (chat_has($m, ['today', 'aaj', 'schedule', 'timetable', 'lecture', 'class', 'next'])) {
            $l = chat_lines_items(chat_today_items(), 'faculty');
            return $l ? "Your lectures today:\n" . implode("\n", $l) : 'You have no lectures today. Open My timetable for the week or month.';
        }
        if (chat_has($m, ['subject', 'teach'])) {
            $rows = q("SELECT CONCAT(s.code, ' ', s.name) AS n FROM faculty_subjects fs JOIN subjects s ON s.id = fs.subject_id WHERE fs.faculty_id = ? ORDER BY s.code", [(int)$f['id']]);
            if (!$rows) return 'No subjects are assigned to you yet.';
            return "You teach:\n- " . implode("\n- ", array_column($rows, 'n'));
        }
        if (chat_has($m, ['low attendance', 'defaulter', 'shortage', 'below'])) {
            $rows = q("SELECT u.name, st.roll_no, s.code, SUM(a.status = 'present') AS p, COUNT(a.id) AS tot
                FROM attendance a JOIN students st ON st.id = a.student_id JOIN users u ON u.id = st.user_id JOIN subjects s ON s.id = a.subject_id
                JOIN faculty_subjects fs ON fs.subject_id = s.id AND fs.faculty_id = ?
                GROUP BY a.student_id, a.subject_id, u.name, st.roll_no, s.code
                HAVING SUM(a.status = 'present') * 100 / COUNT(a.id) < ? ORDER BY SUM(a.status = 'present') / COUNT(a.id) LIMIT 8", [(int)$f['id'], $min]);
            if (!$rows) return 'Nobody is below ' . $min . '% in your subjects.';
            $l = []; foreach ($rows as $r) $l[] = '- ' . $r['name'] . ' (' . $r['roll_no'] . ') ' . $r['code'] . ': ' . pct($r['p'], $r['tot']) . '%';
            return "Students below " . $min . "% in your subjects:\n" . implode("\n", $l);
        }
        if (chat_has($m, ['leave'])) {
            $r = q1("SELECT from_date, to_date, status, admin_note FROM leave_requests WHERE faculty_id = ? ORDER BY id DESC LIMIT 1", [(int)$f['id']]);
            if (!$r) return 'You have not applied for leave. Open Leave to apply.';
            return 'Your latest leave (' . date('d M', strtotime($r['from_date'])) . ' to ' . date('d M', strtotime($r['to_date'])) . ') is ' . $r['status'] . ($r['admin_note'] ? '. Admin note: ' . $r['admin_note'] : '') . '.';
        }
    } else {
        if (chat_has($m, ['how many', 'count', 'total', 'kitne'])) {
            return 'Students: ' . (int)qv("SELECT COUNT(*) FROM students") . "\nFaculty: " . (int)qv("SELECT COUNT(*) FROM faculty") . "\nClassrooms: " . (int)qv("SELECT COUNT(*) FROM classrooms") . "\nSubjects: " . (int)qv("SELECT COUNT(*) FROM subjects") . "\nScheduled periods: " . (int)qv("SELECT COUNT(*) FROM timetable");
        }
        if (chat_has($m, ['free room', 'empty room', 'available room', 'room', 'classroom'])) {
            $rooms = chat_free_rooms_now();
            if ($rooms === null) return 'No lecture slot is running right now. Open Free rooms to check any slot.';
            if (!$rooms) return 'All classrooms are in use in the current slot.';
            $l = []; foreach ($rooms as $r) $l[] = '- ' . $r['name'] . ' (' . $r['capacity'] . ' seats, ' . $r['type'] . ')';
            return "Free classrooms right now:\n" . implode("\n", $l);
        }
        if (chat_has($m, ['low attendance', 'defaulter', 'shortage', 'below', 'attendance'])) {
            $n = (int)qv("SELECT COUNT(*) FROM (SELECT st.id FROM students st JOIN attendance a ON a.student_id = st.id GROUP BY st.id HAVING SUM(a.status = 'present') * 100 / COUNT(a.id) < ?) x", [$min]);
            return $n . ' student(s) are below ' . $min . '% attendance. Open Reports for the list.';
        }
        if (chat_has($m, ['leave'])) return (int)qv("SELECT COUNT(*) FROM leave_requests WHERE status = 'pending'") . ' leave request(s) are waiting for approval. Open Leave requests.';
        if (chat_has($m, ['timetable'])) return 'There are ' . (int)qv("SELECT COUNT(*) FROM timetable") . ' scheduled periods. Open Generate timetable to create or refresh them.';
    }
    return "Sorry, I did not understand that.\n" . chat_help($role);
}
