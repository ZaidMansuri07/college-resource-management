<?php
/**
 * Router for PHP's built-in server:  php -S localhost:8000 router.php
 * Apache reads the .htaccess files; the built-in server does not, so this file applies the same rules:
 * uploaded files, config, source, database and tests are never served directly.
 */
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
if (preg_match('#^/(uploads|config|src|database|tests|docs|includes|\.git)(/|$)#i', $path)) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}
return false;   // let the built-in server handle the request normally
