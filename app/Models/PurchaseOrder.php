<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Legacy Purchase Orders — SoftLifecycle void.
 * Manual path draft→submitted→acknowledged; cancel from early states.
 * GRN/Delivery may set partially_received/received outside advanceStatus.
 * Optional e-sign on submit.
 */
class PurchaseOrder extends Model
{
    public const STATUSES = [
        'draft' => 'Draft',
        'submitted' => 'Submitted',
        'acknowledged' => 'Acknowledged',
        'partially_received' => 'Partially Received',
        'received' => 'Received',
        'cancelled' => 'Cancelled',
        'void' => 'Void',
    ];

    /** Manual advance only. Receive statuses set by GRN/Delivery. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'draft' => ['submitted', 'cancelled'],
        'submitted' => ['acknowledged', 'cancelled'],
        'acknowledged' => ['cancelled'],
    ];

    /** Statuses Delivery/GRN may apply directly (bypass advanceStatus). */
    public const RECEIVE_STATUSES = ['partially_received', 'received'];

    public function paginate(array $filters, int $page, int $perPage): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['status'])) {
            $where[] = 'po.status = ?';
            $params[] = $filters['status'];
        } elseif (empty($filters['include_void'])) {
            $where[] = "po.status <> 'void'";
        }
        if (!empty($filters['supplier_id'])) {
            $where[] = 'po.supplier_id = ?';
            $params[] = $filters['supplier_id'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'po.po_date >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'po.po_date <= ?';
            $params[] = $filters['date_to'];
        }
        $wsql = 'WHERE ' . implode(' AND ', $where);

        $cnt = $this->db->prepare("SELECT COUNT(*) FROM purchase_orders po {$wsql}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(
            "SELECT po.*, s.company_name FROM purchase_orders po LEFT JOIN suppliers s ON s.id=po.supplier_id
             {$wsql} ORDER BY po.created_at DESC LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT po.*, s.company_name FROM purchase_orders po LEFT JOIN suppliers s ON s.id=po.supplier_id WHERE po.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT po.*, s.company_name, s.address AS supplier_address, s.city AS supplier_city, s.postcode AS supplier_postcode, s.phone AS supplier_phone, s.email AS supplier_email, u1.name AS ordered_by_name, u2.name AS approved_by_name
             FROM purchase_orders po
             LEFT JOIN suppliers s ON s.id=po.supplier_id
             LEFT JOIN users u1 ON u1.id=po.ordered_by
             LEFT JOIN users u2 ON u2.id=po.approved_by
             WHERE po.id=?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function items(int $poId): array
    {
        $stmt = $this->db->prepare("SELECT poi.*, p.sku FROM purchase_order_items poi LEFT JOIN products p ON p.id=poi.product_id WHERE poi.purchase_order_id=? AND COALESCE(poi.status,'active')<>'void' ORDER BY poi.id");
        $stmt->execute([$poId]);
        return $stmt->fetchAll();
    }

    public function itemsRaw(int $poId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM purchase_order_items WHERE purchase_order_id = ? AND COALESCE(status,'active')<>'void' ORDER BY id");
        $stmt->execute([$poId]);
        return $stmt->fetchAll();
    }

    public function create(array $d, array $items): int
    {
        $subtotal = $vatAmount = 0;
        foreach ($items as $item) {
            $subtotal  += $item['lt'];
            $vatAmount += round($item['lt'] * ($item['vr'] / 100), 2);
        }
        $totalAmount = round($subtotal + $vatAmount, 2);
        $poNumber = nextPONumber();

        $ins = $this->db->prepare("INSERT INTO purchase_orders (po_number,supplier_id,po_date,expected_delivery_date,status,notes,subtotal,vat_amount,total_amount,ordered_by,approved_by,approved_date) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
        $ins->execute([
            $poNumber, $d['supplier_id'], $d['po_date'],
            $d['expected_delivery_date'] ?: null, $d['status'], $d['notes'],
            $subtotal, $vatAmount, $totalAmount,
            $d['ordered_by'] ?: null, $d['approved_by'] ?: null, $d['approved_date'] ?: null,
        ]);
        $poId = (int)$this->db->lastInsertId();

        $itemStmt = $this->db->prepare("INSERT INTO purchase_order_items (purchase_order_id,product_id,product_name,quantity_ordered,quantity_received,unit_price,vat_rate,line_total) VALUES (?,?,?,?,0,?,?,?)");
        foreach ($items as $item) {
            $itemStmt->execute([$poId, $item['product_id'] ?: null, $item['pn'], $item['qty'], $item['up'], $item['vr'], $item['lt']]);
        }

        return $poId;
    }

    public function update(int $id, array $d, array $items): void
    {
        $subtotal = $vatAmount = 0;
        foreach ($items as $item) {
            $subtotal  += $item['lt'];
            $vatAmount += round($item['lt'] * ($item['vr'] / 100), 2);
        }
        $totalAmount = round($subtotal + $vatAmount, 2);

        $this->db->prepare("UPDATE purchase_orders SET supplier_id=?,po_date=?,expected_delivery_date=?,actual_delivery_date=?,status=?,notes=?,subtotal=?,vat_amount=?,total_amount=?,ordered_by=?,approved_by=?,approved_date=? WHERE id=?")
            ->execute([$d['supplier_id'], $d['po_date'], $d['expected_delivery_date'] ?: null, $d['actual_delivery_date'] ?: null, $d['status'], $d['notes'], $subtotal, $vatAmount, $totalAmount, $d['ordered_by'] ?: null, $d['approved_by'] ?: null, $d['approved_date'] ?: null, $id]);

        try {
            $this->db->prepare(
                "UPDATE purchase_order_items SET status='void' WHERE purchase_order_id=? AND COALESCE(status,'active')<>'void'"
            )->execute([$id]);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Hard delete disabled for purchase order line items. Soft-void requires status column (migration 183).');
        }
        $ist = $this->db->prepare("INSERT INTO purchase_order_items (purchase_order_id,product_id,product_name,quantity_ordered,quantity_received,unit_price,vat_rate,line_total) VALUES (?,?,?,?,?,?,?,?)");
        foreach ($items as $item) {
            $ist->execute([$id, $item['product_id'] ?: null, $item['pn'], $item['qty'], $item['qr'], $item['up'], $item['vr'], $item['lt']]);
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
     * Apply receive status from GRN/Delivery (not via manual TRANSITIONS).
     */
    public function applyReceiveStatus(int $id, string $to, ?string $actualDeliveryDate = null): void
    {
        if (!in_array($to, self::RECEIVE_STATUSES, true)) {
            return;
        }
        $row = $this->find($id);
        if (!$row || in_array((string)$row['status'], ['void', 'cancelled', 'received'], true)) {
            return;
        }
        if ($to === 'partially_received' && (string)$row['status'] === 'received') {
            return;
        }
        $sets = ['status=?'];
        $params = [$to];
        if ($actualDeliveryDate) {
            $sets[] = 'actual_delivery_date=?';
            $params[] = $actualDeliveryDate;
        }
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'purchase_orders' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE purchase_orders SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);
    }

    /**
     * @return array{ok:bool,message:string,from:?string,to:?string,requires_esign:bool}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Purchase order not found.', 'from' => null, 'to' => null, 'requires_esign' => false];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['received', 'cancelled', 'void'], true)) {
            return ['ok' => false, 'message' => "PO is {$from}; status cannot advance.", 'from' => $from, 'to' => null, 'requires_esign' => false];
        }
        if (in_array($from, self::RECEIVE_STATUSES, true)) {
            return ['ok' => false, 'message' => 'Receive status is set by Goods Receiving / Delivery; cannot advance manually.', 'from' => $from, 'to' => null, 'requires_esign' => false];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to, 'requires_esign' => false];
        }
        if ($to === 'submitted' && empty($row['supplier_id'])) {
            return ['ok' => false, 'message' => 'Supplier is required before submit.', 'from' => $from, 'to' => $to, 'requires_esign' => false];
        }

        $sets = ['status=?'];
        $params = [$to];
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'purchase_orders' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE purchase_orders SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status advanced from ' . $from . ' to ' . $to . '.',
            'from' => $from,
            'to' => $to,
            'requires_esign' => false,
        ];
    }

    public function void(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Purchase order not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Purchase order is already void.'];
        }
        return SoftLifecycle::void(
            'purchase_orders',
            $id,
            $reason,
            'Purchase Orders',
            'purchase_order',
            $row['po_number'] ?? ('#' . $id)
        );
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for purchase orders. Use SoftLifecycle::void() with a mandatory reason.');
    }
}
