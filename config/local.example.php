<?php
// Copy this file to config/local.php and edit it. config/local.php is git-ignored,
// so your passwords and API key never reach GitHub. Delete any line you do not need.

define('DB_HOST', 'localhost');
define('DB_NAME', 'college_resource_management');
define('DB_USER', 'root');
define('DB_PASS', '');

define('APP_DEBUG', true);      // show error details while developing
define('APP_DEMO', true);       // set to false before real use: hides the demo logins
define('APP_URL', '');        // public address, e.g. https://crm.college.edu (used in password-reset links)

// define('CLAUDE_API_KEY', 'sk-ant-...');   // optional: Claude-written answers in the AI assistant
