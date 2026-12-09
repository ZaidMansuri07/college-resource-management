<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    log_activity('backup', 'Database backup downloaded');
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    while (ob_get_level() > 0) { ob_end_clean(); }
    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="backup-' . date('Y-m-d-His') . '.sql"');
    echo "-- College Resource Management backup " . date('Y-m-d H:i:s') . "\nSET FOREIGN_KEY_CHECKS=0;\n\n";
    foreach ($tables as $t) {
        $create = $pdo->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM);
        echo "DROP TABLE IF EXISTS `$t`;\n" . $create[1] . ";\n";
        $rows = $pdo->query("SELECT * FROM `$t`");
        while ($r = $rows->fetch(PDO::FETCH_NUM)) {
            $vals = [];
            foreach ($r as $v) { $vals[] = $v === null ? 'NULL' : $pdo->quote((string)$v); }
            echo "INSERT INTO `$t` VALUES (" . implode(',', $vals) . ");\n";
        }
        echo "\n";
    }
    echo "SET FOREIGN_KEY_CHECKS=1;\n";
    exit;
}
$pageTitle = 'Backup';
include __DIR__ . '/../includes/header.php';
?>
<div class="card"><div class="card-head"><h2>Download a database backup</h2></div>
<p>Creates one .sql file with every table and all data. Restore it later by importing the file in phpMyAdmin. Keep the file in a safe place: it contains user records.</p>
<form method="post"><?= csrf_field() ?><button class="btn btn-primary" type="submit">Download backup (.sql)</button></form></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
