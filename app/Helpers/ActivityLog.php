<?php
namespace App\Helpers;

use App\Core\Database;
use App\Core\Session;
use RuntimeException;

/**
 * ActivityLog - UK GDP / GDPR compliant audit trail writer.
 * Append-only application path with optional SHA-256 hash chain (directive §10).
 */
class ActivityLog
{
    /**
     * @param array $options Optional keys:
     *   record_id, record_type, old_values, new_values, severity, retention_flag,
     *   require (bool) — if true, throw when write fails (critical TX)
     */
    public static function log(string $action, string $module, string $description, array $options = []): void
    {
        $require = !empty($options['require']);
        if (!Session::has('user_id')) {
            if ($require) {
                throw new RuntimeException('Audit write required but no authenticated user session.');
            }
            return;
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $trusted = !empty((\App\Core\Config::get('app')['trusted_proxies'] ?? false));
            if ($trusted) {
                $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
                $ip = trim($parts[0]);
            }
        }

        $sessionId  = hash('sha256', Session::id() . '|activity');
        $userAgent  = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);
        $recordId   = isset($options['record_id'])  ? (int)$options['record_id'] : null;
        $recordType = $options['record_type']        ?? null;
        $oldValues  = isset($options['old_values']) ? json_encode($options['old_values'], JSON_UNESCAPED_UNICODE) : null;
        $newValues  = isset($options['new_values']) ? json_encode($options['new_values'], JSON_UNESCAPED_UNICODE) : null;
        $severity   = in_array($options['severity'] ?? '', ['info', 'warning', 'critical'], true)
                      ? $options['severity'] : 'info';
        $retention  = isset($options['retention_flag']) ? (int)(bool)$options['retention_flag'] : 0;
        $userId = (int)Session::get('user_id');

        $db = Database::connection();
        $ownedTx = false;
        try {
            if (!$db->inTransaction()) {
                $db->beginTransaction();
                $ownedTx = true;
            }

            $prevHash = null;
            try {
                $prevHash = $db->query(
                    'SELECT content_hash FROM activity_log WHERE content_hash IS NOT NULL ORDER BY id DESC LIMIT 1 FOR UPDATE'
                )->fetchColumn() ?: null;
            } catch (\Throwable $e) {
                try {
                    $prevHash = $db->query(
                        'SELECT content_hash FROM activity_log WHERE content_hash IS NOT NULL ORDER BY id DESC LIMIT 1'
                    )->fetchColumn() ?: null;
                } catch (\Throwable $e2) {
                    $prevHash = null;
                }
            }

            $payload = [
                'user_id' => $userId,
                'action' => $action,
                'module' => $module,
                'description' => $description,
                'ip' => $ip,
                'record_id' => $recordId,
                'record_type' => $recordType,
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'severity' => $severity,
                'prev_hash' => $prevHash,
            ];
            $contentHash = hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            try {
                $stmt = $db->prepare("
                    INSERT INTO activity_log
                      (user_id, action, module, description, ip_address,
                       record_id, record_type, old_values, new_values,
                       session_id, user_agent, severity, retention_flag,
                       prev_hash, content_hash, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([
                    $userId, $action, $module, $description, $ip,
                    $recordId, $recordType, $oldValues, $newValues,
                    $sessionId, $userAgent, $severity, $retention,
                    $prevHash, $contentHash,
                ]);
            } catch (\Throwable $e) {
                $stmt = $db->prepare("
                    INSERT INTO activity_log
                      (user_id, action, module, description, ip_address,
                       record_id, record_type, old_values, new_values,
                       session_id, user_agent, severity, retention_flag, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([
                    $userId, $action, $module, $description, $ip,
                    $recordId, $recordType, $oldValues, $newValues,
                    $sessionId, $userAgent, $severity, $retention,
                ]);
            }

            if ($ownedTx) {
                $db->commit();
            }
        } catch (\Throwable $e) {
            if ($ownedTx && $db->inTransaction()) {
                $db->rollBack();
            }
            if ($require) {
                throw new RuntimeException('Critical audit write failed: ' . $e->getMessage(), 0, $e);
            }
            error_log('ActivityLog write failed: ' . $e->getMessage());
        }
    }
}
