<?php
namespace App\Services;

use App\Core\Database;
use App\Core\ValidationException;

/**
 * One-off bookings of classrooms, labs and seminar halls (extra lectures, events, exams).
 *
 * A booking clashes when, in the same room and overlapping time, there is
 *  - a weekly timetable lecture on that weekday (unless the date is a holiday), or
 *  - another approved booking.
 * Faculty requests start as "pending"; admin bookings are approved at once. Approval re-checks clashes.
 */
final class RoomBookingService
{
    public const STATUSES = ['pending', 'approved', 'rejected', 'cancelled'];

    private Database $db;
    private NotificationService $notifications;

    public function __construct(Database $db, NotificationService $notifications)
    {
        $this->db = $db;
        $this->notifications = $notifications;
    }

    /** @return string[] human-readable clashes; empty when the room is free */
    public function findConflicts(int $roomId, string $date, string $start, string $end, int $ignoreBookingId = 0): array
    {
        $start = TimeRange::normalise($start);
        $end = TimeRange::normalise($end);
        $conflicts = [];

        $isHoliday = (bool)$this->db->value("SELECT 1 FROM holidays WHERE hdate = ?", [$date]);
        if (!$isHoliday) {
            $lectures = $this->db->all(
                "SELECT ts.start_time, ts.end_time, s.code, CONCAT(co.name, ' ', sem.name) AS cls
                 FROM timetable t JOIN timeslots ts ON ts.id = t.timeslot_id JOIN subjects s ON s.id = t.subject_id
                 JOIN semesters sem ON sem.id = t.semester_id JOIN courses co ON co.id = sem.course_id
                 WHERE t.classroom_id = ? AND ts.day = ?",
                [$roomId, TimeRange::weekday($date)]
            );
            foreach ($lectures as $l) {
                if (TimeRange::overlaps($start, $end, $l['start_time'], $l['end_time'])) {
                    $conflicts[] = 'Lecture ' . $l['code'] . ' (' . $l['cls'] . ') ' . substr($l['start_time'], 0, 5) . '–' . substr($l['end_time'], 0, 5);
                }
            }
        }
        $bookings = $this->db->all(
            "SELECT id, title, start_time, end_time FROM room_bookings
             WHERE classroom_id = ? AND booking_date = ? AND status = 'approved' AND id <> ?",
            [$roomId, $date, $ignoreBookingId]
        );
        foreach ($bookings as $b) {
            if (TimeRange::overlaps($start, $end, $b['start_time'], $b['end_time'])) {
                $conflicts[] = 'Booking "' . $b['title'] . '" ' . substr($b['start_time'], 0, 5) . '–' . substr($b['end_time'], 0, 5);
            }
        }
        return $conflicts;
    }

    /**
     * Create a booking request.
     * @param array{classroom_id:int|string, booking_date:string, start_time:string, end_time:string, title:string, purpose?:string, attendees?:int|string} $data
     * @return int new booking id
     */
    public function request(int $userId, string $role, array $data): int
    {
        $roomId = (int)($data['classroom_id'] ?? 0);
        $date = trim((string)($data['booking_date'] ?? ''));
        $title = trim((string)($data['title'] ?? ''));
        $purpose = trim((string)($data['purpose'] ?? ''));
        $attendees = (int)($data['attendees'] ?? 0);

        $room = $this->db->one("SELECT id, name, capacity FROM classrooms WHERE id = ?", [$roomId]);
        if (!$room) {
            throw new ValidationException('Choose a room.');
        }
        if ($title === '') {
            throw new ValidationException('Give the booking a title, e.g. "Extra DBMS lecture".');
        }
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) {
            throw new ValidationException('Choose a valid date.');
        }
        if ($date < date('Y-m-d')) {
            throw new ValidationException('You cannot book a room for a past date.');
        }
        if ($date > date('Y-m-d', strtotime('+180 days'))) {
            throw new ValidationException('Bookings can be made up to 180 days ahead.');
        }
        $start = TimeRange::normalise((string)($data['start_time'] ?? ''));
        $end = TimeRange::normalise((string)($data['end_time'] ?? ''));
        if ($end <= $start) {
            throw new ValidationException('End time must be after start time.');
        }
        if ($attendees < 1) {
            throw new ValidationException('Enter the expected number of people.');
        }
        if ($attendees > (int)$room['capacity']) {
            throw new ValidationException($room['name'] . ' seats ' . $room['capacity'] . ' people, fewer than ' . $attendees . '. Choose a bigger room.');
        }
        $conflicts = $this->findConflicts($roomId, $date, $start, $end);
        if ($conflicts) {
            throw new ValidationException($room['name'] . ' is not free then: ' . implode('; ', $conflicts) . '.');
        }

        $status = $role === 'admin' ? 'approved' : 'pending';
        $id = $this->db->insert(
            "INSERT INTO room_bookings (classroom_id, requested_by, title, purpose, booking_date, start_time, end_time, attendees, status, decided_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [$roomId, $userId, mb_substr($title, 0, 160), $purpose === '' ? null : mb_substr($purpose, 0, 255), $date, $start, $end, $attendees, $status, $status === 'approved' ? $userId : null]
        );
        if ($status === 'pending') {
            $this->notifications->sendToRole('admin', 'New room booking request: ' . $room['name'] . ' on ' . date('d M', strtotime($date)) . ' (' . $title . ')', 'admin/bookings.php');
        }
        return $id;
    }

    /** Approve or reject a pending booking. Approval fails if the slot has been taken in the meantime. */
    public function decide(int $bookingId, string $decision, int $adminId, string $note = ''): void
    {
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            throw new ValidationException('Unknown decision.');
        }
        $b = $this->db->one("SELECT b.*, c.name AS room FROM room_bookings b JOIN classrooms c ON c.id = b.classroom_id WHERE b.id = ?", [$bookingId]);
        if (!$b || $b['status'] !== 'pending') {
            throw new ValidationException('This booking is no longer pending.');
        }
        if ($decision === 'approved') {
            $conflicts = $this->findConflicts((int)$b['classroom_id'], $b['booking_date'], $b['start_time'], $b['end_time'], $bookingId);
            if ($conflicts) {
                throw new ValidationException('Cannot approve: ' . implode('; ', $conflicts) . '.');
            }
        }
        $this->db->run(
            "UPDATE room_bookings SET status = ?, admin_note = ?, decided_by = ? WHERE id = ?",
            [$decision, $note === '' ? null : mb_substr($note, 0, 255), $adminId, $bookingId]
        );
        $this->notifications->send(
            (int)$b['requested_by'],
            'Your booking of ' . $b['room'] . ' on ' . date('d M', strtotime($b['booking_date'])) . ' was ' . $decision . ($note !== '' ? ': ' . $note : '.'),
            'faculty/bookings.php'
        );
    }

    /** The requester (or an admin) cancels a pending or approved booking. */
    public function cancel(int $bookingId, int $userId, bool $isAdmin): void
    {
        $b = $this->db->one("SELECT requested_by, status FROM room_bookings WHERE id = ?", [$bookingId]);
        if (!$b || (!$isAdmin && (int)$b['requested_by'] !== $userId)) {
            throw new ValidationException('Booking not found.');
        }
        if (!in_array($b['status'], ['pending', 'approved'], true)) {
            throw new ValidationException('Only pending or approved bookings can be cancelled.');
        }
        $this->db->run("UPDATE room_bookings SET status = 'cancelled' WHERE id = ?", [$bookingId]);
    }

    /**
     * Rooms free for the whole period that seat at least $minCapacity people.
     * @return array<int, array<string, mixed>>
     */
    public function freeRooms(string $date, string $start, string $end, int $minCapacity = 0): array
    {
        $free = [];
        foreach ($this->db->all("SELECT id, name, capacity, type FROM classrooms WHERE capacity >= ? ORDER BY capacity, name", [$minCapacity]) as $room) {
            if (!$this->findConflicts((int)$room['id'], $date, $start, $end)) {
                $free[] = $room;
            }
        }
        return $free;
    }
}
