<?php
namespace App\Services;

use App\Core\Database;
use App\Helpers\PaymentTermHelper;

/**
 * Open balance vs credit limit for suppliers (payables) and customers (receivables).
 */
class PartyCreditService
{
    /**
     * @return array{
     *   outstanding:float,
     *   credit_limit:?float,
     *   available:?float,
     *   over_limit:bool,
     *   utilisation_pct:?float,
     *   payment_cycle:string,
     *   payment_cycle_label:string,
     *   statement_day:int,
     *   open_count:int
     * }
     */
    public static function supplierExposure(int $supplierId): array
    {
        $db = Database::connection();
        $limit = null;
        $cycle = 'invoice_plus_days';
        $statementDay = 1;
        try {
            $s = $db->prepare('SELECT credit_limit, payment_cycle, statement_day FROM suppliers WHERE id=?');
            $s->execute([$supplierId]);
            $row = $s->fetch(\PDO::FETCH_ASSOC) ?: [];
            if ($row && $row['credit_limit'] !== null && $row['credit_limit'] !== '') {
                $limit = (float)$row['credit_limit'];
            }
            $cycle = PaymentTermHelper::normalizeCycle($row['payment_cycle'] ?? 'invoice_plus_days');
            $statementDay = PaymentTermHelper::clampStatementDay((int)($row['statement_day'] ?? 1));
        } catch (\Throwable $e) {
            try {
                $s = $db->prepare('SELECT credit_limit FROM suppliers WHERE id=?');
                $s->execute([$supplierId]);
                $cl = $s->fetchColumn();
                if ($cl !== false && $cl !== null && $cl !== '') {
                    $limit = (float)$cl;
                }
            } catch (\Throwable $e2) {
            }
        }

        $outstanding = 0.0;
        $openCount = 0;
        try {
            $q = $db->prepare(
                "SELECT COALESCE(SUM(gross_amount),0), COUNT(*)
                 FROM supplier_invoices
                 WHERE supplier_id=?
                   AND payment_status IN ('received','pending','part_paid','overdue','sent_to_accountant')"
            );
            $q->execute([$supplierId]);
            $r = $q->fetch(\PDO::FETCH_NUM);
            $outstanding = (float)($r[0] ?? 0);
            $openCount = (int)($r[1] ?? 0);
        } catch (\Throwable $e) {
        }

        return self::pack($outstanding, $limit, $cycle, $statementDay, $openCount);
    }

    /**
     * @return array{
     *   outstanding:float,
     *   credit_limit:?float,
     *   available:?float,
     *   over_limit:bool,
     *   utilisation_pct:?float,
     *   payment_cycle:string,
     *   payment_cycle_label:string,
     *   statement_day:int,
     *   open_count:int
     * }
     */
    public static function customerExposure(int $customerId): array
    {
        $db = Database::connection();
        $limit = null;
        $cycle = 'invoice_plus_days';
        $statementDay = 1;
        try {
            $s = $db->prepare('SELECT credit_limit, payment_cycle, statement_day FROM customers WHERE id=?');
            $s->execute([$customerId]);
            $row = $s->fetch(\PDO::FETCH_ASSOC) ?: [];
            if ($row && $row['credit_limit'] !== null && $row['credit_limit'] !== '') {
                $limit = (float)$row['credit_limit'];
            }
            $cycle = PaymentTermHelper::normalizeCycle($row['payment_cycle'] ?? 'invoice_plus_days');
            $statementDay = PaymentTermHelper::clampStatementDay((int)($row['statement_day'] ?? 1));
        } catch (\Throwable $e) {
            try {
                $s = $db->prepare('SELECT credit_limit FROM customers WHERE id=?');
                $s->execute([$customerId]);
                $cl = $s->fetchColumn();
                if ($cl !== false && $cl !== null && $cl !== '') {
                    $limit = (float)$cl;
                }
            } catch (\Throwable $e2) {
            }
        }

        $outstanding = 0.0;
        $openCount = 0;
        try {
            $q = $db->prepare(
                "SELECT COALESCE(SUM(gross_amount),0), COUNT(*)
                 FROM customer_invoices
                 WHERE customer_id=?
                   AND payment_status IN ('sent','pending','part_paid','overdue','sent_to_accountant')"
            );
            $q->execute([$customerId]);
            $r = $q->fetch(\PDO::FETCH_NUM);
            $outstanding = (float)($r[0] ?? 0);
            $openCount = (int)($r[1] ?? 0);
        } catch (\Throwable $e) {
            // Fallback common statuses
            try {
                $q = $db->prepare(
                    "SELECT COALESCE(SUM(gross_amount),0), COUNT(*)
                     FROM customer_invoices
                     WHERE customer_id=?
                       AND COALESCE(payment_status,'draft') NOT IN ('draft','paid','void','cancelled','credited')"
                );
                $q->execute([$customerId]);
                $r = $q->fetch(\PDO::FETCH_NUM);
                $outstanding = (float)($r[0] ?? 0);
                $openCount = (int)($r[1] ?? 0);
            } catch (\Throwable $e2) {
            }
        }

        return self::pack($outstanding, $limit, $cycle, $statementDay, $openCount);
    }

    /** Persist cycle fields if columns exist (safe on pre-migration hosts). */
    public static function savePartyCycle(string $table, int $id, array $d): void
    {
        $table = $table === 'customers' ? 'customers' : 'suppliers';
        $db = Database::connection();
        try {
            $n = (int)$db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=" . $db->quote($table) . " AND COLUMN_NAME='payment_cycle'"
            )->fetchColumn();
            if ($n <= 0) {
                return;
            }
            $cycle = PaymentTermHelper::normalizeCycle($d['payment_cycle'] ?? 'invoice_plus_days');
            $day = PaymentTermHelper::clampStatementDay((int)($d['statement_day'] ?? 1));
            $db->prepare("UPDATE `{$table}` SET payment_cycle=?, statement_day=? WHERE id=?")
                ->execute([$cycle, $day, $id]);
        } catch (\Throwable $e) {
        }
    }

    /**
     * @return array{
     *   outstanding:float,
     *   credit_limit:?float,
     *   available:?float,
     *   over_limit:bool,
     *   utilisation_pct:?float,
     *   payment_cycle:string,
     *   payment_cycle_label:string,
     *   statement_day:int,
     *   open_count:int
     * }
     */
    private static function pack(float $outstanding, ?float $limit, string $cycle, int $statementDay, int $openCount): array
    {
        $available = null;
        $over = false;
        $pct = null;
        if ($limit !== null && $limit > 0) {
            $available = round($limit - $outstanding, 2);
            $over = $outstanding > $limit + 0.009;
            $pct = round(min(999, ($outstanding / $limit) * 100), 1);
        }
        return [
            'outstanding' => round($outstanding, 2),
            'credit_limit' => $limit,
            'available' => $available,
            'over_limit' => $over,
            'utilisation_pct' => $pct,
            'payment_cycle' => $cycle,
            'payment_cycle_label' => PaymentTermHelper::CYCLES[$cycle] ?? $cycle,
            'statement_day' => $statementDay,
            'open_count' => $openCount,
        ];
    }
}
