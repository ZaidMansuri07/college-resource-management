<?php
// ---- Database settings (edit if your MySQL login differs) ----
define('DB_HOST', 'localhost');
define('DB_NAME', 'college_resource_management');
define('DB_USER', 'root');
define('DB_PASS', '');

date_default_timezone_set('Asia/Kolkata');   // change if your college is in another time zone
if (session_status() === PHP_SESSION_NONE) { session_start(); }
ob_start();

// Show a readable message (with file and line) instead of a blank page if something fails.
set_exception_handler(function ($ex) {
    while (ob_get_level() > 0) { ob_end_clean(); }
    http_response_code(500);
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Error</title></head><body style="font-family:Arial,sans-serif;max-width:760px;margin:40px auto;padding:0 16px">';
    echo '<h2 style="color:#b3261e">Something went wrong</h2>';
    echo '<p><strong>' . htmlspecialchars($ex->getMessage()) . '</strong></p>';
    echo '<p style="color:#555">File: ' . htmlspecialchars(basename($ex->getFile())) . ' &middot; line ' . (int)$ex->getLine() . '</p>';
    echo '<p>Open <a href="check.php">check.php</a> to test the database, or import <code>database/college_resource_management.sql</code> again.</p></body></html>';
});

define('BASE_PATH', str_replace('\\', '/', realpath(__DIR__ . '/..')));
$docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
// URL prefix of the project, e.g. /college-resource-management on XAMPP. Set manually if auto-detect fails.
define('BASE_URL', rtrim($docRoot !== '' ? str_replace($docRoot, '', BASE_PATH) : '', '/'));

try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '+05:30'");   // keep MySQL dates in step with PHP (IST)
} catch (PDOException $ex) {
    http_response_code(500);
    die('<h2>Database connection failed</h2><p>Import <code>database/college_resource_management.sql</code> in phpMyAdmin and check the settings in <code>config/db.php</code>.</p><pre>' . htmlspecialchars($ex->getMessage()) . '</pre>');
}
