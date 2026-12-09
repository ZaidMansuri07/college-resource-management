<?php
namespace App\Services;

use App\Core\Database;

/**
 * Greedy clash-free timetable generator.
 *
 * For each class, every subject gets as many periods per week as its credits (max 5).
 * A period is placed only where the class, the faculty member and a suitable room are all free.
 * Lab subjects go only to laboratories; theory subjects use lecture halls first and labs as a fallback.
 * The first pass spreads a subject over different days; the second pass fills any remaining periods.
 */
final class TimetableGenerator
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * @param int[] $semesterIds classes to schedule
     * @param bool $replace delete their existing periods first
     * @return array{placed:int, unplaced:int, noFaculty:int}
     */
    public function generate(array $semesterIds, bool $replace, bool $shuffle = true): array
    {
        $semesterIds = array_values(array_filter(array_map('intval', $semesterIds)));
        if ($replace && $semesterIds) {
            $in = implode(',', array_fill(0, count($semesterIds), '?'));
            $this->db->run("DELETE FROM timetable WHERE semester_id IN ($in)", $semesterIds);
        }

        $slots = $this->db->all("SELECT id, day, start_time FROM timeslots ORDER BY FIELD(day,'Mon','Tue','Wed','Thu','Fri','Sat'), start_time");
        $rooms = $this->db->all("SELECT id, capacity, type FROM classrooms ORDER BY capacity, name");
        $labs = array_values(array_filter($rooms, fn($r) => $r['type'] === 'Laboratory'));
        $theory = array_values(array_filter($rooms, fn($r) => $r['type'] !== 'Laboratory'));

        // Busy maps: [faculty|room|class id][slot id] => true
        $busyF = $busyR = $busyS = [];
        foreach ($this->db->all("SELECT faculty_id, classroom_id, semester_id, timeslot_id FROM timetable") as $t) {
            $busyF[$t['faculty_id']][$t['timeslot_id']] = true;
            $busyR[$t['classroom_id']][$t['timeslot_id']] = true;
            $busyS[$t['semester_id']][$t['timeslot_id']] = true;
        }

        $placed = $unplaced = $noFaculty = 0;
        foreach ($semesterIds as $sid) {
            $strength = (int)$this->db->value("SELECT COUNT(*) FROM students WHERE semester_id = ?", [$sid]);
            $subjects = $this->db->all(
                "SELECT s.id, s.credits, s.needs_lab,
                        (SELECT fs.faculty_id FROM faculty_subjects fs WHERE fs.subject_id = s.id ORDER BY fs.id LIMIT 1) AS fid
                 FROM subjects s WHERE s.semester_id = ? ORDER BY s.needs_lab DESC, s.credits DESC",
                [$sid]
            );
            foreach ($subjects as $sub) {
                if (!$sub['fid']) {
                    $noFaculty++;
                    continue;
                }
                $fid = (int)$sub['fid'];
                $pool = (int)$sub['needs_lab'] === 1 ? $labs : array_merge($theory, $labs);
                $have = (int)$this->db->value("SELECT COUNT(*) FROM timetable WHERE semester_id = ? AND subject_id = ?", [$sid, $sub['id']]);
                $need = max(1, min(5, (int)$sub['credits'])) - $have;
                $usedDays = [];
                foreach ($this->db->all("SELECT ts.day FROM timetable t JOIN timeslots ts ON ts.id = t.timeslot_id WHERE t.semester_id = ? AND t.subject_id = ?", [$sid, $sub['id']]) as $d) {
                    $usedDays[$d['day']] = true;
                }
                for ($pass = 0; $pass < 2 && $need > 0; $pass++) {
                    if ($shuffle) {
                        shuffle($slots);
                    }
                    foreach ($slots as $slot) {
                        if ($need <= 0) {
                            break;
                        }
                        $slotId = (int)$slot['id'];
                        if ($pass === 0 && isset($usedDays[$slot['day']])) {
                            continue;
                        }
                        if (isset($busyS[$sid][$slotId]) || isset($busyF[$fid][$slotId])) {
                            continue;
                        }
                        $roomId = $this->pickRoom($pool, $strength, $slotId, $busyR);
                        if ($roomId === null) {
                            continue;
                        }
                        $this->db->run(
                            "INSERT INTO timetable (semester_id, subject_id, faculty_id, classroom_id, timeslot_id) VALUES (?, ?, ?, ?, ?)",
                            [$sid, $sub['id'], $fid, $roomId, $slotId]
                        );
                        $busyS[$sid][$slotId] = $busyF[$fid][$slotId] = $busyR[$roomId][$slotId] = true;
                        $usedDays[$slot['day']] = true;
                        $need--;
                        $placed++;
                    }
                }
                $unplaced += max(0, $need);
            }
        }
        return ['placed' => $placed, 'unplaced' => $unplaced, 'noFaculty' => $noFaculty];
    }

    /** Smallest free room in the pool that seats the whole class. */
    private function pickRoom(array $pool, int $strength, int $slotId, array $busyR): ?int
    {
        foreach ($pool as $room) {
            if ((int)$room['capacity'] >= $strength && empty($busyR[$room['id']][$slotId])) {
                return (int)$room['id'];
            }
        }
        return null;
    }
}
