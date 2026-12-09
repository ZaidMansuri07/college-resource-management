<?php
/**
 * Minimal xUnit-style base class (no Composer / PHPUnit needed, so tests run on plain XAMPP).
 * Every public method whose name starts with "test" is a test. setUp() runs before each one.
 */
abstract class TestCase
{
    /** @var bool true when this test class needs a fresh copy of the test database before each test */
    protected bool $usesDatabase = false;

    public function setUp(): void
    {
        if ($this->usesDatabase) {
            TestDatabase::reset();
        }
    }

    protected function assertSame($expected, $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            throw new AssertionFailed(($message ? $message . ': ' : '') . 'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
        }
    }

    protected function assertTrue($condition, string $message = 'expected true'): void
    {
        if ($condition !== true) {
            throw new AssertionFailed($message);
        }
    }

    protected function assertFalse($condition, string $message = 'expected false'): void
    {
        if ($condition !== false) {
            throw new AssertionFailed($message);
        }
    }

    protected function assertCount(int $expected, array $items, string $message = ''): void
    {
        $this->assertSame($expected, count($items), $message ?: 'item count');
    }

    protected function assertStringContains(string $needle, string $haystack): void
    {
        if (strpos($haystack, $needle) === false) {
            throw new AssertionFailed('expected "' . $haystack . '" to contain "' . $needle . '"');
        }
    }

    /** Assert that $fn throws $class, optionally with a message containing $contains. */
    protected function assertThrows(string $class, callable $fn, string $contains = ''): void
    {
        try {
            $fn();
        } catch (Throwable $ex) {
            if (!$ex instanceof $class) {
                throw new AssertionFailed('expected ' . $class . ', got ' . get_class($ex) . ': ' . $ex->getMessage());
            }
            if ($contains !== '' && stripos($ex->getMessage(), $contains) === false) {
                throw new AssertionFailed('exception message "' . $ex->getMessage() . '" does not contain "' . $contains . '"');
            }
            return;
        }
        throw new AssertionFailed('expected ' . $class . ' to be thrown');
    }

    /** Next date (from tomorrow) that falls on the given weekday, e.g. "Mon". */
    protected static function nextWeekday(string $day): string
    {
        for ($i = 1; $i <= 7; $i++) {
            $d = date('Y-m-d', strtotime("+$i day"));
            if (date('D', strtotime($d)) === $day) {
                return $d;
            }
        }
        throw new LogicException('unreachable');
    }
}

final class AssertionFailed extends Exception
{
}
