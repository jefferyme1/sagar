<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Shared tax categories for accounts exports / classification.
 * active↔inactive; SoftLifecycle void. Not used in VAT amount calc (line vat_rate).
 */
class TaxCategory extends Model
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

    public function rows(bool $activeOnly = false): array
    {
        $filter = '';
        if ($activeOnly && $this->hasStatusColumn()) {
            $filter = " WHERE COALESCE(status,'active')='active'";
        }
        return $this->db->query(
            "SELECT * FROM tax_categories{$filter} ORDER BY sort_order,name"
        )->fetchAll();
    }

    /** Active categories for invoice/credit pickers (void/inactive excluded). */
    public function activeForSelect(): array
    {
        if ($this->hasStatusColumn()) {
            return $this->db->query(
                "SELECT id,name FROM tax_categories WHERE COALESCE(status,'active')='active' ORDER BY sort_order,name"
            )->fetchAll();
        }
        return $this->db->query('SELECT id,name FROM tax_categories ORDER BY sort_order,name')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM tax_categories WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function create(array $d): int
    {
        $slug = $this->slug($d['name']);
        $status = $d['status'] ?? 'active';
        if (!isset(self::CREATE_STATUSES[$status])) {
            $status = 'active';
        }
        if ($this->hasStatusColumn()) {
            $s = $this->db->prepare(
                'INSERT INTO tax_categories (name,slug,description,sort_order,status) VALUES (?,?,?,?,?)'
            );
            $s->execute([$d['name'], $slug, $d['description'] ?: null, (int)$d['sort_order'], $status]);
        } else {
            $s = $this->db->prepare(
                'INSERT INTO tax_categories (name,slug,description,sort_order) VALUES (?,?,?,?)'
            );
            $s->execute([$d['name'], $slug, $d['description'] ?: null, (int)$d['sort_order']]);
        }
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $slug = $this->slug($d['name']);
        // Preserve status when not provided (advanceStatus owns transitions).
        $status = $d['status'] ?? null;
        $prev = $this->find($id);
        if ($status === null || $status === '') {
            $status = $prev['status'] ?? 'active';
        }
        if ($this->hasStatusColumn()) {
            $sets = 'name=?,slug=?,description=?,sort_order=?,status=?';
            $params = [$d['name'], $slug, $d['description'] ?: null, (int)$d['sort_order'], $status ?: 'active'];
            if ($this->hasStatusChangedAt() && ($prev['status'] ?? '') !== $status) {
                $sets .= ', status_changed_at=NOW()';
            }
            $params[] = $id;
            $this->db->prepare("UPDATE tax_categories SET {$sets} WHERE id=?")->execute($params);
        } else {
            $this->db->prepare(
                'UPDATE tax_categories SET name=?,slug=?,description=?,sort_order=? WHERE id=?'
            )->execute([$d['name'], $slug, $d['description'] ?: null, (int)$d['sort_order'], $id]);
        }
    }

    public function usage(int $id): array
    {
        $out = [];
        foreach (['contractor_invoices', 'supplier_invoices', 'customer_invoices', 'credit_notes'] as $t) {
            try {
                $s = $this->db->prepare("SELECT COUNT(*) FROM {$t} WHERE tax_category_id=?");
                $s->execute([$id]);
                $out[$t] = (int)$s->fetchColumn();
            } catch (\Exception $e) {
                $out[$t] = 0;
            }
        }
        return $out;
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for tax categories. Use SoftLifecycle::void() with a mandatory reason.');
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
            return ['ok' => false, 'message' => 'Tax category not found.', 'from' => null, 'to' => null];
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
        $this->db->prepare('UPDATE tax_categories SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    /**
     * @return array{ok:bool,message:string,from_status:?string}
     */
    public function voidRecord(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Tax category not found.', 'from_status' => null];
        }
        if (!$this->hasStatusColumn()) {
            return ['ok' => false, 'message' => 'tax_categories.status column missing; apply migration 142.', 'from_status' => null];
        }
        return SoftLifecycle::void(
            'tax_categories',
            $id,
            $reason,
            'Tax Categories',
            'tax_category',
            $row['name'] ?? ('#' . $id)
        );
    }

    private function slug(string $name): string
    {
        $s = strtolower(trim($name));
        $s = preg_replace('/[^a-z0-9]+/', '_', $s);
        return trim($s, '_') ?: 'category';
    }

    private function hasStatusColumn(): bool
    {
        static $v = null;
        if ($v !== null) {
            return $v;
        }
        try {
            $v = (bool)$this->db->query("SHOW COLUMNS FROM tax_categories LIKE 'status'")->fetch();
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
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tax_categories' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $v = false;
        }
        return $v;
    }
}
