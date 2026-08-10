<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Legacy Deliveries — SoftLifecycle void.
 * Forward path pending→in_transit→arrived→checked→accepted|rejected|partial.
 * PO receive-status sync preserved on accept/partial.
 */
class Delivery extends Model
{
    public const STATUSES = [
        'pending' => 'Pending',
        'in_transit' => 'In Transit',
        'arrived' => 'Arrived',
        'checked' => 'Checked',
        'accepted' => 'Accepted',
        'rejected' => 'Rejected',
        'partial' => 'Partial',
        'void' => 'Void',
    ];

    /** Forward logistics path. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'pending' => ['in_transit'],
        'in_transit' => ['arrived'],
        'arrived' => ['checked'],
        'checked' => ['accepted', 'rejected', 'partial'],
    ];

    public function paginate(array $filters, int $page, int $perPage): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['status'])) {
            $where[] = 'd.status = ?';
            $params[] = $filters['status'];
        } elseif (empty($filters['include_void'])) {
            $where[] = "d.status <> 'void'";
        }
        if (!empty($filters['supplier_id'])) {
            $where[] = 'd.supplier_id = ?';
            $params[] = $filters['supplier_id'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'd.delivery_date >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'd.delivery_date <= ?';
            $params[] = $filters['date_to'];
        }
        $wsql = 'WHERE ' . implode(' AND ', $where);

        $cnt = $this->db->prepare("SELECT COUNT(*) FROM deliveries d {$wsql}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(
            "SELECT d.*, s.company_name, u.name AS received_by_name
             FROM deliveries d
             LEFT JOIN suppliers s ON s.id=d.supplier_id
             LEFT JOIN users u ON u.id=d.received_by
             {$wsql} ORDER BY d.created_at DESC LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM deliveries WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT d.*, s.company_name, u.name AS received_by_name, po.po_number
             FROM deliveries d
             LEFT JOIN suppliers s ON s.id=d.supplier_id
             LEFT JOIN users u ON u.id=d.received_by
             LEFT JOIN purchase_orders po ON po.id=d.purchase_order_id
             WHERE d.id=?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function items(int $deliveryId): array
    {
        $stmt = $this->db->prepare("SELECT di.*, p.sku FROM delivery_items di LEFT JOIN products p ON p.id=di.product_id WHERE di.delivery_id=? AND COALESCE(di.status,'active')<>'void' ORDER BY di.id");
        $stmt->execute([$deliveryId]);
        return $stmt->fetchAll();
    }

    public function itemsRaw(int $deliveryId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM delivery_items WHERE delivery_id = ? AND COALESCE(status,'active')<>'void' ORDER BY id");
        $stmt->execute([$deliveryId]);
        return $stmt->fetchAll();
    }

    /**
     * @param array $d     validated delivery header fields
     * @param array $items each: product_id, pn, batch, expiry, qty_exp, qty_rec, qty_rej, rej_reason, temp
     * @return int new delivery id
     */
    public function create(array $d, array $items): int
    {
        $refNum = nextDeliveryNumber();
        $wasCC  = ($d['was_cold_chain_maintained'] === '') ? null : (int)(bool)$d['was_cold_chain_maintained'];

        $ins = $this->db->prepare(
            "INSERT INTO deliveries (delivery_reference,purchase_order_id,supplier_id,delivery_date,received_by,carrier,status,was_cold_chain_maintained,cold_chain_notes,notes,document_reference)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)"
        );
        $ins->execute([
            $refNum, $d['purchase_order_id'] ?: null, $d['supplier_id'], $d['delivery_date'],
            $d['received_by'] ?: null, $d['carrier'] ?: null, $d['status'],
            $wasCC, $d['cold_chain_notes'] ?: null, $d['notes'] ?: null, $d['document_reference'] ?: null,
        ]);
        $delId = (int)$this->db->lastInsertId();

        $isAccepted = in_array($d['status'], ['accepted', 'partial'], true);

        $itemStmt = $this->db->prepare(
            "INSERT INTO delivery_items (delivery_id,product_id,product_name,batch_number,expiry_date,quantity_expected,quantity_received,quantity_rejected,rejection_reason,temperature_on_arrival)
             VALUES (?,?,?,?,?,?,?,?,?,?)"
        );
        foreach ($items as $item) {
            $itemStmt->execute([
                $delId, $item['product_id'] ?: null, $item['pn'], $item['batch'] ?: null, $item['expiry'] ?: null,
                $item['qty_exp'], $item['qty_rec'], $item['qty_rej'], $item['rej_reason'] ?: null,
                $item['temp'] !== '' ? (float)$item['temp'] : null,
            ]);

            if ($isAccepted && $item['product_id'] && $item['qty_rec'] > 0) {
                // Product Master ≠ Stock: do not bump products.current_stock; GRN/batches are the ledger.
                // Keep last-batch metadata only for convenience on the product card.
                $this->db->prepare("UPDATE products SET last_batch_number = ?, last_expiry_date = ? WHERE id = ?")
                    ->execute([$item['batch'] ?: null, $item['expiry'] ?: null, $item['product_id']]);
            }
            if ($item['qty_rej'] > 0) {
                \App\Helpers\ActivityLog::log('UPDATE', 'Deliveries', "Rejection on delivery {$refNum}: {$item['pn']} qty {$item['qty_rej']} rejected. Reason: {$item['rej_reason']}", [
                    'record_id' => $delId, 'record_type' => 'delivery', 'severity' => 'warning', 'retention_flag' => 1,
                ]);
            }
        }

        if ($d['purchase_order_id']) {
            $newPoStatus = $d['status'] === 'accepted' ? 'received' : ($d['status'] === 'partial' ? 'partially_received' : null);
            if ($newPoStatus) {
                (new PurchaseOrder())->applyReceiveStatus((int)$d['purchase_order_id'], $newPoStatus, $d['delivery_date'] ?: null);
            }
        }

        return $delId;
    }

    public function update(int $id, array $d, array $items, array $previous): void
    {
        $wasCC = ($d['was_cold_chain_maintained'] === '') ? null : (int)(bool)$d['was_cold_chain_maintained'];

        $this->db->prepare(
            "UPDATE deliveries SET supplier_id=?,purchase_order_id=?,delivery_date=?,received_by=?,carrier=?,status=?,was_cold_chain_maintained=?,cold_chain_notes=?,notes=?,document_reference=? WHERE id=?"
        )->execute([
            $d['supplier_id'], $d['purchase_order_id'] ?: null, $d['delivery_date'], $d['received_by'] ?: null,
            $d['carrier'] ?: null, $d['status'], $wasCC, $d['cold_chain_notes'] ?: null, $d['notes'] ?: null,
            $d['document_reference'] ?: null, $id,
        ]);

        try {
            $this->db->prepare(
                "UPDATE delivery_items SET status='void' WHERE delivery_id=? AND COALESCE(status,'active')<>'void'"
            )->execute([$id]);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Hard delete disabled for delivery line items. Soft-void requires status column (migration 184).');
        }

        $isAccepted  = in_array($d['status'], ['accepted', 'partial'], true);
        $wasAccepted = in_array($previous['status'], ['accepted', 'partial'], true);

        $ist = $this->db->prepare(
            "INSERT INTO delivery_items (delivery_id,product_id,product_name,batch_number,expiry_date,quantity_expected,quantity_received,quantity_rejected,rejection_reason,temperature_on_arrival)
             VALUES (?,?,?,?,?,?,?,?,?,?)"
        );
        foreach ($items as $item) {
            $ist->execute([
                $id, $item['product_id'] ?: null, $item['pn'], $item['batch'] ?: null, $item['expiry'] ?: null,
                $item['qty_exp'], $item['qty_rec'], $item['qty_rej'], $item['rej_reason'] ?: null,
                $item['temp'] !== '' ? (float)$item['temp'] : null,
            ]);
            if ($isAccepted && !$wasAccepted && $item['product_id'] && $item['qty_rec'] > 0) {
                $this->db->prepare("UPDATE products SET last_batch_number=?, last_expiry_date=? WHERE id=?")
                    ->execute([$item['batch'] ?: null, $item['expiry'] ?: null, $item['product_id']]);
            }
        }

        if (!empty($d['purchase_order_id']) && $isAccepted && !$wasAccepted) {
            $newPoStatus = $d['status'] === 'accepted' ? 'received' : 'partially_received';
            (new PurchaseOrder())->applyReceiveStatus((int)$d['purchase_order_id'], $newPoStatus, $d['delivery_date'] ?: null);
        }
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
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Delivery not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['accepted', 'rejected', 'partial', 'void'], true)) {
            return ['ok' => false, 'message' => "Delivery is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }
        if (in_array($to, ['accepted', 'partial', 'rejected'], true)) {
            $items = $this->itemsRaw($id);
            if (empty($items)) {
                return ['ok' => false, 'message' => 'Line items required before acceptance decision.', 'from' => $from, 'to' => $to];
            }
        }

        $sets = ['status=?'];
        $params = [$to];
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'deliveries' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE deliveries SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        if (!empty($row['purchase_order_id']) && in_array($to, ['accepted', 'partial'], true)) {
            $newPoStatus = $to === 'accepted' ? 'received' : 'partially_received';
            (new PurchaseOrder())->applyReceiveStatus(
                (int)$row['purchase_order_id'],
                $newPoStatus,
                $row['delivery_date'] ?? null
            );
        }

        return [
            'ok' => true,
            'message' => 'Status advanced from ' . $from . ' to ' . $to . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    public function void(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Delivery not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Delivery is already void.'];
        }
        return SoftLifecycle::void(
            'deliveries',
            $id,
            $reason,
            'Deliveries',
            'delivery',
            $row['delivery_reference'] ?? ('#' . $id)
        );
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for deliveries. Use SoftLifecycle::void() with a mandatory reason.');
    }
}
