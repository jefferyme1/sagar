<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

class Product extends Model
{
    /** Correlated subquery: sellable qty from stock_batches (not products.current_stock). */
    public const AVAILABLE_QTY_SQL = "COALESCE((SELECT SUM(sb.quantity_available) FROM stock_batches sb WHERE sb.product_id = p.id AND sb.status = 'available'), 0)";

    public const STATUSES = [
        'active' => 'Active',
        'inactive' => 'Inactive',
        'discontinued' => 'Discontinued',
        'void' => 'Void',
    ];

    /** active↔inactive→discontinued. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'active' => ['inactive'],
        'inactive' => ['active', 'discontinued'],
    ];

    public const CREATE_STATUSES = [
        'active' => 'Active',
        'inactive' => 'Inactive',
    ];

    private function buildWhere(array $filters): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filters['q'])) {
            $q = trim((string)$filters['q']);
            $like = '%' . $q . '%';
            $digits = preg_replace('/\D+/', '', $q) ?? '';
            $barcodeCandidates = [];
            if ($digits !== '' && strlen($digits) >= 8 && strlen($digits) <= 14) {
                $barcodeCandidates = array_values(array_unique(array_filter([
                    $digits,
                    str_pad($digits, 14, '0', STR_PAD_LEFT),
                    ltrim($digits, '0'),
                ], static fn($v) => $v !== '')));
            }
            // Name / SKU / brand / barcode (exact GTIN variants when query looks numeric)
            $parts = [
                'p.name LIKE ?',
                'p.sku LIKE ?',
                'p.generic_name LIKE ?',
                'p.brand LIKE ?',
                'p.barcode LIKE ?',
            ];
            $params = array_merge($params, [$like, $like, $like, $like, $like]);
            if ($digits !== '' && strlen($digits) >= 8) {
                $parts[] = 'p.sku = ?';
                $params[] = $digits;
            }
            foreach ($barcodeCandidates as $bc) {
                $parts[] = 'p.barcode = ?';
                $params[] = $bc;
            }
            $where[] = '(' . implode(' OR ', $parts) . ')';
        }
        if (!empty($filters['category'])) {
            $where[]  = "p.category = ?";
            $params[] = $filters['category'];
        }
        if (!empty($filters['supplier_id'])) {
            $where[]  = "p.supplier_id = ?";
            $params[] = $filters['supplier_id'];
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['active', 'inactive', 'discontinued', 'void'], true)) {
            $where[]  = "p.status = ?";
            $params[] = $filters['status'];
        } elseif (empty($filters['include_void'])) {
            $where[] = "p.status <> 'void'";
        }

        return [$where, $params];
    }

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);

        $cnt = $this->db->prepare("SELECT COUNT(*) FROM products p {$wsql}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(
            "SELECT p.*, s.company_name AS supplier_name,
                    " . self::AVAILABLE_QTY_SQL . " AS available_qty
             FROM products p
             LEFT JOIN suppliers s ON s.id = p.supplier_id
             {$wsql}
             ORDER BY p.name ASC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function exportRows(array $filters): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);

        $stmt = $this->db->prepare(
            "SELECT p.*, s.company_name AS supplier_name,
                    " . self::AVAILABLE_QTY_SQL . " AS available_qty
             FROM products p
             LEFT JOIN suppliers s ON s.id = p.supplier_id
             {$wsql}
             ORDER BY p.name ASC"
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

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Lightweight typeahead for line-item product entry (name / SKU / barcode). */
    public function suggest(string $q, int $limit = 15): array
    {
        $q = trim($q);
        if ($q === '') {
            return [];
        }
        $limit = max(1, min(25, $limit));
        $like = '%' . $q . '%';
        $digits = preg_replace('/\D+/', '', $q) ?? '';
        $barcodeCandidates = [];
        if ($digits !== '' && strlen($digits) >= 8 && strlen($digits) <= 14) {
            $barcodeCandidates = array_values(array_unique(array_filter([
                $digits,
                str_pad($digits, 14, '0', STR_PAD_LEFT),
                ltrim($digits, '0'),
            ], static fn($v) => $v !== '')));
        }

        $matchSql = 'name LIKE ? OR sku LIKE ? OR generic_name LIKE ? OR brand LIKE ? OR barcode LIKE ?';
        $params = [$like, $like, $like, $like, $like];
        if ($digits !== '' && strlen($digits) >= 8) {
            $matchSql .= ' OR sku = ?';
            $params[] = $digits;
            if ($digits !== $q) {
                $matchSql .= ' OR sku = ?';
                $params[] = $q;
            }
        }
        if ($barcodeCandidates) {
            $matchSql .= ' OR barcode IN (' . implode(',', array_fill(0, count($barcodeCandidates), '?')) . ')';
            foreach ($barcodeCandidates as $bc) {
                $params[] = $bc;
            }
        }

        $primaryBarcode = $barcodeCandidates[0] ?? $digits;
        $stmt = $this->db->prepare(
            "SELECT id, name, sku, barcode, generic_name, brand, manufacturer, form, strength, pack_size,
                    cost_price, selling_price, vat_rate, status,
                    " . self::AVAILABLE_QTY_SQL . " AS available_qty
             FROM products p
             WHERE status = 'active'
               AND ({$matchSql})
             ORDER BY
               CASE
                 WHEN sku = ? OR sku = ? THEN 0
                 WHEN barcode = ? THEN 1
                 WHEN barcode LIKE ? THEN 2
                 WHEN sku LIKE ? THEN 3
                 ELSE 4
               END,
               name ASC
             LIMIT {$limit}"
        );
        $stmt->execute(array_merge(
            $params,
            [$q, $digits !== '' ? $digits : $q, $primaryBarcode !== '' ? $primaryBarcode : $q, $like, $like]
        ));
        return $stmt->fetchAll();
    }

    /**
     * Match Product Master by barcode / GTIN (exact, 14-digit padded, or unpadded variants).
     */
    public function findByBarcode(string $barcode): ?array
    {
        $barcode = trim($barcode);
        if ($barcode === '') {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $barcode) ?? '';
        $candidates = array_values(array_unique(array_filter([
            $barcode,
            $digits,
            $digits !== '' ? str_pad($digits, 14, '0', STR_PAD_LEFT) : '',
            ($digits !== '' && strlen($digits) > 1) ? ltrim($digits, '0') : '',
        ], static fn($v) => $v !== '')));
        if (!$candidates) {
            return null;
        }
        $placeholders = implode(',', array_fill(0, count($candidates), '?'));
        $stmt = $this->db->prepare(
            "SELECT id, name, sku, barcode, manufacturer, brand, generic_name,
                    strength, form, pack_size, category, unit, status
             FROM products
             WHERE barcode IN ({$placeholders})
             ORDER BY CASE WHEN status = 'active' THEN 0 ELSE 1 END, id ASC
             LIMIT 1"
        );
        $stmt->execute($candidates);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findBySku(string $sku): ?array
    {
        $sku = trim($sku);
        if ($sku === '') {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $sku) ?? '';
        $candidates = array_values(array_unique(array_filter([
            $sku,
            $digits !== '' && $digits !== $sku ? $digits : '',
        ], static fn($v) => $v !== '')));
        $placeholders = implode(',', array_fill(0, count($candidates), '?'));
        $stmt = $this->db->prepare(
            "SELECT * FROM products WHERE sku IN ({$placeholders})
             ORDER BY CASE WHEN status = 'active' THEN 0 ELSE 1 END, id ASC
             LIMIT 1"
        );
        $stmt->execute($candidates);
        return $stmt->fetch() ?: null;
    }

    public function barcodeExists(string $barcode, int $excludeId = 0): bool
    {
        // Same candidate matching as findByBarcode (EAN-13 vs GTIN-14 equivalents).
        $row = $this->findByBarcode($barcode);
        if (!$row) {
            return false;
        }
        if ($excludeId > 0 && (int)$row['id'] === $excludeId) {
            return false;
        }
        return true;
    }

    public function findWithSupplier(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT p.*, s.company_name AS supplier_name,
                    sp.label AS storage_profile_label, sp.code AS storage_profile_code,
                    sp.special_instructions AS storage_profile_instructions,
                    sp.min_temp_celsius AS profile_min_temp, sp.max_temp_celsius AS profile_max_temp,
                    " . self::AVAILABLE_QTY_SQL . " AS available_qty
             FROM products p
             LEFT JOIN suppliers s ON s.id = p.supplier_id
             LEFT JOIN storage_profiles sp ON sp.id = p.storage_profile_id
             WHERE p.id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Active products with batch-derived available qty (Product Master ≠ Stock). */
    public function activeWithAvailableQty(): array
    {
        return $this->db->query(
            "SELECT p.id, p.name, p.sku, p.cost_price, p.selling_price, p.vat_rate,
                    " . self::AVAILABLE_QTY_SQL . " AS available_qty,
                    " . self::AVAILABLE_QTY_SQL . " AS current_stock
             FROM products p
             WHERE p.status = 'active'
             ORDER BY p.name"
        )->fetchAll();
    }

    public function skuExists(string $sku, int $excludeId = 0): bool
    {
        if ($sku === '') {
            return false;
        }
        if ($excludeId) {
            $chk = $this->db->prepare("SELECT id FROM products WHERE sku = ? AND id != ?");
            $chk->execute([$sku, $excludeId]);
        } else {
            $chk = $this->db->prepare("SELECT id FROM products WHERE sku = ?");
            $chk->execute([$sku]);
        }
        return (bool)$chk->fetchColumn();
    }

    public function create(array $d, int $createdBy): int
    {
        $this->applyStorageProfile($d);
        $hasProfile = $this->hasStorageProfileColumn();
        if ($hasProfile) {
            $stmt = $this->db->prepare("
                INSERT INTO products (
                    name, generic_name, brand, manufacturer, category, form, strength, unit, pack_size,
                    sku, barcode, supplier_id,
                    reorder_level, reorder_quantity, max_stock,
                    cost_price, selling_price, vat_rate,
                    licence_number, controlled_drug_schedule,
                    refrigeration_required, cold_chain_required, storage_profile_id,
                    min_temp_celsius, max_temp_celsius,
                    status, last_batch_number, last_expiry_date, created_by
                ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ");
            $stmt->execute([
                $d['name'], $d['generic_name'] ?: null, $d['brand'] ?: null, $d['manufacturer'] ?: null,
                $d['category'], $d['form'] ?: null, $d['strength'] ?: null, $d['unit'],
                self::nullablePackSize($d['pack_size'] ?? null),
                $d['sku'] ?: null, $d['barcode'] ?: null, $d['supplier_id'] ?: null,
                (float)$d['reorder_level'], (float)$d['reorder_quantity'],
                $d['max_stock'] !== '' ? (float)$d['max_stock'] : null,
                (float)$d['cost_price'], (float)$d['selling_price'], (float)$d['vat_rate'],
                $d['licence_number'] ?: null, $d['controlled_drug_schedule'],
                $d['refrigeration_required'], $d['cold_chain_required'],
                $d['storage_profile_id'] ?: null,
                $d['min_temp_celsius'] !== '' && $d['min_temp_celsius'] !== null ? (float)$d['min_temp_celsius'] : null,
                $d['max_temp_celsius'] !== '' && $d['max_temp_celsius'] !== null ? (float)$d['max_temp_celsius'] : null,
                $d['status'], $d['last_batch_number'] ?: null, $d['last_expiry_date'] ?: null,
                $createdBy,
            ]);
        } else {
            $stmt = $this->db->prepare("
                INSERT INTO products (
                    name, generic_name, brand, manufacturer, category, form, strength, unit, pack_size,
                    sku, barcode, supplier_id,
                    reorder_level, reorder_quantity, max_stock,
                    cost_price, selling_price, vat_rate,
                    licence_number, controlled_drug_schedule,
                    refrigeration_required, cold_chain_required,
                    min_temp_celsius, max_temp_celsius,
                    status, last_batch_number, last_expiry_date, created_by
                ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ");
            $stmt->execute([
                $d['name'], $d['generic_name'] ?: null, $d['brand'] ?: null, $d['manufacturer'] ?: null,
                $d['category'], $d['form'] ?: null, $d['strength'] ?: null, $d['unit'],
                self::nullablePackSize($d['pack_size'] ?? null),
                $d['sku'] ?: null, $d['barcode'] ?: null, $d['supplier_id'] ?: null,
                (float)$d['reorder_level'], (float)$d['reorder_quantity'],
                $d['max_stock'] !== '' ? (float)$d['max_stock'] : null,
                (float)$d['cost_price'], (float)$d['selling_price'], (float)$d['vat_rate'],
                $d['licence_number'] ?: null, $d['controlled_drug_schedule'],
                $d['refrigeration_required'], $d['cold_chain_required'],
                $d['min_temp_celsius'] !== '' ? (float)$d['min_temp_celsius'] : null,
                $d['max_temp_celsius'] !== '' ? (float)$d['max_temp_celsius'] : null,
                $d['status'], $d['last_batch_number'] ?: null, $d['last_expiry_date'] ?: null,
                $createdBy,
            ]);
        }

        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $this->applyStorageProfile($d);
        $hasProfile = $this->hasStorageProfileColumn();
        if ($hasProfile) {
            $stmt = $this->db->prepare("
                UPDATE products SET
                    name=?, generic_name=?, brand=?, manufacturer=?, category=?, form=?, strength=?, unit=?, pack_size=?,
                    sku=?, barcode=?, supplier_id=?,
                    reorder_level=?, reorder_quantity=?, max_stock=?,
                    cost_price=?, selling_price=?, vat_rate=?,
                    licence_number=?, controlled_drug_schedule=?,
                    refrigeration_required=?, cold_chain_required=?, storage_profile_id=?,
                    min_temp_celsius=?, max_temp_celsius=?,
                    status=?, last_batch_number=?, last_expiry_date=?
                WHERE id=?
            ");
            $stmt->execute([
                $d['name'], $d['generic_name'] ?: null, $d['brand'] ?: null, $d['manufacturer'] ?: null,
                $d['category'], $d['form'] ?: null, $d['strength'] ?: null, $d['unit'],
                self::nullablePackSize($d['pack_size'] ?? null),
                $d['sku'] ?: null, $d['barcode'] ?: null, $d['supplier_id'] ?: null,
                (float)$d['reorder_level'], (float)$d['reorder_quantity'],
                $d['max_stock'] !== '' ? (float)$d['max_stock'] : null,
                (float)$d['cost_price'], (float)$d['selling_price'], (float)$d['vat_rate'],
                $d['licence_number'] ?: null, $d['controlled_drug_schedule'],
                $d['refrigeration_required'], $d['cold_chain_required'],
                $d['storage_profile_id'] ?: null,
                $d['min_temp_celsius'] !== '' && $d['min_temp_celsius'] !== null ? (float)$d['min_temp_celsius'] : null,
                $d['max_temp_celsius'] !== '' && $d['max_temp_celsius'] !== null ? (float)$d['max_temp_celsius'] : null,
                $d['status'], $d['last_batch_number'] ?: null, $d['last_expiry_date'] ?: null,
                $id,
            ]);
        } else {
            $stmt = $this->db->prepare("
                UPDATE products SET
                    name=?, generic_name=?, brand=?, manufacturer=?, category=?, form=?, strength=?, unit=?, pack_size=?,
                    sku=?, barcode=?, supplier_id=?,
                    reorder_level=?, reorder_quantity=?, max_stock=?,
                    cost_price=?, selling_price=?, vat_rate=?,
                    licence_number=?, controlled_drug_schedule=?,
                    refrigeration_required=?, cold_chain_required=?,
                    min_temp_celsius=?, max_temp_celsius=?,
                    status=?, last_batch_number=?, last_expiry_date=?
                WHERE id=?
            ");
            $stmt->execute([
                $d['name'], $d['generic_name'] ?: null, $d['brand'] ?: null, $d['manufacturer'] ?: null,
                $d['category'], $d['form'] ?: null, $d['strength'] ?: null, $d['unit'],
                self::nullablePackSize($d['pack_size'] ?? null),
                $d['sku'] ?: null, $d['barcode'] ?: null, $d['supplier_id'] ?: null,
                (float)$d['reorder_level'], (float)$d['reorder_quantity'],
                $d['max_stock'] !== '' ? (float)$d['max_stock'] : null,
                (float)$d['cost_price'], (float)$d['selling_price'], (float)$d['vat_rate'],
                $d['licence_number'] ?: null, $d['controlled_drug_schedule'],
                $d['refrigeration_required'], $d['cold_chain_required'],
                $d['min_temp_celsius'] !== '' ? (float)$d['min_temp_celsius'] : null,
                $d['max_temp_celsius'] !== '' ? (float)$d['max_temp_celsius'] : null,
                $d['status'], $d['last_batch_number'] ?: null, $d['last_expiry_date'] ?: null,
                $id,
            ]);
        }
    }

    /** Empty / whitespace pack size stores as NULL; does not invent values. */
    public static function nullablePackSize(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string)$value);
        return $trimmed === '' ? null : $trimmed;
    }

    /** Validate optional pack_size (max 50). Returns error message or null. */
    public static function validatePackSize(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string)$value);
        if ($trimmed === '') {
            return null;
        }
        if (mb_strlen($trimmed) > 50) {
            return 'Pack size must be 50 characters or fewer.';
        }
        return null;
    }

    /** Copy approved numeric limits from Storage Profile into product (monitoring). */
    private function applyStorageProfile(array &$d): void
    {
        $pid = (int)($d['storage_profile_id'] ?? 0);
        if ($pid <= 0) {
            return;
        }
        try {
            $sp = new StorageProfile();
            $p = $sp->find($pid);
            if (!$p) {
                return;
            }
            if ($p['min_temp_celsius'] !== null) {
                $d['min_temp_celsius'] = $p['min_temp_celsius'];
            }
            if ($p['max_temp_celsius'] !== null) {
                $d['max_temp_celsius'] = $p['max_temp_celsius'];
            }
            $code = (string)$p['code'];
            if (in_array($code, ['refrigerated', 'frozen', 'cool'], true)) {
                $d['refrigeration_required'] = 1;
            }
            if (in_array($code, ['refrigerated', 'frozen'], true)) {
                $d['cold_chain_required'] = 1;
            }
        } catch (\Throwable $e) {
        }
    }

    private function hasStorageProfileColumn(): bool
    {
        static $has = null;
        if ($has !== null) {
            return $has;
        }
        try {
            $has = (int)$this->db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='storage_profile_id'")->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for products. Use SoftLifecycle::void() with a mandatory reason.');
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
     * active↔inactive→discontinued. Void via SoftLifecycle.
     * Qty remains batch-derived (stock_batches); product row has no stock column.
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Product not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['discontinued', 'void'], true)) {
            return ['ok' => false, 'message' => "Product is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $sets = ['status=?'];
        $params = [$to];
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE products SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    public function voidRecord(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Product not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Product is already void.'];
        }
        return SoftLifecycle::void(
            'products',
            $id,
            $reason,
            'Products',
            'product',
            $row['name'] ?? ('#' . $id)
        );
    }
}
