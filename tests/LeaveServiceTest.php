<?php
use App\Core\Database;
use App\Core\ValidationException;
use App\Services\Container;

/** Integration tests: leave requests must be sensible and must not overlap. */
final class LeaveServiceTest extends TestCase
{
    protected bool $usesDatabase = true;

    private const NISHA = 3;   // faculty 3 has no leave in the demo data

    private static function day(int $offset): string
    {
        return date('Y-m-d', strtotime(sprintf('%+d days', $offset)));
    }

    public function testValidRequestIsStoredAsPendingAndAdminsAreNotified(): void
    {
        $id = Container::leaves()->apply(self::NISHA, self::day(40), self::day(41), 'Conference');
        $db = Database::instance();
        $this->assertSame('pending', $db->value("SELECT status FROM leave_requests WHERE id = ?", [$id]));
        $this->assertTrue((int)$db->value("SELECT COUNT(*) FROM notifications WHERE link = 'admin/leaves.php'") > 0, 'admin notified');
    }

    public function testPastStartDateIsRejected(): void
    {
        $this->assertThrows(ValidationException::class,
            fn() => Container::leaves()->apply(self::NISHA, self::day(-1) , self::day(1), 'Late'), 'past');
    }

    public function testEndBeforeStartIsRejected(): void
    {
        $this->assertThrows(ValidationException::class,
            fn() => Container::leaves()->apply(self::NISHA, self::day(42), self::day(40), 'Oops'), 'on or after');
    }

    public function testInvalidDateAndEmptyReasonAreRejected(): void
    {
        $this->assertThrows(ValidationException::class,
            fn() => Container::leaves()->apply(self::NISHA, '2026-02-30', '2026-03-01', 'Bad date'), 'valid dates');
        $this->assertThrows(ValidationException::class,
            fn() => Container::leaves()->apply(self::NISHA, self::day(40), self::day(40), '   '), 'reason');
    }

    public function testOverlappingRequestIsRejectedButAdjacentIsAllowed(): void
    {
        Container::leaves()->apply(self::NISHA, self::day(40), self::day(42), 'Trip');
        $this->assertThrows(ValidationException::class,
            fn() => Container::leaves()->apply(self::NISHA, self::day(42), self::day(43), 'Overlap'), 'overlaps');
        // The day after the first request ends is fine
        Container::leaves()->apply(self::NISHA, self::day(43), self::day(43), 'Next day');
        $this->assertSame(2, (int)Database::instance()->value("SELECT COUNT(*) FROM leave_requests WHERE faculty_id = ?", [self::NISHA]));
    }

    public function testRejectedRequestDoesNotBlockANewOne(): void
    {
        $id = Container::leaves()->apply(self::NISHA, self::day(50), self::day(50), 'First');
        Database::instance()->run("UPDATE leave_requests SET status = 'rejected' WHERE id = ?", [$id]);
        Container::leaves()->apply(self::NISHA, self::day(50), self::day(50), 'Second try');
        $this->assertTrue(true);
    }

    public function testRequestLongerThanAMonthIsRejected(): void
    {
        $this->assertThrows(ValidationException::class,
            fn() => Container::leaves()->apply(self::NISHA, self::day(40), self::day(80), 'Long'), 'at most');
    }
}
