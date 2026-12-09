<?php
use App\Services\AttendancePlanner;

/** Unit tests: pure attendance maths, no database. */
final class AttendancePlannerTest extends TestCase
{
    public function testPercentageRoundsToOneDecimal(): void
    {
        $this->assertSame(66.7, AttendancePlanner::percentage(2, 3));
        $this->assertSame(100.0, AttendancePlanner::percentage(5, 5));
    }

    public function testPercentageOfZeroClassesIsZero(): void
    {
        $this->assertSame(0.0, AttendancePlanner::percentage(0, 0));
    }

    public function testStudentAboveMinimumCanMissSomeClasses(): void
    {
        // 18/20 = 90%. With 75% required: 18/(20+m) >= 0.75 -> m <= 4
        $this->assertSame(['miss' => 4, 'need' => 0], AttendancePlanner::plan(18, 20, 75));
    }

    public function testStudentBelowMinimumMustAttendInARow(): void
    {
        // 10/20 = 50%. (10+n)/(20+n) >= 0.75 -> n >= 20
        $this->assertSame(['miss' => 0, 'need' => 20], AttendancePlanner::plan(10, 20, 75));
    }

    public function testExactlyAtMinimumCannotMissAny(): void
    {
        $this->assertSame(['miss' => 0, 'need' => 0], AttendancePlanner::plan(3, 4, 75));
        $this->assertSame('Do not miss the next class', AttendancePlanner::advice(3, 4, 75));
    }

    public function testHundredPercentRequirementBelowIsImpossible(): void
    {
        $this->assertSame(['miss' => 0, 'need' => null], AttendancePlanner::plan(9, 10, 100));
        $this->assertSame('Attend every class', AttendancePlanner::advice(9, 10, 100));
    }

    public function testAdviceSentences(): void
    {
        $this->assertSame('You can miss 4 more class(es) and stay at 75%', AttendancePlanner::advice(18, 20, 75));
        $this->assertSame('Attend the next 20 class(es) in a row to reach 75%', AttendancePlanner::advice(10, 20, 75));
        $this->assertSame('', AttendancePlanner::advice(0, 0, 75));
    }
}
