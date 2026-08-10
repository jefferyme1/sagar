<?php
namespace App\Services;

use App\Helpers\ActivityLog;

/**
 * Shared GDP audit writer — always prefer this over ad-hoc logActivity calls
 * so create/edit/approve/void carry old/new values and retention consistently.
 */
class AuditService
{
    public static function record(
        string $action,
        string $module,
        string $description,
        array $options = []
    ): void {
        $options['retention_flag'] = $options['retention_flag'] ?? 1;
        if (!isset($options['severity'])) {
            $options['severity'] = in_array(strtoupper($action), ['DELETE', 'VOID', 'APPROVE', 'REJECT', 'OVERRIDE', 'STOCK_MOVEMENT', 'PERMISSION_DENIED', 'STATUS'], true)
                ? 'warning'
                : 'info';
        }
        // Critical actions require a successful audit write.
        if (!isset($options['require'])) {
            $options['require'] = in_array(strtoupper($action), [
                'VOID', 'APPROVE', 'OVERRIDE', 'STOCK_MOVEMENT', 'STATUS', 'PERMISSION_DENIED',
            ], true);
        }
        ActivityLog::log($action, $module, $description, $options);
    }

    public static function created(string $module, string $description, int $recordId, string $recordType, array $newValues = []): void
    {
        self::record('CREATE', $module, $description, [
            'record_id' => $recordId,
            'record_type' => $recordType,
            'new_values' => $newValues,
        ]);
    }

    public static function updated(string $module, string $description, int $recordId, string $recordType, array $oldValues, array $newValues, string $reason = ''): void
    {
        $desc = $description;
        if ($reason !== '') {
            $desc .= ' | Reason: ' . $reason;
        }
        self::record('UPDATE', $module, $desc, [
            'record_id' => $recordId,
            'record_type' => $recordType,
            'old_values' => $oldValues,
            'new_values' => $newValues,
        ]);
    }

    public static function approved(string $module, string $description, int $recordId, string $recordType, array $meta = []): void
    {
        self::record('APPROVE', $module, $description, [
            'record_id' => $recordId,
            'record_type' => $recordType,
            'new_values' => $meta,
            'severity' => 'warning',
        ]);
    }

    public static function tradeOverride(string $module, string $description, array $meta): void
    {
        self::record('OVERRIDE', $module, $description, [
            'record_id' => (int)($meta['record_id'] ?? 0) ?: null,
            'record_type' => $meta['record_type'] ?? 'trade_gate',
            'new_values' => $meta,
            'severity' => 'critical',
        ]);
    }

    public static function voided(string $module, string $description, int $recordId, string $recordType, array $meta = []): void
    {
        self::record('VOID', $module, $description, [
            'record_id' => $recordId,
            'record_type' => $recordType,
            'old_values' => ['status' => $meta['from_status'] ?? null],
            'new_values' => $meta,
            'severity' => 'warning',
            'retention_flag' => 1,
        ]);
    }
}
