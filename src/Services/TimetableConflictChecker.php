<?php
namespace App\Services;

use App\Core\Database;

/**
 * Business rules for one weekly timetable period:
 *  one classroom, one faculty member and one class can each have only one lecture per time slot,
 *  the room must seat the whole class, and lab subjects must be held in a laboratory.
 */
final class TimetableConflictChecker
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /** @return string empty when the period is allowed, otherwise the reason it is not */
    public function check(int $semesterId, int $facultyId, int $roomId, int $slotId, int $ignorePeriodId = 0, int $subjectId = 0): string
    {
        $slot = $this->db->one("SELECT day, start_time FROM timeslots WHERE id = ?", [$slotId]);
        if (!$slot) {
            return 'Choose a valid time slot.';
        }
        $when = $slot['day'] . ' ' . substr((string)$slot['start_time'], 0, 5);

        $r = $this->db->one(
            "SELECT u.name AS fac, CONCAT(co.name, ' ', sem.name) AS cls FROM timetable t
             JOIN faculty f ON f.id = t.faculty_id JOIN users u ON u.id = f.user_id
             JOIN semesters sem ON sem.id = t.semester_id JOIN courses co ON co.id = sem.course_id
             WHERE t.classroom_id = ? AND t.timeslot_id = ? AND t.id <> ?",
            [$roomId, $slotId, $ignorePeriodId]
        );
        if ($r) {
            return "This classroom is already used at $when by {$r['fac']} ({$r['cls']}). One classroom can hold only one faculty lecture at a time.";
        }
        $r = $this->db->one(
            "SELECT c.name AS room FROM timetable t JOIN classrooms c ON c.id = t.classroom_id WHERE t.faculty_id = ? AND t.timeslot_id = ? AND t.id <> ?",
            [$facultyId, $slotId, $ignorePeriodId]
        );
        if ($r) {
            return "This faculty member already has a lecture at $when in {$r['room']}.";
        }
        $r = $this->db->one(
            "SELECT sb.name FROM timetable t JOIN subjects sb ON sb.id = t.subject_id WHERE t.semester_id = ? AND t.timeslot_id = ? AND t.id <> ?",
            [$semesterId, $slotId, $ignorePeriodId]
        );
        if ($r) {
            return "This class already has {$r['name']} at $when.";
        }
        $room = $this->db->one("SELECT capacity, type FROM classrooms WHERE id = ?", [$roomId]);
        if (!$room) {
            return 'Choose a valid classroom.';
        }
        $size = (int)$this->db->value("SELECT COUNT(*) FROM students WHERE semester_id = ?", [$semesterId]);
        if ((int)$room['capacity'] < $size) {
            return "Classroom capacity ({$room['capacity']}) is smaller than the class size ($size).";
        }
        if ($subjectId > 0) {
            $needsLab = (int)$this->db->value("SELECT needs_lab FROM subjects WHERE id = ?", [$subjectId]) === 1;
            if ($needsLab && $room['type'] !== 'Laboratory') {
                return 'This is a lab subject. Choose a laboratory, not a ' . strtolower((string)$room['type']) . '.';
            }
        }
        return '';
    }
}
