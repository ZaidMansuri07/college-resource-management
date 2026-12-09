<?php
namespace App\Services;

use App\Core\Database;
use App\Core\ValidationException;

/**
 * Arranges substitute faculty for lectures missed because of approved leave.
 * A substitute must be free in that time slot on that date: no own lecture, not on leave,
 * and not already substituting elsewhere in the same slot.
 */
final class SubstitutionService
{
    private const MAX_DAYS = 31;

    private Database $db;
    private NotificationService $notifications;

    public function __construct(Database $db, NotificationService $notifications)
    {
        $this->db = $db;
        $this->notifications = $notifications;
    }

    /**
     * Every lecture the faculty member on leave would have taken, date by date (holidays skipped).
     * @return array<int, array<string, mixed>>
     */
    public function affectedLectures(int $leaveId): array
    {
        $leave = $this->db->one("SELECT * FROM leave_requests WHERE id = ? AND status = 'approved'", [$leaveId]);
        if (!$leave) {
            return [];
        }
        $holidays = array_column($this->db->all("SELECT hdate FROM holidays WHERE hdate BETWEEN ? AND ?", [$leave['from_date'], $leave['to_date']]), 'hdate');
        $rows = [];
        $date = $leave['from_date'];
        for ($i = 0; $i < self::MAX_DAYS && $date <= $leave['to_date']; $i++) {
            if (!in_array($date, $holidays, true)) {
                $lectures = $this->db->all(
                    "SELECT t.id AS timetable_id, ts.start_time, ts.end_time, s.code, s.name AS subject, c.name AS room,
                            CONCAT(co.name, ' ', sem.name) AS cls, sb.id AS substitution_id, su.name AS substitute
                     FROM timetable t
                     JOIN timeslots ts ON ts.id = t.timeslot_id JOIN subjects s ON s.id = t.subject_id
                     JOIN classrooms c ON c.id = t.classroom_id JOIN semesters sem ON sem.id = t.semester_id JOIN courses co ON co.id = sem.course_id
                     LEFT JOIN substitutions sb ON sb.timetable_id = t.id AND sb.sub_date = ?
                     LEFT JOIN faculty sf ON sf.id = sb.substitute_faculty_id LEFT JOIN users su ON su.id = sf.user_id
                     WHERE t.faculty_id = ? AND ts.day = ? ORDER BY ts.start_time",
                    [$date, $leave['faculty_id'], TimeRange::weekday($date)]
                );
                foreach ($lectures as $l) {
                    $rows[] = $l + ['date' => $date];
                }
            }
            $date = date('Y-m-d', strtotime($date . ' +1 day'));
        }
        return $rows;
    }

    /**
     * Faculty who can take this lecture on this date, same department first, then by lightest weekly load.
     * @return array<int, array<string, mixed>>
     */
    public function availableSubstitutes(int $timetableId, string $date): array
    {
        $t = $this->db->one(
            "SELECT t.timeslot_id, t.faculty_id, f.department_id FROM timetable t JOIN faculty f ON f.id = t.faculty_id WHERE t.id = ?",
            [$timetableId]
        );
        if (!$t) {
            return [];
        }
        return $this->db->all(
            "SELECT f.id, u.name, f.department_id = ? AS same_dept,
                    (SELECT COUNT(*) FROM timetable x WHERE x.faculty_id = f.id) AS weekly_load
             FROM faculty f JOIN users u ON u.id = f.user_id
             WHERE u.status = 'active' AND f.id <> ?
               AND NOT EXISTS (SELECT 1 FROM timetable x WHERE x.faculty_id = f.id AND x.timeslot_id = ?)
               AND NOT EXISTS (SELECT 1 FROM leave_requests l WHERE l.faculty_id = f.id AND l.status = 'approved' AND ? BETWEEN l.from_date AND l.to_date)
               AND NOT EXISTS (SELECT 1 FROM substitutions s JOIN timetable y ON y.id = s.timetable_id
                               WHERE s.substitute_faculty_id = f.id AND s.sub_date = ? AND y.timeslot_id = ? AND s.timetable_id <> ?)
             ORDER BY same_dept DESC, weekly_load, u.name",
            [(int)$t['department_id'], $t['faculty_id'], $t['timeslot_id'], $date, $date, $t['timeslot_id'], $timetableId]
        );
    }

    public function assign(int $timetableId, string $date, int $substituteId, int $leaveId): void
    {
        $ok = array_filter($this->availableSubstitutes($timetableId, $date), fn($f) => (int)$f['id'] === $substituteId);
        if (!$ok) {
            throw new ValidationException('That faculty member is not free for this lecture.');
        }
        $t = $this->db->one(
            "SELECT t.faculty_id, s.code, ts.start_time, c.name AS room FROM timetable t JOIN subjects s ON s.id = t.subject_id
             JOIN timeslots ts ON ts.id = t.timeslot_id JOIN classrooms c ON c.id = t.classroom_id WHERE t.id = ?",
            [$timetableId]
        );
        $this->db->run(
            "INSERT INTO substitutions (timetable_id, sub_date, original_faculty_id, substitute_faculty_id, leave_id) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE substitute_faculty_id = VALUES(substitute_faculty_id), leave_id = VALUES(leave_id)",
            [$timetableId, $date, $t['faculty_id'], $substituteId, $leaveId ?: null]
        );
        $userId = (int)$this->db->value("SELECT user_id FROM faculty WHERE id = ?", [$substituteId]);
        $this->notifications->send(
            $userId,
            'Substitution: take ' . $t['code'] . ' on ' . date('D d M', strtotime($date)) . ' at ' . substr($t['start_time'], 0, 5) . ' in ' . $t['room'] . '.',
            'faculty/dashboard.php'
        );
    }

    public function remove(int $timetableId, string $date): void
    {
        $this->db->run("DELETE FROM substitutions WHERE timetable_id = ? AND sub_date = ?", [$timetableId, $date]);
    }

    /** @return array<int, array<string, mixed>> upcoming substitution duties of one faculty member */
    public function dutiesFor(int $facultyId, string $fromDate): array
    {
        return $this->db->all(
            "SELECT s.sub_date, ts.start_time, ts.end_time, sb.code, sb.name AS subject, c.name AS room,
                    CONCAT(co.name, ' ', sem.name) AS cls, u.name AS original
             FROM substitutions s JOIN timetable t ON t.id = s.timetable_id JOIN timeslots ts ON ts.id = t.timeslot_id
             JOIN subjects sb ON sb.id = t.subject_id JOIN classrooms c ON c.id = t.classroom_id
             JOIN semesters sem ON sem.id = t.semester_id JOIN courses co ON co.id = sem.course_id
             JOIN faculty f ON f.id = s.original_faculty_id JOIN users u ON u.id = f.user_id
             WHERE s.substitute_faculty_id = ? AND s.sub_date >= ? ORDER BY s.sub_date, ts.start_time",
            [$facultyId, $fromDate]
        );
    }
}
