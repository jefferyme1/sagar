<?php
namespace App\Services;

use App\Models\TradeCase;

/**
 * TC1 helpers — attach documents to Trade Case without rewriting every INSERT.
 */
class TradeCaseLinker
{
    public static function ensureForSalesOrder(int $salesOrderId, int $userId = 0): ?int
    {
        if ($salesOrderId <= 0) {
            return null;
        }
        try {
            if (!self::tablesReady()) {
                return null;
            }
            return (new TradeCase())->ensureForSalesOrder($salesOrderId, $userId);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * After saving a child document linked to an SO (or PR).
     */
    public static function linkDocument(
        string $table,
        int $docId,
        string $docType,
        ?int $salesOrderId,
        ?int $purchaseRequestId = null,
        string $role = 'supporting',
        int $userId = 0
    ): ?int {
        if ($docId <= 0) {
            return null;
        }
        try {
            if (!self::tablesReady()) {
                return null;
            }
            $tc = new TradeCase();
            $caseId = $tc->resolveCaseIdFromContext($salesOrderId, $purchaseRequestId);
            if (!$caseId) {
                return null;
            }
            $soId = $salesOrderId;
            if ((!$soId || $soId <= 0) && $purchaseRequestId) {
                try {
                    $db = \App\Core\Database::connection();
                    $s = $db->prepare('SELECT sales_order_id FROM purchase_requests WHERE id = ?');
                    $s->execute([(int)$purchaseRequestId]);
                    $soId = (int)($s->fetchColumn() ?: 0) ?: null;
                } catch (\Throwable $e) {
                    $soId = null;
                }
            }
            $tc->stampDocument($table, $docId, $caseId, $soId);
            $tc->attachDocument($caseId, $docType, $docId, $role, $userId);
            return $caseId;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private static function tablesReady(): bool
    {
        static $ready = null;
        if ($ready !== null) {
            return $ready;
        }
        try {
            $db = \App\Core\Database::connection();
            $db->query('SELECT 1 FROM trade_cases LIMIT 1');
            $ready = true;
        } catch (\Throwable $e) {
            $ready = false;
        }
        return $ready;
    }
}
