<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\ValidationException;

/**
 * Faculty leave requests: validates the dates and stops overlapping requests.
 */
final class LeaveService
{
    public const MAX_DAYS = 31;

    public function __construct(private Database $db, private NotificationService $notifications)
    {
    }

    /** A faculty member applies for leave. Returns the new request id. */
    public function apply(int $facultyId, string $from, string $to, string $reason, ?string $today = null): int
    {
        $today ??= date('Y-m-d');
        $reason = trim($reason);
        if (!self::isDate($from) || !self::isDate($to)) {
            throw new ValidationException('Choose valid dates.');
        }
        if ($to < $from) {
            throw new ValidationException('The end date must be on or after the start date.');
        }
        if ($from < $today) {
            throw new ValidationException('Leave cannot start in the past.');
        }
        $days = (int)((strtotime($to) - strtotime($from)) / 86400) + 1;
        if ($days > self::MAX_DAYS) {
            throw new ValidationException('A single request can cover at most ' . self::MAX_DAYS . ' days.');
        }
        if ($reason === '') {
            throw new ValidationException('Please give a reason.');
        }
        $clash = $this->db->one(
            "SELECT from_date, to_date, status FROM leave_requests
             WHERE faculty_id = ? AND status IN ('pending','approved') AND from_date <= ? AND to_date >= ?
             ORDER BY from_date LIMIT 1",
            [$facultyId, $to, $from]
        );
        if ($clash) {
            throw new ValidationException(sprintf(
                'You already have %s request from %s to %s that overlaps these dates.',
                $clash['status'] === 'approved' ? 'an approved' : 'a pending',
                date('d M', strtotime($clash['from_date'])),
                date('d M', strtotime($clash['to_date']))
            ));
        }
        $id = (int)$this->db->insert(
            "INSERT INTO leave_requests (faculty_id, from_date, to_date, reason) VALUES (?, ?, ?, ?)",
            [$facultyId, $from, $to, mb_substr($reason, 0, 255)]
        );
        $name = (string)$this->db->value("SELECT u.name FROM faculty f JOIN users u ON u.id = f.user_id WHERE f.id = ?", [$facultyId]);
        $this->notifications->sendToRole('admin', $name . ' applied for leave ' . date('d M', strtotime($from)) . ' - ' . date('d M', strtotime($to)) . '.', 'admin/leaves.php');
        return $id;
    }

    private static function isDate(string $d): bool
    {
        $dt = \DateTime::createFromFormat('Y-m-d', $d);
        return $dt !== false && $dt->format('Y-m-d') === $d;
    }
}
