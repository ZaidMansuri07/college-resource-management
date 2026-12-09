<?php
/**
 * Runs every tests/*Test.php file.
 *
 *   php tests/run.php            all tests
 *   php tests/run.php Booking    only test classes whose name contains "Booking"
 *
 * MySQL must be running. The tests create and drop their own database (crm_test).
 * Exit code 0 = all passed, 1 = at least one failure (usable in CI).
 */
require __DIR__ . '/bootstrap.php';

$filter = $argv[1] ?? '';
$files = glob(__DIR__ . '/*Test.php');
sort($files);
$passed = $failed = 0;
$failures = [];
$started = microtime(true);

foreach ($files as $file) {
    require_once $file;
    $class = basename($file, '.php');
    if ($filter !== '' && stripos($class, $filter) === false) {
        continue;
    }
    echo $class . PHP_EOL;
    foreach (get_class_methods($class) as $method) {
        if (strpos($method, 'test') !== 0) {
            continue;
        }
        $test = new $class();
        try {
            $test->setUp();
            $test->$method();
            $passed++;
            echo "  [PASS] $method" . PHP_EOL;
        } catch (Throwable $ex) {
            $failed++;
            $failures[] = "$class::$method - " . $ex->getMessage();
            echo "  [FAIL] $method - " . $ex->getMessage() . PHP_EOL;
        }
    }
}

try { TestDatabase::drop(); } catch (Throwable $ex) { /* nothing to clean */ }

printf(PHP_EOL . "%d passed, %d failed in %.1fs" . PHP_EOL, $passed, $failed, microtime(true) - $started);
if ($failures) {
    echo PHP_EOL . 'Failures:' . PHP_EOL . ' - ' . implode(PHP_EOL . ' - ', $failures) . PHP_EOL;
}
exit($failed ? 1 : 0);
