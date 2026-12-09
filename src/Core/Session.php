<?php
namespace App\Core;

/**
 * Starts the PHP session with safe cookie settings and signs a user out after a period of inactivity.
 */
final class Session
{
    public static function start(int $idleMinutes): void
    {
        if (PHP_SAPI === 'cli' || session_status() !== PHP_SESSION_NONE) {
            return;
        }
        session_name('CRMSESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,                       // JavaScript cannot read the session cookie
            'samesite' => 'Lax',                      // cookie is not sent on cross-site POSTs
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
        session_start();

        $now = time();
        $last = (int)($_SESSION['last_seen'] ?? 0);
        if (isset($_SESSION['user']) && $last > 0 && $now - $last > $idleMinutes * 60) {
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION['flash'][] = ['type' => 'info', 'msg' => 'You were signed out after ' . $idleMinutes . ' minutes of inactivity.'];
        }
        $_SESSION['last_seen'] = $now;
    }
}
