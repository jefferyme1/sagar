<?php
namespace App\Services;

use App\Core\Database;
use App\Services\AuditService;
use PDO;

/**
 * Login rate limiting + temporary lockout (directive §9).
 */
class LoginThrottleService
{
    public const MAX_ATTEMPTS = 5;
    public const WINDOW_SECONDS = 900; // 15 minutes
    public const LOCK_SECONDS = 900;

    public static function assertAllowed(string $email, string $ip): ?string
    {
        self::ensureTable();
        $db = Database::connection();
        $email = strtolower(trim($email));
        $emailLock = $db->prepare('SELECT failed_count, locked_until FROM login_throttle WHERE subject_type=? AND subject_key=? LIMIT 1');
        foreach ([['email', $email], ['ip', $ip]] as [$type, $key]) {
            if ($key === '') {
                continue;
            }
            $emailLock->execute([$type, $key]);
            $row = $emailLock->fetch(PDO::FETCH_ASSOC);
            if ($row && !empty($row['locked_until']) && strtotime((string)$row['locked_until']) > time()) {
                return 'Account temporarily locked due to failed sign-in attempts. Try again later.';
            }
        }
        return null;
    }

    public static function recordFailure(string $email, string $ip): void
    {
        self::ensureTable();
        $db = Database::connection();
        $email = strtolower(trim($email));
        foreach ([['email', $email], ['ip', $ip]] as [$type, $key]) {
            if ($key === '') {
                continue;
            }
            $sel = $db->prepare('SELECT id, failed_count, window_started_at FROM login_throttle WHERE subject_type=? AND subject_key=? LIMIT 1');
            $sel->execute([$type, $key]);
            $row = $sel->fetch(PDO::FETCH_ASSOC);
            $now = date('Y-m-d H:i:s');
            if (!$row) {
                $db->prepare(
                    'INSERT INTO login_throttle (subject_type, subject_key, failed_count, window_started_at, last_failed_at) VALUES (?,?,1,?,?)'
                )->execute([$type, $key, $now, $now]);
                $count = 1;
            } else {
                $started = strtotime((string)$row['window_started_at']);
                $count = (int)$row['failed_count'];
                if ((time() - $started) > self::WINDOW_SECONDS) {
                    $count = 1;
                    $db->prepare(
                        'UPDATE login_throttle SET failed_count=1, window_started_at=?, last_failed_at=?, locked_until=NULL WHERE id=?'
                    )->execute([$now, $now, $row['id']]);
                } else {
                    $count++;
                    $lockUntil = null;
                    if ($count >= self::MAX_ATTEMPTS) {
                        $lockUntil = date('Y-m-d H:i:s', time() + self::LOCK_SECONDS);
                    }
                    $db->prepare(
                        'UPDATE login_throttle SET failed_count=?, last_failed_at=?, locked_until=? WHERE id=?'
                    )->execute([$count, $now, $lockUntil, $row['id']]);
                }
            }
        }
        try {
            AuditService::record('LOGIN_FAILED', 'Auth', 'Failed login attempt', [
                'severity' => 'warning',
                'new_values' => ['email' => $email, 'ip' => $ip],
            ]);
        } catch (\Throwable $e) {
        }
    }

    public static function clear(string $email, string $ip): void
    {
        self::ensureTable();
        $db = Database::connection();
        $email = strtolower(trim($email));
        $db->prepare('DELETE FROM login_throttle WHERE (subject_type=? AND subject_key=?) OR (subject_type=? AND subject_key=?)')
            ->execute(['email', $email, 'ip', $ip]);
    }

    private static function ensureTable(): void
    {
        static $ready = false;
        if ($ready) {
            return;
        }
        try {
            Database::connection()->exec(
                "CREATE TABLE IF NOT EXISTS login_throttle (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    subject_type ENUM('email','ip') NOT NULL,
                    subject_key VARCHAR(191) NOT NULL,
                    failed_count INT UNSIGNED NOT NULL DEFAULT 0,
                    window_started_at DATETIME NOT NULL,
                    last_failed_at DATETIME DEFAULT NULL,
                    locked_until DATETIME DEFAULT NULL,
                    UNIQUE KEY uq_login_throttle (subject_type, subject_key)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
            );
            $ready = true;
        } catch (\Throwable $e) {
            $ready = true;
        }
    }
}
