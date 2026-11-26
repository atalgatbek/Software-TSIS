<?php
declare(strict_types=1);

/**
 * Lazy PDO connection. Public pages never touch the database, so the site
 * keeps working when MySQL is down (NFR-08). Callers ask available() first.
 */
final class Db
{
    private ?PDO $pdo = null;
    private bool $failed = false;

    /** @param array<string, mixed>|null $config */
    public function __construct(private ?array $config)
    {
    }

    public function available(): bool
    {
        return $this->pdo() !== null;
    }

    public function pdo(): ?PDO
    {
        if ($this->pdo !== null || $this->failed) {
            return $this->pdo;
        }
        if (empty($this->config['dsn'])) {
            $this->failed = true;
            return null;
        }
        try {
            $this->pdo = new PDO(
                (string) $this->config['dsn'],
                $this->config['user'] ?? null,
                $this->config['password'] ?? null,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            // Never show connection details to visitors; log them for the owner.
            error_log('DB connection failed: ' . $e->getMessage());
            $this->failed = true;
            $this->pdo = null;
        }
        return $this->pdo;
    }

    /** Driver name ("mysql" on InfinityFree, "sqlite" in tests). */
    public function driver(): string
    {
        $pdo = $this->pdo();
        return $pdo ? (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) : '';
    }
}
