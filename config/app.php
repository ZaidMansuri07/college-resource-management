<?php
/**
 * Application settings.
 *
 * Do not put passwords or API keys in this file. Copy config/local.example.php to config/local.php
 * (it is git-ignored) and override any constant there; values in local.php win.
 */
$localConfig = __DIR__ . '/local.php';
if (is_file($localConfig)) {
    require_once $localConfig;
}

// Database
defined('DB_HOST') || define('DB_HOST', getenv('CRM_DB_HOST') ?: 'localhost');
defined('DB_NAME') || define('DB_NAME', getenv('CRM_DB_NAME') ?: 'college_resource_management');
defined('DB_USER') || define('DB_USER', getenv('CRM_DB_USER') ?: 'root');
defined('DB_PASS') || define('DB_PASS', getenv('CRM_DB_PASS') ?: '');

// Behaviour
defined('APP_TIMEZONE') || define('APP_TIMEZONE', 'Asia/Kolkata');
defined('APP_DEBUG') || define('APP_DEBUG', false);               // true = show error details (never on a live server)
defined('APP_DEMO') || define('APP_DEMO', true);                  // true = show demo logins on the sign-in page
defined('SESSION_IDLE_MINUTES') || define('SESSION_IDLE_MINUTES', 30);
defined('APP_URL') || define('APP_URL', (string)(getenv('APP_URL') ?: ''));   // e.g. https://crm.college.edu - used to build reset links

// AI assistant (optional). Works without a key using built-in answers from the database.
defined('CLAUDE_API_KEY') || define('CLAUDE_API_KEY', getenv('CLAUDE_API_KEY') ?: '');
defined('CLAUDE_MODEL') || define('CLAUDE_MODEL', 'claude-sonnet-5-5');
