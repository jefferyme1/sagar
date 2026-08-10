<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Legacy supplier_categories — active↔inactive; SoftLifecycle void (Phase 0i/0k).
 * Partner Categories UI uses PartyCategory; this model remains for legacy maps/sync.
 */
class SupplierCategory extends Model
{
    public const STATUSES = [
        'active' => 'Active',
        'inactive' => 'Inactive',
        'void' => 'Void',
    ];

    /** active↔inactive. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'active' => ['inactive'],
        'inactive' => ['active'],
    ];

    public const CREATE_STATUSES = [
        'active' => 'Active',
        'inactive' => 'Inactive',
    ];

    public function all(bool $activeOnly = true): array
    {
        $statusFilter = '';
        if ($activeOnly) {
            try {
                $has = (bool)$this->db->query("SHOW COLUMNS FROM supplier_categories LIKE 'status'")->fetch();
                if ($has) {
                    $statusFilter = " WHERE COALESCE(sc.status,'active')='active'";
                }
            } catch (\Throwable $e) {
            }
        }
        return $this->db->query(
            "SELECT sc.*, COUNT(scm.supplier_id) AS supplier_count
             FROM supplier_categories sc
             LEFT JOIN supplier_category_map scm ON scm.category_id = sc.id AND COALESCE(scm.status,'active')<>'void'
             {$statusFilter}
             GROUP BY sc.id
             ORDER BY sc.sort_order ASC, sc.name ASC"
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM supplier_categories WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function slugExists(string $slug, int $excludeId = 0): bool
    {
        if ($excludeId) {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM supplier_categories WHERE slug = ? AND id != ?");
            $stmt->execute([$slug, $excludeId]);
        } else {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM supplier_categories WHERE slug = ?");
            $stmt->execute([$slug]);
        }
        return (int)$stmt->fetchColumn() > 0;
    }

    public function create(array $d): int
    {
        $status = $d['status'] ?? 'active';
        if (!isset(self::CREATE_STATUSES[$status])) {
            $status = 'active';
        }
        $hasStatus = $this->hasStatusColumn();
        if ($hasStatus) {
            $stmt = $this->db->prepare(
                "INSERT INTO supplier_categories
                   (name, slug, description, color, icon, requires_licence, licence_type, sort_order, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $d['name'], $d['slug'], $d['description'], $d['color'], $d['icon'],
                $d['reqLic'], $d['licType'] ?: null, $d['sortOrder'], $status,
            ]);
        } else {
            $stmt = $this->db->prepare(
                "INSERT INTO supplier_categories
                   (name, slug, description, color, icon, requires_licence, licence_type, sort_order)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $d['name'], $d['slug'], $d['description'], $d['color'], $d['icon'],
                $d['reqLic'], $d['licType'] ?: null, $d['sortOrder'],
            ]);
        }
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        // Preserve status when not provided (advanceStatus owns transitions).
        $status = $d['status'] ?? null;
        if ($status === null || $status === '') {
            $row = $this->find($id);
            $status = $row['status'] ?? 'active';
        }
        $hasStatus = $this->hasStatusColumn();
        if ($hasStatus) {
            $stmt = $this->db->prepare(
                "UPDATE supplier_categories
                 SET name=?, slug=?, description=?, color=?, icon=?,
                     requires_licence=?, licence_type=?, sort_order=?, status=?
                 WHERE id=?"
            );
            $stmt->execute([
                $d['name'], $d['slug'], $d['description'], $d['color'], $d['icon'],
                $d['reqLic'], $d['licType'] ?: null, $d['sortOrder'], $status ?: 'active', $id,
            ]);
        } else {
            $stmt = $this->db->prepare(
                "UPDATE supplier_categories
                 SET name=?, slug=?, description=?, color=?, icon=?,
                     requires_licence=?, licence_type=?, sort_order=?
                 WHERE id=?"
            );
            $stmt->execute([
                $d['name'], $d['slug'], $d['description'], $d['color'], $d['icon'],
                $d['reqLic'], $d['licType'] ?: null, $d['sortOrder'], $id,
            ]);
        }
    }

    public function supplierCount(int $id): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM supplier_category_map WHERE category_id = ? AND COALESCE(status,'active')<>'void'"
        );
        $stmt->execute([$id]);
        return (int)$stmt->fetchColumn();
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for supplier categories. Use SoftLifecycle::void() / deactivate with a mandatory reason.');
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
     * active↔inactive. Void via SoftLifecycle.
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Category not found.', 'from' => null, 'to' => null];
        }
        $from = (string)($row['status'] ?? 'active');
        if ($from === 'void') {
            return ['ok' => false, 'message' => 'Category is void; status cannot advance.', 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($this->hasStatusChangedAt()) {
            $sets[] = 'status_changed_at=NOW()';
        }
        $params[] = $id;
        $this->db->prepare('UPDATE supplier_categories SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    /**
     * Soft void when status supports void; otherwise mark inactive.
     * @return array{ok:bool,message:string,from_status:?string}
     */
    public function voidRecord(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Category not found.', 'from_status' => null];
        }
        $hasStatus = false;
        $supportsVoid = false;
        try {
            $col = $this->db->query("SHOW COLUMNS FROM supplier_categories LIKE 'status'")->fetch();
            $hasStatus = (bool)$col;
            if ($hasStatus && stripos((string)($col['Type'] ?? ''), 'void') !== false) {
                $supportsVoid = true;
            }
        } catch (\Throwable $e) {
        }
        if (!$hasStatus) {
            return ['ok' => false, 'message' => 'supplier_categories.status column missing; apply migration 106.', 'from_status' => null];
        }
        if ($supportsVoid) {
            return SoftLifecycle::void(
                'supplier_categories',
                $id,
                $reason,
                'SupplierCategories',
                'supplier_category',
                $row['name'] ?? ('#' . $id)
            );
        }
        return SoftLifecycle::transition(
            'supplier_categories',
            $id,
            'archive',
            'inactive',
            $reason,
            'SupplierCategories',
            'supplier_category',
            $row['name'] ?? ('#' . $id)
        );
    }

    private function hasStatusColumn(): bool
    {
        static $v = null;
        if ($v !== null) {
            return $v;
        }
        try {
            $v = (bool)$this->db->query("SHOW COLUMNS FROM supplier_categories LIKE 'status'")->fetch();
        } catch (\Throwable $e) {
            $v = false;
        }
        return $v;
    }

    private function hasStatusChangedAt(): bool
    {
        static $v = null;
        if ($v !== null) {
            return $v;
        }
        try {
            $v = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'supplier_categories' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $v = false;
        }
        return $v;
    }
}
