<?php
declare(strict_types=1);

/**
 * Counts events (failed logins, sent messages) per key in a time window.
 * Keys are hashed, so usernames and IP addresses are not stored in clear text.
 */
final class RateLimiter
{
    public function __construct(
        private PDO $pdo,
        private int $maxAttempts,
        private int $windowSeconds,
        private string $scope
    ) {
    }

    public function tooManyAttempts(string $key, ?int $now = null): bool
    {
        $now ??= time();
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts WHERE key_hash = ? AND attempted_at > ?'
        );
        $stmt->execute([$this->hash($key), $now - $this->windowSeconds]);
        return (int) $stmt->fetchColumn() >= $this->maxAttempts;
    }

    public function hit(string $key, ?int $now = null): void
    {
        $now ??= time();
        $stmt = $this->pdo->prepare('INSERT INTO login_attempts (key_hash, attempted_at) VALUES (?, ?)');
        $stmt->execute([$this->hash($key), $now]);
        // Housekeeping: old rows are useless, keep the table small.
        $this->pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')
            ->execute([$now - 86400]);
    }

    public function clear(string $key): void
    {
        $this->pdo->prepare('DELETE FROM login_attempts WHERE key_hash = ?')
            ->execute([$this->hash($key)]);
    }

    private function hash(string $key): string
    {
        return hash('sha256', $this->scope . '|' . $key);
    }
}
