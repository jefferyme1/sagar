<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Account statements — customer debtor / supplier creditor.
 * SoftLifecycle void. No e-sign (accounts document, not GDP controlled record).
 */
class AccountStatement extends Model
{
    public const PARTY = ['customer' => 'Customer', 'supplier' => 'Supplier'];

    public const STATUS = [
        'draft' => 'Draft',
        'generated' => 'Generated',
        'sent' => 'Sent',
        'void' => 'Void',
    ];

    /** Forward path. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'draft' => ['generated'],
        'generated' => ['sent'],
    ];

    public const CREATE_STATUSES = [
        'draft' => 'Draft',
        'generated' => 'Generated',
    ];

    public function rows(): array
    {
        return $this->db->query(
            'SELECT s.*,u.name created_by_name FROM account_statements s LEFT JOIN users u ON u.id=s.created_by ORDER BY s.statement_date DESC,s.id DESC LIMIT 200'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $q = $this->db->prepare('SELECT * FROM account_statements WHERE id=?');
        $q->execute([$id]);
        return $q->fetch() ?: null;
    }

    public function lines(int $id): array
    {
        $q = $this->db->prepare(
            "SELECT * FROM account_statement_lines
             WHERE statement_id=? AND COALESCE(status,'active')<>'void'
             ORDER BY line_date,id"
        );
        $q->execute([$id]);
        return $q->fetchAll();
    }

    public function customers(): array
    {
        return $this->db->query('SELECT id,customer_name FROM customers ORDER BY customer_name')->fetchAll();
    }

    public function suppliers(): array
    {
        return $this->db->query('SELECT id,company_name FROM suppliers ORDER BY company_name')->fetchAll();
    }

    public function create(array $d, int $by): int
    {
        $this->db->beginTransaction();
        try {
            $num = $this->nextNumber($d['party_type']);
            $party = $this->partyName($d['party_type'], (int)$d['party_id']);
            $status = $d['status'] ?? 'generated';
            if (!isset(self::CREATE_STATUSES[$status])) {
                $status = 'generated';
            }
            if ($this->hasStatusChangedAt()) {
                $stmt = $this->db->prepare(
                    'INSERT INTO account_statements (statement_number,party_type,party_id,party_name,period_start,period_end,statement_date,opening_balance,total_debits,total_credits,closing_balance,status,status_changed_at,notes,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,NOW(),?,?)'
                );
                $stmt->execute([
                    $num, $d['party_type'], $d['party_id'], $party, $d['period_start'], $d['period_end'],
                    $d['statement_date'], $d['opening_balance'] ?: 0, 0, 0, 0, $status, $d['notes'] ?: null, $by,
                ]);
            } else {
                $stmt = $this->db->prepare(
                    'INSERT INTO account_statements (statement_number,party_type,party_id,party_name,period_start,period_end,statement_date,opening_balance,total_debits,total_credits,closing_balance,status,notes,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
                );
                $stmt->execute([
                    $num, $d['party_type'], $d['party_id'], $party, $d['period_start'], $d['period_end'],
                    $d['statement_date'], $d['opening_balance'] ?: 0, 0, 0, 0, $status, $d['notes'] ?: null, $by,
                ]);
            }
            $id = (int)$this->db->lastInsertId();
            [$debit, $credit] = $this->generateLines($id, $d);
            $closing = (float)($d['opening_balance'] ?: 0) + $debit - $credit;
            $this->db->prepare('UPDATE account_statements SET total_debits=?,total_credits=?,closing_balance=? WHERE id=?')->execute([$debit, $credit, $closing, $id]);
            $this->db->commit();
            return $id;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function generateLines(int $id, array $d): array
    {
        $debit = 0;
        $credit = 0;
        if ($d['party_type'] === 'customer') {
            $q = $this->db->prepare(
                "SELECT invoice_number,invoice_date,due_date,payment_terms_label,gross_amount,payment_status FROM customer_invoices WHERE customer_id=? AND invoice_type='final' AND payment_status NOT IN ('draft','cancelled') AND invoice_date BETWEEN ? AND ? ORDER BY invoice_date"
            );
            $q->execute([$d['party_id'], $d['period_start'], $d['period_end']]);
            foreach ($q->fetchAll() as $r) {
                $amt = (float)$r['gross_amount'];
                $debit += $amt;
                $this->addLine($id, $r['invoice_date'], $r['invoice_number'], 'Customer invoice · ' . $r['payment_terms_label'] . ' · due ' . $r['due_date'] . ' · ' . $r['payment_status'], $amt, 0);
            }
            $c = $this->db->prepare(
                "SELECT cn.credit_number,cn.credit_date,cn.gross_amount,cn.reason FROM credit_notes cn JOIN customer_invoices ci ON ci.id=cn.customer_invoice_id WHERE ci.customer_id=? AND cn.status<>'void' AND cn.credit_date BETWEEN ? AND ?"
            );
            $c->execute([$d['party_id'], $d['period_start'], $d['period_end']]);
            foreach ($c->fetchAll() as $r) {
                $amt = (float)$r['gross_amount'];
                $credit += $amt;
                $this->addLine($id, $r['credit_date'], $r['credit_number'], 'Credit note · ' . $r['reason'], 0, $amt);
            }
        } else {
            $q = $this->db->prepare(
                "SELECT invoice_number,supplier_invoice_number,invoice_date,due_date,payment_terms_label,gross_amount,payment_status FROM supplier_invoices WHERE supplier_id=? AND payment_status NOT IN ('draft','cancelled') AND invoice_date BETWEEN ? AND ? ORDER BY invoice_date"
            );
            $q->execute([$d['party_id'], $d['period_start'], $d['period_end']]);
            foreach ($q->fetchAll() as $r) {
                $amt = (float)$r['gross_amount'];
                $credit += $amt;
                $this->addLine($id, $r['invoice_date'], $r['supplier_invoice_number'] ?: $r['invoice_number'], 'Supplier invoice · ' . $r['payment_terms_label'] . ' · due ' . $r['due_date'] . ' · ' . $r['payment_status'], 0, $amt);
            }
        }
        return [$debit, $credit];
    }

    private function addLine(int $id, string $date, string $ref, string $desc, float $debit, float $credit): void
    {
        try {
            $this->db->prepare(
                "INSERT INTO account_statement_lines (statement_id,line_date,reference,description,debit,credit,status) VALUES (?,?,?,?,?,?, 'active')"
            )->execute([$id, $date, $ref, $desc, $debit, $credit]);
        } catch (\Throwable $e) {
            $this->db->prepare(
                'INSERT INTO account_statement_lines (statement_id,line_date,reference,description,debit,credit) VALUES (?,?,?,?,?,?)'
            )->execute([$id, $date, $ref, $desc, $debit, $credit]);
        }
    }

    private function partyName(string $type, int $id): string
    {
        if ($type === 'customer') {
            $q = $this->db->prepare('SELECT customer_name FROM customers WHERE id=?');
        } else {
            $q = $this->db->prepare('SELECT company_name FROM suppliers WHERE id=?');
        }
        $q->execute([$id]);
        return (string)($q->fetchColumn() ?: 'Unknown');
    }

    public function kpis(): array
    {
        return [
            'statements' => (int)$this->db->query("SELECT COUNT(*) FROM account_statements WHERE status<>'void'")->fetchColumn(),
            'sent' => (int)$this->db->query("SELECT COUNT(*) FROM account_statements WHERE status='sent'")->fetchColumn(),
            'open_balance' => (float)$this->db->query("SELECT COALESCE(SUM(closing_balance),0) FROM account_statements WHERE status<>'void'")->fetchColumn(),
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
        return false;
    }

    /**
     * @return array{ok:bool,message:string,from:?string,to:?string,requires_esign:bool}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Statement not found.', 'from' => null, 'to' => null, 'requires_esign' => false];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['sent', 'void'], true)) {
            return ['ok' => false, 'message' => "Statement is {$from}; status cannot advance.", 'from' => $from, 'to' => null, 'requires_esign' => false];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to, 'requires_esign' => false];
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($this->hasStatusChangedAt()) {
            $sets[] = 'status_changed_at=NOW()';
        }
        $params[] = $id;
        $this->db->prepare('UPDATE account_statements SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status advanced from ' . $from . ' to ' . $to . '.',
            'from' => $from,
            'to' => $to,
            'requires_esign' => false,
        ];
    }

    public function voidRecord(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Statement not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Statement is already void.'];
        }
        $result = SoftLifecycle::void(
            'account_statements',
            $id,
            $reason,
            'Account Statements',
            'account_statement',
            $row['statement_number'] ?? ('#' . $id)
        );
        if ($result['ok']) {
            $this->voidLines($id, $reason);
        }
        return $result;
    }

    /** Soft-void child lines with parent (never hard DELETE). */
    private function voidLines(int $statementId, string $reason): void
    {
        try {
            $hasTs = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='account_statement_lines' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
            $ts = $hasTs ? ', status_changed_at=NOW()' : '';
            $this->db->prepare(
                "UPDATE account_statement_lines SET status='void', void_reason=?{$ts}
                 WHERE statement_id=? AND COALESCE(status,'active')<>'void'"
            )->execute([$reason ?: 'Parent statement voided', $statementId]);
        } catch (\Throwable $e) {
        }
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for account statements. Use SoftLifecycle::void() with a mandatory reason.');
    }

    private function nextNumber(string $type): string
    {
        $p = $type === 'customer' ? 'CST' : 'SST';
        $y = date('Y');
        $q = $this->db->prepare('SELECT statement_number FROM account_statements WHERE statement_number LIKE ? ORDER BY id DESC LIMIT 1');
        $q->execute(["$p-$y-%"]);
        $last = $q->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('%s-%s-%04d', $p, $y, $n);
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
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='account_statements' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }
}
