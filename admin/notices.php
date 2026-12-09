<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['do'] ?? '') === 'delete') {
        $pdo->prepare("DELETE FROM notices WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        log_activity('notice', 'Deleted notice #' . (int)($_POST['id'] ?? 0));
        flash('success', 'Notice deleted.');
    } else {
        $title = trim($_POST['title'] ?? ''); $body = trim($_POST['body'] ?? ''); $aud = $_POST['audience'] ?? 'all';
        $sem = (int)($_POST['semester_id'] ?? 0);
        if ($title === '' || $body === '') {
            flash('error', 'Title and message are required.');
        } elseif (!in_array($aud, ['all', 'students', 'faculty', 'class'], true)) {
            flash('error', 'Choose who should see the notice.');
        } elseif ($aud === 'class' && !$sem) {
            flash('error', 'Choose the class for this notice.');
        } else {
            $pdo->prepare("INSERT INTO notices (author_id, title, body, audience, semester_id) VALUES (?, ?, ?, ?, ?)")
                ->execute([current_user()['id'], $title, $body, $aud, $aud === 'class' ? $sem : null]);
            log_activity('notice', 'Posted: ' . $title);
            flash('success', 'Notice posted.');
        }
    }
    redirect('notices.php');
}
$pageTitle = 'Notices';
include __DIR__ . '/../includes/header.php';
?>
<div class="card"><div class="card-head"><h2>Post a notice</h2></div>
<form method="post" class="form-grid"><?= csrf_field() ?>
  <label>Title<input type="text" name="title" maxlength="160" required></label>
  <label>Visible to
    <select name="audience"><option value="all">Everyone</option><option value="students">All students</option><option value="faculty">All faculty</option><option value="class">One class</option></select></label>
  <label>Class (only for “One class”)
    <select name="semester_id"><option value="">Select…</option>
      <?php foreach (q(SEM_SQL) as $r): $a = array_values($r); ?><option value="<?= (int)$a[0] ?>"><?= e($a[1]) ?></option><?php endforeach; ?></select></label>
  <label style="grid-column:1/-1">Message<textarea name="body" rows="3" required></textarea></label>
  <div class="form-actions"><button class="btn btn-primary" type="submit">Post notice</button></div>
</form></div>
<?php render_notice_cards(visible_notices(50), true);
include __DIR__ . '/../includes/footer.php'; ?>
