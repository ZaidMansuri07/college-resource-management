<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';

/**
 * The signed-in user, or null. An admin may deactivate an account while its
 * owner is signed in, so the status is re-checked and that session ends at once.
 */
function active_user() {
    $u = current_user();
    if (!$u) return null;
    if (qv("SELECT status FROM users WHERE id = ?", [$u['id']]) !== 'active') {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('error', 'Your account is inactive. Please contact the college office.');
        return null;
    }
    return $u;
}

function require_login() {
    $u = active_user();
    if (!$u) { redirect(url('login.php')); }
    return $u;
}

function require_role($role) {
    $u = require_login();
    if ($u['role'] !== $role) { redirect(url($u['role'] . '/dashboard.php')); }
}
