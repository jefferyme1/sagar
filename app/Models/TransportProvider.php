<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Transport / 3PL approval register.
 * Status column is approval_status. SoftLifecycle void uses that column.
 */
class TransportProvider extends Model
{
    public const CAPABILITY = [
        'ambient' => 'Ambient',
        'cold_chain_2_8' => 'Cold Chain 2-8C',
        'frozen' => 'Frozen',
        'controlled_drug' => 'Controlled Drug',
        'mixed' => 'Mixed Capability',
    ];

    public const STATUS = [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'conditional' => 'Conditional',
        'suspended' => 'Suspended',
        'rejected' => 'Rejected',
        'inactive' => 'Inactive',
        'void' => 'Void',
    ];

    /** Approval path. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'pending' => ['approved', 'conditional', 'rejected', 'inactive'],
        'approved' => ['conditional', 'suspended', 'inactive'],
        'conditional' => ['approved', 'suspended', 'rejected', 'inactive'],
        'suspended' => ['approved', 'conditional', 'inactive'],
        'rejected' => ['pending', 'inactive'],
        'inactive' => ['pending'],
    ];

    public const CREATE_STATUSES = [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'conditional' => 'Conditional',
        'inactive' => 'Inactive',
    ];

    private const BASE = "SELECT tp.*, ta.agreement_number, c.contractor_name, u.name approved_by_name
        FROM transport_providers tp
        LEFT JOIN technical_agreements ta ON ta.id=tp.technical_agreement_id
        LEFT JOIN contractors c ON c.id=tp.contractor_id
        LEFT JOIN users u ON u.id=tp.approved_by";

    public function rows(): array
    {
        return $this->db->query(
            self::BASE . " WHERE COALESCE(tp.approval_status,'pending') <> 'void' ORDER BY tp.review_date ASC, tp.company_name"
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM transport_providers WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $s = $this->db->prepare(self::BASE . ' WHERE tp.id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function contractors(): array
    {
        try {
            return $this->db->query(
                "SELECT id,contractor_name FROM contractors WHERE service_type IN ('transport','other') ORDER BY contractor_name"
            )->fetchAll();
        } catch (\Exception $e) {
            return [];
        }
    }

    public function agreements(): array
    {
        try {
            return $this->db->query(
                "SELECT id,agreement_number,party_name FROM technical_agreements WHERE agreement_type IN ('transport','contractor') ORDER BY agreement_number DESC"
            )->fetchAll();
        } catch (\Exception $e) {
            return [];
        }
    }

    public function users(): array
    {
        return $this->db->query('SELECT id,name FROM users ORDER BY name')->fetchAll();
    }

    public function create(array $d, int $by): int
    {
        $status = $d['approval_status'] ?? 'pending';
        if (!isset(self::CREATE_STATUSES[$status])) {
            $status = 'pending';
        }
        $hasChangedAt = $this->columnExists('status_changed_at');
        if ($hasChangedAt) {
            $s = $this->db->prepare(
                'INSERT INTO transport_providers
                 (provider_number,company_name,contractor_id,contact_name,email,phone,emergency_phone,website,portal_link,
                  approval_status,status_changed_at,gdp_declaration_file,insurance_file,licence_file,temperature_capability,
                  collection_responsibility,technical_agreement_id,review_date,approved_by,approval_date,notes,created_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,NOW(),?,?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $this->nextNumber(), $d['company_name'], $d['contractor_id'] ?: null, $d['contact_name'] ?: null,
                $d['email'] ?: null, $d['phone'] ?: null, $d['emergency_phone'] ?: null, $d['website'] ?: null,
                $d['portal_link'] ?: null, $status, $d['gdp_declaration_file'] ?: null, $d['insurance_file'] ?: null,
                $d['licence_file'] ?: null, $d['temperature_capability'], $d['collection_responsibility'] ?: null,
                $d['technical_agreement_id'] ?: null, $d['review_date'] ?: null, $d['approved_by'] ?: null,
                $d['approval_date'] ?: null, $d['notes'] ?: null, $by,
            ]);
        } else {
            $s = $this->db->prepare(
                'INSERT INTO transport_providers
                 (provider_number,company_name,contractor_id,contact_name,email,phone,emergency_phone,website,portal_link,
                  approval_status,gdp_declaration_file,insurance_file,licence_file,temperature_capability,
                  collection_responsibility,technical_agreement_id,review_date,approved_by,approval_date,notes,created_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $this->nextNumber(), $d['company_name'], $d['contractor_id'] ?: null, $d['contact_name'] ?: null,
                $d['email'] ?: null, $d['phone'] ?: null, $d['emergency_phone'] ?: null, $d['website'] ?: null,
                $d['portal_link'] ?: null, $status, $d['gdp_declaration_file'] ?: null, $d['insurance_file'] ?: null,
                $d['licence_file'] ?: null, $d['temperature_capability'], $d['collection_responsibility'] ?: null,
                $d['technical_agreement_id'] ?: null, $d['review_date'] ?: null, $d['approved_by'] ?: null,
                $d['approval_date'] ?: null, $d['notes'] ?: null, $by,
            ]);
        }
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $row = $this->find($id);
        $status = (string)($row['approval_status'] ?? 'pending');
        // Preserve approval_status on form edit; advanceStatus owns transitions.
        if (!empty($d['approval_status']) && isset(self::STATUS[$d['approval_status']]) && $d['approval_status'] !== 'void') {
            if ($this->isAllowedStatusChange($status, (string)$d['approval_status'], $row)) {
                $status = $d['approval_status'];
            }
        }

        $this->db->prepare(
            'UPDATE transport_providers SET company_name=?,contractor_id=?,contact_name=?,email=?,phone=?,emergency_phone=?,
             website=?,portal_link=?,approval_status=?,gdp_declaration_file=?,insurance_file=?,licence_file=?,
             temperature_capability=?,collection_responsibility=?,technical_agreement_id=?,review_date=?,
             approved_by=?,approval_date=?,notes=? WHERE id=?'
        )->execute([
            $d['company_name'], $d['contractor_id'] ?: null, $d['contact_name'] ?: null, $d['email'] ?: null,
            $d['phone'] ?: null, $d['emergency_phone'] ?: null, $d['website'] ?: null, $d['portal_link'] ?: null,
            $status, $d['gdp_declaration_file'] ?: null, $d['insurance_file'] ?: null, $d['licence_file'] ?: null,
            $d['temperature_capability'], $d['collection_responsibility'] ?: null,
            $d['technical_agreement_id'] ?: null, $d['review_date'] ?: null, $d['approved_by'] ?: null,
            $d['approval_date'] ?: null, $d['notes'] ?: null, $id,
        ]);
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
            return ['ok' => false, 'message' => 'Transport provider not found.', 'from' => null, 'to' => null];
        }
        $from = (string)($row['approval_status'] ?? 'pending');
        if ($from === 'void') {
            return ['ok' => false, 'message' => 'Provider is void; status cannot advance.', 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $sets = ['approval_status=?'];
        $params = [$to];
        if ($to === 'approved') {
            $sets[] = 'approved_by=COALESCE(approved_by, ?)';
            $params[] = $by ?: null;
            $sets[] = 'approval_date=COALESCE(approval_date, CURDATE())';
        }
        if ($this->columnExists('status_changed_at')) {
            $sets[] = 'status_changed_at=NOW()';
        }
        $params[] = $id;
        $this->db->prepare('UPDATE transport_providers SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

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
            return ['ok' => false, 'message' => 'Transport provider not found.'];
        }
        if (($row['approval_status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Provider is already void.'];
        }
        return SoftLifecycle::void(
            'transport_providers',
            $id,
            $reason,
            'Transport / 3PL',
            'transport_provider',
            $row['provider_number'] ?? (string)$id,
            null,
            'approval_status'
        );
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for transport providers. Use SoftLifecycle::void() with a mandatory reason.');
    }

    public function kpis(): array
    {
        return [
            'approved' => (int)$this->db->query("SELECT COUNT(*) FROM transport_providers WHERE approval_status='approved'")->fetchColumn(),
            'pending' => (int)$this->db->query("SELECT COUNT(*) FROM transport_providers WHERE approval_status='pending'")->fetchColumn(),
            'review_due' => (int)$this->db->query(
                "SELECT COUNT(*) FROM transport_providers WHERE review_date<=DATE_ADD(CURDATE(),INTERVAL 60 DAY) AND approval_status IN ('approved','conditional')"
            )->fetchColumn(),
            'cold_chain' => (int)$this->db->query(
                "SELECT COUNT(*) FROM transport_providers WHERE temperature_capability IN ('cold_chain_2_8','mixed') AND approval_status IN ('approved','conditional')"
            )->fetchColumn(),
        ];
    }

    private function nextNumber(): string
    {
        $y = date('Y');
        $s = $this->db->prepare('SELECT provider_number FROM transport_providers WHERE provider_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["3PL-$y-%"]);
        $last = $s->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('3PL-%s-%04d', $y, $n);
    }

    private function columnExists(string $column): bool
    {
        try {
            $s = $this->db->prepare(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'transport_providers' AND COLUMN_NAME = ?"
            );
            $s->execute([$column]);
            return (int)$s->fetchColumn() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
