<?php
namespace App\Services;

use App\Core\Database;

/**
 * In-app notifications (the bell in the top bar). Other services call send() when something
 * the user cares about happens: a booking is approved, a ticket is resolved, a substitution is assigned.
 */
final class NotificationService
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /** @param string $link path inside the app, e.g. "faculty/bookings.php" */
    public function send(int $userId, string $message, string $link = ''): void
    {
        $this->db->run(
            "INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)",
            [$userId, mb_substr($message, 0, 255), $link === '' ? null : $link]
        );
    }

    /** Notify every active user with a role, e.g. all admins. */
    public function sendToRole(string $role, string $message, string $link = ''): void
    {
        foreach ($this->db->all("SELECT id FROM users WHERE role = ? AND status = 'active'", [$role]) as $u) {
            $this->send((int)$u['id'], $message, $link);
        }
    }

    public function unreadCount(int $userId): int
    {
        return (int)$this->db->value("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0", [$userId]);
    }

    /** @return array<int, array<string, mixed>> */
    public function latest(int $userId, int $limit = 50): array
    {
        $limit = max(1, min(200, $limit));
        return $this->db->all("SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT $limit", [$userId]);
    }

    public function markAllRead(int $userId): void
    {
        $this->db->run("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0", [$userId]);
    }
}
