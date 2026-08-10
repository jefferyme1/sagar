<?php
namespace App\Services;

use App\Core\Database;
use App\Core\Session;
use PDO;

/**
 * Soft lifecycle for GDP/finance-critical records.
 * Never hard-delete; void/cancel/supersede with mandatory reason + audit.
 */
class SoftLifecycle
{
    public const ACTIONS = [
        'void' => 'Void',
        'cancel' => 'Cancel',
        'supersede' => 'Supersede',
        'obsolete' => 'Obsolete',
        'withdraw' => 'Withdraw',
        'suspend' => 'Suspend',
        'archive' => 'Archive',
    ];

    /**
     * Set status on a row and append a lifecycle event + audit trail entry.
     *
     * @return array{ok:bool,message:string,from_status:?string}
     */
    public static function transition(
        string $table,
        int $id,
        string $action,
        string $toStatus,
        string $reason,
        string $module,
        string $recordType,
        string $recordRef = '',
        string $statusColumn = 'status',
        ?string $siteContext = null
    ): array {
        $reason = trim($reason);
        if ($reason === '') {
            return ['ok' => false, 'message' => 'A reason is mandatory for ' . (self::ACTIONS[$action] ?? $action) . '.', 'from_status' => null];
        }
        if (!isset(self::ACTIONS[$action]) && $action !== 'restore') {
            return ['ok' => false, 'message' => 'Invalid lifecycle action.', 'from_status' => null];
        }

        $db = Database::connection();
        $stmt = $db->prepare("SELECT * FROM `{$table}` WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => false, 'message' => 'Record not found.', 'from_status' => null];
        }

        $from = (string)($row[$statusColumn] ?? '');
        if ($from === $toStatus) {
            return ['ok' => false, 'message' => 'Record is already in status "' . $toStatus . '".', 'from_status' => $from];
        }

        $db->prepare("UPDATE `{$table}` SET `{$statusColumn}` = ? WHERE id = ?")->execute([$toStatus, $id]);

        try {
            $tsCol = $db->prepare(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'status_changed_at'"
            );
            $tsCol->execute([$table]);
            if ((int)$tsCol->fetchColumn() > 0) {
                $db->prepare("UPDATE `{$table}` SET `status_changed_at` = NOW() WHERE id = ?")->execute([$id]);
            }
        } catch (\Throwable $e) {
        }

        // Persist reason on the row when void_reason column exists
        if ($action === 'void') {
            try {
                $col = $db->prepare(
                    "SELECT COUNT(*) FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'void_reason'"
                );
                $col->execute([$table]);
                if ((int)$col->fetchColumn() > 0) {
                    $db->prepare("UPDATE `{$table}` SET `void_reason` = ? WHERE id = ?")->execute([$reason, $id]);
                }
            } catch (\Throwable $e) {
            }
        }

        $userId = (int)Session::get('user_id', 0) ?: null;
        $userRole = (string)(Session::get('user_role') ?? '');

        try {
            $db->prepare(
                'INSERT INTO record_lifecycle_events
                 (module, record_type, record_id, record_ref, action, from_status, to_status, reason, user_id, user_role, site_context)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?)'
            )->execute([
                $module, $recordType, $id, $recordRef ?: null, $action,
                $from ?: null, $toStatus, $reason, $userId, $userRole ?: null, $siteContext,
            ]);
        } catch (\Throwable $e) {
            // Table may not exist until migration; still keep status change + audit
        }

        AuditService::voided(
            $module,
            ucfirst($action) . " {$recordType} {$recordRef} (ID {$id}): {$reason}",
            $id,
            $recordType,
            [
                'action' => $action,
                'from_status' => $from,
                'to_status' => $toStatus,
                'reason' => $reason,
                'site_context' => $siteContext,
            ]
        );

        return ['ok' => true, 'message' => ucfirst($action) . ' recorded.', 'from_status' => $from];
    }

    public static function void(
        string $table,
        int $id,
        string $reason,
        string $module,
        string $recordType,
        string $recordRef = '',
        ?string $siteContext = null,
        string $statusColumn = 'status'
    ): array {
        return self::transition($table, $id, 'void', 'void', $reason, $module, $recordType, $recordRef, $statusColumn, $siteContext);
    }

    public static function cancel(
        string $table,
        int $id,
        string $reason,
        string $module,
        string $recordType,
        string $recordRef = '',
        ?string $siteContext = null,
        string $statusColumn = 'status',
        string $cancelledStatus = 'cancelled'
    ): array {
        return self::transition($table, $id, 'cancel', $cancelledStatus, $reason, $module, $recordType, $recordRef, $statusColumn, $siteContext);
    }
}
