<?php
namespace App\Core;

/**
 * Session - thin wrapper around $_SESSION with secure cookie params.
 */
class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443)
                || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');

            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'secure'   => $https,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }

        // Idle / absolute session timeouts (directive §9)
        $idleSeconds = 30 * 60;      // 30 minutes idle
        $absoluteSeconds = 12 * 60 * 60; // 12 hours absolute
        $now = time();
        if (!isset($_SESSION['_session_started_at'])) {
            $_SESSION['_session_started_at'] = $now;
        }
        if (!empty($_SESSION['user_id'])) {
            $last = (int)($_SESSION['_last_activity_at'] ?? $now);
            $started = (int)($_SESSION['_session_started_at'] ?? $now);
            if (($now - $last) > $idleSeconds || ($now - $started) > $absoluteSeconds) {
                $uid = $_SESSION['user_id'] ?? null;
                $_SESSION = [];
                session_regenerate_id(true);
                $_SESSION['flash_error'] = 'Your session expired. Please sign in again.';
                return;
            }
            $_SESSION['_last_activity_at'] = $now;
        }
    }

    public static function get(string $key, $default = null)
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]) && $_SESSION[$key] !== '';
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function flash(string $key, ?string $message = null)
    {
        if ($message !== null) {
            $_SESSION[$key] = $message;
            return null;
        }
        $msg = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return $msg;
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function id(): string
    {
        return session_id();
    }
}
