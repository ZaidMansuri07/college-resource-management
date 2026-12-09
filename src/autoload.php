<?php
/**
 * PSR-4 style autoloader: class App\Services\RoomBookingService lives in src/Services/RoomBookingService.php.
 * Kept dependency-free so the project runs on a plain XAMPP install without Composer.
 */
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});
