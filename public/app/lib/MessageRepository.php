<?php
declare(strict_types=1);

/** Contact form messages. Kept at most RETENTION_DAYS (privacy statement). */
final class MessageRepository
{
    public const RETENTION_DAYS = 365;

    public function __construct(private PDO $pdo)
    {
    }

    public function save(string $name, string $email, string $body, string $lang, ?int $now = null): void
    {
        $now ??= time();
        $this->pdo->prepare(
            'INSERT INTO messages (name, email, body, lang, created_at) VALUES (?, ?, ?, ?, ?)'
        )->execute([$name, $email, $body, $lang, $now]);
        $this->deleteOlderThan(self::RETENTION_DAYS, $now);
    }

    /** @return list<array{id:int|string, name:string, email:string, body:string, lang:string, created_at:int|string}> */
    public function latest(int $limit = 50, ?int $now = null): array
    {
        // Enforce the 12-month promise even when no new message arrives (review R4).
        $this->deleteOlderThan(self::RETENTION_DAYS, $now);
        $stmt = $this->pdo->prepare(
            'SELECT id, name, email, body, lang, created_at FROM messages ORDER BY created_at DESC, id DESC LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM messages WHERE id = ?')->execute([$id]);
    }

    public function deleteOlderThan(int $days, ?int $now = null): void
    {
        $now ??= time();
        $this->pdo->prepare('DELETE FROM messages WHERE created_at < ?')
            ->execute([$now - $days * 86400]);
    }

    public function count(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM messages')->fetchColumn();
    }
}
