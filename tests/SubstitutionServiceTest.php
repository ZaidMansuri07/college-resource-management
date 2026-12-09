<?php
use App\Core\Database;
use App\Core\ValidationException;
use App\Services\Container;

/** Integration tests: substitutes are only offered when truly free. */
final class SubstitutionServiceTest extends TestCase
{
    protected bool $usesDatabase = true;

    /** Meera (faculty 1) teaches CE101 on Monday 09:00; she is on approved leave that Monday. Returns [leaveId, timetableId, date]. */
    private function scenario(): array
    {
        $db = Database::instance();
        $monday = self::nextWeekday('Mon');
        $slot = (int)$db->value("SELECT id FROM timeslots WHERE day = 'Mon' AND start_time = '09:00:00'");
        $tid = $db->insert("INSERT INTO timetable (semester_id, subject_id, faculty_id, classroom_id, timeslot_id) VALUES (1, 1, 1, 4, ?)", [$slot]);
        $leave = $db->insert("INSERT INTO leave_requests (faculty_id, from_date, to_date, reason, status) VALUES (1, ?, ?, 'Test', 'approved')", [$monday, $monday]);
        return [$leave, $tid, $monday, $slot];
    }

    public function testAffectedLecturesListTheMissedPeriod(): void
    {
        [$leave, $tid, $monday] = $this->scenario();
        $rows = Container::substitutions()->affectedLectures($leave);
        $this->assertCount(1, $rows);
        $this->assertSame($tid, (int)$rows[0]['timetable_id']);
        $this->assertSame($monday, $rows[0]['date']);
    }

    public function testHolidaysAreSkipped(): void
    {
        [$leave, , $monday] = $this->scenario();
        Database::instance()->run("INSERT INTO holidays (hdate, title) VALUES (?, 'Holiday')", [$monday]);
        $this->assertCount(0, Container::substitutions()->affectedLectures($leave));
    }

    public function testBusyOrAbsentFacultyAreNotOffered(): void
    {
        [, $tid, $monday, $slot] = $this->scenario();
        $db = Database::instance();
        // Rahul (faculty 2) teaches another class in the same slot; Nisha (faculty 3) is also on leave
        $db->run("INSERT INTO timetable (semester_id, subject_id, faculty_id, classroom_id, timeslot_id) VALUES (2, 5, 2, 2, ?)", [$slot]);
        $db->run("INSERT INTO leave_requests (faculty_id, from_date, to_date, reason, status) VALUES (3, ?, ?, 'Sick', 'approved')", [$monday, $monday]);
        $names = array_column(Container::substitutions()->availableSubstitutes($tid, $monday), 'name');
        $this->assertSame(['Dr. Kiran Joshi'], $names);
    }

    public function testAssignNotifiesSubstituteAndShowsDuty(): void
    {
        [$leave, $tid, $monday] = $this->scenario();
        Container::substitutions()->assign($tid, $monday, 4, $leave);
        $this->assertSame(1, Container::notifications()->unreadCount(5), 'Kiran (user 5) notified');
        $this->assertCount(1, Container::substitutions()->dutiesFor(4, date('Y-m-d')));
        $this->assertThrows(ValidationException::class, fn() => Container::substitutions()->assign($tid, $monday, 1, $leave), 'not free');
    }
}
