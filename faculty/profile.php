<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('faculty');
$pageTitle = 'Profile';
include __DIR__ . '/../includes/header.php';
render_profile();
include __DIR__ . '/../includes/footer.php';
