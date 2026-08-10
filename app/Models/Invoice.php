<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Legacy invoices register — SoftLifecycle void.
 * Path draft→pending→paid; overdue branch from pending.
 * Primary UI redirects to supplier_invoices; CRUD may remain.
 * Do not confuse with SupplierInvoice / CustomerInvoice.
 */
class Invoice extends Model
{
    public const STATUSES = [
        'draft' => 'Draft',
        'pending' => 'Pending',
        'paid' => 'Paid',
        'overdue' => 'Overdue',
        'void' => 'Void',
    ];

    /** Forward path + overdue branch. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'draft' => ['pending'],
        'pending' => ['paid', 'overdue'],
        'overdue' => ['paid', 'pending'],
    ];

    public const CREATE_STATUSES = [
        'draft' => 'Draft',
    ];

    /**
     * Build the shared WHERE clause + params for the invoices list filters.
     */
    private function buildWhere(array $filters): array
    {
        $where  = [];
        $params = [];

        if (!empty($filters['status']) && in_array($filters['status'], ['draft','pending','paid','overdue','void'], true)) {
            $where[]  = 'i.status = ?';
            $params[] = $filters['status'];
        } elseif (empty($filters['include_void'])) {
            $where[] = "i.status <> 'void'";
        }
        if (!empty($filters['date_from'])) {
            $where[]  = 'i.invoice_date >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[]  = 'i.invoice_date <= ?';
            $params[] = $filters['date_to'];
        }
        if (!empty($filters['supplier_id'])) {
            $where[]  = 'i.supplier_id = ?';
            $params[] = $filters['supplier_id'];
        }
        if (!empty($filters['site_id'])) {
            $where[]  = 'i.site_id = ?';
            $params[] = (int)$filters['site_id'];
        }
        $scope = \App\Helpers\Auth::siteScopeSql('i.site_id');
        $where[] = $scope['sql'];
        $params = array_merge($params, $scope['params']);

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        return [$whereSql, $params];
    }

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$whereSql, $params] = $this->buildWhere($filters);

        $cnt = $this->db->prepare("SELECT COUNT(*) FROM invoices i {$whereSql}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(
            "SELECT i.*, s.company_name, sp.site_name, sp.site_code
             FROM invoices i
             LEFT JOIN suppliers s ON s.id = i.supplier_id
             LEFT JOIN site_profiles sp ON sp.id = i.site_id
             {$whereSql}
             ORDER BY i.created_at DESC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT i.*, s.company_name, sp.site_name, sp.site_code
             FROM invoices i
             LEFT JOIN suppliers s ON s.id = i.supplier_id
             LEFT JOIN site_profiles sp ON sp.id = i.site_id
             WHERE i.id = ?"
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

    public function sumFilteredTotal(array $filters): float
    {
        [$whereSql, $params] = $this->buildWhere($filters);
        $stmt = $this->db->prepare("SELECT COALESCE(SUM(total_amount),0) FROM invoices i {$whereSql}");
        $stmt->execute($params);
        return (float)$stmt->fetchColumn();
    }

    public function getItems(int $invoiceId): array
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? AND COALESCE(status,'active')<>'void' ORDER BY id");
            $stmt->execute([$invoiceId]);
            return $stmt->fetchAll();
        } catch (\Throwable $e) {
            $stmt = $this->db->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id");
            $stmt->execute([$invoiceId]);
            return $stmt->fetchAll();
        }
    }

    private function hasStatusChangedAt(): bool
    {
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'invoices' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            return (int)$col > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Create an invoice + its line items in a single transaction.
     * $items is an array of ['pn'=>, 'qty'=>, 'up'=>, 'vr'=>, 'lt'=>].
     * Returns the new invoice id.
     */
    public function create(array $d, array $items, int $createdBy): int
    {
        $subtotal  = 0;
        $vatAmount = 0;
        foreach ($items as $item) {
            $subtotal  += $item['lt'];
            $vatAmount += round($item['lt'] * ($item['vr'] / 100), 2);
        }
        $totalAmount   = round($subtotal + $vatAmount, 2);
        $invoiceNumber = nextInvoiceNumber();

        $status = $d['status'] ?? 'draft';
        if (!isset(self::CREATE_STATUSES[$status])) {
            $status = 'draft';
        }

        $this->db->beginTransaction();
        try {
            $d = $this->applySiteId($d);
            if ($this->hasStatusChangedAt()) {
                $ins = $this->db->prepare(
                    "INSERT INTO invoices
                     (invoice_number, supplier_id, invoice_date, due_date, status, status_changed_at, notes, subtotal, vat_amount, total_amount, created_by, site_id)
                     VALUES (?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?)"
                );
                $ins->execute([
                    $invoiceNumber, $d['supplier_id'], $d['invoice_date'], $d['due_date'],
                    $status, $d['notes'], $subtotal, $vatAmount, $totalAmount,
                    $createdBy, $d['site_id'],
                ]);
            } else {
                $ins = $this->db->prepare(
                    "INSERT INTO invoices
                     (invoice_number, supplier_id, invoice_date, due_date, status, notes, subtotal, vat_amount, total_amount, created_by, site_id)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $ins->execute([
                    $invoiceNumber, $d['supplier_id'], $d['invoice_date'], $d['due_date'],
                    $status, $d['notes'], $subtotal, $vatAmount, $totalAmount,
                    $createdBy, $d['site_id'],
                ]);
            }
            $invoiceId = (int)$this->db->lastInsertId();

            $itemStmt = $this->db->prepare(
                "INSERT INTO invoice_items (invoice_id, product_name, quantity, unit_price, vat_rate, line_total)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            foreach ($items as $item) {
                $itemStmt->execute([$invoiceId, $item['pn'], $item['qty'], $item['up'], $item['vr'], $item['lt']]);
            }

            $this->db->commit();
            return $invoiceId;
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Update an invoice + replace its line items in a single transaction.
     */
    public function update(int $id, array $d, array $items): void
    {
        $subtotal  = 0;
        $vatAmount = 0;
        foreach ($items as $item) {
            $subtotal  += $item['lt'];
            $vatAmount += round($item['lt'] * ($item['vr'] / 100), 2);
        }
        $totalAmount = round($subtotal + $vatAmount, 2);

        $prev = $this->find($id);
        $status = $d['status'] ?? null;
        if ($status === null || $status === '') {
            $status = $prev['status'] ?? 'draft';
        }

        $this->db->beginTransaction();
        try {
            $d = $this->applySiteId($d);
            $sets = 'supplier_id=?, invoice_date=?, due_date=?, status=?, notes=?, subtotal=?, vat_amount=?, total_amount=?, site_id=?';
            $params = [
                $d['supplier_id'], $d['invoice_date'], $d['due_date'], $status,
                $d['notes'], $subtotal, $vatAmount, $totalAmount, $d['site_id'],
            ];
            if ($this->hasStatusChangedAt() && ($prev['status'] ?? '') !== $status) {
                $sets .= ', status_changed_at=NOW()';
            }
            $params[] = $id;
            $this->db->prepare("UPDATE invoices SET {$sets} WHERE id=?")->execute($params);

            try {
                $this->db->prepare(
                    "UPDATE invoice_items SET status='void' WHERE invoice_id=? AND COALESCE(status,'active')<>'void'"
                )->execute([$id]);
            } catch (\Throwable $e) {
                throw new \RuntimeException('Hard delete disabled for legacy invoice line items. Soft-void requires status column (migration 185).');
            }

            $itemStmt = $this->db->prepare(
                "INSERT INTO invoice_items (invoice_id, product_name, quantity, unit_price, vat_rate, line_total)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            foreach ($items as $item) {
                $itemStmt->execute([$id, $item['pn'], $item['qty'], $item['up'], $item['vr'], $item['lt']]);
            }

            $this->db->commit();
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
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
     * @return array{ok:bool,message:string,from:?string,to:?string,requires_esign:bool}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Invoice not found.', 'from' => null, 'to' => null, 'requires_esign' => false];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['paid', 'void'], true)) {
            return ['ok' => false, 'message' => "Invoice is {$from}; status cannot advance.", 'from' => $from, 'to' => null, 'requires_esign' => false];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to, 'requires_esign' => false];
        }
        if ($to === 'pending' && empty($row['supplier_id'])) {
            return ['ok' => false, 'message' => 'Supplier is required before marking pending.', 'from' => $from, 'to' => $to, 'requires_esign' => false];
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($this->hasStatusChangedAt()) {
            $sets[] = 'status_changed_at=NOW()';
        }
        $params[] = $id;
        $this->db->prepare('UPDATE invoices SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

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
            return ['ok' => false, 'message' => 'Invoice not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Invoice is already void.'];
        }
        return SoftLifecycle::void(
            'invoices',
            $id,
            $reason,
            'Invoices',
            'invoice',
            $row['invoice_number'] ?? ('#' . $id)
        );
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for invoices. Use SoftLifecycle::void() with a mandatory reason.');
    }
}
