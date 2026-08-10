<?php
namespace App\Models;

use App\Core\Model;

/**
 * SalesOrder - GDP Compliance Portal Sales Order
 * Spec: gdp_portal_dev_docs/06-orders-dispatch.md §6.1
 * Customer PO lives here. Links: Customer Master -> Product Master ->
 * Batch/Stock -> Invoice/Dispatch/Transport -> Accounts.
 */
class SalesOrder extends Model
{
    public const STATUSES = [
        'draft'                => 'Draft',
        'confirmed'            => 'Confirmed',
        'reserved'             => 'Reserved',
        'partially_dispatched' => 'Partially Dispatched',
        'dispatched'           => 'Dispatched',
        'invoiced'             => 'Invoiced',
        'completed'            => 'Completed',
        'cancelled'            => 'Cancelled',
        'void'                 => 'Void',
    ];

    /**
     * Safe forward steps only. partially_dispatched / dispatched are set by Dispatch.
     * Void via SoftLifecycle. Cancel early states only.
     */
    public const TRANSITIONS = [
        'draft'      => ['confirmed', 'cancelled'],
        'confirmed'  => ['reserved', 'cancelled'],
        'reserved'   => ['cancelled'],
        'dispatched' => ['invoiced'],
        'invoiced'   => ['completed'],
    ];

    public const CREATE_STATUSES = [
        'draft'     => 'Draft',
        'confirmed' => 'Confirmed',
    ];

    public const PAYMENT_STATUSES = [
        'pending'   => 'Pending',
        'part_paid' => 'Part Paid',
        'paid'      => 'Paid',
        'overdue'   => 'Overdue',
    ];

    public const DEAL_PATHS = [
        'unset' => 'Not decided yet',
        'stock_on_hand' => 'Stock on hand (Scenario 2)',
        'buy_to_order' => 'Buy from supplier first (Scenario 1)',
        'mixed' => 'Mixed (some stock, some buy)',
    ];

    public const TRANSPORT_ARRANGEMENTS = [
        'customer_own_vehicle' => 'Customer own vehicle / buyer collects',
        'our_nominated_3pl' => 'Our nominated transport / 3PL',
        'customer_nominated_carrier' => 'Customer nominated carrier',
        'per_order' => 'Decide per order',
    ];

    private function buildWhere(array $filters): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filters['q'])) {
            $like    = "%{$filters['q']}%";
            $where[] = "(so.order_number LIKE ? OR so.customer_po_number LIKE ? OR c.customer_name LIKE ? OR so.transport_company LIKE ?)";
            $params  = array_merge($params, [$like, $like, $like, $like]);
        }
        if (!empty($filters['customer_id'])) {
            $where[]  = "so.customer_id = ?";
            $params[] = (int)$filters['customer_id'];
        }
        if (!empty($filters['status']) && isset(self::STATUSES[$filters['status']])) {
            $where[]  = "so.status = ?";
            $params[] = $filters['status'];
        } elseif (empty($filters['include_void'])) {
            $where[] = "so.status <> 'void'";
        }
        if (!empty($filters['payment_status']) && isset(self::PAYMENT_STATUSES[$filters['payment_status']])) {
            $where[]  = "so.payment_status = ?";
            $params[] = $filters['payment_status'];
        }
        if (isset($filters['stock_reserved']) && $filters['stock_reserved'] !== '') {
            $where[]  = "so.stock_reserved = ?";
            $params[] = (int)$filters['stock_reserved'];
        }
        if (!empty($filters['date_from'])) {
            $where[]  = "so.order_date >= ?";
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[]  = "so.order_date <= ?";
            $params[] = $filters['date_to'];
        }
        if (!empty($filters['site_id'])) {
            $where[]  = "so.site_id = ?";
            $params[] = (int)$filters['site_id'];
        }
        $scope = \App\Helpers\Auth::siteScopeSql('so.site_id');
        $where[] = $scope['sql'];
        $params = array_merge($params, $scope['params']);

        return [$where, $params];
    }

    private const BASE_SELECT = "SELECT so.*, c.customer_name, c.city, c.postcode, u.name AS created_by_name, sp.site_name, sp.site_code
             FROM sales_orders so
             LEFT JOIN customers c ON c.id = so.customer_id
             LEFT JOIN users u ON u.id = so.created_by
             LEFT JOIN site_profiles sp ON sp.id = so.site_id";

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);

        $cnt = $this->db->prepare("SELECT COUNT(*) FROM sales_orders so LEFT JOIN customers c ON c.id = so.customer_id {$wsql}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(
            self::BASE_SELECT . " {$wsql} ORDER BY so.order_date DESC, so.id DESC LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function exportRows(array $filters): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY so.order_date DESC");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM sales_orders WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT so.*, c.customer_name, c.address, c.city, c.postcode, c.country,
                    c.main_contact_name, c.main_contact_phone, c.order_email, c.licence_number,
                    c.approval_status, c.account_status,
                    c.transport_arrangement AS customer_transport_arrangement,
                    c.transport_notes AS customer_transport_notes,
                    c.preferred_transport_provider_id AS customer_transport_provider_id,
                    c.transport_ta_id AS customer_transport_ta_id,
                    u.name AS created_by_name, sp.site_name, sp.site_code
             FROM sales_orders so
             LEFT JOIN customers c ON c.id = so.customer_id
             LEFT JOIN users u ON u.id = so.created_by
             LEFT JOIN site_profiles sp ON sp.id = so.site_id
             WHERE so.id = ?"
        );
        try {
            $stmt->execute([$id]);
            return $stmt->fetch() ?: null;
        } catch (\Throwable $e) {
            $stmt = $this->db->prepare(
                "SELECT so.*, c.customer_name, c.address, c.city, c.postcode, c.country,
                        c.main_contact_name, c.main_contact_phone, c.order_email, c.licence_number,
                        c.approval_status, c.account_status,
                        u.name AS created_by_name, sp.site_name, sp.site_code
                 FROM sales_orders so
                 LEFT JOIN customers c ON c.id = so.customer_id
                 LEFT JOIN users u ON u.id = so.created_by
                 LEFT JOIN site_profiles sp ON sp.id = so.site_id
                 WHERE so.id = ?"
            );
            $stmt->execute([$id]);
            return $stmt->fetch() ?: null;
        }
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
            } catch (\Throwable $e) {
            }
        }
        $d['site_id'] = null;
        return $d;
    }

    public function items(int $orderId): array
    {
        $stmt = $this->db->prepare(
            "SELECT soi.*, p.name AS product_sku_name, p.sku, sb.batch_number, sb.expiry_date, sb.quantity_available AS batch_available
             FROM sales_order_items soi
             LEFT JOIN products p ON p.id = soi.product_id
             LEFT JOIN stock_batches sb ON sb.id = soi.batch_id
             WHERE soi.sales_order_id = ? AND COALESCE(soi.status,'active')<>'void' ORDER BY soi.id"
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    public function itemsRaw(int $orderId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM sales_order_items WHERE sales_order_id = ? AND COALESCE(status,'active')<>'void' ORDER BY id");
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    public function approvedActiveCustomers(): array
    {
        return $this->db->query(
            "SELECT id, customer_name, city, default_payment_terms_code FROM customers WHERE approval_status = 'approved' AND account_status = 'active' ORDER BY customer_name"
        )->fetchAll();
    }

    public function activeProducts(): array
    {
        return (new Product())->activeWithAvailableQty();
    }

    public function availableBatchesForProduct(int $productId): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, batch_number, expiry_date, quantity_available, site, storage_location
             FROM stock_batches WHERE product_id = ? AND status = 'available' AND quantity_available > 0
             ORDER BY expiry_date ASC LIMIT 50"
        );
        $stmt->execute([$productId]);
        return $stmt->fetchAll();
    }

    public function create(array $d, array $items, int $createdBy): int
    {
        $d = $this->applySiteId($d);
        $subtotal = 0;
        $vatAmount = 0;
        foreach ($items as $it) {
            $subtotal  += (float)$it['lt'];
            $vatAmount += round((float)$it['lt'] * ((float)$it['vr'] / 100), 2);
        }
        $total = round($subtotal + $vatAmount, 2);
        $orderNumber = $this->nextOrderNumber();

        $stmt = $this->db->prepare(
            "INSERT INTO sales_orders
                (order_number, customer_id, customer_po_number, customer_po_date, customer_po_file,
                 order_date, required_delivery_date, status, payment_status, payment_terms_code, payment_terms_days, payment_terms_label, payment_due_date, stock_reserved,
                 transport_company, collection_reference, driver_name, collection_date,
                 subtotal, vat_amount, total_amount, notes, proforma_invoice_number, created_by, site_id)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        $stmt->execute([
            $orderNumber,
            $d['customer_id'],
            $d['customer_po_number'] ?: null,
            $d['customer_po_date'] ?: null,
            $d['customer_po_file'] ?: null,
            $d['order_date'],
            $d['required_delivery_date'] ?: null,
            $d['status'],
            $d['payment_status'],
            $d['payment_terms_code'],
            $d['payment_terms_days'],
            $d['payment_terms_label'],
            $d['payment_due_date'] ?: null,
            (int)($d['stock_reserved'] ?? 0),
            $d['transport_company'] ?: null,
            $d['collection_reference'] ?: null,
            $d['driver_name'] ?: null,
            $d['collection_date'] ?: null,
            $subtotal,
            $vatAmount,
            $total,
            $d['notes'] ?: null,
            $d['proforma_invoice_number'] ?: null,
            $createdBy,
            $d['site_id'],
        ]);
        $orderId = (int)$this->db->lastInsertId();

        $this->insertItems($orderId, $items);

        // Wire stock_batches linkage: if stock_reserved and batch allocated, update stock_batches with customer_id and sales_order_id reference
        // This retires the old free-text sold_to_customer interim shortcut per PROGRESS.md
        $this->wireStockBatches($orderId, $d['customer_id'], $items, $d['stock_reserved'] ? true : false);
        $this->saveDealMeta($orderId, $d);
        try {
            \App\Services\TradeCaseLinker::ensureForSalesOrder($orderId, $createdBy);
        } catch (\Throwable $e) {
        }

        return $orderId;
    }

    public function update(int $id, array $d, array $items): void
    {
        $d = $this->applySiteId($d);
        $subtotal = 0;
        $vatAmount = 0;
        foreach ($items as $it) {
            $subtotal  += (float)$it['lt'];
            $vatAmount += round((float)$it['lt'] * ((float)$it['vr'] / 100), 2);
        }
        $total = round($subtotal + $vatAmount, 2);

        $stmt = $this->db->prepare(
            "UPDATE sales_orders SET
                customer_id=?, customer_po_number=?, customer_po_date=?, customer_po_file=?,
                order_date=?, required_delivery_date=?, status=?, payment_status=?, payment_terms_code=?, payment_terms_days=?, payment_terms_label=?, payment_due_date=?, stock_reserved=?,
                transport_company=?, collection_reference=?, driver_name=?, collection_date=?,
                subtotal=?, vat_amount=?, total_amount=?, notes=?, proforma_invoice_number=?, site_id=?
             WHERE id=?"
        );
        $stmt->execute([
            $d['customer_id'],
            $d['customer_po_number'] ?: null,
            $d['customer_po_date'] ?: null,
            $d['customer_po_file'] ?: null,
            $d['order_date'],
            $d['required_delivery_date'] ?: null,
            $d['status'],
            $d['payment_status'],
            $d['payment_terms_code'],
            $d['payment_terms_days'],
            $d['payment_terms_label'],
            $d['payment_due_date'] ?: null,
            (int)($d['stock_reserved'] ?? 0),
            $d['transport_company'] ?: null,
            $d['collection_reference'] ?: null,
            $d['driver_name'] ?: null,
            $d['collection_date'] ?: null,
            $subtotal,
            $vatAmount,
            $total,
            $d['notes'] ?: null,
            $d['proforma_invoice_number'] ?: null,
            $d['site_id'],
            $id,
        ]);

        // Clear old stock_batches wiring that pointed to this sales order (will be re-wired below)
        $this->db->prepare("UPDATE stock_batches SET sales_order_id = NULL, customer_id = NULL WHERE sales_order_id = ? AND status != 'sold'")->execute([$id]);

        // Soft-void prior active lines, then INSERT new active rows (no hard DELETE)
        try {
            $this->db->prepare(
                "UPDATE sales_order_items SET status='void' WHERE sales_order_id=? AND COALESCE(status,'active')<>'void'"
            )->execute([$id]);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Hard delete disabled for sales order line items. Soft-void requires status column (migration 181).');
        }
        $this->insertItems($id, $items);

        // Re-wire stock_batches linkage
        $this->wireStockBatches($id, $d['customer_id'], $items, $d['stock_reserved'] ? true : false);
        $this->saveDealMeta($id, $d);
        try {
            \App\Services\TradeCaseLinker::ensureForSalesOrder($id, (int)($d['created_by'] ?? 0));
        } catch (\Throwable $e) {
        }
    }

    private function insertItems(int $salesOrderId, array $items): void
    {
        foreach ($items as $it) {
            try {
                $stmt = $this->db->prepare(
                    "INSERT INTO sales_order_items
                        (sales_order_id, product_id, product_name, batch_id, quantity_requested,
                         quantity_reserved, quantity_dispatched, list_price, unit_price,
                         discount_percent, rebate_per_unit, cost_basis, net_unit_cost,
                         vat_rate, line_total, notes)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
                );
                $stmt->execute([
                    $salesOrderId,
                    $it['product_id'] ?: null,
                    $it['pn'],
                    $it['batch_id'] ?: null,
                    $it['qty'],
                    $it['qty_reserved'] ?? 0,
                    $it['qty_dispatched'] ?? 0,
                    $it['list_price'] ?? $it['up'],
                    $it['up'],
                    $it['discount_percent'] ?? 0,
                    $it['rebate_per_unit'] ?? 0,
                    $it['cost_basis'] ?? 0,
                    $it['net_unit_cost'] ?? 0,
                    $it['vr'],
                    $it['lt'],
                    $it['notes'] ?? null,
                ]);
            } catch (\Throwable $e) {
                $legacy = $this->db->prepare(
                    "INSERT INTO sales_order_items
                        (sales_order_id, product_id, product_name, batch_id, quantity_requested,
                         quantity_reserved, quantity_dispatched, unit_price, vat_rate, line_total, notes)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?)"
                );
                $legacy->execute([
                    $salesOrderId,
                    $it['product_id'] ?: null,
                    $it['pn'],
                    $it['batch_id'] ?: null,
                    $it['qty'],
                    $it['qty_reserved'] ?? 0,
                    $it['qty_dispatched'] ?? 0,
                    $it['up'],
                    $it['vr'],
                    $it['lt'],
                    $it['notes'] ?? null,
                ]);
            }
        }
    }

    /**
     * Wire stock_batches with proper customer_id + sales_order_id FKs.
     * This retires the free-text sold_to_customer workaround for any
     * batches explicitly allocated in the sales order items.
     */
    private function wireStockBatches(int $salesOrderId, int $customerId, array $items, bool $stockReserved): void
    {
        if (!$stockReserved) {
            return;
        }
        foreach ($items as $it) {
            $batchId = (int)($it['batch_id'] ?? 0);
            if ($batchId) {
                // Update batch to point to this customer + sales order (but don't mark sold yet - Dispatch module will)
                $this->db->prepare(
                    "UPDATE stock_batches SET customer_id = ?, sales_order_id = ? WHERE id = ?"
                )->execute([$customerId, $salesOrderId, $batchId]);
            }
        }
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for sales orders. Use Void with a mandatory reason.');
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
     * Safe steps only — does not invent dispatch/invoice side effects.
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Sales Order not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['completed', 'cancelled', 'void', 'partially_dispatched'], true)) {
            return ['ok' => false, 'message' => "Order is {$from}; use Dispatch/Invoice modules or Void — status cannot advance here.", 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextStatuses($from, $row);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        if (in_array($to, ['confirmed', 'reserved'], true) && empty($row['customer_id'])) {
            return ['ok' => false, 'message' => 'Customer is required.', 'from' => $from, 'to' => $to];
        }
        if ($to === 'invoiced') {
            $links = $this->dealLinks($id);
            $hasFinal = $this->hasInvoiceType($links['invoices'] ?? [], 'final')
                || $this->hasInvoiceType($links['invoices'] ?? [], 'invoice');
            if (!$hasFinal) {
                return ['ok' => false, 'message' => 'Link a customer invoice before marking invoiced.', 'from' => $from, 'to' => $to];
            }
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($to === 'reserved') {
            $sets[] = 'stock_reserved=1';
        }
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sales_orders' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE sales_orders SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status advanced from ' . $from . ' to ' . $to . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    private function nextOrderNumber(): string
    {
        // Format SO-YYYY-0001
        $year = date('Y');
        $stmt = $this->db->prepare("SELECT order_number FROM sales_orders WHERE order_number LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute(["SO-{$year}-%"]);
        $last = $stmt->fetchColumn();
        if ($last && preg_match('/SO-\d{4}-(\d+)/', $last, $m)) {
            $next = (int)$m[1] + 1;
        } else {
            // Check generic last
            $fallback = $this->db->query("SELECT COUNT(*) FROM sales_orders")->fetchColumn();
            $next = ((int)$fallback) + 1;
        }
        return sprintf('SO-%s-%04d', $year, $next);
    }

    public function kpis(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('site_id');
        $run = function (string $extra) use ($scope): int {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM sales_orders WHERE {$extra} AND {$scope['sql']}");
            $stmt->execute($scope['params']);
            return (int)$stmt->fetchColumn();
        };
        return [
            'total'       => $run('1=1'),
            'draft'       => $run("status = 'draft'"),
            'confirmed'   => $run("status = 'confirmed'"),
            'reserved'    => $run("stock_reserved = 1 AND status IN ('reserved','confirmed','partially_dispatched')"),
            'pending_payment' => $run("payment_status = 'pending'"),
        ];
    }

    public function saveDealMeta(int $id, array $d): void
    {
        if (!$this->hasDealColumns()) {
            return;
        }
        $path = $d['deal_path'] ?? 'unset';
        if (!isset(self::DEAL_PATHS[$path])) {
            $path = 'unset';
        }
        $arr = $d['transport_arrangement'] ?? null;
        if ($arr !== null && $arr !== '' && !isset(self::TRANSPORT_ARRANGEMENTS[$arr])) {
            $arr = 'per_order';
        }
        $this->db->prepare(
            'UPDATE sales_orders SET deal_path=?, terms_ok=?, payment_terms_note=?, transport_arrangement=?, preferred_transport_provider_id=? WHERE id=?'
        )->execute([
            $path,
            (int)($d['terms_ok'] ?? 0),
            $d['payment_terms_note'] ?: null,
            $arr ?: null,
            !empty($d['preferred_transport_provider_id']) ? (int)$d['preferred_transport_provider_id'] : null,
            $id,
        ]);
    }

    public function updateDealAction(int $id, string $action, array $payload = []): void
    {
        if (!$this->hasDealColumns() && !in_array($action, ['confirm_order', 'set_payment'], true)) {
            // still allow status/payment updates
        }
        $row = $this->find($id);
        if (!$row) {
            throw new \RuntimeException('Sales order not found.');
        }

        switch ($action) {
            case 'set_path':
                $path = $payload['deal_path'] ?? 'unset';
                if (!isset(self::DEAL_PATHS[$path])) {
                    throw new \InvalidArgumentException('Invalid deal path.');
                }
                $this->db->prepare('UPDATE sales_orders SET deal_path=? WHERE id=?')->execute([$path, $id]);
                break;
            case 'terms_ok':
                $this->db->prepare('UPDATE sales_orders SET terms_ok=1 WHERE id=?')->execute([$id]);
                break;
            case 'set_payment':
                $pay = $payload['payment_status'] ?? '';
                if (!isset(self::PAYMENT_STATUSES[$pay])) {
                    throw new \InvalidArgumentException('Invalid payment status.');
                }
                $this->db->prepare('UPDATE sales_orders SET payment_status=? WHERE id=?')->execute([$pay, $id]);
                break;
            case 'confirm_order':
                $status = $row['stock_reserved'] ? 'reserved' : 'confirmed';
                $this->db->prepare("UPDATE sales_orders SET status=? WHERE id=? AND status='draft'")->execute([$status, $id]);
                break;
            case 'set_proforma':
                $this->db->prepare('UPDATE sales_orders SET proforma_invoice_number=? WHERE id=?')
                    ->execute([trim((string)($payload['proforma_invoice_number'] ?? '')) ?: null, $id]);
                break;
            case 'set_transport':
                $arr = $payload['transport_arrangement'] ?? 'per_order';
                if (!isset(self::TRANSPORT_ARRANGEMENTS[$arr])) {
                    $arr = 'per_order';
                }
                if ($this->hasDealColumns()) {
                    $this->db->prepare('UPDATE sales_orders SET transport_arrangement=?, transport_company=?, preferred_transport_provider_id=? WHERE id=?')
                        ->execute([
                            $arr,
                            $payload['transport_company'] ?: null,
                            !empty($payload['preferred_transport_provider_id']) ? (int)$payload['preferred_transport_provider_id'] : null,
                            $id,
                        ]);
                } else {
                    $this->db->prepare('UPDATE sales_orders SET transport_company=? WHERE id=?')
                        ->execute([$payload['transport_company'] ?: null, $id]);
                }
                break;
            default:
                throw new \InvalidArgumentException('Unknown deal action.');
        }
    }

    /** Linked records for the deal board. */
    public function dealLinks(int $orderId): array
    {
        $out = [
            'dispatches' => [],
            'invoices' => [],
            'purchase_requests' => [],
            'supplier_invoices' => [],
            'goods_receivings' => [],
            'stock_batches' => [],
            'credit_notes' => [],
            'communications' => [],
        ];
        try {
            $s = $this->db->prepare('SELECT id, dispatch_number, status, dispatch_date, transport_company, driver_name, driver_company FROM dispatches WHERE sales_order_id=? ORDER BY id DESC');
            $s->execute([$orderId]);
            $out['dispatches'] = $s->fetchAll();
        } catch (\Throwable $e) {
        }
        try {
            $s = $this->db->prepare('SELECT id, invoice_number, invoice_type, invoice_date, payment_status, gross_amount FROM customer_invoices WHERE sales_order_id=? ORDER BY id DESC');
            $s->execute([$orderId]);
            $out['invoices'] = $s->fetchAll();
        } catch (\Throwable $e) {
        }
        try {
            $s = $this->db->prepare('SELECT id, request_number, status, order_date, total_amount, supplier_id FROM purchase_requests WHERE sales_order_id=? ORDER BY id DESC');
            $s->execute([$orderId]);
            $out['purchase_requests'] = $s->fetchAll();
        } catch (\Throwable $e) {
        }
        // Supplier invoices — directly linked, else via purchase request on this deal.
        try {
            $s = $this->db->prepare(
                "SELECT si.id, si.invoice_number, si.supplier_invoice_number, si.payment_status, si.invoice_date, s.company_name AS supplier_name
                 FROM supplier_invoices si
                 LEFT JOIN suppliers s ON s.id = si.supplier_id
                 WHERE si.sales_order_id=? AND COALESCE(si.payment_status,'')<>'void'
                 ORDER BY si.id DESC"
            );
            $s->execute([$orderId]);
            $out['supplier_invoices'] = $s->fetchAll();
        } catch (\Throwable $e) {
            try {
                $s = $this->db->prepare(
                    "SELECT si.id, si.invoice_number, si.supplier_invoice_number, si.payment_status, si.invoice_date, s.company_name AS supplier_name
                     FROM supplier_invoices si
                     INNER JOIN purchase_requests pr ON pr.id = si.purchase_request_id
                     LEFT JOIN suppliers s ON s.id = si.supplier_id
                     WHERE pr.sales_order_id=? AND COALESCE(si.payment_status,'')<>'void'
                     ORDER BY si.id DESC"
                );
                $s->execute([$orderId]);
                $out['supplier_invoices'] = $s->fetchAll();
            } catch (\Throwable $e2) {
            }
        }
        // Goods receivings — via linked purchase request or supplier invoice on this deal.
        try {
            $s = $this->db->prepare(
                "SELECT DISTINCT gr.id, gr.receiving_number, gr.status, gr.received_date, gr.purchase_request_id
                 FROM goods_receivings gr
                 LEFT JOIN purchase_requests pr ON pr.id = gr.purchase_request_id
                 LEFT JOIN supplier_invoices si ON si.goods_receiving_id = gr.id
                 WHERE pr.sales_order_id = ? OR si.sales_order_id = ?
                 ORDER BY gr.id DESC"
            );
            $s->execute([$orderId, $orderId]);
            $out['goods_receivings'] = $s->fetchAll();
        } catch (\Throwable $e) {
        }
        // Saleable stock batches allocated to this deal.
        try {
            $s = $this->db->prepare(
                "SELECT sb.id, sb.batch_number, sb.expiry_date, sb.quantity_available, sb.quantity_received, p.name AS product_name
                 FROM stock_batches sb
                 LEFT JOIN products p ON p.id = sb.product_id
                 WHERE sb.sales_order_id=? AND COALESCE(sb.status,'available') NOT IN ('void','disposed')
                 ORDER BY sb.expiry_date ASC"
            );
            $s->execute([$orderId]);
            $out['stock_batches'] = $s->fetchAll();
        } catch (\Throwable $e) {
        }
        try {
            $s = $this->db->prepare(
                'SELECT cn.id, cn.credit_number, cn.credit_date, cn.total_amount, cn.status
                 FROM credit_notes cn
                 INNER JOIN customer_invoices ci ON ci.credit_note_id = cn.id
                 WHERE ci.sales_order_id=?
                 ORDER BY cn.id DESC'
            );
            $s->execute([$orderId]);
            $out['credit_notes'] = $s->fetchAll();
        } catch (\Throwable $e) {
        }
        try {
            $s=$this->db->prepare("SELECT id,communication_number,recipient_email,subject,status,sent_at,created_at FROM outbound_communications WHERE sales_order_id=? AND status<>'void' ORDER BY id DESC");
            $s->execute([$orderId]);$out['communications']=$s->fetchAll();
        } catch (\Throwable $e) {
        }
        return $out;
    }

    /**
     * Staff-facing journey steps for the deal board.
     * @return list<array{key:string,label:string,done:bool,active:bool,hint:string}>
     */
    public function journeySteps(array $so, array $links, array $items): array
    {
        $qtyReq = array_sum(array_map(static fn($i) => (float)$i['quantity_requested'], $items));
        $qtyRes = array_sum(array_map(static fn($i) => (float)$i['quantity_reserved'], $items));
        $qtyDisp = array_sum(array_map(static fn($i) => (float)$i['quantity_dispatched'], $items));
        $hasPo = !empty($so['customer_po_number']) || !empty($so['customer_po_file']);
        $hasProforma = !empty($so['proforma_invoice_number']) || $this->hasInvoiceType($links['invoices'], 'proforma');
        $paidOk = in_array($so['payment_status'], ['paid', 'part_paid'], true) || !empty($so['terms_ok']);
        $path = $so['deal_path'] ?? 'unset';
        $stockReady = ((int)($so['stock_reserved'] ?? 0) === 1 && $qtyRes > 0)
            || ($path === 'stock_on_hand' && $qtyRes >= $qtyReq && $qtyReq > 0)
            || ($path === 'buy_to_order' && !empty($links['purchase_requests']) && $qtyRes > 0);
        if ($path === 'buy_to_order' && empty($links['purchase_requests'])) {
            $stockReady = false;
        }
        $hasDispatch = !empty($links['dispatches']);
        $fullyOut = $qtyReq > 0 && $qtyDisp >= $qtyReq;
        $closed = in_array($so['status'], ['completed', 'cancelled'], true)
            || ($fullyOut && $this->hasInvoiceType($links['invoices'], 'final'));

        $steps = [
            ['key' => 'po', 'label' => '1. Customer PO saved', 'done' => $hasPo || $so['status'] !== 'draft', 'hint' => 'Save customer demand on this Sales Order'],
            ['key' => 'proforma', 'label' => '2. Proforma sent', 'done' => $hasProforma, 'hint' => 'Issue / record proforma before buying (if needed)'],
            ['key' => 'payment', 'label' => '3. Payment / terms OK', 'done' => $paidOk, 'hint' => 'Paid now, or mark terms OK for later payment'],
            ['key' => 'path', 'label' => '4. Stock path chosen', 'done' => $path !== 'unset' && $path !== '', 'hint' => 'Stock on hand OR buy from supplier'],
            ['key' => 'stock', 'label' => '5. Stock ready', 'done' => $stockReady || $qtyRes > 0, 'hint' => 'Allocate batches or receive via Purchase → GRN'],
            ['key' => 'dispatch', 'label' => '6. Dispatch / collection', 'done' => $hasDispatch, 'hint' => 'Consignment, driver, company, signature'],
            ['key' => 'close', 'label' => '7. Closed (full / credit / next)', 'done' => $closed || $fullyOut, 'hint' => 'Full delivery, next dispatch, or credit note'],
        ];

        $activeSet = false;
        foreach ($steps as &$st) {
            $st['active'] = false;
            if (!$st['done'] && !$activeSet) {
                $st['active'] = true;
                $activeSet = true;
            }
        }
        unset($st);
        return $steps;
    }

    private function hasInvoiceType(array $invoices, string $type): bool
    {
        foreach ($invoices as $inv) {
            if (($inv['invoice_type'] ?? '') === $type) {
                return true;
            }
            if ($type === 'final' && in_array($inv['invoice_type'] ?? '', ['invoice', 'final', 'tax'], true)) {
                return true;
            }
        }
        return false;
    }

    /** Legal window for customer PO validity before tax invoice (calendar days). */
    public const CUSTOMER_PO_MAX_AGE_DAYS = 30;

    /**
     * Age of customer PO in whole calendar days relative to $asOfDate (Y-m-d).
     * @return int|null null when PO date missing/invalid
     */
    public static function customerPoAgeDays(?string $poDate, ?string $asOfDate = null): ?int
    {
        $po = trim((string)$poDate);
        if ($po === '' || str_starts_with($po, '0000-00-00')) {
            return null;
        }
        $asOf = trim((string)($asOfDate ?: date('Y-m-d')));
        if ($asOf === '' || str_starts_with($asOf, '0000-00-00')) {
            $asOf = date('Y-m-d');
        }
        try {
            $poDt = new \DateTimeImmutable(substr($po, 0, 10));
            $asDt = new \DateTimeImmutable(substr($asOf, 0, 10));
        } catch (\Throwable $e) {
            return null;
        }
        return (int)$poDt->diff($asDt)->format('%r%a');
    }

    /**
     * Whether customer PO is older than the legal window (for warnings).
     */
    public static function customerPoIsExpired(?string $poDate, ?string $asOfDate = null, int $maxDays = self::CUSTOMER_PO_MAX_AGE_DAYS): bool
    {
        $age = self::customerPoAgeDays($poDate, $asOfDate);
        return $age !== null && $age > $maxDays;
    }

    /**
     * Block message for final tax invoice, or null if allowed.
     * Missing PO date blocks final invoice (forces capture).
     */
    public static function customerPoFinalInvoiceBlockReason(?string $poDate, ?string $invoiceDate = null, int $maxDays = self::CUSTOMER_PO_MAX_AGE_DAYS): ?string
    {
        $po = trim((string)$poDate);
        if ($po === '' || str_starts_with($po, '0000-00-00')) {
            return 'Final tax invoice requires the customer PO date on the linked Sales Order (legal validity window).';
        }
        $age = self::customerPoAgeDays($po, $invoiceDate);
        if ($age === null) {
            return 'Customer PO date on the Sales Order is invalid.';
        }
        if ($age > $maxDays) {
            return "Customer PO is {$age} days old (limit {$maxDays} days). Final tax invoice is blocked until a current PO is captured.";
        }
        if ($age < 0) {
            return 'Customer PO date is in the future relative to the invoice date.';
        }
        return null;
    }

    private function hasDealColumns(): bool
    {
        static $v = null;
        if ($v !== null) {
            return $v;
        }
        try {
            $v = (bool)$this->db->query("SHOW COLUMNS FROM sales_orders LIKE 'deal_path'")->fetch();
        } catch (\Throwable $e) {
            $v = false;
        }
        return $v;
    }
}
