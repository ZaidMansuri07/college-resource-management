<?php
/**
 * Student: report a broken projector, PC, AC or room problem and follow its status.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('student');
handle_maintenance_post();
$pageTitle = 'Report an issue';
include __DIR__ . '/../includes/header.php';
render_maintenance_page();
include __DIR__ . '/../includes/footer.php';
