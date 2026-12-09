<?php
use App\Core\ValidationException;
use App\Services\TimeRange;

/** Unit tests for time parsing and overlap rules used by bookings. */
final class TimeRangeTest extends TestCase
{
    public function testNormaliseAcceptsShortForms(): void
    {
        $this->assertSame('09:05:00', TimeRange::normalise('9:5'));
        $this->assertSame('14:30:00', TimeRange::normalise('14:30'));
        $this->assertSame('14:30:15', TimeRange::normalise('14:30:15'));
    }

    public function testNormaliseRejectsInvalidTimes(): void
    {
        $this->assertThrows(ValidationException::class, fn() => TimeRange::normalise('25:00'));
        $this->assertThrows(ValidationException::class, fn() => TimeRange::normalise('ten'));
    }

    public function testOverlappingRanges(): void
    {
        $this->assertTrue(TimeRange::overlaps('09:00', '10:00', '09:30', '10:30'));
        $this->assertTrue(TimeRange::overlaps('09:00', '12:00', '10:00', '11:00'), 'containing range overlaps');
    }

    public function testTouchingRangesDoNotOverlap(): void
    {
        $this->assertFalse(TimeRange::overlaps('09:00', '10:00', '10:00', '11:00'));
        $this->assertFalse(TimeRange::overlaps('11:00', '12:00', '09:00', '10:00'));
    }

    public function testWeekday(): void
    {
        $this->assertSame('Mon', TimeRange::weekday('2026-12-07'));
        $this->assertSame('Sun', TimeRange::weekday('2026-12-13'));
    }
}
