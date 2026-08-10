<?php
namespace App\Models;

use App\Core\Model;

/**
 * PurchaseRequest - GDP Internal Purchase Request / Internal PO
 * Spec: 06-orders-dispatch.md §6.3 - internal traceability even when real order placed by phone/email/text/web portal
 * Distinct from legacy purchase_orders but similar pattern, adds order_method + file uploads for confirmation/invoice
 */
class PurchaseRequest extends Model
{
    public const STATUSES = [
        'draft'          => 'Draft',
        'ordered'        => 'Ordered',
        'part_received'  => 'Part Received',
        'fully_received' => 'Fully Received',
        'cancelled'      => 'Cancelled',
        'void'           => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. part/fully_received also set by GRN. */
    public const TRANSITIONS = [
        'draft'         => ['ordered', 'cancelled'],
        'ordered'       => ['part_received', 'cancelled'],
        'part_received' => ['fully_received', 'cancelled'],
    ];

    public const CREATE_STATUSES = [
        'draft'   => 'Draft',
        'ordered' => 'Ordered',
    ];

    public const ORDER_METHODS = [
        'phone'      => 'Phone',
        'email'      => 'Email',
        'text'       => 'Text / SMS',
        'web_portal' => 'Web Portal',
        'sales_rep'  => 'Sales Rep',
        'other'      => 'Other',
    ];

    private function buildWhere(array $filters): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['q'])) {
            $like = "%{$filters['q']}%";
            $where[] = "(pr.request_number LIKE ? OR s.company_name LIKE ? OR pr.notes LIKE ?)";
            $params = array_merge($params, [$like, $like, $like]);
        }
        if (!empty($filters['supplier_id'])) {
            $where[] = "pr.supplier_id = ?";
            $params[] = (int)$filters['supplier_id'];
        }
        if (!empty($filters['status']) && isset(self::STATUSES[$filters['status']])) {
            $where[] = "pr.status = ?";
            $params[] = $filters['status'];
        } elseif (empty($filters['include_void'])) {
            $where[] = "pr.status <> 'void'";
        }
        if (!empty($filters['order_method']) && isset(self::ORDER_METHODS[$filters['order_method']])) {
            $where[] = "pr.order_method = ?";
            $params[] = $filters['order_method'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = "pr.order_date >= ?";
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = "pr.order_date <= ?";
            $params[] = $filters['date_to'];
        }
        if (!empty($filters['site_id'])) {
            $where[] = "pr.site_id = ?";
            $params[] = (int)$filters['site_id'];
        }
        $scope = \App\Helpers\Auth::siteScopeSql('pr.site_id');
        $where[] = $scope['sql'];
        $params = array_merge($params, $scope['params']);

        return [$where, $params];
    }

    private const BASE_SELECT = "SELECT pr.*, s.company_name AS supplier_name, s.city AS supplier_city,
                u1.name AS ordered_by_name, u2.name AS created_by_name, sp.site_name, sp.site_code
         FROM purchase_requests pr
         LEFT JOIN suppliers s ON s.id = pr.supplier_id
         LEFT JOIN users u1 ON u1.id = pr.ordered_by
         LEFT JOIN users u2 ON u2.id = pr.created_by
         LEFT JOIN site_profiles sp ON sp.id = pr.site_id";

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);

        $cnt = $this->db->prepare("SELECT COUNT(*) FROM purchase_requests pr LEFT JOIN suppliers s ON s.id = pr.supplier_id {$wsql}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY pr.order_date DESC, pr.id DESC LIMIT {$perPage} OFFSET {$offset}");
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function exportRows(array $filters): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY pr.order_date DESC");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM purchase_requests WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT pr.*, s.company_name AS supplier_name, s.address AS supplier_address, s.city AS supplier_city, s.postcode AS supplier_postcode,
                    s.phone AS supplier_phone, s.email AS supplier_email,
                    u1.name AS ordered_by_name, u2.name AS created_by_name, sp.site_name, sp.site_code
             FROM purchase_requests pr
             LEFT JOIN suppliers s ON s.id = pr.supplier_id
             LEFT JOIN users u1 ON u1.id = pr.ordered_by
             LEFT JOIN users u2 ON u2.id = pr.created_by
             LEFT JOIN site_profiles sp ON sp.id = pr.site_id
             WHERE pr.id = ?"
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

    public function items(int $requestId): array
    {
        $stmt = $this->db->prepare(
            "SELECT pri.*, p.name AS product_name_full, p.sku,
                    " . Product::AVAILABLE_QTY_SQL . " AS current_stock,
                    " . Product::AVAILABLE_QTY_SQL . " AS available_qty
             FROM purchase_request_items pri
             LEFT JOIN products p ON p.id = pri.product_id
             WHERE pri.purchase_request_id = ? AND COALESCE(pri.status,'active')<>'void' ORDER BY pri.id"
        );
        $stmt->execute([$requestId]);
        return $stmt->fetchAll();
    }

    public function itemsRaw(int $requestId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM purchase_request_items WHERE purchase_request_id = ? AND COALESCE(status,'active')<>'void' ORDER BY id");
        $stmt->execute([$requestId]);
        return $stmt->fetchAll();
    }

    public function activeSuppliers(): array
    {
        return $this->db->query("SELECT id, company_name, city, default_payment_terms_code FROM suppliers WHERE status = 'active' ORDER BY company_name")->fetchAll();
    }

    public function activeProducts(): array
    {
        return (new Product())->activeWithAvailableQty();
    }

    public function create(array $d, array $items, int $createdBy): int
    {
        $d = $this->applySiteId($d);
        $subtotal = 0;
        $vatAmount = 0;
        foreach ($items as $it) {
            $subtotal += (float)$it['lt'];
            $vatAmount += round((float)$it['lt'] * ((float)$it['vr'] / 100), 2);
        }
        $total = round($subtotal + $vatAmount, 2);
        $requestNumber = $this->nextRequestNumber();

        $stmt = $this->db->prepare(
            "INSERT INTO purchase_requests
                (request_number, supplier_id, sales_order_id, order_method, order_date, expected_delivery_date, status, payment_terms_code, payment_terms_days, payment_terms_label, payment_due_date, ordered_by,
                 supplier_confirmation_file, supplier_invoice_file, subtotal, vat_amount, total_amount, notes, created_by, site_id)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        try {
            $stmt->execute([
                $requestNumber,
                $d['supplier_id'],
                !empty($d['sales_order_id']) ? (int)$d['sales_order_id'] : null,
                $d['order_method'],
                $d['order_date'],
                $d['expected_delivery_date'] ?: null,
                $d['status'],
                $d['payment_terms_code'],
                $d['payment_terms_days'],
                $d['payment_terms_label'],
                $d['payment_due_date'] ?: null,
                $d['ordered_by'] ?: null,
                $d['supplier_confirmation_file'] ?: null,
                $d['supplier_invoice_file'] ?: null,
                $subtotal,
                $vatAmount,
                $total,
                $d['notes'] ?: null,
                $createdBy,
                $d['site_id'],
            ]);
        } catch (\Throwable $e) {
            $stmt = $this->db->prepare(
                "INSERT INTO purchase_requests
                    (request_number, supplier_id, order_method, order_date, expected_delivery_date, status, ordered_by,
                     supplier_confirmation_file, supplier_invoice_file, subtotal, vat_amount, total_amount, notes, created_by, site_id)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
            );
            $stmt->execute([
                $requestNumber,
                $d['supplier_id'],
                $d['order_method'],
                $d['order_date'],
                $d['expected_delivery_date'] ?: null,
                $d['status'],
                $d['ordered_by'] ?: null,
                $d['supplier_confirmation_file'] ?: null,
                $d['supplier_invoice_file'] ?: null,
                $subtotal,
                $vatAmount,
                $total,
                $d['notes'] ?: null,
                $createdBy,
                $d['site_id'],
            ]);
        }
        $requestId = (int)$this->db->lastInsertId();

        $itemStmt = $this->db->prepare(
            "INSERT INTO purchase_request_items
                (purchase_request_id, product_id, product_name, quantity_ordered, quantity_received,
                 list_price, unit_price, discount_percent, rebate_per_unit, net_unit_cost, vat_rate, line_total, notes)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        foreach ($items as $it) {
            try {
                $itemStmt->execute([
                    $requestId,
                    $it['product_id'] ?: null,
                    $it['product_name'],
                    $it['quantity_ordered'],
                    $it['quantity_received'] ?? 0,
                    $it['list_price'] ?? $it['unit_price'],
                    $it['unit_price'],
                    $it['discount_percent'] ?? 0,
                    $it['rebate_per_unit'] ?? 0,
                    $it['net_unit_cost'] ?? $it['unit_price'],
                    $it['vat_rate'],
                    $it['line_total'],
                    $it['notes'] ?? null,
                ]);
            } catch (\Throwable $e) {
                $legacy = $this->db->prepare(
                    "INSERT INTO purchase_request_items
                        (purchase_request_id, product_id, product_name, quantity_ordered, quantity_received, unit_price, vat_rate, line_total, notes)
                     VALUES (?,?,?,?,?,?,?,?,?)"
                );
                $legacy->execute([
                    $requestId,
                    $it['product_id'] ?: null,
                    $it['product_name'],
                    $it['quantity_ordered'],
                    $it['quantity_received'] ?? 0,
                    $it['unit_price'],
                    $it['vat_rate'],
                    $it['line_total'],
                    $it['notes'] ?? null,
                ]);
            }
        }

        return $requestId;
    }

    public function update(int $id, array $d, array $items): void
    {
        $d = $this->applySiteId($d);
        $subtotal = 0;
        $vatAmount = 0;
        foreach ($items as $it) {
            $subtotal += (float)$it['lt'];
            $vatAmount += round((float)$it['lt'] * ((float)$it['vr'] / 100), 2);
        }
        $total = round($subtotal + $vatAmount, 2);

        $stmt = $this->db->prepare(
            "UPDATE purchase_requests SET
                supplier_id=?, order_method=?, order_date=?, expected_delivery_date=?, status=?, payment_terms_code=?, payment_terms_days=?, payment_terms_label=?, payment_due_date=?, ordered_by=?,
                supplier_confirmation_file=?, supplier_invoice_file=?, subtotal=?, vat_amount=?, total_amount=?, notes=?, site_id=?
             WHERE id=?"
        );
        $stmt->execute([
            $d['supplier_id'],
            $d['order_method'],
            $d['order_date'],
            $d['expected_delivery_date'] ?: null,
            $d['status'],
            $d['payment_terms_code'],
            $d['payment_terms_days'],
            $d['payment_terms_label'],
            $d['payment_due_date'] ?: null,
            $d['ordered_by'] ?: null,
            $d['supplier_confirmation_file'] ?: null,
            $d['supplier_invoice_file'] ?: null,
            $subtotal,
            $vatAmount,
            $total,
            $d['notes'] ?: null,
            $d['site_id'],
            $id,
        ]);

        // Soft-void prior active lines, then INSERT new active rows (no hard DELETE)
        try {
            $this->db->prepare(
                "UPDATE purchase_request_items SET status='void' WHERE purchase_request_id=? AND COALESCE(status,'active')<>'void'"
            )->execute([$id]);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Hard delete disabled for purchase request line items. Soft-void requires status column (migration 182).');
        }
        $itemStmt = $this->db->prepare(
            "INSERT INTO purchase_request_items
                (purchase_request_id, product_id, product_name, quantity_ordered, quantity_received,
                 list_price, unit_price, discount_percent, rebate_per_unit, net_unit_cost, vat_rate, line_total, notes)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        foreach ($items as $it) {
            try {
                $itemStmt->execute([
                    $id,
                    $it['product_id'] ?: null,
                    $it['product_name'],
                    $it['quantity_ordered'],
                    $it['quantity_received'] ?? 0,
                    $it['list_price'] ?? $it['unit_price'],
                    $it['unit_price'],
                    $it['discount_percent'] ?? 0,
                    $it['rebate_per_unit'] ?? 0,
                    $it['net_unit_cost'] ?? $it['unit_price'],
                    $it['vat_rate'],
                    $it['line_total'],
                    $it['notes'] ?? null,
                ]);
            } catch (\Throwable $e) {
                $legacy = $this->db->prepare(
                    "INSERT INTO purchase_request_items
                        (purchase_request_id, product_id, product_name, quantity_ordered, quantity_received, unit_price, vat_rate, line_total, notes)
                     VALUES (?,?,?,?,?,?,?,?,?)"
                );
                $legacy->execute([
                    $id,
                    $it['product_id'] ?: null,
                    $it['product_name'],
                    $it['quantity_ordered'],
                    $it['quantity_received'] ?? 0,
                    $it['unit_price'],
                    $it['vat_rate'],
                    $it['line_total'],
                    $it['notes'] ?? null,
                ]);
            }
        }
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for purchase requests. Use Void with a mandatory reason.');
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
            return ['ok' => false, 'message' => 'Purchase Request not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['fully_received', 'cancelled', 'void'], true)) {
            return ['ok' => false, 'message' => "Request is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextStatuses($from, $row);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        if ($to === 'ordered' && empty($row['supplier_id'])) {
            return ['ok' => false, 'message' => 'Supplier is required before marking ordered.', 'from' => $from, 'to' => $to];
        }
        if ($to === 'fully_received') {
            $items = $this->itemsRaw($id);
            if (empty($items)) {
                return ['ok' => false, 'message' => 'Line items required.', 'from' => $from, 'to' => $to];
            }
        }

        $sets = ['status=?'];
        $params = [$to];
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'purchase_requests' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE purchase_requests SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status advanced from ' . $from . ' to ' . $to . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    private function nextRequestNumber(): string
    {
        $year = date('Y');
        $stmt = $this->db->prepare("SELECT request_number FROM purchase_requests WHERE request_number LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute(["PR-{$year}-%"]);
        $last = $stmt->fetchColumn();
        if ($last && preg_match('/PR-\d{4}-(\d+)/', $last, $m)) {
            $next = (int)$m[1] + 1;
        } else {
            $cnt = (int)$this->db->query("SELECT COUNT(*) FROM purchase_requests")->fetchColumn();
            $next = $cnt + 1;
        }
        return sprintf('PR-%s-%04d', $year, $next);
    }

    public function kpis(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('site_id');
        $run = function (string $extra) use ($scope): int {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM purchase_requests WHERE {$extra} AND {$scope['sql']}");
            $stmt->execute($scope['params']);
            return (int)$stmt->fetchColumn();
        };
        return [
            'total'         => $run('1=1'),
            'draft'         => $run("status = 'draft'"),
            'ordered'       => $run("status = 'ordered'"),
            'part_received' => $run("status = 'part_received'"),
            'fully_received'=> $run("status = 'fully_received'"),
        ];
    }
}
