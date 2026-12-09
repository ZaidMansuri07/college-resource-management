<?php
namespace App\Services;

use App\Core\Database;
use App\Core\ValidationException;

/**
 * Maintenance tickets for rooms and equipment ("Projector in LH-101 not working").
 * Lifecycle: open -> in_progress -> resolved -> closed. The linked asset's status follows the ticket.
 */
final class MaintenanceService
{
    public const STATUSES = ['open', 'in_progress', 'resolved', 'closed'];
    public const PRIORITIES = ['low', 'medium', 'high'];

    private Database $db;
    private NotificationService $notifications;

    public function __construct(Database $db, NotificationService $notifications)
    {
        $this->db = $db;
        $this->notifications = $notifications;
    }

    /** @return int new ticket id */
    public function report(int $userId, array $data): int
    {
        $title = trim((string)($data['title'] ?? ''));
        $description = trim((string)($data['description'] ?? ''));
        $roomId = (int)($data['classroom_id'] ?? 0) ?: null;
        $assetId = (int)($data['asset_id'] ?? 0) ?: null;
        $priority = (string)($data['priority'] ?? 'medium');

        if ($title === '') {
            throw new ValidationException('Describe the problem in a few words.');
        }
        if (!in_array($priority, self::PRIORITIES, true)) {
            throw new ValidationException('Choose a priority.');
        }
        if ($roomId === null && $assetId === null) {
            throw new ValidationException('Choose the room or the equipment that has the problem.');
        }
        if ($assetId !== null) {
            $asset = $this->db->one("SELECT classroom_id FROM assets WHERE id = ?", [$assetId]);
            if (!$asset) {
                throw new ValidationException('Choose valid equipment.');
            }
            $roomId = $roomId ?? ($asset['classroom_id'] !== null ? (int)$asset['classroom_id'] : null);
        }
        if ($roomId !== null && !$this->db->value("SELECT 1 FROM classrooms WHERE id = ?", [$roomId])) {
            throw new ValidationException('Choose a valid room.');
        }

        return $this->db->transaction(function (Database $db) use ($userId, $title, $description, $roomId, $assetId, $priority) {
            $id = $db->insert(
                "INSERT INTO maintenance_tickets (classroom_id, asset_id, reported_by, title, description, priority) VALUES (?, ?, ?, ?, ?, ?)",
                [$roomId, $assetId, $userId, mb_substr($title, 0, 160), $description === '' ? null : $description, $priority]
            );
            if ($assetId !== null) {
                $db->run("UPDATE assets SET status = 'needs_repair' WHERE id = ? AND status = 'working'", [$assetId]);
            }
            $this->notifications->sendToRole('admin', 'New ' . $priority . ' priority issue: ' . $title, 'admin/maintenance.php');
            return $id;
        });
    }

    /** Admin moves a ticket along its lifecycle. */
    public function update(int $ticketId, string $status, string $assignedTo = '', string $resolution = ''): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new ValidationException('Unknown status.');
        }
        $t = $this->db->one("SELECT t.*, u.role AS reporter_role FROM maintenance_tickets t JOIN users u ON u.id = t.reported_by WHERE t.id = ?", [$ticketId]);
        if (!$t) {
            throw new ValidationException('Ticket not found.');
        }
        if (in_array($status, ['resolved', 'closed'], true) && trim($resolution) === '' && trim((string)$t['resolution']) === '') {
            throw new ValidationException('Write what was done before resolving the ticket.');
        }
        $this->db->transaction(function (Database $db) use ($t, $ticketId, $status, $assignedTo, $resolution) {
            $resolvedAt = in_array($status, ['resolved', 'closed'], true) ? ($t['resolved_at'] ?? date('Y-m-d H:i:s')) : null;
            $db->run(
                "UPDATE maintenance_tickets SET status = ?, assigned_to = ?, resolution = ?, resolved_at = ? WHERE id = ?",
                [$status, trim($assignedTo) === '' ? $t['assigned_to'] : mb_substr(trim($assignedTo), 0, 120),
                 trim($resolution) === '' ? $t['resolution'] : mb_substr(trim($resolution), 0, 255), $resolvedAt, $ticketId]
            );
            if ($t['asset_id'] !== null) {
                $assetStatus = ['open' => 'needs_repair', 'in_progress' => 'under_repair', 'resolved' => 'working', 'closed' => 'working'][$status];
                $db->run("UPDATE assets SET status = ? WHERE id = ? AND status <> 'retired'", [$assetStatus, $t['asset_id']]);
            }
            if ($status !== $t['status']) {
                $this->notifications->send((int)$t['reported_by'], 'Your issue "' . $t['title'] . '" is now ' . str_replace('_', ' ', $status) . '.', $t['reporter_role'] . '/maintenance.php');
            }
        });
    }

    /** @return array{open:int, in_progress:int, resolved:int, avg_hours:float|null} */
    public function stats(): array
    {
        $counts = ['open' => 0, 'in_progress' => 0, 'resolved' => 0];
        foreach ($this->db->all("SELECT status, COUNT(*) AS n FROM maintenance_tickets GROUP BY status") as $r) {
            $key = $r['status'] === 'closed' ? 'resolved' : $r['status'];
            $counts[$key] += (int)$r['n'];
        }
        $avg = $this->db->value("SELECT AVG(TIMESTAMPDIFF(MINUTE, created_at, resolved_at)) / 60 FROM maintenance_tickets WHERE resolved_at IS NOT NULL");
        return $counts + ['avg_hours' => $avg === null ? null : round((float)$avg, 1)];
    }
}
