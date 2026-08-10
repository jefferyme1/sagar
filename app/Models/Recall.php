<?php
namespace App\Models;

use App\Core\Model;

class Recall extends Model
{
    public const CLASSES = [
        'class_1' => 'Class 1 - Life threatening / serious risk',
        'class_2' => 'Class 2 - Patient harm possible',
        'class_3' => 'Class 3 - Low risk / unlikely harm',
        'company_led' => 'Company-led / precautionary',
        'mock' => 'Mock Recall / Test',
    ];

    public const STATUSES = [
        'open' => 'Open',
        'tracing' => 'Tracing',
        'customer_contact' => 'Customer Contact',
        'returns_pending' => 'Returns Pending',
        'capa_required' => 'CAPA Required',
        'closed' => 'Closed',
        'void' => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'open'             => ['tracing'],
        'tracing'          => ['customer_contact'],
        'customer_contact' => ['returns_pending', 'capa_required'],
        'returns_pending'  => ['capa_required', 'closed'],
        'capa_required'    => ['closed'],
    ];

    public const CREATE_STATUSES = [
        'open'    => 'Open',
        'tracing' => 'Tracing',
    ];

    public const CONTACT_STATUSES = [
        'pending' => 'Pending',
        'contacted' => 'Contacted',
        'acknowledged' => 'Acknowledged',
        'no_stock' => 'No Stock Held',
        'returned' => 'Returned',
        'escalated' => 'Escalated',
    ];

    private const BASE_SELECT = "SELECT r.*, p.name AS product_name, p.sku, p.generic_name, p.brand, p.manufacturer,
                    sb.batch_number AS current_batch_number, sb.quantity_received, sb.quantity_available, sb.status AS batch_status,
                    s.company_name AS supplier_name, s.email AS supplier_email, s.phone AS supplier_phone,
                    c.capa_number, u.name AS assigned_to_name, cu.name AS created_by_name,
                    rfr.run_number AS finder_run_number, sp.site_name
             FROM recalls r
             LEFT JOIN products p ON p.id = r.product_id
             LEFT JOIN stock_batches sb ON sb.id = r.batch_id
             LEFT JOIN suppliers s ON s.id = r.supplier_id
             LEFT JOIN capas c ON c.id = r.capa_id
             LEFT JOIN users u ON u.id = r.assigned_to
             LEFT JOIN users cu ON cu.id = r.created_by
             LEFT JOIN recall_finder_runs rfr ON rfr.id = r.finder_run_id
             LEFT JOIN site_profiles sp ON sp.id = r.site_id";

    private function buildWhere(array $filters): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['q'])) {
            $like = '%' . $filters['q'] . '%';
            $where[] = "(r.recall_number LIKE ? OR r.recall_reference LIKE ? OR p.name LIKE ? OR r.batch_number LIKE ? OR r.source_of_recall LIKE ?)";
            array_push($params, $like, $like, $like, $like, $like);
        }
        if (!empty($filters['status']) && isset(self::STATUSES[$filters['status']])) {
            $where[] = 'r.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['class']) && isset(self::CLASSES[$filters['class']])) {
            $where[] = 'r.recall_class = ?';
            $params[] = $filters['class'];
        }
        if (!empty($filters['product_id'])) {
            $where[] = 'r.product_id = ?';
            $params[] = (int)$filters['product_id'];
        }
        if (!empty($filters['site_id'])) {
            $where[] = 'r.site_id = ?';
            $params[] = (int)$filters['site_id'];
        }
        $scope = \App\Helpers\Auth::siteScopeSql('r.site_id');
        $where[] = $scope['sql'];
        $params = array_merge($params, $scope['params']);
        return [$where, $params];
    }

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);
        $cnt = $this->db->prepare("SELECT COUNT(*) FROM recalls r LEFT JOIN products p ON p.id = r.product_id {$wsql}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();
        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY r.date_received DESC, r.id DESC LIMIT {$perPage} OFFSET {$offset}");
        $stmt->execute($params);
        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function exportRows(array $filters): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY r.date_received DESC, r.id DESC");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM recalls WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $stmt = $this->db->prepare(self::BASE_SELECT . ' WHERE r.id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function contacts(int $recallId): array
    {
        $stmt = $this->db->prepare("SELECT rc.*, c.customer_name, c.quality_recall_email, c.main_contact_name, c.main_contact_phone,
                    so.order_number, d.dispatch_number
             FROM recall_customer_contacts rc
             LEFT JOIN customers c ON c.id = rc.customer_id
             LEFT JOIN sales_orders so ON so.id = rc.sales_order_id
             LEFT JOIN dispatches d ON d.id = rc.dispatch_id
             WHERE rc.recall_id = ? AND COALESCE(rc.status,'active')<>'void'
             ORDER BY c.customer_name, rc.id");
        $stmt->execute([$recallId]);
        return $stmt->fetchAll();
    }

    public function batchesForProduct(int $productId): array
    {
        $stmt = $this->db->prepare("SELECT sb.*, p.name AS product_name, p.sku, s.company_name AS supplier_name
             FROM stock_batches sb
             LEFT JOIN products p ON p.id = sb.product_id
             LEFT JOIN suppliers s ON s.id = sb.supplier_id
             WHERE sb.product_id = ?
             ORDER BY sb.expiry_date ASC, sb.batch_number");
        $stmt->execute([$productId]);
        return $stmt->fetchAll();
    }

    public function activeProducts(): array
    {
        return $this->db->query("SELECT id, name, sku FROM products WHERE status = 'active' ORDER BY name")->fetchAll();
    }

    public function allBatches(): array
    {
        return $this->db->query("SELECT sb.*, p.name AS product_name, p.sku, s.company_name AS supplier_name FROM stock_batches sb LEFT JOIN products p ON p.id = sb.product_id LEFT JOIN suppliers s ON s.id = sb.supplier_id ORDER BY p.name, sb.expiry_date ASC, sb.batch_number")->fetchAll();
    }

    public function users(): array
    {
        return $this->db->query("SELECT id, name FROM users ORDER BY name")->fetchAll();
    }

    public function sites(): array
    {
        try {
            return $this->db->query('SELECT id, site_name FROM site_profiles ORDER BY site_name')->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function capas(): array
    {
        return $this->db->query("SELECT id, capa_number, title FROM capas ORDER BY id DESC LIMIT 100")->fetchAll();
    }

    public function batchTrace(int $batchId): array
    {
        $stmt = $this->db->prepare("SELECT sb.*, p.name AS product_name, p.sku, p.generic_name, p.brand, p.manufacturer,
                    s.company_name AS supplier_name, s.email AS supplier_email, s.phone AS supplier_phone,
                    pr.request_number, gr.receiving_number
             FROM stock_batches sb
             LEFT JOIN products p ON p.id = sb.product_id
             LEFT JOIN suppliers s ON s.id = sb.supplier_id
             LEFT JOIN goods_receiving_items gri ON gri.product_id = sb.product_id AND gri.batch_number = sb.batch_number AND COALESCE(gri.status,'active')<>'void'
             LEFT JOIN goods_receivings gr ON gr.id = gri.goods_receiving_id
             LEFT JOIN purchase_requests pr ON pr.id = gr.purchase_request_id
             WHERE sb.id = ?
             LIMIT 1");
        $stmt->execute([$batchId]);
        $batch = $stmt->fetch() ?: [];
        if ($batch) {
            $batch['customers'] = $this->customerRowsForBatch($batchId);
        }
        return $batch;
    }

    public function customerRowsForBatch(int $batchId): array
    {
        $stmt = $this->db->prepare("SELECT di.batch_id, di.product_id, di.batch_number, di.expiry_date,
                    d.id AS dispatch_id, d.dispatch_number, d.dispatch_date, d.collection_date, d.status AS dispatch_status,
                    so.id AS sales_order_id, so.order_number, so.customer_po_number,
                    c.id AS customer_id, c.customer_name, c.main_contact_name, c.main_contact_phone, c.quality_recall_email,
                    SUM(di.quantity_dispatched) AS quantity_supplied
             FROM dispatch_items di
             JOIN dispatches d ON d.id = di.dispatch_id
             LEFT JOIN sales_orders so ON so.id = d.sales_order_id
             LEFT JOIN customers c ON c.id = d.customer_id
             WHERE di.batch_id = ? AND d.status IN ('dispatched','collected','delivered') AND COALESCE(di.status,'active')<>'void'
             GROUP BY di.batch_id, di.product_id, di.batch_number, di.expiry_date, d.id, d.dispatch_number, d.dispatch_date, d.collection_date, d.status, so.id, so.order_number, so.customer_po_number, c.id, c.customer_name, c.main_contact_name, c.main_contact_phone, c.quality_recall_email
             ORDER BY d.dispatch_date ASC, d.id ASC");
        $stmt->execute([$batchId]);
        return $stmt->fetchAll();
    }

    public function openRecallForBatch(int $batchId): ?array
    {
        $s = $this->db->prepare(
            "SELECT id, recall_number, status FROM recalls
             WHERE batch_id=? AND status NOT IN ('void')
             ORDER BY id DESC LIMIT 1"
        );
        $s->execute([$batchId]);
        return $s->fetch() ?: null;
    }

    public function create(array $d, int $createdBy): int
    {
        $batch = $this->batchTrace((int)$d['batch_id']);
        if (!$batch) {
            throw new \RuntimeException('Selected batch not found.');
        }
        $existing = $this->openRecallForBatch((int)$batch['id']);
        if ($existing && ($d['recall_class'] ?? '') !== 'mock') {
            throw new \RuntimeException(
                "An open recall already exists for this batch ({$existing['recall_number']}). Open that case or void it first."
            );
        }
        $finderRunId = !empty($d['finder_run_id']) ? (int)$d['finder_run_id'] : null;
        $number = $this->nextRecallNumber();
        $qtyPurchased = (float)($batch['quantity_received'] ?? 0);
        $qtyStock = (float)($batch['quantity_available'] ?? 0);
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("INSERT INTO recalls (recall_number, recall_reference, product_id, batch_id, batch_number, expiry_date, recall_class, source_of_recall, date_received, quantity_in_stock, quantity_purchased, supplier_id, purchase_date, status, returned_quantity, remaining_quantity, final_closure, capa_id, finder_run_id, assigned_to, site_id, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                $number, $d['recall_reference'] ?: null, $batch['product_id'], $batch['id'], $batch['batch_number'], $batch['expiry_date'],
                $d['recall_class'], $d['source_of_recall'], $d['date_received'], $qtyStock, $qtyPurchased, $batch['supplier_id'] ?: null,
                $batch['purchase_date'] ?: null, $d['status'], (float)($d['returned_quantity'] ?: 0), (float)($d['remaining_quantity'] ?: $qtyStock),
                $d['final_closure'] ?: null, $d['capa_id'] ?: null, $finderRunId, $d['assigned_to'] ?: null,
                !empty($d['site_id']) ? (int)$d['site_id'] : null, $createdBy,
            ]);
            $id = (int)$this->db->lastInsertId();
            $this->insertCustomerContacts($id, (int)$batch['id']);
            $this->markBatchRecalled((int)$batch['id'], $number, $d['source_of_recall'], $createdBy);
            if ($finderRunId) {
                try {
                    $this->db->prepare(
                        "UPDATE recall_finder_runs SET recall_id=? WHERE id=? AND (recall_id IS NULL OR recall_id=0) AND COALESCE(status,'active') <> 'void'"
                    )->execute([$id, $finderRunId]);
                } catch (\Throwable $e) {
                    $this->db->prepare('UPDATE recall_finder_runs SET recall_id=? WHERE id=? AND (recall_id IS NULL OR recall_id=0)')
                        ->execute([$id, $finderRunId]);
                }
            }
            $this->db->commit();
            return $id;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function update(int $id, array $d, int $updatedBy): void
    {
        $old = $this->find($id);
        if (!$old) {
            throw new \RuntimeException('Recall not found.');
        }
        $batch = $this->batchTrace((int)$d['batch_id']);
        if (!$batch) {
            throw new \RuntimeException('Selected batch not found.');
        }
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("UPDATE recalls SET recall_reference=?, product_id=?, batch_id=?, batch_number=?, expiry_date=?, recall_class=?, source_of_recall=?, date_received=?, quantity_in_stock=?, quantity_purchased=?, supplier_id=?, purchase_date=?, status=?, returned_quantity=?, remaining_quantity=?, final_closure=?, capa_id=?, assigned_to=?, site_id=? WHERE id=?");
            $stmt->execute([
                $d['recall_reference'] ?: null, $batch['product_id'], $batch['id'], $batch['batch_number'], $batch['expiry_date'], $d['recall_class'],
                $d['source_of_recall'], $d['date_received'], (float)($d['quantity_in_stock'] ?: $batch['quantity_available']), (float)($d['quantity_purchased'] ?: $batch['quantity_received']),
                $batch['supplier_id'] ?: null, $batch['purchase_date'] ?: null, $d['status'], (float)($d['returned_quantity'] ?: 0), (float)($d['remaining_quantity'] ?: 0),
                $d['final_closure'] ?: null, $d['capa_id'] ?: null, $d['assigned_to'] ?: null,
                !empty($d['site_id']) ? (int)$d['site_id'] : null, $id,
            ]);
            if ((int)$old['batch_id'] !== (int)$batch['id']) {
                $this->softVoidCustomerContacts($id, 'Customer contacts re-linked after batch change on recall');
                $this->insertCustomerContacts($id, (int)$batch['id']);
                $this->markBatchRecalled((int)$batch['id'], $old['recall_number'], $d['source_of_recall'], $updatedBy);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function updateContact(int $contactId, array $d): void
    {
        $stmt = $this->db->prepare("UPDATE recall_customer_contacts SET contact_status=?, contacted_at=?, returned_quantity=?, remaining_quantity=?, notes=? WHERE id=?");
        $stmt->execute([$d['contact_status'], $d['contacted_at'] ?: null, (float)($d['returned_quantity'] ?: 0), (float)($d['remaining_quantity'] ?: 0), $d['notes'] ?: null, $contactId]);
        $this->recalculateTotals((int)$this->db->query('SELECT recall_id FROM recall_customer_contacts WHERE id=' . (int)$contactId)->fetchColumn());
    }

    public function recalculateTotals(int $recallId): void
    {
        if (!$recallId) { return; }
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(returned_quantity),0) AS returned, COALESCE(SUM(remaining_quantity),0) AS remaining
             FROM recall_customer_contacts WHERE recall_id = ? AND COALESCE(status,'active')<>'void'"
        );
        $stmt->execute([$recallId]);
        $tot = $stmt->fetch() ?: ['returned' => 0, 'remaining' => 0];
        $this->db->prepare('UPDATE recalls SET returned_quantity=?, remaining_quantity=? WHERE id=?')->execute([(float)$tot['returned'], (float)$tot['remaining'], $recallId]);
    }

    /** Soft-void active customer contacts (never hard DELETE). */
    private function softVoidCustomerContacts(int $recallId, string $reason): void
    {
        try {
            $hasTs = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='recall_customer_contacts' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
            $ts = $hasTs ? ', status_changed_at=NOW()' : '';
            $this->db->prepare(
                "UPDATE recall_customer_contacts SET status='void', void_reason=?{$ts}
                 WHERE recall_id=? AND COALESCE(status,'active')<>'void'"
            )->execute([$reason, $recallId]);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Hard delete disabled for recall customer contacts. Soft-void requires status column (migration 191).');
        }
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for Recalls. Use Void.');
    }

    public function allowedNextStatuses(string $from, ?array $row = null): array
    {
        $next = self::TRANSITIONS[$from] ?? [];
        // Class 1/2 cannot skip CAPA path (mock may close from returns_pending)
        if ($from === 'returns_pending' && $row) {
            $class = (string)($row['recall_class'] ?? '');
            if (in_array($class, ['class_1', 'class_2'], true)) {
                $next = array_values(array_filter($next, static fn ($s) => $s !== 'closed'));
            }
        }
        return $next;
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
        $rec = $this->find($id);
        if (!$rec) {
            return ['ok' => false, 'message' => 'Recall not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$rec['status'];
        if (in_array($from, ['closed', 'void'], true)) {
            return ['ok' => false, 'message' => "Recall is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextStatuses($from, $rec);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        if ($to === 'closed') {
            $closure = trim((string)($extra['final_closure'] ?? $rec['final_closure'] ?? ''));
            if ($closure === '') {
                return ['ok' => false, 'message' => 'Final closure notes are required before closing.', 'from' => $from, 'to' => $to];
            }
            if ($from === 'capa_required' && !empty($rec['capa_id'])) {
                try {
                    $st = $this->db->prepare('SELECT status FROM capas WHERE id=?');
                    $st->execute([(int)$rec['capa_id']]);
                    $capaStatus = (string)$st->fetchColumn();
                    if ($capaStatus && !in_array($capaStatus, ['closed', 'completed', 'void'], true)) {
                        return ['ok' => false, 'message' => 'Linked CAPA must be completed/closed before closing this recall.', 'from' => $from, 'to' => $to];
                    }
                } catch (\Throwable $e) {
                }
            }
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($to === 'closed') {
            $sets[] = 'final_closure=?';
            $params[] = trim((string)($extra['final_closure'] ?? $rec['final_closure'] ?? ''));
        }
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'recalls' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE recalls SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    public function kpis(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('site_id');
        $run = function (string $extra) use ($scope): int {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM recalls WHERE {$extra} AND {$scope['sql']}");
            $stmt->execute($scope['params']);
            return (int)$stmt->fetchColumn();
        };
        $rScope = \App\Helpers\Auth::siteScopeSql('r.site_id');
        $contacts = $this->db->prepare(
            "SELECT COUNT(*) FROM recall_customer_contacts rc
             INNER JOIN recalls r ON r.id = rc.recall_id
             WHERE rc.contact_status IN ('pending','contacted','escalated')
               AND COALESCE(rc.status,'active')<>'void' AND {$rScope['sql']}"
        );
        $contacts->execute($rScope['params']);
        return [
            'open' => $run("status NOT IN ('closed','void')"),
            'closed' => $run("status = 'closed'"),
            'class1' => $run("recall_class = 'class_1' AND status NOT IN ('closed','void')"),
            'contacts_pending' => (int)$contacts->fetchColumn(),
        ];
    }

    private function nextRecallNumber(): string
    {
        $year = date('Y');
        $stmt = $this->db->prepare('SELECT recall_number FROM recalls WHERE recall_number LIKE ? ORDER BY id DESC LIMIT 1');
        $stmt->execute(["REC-{$year}-%"]);
        $last = $stmt->fetchColumn();
        $next = ($last && preg_match('/REC-\d{4}-(\d+)/', $last, $m)) ? ((int)$m[1] + 1) : ((int)$this->db->query('SELECT COUNT(*) FROM recalls')->fetchColumn() + 1);
        return sprintf('REC-%s-%04d', $year, $next);
    }

    private function insertCustomerContacts(int $recallId, int $batchId): void
    {
        foreach ($this->customerRowsForBatch($batchId) as $row) {
            $stmt = $this->db->prepare("INSERT INTO recall_customer_contacts (recall_id, customer_id, sales_order_id, dispatch_id, dispatch_date, quantity_supplied, contact_status, remaining_quantity, notes) VALUES (?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$recallId, $row['customer_id'] ?: null, $row['sales_order_id'] ?: null, $row['dispatch_id'] ?: null, $row['dispatch_date'] ?: null, (float)$row['quantity_supplied'], 'pending', (float)$row['quantity_supplied'], 'Auto-populated from dispatch trace.']);
        }
        $this->recalculateTotals($recallId);
    }

    private function markBatchRecalled(int $batchId, string $recallNumber, string $reason, int $userId): void
    {
        $sb = new StockBatch();
        $sb->recordMovement(
            $batchId,
            'recall',
            0.0,
            $recallNumber,
            "Batch marked recalled: {$reason}",
            $userId,
            'recalled',
            null,
            [
                'require_site_access' => false,
                'allow_restricted_status' => true,
                'idempotency_key' => 'recall-' . $recallNumber . '-batch-' . $batchId,
            ]
        );
        $this->db->prepare('UPDATE stock_batches SET status_reason=? WHERE id=?')
            ->execute(["Recall {$recallNumber}: {$reason}", $batchId]);
    }
}
