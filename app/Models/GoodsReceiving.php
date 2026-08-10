<?php
namespace App\Models;

use App\Core\Model;

/**
 * GoodsReceiving - GDP Goods Receiving: turns Purchase Request into Batch/Stock
 * Spec: 06-orders-dispatch.md §6.4 - step between Purchase Request and Batch/Stock
 * Links: Purchase Request -> Supplier -> Product -> Stock/Batch -> Supplier Invoice
 */
class GoodsReceiving extends Model
{
    public const STATUSES = [
        'draft'      => 'Draft',
        'inspected'  => 'Inspected',
        'accepted'   => 'Accepted',
        'rejected'   => 'Rejected',
        'quarantined'=> 'Quarantined',
        'void'       => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. Stock on inspected/accepted. */
    public const TRANSITIONS = [
        'draft'       => ['inspected', 'quarantined', 'rejected'],
        'inspected'   => ['accepted', 'quarantined', 'rejected'],
        'quarantined' => ['accepted', 'rejected', 'inspected'],
    ];

    public const CREATE_STATUSES = [
        'draft'     => 'Draft',
        'inspected' => 'Inspected',
    ];

    private function buildWhere(array $filters): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['q'])) {
            $like = "%{$filters['q']}%";
            $where[] = "(gr.receiving_number LIKE ? OR s.company_name LIKE ? OR pr.request_number LIKE ? OR gr.supplier_invoice_reference LIKE ?)";
            $params = array_merge($params, [$like, $like, $like, $like]);
        }
        if (!empty($filters['supplier_id'])) {
            $where[] = "gr.supplier_id = ?";
            $params[] = (int)$filters['supplier_id'];
        }
        if (!empty($filters['purchase_request_id'])) {
            $where[] = "gr.purchase_request_id = ?";
            $params[] = (int)$filters['purchase_request_id'];
        }
        if (!empty($filters['status']) && isset(self::STATUSES[$filters['status']])) {
            $where[] = "gr.status = ?";
            $params[] = $filters['status'];
        } elseif (empty($filters['include_void'])) {
            $where[] = "gr.status <> 'void'";
        }
        if (!empty($filters['date_from'])) {
            $where[] = "gr.received_date >= ?";
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = "gr.received_date <= ?";
            $params[] = $filters['date_to'];
        }
        if (!empty($filters['site_id'])) {
            $where[] = "gr.site_id = ?";
            $params[] = (int)$filters['site_id'];
        }
        $scope = \App\Helpers\Auth::siteScopeSql('gr.site_id');
        $where[] = $scope['sql'];
        $params = array_merge($params, $scope['params']);

        return [$where, $params];
    }

    private const BASE_SELECT = "SELECT gr.*, s.company_name AS supplier_name, s.city AS supplier_city, pr.request_number AS purchase_request_number, pr.order_method, u1.name AS received_by_name, u2.name AS created_by_name, sp.site_name, sp.site_code
         FROM goods_receivings gr
         LEFT JOIN suppliers s ON s.id = gr.supplier_id
         LEFT JOIN purchase_requests pr ON pr.id = gr.purchase_request_id
         LEFT JOIN users u1 ON u1.id = gr.received_by
         LEFT JOIN users u2 ON u2.id = gr.created_by
         LEFT JOIN site_profiles sp ON sp.id = gr.site_id";

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);

        $cnt = $this->db->prepare("SELECT COUNT(*) FROM goods_receivings gr LEFT JOIN suppliers s ON s.id = gr.supplier_id LEFT JOIN purchase_requests pr ON pr.id = gr.purchase_request_id {$wsql}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY gr.received_date DESC, gr.id DESC LIMIT {$perPage} OFFSET {$offset}");
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function exportRows(array $filters): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY gr.received_date DESC");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM goods_receivings WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT gr.*, s.company_name AS supplier_name, s.address AS supplier_address, s.city AS supplier_city, s.postcode AS supplier_postcode, s.phone AS supplier_phone, s.email AS supplier_email,
                    pr.request_number AS purchase_request_number, pr.order_method, pr.status AS pr_status, pr.order_date AS pr_order_date,
                    u1.name AS received_by_name, u2.name AS created_by_name, sp.site_name, sp.site_code
             FROM goods_receivings gr
             LEFT JOIN suppliers s ON s.id = gr.supplier_id
             LEFT JOIN purchase_requests pr ON pr.id = gr.purchase_request_id
             LEFT JOIN users u1 ON u1.id = gr.received_by
             LEFT JOIN users u2 ON u2.id = gr.created_by
             LEFT JOIN site_profiles sp ON sp.id = gr.site_id
             WHERE gr.id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** @return list<array{id:int,site_code:?string,site_name:string}> */
    public function siteProfiles(): array
    {
        try {
            return $this->db->query(
                "SELECT id, site_code, site_name FROM site_profiles WHERE status IN ('active','under_review') ORDER BY site_name"
            )->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** Prefer site_id FK from picker; validate against site_profiles. */
    public function applySiteId(array $d): array
    {
        $siteId = (int)($d['site_id'] ?? 0) ?: null;
        if ($siteId) {
            try {
                $s = $this->db->prepare('SELECT id FROM site_profiles WHERE id=?');
                $s->execute([$siteId]);
                if ($s->fetchColumn()) {
                    $d['site_id'] = $siteId;
                    return $d;
                }
            } catch (\Throwable $e) { error_log("[catch] " . $e->getMessage()); }
        }
        $d['site_id'] = null;
        return $d;
    }

    public function items(int $receivingId): array
    {
        $stmt = $this->db->prepare(
            "SELECT gri.*, p.name AS product_name_full, p.sku,
                    " . \App\Models\Product::AVAILABLE_QTY_SQL . " AS current_stock,
                    pri.quantity_ordered AS pr_qty_ordered, pri.quantity_received AS pr_qty_received
             FROM goods_receiving_items gri
             LEFT JOIN products p ON p.id = gri.product_id
             LEFT JOIN purchase_request_items pri ON pri.id = gri.purchase_request_item_id
             WHERE gri.goods_receiving_id = ? AND COALESCE(gri.status,'active')<>'void' ORDER BY gri.id"
        );
        $stmt->execute([$receivingId]);
        return $stmt->fetchAll();
    }

    public function itemsRaw(int $receivingId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM goods_receiving_items WHERE goods_receiving_id = ? AND COALESCE(status,'active')<>'void' ORDER BY id");
        $stmt->execute([$receivingId]);
        return $stmt->fetchAll();
    }

    public function activeSuppliers(): array
    {
        return $this->db->query("SELECT id, company_name, city FROM suppliers WHERE status = 'active' ORDER BY company_name")->fetchAll();
    }

    public function eligiblePurchaseRequests(): array
    {
        // Purchase requests that are ordered/part_received, not fully_received/cancelled
        return $this->db->query(
            "SELECT pr.id, pr.request_number, pr.supplier_id, s.company_name AS supplier_name, pr.status, pr.total_amount, pr.order_date
             FROM purchase_requests pr
             LEFT JOIN suppliers s ON s.id = pr.supplier_id
             WHERE pr.status IN ('draft','ordered','part_received')
             ORDER BY pr.order_date DESC LIMIT 100"
        )->fetchAll();
    }

    public function purchaseRequestItemsForReceiving(int $prId): array
    {
        $stmt = $this->db->prepare(
            "SELECT pri.*, p.name AS product_name_full, p.sku,
                    " . \App\Models\Product::AVAILABLE_QTY_SQL . " AS current_stock
             FROM purchase_request_items pri
             LEFT JOIN products p ON p.id = pri.product_id
             WHERE pri.purchase_request_id = ? AND COALESCE(pri.status,'active')<>'void' ORDER BY pri.id"
        );
        $stmt->execute([$prId]);
        return $stmt->fetchAll();
    }

    public function create(array $d, array $items, int $createdBy): int
    {
        $d = $this->applySiteId($d);
        $receivingNumber = $this->nextReceivingNumber();

        $stmt = $this->db->prepare(
            "INSERT INTO goods_receivings
                (receiving_number, purchase_request_id, supplier_id, received_date, received_by, supplier_invoice_reference, status, discrepancy_notes, notes, created_by, site_id)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)"
        );
        $stmt->execute([
            $receivingNumber,
            $d['purchase_request_id'],
            $d['supplier_id'],
            $d['received_date'],
            $d['received_by'] ?: null,
            $d['supplier_invoice_reference'] ?: null,
            $d['status'],
            $d['discrepancy_notes'] ?: null,
            $d['notes'] ?: null,
            $createdBy,
            $d['site_id'] ?: null,
        ]);
        $receivingId = (int)$this->db->lastInsertId();

        $itemStmt = $this->db->prepare(
            "INSERT INTO goods_receiving_items
                (goods_receiving_id, purchase_request_item_id, product_id, product_name, batch_number, expiry_date, quantity_ordered, quantity_received, quantity_accepted, quantity_rejected, rejection_reason, storage_location, notes)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        foreach ($items as $it) {
            $itemStmt->execute([
                $receivingId,
                $it['purchase_request_item_id'] ?? null,
                $it['product_id'] ?: null,
                $it['product_name'],
                $it['batch_number'],
                $it['expiry_date'],
                $it['quantity_ordered'],
                $it['quantity_received'],
                $it['quantity_accepted'],
                $it['quantity_rejected'],
                $it['rejection_reason'] ?? null,
                $it['storage_location'] ?? null,
                $it['notes'] ?? null,
            ]);
        }

        // If status accepted/inspected, create stock_batches and update PR
        if (in_array($d['status'], ['accepted','inspected'], true)) {
            $this->processStockCreationOnAccept($receivingId, $d, $items, $createdBy);
            $this->updatePurchaseRequestStatus($d['purchase_request_id']);
        }

        return $receivingId;
    }

    public function update(int $id, array $d, array $items, int $updatedBy): void
    {
        $d = $this->applySiteId($d);
        $old = $this->find($id);
        $oldStatus = $old['status'] ?? 'draft';
        $wasAccepted = in_array($oldStatus, ['accepted','inspected'], true);
        $nowAccepted = in_array($d['status'], ['accepted','inspected'], true);

        if ($wasAccepted && !$nowAccepted) {
            // Revert stock creation: remove batches created by this GRN
            $this->revertStockCreation($id, $updatedBy);
        }

        $stmt = $this->db->prepare(
            "UPDATE goods_receivings SET
                purchase_request_id=?, supplier_id=?, received_date=?, received_by=?, supplier_invoice_reference=?, status=?, discrepancy_notes=?, notes=?, site_id=?
             WHERE id=?"
        );
        $stmt->execute([
            $d['purchase_request_id'],
            $d['supplier_id'],
            $d['received_date'],
            $d['received_by'] ?: null,
            $d['supplier_invoice_reference'] ?: null,
            $d['status'],
            $d['discrepancy_notes'] ?: null,
            $d['notes'] ?: null,
            $d['site_id'] ?: null,
            $id,
        ]);

        // Soft-void prior active lines, then INSERT new active rows (no hard DELETE)
        try {
            $this->db->prepare(
                "UPDATE goods_receiving_items SET status='void' WHERE goods_receiving_id=? AND COALESCE(status,'active')<>'void'"
            )->execute([$id]);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Hard delete disabled for goods receiving line items. Soft-void requires status column (migration 179).');
        }
        $itemStmt = $this->db->prepare(
            "INSERT INTO goods_receiving_items
                (goods_receiving_id, purchase_request_item_id, product_id, product_name, batch_number, expiry_date, quantity_ordered, quantity_received, quantity_accepted, quantity_rejected, rejection_reason, storage_location, notes)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        foreach ($items as $it) {
            $itemStmt->execute([
                $id,
                $it['purchase_request_item_id'] ?? null,
                $it['product_id'] ?: null,
                $it['product_name'],
                $it['batch_number'],
                $it['expiry_date'],
                $it['quantity_ordered'],
                $it['quantity_received'],
                $it['quantity_accepted'],
                $it['quantity_rejected'],
                $it['rejection_reason'] ?? null,
                $it['storage_location'] ?? null,
                $it['notes'] ?? null,
            ]);
        }

        if ($nowAccepted && !$wasAccepted) {
            $this->processStockCreationOnAccept($id, $d, $items, $updatedBy);
        } elseif ($nowAccepted && $wasAccepted) {
            // Status stays accepted but items may have changed - re-create batches? For simplicity, we will not double-create, but we should ensure batches reflect new items
            // First revert old batches that were created by this GRN and are not sold? We'll handle by deleting batches that were created by this GRN and recreating
            // For now, we will not auto-recreate on edit while accepted to avoid duplication - controller should block edit when accepted, requiring revert to draft first
            // So we just update PR status
        }

        $this->updatePurchaseRequestStatus($d['purchase_request_id']);
        if (!empty($old['purchase_request_id']) && $old['purchase_request_id'] != $d['purchase_request_id']) {
            $this->updatePurchaseRequestStatus($old['purchase_request_id']);
        }
    }

    /**
     * Create batches + receipt movements for every accepted line.
     * Fail-closed: any line error throws (never silent continue).
     */
    private function processStockCreationOnAccept(int $receivingId, array $d, array $items, int $createdBy): void
    {
        $stmt = $this->db->prepare('SELECT receiving_number FROM goods_receivings WHERE id = ?');
        $stmt->execute([$receivingId]);
        $receivingNumber = (string)$stmt->fetchColumn();
        if ($receivingNumber === '') {
            throw new \RuntimeException('GRN number missing for stock creation.');
        }

        $stockBatchModel = new \App\Models\StockBatch();
        $itemRows = $this->items($receivingId);
        if (!empty($itemRows)) {
            $items = $itemRows;
        }
        if ($items === []) {
            throw new \RuntimeException('No GRN lines available for stock creation.');
        }

        $grnSiteId = (int)($d['site_id'] ?? 0) ?: null;
        if (!$grnSiteId) {
            $sid = $this->db->prepare('SELECT site_id FROM goods_receivings WHERE id=?');
            $sid->execute([$receivingId]);
            $grnSiteId = (int)$sid->fetchColumn() ?: null;
        }
        $grnSiteName = null;
        if ($grnSiteId) {
            $s = $this->db->prepare('SELECT site_name FROM site_profiles WHERE id=?');
            $s->execute([$grnSiteId]);
            $grnSiteName = $s->fetchColumn() ?: null;
        }

        $caseId = null;
        $soIdFromPr = null;
        try {
            $prId = (int)($d['purchase_request_id'] ?? 0);
            if ($prId > 0) {
                $ps = $this->db->prepare('SELECT sales_order_id, trade_case_id FROM purchase_requests WHERE id = ?');
                $ps->execute([$prId]);
                $prRow = $ps->fetch(\PDO::FETCH_ASSOC) ?: [];
                $soIdFromPr = !empty($prRow['sales_order_id']) ? (int)$prRow['sales_order_id'] : null;
                $caseId = !empty($prRow['trade_case_id']) ? (int)$prRow['trade_case_id'] : null;
                if (!$caseId && $soIdFromPr) {
                    $caseId = \App\Services\TradeCaseLinker::ensureForSalesOrder($soIdFromPr, $createdBy);
                }
            }
            if (!$caseId) {
                $gs = $this->db->prepare('SELECT trade_case_id FROM goods_receivings WHERE id = ?');
                $gs->execute([$receivingId]);
                $caseId = (int)($gs->fetchColumn() ?: 0) ?: null;
            }
        } catch (\Throwable $e) {
            $caseId = null;
            $soIdFromPr = null;
        }

        $createdBatchIds = [];
        $acceptedLineCount = 0;

        foreach ($items as $idx => $it) {
            $lineNo = $idx + 1;
            $qtyAccepted = (float)($it['quantity_accepted'] ?? 0);
            $qtyReceived = (float)($it['quantity_received'] ?? 0);
            $qtyRejected = (float)($it['quantity_rejected'] ?? 0);

            // Fully rejected lines create no available batch here (quarantine path is separate).
            if ($qtyAccepted <= 0 && $qtyReceived <= 0) {
                continue;
            }
            if ($qtyAccepted <= 0 && $qtyRejected > 0 && $qtyReceived <= $qtyRejected) {
                continue;
            }
            if ($qtyAccepted <= 0) {
                $qtyAccepted = $qtyReceived;
            }
            if ($qtyAccepted <= 0) {
                continue;
            }

            $acceptedLineCount++;
            if (empty($it['product_id'])) {
                throw new \RuntimeException("Line {$lineNo}: product is required before stock creation.");
            }
            if (empty($it['batch_number']) || empty($it['expiry_date'])) {
                throw new \RuntimeException("Line {$lineNo}: batch number and expiry are required before stock creation.");
            }

            $grnItemId = (int)($it['id'] ?? 0);
            $inferredSiteId = $grnSiteId ?: $this->inferSiteIdFromLocation($it['storage_location'] ?? '');

            $batchData = [
                'product_id' => $it['product_id'],
                'batch_number' => $it['batch_number'],
                'expiry_date' => $it['expiry_date'],
                'supplier_id' => $d['supplier_id'],
                'purchase_order_id' => null,
                'delivery_id' => null,
                'goods_receiving_id' => $receivingId,
                'goods_receiving_item_id' => $grnItemId ?: null,
                'purchase_date' => $d['received_date'],
                'site_id' => $inferredSiteId,
                'storage_location' => $it['storage_location'] ?? null,
                'quantity_received' => $qtyAccepted,
                'status' => 'available',
                'status_reason' => null,
                'linked_purchase_invoice' => $d['supplier_invoice_reference'] ?? null,
                'sales_order_id' => $soIdFromPr,
                'trade_case_id' => $caseId,
                'notes' => "Created via Goods Receiving {$receivingNumber} for PR ID {$d['purchase_request_id']}. " . ($it['notes'] ?? ''),
            ];

            try {
                $batchId = $stockBatchModel->create($batchData, $createdBy);
                $createdBatchIds[] = $batchId;
                if ($caseId || $soIdFromPr) {
                    try {
                        (new \App\Models\TradeCase())->stampDocument('stock_batches', (int)$batchId, $caseId, $soIdFromPr);
                    } catch (\Throwable $e) {
                    }
                }
            } catch (\Throwable $e) {
                throw new \RuntimeException("Line {$lineNo} (batch {$it['batch_number']}): " . $e->getMessage(), 0, $e);
            }
        }

        if ($acceptedLineCount === 0) {
            throw new \RuntimeException('No accepted quantities to create stock for.');
        }
        if (count($createdBatchIds) !== $acceptedLineCount) {
            throw new \RuntimeException('Batch creation count does not match accepted GRN lines.');
        }

        // Evidence: every created batch must have a receipt movement and matching qty.
        foreach ($createdBatchIds as $batchId) {
            $chk = $this->db->prepare(
                "SELECT b.quantity_available, b.quantity_received,
                        COALESCE(SUM(CASE WHEN m.status='active' AND m.movement_type='receipt' THEN m.quantity_change ELSE 0 END),0) AS receipt_sum
                 FROM stock_batches b
                 LEFT JOIN stock_batch_movements m ON m.batch_id = b.id
                 WHERE b.id = ?
                 GROUP BY b.id, b.quantity_available, b.quantity_received"
            );
            $chk->execute([$batchId]);
            $ev = $chk->fetch(\PDO::FETCH_ASSOC);
            if (!$ev || (float)$ev['receipt_sum'] <= 0) {
                throw new \RuntimeException("Batch #{$batchId}: missing receipt movement after GRN accept.");
            }
            if (abs((float)$ev['quantity_available'] - (float)$ev['receipt_sum']) > 0.009) {
                throw new \RuntimeException("Batch #{$batchId}: quantity snapshot does not match receipt ledger.");
            }
        }
    }

    /**
     * Soft-void a GRN with stock compensation. Fail-closed inside one transaction.
     * Unused linked batches (goods_receiving_id) are soft-voided; moved/non-voidable stock blocks the void.
     * Legacy notes-only batches (no goods_receiving_id) also block — manual review required; never auto-voided.
     *
     * @return array{ok:bool,message:string}
     */
    public function voidWithStockCompensation(int $id, string $reason, int $by = 0): array
    {
        $reason = trim($reason);
        if ($reason === '') {
            return ['ok' => false, 'message' => 'A reason is mandatory for Void.'];
        }

        $ownedTx = !$this->db->inTransaction();
        if ($ownedTx) {
            $this->db->beginTransaction();
        }
        try {
            $lock = $this->db->prepare('SELECT * FROM goods_receivings WHERE id = ? FOR UPDATE');
            $lock->execute([$id]);
            $row = $lock->fetch(\PDO::FETCH_ASSOC);
            if (!$row) {
                throw new \RuntimeException('Goods Receiving not found.');
            }
            if (($row['status'] ?? '') === 'void') {
                throw new \RuntimeException('Record is already in status "void".');
            }

            $receivingNumber = (string)($row['receiving_number'] ?? '');
            if ($receivingNumber === '') {
                throw new \RuntimeException('GRN number missing; cannot void safely.');
            }

            $this->assertNoUnlinkedNotesBatches($receivingNumber);
            $this->voidLinkedUnusedBatches(
                $id,
                $receivingNumber,
                "GRN {$receivingNumber} voided: {$reason}"
            );

            $ref = $receivingNumber;
            $result = \App\Services\SoftLifecycle::void(
                'goods_receivings',
                $id,
                $reason,
                'Goods Receiving',
                'goods_receiving',
                $ref
            );
            if (!$result['ok']) {
                throw new \RuntimeException($result['message']);
            }

            if (!empty($row['purchase_request_id'])) {
                $this->updatePurchaseRequestStatus((int)$row['purchase_request_id']);
            }

            if ($ownedTx) {
                $this->db->commit();
            }
            return ['ok' => true, 'message' => "Goods Receiving {$ref} voided. Record retained for audit."];
        } catch (\Throwable $e) {
            if ($ownedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Compensate unused GRN stock by voiding linked batches (never hard-delete).
     * Uses goods_receiving_id only; notes-only orphans block via assertNoUnlinkedNotesBatches.
     */
    private function revertStockCreation(int $receivingId, int $createdBy): void
    {
        $stmt = $this->db->prepare('SELECT receiving_number FROM goods_receivings WHERE id = ?');
        $stmt->execute([$receivingId]);
        $receivingNumber = (string)$stmt->fetchColumn();
        if ($receivingNumber === '') {
            return;
        }

        $this->assertNoUnlinkedNotesBatches($receivingNumber);
        $this->voidLinkedUnusedBatches(
            $receivingId,
            $receivingNumber,
            "GRN {$receivingNumber} acceptance reversed / status reverted"
        );
    }

    /**
     * Block if any non-void batch mentions this GRN number in notes but has no goods_receiving_id.
     * Those legacy rows must be reviewed manually — never auto-voided with the GRN.
     *
     * Uses LIKE to find candidates, then exact-token filtering so GRN-2026-0001 does not
     * match notes that only mention a longer ref such as GRN-2026-00010. Fail-closed:
     * any exact mention without goods_receiving_id blocks void.
     */
    private function assertNoUnlinkedNotesBatches(string $receivingNumber): void
    {
        if ($receivingNumber === '') {
            return;
        }
        // No SQL LIMIT: LIKE can over-match longer GRN refs; filter exact tokens in PHP first.
        $q = $this->db->prepare(
            "SELECT id, batch_number, notes FROM stock_batches
             WHERE status <> 'void'
               AND (goods_receiving_id IS NULL OR goods_receiving_id = 0)
               AND notes LIKE ?
             ORDER BY id ASC"
        );
        $q->execute(['%' . $receivingNumber . '%']);
        $orphans = [];
        foreach ($q->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            if (!$this->notesContainExactReceivingNumber((string)($row['notes'] ?? ''), $receivingNumber)) {
                continue;
            }
            $orphans[] = $row;
            if (count($orphans) >= 5) {
                break;
            }
        }
        if ($orphans === []) {
            return;
        }
        $labels = array_map(
            static fn(array $r): string => '#' . $r['id'] . ' (' . ($r['batch_number'] ?? '?') . ')',
            $orphans
        );
        throw new \RuntimeException(
            'Cannot void this GRN: batch(es) ' . implode(', ', $labels)
            . ' mention this GRN in notes but have no goods_receiving_id. Manual review is required;'
            . ' those old batches will not be voided automatically.'
        );
    }

    /**
     * True when notes contain the exact GRN reference as a token (not a prefix of a longer number).
     * Example: GRN-2026-0001 matches; GRN-2026-00010 alone does not match GRN-2026-0001.
     */
    private function notesContainExactReceivingNumber(string $notes, string $receivingNumber): bool
    {
        if ($notes === '' || $receivingNumber === '') {
            return false;
        }
        return (bool) preg_match(
            '/(^|[^A-Za-z0-9])' . preg_quote($receivingNumber, '/') . '(?![0-9])/',
            $notes
        );
    }

    /**
     * Soft-void all non-void batches linked via goods_receiving_id when unused and available.
     * Fail-closed if any linked batch has moved or is not voidable.
     */
    private function voidLinkedUnusedBatches(int $receivingId, string $receivingNumber, string $voidReason): void
    {
        $q = $this->db->prepare(
            "SELECT id, batch_number, status, quantity_received, quantity_available
             FROM stock_batches
             WHERE goods_receiving_id = ? AND status <> 'void'
             FOR UPDATE"
        );
        $q->execute([$receivingId]);
        $batches = $q->fetchAll(\PDO::FETCH_ASSOC);
        if ($batches === []) {
            return;
        }

        $stockBatchModel = new \App\Models\StockBatch();
        foreach ($batches as $row) {
            $batchId = (int)$row['id'];
            $status = (string)($row['status'] ?? '');
            $received = (float)$row['quantity_received'];
            $available = (float)$row['quantity_available'];

            if ($status !== 'available') {
                throw new \RuntimeException(
                    "Cannot void GRN {$receivingNumber}: linked batch #{$batchId}"
                    . " ({$row['batch_number']}) has status \"{$status}\" and is not voidable with this GRN."
                );
            }
            if (abs($received - $available) >= 0.00001) {
                throw new \RuntimeException(
                    "Cannot void GRN {$receivingNumber}: linked batch #{$batchId}"
                    . " ({$row['batch_number']}) quantity has already moved"
                    . " (received {$received}, available {$available})."
                );
            }

            $res = $stockBatchModel->void($batchId, $voidReason);
            if (!$res['ok']) {
                throw new \RuntimeException(
                    'Unable to void batch #' . $batchId . ' during GRN compensation: ' . $res['message']
                );
            }
        }
    }

    private function inferSiteFromLocation(string $location): ?string
    {
        $loc = strtolower(trim($location));
        if ($loc !== '') {
            try {
                $rows = $this->db->query(
                    "SELECT site_name FROM site_profiles WHERE status IN ('active','under_review') ORDER BY site_name"
                )->fetchAll(\PDO::FETCH_ASSOC);
                foreach ($rows as $row) {
                    $name = trim((string)($row['site_name'] ?? ''));
                    if ($name !== '' && str_contains($loc, strtolower($name))) {
                        return $name;
                    }
                }
            } catch (\Throwable $e) {
            }
        }
        return $this->defaultActiveSiteName();
    }

    private function defaultActiveSiteName(): string
    {
        try {
            $name = $this->db->query(
                "SELECT site_name FROM site_profiles WHERE status IN ('active','under_review') ORDER BY id ASC LIMIT 1"
            )->fetchColumn();
            if ($name) {
                return (string)$name;
            }
        } catch (\Throwable $e) {
        }
        return 'Primary';
    }

    private function inferSiteIdFromLocation(string $location): ?int
    {
        $label = $this->inferSiteFromLocation($location);
        if (!$label) {
            return null;
        }
        try {
            $s = $this->db->prepare(
                "SELECT id FROM site_profiles WHERE LOWER(TRIM(site_name))=LOWER(?) OR LOWER(TRIM(COALESCE(site_code,'')))=LOWER(?) LIMIT 1"
            );
            $s->execute([$label, $label]);
            $id = $s->fetchColumn();
            return $id ? (int)$id : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function updatePurchaseRequestStatus(int $purchaseRequestId): void
    {
        if (!$purchaseRequestId) return;

        // Sum ordered vs received from goods_receivings that are accepted/inspected for this PR
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(gri.quantity_ordered),0) AS total_ordered,
                    COALESCE(SUM(gri.quantity_received),0) AS total_received
             FROM goods_receivings gr
             JOIN goods_receiving_items gri ON gri.goods_receiving_id = gr.id
             WHERE gr.purchase_request_id = ? AND gr.status IN ('accepted','inspected')
               AND COALESCE(gri.status,'active')<>'void'"
        );
        $stmt->execute([$purchaseRequestId]);
        $row = $stmt->fetch();
        $totalReceived = (float)($row['total_received'] ?? 0);

        // Also get PR's own items total ordered for comparison
        $prStmt = $this->db->prepare("SELECT COALESCE(SUM(quantity_ordered),0) FROM purchase_request_items WHERE purchase_request_id = ? AND COALESCE(status,'active')<>'void'");
        $prStmt->execute([$purchaseRequestId]);
        $prTotalOrdered = (float)$prStmt->fetchColumn();

        $currentStatusStmt = $this->db->prepare("SELECT status FROM purchase_requests WHERE id = ?");
        $currentStatusStmt->execute([$purchaseRequestId]);
        $currentStatus = (string)$currentStatusStmt->fetchColumn();

        // Always recalculate every active PR line quantity_received from non-void accepted/inspected GRNs
        // (including fully_received → zero after a compensating void).
        $updateItemsStmt = $this->db->prepare(
            "UPDATE purchase_request_items pri
             SET quantity_received = (
                 SELECT COALESCE(SUM(gri.quantity_received),0)
                 FROM goods_receivings gr
                 JOIN goods_receiving_items gri ON gri.goods_receiving_id = gr.id
                 WHERE gr.purchase_request_id = pri.purchase_request_id
                 AND gri.purchase_request_item_id = pri.id
                 AND gr.status IN ('accepted','inspected')
                 AND COALESCE(gri.status,'active')<>'void'
             )
             WHERE pri.purchase_request_id = ? AND COALESCE(pri.status,'active')<>'void'"
        );
        $updateItemsStmt->execute([$purchaseRequestId]);

        // Leave cancelled PRs cancelled; still refresh line quantities above.
        if ($currentStatus === 'cancelled') {
            return;
        }

        $newStatus = $currentStatus;
        if ($totalReceived == 0) {
            // No remaining receipts — roll back part/fully received to ordered
            if (in_array($currentStatus, ['part_received', 'fully_received'], true)) {
                $newStatus = 'ordered';
            }
        } elseif ($totalReceived > 0 && $totalReceived < $prTotalOrdered) {
            $newStatus = 'part_received';
        } elseif ($totalReceived >= $prTotalOrdered && $prTotalOrdered > 0) {
            $newStatus = 'fully_received';
        }

        if ($newStatus !== $currentStatus) {
            $this->db->prepare("UPDATE purchase_requests SET status = ? WHERE id = ?")->execute([$newStatus, $purchaseRequestId]);
        }
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for goods receiving. Use Void with a mandatory reason.');
    }

    /** @return list<string> */
    public function allowedNextStatuses(string $from, ?array $row = null): array
    {
        return self::TRANSITIONS[$from] ?? [];
    }

    public function isAllowedStatusChange(string $from, string $to, ?array $row = null): bool
    {
        if ($from === $to) {
            return true;
        }
        return in_array($to, $this->allowedNextStatuses($from, $row), true);
    }

    /**
     * Atomic GRN status advance. Stock creation completes before Accepted/Inspected is persisted.
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $ownedTx = !$this->db->inTransaction();
        if ($ownedTx) {
            $this->db->beginTransaction();
        }
        try {
            $lock = $this->db->prepare('SELECT * FROM goods_receivings WHERE id = ? FOR UPDATE');
            $lock->execute([$id]);
            $row = $lock->fetch(\PDO::FETCH_ASSOC);
            if (!$row) {
                throw new \RuntimeException('Goods Receiving not found.');
            }

            $siteId = isset($row['site_id']) ? (int)$row['site_id'] : 0;
            if ($siteId > 0 && \App\Core\Session::has('user_id') && !\App\Helpers\Auth::canAccessSite($siteId)) {
                throw new \RuntimeException('Site access denied for this goods receiving.');
            }

            $from = (string)$row['status'];
            if (in_array($from, ['accepted', 'rejected', 'void'], true)) {
                throw new \RuntimeException("GRN is {$from}; status cannot advance.");
            }
            $allowed = $this->allowedNextStatuses($from, $row);
            if (!in_array($to, $allowed, true)) {
                throw new \RuntimeException("Cannot move from {$from} to {$to}.");
            }

            $items = $this->itemsRaw($id);
            if (in_array($to, ['inspected', 'accepted'], true)) {
                if (empty($items)) {
                    throw new \RuntimeException('At least one line item is required before accepting stock.');
                }
                foreach ($items as $idx => $it) {
                    $qtyAccepted = (float)($it['quantity_accepted'] ?? 0);
                    $qtyReceived = (float)($it['quantity_received'] ?? 0);
                    $qtyRejected = (float)($it['quantity_rejected'] ?? 0);
                    $needsStock = $qtyAccepted > 0 || ($qtyReceived > 0 && $qtyReceived > $qtyRejected);
                    if ($needsStock && (empty($it['batch_number']) || empty($it['expiry_date']))) {
                        throw new \RuntimeException('Row ' . ($idx + 1) . ': batch number and expiry are required before stock creation.');
                    }
                    if ($qtyAccepted <= 0 && $qtyReceived <= 0) {
                        throw new \RuntimeException('Row ' . ($idx + 1) . ': quantity accepted/received must be > 0 for stock lines.');
                    }
                }
            }

            $wasStock = in_array($from, ['accepted', 'inspected'], true);
            $nowStock = in_array($to, ['accepted', 'inspected'], true);

            $approvalId = null;
            if ($to === 'accepted') {
                if (empty($extra['bound_esign']) || !is_array($extra['bound_esign'])) {
                    throw new \RuntimeException('GRN acceptance requires a bound electronic signature.');
                }
                $livePayload = self::acceptCanonicalPayload($id, $row, $items);
                $fin = \App\Services\EsignService::finalizeDeferred($extra['bound_esign'], $livePayload);
                if (empty($fin['ok'])) {
                    throw new \RuntimeException(implode(' ', array_values($fin['errors'] ?? ['Signature bind failed.'])));
                }
                $approvalId = (int)($fin['approval_id'] ?? 0);
            }

            // Stock evidence before status — never show Accepted without batches.
            if ($nowStock && !$wasStock) {
                $d = array_merge($row, ['status' => $to]);
                $this->processStockCreationOnAccept($id, $d, $items, $by);
            }

            $sets = ['status=?'];
            $params = [$to];
            try {
                $col = $this->db->query(
                    "SELECT COUNT(*) FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'goods_receivings' AND COLUMN_NAME = 'status_changed_at'"
                )->fetchColumn();
                if ((int)$col > 0) {
                    $sets[] = 'status_changed_at=NOW()';
                }
            } catch (\Throwable $e) { error_log("[catch] " . $e->getMessage()); }
            $params[] = $id;
            $this->db->prepare('UPDATE goods_receivings SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

            if (!empty($row['purchase_request_id'])) {
                $this->updatePurchaseRequestStatus((int)$row['purchase_request_id']);
            }

            \App\Services\AuditService::record('STATUS', 'Goods Receiving', "GRN #{$id} {$from} → {$to}", [
                'record_id' => $id,
                'record_type' => 'goods_receiving',
                'old_values' => ['status' => $from],
                'new_values' => ['status' => $to, 'approval_id' => $approvalId],
                'severity' => $nowStock ? 'warning' : 'info',
            ]);

            if ($ownedTx) {
                $this->db->commit();
            }

            return [
                'ok' => true,
                'message' => 'Status advanced from ' . $from . ' to ' . $to . '.',
                'from' => $from,
                'to' => $to,
                'approval_id' => $approvalId,
            ];
        } catch (\Throwable $e) {
            if ($ownedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return [
                'ok' => false,
                'message' => $e->getMessage(),
                'from' => isset($from) ? $from : null,
                'to' => $to,
                'approval_id' => null,
            ];
        }
    }

    public static function acceptCanonicalPayload(int $id, array $row, array $items): array
    {
        return [
            'grn_id' => $id,
            'receiving_number' => $row['receiving_number'] ?? null,
            'supplier_id' => $row['supplier_id'] ?? null,
            'site_id' => $row['site_id'] ?? null,
            'status_from' => $row['status'] ?? null,
            'status_to' => 'accepted',
            'items' => $items,
        ];
    }

    private function nextReceivingNumber(): string
    {
        $year = date('Y');
        $stmt = $this->db->prepare("SELECT receiving_number FROM goods_receivings WHERE receiving_number LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute(["GRN-{$year}-%"]);
        $last = $stmt->fetchColumn();
        if ($last && preg_match('/GRN-\d{4}-(\d+)/', $last, $m)) {
            $next = (int)$m[1] + 1;
        } else {
            $cnt = (int)$this->db->query("SELECT COUNT(*) FROM goods_receivings")->fetchColumn();
            $next = $cnt + 1;
        }
        return sprintf('GRN-%s-%04d', $year, $next);
    }

    public function kpis(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('site_id');
        $run = function (string $extra) use ($scope): int {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM goods_receivings WHERE {$extra} AND {$scope['sql']}");
            $stmt->execute($scope['params']);
            return (int)$stmt->fetchColumn();
        };
        return [
            'total'      => $run('1=1'),
            'draft'      => $run("status = 'draft'"),
            'accepted'   => $run("status = 'accepted'"),
            'inspected'  => $run("status = 'inspected'"),
            'quarantined'=> $run("status = 'quarantined'"),
        ];
    }
}
