<?php
/**
 * Shared helper functions used by every page.
 *
 * Older pages call these short helpers; the business rules themselves live in classes under src/
 * (App\Core\Database, App\Services\*). Each helper here is a thin facade that delegates to a class,
 * so the pages stay short while the logic stays testable.
 */
use App\Core\Database;
use App\Services\AttendancePlanner;
use App\Services\Container;

const SEM_SQL = "SELECT sem.id, CONCAT(c.name, ' - ', sem.name) FROM semesters sem JOIN courses c ON c.id = sem.course_id ORDER BY c.name, sem.number";

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url($p = '') { return BASE_URL . '/' . ltrim($p, '/'); }
function redirect($to) { while (ob_get_level() > 0) { ob_end_clean(); } header('Location: ' . $to); exit; }
function flash($type, $msg) { $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg]; }
function show_flash() {
    if (empty($_SESSION['flash'])) return;
    foreach ($_SESSION['flash'] as $f) { echo '<div class="alert alert-' . e($f['type']) . '" role="status">' . e($f['msg']) . '</div>'; }
    unset($_SESSION['flash']);
}
function csrf_token() { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function csrf_field() { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        die('Your session expired. Go back, refresh the page and try again.');
    }
}
// ---------- Database shortcuts (prepared statements via App\Core\Database) ----------
/** All rows of a query. */
function q($sql, $params = []) { return Database::instance()->all($sql, $params); }
/** First row of a query, or null. */
function q1($sql, $params = []) { return Database::instance()->one($sql, $params); }
/** First value of the first row, or null. */
function qv($sql, $params = []) { return Database::instance()->value($sql, $params); }
function setting($k, $d = '') {
    static $c = null;
    if ($c === null) { $c = []; try { foreach (q("SELECT skey, svalue FROM settings") as $r) $c[$r['skey']] = $r['svalue']; } catch (Throwable $x) {} }
    return $c[$k] ?? $d;
}
function current_user() { return $_SESSION['user'] ?? null; }
function current_faculty() { return q1("SELECT * FROM faculty WHERE user_id = ?", [current_user()['id']]); }
function current_student() {
    return q1("SELECT st.*, sem.name AS sem_name, c.name AS course_name FROM students st JOIN semesters sem ON sem.id = st.semester_id JOIN courses c ON c.id = sem.course_id WHERE st.user_id = ?", [current_user()['id']]);
}
function hhmm($t) { return substr((string)$t, 0, 5); }
function pct($p, $t) { return AttendancePlanner::percentage((int)$p, (int)$t); }
function bar($v) {
    $v = (float)$v; $cls = $v >= (float)setting('min_attendance', 75) ? 'ok' : 'low';
    return '<div class="bar ' . $cls . '"><span style="width:' . min(100, $v) . '%"></span></div>';
}

// ---------- Timetable helpers ----------
function tt_items($where, $params, $mode) {
    $rows = q("SELECT t.id AS pid, ts.day, ts.start_time, ts.end_time, s.name AS subject, s.code, u.name AS fac, c.name AS room, CONCAT(co.name, ' ', sem.name) AS semname
        FROM timetable t
        JOIN timeslots ts ON ts.id = t.timeslot_id
        JOIN subjects s ON s.id = t.subject_id
        JOIN faculty f ON f.id = t.faculty_id
        JOIN users u ON u.id = f.user_id
        JOIN classrooms c ON c.id = t.classroom_id
        JOIN semesters sem ON sem.id = t.semester_id
        JOIN courses co ON co.id = sem.course_id
        WHERE $where ORDER BY FIELD(ts.day,'Mon','Tue','Wed','Thu','Fri','Sat'), ts.start_time", $params);
    foreach ($rows as &$r) {
        $r['title'] = $r['subject'];
        if ($mode === 'faculty') $r['sub'] = $r['semname'] . ' · ' . $r['room'];
        elseif ($mode === 'room') $r['sub'] = $r['fac'] . ' · ' . $r['semname'];
        else $r['sub'] = $r['fac'] . ' · ' . $r['room'];
    }
    unset($r);
    return $rows;
}
function timetable_grid(array $items, $weekStart = null) {
    $all = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    $slots = q("SELECT DISTINCT start_time, end_time FROM timeslots ORDER BY start_time");
    $have = array_column(q("SELECT DISTINCT day FROM timeslots"), 'day');
    $days = array_values(array_filter($all, fn($d) => in_array($d, $have)));
    $map = [];
    foreach ($items as $it) { $map[$it['start_time']][$it['day']][] = $it; }
    $todayDate = date('Y-m-d'); $todayAbbr = date('D');
    $dateOf = function ($d) use ($weekStart, $all) { return date('Y-m-d', strtotime($weekStart . ' +' . array_search($d, $all) . ' days')); };
    $isToday = function ($d) use ($weekStart, $dateOf, $todayDate, $todayAbbr) { return $weekStart ? $dateOf($d) === $todayDate : $d === $todayAbbr; };
    echo '<div class="tt-wrap"><table class="tt"><thead><tr><th>Time</th>';
    foreach ($days as $d) {
        echo '<th' . ($isToday($d) ? ' class="today"' : '') . '>' . e($d) . ($weekStart ? '<br><small>' . date('d M', strtotime($dateOf($d))) . '</small>' : '') . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($slots as $s) {
        echo '<tr><th>' . hhmm($s['start_time']) . ' – ' . hhmm($s['end_time']) . '</th>';
        foreach ($days as $d) {
            echo '<td' . ($isToday($d) ? ' class="today"' : '') . '>';
            foreach (($map[$s['start_time']][$d] ?? []) as $it) {
                echo '<div class="tt-cell"><strong>' . e($it['title']) . '</strong><span>' . e($it['sub']) . '</span></div>';
            }
            echo '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}
function today_table(array $items, $mode) {
    echo '<div class="card"><div class="card-head"><h2>Today’s classes</h2><span class="muted">' . date('l, d M Y') . '</span></div>';
    if (!$items) { echo '<p class="empty">No classes scheduled for today.</p></div>'; return; }
    echo '<div class="table-wrap"><table class="table"><thead><tr><th>Time</th><th>Subject</th><th>' . ($mode === 'faculty' ? 'Class' : 'Faculty') . '</th><th>Room</th></tr></thead><tbody>';
    foreach ($items as $r) {
        echo '<tr><td>' . hhmm($r['start_time']) . ' – ' . hhmm($r['end_time']) . '</td><td>' . e($r['subject']) . '</td><td>' . e($mode === 'faculty' ? $r['semname'] : $r['fac']) . '</td><td>' . e($r['room']) . '</td></tr>';
    }
    echo '</tbody></table></div></div>';
}

// ---------- Generic CRUD page ----------
function field_input($k, $f, $val) {
    $t = $f['type'] ?? 'text'; $req = !empty($f['required']) ? ' required' : ''; $n = e($k);
    if ($t === 'select') {
        $opts = $f['options'];
        if (is_string($opts)) { $o = []; foreach (q($opts) as $r) { $a = array_values($r); $o[$a[0]] = $a[1]; } $opts = $o; }
        $h = '<select name="' . $n . '" id="f_' . $n . '"' . $req . '><option value="">Select…</option>';
        foreach ($opts as $v => $l) { $h .= '<option value="' . e($v) . '"' . ((string)$val === (string)$v ? ' selected' : '') . '>' . e($l) . '</option>'; }
        return $h . '</select>';
    }
    if ($t === 'textarea') return '<textarea name="' . $n . '" id="f_' . $n . '" rows="3"' . $req . '>' . e($val) . '</textarea>';
    return '<input type="' . e($t) . '" name="' . $n . '" id="f_' . $n . '" value="' . e($val) . '"' . $req . '>';
}

function crud(array $cfg) {
    global $pdo;
    $t = $cfg['table']; $fields = $cfg['fields']; $role = $cfg['user_role'] ?? null;
    $action = $_GET['action'] ?? 'list'; $id = (int)($_GET['id'] ?? 0);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        try {
            if (($_POST['do'] ?? '') === 'delete') {
                $did = (int)($_POST['id'] ?? 0);
                if ($role) {
                    $r = q1("SELECT user_id FROM $t WHERE id = ?", [$did]);
                    if ($r) $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$r['user_id']]);
                } else {
                    $pdo->prepare("DELETE FROM $t WHERE id = ?")->execute([$did]);
                }
                flash('success', 'Deleted.');
                log_activity('delete', $t . ' #' . $did);
            } else {
                $pid = (int)($_POST['id'] ?? 0); $vals = [];
                foreach ($fields as $k => $f) {
                    $v = trim($_POST[$k] ?? '');
                    if (!empty($f['required']) && $v === '') throw new RuntimeException($f['label'] . ' is required.');
                    $vals[$k] = ($v === '' ? null : $v);
                }
                if (isset($cfg['validate'])) ($cfg['validate'])($vals);
                $name = $email = $pass = '';
                $acct = (($_POST['account_status'] ?? 'active') === 'inactive') ? 'inactive' : 'active';
                if ($role) {
                    $name = trim($_POST['name'] ?? ''); $email = trim($_POST['email'] ?? ''); $pass = $_POST['password'] ?? '';
                    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('A name and a valid email are required.');
                    if (!$pid || $pass !== '') \App\Services\PasswordResetService::assertStrongPassword($pass, $pass);
                }
                $pdo->beginTransaction();
                if ($role) {
                    if ($pid) {
                        $r = q1("SELECT user_id FROM $t WHERE id = ?", [$pid]);
                        $uid = $r['user_id'];
                        $pdo->prepare("UPDATE users SET name = ?, email = ?, status = ? WHERE id = ?")->execute([$name, $email, $acct, $uid]);
                        if ($pass !== '') $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($pass, PASSWORD_DEFAULT), $uid]);
                    } else {
                        $pdo->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, ?, ?)")->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), $role, $acct]);
                        $vals['user_id'] = $pdo->lastInsertId();
                    }
                }
                if ($pid) {
                    $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($vals)));
                    $args = array_values($vals); $args[] = $pid;
                    $pdo->prepare("UPDATE $t SET $set WHERE id = ?")->execute($args);
                } else {
                    $cols = implode(', ', array_keys($vals)); $ph = implode(', ', array_fill(0, count($vals), '?'));
                    $pdo->prepare("INSERT INTO $t ($cols) VALUES ($ph)")->execute(array_values($vals));
                }
                $pdo->commit();
                flash('success', 'Saved.');
                log_activity($pid ? 'update' : 'create', $t);
            }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($ex instanceof PDOException) {
                flash('error', $ex->getCode() == '23000' ? 'That record already exists, or it is still used by other records.' : 'Database error: ' . $ex->getMessage());
            } else {
                flash('error', $ex->getMessage());
            }
        }
        redirect(basename($_SERVER['PHP_SELF']));
    }

    if ($action === 'new' || $action === 'edit') {
        $row = [];
        if ($action === 'edit') {
            $sql = $role ? "SELECT t.*, u.name, u.email, u.status AS account_status FROM $t t JOIN users u ON u.id = t.user_id WHERE t.id = ?" : "SELECT * FROM $t WHERE id = ?";
            $row = q1($sql, [$id]) ?: [];
        }
        echo '<div class="card"><div class="card-head"><h2>' . ($action === 'edit' ? 'Edit ' : 'Add ') . e(strtolower($cfg['singular'])) . '</h2></div>';
        echo '<form method="post" class="form-grid">' . csrf_field() . '<input type="hidden" name="id" value="' . ($action === 'edit' ? $id : 0) . '">';
        if ($role) {
            echo '<label>Full name<input type="text" name="name" value="' . e($row['name'] ?? '') . '" required></label>';
            echo '<label>Email<input type="email" name="email" value="' . e($row['email'] ?? '') . '" required></label>';
            echo '<label>Password' . ($action === 'edit' ? ' <small>(leave blank to keep current)</small>' : '') . '<input type="password" name="password" minlength="8" autocomplete="new-password"' . ($action === 'edit' ? '' : ' required') . '></label>';
            $st = $row['account_status'] ?? 'active';
            echo '<label>Account<select name="account_status"><option value="active"' . ($st === 'active' ? ' selected' : '') . '>Active (can sign in)</option><option value="inactive"' . ($st === 'inactive' ? ' selected' : '') . '>Inactive (sign-in blocked)</option></select></label>';
        }
        foreach ($fields as $k => $f) {
            echo '<label>' . e($f['label']) . field_input($k, $f, $row[$k] ?? ($f['default'] ?? '')) . '</label>';
        }
        echo '<div class="form-actions"><button class="btn btn-primary" type="submit">Save ' . e(strtolower($cfg['singular'])) . '</button><a class="btn" href="' . e(basename($_SERVER['PHP_SELF'])) . '">Cancel</a></div></form></div>';
        return;
    }

    $rows = q($cfg['list_sql']);
    echo '<div class="toolbar"><input type="search" class="search" data-filter="#dt" placeholder="Search ' . e(strtolower($cfg['title'])) . '…" aria-label="Search"><a class="btn btn-primary" href="?action=new">Add ' . e(strtolower($cfg['singular'])) . '</a></div>';
    echo '<div class="card"><div class="table-wrap"><table class="table" id="dt"><thead><tr>';
    foreach ($cfg['columns'] as $l) echo '<th>' . e($l) . '</th>';
    echo '<th class="right">Actions</th></tr></thead><tbody>';
    if (!$rows) echo '<tr><td colspan="' . (count($cfg['columns']) + 1) . '" class="empty">No ' . e(strtolower($cfg['title'])) . ' yet. Add the first one.</td></tr>';
    foreach ($rows as $r) {
        echo '<tr>';
        foreach ($cfg['columns'] as $k => $l) echo '<td>' . e($r[$k] ?? '') . '</td>';
        echo '<td class="right actions"><a class="btn btn-sm" href="?action=edit&amp;id=' . (int)$r['id'] . '">Edit</a>';
        echo '<form method="post" class="inline" data-confirm="Delete this record? This cannot be undone.">' . csrf_field() . '<input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="btn btn-sm btn-danger" type="submit">Delete</button></form></td></tr>';
    }
    echo '</tbody></table></div></div>';
}

// ---------- Profile page (faculty & student) ----------
function render_profile() {
    global $pdo;
    $u = current_user(); $tbl = $u['role'] === 'faculty' ? 'faculty' : 'students';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        try {
            if (($_POST['do'] ?? '') === 'info') {
                $name = trim($_POST['name'] ?? ''); if ($name === '') throw new RuntimeException('Name is required.');
                $pdo->prepare("UPDATE users SET name = ? WHERE id = ?")->execute([$name, $u['id']]);
                $pdo->prepare("UPDATE $tbl SET phone = ? WHERE user_id = ?")->execute([trim($_POST['phone'] ?? ''), $u['id']]);
                $_SESSION['user']['name'] = $name;
                flash('success', 'Profile updated.');
            } else {
                $row = q1("SELECT password FROM users WHERE id = ?", [$u['id']]);
                if (!password_verify($_POST['current'] ?? '', $row['password'])) throw new RuntimeException('Current password is incorrect.');
                \App\Services\PasswordResetService::assertStrongPassword((string)($_POST['new'] ?? ''), (string)($_POST['confirm'] ?? ''));
                $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($_POST['new'], PASSWORD_DEFAULT), $u['id']]);
                flash('success', 'Password changed.');
            }
        } catch (Throwable $ex) { flash('error', $ex->getMessage()); }
        redirect(basename($_SERVER['PHP_SELF']));
    }
    $acc = q1("SELECT name, email FROM users WHERE id = ?", [$u['id']]);
    $p = $u['role'] === 'faculty'
        ? q1("SELECT f.*, d.name AS dept FROM faculty f LEFT JOIN departments d ON d.id = f.department_id WHERE f.user_id = ?", [$u['id']])
        : current_student();
    echo '<div class="grid-2"><div class="card"><div class="card-head"><h2>Your details</h2></div><form method="post" class="form-grid one">' . csrf_field() . '<input type="hidden" name="do" value="info">';
    echo '<label>Full name<input type="text" name="name" value="' . e($acc['name']) . '" required></label>';
    echo '<label>Email<input type="email" value="' . e($acc['email']) . '" disabled></label>';
    if ($u['role'] === 'faculty') {
        echo '<label>Department<input type="text" value="' . e($p['dept'] ?? '') . '" disabled></label><label>Designation<input type="text" value="' . e($p['designation'] ?? '') . '" disabled></label>';
    } else {
        echo '<label>Roll number<input type="text" value="' . e($p['roll_no'] ?? '') . '" disabled></label><label>Class<input type="text" value="' . e(($p['course_name'] ?? '') . ' - ' . ($p['sem_name'] ?? '')) . '" disabled></label>';
    }
    echo '<label>Phone<input type="text" name="phone" value="' . e($p['phone'] ?? '') . '"></label><div class="form-actions"><button class="btn btn-primary" type="submit">Save details</button></div></form></div>';
    echo '<div class="card"><div class="card-head"><h2>Change password</h2></div><form method="post" class="form-grid one">' . csrf_field() . '<input type="hidden" name="do" value="pass">';
    echo '<label>Current password<input type="password" name="current" required></label><label>New password <small>(8+ characters, a letter and a number)</small><input type="password" name="new" minlength="8" required autocomplete="new-password"></label><label>Confirm new password<input type="password" name="confirm" minlength="8" required autocomplete="new-password"></label>';
    echo '<div class="form-actions"><button class="btn btn-primary" type="submit">Change password</button></div></form></div></div>';
}

// ---------- Day / Week / Month timetable views ----------
function render_timetable(array $items, array $keep = []) {
    $view = $_GET['view'] ?? 'week';
    if (!in_array($view, ['day', 'week', 'month'], true)) $view = 'week';
    $date = $_GET['date'] ?? date('Y-m-d');
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    if (!$dt || $dt->format('Y-m-d') !== $date) $date = date('Y-m-d');
    $ts = strtotime($date);
    $link = function ($v, $d) use ($keep) { return '?' . http_build_query(array_merge($keep, ['view' => $v, 'date' => $d])); };
    $dow = (int)date('N', $ts);
    $monday = date('Y-m-d', strtotime('-' . ($dow - 1) . ' days', $ts));
    $first = date('Y-m-01', $ts);
    if ($view === 'day') {
        $prev = date('Y-m-d', strtotime('-1 day', $ts)); $next = date('Y-m-d', strtotime('+1 day', $ts)); $title = date('l, d F Y', $ts);
    } elseif ($view === 'week') {
        $prev = date('Y-m-d', strtotime('-7 days', $ts)); $next = date('Y-m-d', strtotime('+7 days', $ts));
        $title = date('d M', strtotime($monday)) . ' – ' . date('d M Y', strtotime($monday . ' +6 days'));
    } else {
        $prev = date('Y-m-d', strtotime($first . ' -1 month')); $next = date('Y-m-d', strtotime($first . ' +1 month')); $title = date('F Y', $ts);
    }
    echo '<div class="view-bar"><div class="seg">';
    foreach (['day' => 'Day', 'week' => 'Week', 'month' => 'Month'] as $v => $l) {
        echo '<a class="' . ($v === $view ? 'on' : '') . '" href="' . e($link($v, $date)) . '">' . $l . '</a>';
    }
    echo '</div><div class="nav"><a class="btn btn-sm" href="' . e($link($view, $prev)) . '">&lsaquo; Prev</a><a class="btn btn-sm" href="' . e($link($view, date('Y-m-d'))) . '">Today</a><a class="btn btn-sm" href="' . e($link($view, $next)) . '">Next &rsaquo;</a></div>';
    echo '<strong class="range">' . e($title) . '</strong><form method="get" class="inline-date">';
    foreach (array_merge($keep, ['view' => $view]) as $k => $v) echo '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    echo '<input type="date" name="date" value="' . e($date) . '" onchange="this.form.submit()" aria-label="Go to date"></form></div>';

    if ($view === 'day') {
        $abbr = date('D', $ts);
        $list = array_values(array_filter($items, fn($i) => $i['day'] === $abbr));
        $holTitle = holiday_title($date);
        if ($holTitle) { $list = []; echo '<div class="alert alert-info">Holiday: ' . e($holTitle) . '. No lectures.</div>'; }
        echo '<div class="card"><div class="card-head"><h2>' . e(date('l, d M', $ts)) . '</h2><span class="muted">' . count($list) . ' lecture(s)</span></div>';
        if (!$list) echo '<p class="empty">No lectures on this day.</p>';
        foreach ($list as $it) {
            echo '<div class="day-row"><div class="time">' . hhmm($it['start_time']) . '<small>' . hhmm($it['end_time']) . '</small></div><div class="tt-cell"><strong>' . e($it['title']) . '</strong><span>' . e($it['sub']) . '</span></div></div>';
        }
        echo '</div>';
    } elseif ($view === 'week') {
        timetable_grid($items, $monday);
    } else {
        $by = [];
        foreach ($items as $it) $by[$it['day']][] = $it;
        $hol = [];
        foreach (q("SELECT hdate, title FROM holidays WHERE hdate BETWEEN ? AND ?", [$first, date('Y-m-t', strtotime($first))]) as $h) $hol[$h['hdate']] = $h['title'];
        $lead = (int)date('N', strtotime($first)) - 1; $n = (int)date('t', strtotime($first));
        echo '<div class="cal-wrap"><table class="cal"><thead><tr>';
        foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $nm) echo '<th>' . $nm . '</th>';
        echo '</tr></thead><tbody><tr>';
        for ($i = 0; $i < $lead; $i++) echo '<td class="blank"></td>';
        $col = $lead;
        for ($d = 1; $d <= $n; $d++) {
            if ($col === 7) { echo '</tr><tr>'; $col = 0; }
            $ds = date('Y-m-', strtotime($first)) . sprintf('%02d', $d);
            $list = $by[date('D', strtotime($ds))] ?? [];
            if (isset($hol[$ds])) $list = [];
            echo '<td class="' . ($ds === date('Y-m-d') ? 'today ' : '') . (isset($hol[$ds]) ? 'holiday ' : '') . ($list ? '' : 'off') . '"><a class="dn" href="' . e($link('day', $ds)) . '">' . $d . '</a>';
            if (isset($hol[$ds])) echo '<span class="chip hol" title="' . e($hol[$ds]) . '">' . e($hol[$ds]) . '</span>';
            foreach (array_slice($list, 0, 3) as $it) {
                echo '<span class="chip" title="' . e($it['title'] . ' · ' . $it['sub']) . '">' . hhmm($it['start_time']) . ' ' . e($it['code']) . '</span>';
            }
            if (count($list) > 3) echo '<a class="more" href="' . e($link('day', $ds)) . '">+' . (count($list) - 3) . ' more</a>';
            echo '</td>'; $col++;
        }
        while ($col > 0 && $col < 7) { echo '<td class="blank"></td>'; $col++; }
        echo '</tr></tbody></table></div>';
    }
}

// ---------- One classroom / faculty / class = one lecture per time slot ----------
function tt_conflict($sem, $fac, $room, $slot, $ignore = 0, $subject = 0) {
    return Container::conflicts()->check((int)$sem, (int)$fac, (int)$room, (int)$slot, (int)$ignore, (int)$subject);
}

// ---------- Activity log, holidays, attendance planning ----------
function log_activity($action, $detail = '') {
    global $pdo;
    try {
        $u = current_user();
        $pdo->prepare("INSERT INTO activity_log (user_id, action, detail, ip) VALUES (?, ?, ?, ?)")
            ->execute([$u['id'] ?? null, $action, mb_substr((string)$detail, 0, 250), $_SERVER['REMOTE_ADDR'] ?? '']);
    } catch (Throwable $x) { /* logging must never break a page */ }
}
function holiday_title($date) { return qv("SELECT title FROM holidays WHERE hdate = ?", [$date]); }

// For $p present out of $t held and a required $min %: how many classes can still be missed, or must be attended in a row.
function att_need($p, $t, $min) { return AttendancePlanner::plan((int)$p, (int)$t, (float)$min); }
function att_plan_text($p, $t, $min) { return AttendancePlanner::advice((int)$p, (int)$t, (float)$min); }

// ---------- Notices ----------
function visible_notices($limit = 20) {
    $u = current_user(); $limit = max(1, (int)$limit); $params = [];
    if ($u['role'] === 'admin') {
        $where = '1 = 1';
    } elseif ($u['role'] === 'faculty') {
        $where = "(n.audience IN ('all', 'faculty') OR n.author_id = ?)"; $params[] = $u['id'];
    } else {
        $st = current_student();
        $where = "(n.audience IN ('all', 'students') OR (n.audience = 'class' AND n.semester_id = ?))"; $params[] = (int)($st['semester_id'] ?? 0);
    }
    return q("SELECT n.*, u.name AS author, CONCAT(co.name, ' - ', sm.name) AS class_name
              FROM notices n JOIN users u ON u.id = n.author_id
              LEFT JOIN semesters sm ON sm.id = n.semester_id LEFT JOIN courses co ON co.id = sm.course_id
              WHERE $where ORDER BY n.created_at DESC, n.id DESC LIMIT $limit", $params);
}
function render_notice_cards(array $rows, $allowDelete = false) {
    $u = current_user();
    if (!$rows) { echo '<p class="empty">No notices yet.</p>'; return; }
    $labels = ['all' => 'Everyone', 'students' => 'Students', 'faculty' => 'Faculty'];
    echo '<div class="notes">';
    foreach ($rows as $n) {
        $aud = $n['audience'] === 'class' ? ($n['class_name'] ?: 'One class') : ($labels[$n['audience']] ?? $n['audience']);
        echo '<article class="note"><h3>' . e($n['title']) . '</h3><span class="muted">' . e($n['author']) . ' · ' . e(date('d M Y', strtotime($n['created_at']))) . ' · <span class="badge">' . e($aud) . '</span></span>';
        echo '<p>' . nl2br(e($n['body'])) . '</p>';
        if ($allowDelete && ($u['role'] === 'admin' || (int)$n['author_id'] === (int)$u['id'])) {
            echo '<form method="post" class="inline" data-confirm="Delete this notice?">' . csrf_field() . '<input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="' . (int)$n['id'] . '"><button class="btn btn-sm btn-danger" type="submit">Delete</button></form>';
        }
        echo '</article>';
    }
    echo '</div>';
}
function notices_card($limit = 3) {
    $role = current_user()['role'];
    echo '<div class="card"><div class="card-head"><h2>Latest notices</h2><a href="notices.php">All notices</a></div>';
    $rows = visible_notices($limit);
    if (!$rows) echo '<p class="empty">No notices yet.</p>';
    foreach ($rows as $n) {
        echo '<div class="notice-line"><strong>' . e($n['title']) . '</strong><span class="muted"> · ' . e(date('d M', strtotime($n['created_at']))) . '</span><br><span class="muted">' . e(mb_strimwidth($n['body'], 0, 110, '…')) . '</span></div>';
    }
    echo '</div>';
}

// ---------- Simple charts (pure HTML/CSS, no library needed) ----------
function chart_bars(array $items, $unit = '', $max = null) {
    $vals = array_map(fn($i) => (float)$i[1], $items);
    $max = $max ?: max(array_merge([1], $vals));
    echo '<div class="chart">';
    foreach ($items as $i) {
        $h = min(100, round(((float)$i[1]) * 100 / $max));
        echo '<div class="chart-col"><span class="chart-val">' . e($i[1]) . e($unit) . '</span><div class="chart-bar" style="height:' . $h . '%"></div><span class="chart-label">' . e($i[0]) . '</span></div>';
    }
    echo '</div>';
}
function chart_hbars(array $items, $unit = '') {
    $vals = array_map(fn($i) => (float)$i[1], $items);
    $max = max(array_merge([1], $vals));
    echo '<div class="hbars">';
    foreach ($items as $i) {
        echo '<div class="hbar"><span class="hl">' . e($i[0]) . '</span><div class="hb"><span style="width:' . round(((float)$i[1]) * 100 / $max) . '%"></span></div><span class="hv">' . e($i[1]) . e($unit) . '</span></div>';
    }
    echo '</div>';
}

// ---------- Resource-management helpers (v9) ----------
/** Coloured pill for a status value such as "pending", "approved", "needs_repair". */
function status_badge($status) {
    $cls = [
        'pending' => 'warn', 'requested' => 'warn', 'issued' => 'warn', 'open' => 'warn', 'needs_repair' => 'warn', 'medium' => 'warn',
        'in_progress' => 'info', 'under_repair' => 'info',
        'rejected' => 'low', 'high' => 'low',
        'cancelled' => 'muted', 'retired' => 'muted', 'closed' => 'muted', 'low' => 'muted', 'used' => 'muted',
    ][$status] ?? '';
    return '<span class="badge ' . $cls . '">' . e(ucfirst(str_replace('_', ' ', (string)$status))) . '</span>';
}

/** Rooms as id => "LH-101 (60 seats, Lecture Hall)" for select boxes. */
function room_options() {
    $o = [];
    foreach (q("SELECT id, name, capacity, type FROM classrooms ORDER BY name") as $r) {
        $o[$r['id']] = $r['name'] . ' (' . $r['capacity'] . ' seats, ' . $r['type'] . ')';
    }
    return $o;
}

/** Run a form action: green flash on success, the rule that was broken on a ValidationException. */
function handle_action(callable $work, $successMessage) {
    try {
        $work();
        flash('success', $successMessage);
        return true;
    } catch (\App\Core\ValidationException $ex) {
        flash('error', $ex->getMessage());
    } catch (\PDOException $ex) {
        error_log('[CRM] ' . $ex->getMessage());
        flash('error', $ex->getCode() == '23000' ? 'That record already exists, or it is still used by other records.' : 'Database error. Please try again.');
    }
    return false;
}

/** Notification bell for the top bar. */
function notification_bell() {
    $u = current_user();
    if (!$u) return '';
    try { $n = Container::notifications()->unreadCount((int)$u['id']); } catch (Throwable $x) { $n = 0; }
    return '<a class="bell" href="' . e(url('notifications.php')) . '" aria-label="Notifications' . ($n ? ', ' . $n . ' unread' : '') . '">Alerts' . ($n ? '<span class="bell-count">' . $n . '</span>' : '') . '</a>';
}

/** Shared "Report an issue" page for faculty and students (admins manage all tickets in admin/maintenance.php). */
function render_maintenance_page() {
    $u = current_user();
    $assets = q("SELECT a.id, CONCAT(a.asset_tag, ' - ', a.name, COALESCE(CONCAT(' (', c.name, ')'), '')) AS label
                 FROM assets a LEFT JOIN classrooms c ON c.id = a.classroom_id WHERE a.status <> 'retired' ORDER BY a.asset_tag");
    $mine = q("SELECT t.*, c.name AS room, a.asset_tag FROM maintenance_tickets t
               LEFT JOIN classrooms c ON c.id = t.classroom_id LEFT JOIN assets a ON a.id = t.asset_id
               WHERE t.reported_by = ? ORDER BY t.id DESC", [$u['id']]);
    $assetOptions = [];
    foreach ($assets as $a) $assetOptions[$a['id']] = $a['label'];

    echo '<div class="card"><div class="card-head"><h2>Report a problem with a room or equipment</h2></div>';
    echo '<form method="post" class="form-grid">' . csrf_field();
    echo '<label>What is wrong?<input type="text" name="title" maxlength="160" placeholder="e.g. Projector shows no picture" required></label>';
    echo '<label>Room' . field_input('classroom_id', ['type' => 'select', 'options' => room_options()], '') . '</label>';
    echo '<label>Equipment <small>(optional)</small>' . field_input('asset_id', ['type' => 'select', 'options' => $assetOptions], '') . '</label>';
    echo '<label>Priority' . field_input('priority', ['type' => 'select', 'options' => ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High - class cannot run'], 'required' => true], 'medium') . '</label>';
    echo '<label class="span-all">Details <small>(optional)</small><textarea name="description" rows="2"></textarea></label>';
    echo '<div class="form-actions"><button class="btn btn-primary" type="submit">Report issue</button></div></form></div>';

    echo '<div class="card"><div class="card-head"><h2>My reported issues</h2></div><div class="table-wrap"><table class="table">';
    echo '<thead><tr><th>Issue</th><th>Where</th><th>Priority</th><th>Status</th><th>Update</th></tr></thead><tbody>';
    if (!$mine) echo '<tr><td colspan="5" class="empty">You have not reported any issues.</td></tr>';
    foreach ($mine as $t) {
        $update = $t['resolution'] ?: ($t['assigned_to'] ? 'Assigned to ' . $t['assigned_to'] : 'Waiting for the admin');
        echo '<tr><td>' . e($t['title']) . '<br><small class="muted">' . e(date('d M Y', strtotime($t['created_at']))) . '</small></td>'
            . '<td>' . e(trim(($t['room'] ?? '') . ' ' . ($t['asset_tag'] ?? ''))) . '</td><td>' . status_badge($t['priority']) . '</td>'
            . '<td>' . status_badge($t['status']) . '</td><td class="muted">' . e($update) . '</td></tr>';
    }
    echo '</tbody></table></div></div>';
}

/** POST handler for the shared maintenance page; call before the header is printed. */
function handle_maintenance_post() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    csrf_check();
    $u = current_user();
    handle_action(function () use ($u) {
        $id = Container::maintenance()->report((int)$u['id'], $_POST);
        log_activity('ticket', 'Reported issue #' . $id);
    }, 'Thank you. The issue was reported to the admin.');
    redirect('maintenance.php');
}
