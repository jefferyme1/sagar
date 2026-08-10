<?php
namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * Trade Case — TC1 master demand envelope (1:1 with Sales Order initially).
 */
class TradeCase extends Model
{
    public const STATUSES = [
        'draft' => 'Draft',
        'po_received' => 'PO received',
        'under_review' => 'Under review',
        'quoted_proforma_issued' => 'Quoted / proforma issued',
        'awaiting_customer_confirmation' => 'Awaiting customer confirmation',
        'awaiting_payment_deposit' => 'Awaiting payment / deposit',
        'on_credit_hold' => 'On credit hold',
        'planning_fulfilment' => 'Planning fulfilment',
        'procurement_in_progress' => 'Procurement in progress',
        'part_ready' => 'Part ready',
        'ready_for_dispatch' => 'Ready for dispatch',
        'partially_dispatched' => 'Part dispatched',
        'dispatched' => 'Fully dispatched',
        'returns_claims_open' => 'Returns / claims open',
        'financial_reconciliation' => 'Financial reconciliation',
        'closed' => 'Closed',
        'cancelled' => 'Cancelled',
        'void' => 'Void',
    ];

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM trade_cases WHERE id = ?');
        $s->execute([$id]);
        $row = $s->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findBySalesOrderId(int $salesOrderId): ?array
    {
        if ($salesOrderId <= 0) {
            return null;
        }
        $s = $this->db->prepare('SELECT * FROM trade_cases WHERE sales_order_id = ? LIMIT 1');
        $s->execute([$salesOrderId]);
        $row = $s->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findByCaseNumber(string $caseNumber): ?array
    {
        $s = $this->db->prepare('SELECT * FROM trade_cases WHERE case_number = ? LIMIT 1');
        $s->execute([trim($caseNumber)]);
        $row = $s->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** Resolve trade_case_id from an SO id (ensure if missing). */
    public function idForSalesOrder(int $salesOrderId, int $userId = 0): ?int
    {
        if ($salesOrderId <= 0) {
            return null;
        }
        $existing = $this->findBySalesOrderId($salesOrderId);
        if ($existing) {
            return (int)$existing['id'];
        }
        return $this->ensureForSalesOrder($salesOrderId, $userId);
    }

    /**
     * Create or refresh Trade Case + lines from Sales Order.
     * @return int trade_case_id
     */
    public function ensureForSalesOrder(int $salesOrderId, int $userId = 0): int
    {
        $soStmt = $this->db->prepare('SELECT * FROM sales_orders WHERE id = ?');
        $soStmt->execute([$salesOrderId]);
        $so = $soStmt->fetch(PDO::FETCH_ASSOC);
        if (!$so) {
            throw new \RuntimeException('Sales Order not found for Trade Case.');
        }

        $existing = $this->findBySalesOrderId($salesOrderId);
        if ($existing) {
            $caseId = (int)$existing['id'];
            $this->db->prepare(
                'UPDATE trade_cases SET customer_id=?, site_id=?, customer_po_number=?, customer_po_date=?,
                 customer_po_file=?, requested_delivery_date=?, payment_terms_code=?, payment_terms_days=?,
                 payment_terms_label=?, notes=?, updated_at=NOW() WHERE id=?'
            )->execute([
                (int)$so['customer_id'],
                $so['site_id'] !== null && $so['site_id'] !== '' ? (int)$so['site_id'] : null,
                $so['customer_po_number'] ?: null,
                $so['customer_po_date'] ?: null,
                $so['customer_po_file'] ?: null,
                $so['required_delivery_date'] ?: null,
                $so['payment_terms_code'] ?: null,
                $so['payment_terms_days'] !== null && $so['payment_terms_days'] !== '' ? (int)$so['payment_terms_days'] : null,
                $so['payment_terms_label'] ?: null,
                $so['notes'] ?: null,
                $caseId,
            ]);
        } else {
            $caseNumber = $this->nextCaseNumberFromSo((int)$so['id'], (string)($so['order_date'] ?? $so['created_at'] ?? ''));
            $status = $this->mapSoStatusToCase((string)($so['status'] ?? 'draft'));
            $ins = $this->db->prepare(
                'INSERT INTO trade_cases (
                    case_number, customer_id, site_id, sales_order_id,
                    customer_po_number, customer_po_date, customer_po_file, requested_delivery_date,
                    status, payment_terms_code, payment_terms_days, payment_terms_label,
                    accountable_user_id, notes, created_by
                 ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $ins->execute([
                $caseNumber,
                (int)$so['customer_id'],
                $so['site_id'] !== null && $so['site_id'] !== '' ? (int)$so['site_id'] : null,
                $salesOrderId,
                $so['customer_po_number'] ?: null,
                $so['customer_po_date'] ?: null,
                $so['customer_po_file'] ?: null,
                $so['required_delivery_date'] ?: null,
                $status,
                $so['payment_terms_code'] ?: null,
                $so['payment_terms_days'] !== null && $so['payment_terms_days'] !== '' ? (int)$so['payment_terms_days'] : null,
                $so['payment_terms_label'] ?: null,
                $userId > 0 ? $userId : ($so['created_by'] ? (int)$so['created_by'] : null),
                $so['notes'] ?: null,
                $userId > 0 ? $userId : ($so['created_by'] ? (int)$so['created_by'] : null),
            ]);
            $caseId = (int)$this->db->lastInsertId();
        }

        $this->db->prepare('UPDATE sales_orders SET trade_case_id = ? WHERE id = ? AND (trade_case_id IS NULL OR trade_case_id <> ?)')
            ->execute([$caseId, $salesOrderId, $caseId]);

        $this->syncLinesFromSalesOrder($caseId, $salesOrderId);
        $this->attachDocument($caseId, 'sales_order', $salesOrderId, 'primary', $userId);

        return $caseId;
    }

    public function syncLinesFromSalesOrder(int $caseId, int $salesOrderId): void
    {
        $items = $this->db->prepare(
            "SELECT * FROM sales_order_items WHERE sales_order_id = ? AND COALESCE(status,'active') <> 'void' ORDER BY id"
        );
        $items->execute([$salesOrderId]);
        $lineNo = 0;
        foreach ($items->fetchAll(PDO::FETCH_ASSOC) as $soi) {
            $lineNo++;
            $soiId = (int)$soi['id'];
            $chk = $this->db->prepare(
                "SELECT id FROM trade_case_lines WHERE sales_order_item_id = ? AND status = 'active' LIMIT 1"
            );
            $chk->execute([$soiId]);
            $existingId = (int)($chk->fetchColumn() ?: 0);
            if ($existingId > 0) {
                $this->db->prepare(
                    'UPDATE trade_case_lines SET product_id=?, line_no=?, requested_qty=?, confirmed_qty=?,
                     unit_price=?, vat_rate=?, notes=?, updated_at=NOW() WHERE id=?'
                )->execute([
                    $soi['product_id'] ? (int)$soi['product_id'] : null,
                    $lineNo,
                    (float)$soi['quantity_requested'],
                    (float)$soi['quantity_requested'],
                    $soi['unit_price'] ?? null,
                    $soi['vat_rate'] ?? null,
                    $soi['notes'] ?: null,
                    $existingId,
                ]);
                continue;
            }
            $uid = $this->uuid();
            $this->db->prepare(
                'INSERT INTO trade_case_lines (
                    trade_case_id, line_uid, sales_order_item_id, product_id, line_no,
                    requested_qty, confirmed_qty, fulfilment_mode, line_status, unit_price, vat_rate, notes
                 ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
            )->execute([
                $caseId,
                $uid,
                $soiId,
                $soi['product_id'] ? (int)$soi['product_id'] : null,
                $lineNo,
                (float)$soi['quantity_requested'],
                (float)$soi['quantity_requested'],
                'unset',
                'requested',
                $soi['unit_price'] ?? null,
                $soi['vat_rate'] ?? null,
                $soi['notes'] ?: null,
            ]);
        }
    }

    public function attachDocument(int $caseId, string $docType, int $docId, string $role = 'supporting', int $userId = 0): void
    {
        if ($caseId <= 0 || $docId <= 0 || $docType === '') {
            return;
        }
        $this->db->prepare(
            'INSERT INTO trade_case_documents (trade_case_id, doc_type, doc_id, role, linked_by)
             VALUES (?,?,?,?,?)
             ON DUPLICATE KEY UPDATE trade_case_id = VALUES(trade_case_id), role = VALUES(role)'
        )->execute([$caseId, $docType, $docId, $role, $userId > 0 ? $userId : null]);
    }

    /**
     * Stamp trade_case_id (and optional sales_order_id) onto a document row.
     * Silently no-ops if column missing (pre-migration hosts).
     */
    public function stampDocument(string $table, int $docId, ?int $caseId, ?int $salesOrderId = null): void
    {
        if ($docId <= 0) {
            return;
        }
        try {
            $sets = [];
            $params = [];
            if ($caseId !== null && $caseId > 0 && $this->hasColumn($table, 'trade_case_id')) {
                $sets[] = 'trade_case_id = ?';
                $params[] = $caseId;
            }
            if ($salesOrderId !== null && $salesOrderId > 0 && $this->hasColumn($table, 'sales_order_id')) {
                $sets[] = 'sales_order_id = COALESCE(sales_order_id, ?)';
                $params[] = $salesOrderId;
            }
            if (!$sets) {
                return;
            }
            $params[] = $docId;
            $this->db->prepare('UPDATE `' . str_replace('`', '', $table) . '` SET ' . implode(', ', $sets) . ' WHERE id = ?')
                ->execute($params);
        } catch (\Throwable $e) {
            // Pre-migration or locked row — do not break save path
        }
    }

    public function resolveCaseIdFromContext(?int $salesOrderId, ?int $purchaseRequestId = null): ?int
    {
        if ($salesOrderId && $salesOrderId > 0) {
            $id = $this->idForSalesOrder($salesOrderId);
            return $id;
        }
        if ($purchaseRequestId && $purchaseRequestId > 0) {
            try {
                $s = $this->db->prepare('SELECT sales_order_id, trade_case_id FROM purchase_requests WHERE id = ?');
                $s->execute([$purchaseRequestId]);
                $pr = $s->fetch(PDO::FETCH_ASSOC);
                if ($pr && !empty($pr['trade_case_id'])) {
                    return (int)$pr['trade_case_id'];
                }
                if ($pr && !empty($pr['sales_order_id'])) {
                    return $this->idForSalesOrder((int)$pr['sales_order_id']);
                }
            } catch (\Throwable $e) {
            }
        }
        return null;
    }

    private function mapSoStatusToCase(string $soStatus): string
    {
        return match ($soStatus) {
            'cancelled', 'void' => $soStatus,
            'completed', 'invoiced' => 'financial_reconciliation',
            'dispatched' => 'dispatched',
            'partially_dispatched' => 'partially_dispatched',
            'reserved' => 'planning_fulfilment',
            'confirmed' => 'po_received',
            default => 'draft',
        };
    }

    private function nextCaseNumberFromSo(int $soId, string $dateHint): string
    {
        $year = date('Y');
        if ($dateHint !== '') {
            $ts = strtotime(substr($dateHint, 0, 10));
            if ($ts) {
                $year = date('Y', $ts);
            }
        }
        return sprintf('TC-%s-%04d', $year, $soId);
    }

    private function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    private function hasColumn(string $table, string $column): bool
    {
        static $cache = [];
        $key = $table . '.' . $column;
        if (array_key_exists($key, $cache)) {
            return $cache[$key];
        }
        try {
            $s = $this->db->prepare(
                'SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
            );
            $s->execute([$table, $column]);
            $cache[$key] = ((int)$s->fetchColumn()) > 0;
        } catch (\Throwable $e) {
            $cache[$key] = false;
        }
        return $cache[$key];
    }
}
