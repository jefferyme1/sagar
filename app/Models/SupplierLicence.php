<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Supplier licence register. Status added in phase 1ai (was is_active only).
 * active↔inactive; SoftLifecycle void. Keeps is_active in sync.
 */
class SupplierLicence extends Model
{
    public const LICENCE_TYPES = [
        'WDA(H)',
        "Manufacturer's Authorisation (MA)",
        'GMP Certificate',
        'GDP Certificate',
        'Specials (MS) Licence',
        'Import Licence',
        'Controlled Drugs Licence',
        'GPhC Registration',
        'ISO 9001',
        'ISO 13485',
        'UKCA Declaration',
        'CE Mark',
        'MHRA Registration',
        'NHS Framework',
        'Other',
    ];

    public const STATUS = [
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

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM supplier_licences WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(int $supplierId, array $d, string $licenceType): int
    {
        $status = $this->resolveStatusFromInput($d);
        $isActive = $status === 'active' ? 1 : 0;
        $hasStatus = $this->hasColumn('status');
        $hasChangedAt = $this->hasColumn('status_changed_at');

        if ($hasStatus && $hasChangedAt) {
            $stmt = $this->db->prepare('
                INSERT INTO supplier_licences
                  (supplier_id, licence_type, licence_number, issuing_authority,
                   issue_date, expiry_date, is_active, status, status_changed_at, document_ref, notes)
                VALUES (?,?,?,?,?,?,?,?,NOW(),?,?)
            ');
            $stmt->execute([
                $supplierId, $licenceType, $d['licence_number'], $d['issuing_authority'],
                $d['issue_date'] ?: null, $d['expiry_date'] ?: null, $isActive, $status,
                $d['document_ref'] ?: null, $d['notes'] ?: null,
            ]);
        } elseif ($hasStatus) {
            $stmt = $this->db->prepare('
                INSERT INTO supplier_licences
                  (supplier_id, licence_type, licence_number, issuing_authority,
                   issue_date, expiry_date, is_active, status, document_ref, notes)
                VALUES (?,?,?,?,?,?,?,?,?,?)
            ');
            $stmt->execute([
                $supplierId, $licenceType, $d['licence_number'], $d['issuing_authority'],
                $d['issue_date'] ?: null, $d['expiry_date'] ?: null, $isActive, $status,
                $d['document_ref'] ?: null, $d['notes'] ?: null,
            ]);
        } else {
            $stmt = $this->db->prepare('
                INSERT INTO supplier_licences
                  (supplier_id, licence_type, licence_number, issuing_authority,
                   issue_date, expiry_date, is_active, document_ref, notes)
                VALUES (?,?,?,?,?,?,?,?,?)
            ');
            $stmt->execute([
                $supplierId, $licenceType, $d['licence_number'], $d['issuing_authority'],
                $d['issue_date'] ?: null, $d['expiry_date'] ?: null, $isActive,
                $d['document_ref'] ?: null, $d['notes'] ?: null,
            ]);
        }
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d, string $licenceType): void
    {
        $row = $this->find($id);
        $status = $row['status'] ?? (((int)($d['is_active'] ?? 1) === 1) ? 'active' : 'inactive');
        // Preserve status on form edit; advanceStatus owns transitions. Sync is_active from status.
        if (!empty($d['status']) && isset(self::STATUS[$d['status']]) && $d['status'] !== 'void') {
            if ($this->isAllowedStatusChange((string)$status, (string)$d['status'], $row)) {
                $status = $d['status'];
            }
        } elseif (array_key_exists('is_active', $d) && !$this->hasColumn('status')) {
            $status = ((int)$d['is_active'] === 1) ? 'active' : 'inactive';
        }
        $isActive = $status === 'active' ? 1 : 0;

        if ($this->hasColumn('status')) {
            $this->db->prepare('
                UPDATE supplier_licences SET
                    licence_type=?, licence_number=?, issuing_authority=?,
                    issue_date=?, expiry_date=?, is_active=?, status=?,
                    document_ref=?, notes=?
                WHERE id=?
            ')->execute([
                $licenceType, $d['licence_number'], $d['issuing_authority'],
                $d['issue_date'] ?: null, $d['expiry_date'] ?: null, $isActive, $status,
                $d['document_ref'] ?: null, $d['notes'] ?: null, $id,
            ]);
        } else {
            $this->db->prepare('
                UPDATE supplier_licences SET
                    licence_type=?, licence_number=?, issuing_authority=?,
                    issue_date=?, expiry_date=?, is_active=?,
                    document_ref=?, notes=?
                WHERE id=?
            ')->execute([
                $licenceType, $d['licence_number'], $d['issuing_authority'],
                $d['issue_date'] ?: null, $d['expiry_date'] ?: null, $isActive,
                $d['document_ref'] ?: null, $d['notes'] ?: null, $id,
            ]);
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
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Licence not found.', 'from' => null, 'to' => null];
        }
        $from = (string)($row['status'] ?? (((int)($row['is_active'] ?? 1) === 1) ? 'active' : 'inactive'));
        if ($from === 'void') {
            return ['ok' => false, 'message' => 'Licence is void; status cannot advance.', 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $isActive = $to === 'active' ? 1 : 0;
        $sets = ['is_active=?'];
        $params = [$isActive];
        if ($this->hasColumn('status')) {
            $sets[] = 'status=?';
            $params[] = $to;
        }
        if ($this->hasColumn('status_changed_at')) {
            $sets[] = 'status_changed_at=NOW()';
        }
        $params[] = $id;
        $this->db->prepare('UPDATE supplier_licences SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status advanced from ' . $from . ' to ' . $to . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    public function voidRecord(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Licence not found.'];
        }
        $from = (string)($row['status'] ?? 'active');
        if ($from === 'void') {
            return ['ok' => false, 'message' => 'Licence is already void.'];
        }
        if (!$this->hasColumn('status')) {
            return ['ok' => false, 'message' => 'Status column missing; apply migration 122.'];
        }
        $result = SoftLifecycle::void(
            'supplier_licences',
            $id,
            $reason,
            'Suppliers',
            'supplier_licence',
            ($row['licence_type'] ?? 'Licence') . ' ' . ($row['licence_number'] ?? ('#' . $id))
        );
        if ($result['ok']) {
            try {
                $this->db->prepare('UPDATE supplier_licences SET is_active=0 WHERE id=?')->execute([$id]);
            } catch (\Throwable $e) {
            }
        }
        return $result;
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for supplier licences. Use SoftLifecycle::void() with a mandatory reason.');
    }

    private function resolveStatusFromInput(array $d): string
    {
        if (!empty($d['status']) && isset(self::CREATE_STATUSES[$d['status']])) {
            return $d['status'];
        }
        return (!empty($d['is_active']) && $d['is_active'] !== '0') ? 'active' : 'inactive';
    }

    private function hasColumn(string $column): bool
    {
        static $cache = [];
        if (array_key_exists($column, $cache)) {
            return $cache[$column];
        }
        try {
            $s = $this->db->prepare(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_licences' AND COLUMN_NAME=?"
            );
            $s->execute([$column]);
            $cache[$column] = (int)$s->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $cache[$column] = false;
        }
        return $cache[$column];
    }
}
