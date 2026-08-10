<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Legacy Contracts — SoftLifecycle void.
 * Path draft→active→expired|terminated|renewed. E-sign on activate/terminate.
 */
class Contract extends Model
{
    public const STATUSES = [
        'draft' => 'Draft',
        'active' => 'Active',
        'expired' => 'Expired',
        'renewed' => 'Renewed',
        'terminated' => 'Terminated',
        'void' => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'draft' => ['active'],
        'active' => ['expired', 'terminated', 'renewed'],
    ];

    public function paginate(array $filters, int $page, int $perPage): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['status'])) {
            $where[] = 'c.status = ?';
            $params[] = $filters['status'];
        } elseif (empty($filters['include_void'])) {
            $where[] = "c.status <> 'void'";
        }
        if (!empty($filters['supplier_id'])) {
            $where[] = 'c.supplier_id = ?';
            $params[] = $filters['supplier_id'];
        }
        if (!empty($filters['type'])) {
            $where[] = 'c.contract_type = ?';
            $params[] = $filters['type'];
        }
        $wsql = 'WHERE ' . implode(' AND ', $where);

        $cnt = $this->db->prepare("SELECT COUNT(*) FROM contracts c {$wsql}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(
            "SELECT c.*, s.company_name FROM contracts c LEFT JOIN suppliers s ON s.id=c.supplier_id
             {$wsql} ORDER BY c.created_at DESC LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT c.*, s.company_name FROM contracts c LEFT JOIN suppliers s ON s.id=c.supplier_id WHERE c.id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT c.*, s.company_name, u.name AS reviewed_by_name, uc.name AS created_by_name
             FROM contracts c
             LEFT JOIN suppliers s ON s.id=c.supplier_id
             LEFT JOIN users u ON u.id=c.reviewed_by
             LEFT JOIN users uc ON uc.id=c.created_by
             WHERE c.id=?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $d, int $createdBy): int
    {
        $conNum = nextContractNumber();
        $stmt = $this->db->prepare(
            "INSERT INTO contracts (contract_number,supplier_id,contract_type,title,description,start_date,end_date,renewal_date,status,contract_value,currency,signatory_name,supplier_signatory_name,document_reference,key_terms,review_date,reviewed_by,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        $stmt->execute([
            $conNum, $d['supplier_id'], $d['contract_type'], $d['title'], $d['description'] ?: null,
            $d['start_date'], $d['end_date'] ?: null, $d['renewal_date'] ?: null, $d['status'],
            $d['contract_value'] !== '' ? (float)$d['contract_value'] : null, $d['currency'],
            $d['signatory_name'] ?: null, $d['supplier_signatory_name'] ?: null, $d['document_reference'] ?: null,
            $d['key_terms'] ?: null, $d['review_date'] ?: null, $d['reviewed_by'] ?: null, $createdBy,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $stmt = $this->db->prepare(
            "UPDATE contracts SET supplier_id=?, contract_type=?, title=?, description=?, start_date=?, end_date=?, renewal_date=?, status=?, contract_value=?, currency=?, signatory_name=?, supplier_signatory_name=?, document_reference=?, key_terms=?, review_date=?, reviewed_by=? WHERE id=?"
        );
        $stmt->execute([
            $d['supplier_id'], $d['contract_type'], $d['title'], $d['description'] ?: null,
            $d['start_date'], $d['end_date'] ?: null, $d['renewal_date'] ?: null, $d['status'],
            $d['contract_value'] !== '' ? (float)$d['contract_value'] : null, $d['currency'],
            $d['signatory_name'] ?: null, $d['supplier_signatory_name'] ?: null, $d['document_reference'] ?: null,
            $d['key_terms'] ?: null, $d['review_date'] ?: null, $d['reviewed_by'] ?: null, $id,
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
     * @return array{ok:bool,message:string,from:?string,to:?string,requires_esign:bool}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Contract not found.', 'from' => null, 'to' => null, 'requires_esign' => false];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['expired', 'renewed', 'terminated', 'void'], true)) {
            return ['ok' => false, 'message' => "Contract is {$from}; status cannot advance.", 'from' => $from, 'to' => null, 'requires_esign' => false];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to, 'requires_esign' => false];
        }
        if ($to === 'active') {
            if (empty($row['supplier_id'])) {
                return ['ok' => false, 'message' => 'Supplier is required before activating.', 'from' => $from, 'to' => $to, 'requires_esign' => true];
            }
            if (trim((string)($row['title'] ?? '')) === '') {
                return ['ok' => false, 'message' => 'Title is required before activating.', 'from' => $from, 'to' => $to, 'requires_esign' => true];
            }
            if (empty($row['start_date'])) {
                return ['ok' => false, 'message' => 'Start date is required before activating.', 'from' => $from, 'to' => $to, 'requires_esign' => true];
            }
        }

        $sets = ['status=?'];
        $params = [$to];
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'contracts' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE contracts SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status advanced from ' . $from . ' to ' . $to . '.',
            'from' => $from,
            'to' => $to,
            'requires_esign' => in_array($to, ['active', 'terminated'], true),
        ];
    }

    public function void(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Contract not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Contract is already void.'];
        }
        return SoftLifecycle::void(
            'contracts',
            $id,
            $reason,
            'Contracts',
            'contract',
            $row['contract_number'] ?? ('#' . $id)
        );
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for contracts. Use SoftLifecycle::void() with a mandatory reason.');
    }
}
