<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
$u = current_user();
redirect($u ? url($u['role'] . '/dashboard.php') : url('login.php'));
