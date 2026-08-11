<?php
namespace App\Services;

use App\Core\Database;
use App\Core\Session;
use PDO;

/**
 * Soft lifecycle for GDP/finance-critical records.
 * Never hard-delete; void/cancel/supersede with mandatory reason + audit.
 *
 * Status, void_reason, lifecycle event and audit write are one logical unit:
 * - SoftLifecycle-owned transaction: commit on success; roll back and return
 *   a controlled failure result on error.
 * - Caller-owned (joined) transaction: never commit/roll back the outer TX;
 *   lifecycle/audit failures throw so the caller cannot commit accidentally.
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

    /** @var null|callable():void Test-only hook before lifecycle INSERT. */
    private static $testBeforeLifecycleWrite = null;

    /** @var null|callable():void Test-only hook before audit write. */
    private static $testBeforeAuditWrite = null;

    /**
     * @internal Automated tests only. Requires CLI + AARJAY_TEST_MODE === true.
     * @throws \LogicException when invoked outside the gated CLI test harness
     */
    public static function setTestHooks(?callable $beforeLifecycle = null, ?callable $beforeAudit = null): void
    {
        if (\PHP_SAPI !== 'cli' || !defined('AARJAY_TEST_MODE') || \AARJAY_TEST_MODE !== true) {
            throw new \LogicException(
                'SoftLifecycle::setTestHooks() is restricted to CLI runs with AARJAY_TEST_MODE enabled.'
            );
        }
        self::$testBeforeLifecycleWrite = $beforeLifecycle;
        self::$testBeforeAuditWrite = $beforeAudit;
    }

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
        $ownedTx = !$db->inTransaction();
        if ($ownedTx) {
            $db->beginTransaction();
        }

        $from = null;
        try {
            $stmt = $db->prepare("SELECT * FROM `{$table}` WHERE id = ? FOR UPDATE");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                if ($ownedTx && $db->inTransaction()) {
                    $db->rollBack();
                }
                return ['ok' => false, 'message' => 'Record not found.', 'from_status' => null];
            }

            $from = (string)($row[$statusColumn] ?? '');
            if ($from === $toStatus) {
                if ($ownedTx && $db->inTransaction()) {
                    $db->rollBack();
                }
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
                // Optional column probe only — real write failures surface below.
            }

            if ($action === 'void') {
                $col = $db->prepare(
                    "SELECT COUNT(*) FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'void_reason'"
                );
                $col->execute([$table]);
                if ((int)$col->fetchColumn() > 0) {
                    $db->prepare("UPDATE `{$table}` SET `void_reason` = ? WHERE id = ?")->execute([$reason, $id]);
                }
            }

            $userId = (int)Session::get('user_id', 0) ?: null;
            $userRole = (string)(Session::get('user_role') ?? '');

            if (self::$testBeforeLifecycleWrite !== null) {
                (self::$testBeforeLifecycleWrite)();
            }

            $db->prepare(
                'INSERT INTO record_lifecycle_events
                 (module, record_type, record_id, record_ref, action, from_status, to_status, reason, user_id, user_role, site_context)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?)'
            )->execute([
                $module, $recordType, $id, $recordRef ?: null, $action,
                $from !== '' ? $from : null, $toStatus, $reason, $userId, $userRole !== '' ? $userRole : null, $siteContext,
            ]);

            if (self::$testBeforeAuditWrite !== null) {
                (self::$testBeforeAuditWrite)();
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

            if ($ownedTx) {
                $db->commit();
            }

            return ['ok' => true, 'message' => ucfirst($action) . ' recorded.', 'from_status' => $from];
        } catch (\Throwable $e) {
            if ($ownedTx) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                error_log('[SoftLifecycle] transition failed: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
                return [
                    'ok' => false,
                    'message' => 'Unable to complete the lifecycle transition. No changes were saved.',
                    'from_status' => $from,
                ];
            }
            // Joined caller-owned TX: never roll back / commit here — propagate.
            throw $e;
        }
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
