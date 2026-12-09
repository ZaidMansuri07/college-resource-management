<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('student');
$pageTitle = 'Notices';
include __DIR__ . '/../includes/header.php';
render_notice_cards(visible_notices(50), false);
include __DIR__ . '/../includes/footer.php';
