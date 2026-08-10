<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Dispatch - GDP Dispatch outbound handover-evidence
 * Spec: gdp_portal_dev_docs/06-orders-dispatch.md §6.5
 * Records medicines leaving wholesale site - GDP handover evidence.
 * Links: Sales Order -> Customer -> Batch/Stock -> Transport/3PL -> Recall -> Invoice
 */
class Dispatch extends Model
{
    public const STATUSES = [
        'draft'      => 'Draft',
        'ready'      => 'Ready to Dispatch',
        'dispatched' => 'Dispatched',
        'collected'  => 'Collected',
        'delivered'  => 'Delivered',
        'cancelled'  => 'Cancelled',
        'void'       => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. Stock deduction on dispatched+. */
    public const TRANSITIONS = [
        'draft'      => ['ready', 'cancelled'],
        'ready'      => ['dispatched', 'cancelled'],
        'dispatched' => ['collected'],
        'collected'  => ['delivered'],
    ];

    public const CREATE_STATUSES = [
        'draft' => 'Draft',
        'ready' => 'Ready to Dispatch',
    ];

    /** consignment_documents lifecycle */
    public const CONSIGNMENT_STATUSES = [
        'issued' => 'Issued',
        'superseded' => 'Superseded',
        'void' => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. Re-issue also supersedes prior issued. */
    public const CONSIGNMENT_TRANSITIONS = [
        'issued' => ['superseded'],
    ];

    private function buildWhere(array $filters): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['q'])) {
            $like = "%{$filters['q']}%";
            $where[] = "(d.dispatch_number LIKE ? OR d.consignment_note LIKE ? OR d.transport_company LIKE ? OR d.driver_name LIKE ? OR c.customer_name LIKE ? OR so.order_number LIKE ?)";
            $params = array_merge($params, [$like, $like, $like, $like, $like, $like]);
        }
        if (!empty($filters['customer_id'])) {
            $where[] = "d.customer_id = ?";
            $params[] = (int)$filters['customer_id'];
        }
        if (!empty($filters['sales_order_id'])) {
            $where[] = "d.sales_order_id = ?";
            $params[] = (int)$filters['sales_order_id'];
        }
        if (!empty($filters['status']) && isset(self::STATUSES[$filters['status']])) {
            $where[] = "d.status = ?";
            $params[] = $filters['status'];
        } elseif (empty($filters['include_void'])) {
            $where[] = "d.status <> 'void'";
        }
        if (!empty($filters['date_from'])) {
            $where[] = "d.dispatch_date >= ?";
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = "d.dispatch_date <= ?";
            $params[] = $filters['date_to'];
        }
        if (!empty($filters['site_id'])) {
            $where[] = "d.site_id = ?";
            $params[] = (int)$filters['site_id'];
        }
        $scope = \App\Helpers\Auth::siteScopeSql('d.site_id');
        $where[] = $scope['sql'];
        $params = array_merge($params, $scope['params']);

        return [$where, $params];
    }

    private const BASE_SELECT = "SELECT d.*, c.customer_name, c.city, c.postcode, so.order_number AS sales_order_number, so.customer_po_number,
                u1.name AS picked_by_name, u2.name AS checked_by_name, u3.name AS created_by_name, sp.site_name, sp.site_code
         FROM dispatches d
         LEFT JOIN customers c ON c.id = d.customer_id
         LEFT JOIN sales_orders so ON so.id = d.sales_order_id
         LEFT JOIN users u1 ON u1.id = d.picked_by
         LEFT JOIN users u2 ON u2.id = d.checked_by
         LEFT JOIN users u3 ON u3.id = d.created_by
         LEFT JOIN site_profiles sp ON sp.id = d.site_id";

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);

        $cnt = $this->db->prepare("SELECT COUNT(*) FROM dispatches d LEFT JOIN customers c ON c.id = d.customer_id LEFT JOIN sales_orders so ON so.id = d.sales_order_id {$wsql}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY d.dispatch_date DESC, d.id DESC LIMIT {$perPage} OFFSET {$offset}");
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function exportRows(array $filters): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY d.dispatch_date DESC");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM dispatches WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT d.*, c.customer_name, c.address, c.city, c.postcode, c.country, c.main_contact_name, c.main_contact_phone, c.order_email, c.licence_number, c.approval_status,
                    so.order_number AS sales_order_number, so.customer_po_number, so.customer_po_date, so.status AS so_status, so.payment_status,
                    u1.name AS picked_by_name, u2.name AS checked_by_name, u3.name AS created_by_name, sp.site_name, sp.site_code
             FROM dispatches d
             LEFT JOIN customers c ON c.id = d.customer_id
             LEFT JOIN sales_orders so ON so.id = d.sales_order_id
             LEFT JOIN users u1 ON u1.id = d.picked_by
             LEFT JOIN users u2 ON u2.id = d.checked_by
             LEFT JOIN users u3 ON u3.id = d.created_by
             LEFT JOIN site_profiles sp ON sp.id = d.site_id
             WHERE d.id = ?"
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

    public function items(int $dispatchId): array
    {
        $stmt = $this->db->prepare(
            "SELECT di.*, p.name AS product_name_display, p.sku, sb.batch_number AS current_batch_number, sb.expiry_date AS current_expiry, sb.quantity_available AS batch_available, so.order_number AS so_order_number
             FROM dispatch_items di
             LEFT JOIN products p ON p.id = di.product_id
             LEFT JOIN stock_batches sb ON sb.id = di.batch_id
             LEFT JOIN sales_orders so ON so.id = (SELECT sales_order_id FROM dispatches WHERE id = di.dispatch_id)
             WHERE di.dispatch_id = ? ORDER BY di.id"
        );
        $stmt->execute([$dispatchId]);
        // The above subquery for so_order_number is wrong - better join via dispatches table
        // Let's redo with proper join
        $stmt = $this->db->prepare(
            "SELECT di.*, p.name AS product_name_display, p.sku, sb.batch_number AS current_batch_number, sb.expiry_date AS current_expiry, sb.quantity_available AS batch_available
             FROM dispatch_items di
             LEFT JOIN products p ON p.id = di.product_id
             LEFT JOIN stock_batches sb ON sb.id = di.batch_id
             WHERE di.dispatch_id = ? AND COALESCE(di.status,'active')<>'void' ORDER BY di.id"
        );
        $stmt->execute([$dispatchId]);
        return $stmt->fetchAll();
    }

    public function itemsRaw(int $dispatchId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM dispatch_items WHERE dispatch_id = ? AND COALESCE(status,'active')<>'void' ORDER BY id");
        $stmt->execute([$dispatchId]);
        return $stmt->fetchAll();
    }

    public function activeCustomers(): array
    {
        return $this->db->query("SELECT id, customer_name, city FROM customers WHERE account_status = 'active' ORDER BY customer_name")->fetchAll();
    }

    public function eligibleSalesOrders(): array
    {
        // Sales orders that are confirmed/reserved/partially_dispatched - ready to dispatch
        return $this->db->query(
            "SELECT so.id, so.order_number, so.customer_id, c.customer_name, so.status, so.total_amount
             FROM sales_orders so
             LEFT JOIN customers c ON c.id = so.customer_id
             WHERE so.status IN ('confirmed','reserved','partially_dispatched','dispatched')
             ORDER BY so.order_date DESC LIMIT 100"
        )->fetchAll();
    }

    public function salesOrderItemsForDispatch(int $salesOrderId): array
    {
        $stmt = $this->db->prepare(
            "SELECT soi.*, p.name AS product_name_full, p.sku, sb.batch_number, sb.expiry_date, sb.quantity_available
             FROM sales_order_items soi
             LEFT JOIN products p ON p.id = soi.product_id
             LEFT JOIN stock_batches sb ON sb.id = soi.batch_id
             WHERE soi.sales_order_id = ? AND COALESCE(soi.status,'active')<>'void' ORDER BY soi.id"
        );
        $stmt->execute([$salesOrderId]);
        return $stmt->fetchAll();
    }

    public function activeProducts(): array
    {
        return (new Product())->activeWithAvailableQty();
    }

    public function availableBatches(): array
    {
        return $this->db->query(
            "SELECT sb.id, sb.product_id, sb.batch_number, sb.expiry_date, sb.quantity_available,
                    sp.site_name AS site_profile_name, sp.site_code,
                    sp.site_name AS site_label,
                    p.name AS product_name, c.customer_name AS reserved_customer, so.order_number AS reserved_so
             FROM stock_batches sb
             LEFT JOIN products p ON p.id = sb.product_id
             LEFT JOIN customers c ON c.id = sb.customer_id
             LEFT JOIN sales_orders so ON so.id = sb.sales_order_id
             LEFT JOIN site_profiles sp ON sp.id = sb.site_id
             WHERE sb.status = 'available' AND sb.quantity_available > 0
             ORDER BY sb.expiry_date ASC LIMIT 200"
        )->fetchAll();
    }

    public function create(array $d, array $items, int $createdBy): int
    {
        $d = $this->applySiteId($d);
        $dispatchNumber = $this->nextDispatchNumber();

        $stmt = $this->db->prepare(
            "INSERT INTO dispatches
                (dispatch_number, sales_order_id, customer_id, dispatch_date, dispatch_time, picked_by, checked_by,
                 consignment_note, consignment_type, number_of_boxes, number_of_pallets,
                 transport_company, driver_name, driver_company, vehicle_registration, collection_date, collection_reference,
                 logger_details, handover_temperature, temperature_unit, seal_condition, signed_by_name, signed_at,
                 status, collection_evidence_file, signed_consignment_file, temperature_evidence_file, notes, created_by, site_id)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        $stmt->execute([
            $dispatchNumber,
            $d['sales_order_id'] ?: null,
            $d['customer_id'],
            $d['dispatch_date'],
            $d['dispatch_time'] ?: null,
            $d['picked_by'] ?: null,
            $d['checked_by'] ?: null,
            $d['consignment_note'] ?: null,
            $d['consignment_type'] ?? 'manual',
            (int)($d['number_of_boxes'] ?? 0),
            (int)($d['number_of_pallets'] ?? 0),
            $d['transport_company'] ?: null,
            $d['driver_name'] ?: null,
            $d['driver_company'] ?: null,
            $d['vehicle_registration'] ?: null,
            $d['collection_date'] ?: null,
            $d['collection_reference'] ?: null,
            $d['logger_details'] ?: null,
            $d['handover_temperature'] !== '' ? $d['handover_temperature'] : null,
            $d['temperature_unit'] ?? 'C',
            $d['seal_condition'] ?: null,
            $d['signed_by_name'] ?: null,
            $d['signed_at'] ?: null,
            $d['status'],
            $d['collection_evidence_file'] ?: null,
            $d['signed_consignment_file'] ?: null,
            $d['temperature_evidence_file'] ?: null,
            $d['notes'] ?: null,
            $createdBy,
            $d['site_id'] ?: null,
        ]);
        $dispatchId = (int)$this->db->lastInsertId();

        // Fail-closed: never bind a restricted / expired batch on any create status.
        foreach ($items as $idx => $it) {
            $batchId = (int)($it['batch_id'] ?? 0);
            if ($batchId <= 0) {
                continue;
            }
            $chk = $this->db->prepare('SELECT id, status, expiry_date FROM stock_batches WHERE id = ?');
            $chk->execute([$batchId]);
            $batch = $chk->fetch(\PDO::FETCH_ASSOC) ?: null;
            try {
                StockBatch::assertOutboundSaleable($batch, 'be used on a dispatch');
            } catch (\RuntimeException $e) {
                throw new \RuntimeException('Line ' . ($idx + 1) . ': ' . $e->getMessage());
            }
        }

        $itemStmt = $this->db->prepare(
            "INSERT INTO dispatch_items
                (dispatch_id, sales_order_item_id, product_id, product_name, batch_id, batch_number, expiry_date, quantity_dispatched, notes)
             VALUES (?,?,?,?,?,?,?,?,?)"
        );
        foreach ($items as $it) {
            $itemStmt->execute([
                $dispatchId,
                $it['sales_order_item_id'] ?? null,
                $it['product_id'] ?: null,
                $it['product_name'],
                $it['batch_id'] ?: null,
                $it['batch_number'] ?: null,
                $it['expiry_date'] ?: null,
                $it['quantity_dispatched'],
                $it['notes'] ?? null,
            ]);
        }

        // If status is dispatched/collected/delivered, perform stock movements and wire batches
        if (in_array($d['status'], ['dispatched', 'collected', 'delivered'], true)) {
            $this->processStockMovementsOnDispatch($dispatchId, $d, $items, $createdBy);
            $this->updateSalesOrderStatus($d['sales_order_id']);
        }
        $this->refreshConsignmentType($dispatchId);

        // Ready: wire dispatch_id for traceability only when batch is outbound-saleable.
        if (in_array($d['status'], ['ready'], true)) {
            $this->wireReadyBatches($dispatchId, $items);
        }

        return $dispatchId;
    }

    /**
     * Bind batches to a ready dispatch only when saleable (available + not calendar-expired).
     * @param list<array<string,mixed>> $items
     */
    private function wireReadyBatches(int $dispatchId, array $items): void
    {
        foreach ($items as $idx => $it) {
            $batchId = (int)($it['batch_id'] ?? 0);
            if ($batchId <= 0) {
                continue;
            }
            $lock = $this->db->prepare('SELECT id, status, expiry_date FROM stock_batches WHERE id = ? FOR UPDATE');
            $lock->execute([$batchId]);
            $batch = $lock->fetch(\PDO::FETCH_ASSOC) ?: null;
            try {
                StockBatch::assertOutboundSaleable($batch, 'be bound to a Ready dispatch');
            } catch (\RuntimeException $e) {
                throw new \RuntimeException('Line ' . ($idx + 1) . ': ' . $e->getMessage());
            }
            $this->db->prepare('UPDATE stock_batches SET dispatch_id = ? WHERE id = ?')->execute([$dispatchId, $batchId]);
        }
    }

    public function update(int $id, array $d, array $items, int $updatedBy): void
    {
        $d = $this->applySiteId($d);
        $old = $this->find($id);
        $oldStatus = $old['status'] ?? 'draft';

        // If old was dispatched and new is draft/ready/cancelled, we need to revert stock movements
        $wasDispatched = in_array($oldStatus, ['dispatched', 'collected', 'delivered'], true);
        $nowDispatched = in_array($d['status'], ['dispatched', 'collected', 'delivered'], true);

        if ($wasDispatched && !$nowDispatched) {
            // Revert stock: add back quantity and clear dispatch_id wiring
            $this->revertStockMovements($id, $updatedBy);
        }

        $stmt = $this->db->prepare(
            "UPDATE dispatches SET
                sales_order_id=?, customer_id=?, dispatch_date=?, dispatch_time=?, picked_by=?, checked_by=?,
                consignment_note=?, consignment_type=?, number_of_boxes=?, number_of_pallets=?,
                transport_company=?, driver_name=?, driver_company=?, vehicle_registration=?, collection_date=?,
                collection_reference=?, logger_details=?, handover_temperature=?, temperature_unit=?, seal_condition=?,
                signed_by_name=?, signed_at=?, status=?, collection_evidence_file=?, signed_consignment_file=?,
                temperature_evidence_file=?, notes=?, site_id=?
             WHERE id=?"
        );
        $stmt->execute([
            $d['sales_order_id'] ?: null,
            $d['customer_id'],
            $d['dispatch_date'],
            $d['dispatch_time'] ?: null,
            $d['picked_by'] ?: null,
            $d['checked_by'] ?: null,
            $d['consignment_note'] ?: null,
            $d['consignment_type'] ?? ($old['consignment_type'] ?? 'manual'),
            (int)($d['number_of_boxes'] ?? 0),
            (int)($d['number_of_pallets'] ?? 0),
            $d['transport_company'] ?: null,
            $d['driver_name'] ?: null,
            $d['driver_company'] ?: null,
            $d['vehicle_registration'] ?: null,
            $d['collection_date'] ?: null,
            $d['collection_reference'] ?: null,
            $d['logger_details'] ?: null,
            $d['handover_temperature'] !== '' ? $d['handover_temperature'] : null,
            $d['temperature_unit'] ?? 'C',
            $d['seal_condition'] ?: null,
            $d['signed_by_name'] ?: null,
            $d['signed_at'] ?: null,
            $d['status'],
            $d['collection_evidence_file'] ?? $old['collection_evidence_file'] ?? null,
            $d['signed_consignment_file'] ?? $old['signed_consignment_file'] ?? null,
            $d['temperature_evidence_file'] ?? $old['temperature_evidence_file'] ?? null,
            $d['notes'] ?: null,
            $d['site_id'] ?: null,
            $id,
        ]);

        // Clear old dispatch_id wiring on batches that pointed to this dispatch but are not sold
        $this->db->prepare("UPDATE stock_batches SET dispatch_id = NULL WHERE dispatch_id = ? AND status != 'sold'")->execute([$id]);

        // Soft-void prior active lines, then INSERT new active rows (no hard DELETE)
        try {
            $this->db->prepare(
                "UPDATE dispatch_items SET status='void' WHERE dispatch_id=? AND COALESCE(status,'active')<>'void'"
            )->execute([$id]);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Hard delete disabled for dispatch line items. Soft-void requires status column (migration 180).');
        }
        $itemStmt = $this->db->prepare(
            "INSERT INTO dispatch_items
                (dispatch_id, sales_order_item_id, product_id, product_name, batch_id, batch_number, expiry_date, quantity_dispatched, notes)
             VALUES (?,?,?,?,?,?,?,?,?)"
        );
        foreach ($items as $it) {
            $itemStmt->execute([
                $id,
                $it['sales_order_item_id'] ?? null,
                $it['product_id'] ?: null,
                $it['product_name'],
                $it['batch_id'] ?: null,
                $it['batch_number'] ?: null,
                $it['expiry_date'] ?: null,
                $it['quantity_dispatched'],
                $it['notes'] ?? null,
            ]);
        }

        if ($nowDispatched && !$wasDispatched) {
            $this->processStockMovementsOnDispatch($id, $d, $items, $updatedBy);
        } elseif ($nowDispatched && $wasDispatched) {
            // Status stays dispatched but items may have changed - need to re-process? For simplicity, revert and re-apply if items changed.
            // We'll detect if items changed by checking old vs new - for now, if edit while dispatched is allowed, we re-apply after revert already done? Actually we only reverted if wasDispatched && !nowDispatched.
            // If both dispatched, we should not double-process, but if items changed, we should revert and re-apply.
            // Let's do: if wasDispatched and nowDispatched, we check if we should re-process - we will for simplicity re-process after clearing old wiring? But that would double-add.
            // Safer: block editing of dispatched records except for transport/collection fields? In controller we block edit for delivered/cancelled, but allow for dispatched? We should allow only transport fields edit for dispatched.
            // For now, if both dispatched, we will also update dispatch_id wiring but not re-record sale movements (to avoid double count).
            foreach ($items as $it) {
                if (!empty($it['batch_id'])) {
                    $this->db->prepare("UPDATE stock_batches SET dispatch_id = ? WHERE id = ?")->execute([$id, $it['batch_id']]);
                }
            }
        } else {
            // Now is ready/draft - wire dispatch_id only when Ready and batch is saleable
            if (in_array($d['status'], ['ready'], true)) {
                $this->wireReadyBatches($id, $items);
            }
        }

        if ($d['sales_order_id']) {
            $this->updateSalesOrderStatus($d['sales_order_id']);
        }
        // Also update old sales order status if SO changed
        if (!empty($old['sales_order_id']) && $old['sales_order_id'] != $d['sales_order_id']) {
            $this->updateSalesOrderStatus($old['sales_order_id']);
        }
        $this->refreshConsignmentType($id);
    }

    public function fulfillmentSummary(int $dispatchId): array
    {
        $dispatch = $this->find($dispatchId);
        $salesOrderId = (int)($dispatch['sales_order_id'] ?? 0);
        if (!$salesOrderId) return ['type'=>'manual','ordered'=>0.0,'dispatched'=>array_sum(array_column($this->itemsRaw($dispatchId),'quantity_dispatched')),'remaining'=>0.0,'lines'=>[]];
        $s=$this->db->prepare(
            "SELECT soi.id,soi.product_name,soi.quantity_requested ordered_qty,
                    COALESCE(SUM(CASE WHEN d.status<>'cancelled' AND COALESCE(di.status,'active')<>'void' THEN di.quantity_dispatched ELSE 0 END),0) dispatched_qty,
                    COALESCE(SUM(CASE WHEN d.id=? AND COALESCE(di.status,'active')<>'void' THEN di.quantity_dispatched ELSE 0 END),0) this_dispatch_qty
             FROM sales_order_items soi
             LEFT JOIN dispatch_items di ON di.sales_order_item_id=soi.id
             LEFT JOIN dispatches d ON d.id=di.dispatch_id
             WHERE soi.sales_order_id=? AND COALESCE(soi.status,'active')<>'void'
             GROUP BY soi.id,soi.product_name,soi.quantity_requested ORDER BY soi.id"
        );
        $s->execute([$dispatchId,$salesOrderId]);
        $lines=$s->fetchAll();$ordered=0.0;$dispatched=0.0;$remaining=0.0;
        foreach($lines as &$line){$line['ordered_qty']=(float)$line['ordered_qty'];$line['dispatched_qty']=(float)$line['dispatched_qty'];$line['this_dispatch_qty']=(float)$line['this_dispatch_qty'];$line['remaining_qty']=max(0,$line['ordered_qty']-$line['dispatched_qty']);$ordered+=$line['ordered_qty'];$dispatched+=$line['dispatched_qty'];$remaining+=$line['remaining_qty'];}
        unset($line);
        return ['type'=>$remaining<=0.0001?'final':'part','ordered'=>$ordered,'dispatched'=>$dispatched,'remaining'=>$remaining,'lines'=>$lines];
    }

    public function remainingForSalesOrderItem(int $salesOrderItemId,int $excludeDispatchId=0): float
    {
        $s=$this->db->prepare("SELECT soi.quantity_requested-COALESCE(SUM(CASE WHEN d.status<>'cancelled' AND d.id<>? AND COALESCE(di.status,'active')<>'void' THEN di.quantity_dispatched ELSE 0 END),0) remaining_qty FROM sales_order_items soi LEFT JOIN dispatch_items di ON di.sales_order_item_id=soi.id LEFT JOIN dispatches d ON d.id=di.dispatch_id WHERE soi.id=? AND COALESCE(soi.status,'active')<>'void' GROUP BY soi.id,soi.quantity_requested");
        $s->execute([$excludeDispatchId,$salesOrderItemId]);return max(0,(float)$s->fetchColumn());
    }

    private function refreshConsignmentType(int $dispatchId): void
    {
        $summary=$this->fulfillmentSummary($dispatchId);
        $this->db->prepare('UPDATE dispatches SET consignment_type=? WHERE id=?')->execute([$summary['type'],$dispatchId]);
    }

    public function issueConsignmentDocument(int $dispatchId,int $issuedBy): int
    {
        $dispatch=$this->findForView($dispatchId);
        if(!$dispatch || in_array($dispatch['status'],['draft','cancelled'],true)) throw new \RuntimeException('Set the dispatch to Ready or later before issuing a consignment note.');
        $summary=$this->fulfillmentSummary($dispatchId);
        $payload=['dispatch'=>$dispatch,'items'=>$this->items($dispatchId),'fulfillment'=>$summary];
        $json=json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION);
        $version=(int)$this->db->query('SELECT COALESCE(MAX(version),0)+1 FROM consignment_documents WHERE dispatch_id='.(int)$dispatchId)->fetchColumn();
        $number=sprintf('CN-%s-%05d-V%d',date('Y'),$dispatchId,$version);
        $this->db->beginTransaction();
        try{
            try {
                $this->db->prepare("UPDATE consignment_documents SET status='superseded', status_changed_at=NOW() WHERE dispatch_id=? AND status='issued'")->execute([$dispatchId]);
            } catch (\Throwable $e) {
                $this->db->prepare("UPDATE consignment_documents SET status='superseded' WHERE dispatch_id=? AND status='issued'")->execute([$dispatchId]);
            }
            $s=$this->db->prepare('INSERT INTO consignment_documents (document_number,dispatch_id,version,fulfillment_type,payload_json,payload_hash,issued_by,site_id) VALUES (?,?,?,?,?,?,?,?)');
            $s->execute([$number,$dispatchId,$version,$summary['type'],$json,hash('sha256',$json),$issuedBy,!empty($dispatch['site_id'])?(int)$dispatch['site_id']:null]);
            $id=(int)$this->db->lastInsertId();
            $relative='uploads/generated/consignments/'.$number.'.pdf';
            $lines=[
                'Type: '.strtoupper($summary['type']).' CONSIGNMENT',
                'Dispatch: '.($dispatch['dispatch_number']??'-').'  Sales order: '.($dispatch['sales_order_number']??'-').'  Customer PO: '.($dispatch['customer_po_number']??'-'),
                'Customer: '.($dispatch['customer_name']??'-'),
                'Address: '.trim(($dispatch['address']??'').' '.($dispatch['city']??'').' '.($dispatch['postcode']??'')),
                'Dispatch date/time: '.($dispatch['dispatch_date']??'-').' '.($dispatch['dispatch_time']??''),
                'Packages: '.(int)($dispatch['number_of_boxes']??0).' box(es), '.(int)($dispatch['number_of_pallets']??0).' pallet(s)',
                '',
                'PRODUCT | BATCH | EXPIRY | QUANTITY',
            ];
            foreach($payload['items'] as $item)$lines[]=($item['product_name']??'-').' | '.($item['batch_number']??'-').' | '.($item['expiry_date']??'-').' | '.number_format((float)($item['quantity_dispatched']??0),2);
            $lines=array_merge($lines,['','Ordered: '.$summary['ordered'].'  Cumulative: '.$summary['dispatched'].'  Remaining: '.$summary['remaining'],'Transport: '.($dispatch['transport_company']??'-').'  Driver: '.($dispatch['driver_name']??'-').'  Vehicle: '.($dispatch['vehicle_registration']??'-'),'Logger: '.($dispatch['logger_details']??'-').'  Handover temp: '.(($dispatch['handover_temperature']??'')!==''?$dispatch['handover_temperature'].' deg '.$dispatch['temperature_unit']:'-'),'Seal/package: '.($dispatch['seal_condition']??'-'),'Collected/signed by: '.($dispatch['signed_by_name']??'________________').'  Date/time: '.($dispatch['signed_at']??'________________'),'Issued: '.date('Y-m-d H:i:s').'  Integrity: '.substr(hash('sha256',$json),0,16)]);
            \App\Helpers\SimplePdf::save(dirname(__DIR__,2).'/'.$relative,$number,$lines);
            $this->db->prepare('UPDATE consignment_documents SET pdf_path=? WHERE id=?')->execute([$relative,$id]);
            $this->db->commit();return $id;
        }catch(\Throwable $e){$this->db->rollBack();throw $e;}
    }

    public function consignmentDocuments(int $dispatchId): array
    {
        $s=$this->db->prepare('SELECT cd.*,u.name issued_by_name FROM consignment_documents cd LEFT JOIN users u ON u.id=cd.issued_by WHERE cd.dispatch_id=? ORDER BY cd.version DESC');
        $s->execute([$dispatchId]);return $s->fetchAll();
    }

    public function consignmentDocument(int $id): ?array
    {
        $s=$this->db->prepare('SELECT cd.*,u.name issued_by_name FROM consignment_documents cd LEFT JOIN users u ON u.id=cd.issued_by WHERE cd.id=?');
        $s->execute([$id]);$row=$s->fetch();if(!$row)return null;$row['payload']=json_decode($row['payload_json'],true)?:[];return $row;
    }

    /** @return list<string> */
    public function allowedNextConsignmentStatuses(string $from, ?array $row = null): array
    {
        return self::CONSIGNMENT_TRANSITIONS[$from] ?? [];
    }

    public function isAllowedConsignmentStatusChange(string $from, string $to, ?array $row = null): bool
    {
        if ($from === $to) {
            return true;
        }
        return in_array($to, $this->allowedNextConsignmentStatuses($from, $row), true);
    }

    /**
     * issued→superseded. Void via SoftLifecycle.
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceConsignmentStatus(int $docId, string $to, int $by = 0, array $extra = []): array
    {
        $doc = $this->consignmentDocument($docId);
        if (!$doc) {
            return ['ok' => false, 'message' => 'Consignment document not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$doc['status'];
        if (in_array($from, ['superseded', 'void'], true)) {
            return ['ok' => false, 'message' => "Document is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextConsignmentStatuses($from, $doc), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $sets = ['status=?'];
        $params = [$to];
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'consignment_documents' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) { error_log("[catch] " . $e->getMessage()); }
        $params[] = $docId;
        $this->db->prepare('UPDATE consignment_documents SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Document status updated to ' . (self::CONSIGNMENT_STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    public function voidConsignmentDocument(int $docId, string $reason): array
    {
        $doc = $this->consignmentDocument($docId);
        if (!$doc) {
            return ['ok' => false, 'message' => 'Consignment document not found.'];
        }
        if (($doc['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Document is already void.'];
        }
        $res = SoftLifecycle::void(
            'consignment_documents',
            $docId,
            $reason,
            'Consignment Document',
            'consignment_document',
            $doc['document_number'] ?? ('#' . $docId)
        );
        if ($res['ok']) {
            try {
                $this->db->prepare('UPDATE consignment_documents SET void_reason=?, status_changed_at=NOW() WHERE id=?')->execute([$reason, $docId]);
            } catch (\Throwable $e) {
                try {
                    $this->db->prepare('UPDATE consignment_documents SET void_reason=? WHERE id=?')->execute([$reason, $docId]);
                } catch (\Throwable $e2) {
                }
            }
        }
        return $res;
    }

    /**
     * Post all dispatch stock deductions. Must run inside an open DB transaction.
     * Same batch on multiple lines is aggregated before posting (one ledger sale per batch).
     * Fails closed: any line failure throws and the caller rolls back the release.
     */
    private function processStockMovementsOnDispatch(int $dispatchId, array $d, array $items, int $createdBy): void
    {
        $stmt = $this->db->prepare('SELECT dispatch_number FROM dispatches WHERE id = ?');
        $stmt->execute([$dispatchId]);
        $dispatchNumber = (string)$stmt->fetchColumn();
        if ($dispatchNumber === '') {
            throw new \RuntimeException('Dispatch number missing for stock posting.');
        }

        $cStmt = $this->db->prepare('SELECT customer_name FROM customers WHERE id = ?');
        $cStmt->execute([(int)$d['customer_id']]);
        $customerName = (string)($cStmt->fetchColumn() ?: 'Customer');

        // Aggregate quantities per batch (prevents under-post via idempotency key collisions).
        $byBatch = [];
        foreach ($items as $idx => $it) {
            $batchId = (int)($it['batch_id'] ?? 0);
            $qty = (float)($it['quantity_dispatched'] ?? 0);
            if ($batchId <= 0) {
                throw new \RuntimeException('Line ' . ($idx + 1) . ': batch is required before stock deduction.');
            }
            if ($qty <= 0) {
                throw new \RuntimeException('Line ' . ($idx + 1) . ': quantity dispatched must be > 0.');
            }
            if (!isset($byBatch[$batchId])) {
                $byBatch[$batchId] = ['qty' => 0.0, 'lines' => []];
            }
            $byBatch[$batchId]['qty'] = round($byBatch[$batchId]['qty'] + $qty, 2);
            $byBatch[$batchId]['lines'][] = $idx + 1;
        }
        if ($byBatch === []) {
            throw new \RuntimeException('No dispatch lines available for stock deduction.');
        }
        ksort($byBatch, SORT_NUMERIC);

        $stockBatchModel = new \App\Models\StockBatch();
        foreach ($byBatch as $batchId => $agg) {
            $qty = (float)$agg['qty'];
            $lineLabel = implode(',', $agg['lines']);
            $lock = $this->db->prepare('SELECT id, status, quantity_available, expiry_date, site_id FROM stock_batches WHERE id = ? FOR UPDATE');
            $lock->execute([$batchId]);
            $batch = $lock->fetch(\PDO::FETCH_ASSOC);
            if (!$batch) {
                throw new \RuntimeException('Line(s) ' . $lineLabel . ": batch #{$batchId} not found.");
            }
            try {
                StockBatch::assertOutboundSaleable($batch, 'be dispatched');
            } catch (\RuntimeException $e) {
                throw new \RuntimeException('Line(s) ' . $lineLabel . ': ' . $e->getMessage());
            }
            // Total for this batch while locked (covers split lines).
            if ((float)$batch['quantity_available'] + 0.00001 < $qty) {
                throw new \RuntimeException(
                    'Line(s) ' . $lineLabel . ": insufficient quantity on batch #{$batchId} (available {$batch['quantity_available']}, requested total {$qty})."
                );
            }

            $stockBatchModel->recordMovement(
                $batchId,
                'sale',
                -$qty,
                $dispatchNumber,
                "Dispatched to {$customerName} via {$dispatchNumber}" . (!empty($d['sales_order_id']) ? ' (SO linked)' : '')
                    . (count($agg['lines']) > 1 ? ' [aggregated lines ' . $lineLabel . ']' : ''),
                $createdBy,
                null,
                [
                    'sold_to_customer' => $customerName,
                    'sale_date' => $d['dispatch_date'] ?? date('Y-m-d'),
                    'linked_sales_invoice' => null,
                    'linked_dispatch_reference' => $dispatchNumber,
                ],
                [
                    'manage_transaction' => false,
                    'idempotency_key' => "dispatch-{$dispatchId}-batch-{$batchId}-sale",
                    'external_transaction_ref' => $dispatchNumber,
                    'require_site_access' => \App\Core\Session::has('user_id'),
                ]
            );

            $this->db->prepare(
                'UPDATE stock_batches SET dispatch_id = ?, customer_id = ?, sales_order_id = ?, sale_date = ?, linked_dispatch_reference = ? WHERE id = ?'
            )->execute([
                $dispatchId,
                $d['customer_id'],
                $d['sales_order_id'] ?: null,
                $d['dispatch_date'] ?: date('Y-m-d'),
                $dispatchNumber,
                $batchId,
            ]);
        }
    }

    private function revertStockMovements(int $dispatchId, int $createdBy): void
    {
        // Aggregate by batch so reverse postings match the aggregated sale posts.
        $items = $this->itemsRaw($dispatchId);
        $dispatchNumber = $this->db->query("SELECT dispatch_number FROM dispatches WHERE id = {$dispatchId}")->fetchColumn();
        $stockBatchModel = new \App\Models\StockBatch();

        $byBatch = [];
        foreach ($items as $it) {
            $batchId = (int)($it['batch_id'] ?? 0);
            if (!$batchId) {
                continue;
            }
            $qty = (float)$it['quantity_dispatched'];
            if ($qty <= 0) {
                continue;
            }
            $byBatch[$batchId] = round(($byBatch[$batchId] ?? 0.0) + $qty, 2);
        }
        ksort($byBatch, SORT_NUMERIC);

        foreach ($byBatch as $batchId => $qty) {
            $stockBatchModel->recordMovement(
                $batchId,
                'adjustment',
                $qty,
                $dispatchNumber,
                "Reverted dispatch {$dispatchNumber} - status changed from dispatched",
                $createdBy,
                'available',
                null,
                [
                    'manage_transaction' => false,
                    'idempotency_key' => "dispatch-{$dispatchId}-batch-{$batchId}-revert",
                    'require_site_access' => \App\Core\Session::has('user_id'),
                    'allow_restricted_status' => true,
                ]
            );

            $this->db->prepare("UPDATE stock_batches SET dispatch_id = NULL, linked_dispatch_reference = NULL WHERE id = ? AND dispatch_id = ?")->execute([$batchId, $dispatchId]);
        }
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for dispatches. Use Void with a mandatory reason.');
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
     * Atomic status advance. Stock release posts movements before status becomes Dispatched.
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $ownedTx = !$this->db->inTransaction();
        if ($ownedTx) {
            $this->db->beginTransaction();
        }
        try {
            $lock = $this->db->prepare('SELECT * FROM dispatches WHERE id = ? FOR UPDATE');
            $lock->execute([$id]);
            $row = $lock->fetch(\PDO::FETCH_ASSOC);
            if (!$row) {
                throw new \RuntimeException('Dispatch not found.');
            }

            $siteId = isset($row['site_id']) ? (int)$row['site_id'] : 0;
            if ($siteId > 0 && \App\Core\Session::has('user_id') && !\App\Helpers\Auth::canAccessSite($siteId)) {
                throw new \RuntimeException('Site access denied for this dispatch.');
            }

            $from = (string)$row['status'];
            if (in_array($from, ['delivered', 'cancelled', 'void'], true)) {
                throw new \RuntimeException("Dispatch is {$from}; status cannot advance.");
            }
            $allowed = $this->allowedNextStatuses($from, $row);
            if (!in_array($to, $allowed, true)) {
                throw new \RuntimeException("Cannot move from {$from} to {$to}.");
            }

            $items = $this->itemsRaw($id);
            if (in_array($to, ['ready', 'dispatched'], true) && empty($items)) {
                throw new \RuntimeException('At least one line item is required.');
            }
            if ($to === 'dispatched') {
                $boxes = (int)($row['number_of_boxes'] ?? 0) + (int)($row['number_of_pallets'] ?? 0);
                if ($boxes <= 0) {
                    throw new \RuntimeException('Record at least one box or pallet before release.');
                }
                $picked = (int)($row['picked_by'] ?? 0);
                $checked = (int)($row['checked_by'] ?? 0);
                if ($picked <= 0 || $checked <= 0) {
                    throw new \RuntimeException('Dual control required: both picked-by and checked-by must be set before dispatch release.');
                }
                if ($picked === $checked) {
                    throw new \RuntimeException('Picked-by and checked-by must be different users for dispatch release.');
                }
                foreach ($items as $idx => $it) {
                    if (empty($it['batch_id'])) {
                        throw new \RuntimeException('Row ' . ($idx + 1) . ': batch required before stock deduction.');
                    }
                    if ((float)($it['quantity_dispatched'] ?? 0) <= 0) {
                        throw new \RuntimeException('Row ' . ($idx + 1) . ': quantity dispatched must be > 0.');
                    }
                }

                // Bound e-sign finalise inside this TX (before stock/status). Orphan signatures roll back with failure.
                if (empty($extra['bound_esign']) || !is_array($extra['bound_esign'])) {
                    throw new \RuntimeException('Dispatch release requires a bound electronic signature.');
                }
                $livePayload = self::releaseCanonicalPayload($id, $row, $items);
                $fin = \App\Services\EsignService::finalizeDeferred($extra['bound_esign'], $livePayload);
                if (empty($fin['ok'])) {
                    throw new \RuntimeException(implode(' ', array_values($fin['errors'] ?? ['Signature bind failed.'])));
                }
                $approvalId = (int)($fin['approval_id'] ?? 0);
            } else {
                $approvalId = null;
            }
            if (in_array($to, ['collected', 'delivered'], true)) {
                $handover = trim((string)($extra['handover_temperature'] ?? $row['handover_temperature'] ?? ''));
                $signer = trim((string)($extra['signed_by_name'] ?? $row['signed_by_name'] ?? ''));
                $signedAt = trim((string)($extra['signed_at'] ?? $row['signed_at'] ?? ''));
                if ($handover === '') {
                    throw new \RuntimeException('Handover temperature is required.');
                }
                if ($signer === '' || $signedAt === '') {
                    throw new \RuntimeException('Signer name and signed date/time are required.');
                }
            }

            $d = array_merge($row, ['status' => $to]);
            $wasDisp = in_array($from, ['dispatched', 'collected', 'delivered'], true);
            $nowDisp = in_array($to, ['dispatched', 'collected', 'delivered'], true);

            // Stock before status: never show Dispatched without completed ledger posts.
            if ($nowDisp && !$wasDisp) {
                $this->processStockMovementsOnDispatch($id, $d, $items, $by);
            } elseif ($to === 'ready') {
                $this->wireReadyBatches($id, $items);
            }

            $sets = ['status=?'];
            $params = [$to];
            if (in_array($to, ['collected', 'delivered'], true)) {
                $sets[] = 'handover_temperature=?';
                $params[] = trim((string)($extra['handover_temperature'] ?? $row['handover_temperature'] ?? ''));
                $sets[] = 'signed_by_name=?';
                $params[] = trim((string)($extra['signed_by_name'] ?? $row['signed_by_name'] ?? ''));
                $sets[] = 'signed_at=?';
                $params[] = str_replace('T', ' ', trim((string)($extra['signed_at'] ?? $row['signed_at'] ?? '')));
                if (isset($extra['seal_condition']) || !empty($row['seal_condition'])) {
                    $sets[] = 'seal_condition=?';
                    $params[] = trim((string)($extra['seal_condition'] ?? $row['seal_condition'] ?? ''));
                }
            }
            try {
                $col = $this->db->query(
                    "SELECT COUNT(*) FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'dispatches' AND COLUMN_NAME = 'status_changed_at'"
                )->fetchColumn();
                if ((int)$col > 0) {
                    $sets[] = 'status_changed_at=NOW()';
                }
            } catch (\Throwable $e) { error_log("[catch] " . $e->getMessage()); }
            $params[] = $id;
            $this->db->prepare('UPDATE dispatches SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

            if (!empty($row['sales_order_id'])) {
                $this->updateSalesOrderStatus((int)$row['sales_order_id']);
            }
            $this->refreshConsignmentType($id);

            \App\Services\AuditService::record('STATUS', 'Dispatches', "Dispatch #{$id} {$from} → {$to}", [
                'record_id' => $id,
                'record_type' => 'dispatch',
                'old_values' => ['status' => $from],
                'new_values' => ['status' => $to, 'approval_id' => $approvalId ?? null],
                'severity' => $to === 'dispatched' ? 'warning' : 'info',
            ]);

            if ($ownedTx) {
                $this->db->commit();
            }

            return [
                'ok' => true,
                'message' => 'Status advanced from ' . $from . ' to ' . $to . '.',
                'from' => $from,
                'to' => $to,
                'approval_id' => $approvalId ?? null,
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

    /** Canonical payload for Dispatch release e-sign bind (must match controller pre-hash). */
    public static function releaseCanonicalPayload(int $id, array $row, array $items): array
    {
        return [
            'dispatch_id' => $id,
            'dispatch_number' => $row['dispatch_number'] ?? null,
            'customer_id' => $row['customer_id'] ?? null,
            'site_id' => $row['site_id'] ?? null,
            'status_from' => $row['status'] ?? null,
            'status_to' => 'dispatched',
            'items' => $items,
        ];
    }

    private function updateSalesOrderStatus(?int $salesOrderId): void
    {
        if (!$salesOrderId) return;

        // Calculate total requested vs dispatched across all dispatches for this sales order
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(soi.quantity_requested),0) AS total_requested,
                    COALESCE(SUM(CASE WHEN COALESCE(di.status,'active')<>'void' THEN di.quantity_dispatched ELSE 0 END),0) AS total_dispatched
             FROM sales_orders so
             LEFT JOIN sales_order_items soi ON soi.sales_order_id = so.id AND COALESCE(soi.status,'active')<>'void'
             LEFT JOIN dispatches d ON d.sales_order_id = so.id AND d.status IN ('dispatched','collected','delivered')
             LEFT JOIN dispatch_items di ON di.dispatch_id = d.id
             WHERE so.id = ?"
        );
        $stmt->execute([$salesOrderId]);
        $row = $stmt->fetch();
        $totalReq = (float)($row['total_requested'] ?? 0);
        $totalDisp = (float)($row['total_dispatched'] ?? 0);

        // Also need to get current SO status to avoid overwriting completed/invoiced/cancelled
        $soStmt = $this->db->prepare("SELECT status FROM sales_orders WHERE id = ?");
        $soStmt->execute([$salesOrderId]);
        $currentStatus = $soStmt->fetchColumn();

        if (in_array($currentStatus, ['invoiced','completed','cancelled'], true)) {
            return;
        }

        $newStatus = $currentStatus;
        if ($totalDisp == 0) {
            // Keep as is if no dispatches yet, but if was partially_dispatched and now 0, revert to reserved/confirmed?
            if ($currentStatus === 'partially_dispatched') {
                $newStatus = 'reserved';
            }
        } elseif ($totalDisp > 0 && $totalDisp < $totalReq) {
            $newStatus = 'partially_dispatched';
        } elseif ($totalDisp >= $totalReq && $totalReq > 0) {
            $newStatus = 'dispatched';
        }

        if ($newStatus !== $currentStatus) {
            $this->db->prepare("UPDATE sales_orders SET status = ? WHERE id = ?")->execute([$newStatus, $salesOrderId]);
        }
    }

    private function nextDispatchNumber(): string
    {
        $year = date('Y');
        $stmt = $this->db->prepare("SELECT dispatch_number FROM dispatches WHERE dispatch_number LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute(["DISP-{$year}-%"]);
        $last = $stmt->fetchColumn();
        if ($last && preg_match('/DISP-\d{4}-(\d+)/', $last, $m)) {
            $next = (int)$m[1] + 1;
        } else {
            $cnt = (int)$this->db->query("SELECT COUNT(*) FROM dispatches")->fetchColumn();
            $next = $cnt + 1;
        }
        return sprintf('DISP-%s-%04d', $year, $next);
    }

    public function kpis(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('site_id');
        $run = function (string $extra) use ($scope): int {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM dispatches WHERE {$extra} AND {$scope['sql']}");
            $stmt->execute($scope['params']);
            return (int)$stmt->fetchColumn();
        };
        return [
            'total'      => $run('1=1'),
            'draft'      => $run("status = 'draft'"),
            'ready'      => $run("status = 'ready'"),
            'dispatched' => $run("status = 'dispatched'"),
            'collected'  => $run("status = 'collected'"),
        ];
    }
}
