<?php
namespace App\Services;

use App\Core\Database;
use App\Core\ValidationException;

/**
 * Forgot-password flow that works without an email server:
 *  1. the user asks for a reset on the login page (request()),
 *  2. an admin checks the person's identity and generates a one-time link valid for 60 minutes (issue()),
 *  3. the user opens the link and sets a new password (complete()).
 * Only a SHA-256 hash of the token is stored, so a database leak does not reveal working links.
 */
final class PasswordResetService
{
    public const LINK_MINUTES = 60;
    public const MIN_PASSWORD = 8;

    private Database $db;
    private NotificationService $notifications;

    public function __construct(Database $db, NotificationService $notifications)
    {
        $this->db = $db;
        $this->notifications = $notifications;
    }

    /** Never reveals whether the email exists (prevents account discovery). */
    public function request(string $email): void
    {
        $user = $this->db->one("SELECT id, name FROM users WHERE email = ? AND status = 'active'", [trim($email)]);
        if (!$user) {
            return;
        }
        $open = $this->db->value("SELECT 1 FROM password_resets WHERE user_id = ? AND status = 'requested'", [$user['id']]);
        if ($open) {
            return;
        }
        $this->db->run("INSERT INTO password_resets (user_id, status) VALUES (?, 'requested')", [$user['id']]);
        $this->notifications->sendToRole('admin', $user['name'] . ' asked for a password reset.', 'admin/password_resets.php');
    }

    /** @return string the raw token; show it once to the admin, it is never stored */
    public function issue(int $resetId): string
    {
        $row = $this->db->one("SELECT id FROM password_resets WHERE id = ? AND status IN ('requested', 'issued')", [$resetId]);
        if (!$row) {
            throw new ValidationException('This reset request is already used or closed.');
        }
        $token = bin2hex(random_bytes(32));
        $this->db->run(
            "UPDATE password_resets SET status = 'issued', token_hash = ?, expires_at = ? WHERE id = ?",
            [hash('sha256', $token), date('Y-m-d H:i:s', time() + self::LINK_MINUTES * 60), $resetId]
        );
        return $token;
    }

    /** Admin starts a reset for a user directly (e.g. a student at the office counter). */
    public function issueForUser(int $userId): string
    {
        $this->db->run("UPDATE password_resets SET status = 'closed' WHERE user_id = ? AND status IN ('requested', 'issued')", [$userId]);
        $id = $this->db->insert("INSERT INTO password_resets (user_id, status) VALUES (?, 'requested')", [$userId]);
        return $this->issue($id);
    }

    /** @return array<string, mixed>|null the reset row with the user's name and email, if the token is valid */
    public function findValid(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return $this->db->one(
            "SELECT r.id, r.user_id, u.name, u.email FROM password_resets r JOIN users u ON u.id = r.user_id
             WHERE r.token_hash = ? AND r.status = 'issued' AND r.expires_at >= ?",
            [hash('sha256', $token), date('Y-m-d H:i:s')]
        );
    }

    public function complete(string $token, string $password, string $confirm): void
    {
        $row = $this->findValid($token);
        if (!$row) {
            throw new ValidationException('This reset link is invalid or has expired. Ask the admin for a new one.');
        }
        self::assertStrongPassword($password, $confirm);
        $this->db->transaction(function (Database $db) use ($row, $password) {
            $db->run("UPDATE users SET password = ? WHERE id = ?", [password_hash($password, PASSWORD_DEFAULT), $row['user_id']]);
            $db->run("UPDATE password_resets SET status = 'used', token_hash = NULL, used_at = ? WHERE id = ?", [date('Y-m-d H:i:s'), $row['id']]);
        });
    }

    /** @return array<int, array<string, mixed>> */
    public function openRequests(): array
    {
        return $this->db->all(
            "SELECT r.*, u.name, u.email, u.role FROM password_resets r JOIN users u ON u.id = r.user_id
             WHERE r.status IN ('requested', 'issued') ORDER BY r.created_at DESC"
        );
    }

    public static function assertStrongPassword(string $password, string $confirm): void
    {
        if (strlen($password) < self::MIN_PASSWORD) {
            throw new ValidationException('Password must be at least ' . self::MIN_PASSWORD . ' characters.');
        }
        if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            throw new ValidationException('Password must contain at least one letter and one number.');
        }
        if ($password !== $confirm) {
            throw new ValidationException('The two passwords do not match.');
        }
    }
}
