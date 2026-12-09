<?php
namespace App\Security;

use App\Core\Database;

/**
 * Counts failed attempts per "bucket" (login, checkin, reset) and key (email, student id, IP)
 * inside a sliding time window. Used to stop password guessing and code brute-forcing.
 */
final class RateLimiter
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function tooMany(string $bucket, string $key, int $maxAttempts, int $windowSeconds): bool
    {
        return $this->count($bucket, $key, $windowSeconds) >= $maxAttempts;
    }

    public function count(string $bucket, string $key, int $windowSeconds): int
    {
        $since = date('Y-m-d H:i:s', time() - $windowSeconds);
        return (int)$this->db->value(
            "SELECT COUNT(*) FROM rate_limit_hits WHERE bucket = ? AND hit_key = ? AND created_at >= ?",
            [$bucket, $this->normalise($key), $since]
        );
    }

    public function hit(string $bucket, string $key): void
    {
        $this->db->run(
            "INSERT INTO rate_limit_hits (bucket, hit_key, created_at) VALUES (?, ?, ?)",
            [$bucket, $this->normalise($key), date('Y-m-d H:i:s')]
        );
    }

    public function clear(string $bucket, string $key): void
    {
        $this->db->run("DELETE FROM rate_limit_hits WHERE bucket = ? AND hit_key = ?", [$bucket, $this->normalise($key)]);
    }

    private function normalise(string $key): string
    {
        return mb_substr(strtolower(trim($key)), 0, 190);
    }
}
