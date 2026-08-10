<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Account reopening — inactive/suspended customers requesting to trade again.
 * SoftLifecycle void. E-sign on approve/close.
 */
class AccountReopening extends Model
{
    public const DECISIONS = [
        'pending' => 'Pending',
        'reopen' => 'Reopen',
        'reject' => 'Reject',
        'conditional' => 'Conditional Approval',
    ];

    public const STATUS = [
        'open' => 'Open',
        'under_review' => 'Under Review',
        'rp_review' => 'RP Review',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'closed' => 'Closed',
        'void' => 'Void',
    ];

    /** Forward path. Void via SoftLifecycle. E-sign on approve/close. */
    public const TRANSITIONS = [
        'open' => ['under_review'],
        'under_review' => ['rp_review'],
        'rp_review' => ['approved', 'rejected'],
        'approved' => ['closed'],
        'rejected' => ['closed'],
    ];

    public const CREATE_STATUSES = [
        'open' => 'Open',
    ];

    public function rows(): array
    {
        return $this->db->query(
            "SELECT ar.*,c.customer_name,u.name rp_approved_by_name
             FROM account_reopenings ar
             LEFT JOIN customers c ON c.id=ar.customer_id
             LEFT JOIN users u ON u.id=ar.rp_approved_by
             ORDER BY ar.request_date DESC,ar.id DESC"
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM account_reopenings WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $s = $this->db->prepare(
            "SELECT ar.*,c.customer_name,u.name rp_approved_by_name
             FROM account_reopenings ar
             LEFT JOIN customers c ON c.id=ar.customer_id
             LEFT JOIN users u ON u.id=ar.rp_approved_by
             WHERE ar.id=?"
        );
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function customers(): array
    {
        return $this->db->query(
            'SELECT id,customer_name,account_status,risk_rating,licence_number FROM customers ORDER BY customer_name'
        )->fetchAll();
    }

    public function users(): array
    {
        return $this->db->query('SELECT id,name FROM users ORDER BY name')->fetchAll();
    }

    public function create(array $d, int $by): int
    {
        $num = $this->nextNumber();
        $status = $d['status'] ?? 'open';
        if (!isset(self::CREATE_STATUSES[$status])) {
            $status = 'open';
        }
        if ($this->hasStatusChangedAt()) {
            $s = $this->db->prepare(
                'INSERT INTO account_reopenings (reopening_number,customer_id,request_date,inactive_reason,new_licence_check,updated_questionnaire,complaint_issue_review,risk_rating_update,rp_approved_by,rp_approval_date,decision,conditions,evidence_file,status,status_changed_at,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),?)'
            );
            $s->execute([
                $num, $d['customer_id'], $d['request_date'], $d['inactive_reason'], $d['new_licence_check'],
                $d['updated_questionnaire'] ?: null, $d['complaint_issue_review'] ?: null, $d['risk_rating_update'],
                $d['rp_approved_by'] ?: null, $d['rp_approval_date'] ?: null, $d['decision'],
                $d['conditions'] ?: null, $d['evidence_file'] ?: null, $status, $by,
            ]);
        } else {
            $s = $this->db->prepare(
                'INSERT INTO account_reopenings (reopening_number,customer_id,request_date,inactive_reason,new_licence_check,updated_questionnaire,complaint_issue_review,risk_rating_update,rp_approved_by,rp_approval_date,decision,conditions,evidence_file,status,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $num, $d['customer_id'], $d['request_date'], $d['inactive_reason'], $d['new_licence_check'],
                $d['updated_questionnaire'] ?: null, $d['complaint_issue_review'] ?: null, $d['risk_rating_update'],
                $d['rp_approved_by'] ?: null, $d['rp_approval_date'] ?: null, $d['decision'],
                $d['conditions'] ?: null, $d['evidence_file'] ?: null, $status, $by,
            ]);
        }
        $id = (int)$this->db->lastInsertId();
        $this->applyDecision((int)$d['customer_id'], $d['decision']);
        return $id;
    }

    public function update(int $id, array $d): void
    {
        $this->db->prepare(
            'UPDATE account_reopenings SET customer_id=?,request_date=?,inactive_reason=?,new_licence_check=?,updated_questionnaire=?,complaint_issue_review=?,risk_rating_update=?,rp_approved_by=?,rp_approval_date=?,decision=?,conditions=?,evidence_file=?,status=? WHERE id=?'
        )->execute([
            $d['customer_id'], $d['request_date'], $d['inactive_reason'], $d['new_licence_check'],
            $d['updated_questionnaire'] ?: null, $d['complaint_issue_review'] ?: null, $d['risk_rating_update'],
            $d['rp_approved_by'] ?: null, $d['rp_approval_date'] ?: null, $d['decision'],
            $d['conditions'] ?: null, $d['evidence_file'] ?: null, $d['status'], $id,
        ]);
        $this->applyDecision((int)$d['customer_id'], $d['decision']);
    }

    public function kpis(): array
    {
        return [
            'open' => (int)$this->db->query("SELECT COUNT(*) FROM account_reopenings WHERE status NOT IN ('closed','void','rejected')")->fetchColumn(),
            'approved' => (int)$this->db->query("SELECT COUNT(*) FROM account_reopenings WHERE decision='reopen'")->fetchColumn(),
            'conditional' => (int)$this->db->query("SELECT COUNT(*) FROM account_reopenings WHERE decision='conditional'")->fetchColumn(),
        ];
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

    public function requiresEsign(string $to): bool
    {
        return in_array($to, ['approved', 'closed'], true);
    }

    /**
     * @return array{ok:bool,message:string,from:?string,to:?string,requires_esign:bool}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Reopening not found.', 'from' => null, 'to' => null, 'requires_esign' => false];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['closed', 'void'], true)) {
            return ['ok' => false, 'message' => "Reopening is {$from}; status cannot advance.", 'from' => $from, 'to' => null, 'requires_esign' => false];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to, 'requires_esign' => false];
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($this->hasStatusChangedAt()) {
            $sets[] = 'status_changed_at=NOW()';
        }
        if ($to === 'approved' && $by > 0) {
            $sets[] = 'rp_approved_by=?';
            $params[] = $by;
            $sets[] = 'rp_approval_date=CURDATE()';
        }
        $params[] = $id;
        $this->db->prepare('UPDATE account_reopenings SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status advanced from ' . $from . ' to ' . $to . '.',
            'from' => $from,
            'to' => $to,
            'requires_esign' => $this->requiresEsign($to),
        ];
    }

    public function voidRecord(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Reopening not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Reopening is already void.'];
        }
        $result = SoftLifecycle::void(
            'account_reopenings',
            $id,
            $reason,
            'Account Reopenings',
            'account_reopening',
            $row['reopening_number'] ?? ('#' . $id)
        );
        return $result;
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for account reopenings. Use SoftLifecycle::void() with a mandatory reason.');
    }

    private function applyDecision(int $customerId, string $decision): void
    {
        if ($decision === 'reopen') {
            $this->db->prepare("UPDATE customers SET account_status='active', approval_status='approved' WHERE id=?")->execute([$customerId]);
        } elseif ($decision === 'conditional') {
            $this->db->prepare("UPDATE customers SET account_status='active', approval_status='pending' WHERE id=?")->execute([$customerId]);
        }
    }

    private function nextNumber(): string
    {
        $y = date('Y');
        $s = $this->db->prepare('SELECT reopening_number FROM account_reopenings WHERE reopening_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["AR-$y-%"]);
        $last = $s->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('AR-%s-%04d', $y, $n);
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
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='account_reopenings' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }
}
