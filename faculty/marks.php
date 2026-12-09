<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('faculty');
$f = current_faculty();
$fid = (int)($f['id'] ?? 0);
$subjects = $fid ? q("SELECT s.id, CONCAT(s.code, ' - ', s.name) AS label, s.semester_id FROM faculty_subjects fs JOIN subjects s ON s.id = fs.subject_id WHERE fs.faculty_id = ? ORDER BY s.code", [$fid]) : [];
$subId = (int)($_GET['subject_id'] ?? ($subjects[0]['id'] ?? 0));
$exam = trim($_GET['exam'] ?? 'Mid-1');
if ($exam === '') $exam = 'Mid-1';
$cur = null;
foreach ($subjects as $row) { if ((int)$row['id'] === $subId) $cur = $row; }
if ($cur === null && $subjects) { $cur = $subjects[0]; $subId = (int)$cur['id']; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cur) {
    csrf_check();
    $exam = trim($_POST['exam'] ?? ''); $max = (float)($_POST['max_marks'] ?? 0);
    if ($exam === '' || mb_strlen($exam) > 60 || $max <= 0) {
        flash('error', 'Enter the exam name and the maximum marks.');
    } else {
        try {
            $valid = array_map('intval', array_column(q("SELECT id FROM students WHERE semester_id = ?", [$cur['semester_id']]), 'id'));
            $st = $pdo->prepare("INSERT INTO marks (student_id, subject_id, exam_name, marks, max_marks) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE marks = ?, max_marks = ?");
            $n = 0; $bad = 0;
            $pdo->beginTransaction();
            foreach ((isset($_POST['marks']) && is_array($_POST['marks']) ? $_POST['marks'] : []) as $sid => $val) {
                $val = trim((string)$val);
                if ($val === '' || !in_array((int)$sid, $valid, true)) continue;
                if (!is_numeric($val) || (float)$val < 0 || (float)$val > $max) { $bad++; continue; }
                $st->execute([(int)$sid, $subId, $exam, (float)$val, $max, (float)$val, $max]);
                $n++;
            }
            $pdo->commit();
            log_activity('marks', $n . ' marks saved for subject #' . $subId . ' (' . $exam . ')');
            flash($bad ? 'info' : 'success', $n . ' mark(s) saved.' . ($bad ? ' ' . $bad . ' value(s) were skipped because they were not between 0 and the maximum.' : ''));
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('error', 'Could not save marks: ' . $ex->getMessage());
        }
    }
    redirect('marks.php?subject_id=' . $subId . '&exam=' . urlencode($exam));
}

$pageTitle = 'Marks';
include __DIR__ . '/../includes/header.php';
if (!$subjects) { echo '<div class="alert alert-info">No subjects are assigned to you yet.</div>'; include __DIR__ . '/../includes/footer.php'; exit; }
$students = q("SELECT st.id, st.roll_no, u.name FROM students st JOIN users u ON u.id = st.user_id WHERE st.semester_id = ? ORDER BY st.roll_no", [$cur['semester_id']]);
$have = [];
$maxMarks = 30;
foreach (q("SELECT student_id, marks, max_marks FROM marks WHERE subject_id = ? AND exam_name = ?", [$subId, $exam]) as $r) { $have[(int)$r['student_id']] = $r['marks']; $maxMarks = $r['max_marks']; }
$exams = array_column(q("SELECT DISTINCT exam_name FROM marks WHERE subject_id = ? ORDER BY exam_name", [$subId]), 'exam_name');
?>
<form method="get" class="filters">
  <label>Subject<select name="subject_id" onchange="this.form.submit()"><?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === $subId ? 'selected' : '' ?>><?= e($s['label']) ?></option><?php endforeach; ?></select></label>
  <label>Exam name<input type="text" name="exam" value="<?= e($exam) ?>" list="examList" onchange="this.form.submit()"></label>
  <datalist id="examList"><?php foreach ($exams as $x): ?><option value="<?= e($x) ?>"><?php endforeach; ?></datalist>
</form>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="exam" value="<?= e($exam) ?>">
  <div class="card-head"><h2><?= e($cur['label']) ?> · <?= e($exam) ?></h2><label style="flex-direction:row;align-items:center;gap:8px">Maximum marks <input type="number" name="max_marks" value="<?= e($maxMarks) ?>" min="1" step="0.5" style="width:90px" required></label></div>
  <div class="table-wrap"><table class="table"><thead><tr><th>Roll no.</th><th>Student</th><th>Marks</th></tr></thead><tbody>
  <?php if (!$students): ?><tr><td colspan="3" class="empty">No students in this class.</td></tr><?php endif; ?>
  <?php foreach ($students as $s): ?><tr><td><?= e($s['roll_no']) ?></td><td><?= e($s['name']) ?></td><td><input type="number" name="marks[<?= (int)$s['id'] ?>]" value="<?= isset($have[(int)$s['id']]) ? e($have[(int)$s['id']] + 0) : '' ?>" min="0" step="0.5" style="width:110px"></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <?php if ($students): ?><div class="form-actions" style="margin-top:16px"><button class="btn btn-primary" type="submit">Save marks</button></div><?php endif; ?>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
