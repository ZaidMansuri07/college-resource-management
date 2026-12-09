<?php
namespace App\Services;

use App\Core\Database;

/**
 * Read-only figures for the resource utilisation report.
 */
final class UtilisationService
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Weekly occupancy of every room: timetable periods out of all weekly slots,
     * plus approved bookings in the next 30 days, equipment count and open tickets.
     * @return array<int, array<string, mixed>>
     */
    public function rooms(): array
    {
        $slots = (int)$this->db->value("SELECT COUNT(*) FROM timeslots");
        $rows = $this->db->all(
            "SELECT c.id, c.name, c.type, c.capacity,
                    (SELECT COUNT(*) FROM timetable t WHERE t.classroom_id = c.id) AS periods,
                    (SELECT COUNT(*) FROM room_bookings b WHERE b.classroom_id = c.id AND b.status = 'approved'
                        AND b.booking_date BETWEEN CURDATE() AND CURDATE() + INTERVAL 30 DAY) AS bookings,
                    (SELECT COUNT(*) FROM assets a WHERE a.classroom_id = c.id AND a.status <> 'retired') AS assets,
                    (SELECT COUNT(*) FROM maintenance_tickets m WHERE m.classroom_id = c.id AND m.status IN ('open', 'in_progress')) AS open_tickets
             FROM classrooms c ORDER BY c.name"
        );
        foreach ($rows as &$r) {
            $r['slots'] = $slots;
            $r['occupancy'] = AttendancePlanner::percentage((int)$r['periods'], $slots);
        }
        unset($r);
        usort($rows, fn($a, $b) => $b['occupancy'] <=> $a['occupancy']);
        return $rows;
    }

    /** @return array<string, int> asset count per status */
    public function assetsByStatus(): array
    {
        $out = ['working' => 0, 'needs_repair' => 0, 'under_repair' => 0, 'retired' => 0];
        foreach ($this->db->all("SELECT status, COUNT(*) AS n FROM assets GROUP BY status") as $r) {
            $out[$r['status']] = (int)$r['n'];
        }
        return $out;
    }

    /** @return array<int, array<string, mixed>> asset count and value per category */
    public function assetsByCategory(): array
    {
        return $this->db->all("SELECT category, COUNT(*) AS n, COALESCE(SUM(cost), 0) AS value FROM assets WHERE status <> 'retired' GROUP BY category ORDER BY n DESC");
    }

    /** @return array<int, array<string, mixed>> assets whose warranty ends within $days days */
    public function warrantyExpiring(int $days = 60): array
    {
        return $this->db->all(
            "SELECT a.asset_tag, a.name, a.warranty_until, c.name AS room FROM assets a LEFT JOIN classrooms c ON c.id = a.classroom_id
             WHERE a.status <> 'retired' AND a.warranty_until BETWEEN CURDATE() AND CURDATE() + INTERVAL ? DAY ORDER BY a.warranty_until",
            [$days]
        );
    }
}
