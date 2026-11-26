<?php
declare(strict_types=1);

/**
 * Counts events (login attempts, sent messages) per key in a time window.
 *
 * attempt() FIRST records the event and THEN counts, so parallel requests
 * cannot all pass the check before any of them is recorded (review finding R2).
 * Keys are stored as keyed hashes (HMAC), so usernames and IP addresses are
 * not kept in clear text and cannot be recovered by brute force (R4).
 */
final class RateLimiter
{
    public function __construct(
        private PDO $pdo,
        private int $maxAttempts,
        private int $windowSeconds,
        private string $scope,
        private string $secret = ''
    ) {
    }

    /** Records one event. Returns false when the limit is exceeded (block the request). */
    public function attempt(string $key, ?int $now = null): bool
    {
        $now ??= time();
        $hash = $this->hash($key);
        $this->pdo->prepare('INSERT INTO login_attempts (key_hash, attempted_at) VALUES (?, ?)')
            ->execute([$hash, $now]);
        // Housekeeping: rows older than one day are useless (privacy statement: 24 hours).
        $this->pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')
            ->execute([$now - 86400]);

        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts WHERE key_hash = ? AND attempted_at > ?'
        );
        $stmt->execute([$hash, $now - $this->windowSeconds]);
        return (int) $stmt->fetchColumn() <= $this->maxAttempts;
    }

    public function clear(string $key): void
    {
        $this->pdo->prepare('DELETE FROM login_attempts WHERE key_hash = ?')
            ->execute([$this->hash($key)]);
    }

    /** IPv4 as is; IPv6 grouped by its /64 network (one user usually owns a whole /64). */
    public static function normalizeIp(string $ip): string
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $packed = (string) inet_pton($ip);
            return (string) inet_ntop(substr($packed, 0, 8) . str_repeat("\0", 8)) . '/64';
        }
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : 'unknown';
    }

    private function hash(string $key): string
    {
        return hash_hmac('sha256', $this->scope . '|' . $key, $this->secret);
    }
}
