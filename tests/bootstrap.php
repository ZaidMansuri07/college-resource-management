<?php
/**
 * Test bootstrap: loads the app classes and builds a separate test database (crm_test by default)
 * from database/college_resource_management.sql, so tests never touch the real data.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/autoload.php';
require_once __DIR__ . '/TestCase.php';

date_default_timezone_set(APP_TIMEZONE);

use App\Core\Database;
use App\Services\Container;

final class TestDatabase
{
    private static ?string $schema = null;

    public static function name(): string
    {
        return getenv('CRM_TEST_DB') ?: 'crm_test';
    }

    /** Drop and re-create the test database with the schema and demo data. */
    public static function reset(): void
    {
        $name = self::name();
        if (!preg_match('/^[A-Za-z0-9_]+$/', $name) || $name === DB_NAME) {
            throw new RuntimeException('Refusing to use "' . $name . '" as the test database.');
        }
        if (self::$schema === null) {
            $sql = file_get_contents(__DIR__ . '/../database/college_resource_management.sql');
            self::$schema = str_replace(
                ['CREATE DATABASE IF NOT EXISTS college_resource_management', 'USE college_resource_management;'],
                ['CREATE DATABASE IF NOT EXISTS `' . $name . '`', 'USE `' . $name . '`;'],
                $sql
            );
        }
        $admin = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => true,          // allows the multi-statement schema file
        ]);
        $admin->exec("SET time_zone = '" . date('P') . "'");
        $admin->exec('DROP DATABASE IF EXISTS `' . $name . '`');
        $admin->exec(self::$schema);
        $admin = null;

        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . $name . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '" . date('P') . "'");
        Database::useConnection($pdo);
        Container::reset();
    }

    public static function drop(): void
    {
        $admin = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS);
        $admin->exec('DROP DATABASE IF EXISTS `' . self::name() . '`');
    }
}
