<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Department contacts for customer / supplier / contractor masters.
 * Polymorphic party_type + party_id (app-validated). SoftLifecycle void only.
 * Statuses: active/void. No forward advances (create=active; void SoftLifecycle).
 */
class PartyContact extends Model
{
    public const DEPARTMENTS = [
        'main' => 'Main',
        'orders' => 'Orders',
        'accounts' => 'Accounts',
        'quality_recall' => 'Quality / Recall',
        'delivery' => 'Delivery / Collection',
        'emergency' => 'Emergency',
        'rp' => 'Responsible Person',
        'qp' => 'Qualified Person',
        'other' => 'Other',
    ];

    public const PARTY_TYPES = ['customer', 'supplier', 'contractor'];

    public const STATUSES = [
        'active' => 'Active',
        'void' => 'Void',
    ];

    /** No forward advances. Create=active only; void via SoftLifecycle. */
    public const TRANSITIONS = [];

    public const CREATE_STATUSES = [
        'active' => 'Active',
    ];

    public function forParty(string $partyType, int $partyId, bool $activeOnly = true): array
    {
        if (!in_array($partyType, self::PARTY_TYPES, true)) {
            return [];
        }
        try {
            $sql = 'SELECT * FROM party_contacts WHERE party_type=? AND party_id=?';
            if ($activeOnly) {
                $sql .= " AND status='active'";
            }
            $sql .= ' ORDER BY is_primary DESC, FIELD(department,'
                . "'main','orders','accounts','quality_recall','delivery','emergency','rp','qp','other'"
                . '), id';
            $s = $this->db->prepare($sql);
            $s->execute([$partyType, $partyId]);
            return $s->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM party_contacts WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function partyExists(string $partyType, int $partyId): bool
    {
        $map = [
            'customer' => 'customers',
            'supplier' => 'suppliers',
            'contractor' => 'contractors',
        ];
        if (!isset($map[$partyType]) || $partyId < 1) {
            return false;
        }
        try {
            $s = $this->db->prepare('SELECT COUNT(*) FROM `' . $map[$partyType] . '` WHERE id=?');
            $s->execute([$partyId]);
            return (int)$s->fetchColumn() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function create(array $d, int $by): int
    {
        if ($this->hasStatusChangedAt()) {
            $s = $this->db->prepare(
                'INSERT INTO party_contacts
                 (party_type, party_id, department, contact_name, job_title, email, phone, mobile, is_primary, status, status_changed_at, notes, created_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,NOW(),?,?)'
            );
            $s->execute([
                $d['party_type'],
                (int)$d['party_id'],
                $d['department'],
                $this->nullIfEmpty($d['contact_name'] ?? null),
                $this->nullIfEmpty($d['job_title'] ?? null),
                $this->nullIfEmpty($d['email'] ?? null),
                $this->nullIfEmpty($d['phone'] ?? null),
                $this->nullIfEmpty($d['mobile'] ?? null),
                !empty($d['is_primary']) ? 1 : 0,
                'active',
                $this->nullIfEmpty($d['notes'] ?? null),
                $by ?: null,
            ]);
        } else {
            $s = $this->db->prepare(
                'INSERT INTO party_contacts
                 (party_type, party_id, department, contact_name, job_title, email, phone, mobile, is_primary, status, notes, created_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $d['party_type'],
                (int)$d['party_id'],
                $d['department'],
                $this->nullIfEmpty($d['contact_name'] ?? null),
                $this->nullIfEmpty($d['job_title'] ?? null),
                $this->nullIfEmpty($d['email'] ?? null),
                $this->nullIfEmpty($d['phone'] ?? null),
                $this->nullIfEmpty($d['mobile'] ?? null),
                !empty($d['is_primary']) ? 1 : 0,
                'active',
                $this->nullIfEmpty($d['notes'] ?? null),
                $by ?: null,
            ]);
        }
        $id = (int)$this->db->lastInsertId();
        if (!empty($d['is_primary'])) {
            $this->clearOtherPrimaries($d['party_type'], (int)$d['party_id'], $id);
        }
        return $id;
    }

    public function update(int $id, array $d): void
    {
        $s = $this->db->prepare(
            'UPDATE party_contacts SET department=?, contact_name=?, job_title=?, email=?, phone=?, mobile=?, is_primary=?, notes=?
             WHERE id=? AND status=\'active\''
        );
        $s->execute([
            $d['department'],
            $this->nullIfEmpty($d['contact_name'] ?? null),
            $this->nullIfEmpty($d['job_title'] ?? null),
            $this->nullIfEmpty($d['email'] ?? null),
            $this->nullIfEmpty($d['phone'] ?? null),
            $this->nullIfEmpty($d['mobile'] ?? null),
            !empty($d['is_primary']) ? 1 : 0,
            $this->nullIfEmpty($d['notes'] ?? null),
            $id,
        ]);
        if (!empty($d['is_primary'])) {
            $row = $this->find($id);
            if ($row) {
                $this->clearOtherPrimaries($row['party_type'], (int)$row['party_id'], $id);
            }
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

    public function void(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Contact not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Contact is already void.'];
        }
        $ref = trim(($row['contact_name'] ?? '') . ' / ' . ($row['email'] ?? '') . ' [' . $row['department'] . ']');
        return SoftLifecycle::void(
            'party_contacts',
            $id,
            $reason,
            'Party Contacts',
            'party_contact',
            $ref !== ' /  []' ? $ref : ('#' . $id)
        );
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete is disabled for party contacts. Use SoftLifecycle::void.');
    }

    private function clearOtherPrimaries(string $partyType, int $partyId, int $keepId): void
    {
        $s = $this->db->prepare(
            "UPDATE party_contacts SET is_primary=0 WHERE party_type=? AND party_id=? AND id!=? AND status='active'"
        );
        $s->execute([$partyType, $partyId, $keepId]);
    }

    private function nullIfEmpty(?string $v): ?string
    {
        $v = trim((string)$v);
        return $v === '' ? null : $v;
    }

    private function hasStatusChangedAt(): bool
    {
        static $has = null;
        if ($has !== null) {
            return $has;
        }
        try {
            $has = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='party_contacts' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }
}
