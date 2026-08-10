<?php
namespace App\Models;

use App\Core\Model;

/**
 * Shared categories for Customers AND Suppliers (Trading Partners).
 */
class PartyCategory extends Model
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
        $sql = 'SELECT * FROM party_categories';
        if ($activeOnly) {
            $sql .= " WHERE status='active'";
        }
        $sql .= ' ORDER BY sort_order, name';
        try {
            return $this->db->query($sql)->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** Alias used by forms (same shape as legacy supplier categories). */
    public function allWithUsage(): array
    {
        try {
            return $this->db->query(
                "SELECT pc.*,
                        (SELECT COUNT(*) FROM customer_category_map ccm WHERE ccm.category_id=pc.id AND COALESCE(ccm.status,'active')<>'void')
                      + (SELECT COUNT(*) FROM supplier_party_category_map scm WHERE scm.category_id=pc.id AND COALESCE(scm.status,'active')<>'void') AS usage_count,
                        (SELECT COUNT(*) FROM customer_category_map ccm WHERE ccm.category_id=pc.id AND COALESCE(ccm.status,'active')<>'void')
                      + (SELECT COUNT(*) FROM supplier_party_category_map scm WHERE scm.category_id=pc.id AND COALESCE(scm.status,'active')<>'void') AS supplier_count
                 FROM party_categories pc
                 ORDER BY pc.sort_order, pc.name"
            )->fetchAll();
        } catch (\Throwable $e) {
            return $this->all(false);
        }
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM party_categories WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function slugExists(string $slug, int $excludeId = 0): bool
    {
        if ($excludeId > 0) {
            $s = $this->db->prepare('SELECT COUNT(*) FROM party_categories WHERE slug=? AND id!=?');
            $s->execute([$slug, $excludeId]);
        } else {
            $s = $this->db->prepare('SELECT COUNT(*) FROM party_categories WHERE slug=?');
            $s->execute([$slug]);
        }
        return (int)$s->fetchColumn() > 0;
    }

    public function create(array $d): int
    {
        $slug = $d['slug'] ?: strtolower(preg_replace('/[^a-z0-9]+/i', '-', $d['name']));
        $s = $this->db->prepare(
            'INSERT INTO party_categories (name, slug, description, color, icon, requires_licence, licence_type, sort_order, status)
             VALUES (?,?,?,?,?,?,?,?,?)'
        );
        $s->execute([
            $d['name'], $slug, $d['description'] ?: null, $d['color'] ?: '#0d6efd',
            $d['icon'] ?: 'tag', (int)($d['reqLic'] ?? $d['requires_licence'] ?? 0),
            $d['licType'] ?? $d['licence_type'] ?? null,
            (int)($d['sortOrder'] ?? $d['sort_order'] ?? 0),
            $d['status'] ?: 'active',
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        // Preserve status when not provided (edit modal does not post status; advanceStatus owns transitions).
        $status = $d['status'] ?? null;
        if ($status === null || $status === '') {
            $row = $this->find($id);
            $status = $row['status'] ?? 'active';
        }
        $this->db->prepare(
            'UPDATE party_categories SET name=?, slug=?, description=?, color=?, icon=?, requires_licence=?, licence_type=?, sort_order=?, status=? WHERE id=?'
        )->execute([
            $d['name'], $d['slug'], $d['description'] ?: null, $d['color'] ?: '#0d6efd',
            $d['icon'] ?: 'tag', (int)($d['reqLic'] ?? $d['requires_licence'] ?? 0),
            $d['licType'] ?? $d['licence_type'] ?? null,
            (int)($d['sortOrder'] ?? $d['sort_order'] ?? 0),
            $status ?: 'active', $id,
        ]);
    }

    public function usageCount(int $id): int
    {
        $c = (int)$this->db->query(
            "SELECT COUNT(*) FROM customer_category_map WHERE category_id=" . (int)$id . " AND COALESCE(status,'active')<>'void'"
        )->fetchColumn();
        $s = (int)$this->db->query(
            "SELECT COUNT(*) FROM supplier_party_category_map WHERE category_id=" . (int)$id . " AND COALESCE(status,'active')<>'void'"
        )->fetchColumn();
        return $c + $s;
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete is disabled for partner categories. Use SoftLifecycle::void.');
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
            return ['ok' => false, 'message' => 'Category not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if ($from === 'void') {
            return ['ok' => false, 'message' => 'Category is void; status cannot advance.', 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $sets = ['status=?'];
        $params = [$to];
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'party_categories' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE party_categories SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    public function customerCategoryIds(int $customerId): array
    {
        $s = $this->db->prepare(
            "SELECT category_id FROM customer_category_map WHERE customer_id=? AND COALESCE(status,'active')<>'void'"
        );
        $s->execute([$customerId]);
        return array_map('intval', $s->fetchAll(\PDO::FETCH_COLUMN));
    }

    public function supplierCategoryIds(int $supplierId): array
    {
        $s = $this->db->prepare(
            "SELECT category_id FROM supplier_party_category_map WHERE supplier_id=? AND COALESCE(status,'active')<>'void'"
        );
        $s->execute([$supplierId]);
        return array_map('intval', $s->fetchAll(\PDO::FETCH_COLUMN));
    }

    public function categoriesForCustomer(int $customerId): array
    {
        $s = $this->db->prepare(
            "SELECT pc.* FROM party_categories pc
             JOIN customer_category_map m ON m.category_id=pc.id
             WHERE m.customer_id=? AND COALESCE(m.status,'active')<>'void'
             ORDER BY pc.sort_order, pc.name"
        );
        $s->execute([$customerId]);
        return $s->fetchAll();
    }

    public function categoriesForSupplier(int $supplierId): array
    {
        $s = $this->db->prepare(
            "SELECT pc.* FROM party_categories pc
             JOIN supplier_party_category_map m ON m.category_id=pc.id
             WHERE m.supplier_id=? AND COALESCE(m.status,'active')<>'void'
             ORDER BY pc.sort_order, pc.name"
        );
        $s->execute([$supplierId]);
        return $s->fetchAll();
    }

    public function setCustomerCategories(int $customerId, array $categoryIds): void
    {
        (new Customer())->syncCategories($customerId, $categoryIds);
    }

    public function setSupplierCategories(int $supplierId, array $categoryIds): void
    {
        (new Supplier())->syncCategories($supplierId, $categoryIds);
    }

    public function linkPartners(int $customerId, int $supplierId): void
    {
        if ($customerId > 0 && $supplierId > 0) {
            $this->db->prepare('UPDATE customers SET linked_supplier_id=? WHERE id=?')->execute([$supplierId, $customerId]);
            $this->db->prepare('UPDATE suppliers SET linked_customer_id=? WHERE id=?')->execute([$customerId, $supplierId]);
        }
    }
}
