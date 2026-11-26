<?php
declare(strict_types=1);

/**
 * Session-based authentication with two roles: "owner" and "reviewer"
 * (design decision D3). Passwords are stored only as password_hash() values.
 */
final class Auth
{
    public const IDLE_TIMEOUT = 1800; // 30 minutes (NFR-05)
    public const ROLES = ['owner', 'reviewer'];
    // ASCII only, lower case. Checked before every query; the MySQL column is utf8mb4_bin (review R1).
    public const USERNAME_PATTERN = '/^[a-z0-9._-]{3,40}$/';

    // Hash of a random string. Used when the username does not exist, so the
    // response time is the same as for a wrong password (no user enumeration).
    private const DUMMY_HASH = '$2y$10$GlhRABfjA/uGbA3cLrEOVe0JTiThr1KSc1e6a6AjE7OgOJnY1dZxe';

    public function __construct(private PDO $pdo)
    {
    }

    public function attempt(string $username, string $password): bool
    {
        $stmt = $this->pdo->prepare('SELECT id, username, password_hash, role FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (!$user) {
            password_verify($password, self::DUMMY_HASH);
            return false;
        }
        if (!password_verify($password, (string) $user['password_hash'])) {
            return false;
        }
        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            $this->pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }

        // New session ID after login prevents session fixation.
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'username' => (string) $user['username'],
            'role' => in_array($user['role'], self::ROLES, true) ? $user['role'] : 'reviewer',
        ];
        $_SESSION['last_seen'] = time();
        Csrf::rotate();
        return true;
    }

    /** @return array{id:int, username:string, role:string}|null */
    public static function user(?int $now = null): ?array
    {
        if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['user'])) {
            return null;
        }
        $now ??= time();
        $lastSeen = (int) ($_SESSION['last_seen'] ?? 0);
        if ($now - $lastSeen > self::IDLE_TIMEOUT) {
            self::logout();
            return null;
        }
        $_SESSION['last_seen'] = $now;
        return $_SESSION['user'];
    }

    public static function isOwner(): bool
    {
        $user = self::user();
        return $user !== null && $user['role'] === 'owner';
    }

    public static function logout(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $_SESSION = [];
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?: 'Lax',
        ]);
        session_destroy();
    }

    public static function validUsername(string $username): bool
    {
        return preg_match(self::USERNAME_PATTERN, $username) === 1;
    }

    public static function countUsers(PDO $pdo): int
    {
        return (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    public static function createUser(PDO $pdo, string $username, string $password, string $role): void
    {
        if (!in_array($role, self::ROLES, true)) {
            throw new InvalidArgumentException('Unknown role');
        }
        if (!self::validUsername($username)) {
            throw new InvalidArgumentException('Invalid username');
        }
        $pdo->prepare('INSERT INTO users (username, password_hash, role, created_at) VALUES (?, ?, ?, ?)')
            ->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role, time()]);
    }
}
