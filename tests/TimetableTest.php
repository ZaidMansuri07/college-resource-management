<?php
use App\Core\Database;
use App\Services\Container;

/** Integration tests: generated timetables are clash-free and respect credits, capacity and lab rules. */
final class TimetableTest extends TestCase
{
    protected bool $usesDatabase = true;

    private function generateAll(): array
    {
        $ids = array_column(Database::instance()->all("SELECT id FROM semesters"), 'id');
        return Container::generator()->generate($ids, true);
    }

    public function testEveryCreditBecomesAPeriod(): void
    {
        $result = $this->generateAll();
        $credits = (int)Database::instance()->value("SELECT SUM(LEAST(credits, 5)) FROM subjects");
        $this->assertSame($credits, $result['placed'] + $result['unplaced']);
        $this->assertSame(0, $result['unplaced'], 'demo data has enough rooms and slots');
    }

    public function testNoClassFacultyOrRoomIsDoubleBooked(): void
    {
        $this->generateAll();
        $db = Database::instance();
        foreach (['semester_id', 'faculty_id', 'classroom_id'] as $col) {
            $dupes = (int)$db->value("SELECT COUNT(*) FROM (SELECT 1 FROM timetable GROUP BY $col, timeslot_id HAVING COUNT(*) > 1) x");
            $this->assertSame(0, $dupes, "double booking on $col");
        }
    }

    public function testLabSubjectsAreOnlyInLaboratories(): void
    {
        $this->generateAll();
        $wrong = (int)Database::instance()->value(
            "SELECT COUNT(*) FROM timetable t JOIN subjects s ON s.id = t.subject_id JOIN classrooms c ON c.id = t.classroom_id
             WHERE s.needs_lab = 1 AND c.type <> 'Laboratory'"
        );
        $this->assertSame(0, $wrong);
    }

    public function testRoomsAlwaysSeatTheWholeClass(): void
    {
        $this->generateAll();
        $tooSmall = (int)Database::instance()->value(
            "SELECT COUNT(*) FROM timetable t JOIN classrooms c ON c.id = t.classroom_id
             WHERE c.capacity < (SELECT COUNT(*) FROM students st WHERE st.semester_id = t.semester_id)"
        );
        $this->assertSame(0, $tooSmall);
    }

    public function testConflictCheckerReportsRoomClashAndLabRule(): void
    {
        $db = Database::instance();
        $slot = (int)$db->value("SELECT id FROM timeslots WHERE day = 'Tue' AND start_time = '09:00:00'");
        $db->run("INSERT INTO timetable (semester_id, subject_id, faculty_id, classroom_id, timeslot_id) VALUES (1, 2, 4, 1, ?)", [$slot]);

        $checker = Container::conflicts();
        $this->assertStringContains('classroom is already used', $checker->check(2, 2, 1, $slot));
        $this->assertStringContains('already has a lecture', $checker->check(2, 4, 2, $slot));
        $this->assertStringContains('class already has', $checker->check(1, 2, 2, $slot));
        // CE101 (subject 1) needs a lab: a lecture hall is refused, Lab-1 (room 4) is fine in a free slot
        $free = (int)$db->value("SELECT id FROM timeslots WHERE day = 'Wed' AND start_time = '09:00:00'");
        $this->assertStringContains('lab subject', $checker->check(1, 1, 2, $free, 0, 1));
        $this->assertSame('', $checker->check(1, 1, 4, $free, 0, 1));
    }
}
