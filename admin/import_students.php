<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

if (isset($_GET['sample'])) {
    while (ob_get_level() > 0) { ob_end_clean(); }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="students-sample.csv"');
    $first = qv("SELECT id FROM semesters ORDER BY id LIMIT 1") ?: 1;
    echo "name,email,password,roll_no,semester_id\nRiya Shah,riya@student.test,Welcome@2026," . "CE26050," . $first . "\nKabir Patel,kabir@student.test,Welcome@2026,CE26051," . $first . "\n";
    exit;
}

$report = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $file = $_FILES['csv'] ?? null;
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        flash('error', 'Choose a CSV file to upload.');
        redirect('import_students.php');
    }
    $h = fopen($file['tmp_name'], 'r');
    $head = fgetcsv($h);
    $map = [];
    if ($head) { foreach ($head as $i => $c) { $map[strtolower(trim(str_replace("\xEF\xBB\xBF", '', $c)))] = $i; } }
    foreach (['name', 'email', 'roll_no', 'semester_id'] as $need) {
        if (!isset($map[$need])) { flash('error', 'The CSV must have the columns: name, email, password, roll_no, semester_id.'); fclose($h); redirect('import_students.php'); }
    }
    $semIds = array_map('intval', array_column(q("SELECT id FROM semesters"), 'id'));
    $ok = 0; $errors = []; $line = 1;
    while (($row = fgetcsv($h)) !== false) {
        $line++;
        if (count($row) === 1 && trim($row[0]) === '') continue;
        $get = function ($k) use ($map, $row) { return isset($map[$k], $row[$map[$k]]) ? trim($row[$map[$k]]) : ''; };
        $name = $get('name'); $email = $get('email'); $pass = $get('password'); $roll = $get('roll_no'); $sem = (int)$get('semester_id');
        try {
            if ($name === '' || $roll === '') throw new RuntimeException('name and roll_no are required');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('invalid e-mail');
            if (!in_array($sem, $semIds, true)) throw new RuntimeException('unknown semester_id ' . $sem);
            if (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) throw new RuntimeException('password must be 8+ characters with a letter and a number');
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'student')")->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            $uid = $pdo->lastInsertId();
            $pdo->prepare("INSERT INTO students (user_id, semester_id, roll_no) VALUES (?, ?, ?)")->execute([$uid, $sem, $roll]);
            $pdo->commit();
            $ok++;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $msg = $ex instanceof PDOException ? 'e-mail or roll number already exists' : $ex->getMessage();
            $errors[] = 'Row ' . $line . ': ' . $msg;
        }
    }
    fclose($h);
    log_activity('import', $ok . ' students imported, ' . count($errors) . ' rows failed');
    $report = ['ok' => $ok, 'errors' => $errors];
}
$pageTitle = 'Import students';
include __DIR__ . '/../includes/header.php';
if ($report) {
    echo '<div class="alert ' . ($report['errors'] ? 'alert-info' : 'alert-success') . '"><strong>' . (int)$report['ok'] . ' student(s) imported.</strong>';
    if ($report['errors']) echo ' ' . count($report['errors']) . ' row(s) were skipped:<br>' . implode('<br>', array_map('e', array_slice($report['errors'], 0, 20)));
    echo '</div>';
}
?>
<div class="grid-2">
  <div class="card"><div class="card-head"><h2>Upload a CSV file</h2></div>
    <form method="post" enctype="multipart/form-data" class="form-grid one"><?= csrf_field() ?>
      <label>CSV file<input type="file" name="csv" accept=".csv,text/csv" required></label>
      <div class="form-actions"><button class="btn btn-primary" type="submit">Import students</button><a class="btn" href="?sample=1">Download sample CSV</a></div>
    </form>
    <p class="muted">Columns: <code>name, email, password, roll_no, semester_id</code>. Each password needs 8+ characters with a letter and a number.</p></div>
  <div class="card"><div class="card-head"><h2>Class ids</h2></div>
    <table class="table"><thead><tr><th>semester_id</th><th>Class</th></tr></thead><tbody>
    <?php foreach (q(SEM_SQL) as $r): $a = array_values($r); ?><tr><td><?= (int)$a[0] ?></td><td><?= e($a[1]) ?></td></tr><?php endforeach; ?></tbody></table></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
