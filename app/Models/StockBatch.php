<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * StockBatch - GDP batch/stock traceability register.
 *
 * Every row is one received batch of one product from one supplier.
 * Must be able to answer, in a single query: bought from who, when
 * bought, how many received, stored where, sold to who, when sold,
 * how many remaining -- this is the module an MHRA inspector or a
 * live recall will interrogate first.
 *
 * Quantity changes MUST go through recordMovement() only.
 * Status workflow gates legal qty-neutral status changes via advanceStatus().
 */
class StockBatch extends Model
{
    public const STATUSES = [
        'available'   => 'Available',
        'quarantined' => 'Quarantined',
        'sold'        => 'Sold',
        'transferred' => 'Transferred',
        'expired'     => 'Expired',
        'damaged'     => 'Damaged',
        'dead_stock'  => 'Dead Stock',
        'recalled'    => 'Recalled',
        'void'        => 'Void',
    ];

    /**
     * Statuses that must not leave site as commercial / transfer outbound stock.
     * Mirrors StockLedgerService::RESTRICTED_OUTBOUND (saleability gate).
     * @return list<string>
     */
    public static function restrictedOutboundStatuses(): array
    {
        return ['quarantined', 'recalled', 'expired', 'damaged', 'dead_stock', 'void', 'sold', 'transferred'];
    }

    /** True when batch may be sold, dispatched, or site-transferred. */
    public static function isOutboundSaleable(?array $batch): bool
    {
        if (!$batch) {
            return false;
        }
        if ((string)($batch['status'] ?? '') !== 'available') {
            return false;
        }
        if (!empty($batch['expiry_date']) && (string)$batch['expiry_date'] < date('Y-m-d')) {
            return false;
        }
        return true;
    }

    /**
     * Fail-closed saleability check for dispatch / transfer / sale paths.
     * @throws \RuntimeException
     */
    public static function assertOutboundSaleable(?array $batch, string $context = 'leave site'): void
    {
        if (!$batch) {
            throw new \RuntimeException('Batch not found — cannot ' . $context . '.');
        }
        $id = (int)($batch['id'] ?? 0);
        $status = (string)($batch['status'] ?? '');
        $label = $id > 0 ? "#{$id}" : '';
        if ($status !== 'available') {
            throw new \RuntimeException(
                "Batch {$label} status is '{$status}' — only available stock may {$context}."
            );
        }
        if (!empty($batch['expiry_date']) && (string)$batch['expiry_date'] < date('Y-m-d')) {
            throw new \RuntimeException(
                "Batch {$label} is expired ({$batch['expiry_date']}) — not saleable; cannot {$context}."
            );
        }
    }

    /**
     * Qty-neutral status path (Advance UI). sold/transferred/recalled stay
     * movement-driven (special). Void via SoftLifecycle.
     */
    public const TRANSITIONS = [
        'available' => ['quarantined', 'damaged', 'dead_stock', 'expired'],
        'quarantined' => ['available', 'damaged'],
    ];

    public const CREATE_STATUSES = [
        'available' => 'Available',
        'quarantined' => 'Quarantined',
    ];

    /** Statuses that require e-sign when advancing into them. */
    public const ESIGN_TRANSITIONS = [
        'available', // only when from quarantined (release)
    ];

    private function buildWhere(array $filters): array
    {
        $where  = ['1=1'];
        $params = [];

        if (empty($filters['include_void']) && (empty($filters['status']) || $filters['status'] !== 'void')) {
            $where[] = "sb.status <> 'void'";
        }
        if (!empty($filters['q'])) {
            $like    = "%{$filters['q']}%";
            $where[] = "(sb.batch_number LIKE ? OR p.name LIKE ? OR p.sku LIKE ? OR sb.sold_to_customer LIKE ? OR c.customer_name LIKE ? OR so.order_number LIKE ?)";
            $params  = array_merge($params, [$like, $like, $like, $like, $like, $like]);
        }
        if (!empty($filters['product_id'])) {
            $where[]  = "sb.product_id = ?";
            $params[] = $filters['product_id'];
        }
        if (!empty($filters['supplier_id'])) {
            $where[]  = "sb.supplier_id = ?";
            $params[] = $filters['supplier_id'];
        }
        if (!empty($filters['status']) && isset(self::STATUSES[$filters['status']])) {
            $where[]  = "sb.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['site_id'])) {
            $where[] = 'sb.site_id = ?';
            $params[] = (int)$filters['site_id'];
        }
        if (!empty($filters['expiring_days'])) {
            $where[]  = "sb.expiry_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY) AND sb.status = 'available'";
            $params[] = (int)$filters['expiring_days'];
        }

        return [$where, $params];
    }

    private const BASE_SELECT = "SELECT sb.*, p.name AS product_name, p.sku, s.company_name AS supplier_name, c.customer_name, so.order_number AS sales_order_number,
             sp.site_name AS site_name, sp.site_name AS site_profile_name, sp.site_code
             FROM stock_batches sb
             LEFT JOIN products p ON p.id = sb.product_id
             LEFT JOIN suppliers s ON s.id = sb.supplier_id
             LEFT JOIN customers c ON c.id = sb.customer_id
             LEFT JOIN sales_orders so ON so.id = sb.sales_order_id
             LEFT JOIN site_profiles sp ON sp.id = sb.site_id";

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);

        $cnt = $this->db->prepare("SELECT COUNT(*) FROM stock_batches sb LEFT JOIN products p ON p.id = sb.product_id LEFT JOIN customers c ON c.id = sb.customer_id LEFT JOIN sales_orders so ON so.id = sb.sales_order_id LEFT JOIN suppliers s ON s.id = sb.supplier_id {$wsql}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(
            self::BASE_SELECT . " {$wsql} ORDER BY sb.expiry_date ASC LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function exportRows(array $filters): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY sb.expiry_date ASC");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function activeProducts(): array
    {
        return $this->db->query(
            "SELECT id, name, sku FROM products WHERE status = 'active' ORDER BY name"
        )->fetchAll();
    }

    /** Live typeahead for batch number / product name. */
    public function suggest(string $q, ?int $productId = null, int $limit = 15): array
    {
        $q = trim($q);
        if ($q === '') {
            return [];
        }
        $like = '%' . $q . '%';
        $where = ["sb.status <> 'void'", '(sb.batch_number LIKE ? OR p.name LIKE ? OR p.sku LIKE ?)'];
        $params = [$like, $like, $like];
        if ($productId) {
            $where[] = 'sb.product_id = ?';
            $params[] = $productId;
        }
        $lim = max(1, min(25, $limit));
        $stmt = $this->db->prepare(
            "SELECT sb.id, sb.batch_number, sb.product_id, sb.expiry_date, sb.status, sb.quantity_available,
                    p.name AS product_name, p.sku
             FROM stock_batches sb
             LEFT JOIN products p ON p.id = sb.product_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY sb.batch_number ASC
             LIMIT {$lim}"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function activeSuppliers(): array
    {
        return $this->db->query(
            "SELECT id, company_name FROM suppliers WHERE status = 'active' ORDER BY company_name"
        )->fetchAll();
    }

    /** Distinct site profile names in use (via site_id), for legacy filters. */
    public function distinctSites(): array
    {
        return $this->db->query(
            "SELECT DISTINCT sp.site_name FROM stock_batches sb
             INNER JOIN site_profiles sp ON sp.id = sb.site_id
             WHERE sp.site_name IS NOT NULL AND sp.site_name != ''
             ORDER BY sp.site_name"
        )->fetchAll(\PDO::FETCH_COLUMN);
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
            } catch (\Throwable $e) {
            }
        }
        $d['site_id'] = null;
        return $d;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM stock_batches WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Full single-batch traceability view: batch + product + supplier +
     * linked PO + linked delivery + every movement -- the "one screen
     * answers everything" record required by the GDP portal spec.
     */
    public function findForView(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT sb.*, p.name AS product_name, p.sku, p.category, p.form, p.strength,
                    s.company_name AS supplier_name, s.email AS supplier_email, s.phone AS supplier_phone,
                    po.po_number, d.delivery_reference,
                    c.customer_name, c.city AS customer_city, c.main_contact_name, c.order_email,
                    so.order_number AS linked_sales_order_number, so.customer_po_number, so.status AS so_status,
                    u.name AS created_by_name,
                    sp.site_name AS site_name, sp.site_name AS site_profile_name, sp.site_code
             FROM stock_batches sb
             LEFT JOIN products p ON p.id = sb.product_id
             LEFT JOIN suppliers s ON s.id = sb.supplier_id
             LEFT JOIN purchase_orders po ON po.id = sb.purchase_order_id
             LEFT JOIN deliveries d ON d.id = sb.delivery_id
             LEFT JOIN customers c ON c.id = sb.customer_id
             LEFT JOIN sales_orders so ON so.id = sb.sales_order_id
             LEFT JOIN users u ON u.id = sb.created_by
             LEFT JOIN site_profiles sp ON sp.id = sb.site_id
             WHERE sb.id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function movements(int $batchId, bool $includeVoid = false): array
    {
        $sql = "SELECT sbm.*, u.name AS created_by_name
             FROM stock_batch_movements sbm
             LEFT JOIN users u ON u.id = sbm.created_by
             WHERE sbm.batch_id = ?";
        if (!$includeVoid) {
            $sql .= " AND COALESCE(sbm.status,'active')<>'void'";
        }
        $sql .= ' ORDER BY sbm.created_at ASC, sbm.id ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$batchId]);
        return $stmt->fetchAll();
    }

    /** Other batches of the same product, useful cross-links on the view page. */
    public function otherBatchesForProduct(int $productId, int $excludeId): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, batch_number, expiry_date, quantity_available, status
             FROM stock_batches WHERE product_id = ? AND id != ? ORDER BY expiry_date ASC LIMIT 20"
        );
        $stmt->execute([$productId, $excludeId]);
        return $stmt->fetchAll();
    }

    public function batchNumberExistsForProduct(int $productId, string $batchNumber, int $excludeId = 0): bool
    {
        if ($excludeId) {
            $stmt = $this->db->prepare("SELECT id FROM stock_batches WHERE product_id = ? AND batch_number = ? AND id != ?");
            $stmt->execute([$productId, $batchNumber, $excludeId]);
        } else {
            $stmt = $this->db->prepare("SELECT id FROM stock_batches WHERE product_id = ? AND batch_number = ?");
            $stmt->execute([$productId, $batchNumber]);
        }
        return (bool)$stmt->fetchColumn();
    }

    public function create(array $d, int $createdBy): int
    {
        $d = $this->applySiteId($d);
        $status = (string)($d['status'] ?? 'available');
        if (!isset(self::CREATE_STATUSES[$status])) {
            $status = 'available';
        }
        $d['status'] = $status;
        // quantity_available starts at 0 here and is set to
        // quantity_received by the 'receipt' movement below, via
        // recordMovement()'s own quantity_available adjustment --
        // this keeps a single code path responsible for ever changing
        // quantity_available, so the audit trail can never drift out
        // of sync with the snapshot column.
        $stmt = $this->db->prepare(
            "INSERT INTO stock_batches
                (product_id, batch_number, expiry_date, supplier_id, purchase_order_id, delivery_id,
                 purchase_date, site_id, storage_location, quantity_received, quantity_available,
                 status, status_reason, linked_purchase_invoice, notes, created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,0,?,?,?,?,?)"
        );
        $stmt->execute([
            $d['product_id'], $d['batch_number'], $d['expiry_date'],
            $d['supplier_id'] ?: null, $d['purchase_order_id'] ?: null, $d['delivery_id'] ?: null,
            $d['purchase_date'] ?: null, $d['site_id'] ?: null, $d['storage_location'] ?: null,
            (float)$d['quantity_received'],
            $d['status'], $d['status_reason'] ?: null, $d['linked_purchase_invoice'] ?: null,
            $d['notes'] ?: null, $createdBy,
        ]);
        $batchId = (int)$this->db->lastInsertId();

        // Structured GRN link (columns added in migration 003)
        if (!empty($d['goods_receiving_id']) || !empty($d['goods_receiving_item_id'])) {
            try {
                $this->db->prepare(
                    'UPDATE stock_batches SET goods_receiving_id = COALESCE(?, goods_receiving_id), goods_receiving_item_id = COALESCE(?, goods_receiving_item_id) WHERE id = ?'
                )->execute([
                    $d['goods_receiving_id'] ?: null,
                    $d['goods_receiving_item_id'] ?: null,
                    $batchId,
                ]);
            } catch (\Throwable $e) {
                // column may not exist yet
            }
        }

        $this->recordMovement($batchId, 'receipt', (float)$d['quantity_received'], $d['linked_purchase_invoice'] ?: null, 'Initial goods receipt', $createdBy);

        return $batchId;
    }

    public function update(int $id, array $d): void
    {
        $d = $this->applySiteId($d);
        $row = $this->find($id);
        if (!$row) {
            throw new \RuntimeException('Batch not found.');
        }
        // Status changes on edit must be legal; prefer Advance UI for workflow moves.
        $status = (string)($d['status'] ?? $row['status']);
        if (!$this->isAllowedStatusChange((string)$row['status'], $status, $row)) {
            $status = (string)$row['status'];
        }
        $d['status'] = $status;
        $stmt = $this->db->prepare(
            "UPDATE stock_batches SET
                product_id=?, batch_number=?, expiry_date=?, supplier_id=?, purchase_order_id=?, delivery_id=?,
                purchase_date=?, site_id=?, storage_location=?, status=?, status_reason=?,
                linked_purchase_invoice=?, notes=?
             WHERE id=?"
        );
        $stmt->execute([
            $d['product_id'], $d['batch_number'], $d['expiry_date'],
            $d['supplier_id'] ?: null, $d['purchase_order_id'] ?: null, $d['delivery_id'] ?: null,
            $d['purchase_date'] ?: null, $d['site_id'] ?: null, $d['storage_location'] ?: null,
            $d['status'], $d['status_reason'] ?: null, $d['linked_purchase_invoice'] ?: null,
            $d['notes'] ?: null, $id,
        ]);
    }

    /**
     * Record a stock movement via StockLedgerService (locked, transactional, non-negative).
     * Quantity changes MUST go through this method (or the ledger) only.
     * $quantityChange is signed: negative reduces available stock, positive increases it.
     *
     * Optional $options:
     * - idempotency_key, external_transaction_ref
     * - require_site_access (bool; default true when a user session exists)
     * - allow_restricted_status (bool)
     * - manage_transaction (bool; default: start tx only if none open)
     */
    public function recordMovement(int $batchId, string $type, float $quantityChange, ?string $reference, ?string $notes, int $createdBy, ?string $newStatus = null, ?array $extra = null, array $options = []): int
    {
        $ledger = new \App\Services\StockLedgerService($this->db);
        $sessionUser = false;
        try {
            $sessionUser = \App\Core\Session::has('user_id');
        } catch (\Throwable $e) {
            $sessionUser = false;
        }
        $allowRestricted = (bool)($options['allow_restricted_status']
            ?? in_array($type, ['write_off', 'recall', 'quarantine', 'release', 'adjustment', 'receipt'], true));

        $result = $ledger->post([
            'batch_id' => $batchId,
            'movement_type' => $type,
            'quantity_change' => $quantityChange,
            'reference' => $reference,
            'notes' => $notes,
            'created_by' => $createdBy,
            'new_status' => $newStatus,
            'extra' => $extra,
            'idempotency_key' => $options['idempotency_key'] ?? null,
            'external_transaction_ref' => $options['external_transaction_ref'] ?? null,
            'require_site_access' => (bool)($options['require_site_access'] ?? $sessionUser),
            'allow_restricted_status' => $allowRestricted,
            'manage_transaction' => (bool)($options['manage_transaction'] ?? !$this->db->inTransaction()),
        ]);

        return (int)$result['movement_id'];
    }

    /**
     * Soft-void an erroneous movement. Never hard-deletes.
     * If quantity_change ≠ 0, posts a compensating reverse adjustment via recordMovement
     * so quantity_available stays consistent; voided row is excluded from display lists.
     *
     * @return array{ok:bool,message:string,reverse_id:?int}
     */
    public function voidMovement(int $movementId, string $reason, int $by = 0): array
    {
        $reason = trim($reason);
        if ($reason === '') {
            return ['ok' => false, 'message' => 'A reason is mandatory to void a stock movement.', 'reverse_id' => null];
        }

        $stmt = $this->db->prepare('SELECT * FROM stock_batch_movements WHERE id=?');
        $stmt->execute([$movementId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => false, 'message' => 'Movement not found.', 'reverse_id' => null];
        }
        if (($row['status'] ?? 'active') === 'void') {
            return ['ok' => false, 'message' => 'Movement is already void.', 'reverse_id' => null];
        }

        $batchId = (int)$row['batch_id'];
        $qty = (float)$row['quantity_change'];
        $reverseId = null;

        $this->db->beginTransaction();
        try {
            $result = SoftLifecycle::void(
                'stock_batch_movements',
                $movementId,
                $reason,
                'Batch/Stock',
                'stock_batch_movement',
                ($row['reference'] ?? '') ?: ('MOV-' . $movementId)
            );
            if (!$result['ok']) {
                $this->db->rollBack();
                return ['ok' => false, 'message' => $result['message'], 'reverse_id' => null];
            }

            if ($qty != 0.0) {
                $reverseId = $this->recordMovement(
                    $batchId,
                    'adjustment',
                    -$qty,
                    'VOID-MOV-' . $movementId,
                    'Compensating reverse for voided movement #' . $movementId . ': ' . $reason,
                    $by
                );
                try {
                    $this->db->prepare(
                        'UPDATE stock_batch_movements SET voided_by_movement_id=? WHERE id=?'
                    )->execute([$reverseId, $movementId]);
                } catch (\Throwable $e) {
                }
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return ['ok' => false, 'message' => $e->getMessage(), 'reverse_id' => null];
        }

        return [
            'ok' => true,
            'message' => $qty != 0.0
                ? 'Movement voided; compensating reverse adjustment recorded to keep quantity consistent.'
                : 'Movement voided (zero-qty; no reverse required).',
            'reverse_id' => $reverseId,
        ];
    }

    public function deleteMovement(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for stock batch movements. Use SoftLifecycle void with a compensating reverse when qty ≠ 0.');
    }

    /**
     * Batch recall lookup: for a given product (and optionally a
     * specific batch), return everything needed to answer "who did
     * we buy this from, and who did we sell it to" -- the exact
     * question the AARJAY Recall window must answer in one screen.
     */
    public function recallTrace(int $productId, ?string $batchNumber = null): array
    {
        $where = ['sb.product_id = ?'];
        $params = [$productId];
        if ($batchNumber) {
            $where[] = 'sb.batch_number = ?';
            $params[] = $batchNumber;
        }
        $wsql = 'WHERE ' . implode(' AND ', $where);

        $stmt = $this->db->prepare(
            self::BASE_SELECT . " {$wsql} ORDER BY sb.expiry_date ASC"
        );
        $stmt->execute($params);
        $batches = $stmt->fetchAll();

        foreach ($batches as &$batch) {
            $batch['movements'] = $this->movements((int)$batch['id']);
        }

        return $batches;
    }

    /** Sellable on-hand qty from batch ledger (status=available). Product Master is not stock. */
    public function availableQuantityForProduct(int $productId): float
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(quantity_available), 0)
             FROM stock_batches
             WHERE product_id = ? AND status = 'available'"
        );
        $stmt->execute([$productId]);
        return (float)$stmt->fetchColumn();
    }

    /**
     * @return array<int,float> product_id => available qty
     */
    public function availableQuantitiesByProduct(): array
    {
        $rows = $this->db->query(
            "SELECT product_id, COALESCE(SUM(quantity_available), 0) AS qty
             FROM stock_batches
             WHERE status = 'available'
             GROUP BY product_id"
        )->fetchAll();
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['product_id']] = (float)$r['qty'];
        }
        return $map;
    }

    /** KPI counts for the Dashboard / index header cards. */
    public function kpis(): array
    {
        $today = date('Y-m-d');
        $soon  = date('Y-m-d', strtotime('+90 days'));

        $expiringStmt = $this->db->prepare("SELECT COUNT(*) FROM stock_batches WHERE status = 'available' AND expiry_date BETWEEN ? AND ?");
        $expiringStmt->execute([$today, $soon]);

        return [
            'total_batches'     => (int)$this->db->query("SELECT COUNT(*) FROM stock_batches WHERE status<>'void'")->fetchColumn(),
            'available_batches' => (int)$this->db->query("SELECT COUNT(*) FROM stock_batches WHERE status = 'available'")->fetchColumn(),
            'expiring_soon'     => (int)$expiringStmt->fetchColumn(),
            'quarantined'       => (int)$this->db->query("SELECT COUNT(*) FROM stock_batches WHERE status = 'quarantined'")->fetchColumn(),
        ];
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for stock batches. Use Void with a mandatory reason.');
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

    public function releaseRequiresEsign(string $from, string $to): bool
    {
        return $from === 'quarantined' && $to === 'available';
    }

    /**
     * Movement-driven status (sale/transfer/recall) — recalled is special.
     * Qty-neutral legal path also allowed.
     */
    public function isMovementStatusAllowed(string $from, string $to, string $type): bool
    {
        if ($from === $to) {
            return true;
        }
        if ($this->isAllowedStatusChange($from, $to)) {
            return true;
        }
        // Movement-special paths (not on Advance UI)
        $map = [
            'sale' => ['available' => ['sold']],
            'transfer' => ['available' => ['transferred']],
            'recall' => [
                'available' => ['recalled'],
                'quarantined' => ['recalled'],
                'damaged' => ['recalled'],
                'expired' => ['recalled'],
                'dead_stock' => ['recalled'],
            ],
            'quarantine' => [
                'available' => ['quarantined'],
                'quarantined' => ['quarantined'],
            ],
            'release' => ['quarantined' => ['available']],
            'write_off' => [
                'available' => ['damaged', 'dead_stock', 'expired'],
                'quarantined' => ['damaged', 'dead_stock', 'expired'],
                'damaged' => ['damaged', 'dead_stock', 'expired'],
                'expired' => ['expired', 'dead_stock'],
                'dead_stock' => ['dead_stock'],
            ],
        ];
        $allowed = $map[$type][$from] ?? [];
        return in_array($to, $allowed, true);
    }

    /**
     * Qty-neutral status advance via recordMovement (qty 0). Does not invent free qty edits.
     * Quarantine release requires bound_esign in $extra (finalised in the same transaction as the movement).
     * @return array{ok:bool,message:string,from:?string,to:?string,requires_esign:bool,approval_id:?int}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $ownedTx = !$this->db->inTransaction();
        if ($ownedTx) {
            $this->db->beginTransaction();
        }
        try {
            $lock = $this->db->prepare('SELECT * FROM stock_batches WHERE id = ? FOR UPDATE');
            $lock->execute([$id]);
            $row = $lock->fetch(\PDO::FETCH_ASSOC);
            if (!$row) {
                throw new \RuntimeException('Batch not found.');
            }
            $from = (string)$row['status'];
            if (in_array($from, ['void', 'sold', 'transferred', 'recalled'], true)) {
                throw new \RuntimeException("Batch is {$from}; status cannot advance here (use movements / SoftLifecycle).");
            }
            if (in_array($from, ['expired', 'damaged', 'dead_stock'], true)) {
                throw new \RuntimeException("Batch is {$from}; status is terminal for Advance UI.");
            }
            if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
                throw new \RuntimeException("Cannot move from {$from} to {$to}.");
            }

            $requiresEsign = $this->releaseRequiresEsign($from, $to);
            $approvalId = null;
            if ($requiresEsign) {
                if (empty($extra['bound_esign']) || !is_array($extra['bound_esign'])) {
                    throw new \RuntimeException('Quarantine release requires a bound electronic signature.');
                }
                $livePayload = self::quarantineReleaseCanonicalPayload($id, $row);
                $fin = \App\Services\EsignService::finalizeDeferred($extra['bound_esign'], $livePayload);
                if (empty($fin['ok'])) {
                    throw new \RuntimeException(implode(' ', array_values($fin['errors'] ?? ['Signature bind failed.'])));
                }
                $approvalId = (int)($fin['approval_id'] ?? 0);
            }

            $movementType = match ($to) {
                'quarantined' => 'quarantine',
                'available' => 'release',
                'damaged', 'dead_stock', 'expired' => 'write_off',
                default => 'adjustment',
            };
            $reason = trim((string)($extra['status_reason'] ?? $row['status_reason'] ?? ''));
            $notes = $reason !== '' ? $reason : ("Status advanced {$from} → {$to}");

            $this->recordMovement($id, $movementType, 0.0, $extra['reference'] ?? null, $notes, $by ?: 0, $to);
            if ($reason !== '') {
                $this->db->prepare('UPDATE stock_batches SET status_reason=? WHERE id=?')->execute([$reason, $id]);
            }

            if ($ownedTx) {
                $this->db->commit();
            }

            return [
                'ok' => true,
                'message' => 'Status advanced from ' . $from . ' to ' . $to . '.',
                'from' => $from,
                'to' => $to,
                'requires_esign' => $requiresEsign,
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
                'requires_esign' => isset($from) ? $this->releaseRequiresEsign((string)$from, $to) : false,
                'approval_id' => null,
            ];
        }
    }

    public static function quarantineReleaseCanonicalPayload(int $id, array $row): array
    {
        return [
            'batch_id' => $id,
            'batch_number' => $row['batch_number'] ?? null,
            'product_id' => $row['product_id'] ?? null,
            'site_id' => $row['site_id'] ?? null,
            'quantity_available' => $row['quantity_available'] ?? null,
            'status_from' => $row['status'] ?? null,
            'status_to' => 'available',
            'expiry_date' => $row['expiry_date'] ?? null,
        ];
    }

    public function void(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Batch not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Batch is already void.'];
        }
        return SoftLifecycle::void(
            'stock_batches',
            $id,
            $reason,
            'Batch/Stock',
            'stock_batch',
            $row['batch_number'] ?? ('#' . $id)
        );
    }
}
