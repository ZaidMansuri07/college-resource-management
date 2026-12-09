<?php
/**
 * Bootstrap: loaded first by every page. Loads settings and classes, starts the session,
 * sends security headers, installs the error handler and opens the database connection.
 */
require_once __DIR__ . '/app.php';
require_once __DIR__ . '/../src/autoload.php';

use App\Core\Database;
use App\Core\Session;

date_default_timezone_set(APP_TIMEZONE);
Session::start(SESSION_IDLE_MINUTES);
ob_start();

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');            // no click-jacking inside other sites' frames
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
}

// A readable error page instead of a blank screen. Details only when APP_DEBUG is on.
set_exception_handler(function (Throwable $ex) {
    while (ob_get_level() > 0) { ob_end_clean(); }
    error_log('[CRM] ' . get_class($ex) . ': ' . $ex->getMessage() . ' in ' . $ex->getFile() . ':' . $ex->getLine());
    http_response_code(500);
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Error</title></head><body style="font-family:Arial,sans-serif;max-width:760px;margin:40px auto;padding:0 16px">';
    echo '<h2 style="color:#b3261e">Something went wrong</h2>';
    if (APP_DEBUG) {
        echo '<p><strong>' . htmlspecialchars($ex->getMessage()) . '</strong></p>';
        echo '<p style="color:#555">File: ' . htmlspecialchars(basename($ex->getFile())) . ' &middot; line ' . (int)$ex->getLine() . '</p>';
        echo '<p>Open <a href="' . htmlspecialchars(BASE_URL) . '/check.php">check.php</a> to test the database.</p>';
    } else {
        echo '<p>Please go back and try again. If it keeps happening, tell the administrator the time it happened.</p>';
    }
    echo '</body></html>';
});

define('BASE_PATH', str_replace('\\', '/', realpath(__DIR__ . '/..')));
$docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
// URL prefix of the project, e.g. /college-resource-management on XAMPP. Set manually if auto-detect fails.
define('BASE_URL', rtrim($docRoot !== '' ? str_replace($docRoot, '', BASE_PATH) : '', '/'));

try {
    Database::configure(DB_HOST, DB_NAME, DB_USER, DB_PASS);
    $pdo = Database::instance()->pdo();      // kept for older pages that use $pdo directly
} catch (PDOException $ex) {
    http_response_code(500);
    die('<h2>Database connection failed</h2><p>Start MySQL, import <code>database/college_resource_management.sql</code> in phpMyAdmin and check the settings in <code>config/local.php</code>.</p>'
        . (APP_DEBUG ? '<pre>' . htmlspecialchars($ex->getMessage()) . '</pre>' : ''));
}
