<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';

function require_role($role) {
    $u = current_user();
    if (!$u) { redirect(url('login.php')); }
    if ($u['role'] !== $role) { redirect(url($u['role'] . '/dashboard.php')); }
}
