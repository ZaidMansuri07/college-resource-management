<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('faculty');
$f = current_faculty();
$fid = (int)$f['id'];
$dir = BASE_PATH . '/uploads/notes/';
$allowed = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'zip', 'png', 'jpg', 'jpeg'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        if (($_POST['do'] ?? '') === 'delete') {
            $n = q1("SELECT * FROM notes WHERE id = ? AND faculty_id = ?", [(int)$_POST['id'], $fid]);
            if ($n) {
                $pdo->prepare("DELETE FROM notes WHERE id = ?")->execute([$n['id']]);
                if (is_file($dir . $n['file_name'])) @unlink($dir . $n['file_name']);
            }
            flash('success', 'Note deleted.');
        } else {
            $subId = (int)($_POST['subject_id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            if (!q1("SELECT 1 FROM faculty_subjects WHERE faculty_id = ? AND subject_id = ?", [$fid, $subId])) throw new RuntimeException('Choose one of your subjects.');
            if ($title === '') throw new RuntimeException('Title is required.');
            $file = $_FILES['file'] ?? null;
            if (!$file || $file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Choose a file to upload (check the upload size limit in php.ini).');
            if ($file['size'] > 10 * 1024 * 1024) throw new RuntimeException('File is larger than 10 MB.');
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true)) throw new RuntimeException('Allowed types: ' . implode(', ', $allowed) . '.');
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $stored = bin2hex(random_bytes(8)) . '.' . $ext;
            if (!move_uploaded_file($file['tmp_name'], $dir . $stored)) throw new RuntimeException('Could not save the file. Check folder permissions on uploads/notes.');
            $pdo->prepare("INSERT INTO notes (faculty_id, subject_id, title, description, file_name, original_name) VALUES (?, ?, ?, ?, ?, ?)")
                ->execute([$fid, $subId, $title, trim($_POST['description'] ?? ''), $stored, basename($file['name'])]);
            flash('success', 'Note uploaded.');
        }
    } catch (Throwable $ex) { flash('error', $ex->getMessage()); }
    redirect('notes.php');
}

$pageTitle = 'Notes';
include __DIR__ . '/../includes/header.php';
$subjects = q("SELECT s.id, CONCAT(s.code, ' - ', s.name) AS label FROM faculty_subjects fs JOIN subjects s ON s.id = fs.subject_id WHERE fs.faculty_id = ? ORDER BY s.code", [$fid]);
$notes = q("SELECT n.*, CONCAT(s.code, ' - ', s.name) AS subject FROM notes n JOIN subjects s ON s.id = n.subject_id WHERE n.faculty_id = ? ORDER BY n.created_at DESC", [$fid]);
?>
<div class="card"><div class="card-head"><h2>Share a note</h2></div>
<form method="post" enctype="multipart/form-data" class="form-grid"><?= csrf_field() ?>
  <label>Subject<select name="subject_id" required><option value="">Select…</option>
    <?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['label']) ?></option><?php endforeach; ?></select></label>
  <label>Title<input type="text" name="title" required></label>
  <label>File <small>(PDF, Office, image, zip — up to 10 MB)</small><input type="file" name="file" required></label>
  <label>Description<input type="text" name="description"></label>
  <div class="form-actions"><button class="btn btn-primary" type="submit">Upload note</button></div>
</form></div>

<div class="notes">
<?php if (!$notes): ?><p class="empty">You have not shared any notes yet.</p><?php endif; ?>
<?php foreach ($notes as $n): ?>
  <article class="note"><h3><?= e($n['title']) ?></h3><span class="muted"><?= e($n['subject']) ?> · <?= e(date('d M Y', strtotime($n['created_at']))) ?></span>
    <p><?= e($n['description']) ?></p>
    <a class="btn btn-sm" href="<?= url('uploads/notes/' . $n['file_name']) ?>" download="<?= e($n['original_name']) ?>">Download</a>
    <form method="post" class="inline" data-confirm="Delete this note?"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int)$n['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">Delete</button></form>
  </article>
<?php endforeach; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
