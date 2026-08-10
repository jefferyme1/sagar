<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Account statements — customer debtor / supplier creditor.
 * SoftLifecycle void. No e-sign (accounts document, not GDP controlled record).
 *
 * Generation mode (fail-closed consistency):
 * Open-item snapshot at create time — only unpaid/open invoices and issued credits
 * dated in the period. Paid/void/draft/cancelled are excluded so closing (with
 * opening 0) matches outstanding KPI basis. No payment-allocation engine.
 * part_paid still uses full gross (portal has no allocated amount).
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

    /** Customer invoice statuses that count as outstanding AR (aligns with invoice KPIs). */
    public const CUSTOMER_OPEN_STATUSES = ['sent', 'pending', 'part_paid', 'overdue'];

    /** Supplier invoice statuses that count as outstanding AP. */
    public const SUPPLIER_OPEN_STATUSES = ['received', 'pending', 'part_paid', 'overdue'];

    /** Credit notes that reduce customer balance (exclude draft/void). */
    public const CREDIT_OPEN_STATUSES = ['issued', 'sent_to_accountant'];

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

    /** Fail-closed: party_id must exist for the selected party_type. */
    public function assertParty(string $partyType, int $partyId): void
    {
        if (!isset(self::PARTY[$partyType])) {
            throw new \InvalidArgumentException('Invalid party type.');
        }
        if ($partyId < 1) {
            throw new \InvalidArgumentException('Party required.');
        }
        if ($partyType === 'customer') {
            $q = $this->db->prepare('SELECT id FROM customers WHERE id=? LIMIT 1');
        } else {
            $q = $this->db->prepare('SELECT id FROM suppliers WHERE id=? LIMIT 1');
        }
        $q->execute([$partyId]);
        if (!$q->fetchColumn()) {
            throw new \InvalidArgumentException('Selected party does not match the party type.');
        }
    }

    /** Prior non-void statement closing for same party (optional opening default). */
    public function priorClosingBalance(string $partyType, int $partyId): ?float
    {
        $q = $this->db->prepare(
            "SELECT closing_balance FROM account_statements
             WHERE party_type=? AND party_id=? AND status<>'void'
             ORDER BY period_end DESC, id DESC LIMIT 1"
        );
        $q->execute([$partyType, $partyId]);
        $v = $q->fetchColumn();
        return $v === false ? null : (float)$v;
    }

    /**
     * Live open-item balance for a party (same basis as generateLines with opening 0).
     * Useful for tests / UI hints — not a running ledger.
     */
    public function liveOpenBalance(string $partyType, int $partyId, ?string $asOf = null): float
    {
        $asOf = $asOf ?: date('Y-m-d');
        if ($partyType === 'customer') {
            $open = self::CUSTOMER_OPEN_STATUSES;
            $ph = implode(',', array_fill(0, count($open), '?'));
            $q = $this->db->prepare(
                "SELECT COALESCE(SUM(gross_amount),0) FROM customer_invoices
                 WHERE customer_id=? AND invoice_type='final'
                   AND payment_status IN ($ph) AND invoice_date <= ?"
            );
            $q->execute(array_merge([$partyId], $open, [$asOf]));
            $invoices = (float)$q->fetchColumn();

            $cph = implode(',', array_fill(0, count(self::CREDIT_OPEN_STATUSES), '?'));
            $c = $this->db->prepare(
                "SELECT COALESCE(SUM(cn.gross_amount),0) FROM credit_notes cn
                 LEFT JOIN customer_invoices ci ON ci.id = cn.customer_invoice_id
                 WHERE cn.status IN ($cph) AND cn.credit_date <= ?
                   AND (
                     ci.customer_id = ?
                     OR (cn.customer_invoice_id IS NULL AND cn.party_type = 'customer' AND cn.party_name = (SELECT customer_name FROM customers WHERE id = ?))
                   )"
            );
            try {
                $c->execute(array_merge(self::CREDIT_OPEN_STATUSES, [$asOf, $partyId, $partyId]));
                $credits = (float)$c->fetchColumn();
            } catch (\Throwable $e) {
                // Older schemas without party_type on credit_notes
                $c2 = $this->db->prepare(
                    "SELECT COALESCE(SUM(cn.gross_amount),0) FROM credit_notes cn
                     JOIN customer_invoices ci ON ci.id = cn.customer_invoice_id
                     WHERE ci.customer_id=? AND cn.status IN ($cph) AND cn.credit_date <= ?"
                );
                $c2->execute(array_merge([$partyId], self::CREDIT_OPEN_STATUSES, [$asOf]));
                $credits = (float)$c2->fetchColumn();
            }
            return round($invoices - $credits, 2);
        }

        $open = self::SUPPLIER_OPEN_STATUSES;
        $ph = implode(',', array_fill(0, count($open), '?'));
        $q = $this->db->prepare(
            "SELECT COALESCE(SUM(gross_amount),0) FROM supplier_invoices
             WHERE supplier_id=? AND payment_status IN ($ph) AND invoice_date <= ?"
        );
        $q->execute(array_merge([$partyId], $open, [$asOf]));
        // Supplier invoices are credits on statement → closing = opening - credits (+ debits)
        return round(-(float)$q->fetchColumn(), 2);
    }

    public function create(array $d, int $by): int
    {
        $this->assertParty((string)$d['party_type'], (int)$d['party_id']);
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

    /**
     * Open-item lines for the period.
     * @return array{0:float,1:float} [total_debits, total_credits]
     */
    private function generateLines(int $id, array $d): array
    {
        $debit = 0.0;
        $credit = 0.0;
        if ($d['party_type'] === 'customer') {
            $open = self::CUSTOMER_OPEN_STATUSES;
            $ph = implode(',', array_fill(0, count($open), '?'));
            $q = $this->db->prepare(
                "SELECT invoice_number,invoice_date,due_date,payment_terms_label,gross_amount,payment_status
                 FROM customer_invoices
                 WHERE customer_id=? AND invoice_type='final'
                   AND payment_status IN ($ph)
                   AND payment_status NOT IN ('draft','cancelled','void','paid')
                   AND invoice_date BETWEEN ? AND ?
                 ORDER BY invoice_date, id"
            );
            $q->execute(array_merge([(int)$d['party_id']], $open, [$d['period_start'], $d['period_end']]));
            foreach ($q->fetchAll(\PDO::FETCH_ASSOC) as $r) {
                $amt = (float)$r['gross_amount'];
                $debit += $amt;
                $partNote = ($r['payment_status'] === 'part_paid')
                    ? ' · part_paid (full gross — no allocation amount in portal)'
                    : '';
                $this->addLine(
                    $id,
                    (string)$r['invoice_date'],
                    (string)$r['invoice_number'],
                    'Customer invoice · ' . ($r['payment_terms_label'] ?: 'terms n/a')
                        . ' · due ' . ($r['due_date'] ?: '—')
                        . ' · ' . $r['payment_status'] . $partNote,
                    $amt,
                    0
                );
            }

            $cph = implode(',', array_fill(0, count(self::CREDIT_OPEN_STATUSES), '?'));
            $creditSql = "SELECT cn.credit_number, cn.credit_date, cn.gross_amount, cn.reason
                 FROM credit_notes cn
                 LEFT JOIN customer_invoices ci ON ci.id = cn.customer_invoice_id
                 WHERE cn.status IN ($cph)
                   AND cn.credit_date BETWEEN ? AND ?
                   AND (
                     ci.customer_id = ?
                     OR (cn.customer_invoice_id IS NULL AND cn.party_type = 'customer'
                         AND cn.party_name = (SELECT customer_name FROM customers WHERE id = ?))
                   )
                 ORDER BY cn.credit_date, cn.id";
            try {
                $c = $this->db->prepare($creditSql);
                $c->execute(array_merge(
                    self::CREDIT_OPEN_STATUSES,
                    [$d['period_start'], $d['period_end'], (int)$d['party_id'], (int)$d['party_id']]
                ));
                $creditRows = $c->fetchAll(\PDO::FETCH_ASSOC);
            } catch (\Throwable $e) {
                $c = $this->db->prepare(
                    "SELECT cn.credit_number, cn.credit_date, cn.gross_amount, cn.reason
                     FROM credit_notes cn
                     JOIN customer_invoices ci ON ci.id = cn.customer_invoice_id
                     WHERE ci.customer_id = ? AND cn.status IN ($cph)
                       AND cn.credit_date BETWEEN ? AND ?
                     ORDER BY cn.credit_date, cn.id"
                );
                $c->execute(array_merge(
                    [(int)$d['party_id']],
                    self::CREDIT_OPEN_STATUSES,
                    [$d['period_start'], $d['period_end']]
                ));
                $creditRows = $c->fetchAll(\PDO::FETCH_ASSOC);
            }
            foreach ($creditRows as $r) {
                $amt = (float)$r['gross_amount'];
                $credit += $amt;
                $this->addLine(
                    $id,
                    (string)$r['credit_date'],
                    (string)$r['credit_number'],
                    'Credit note · ' . ($r['reason'] ?: 'issued'),
                    0,
                    $amt
                );
            }
        } else {
            $open = self::SUPPLIER_OPEN_STATUSES;
            $ph = implode(',', array_fill(0, count($open), '?'));
            $q = $this->db->prepare(
                "SELECT invoice_number,supplier_invoice_number,invoice_date,due_date,payment_terms_label,gross_amount,payment_status
                 FROM supplier_invoices
                 WHERE supplier_id=?
                   AND payment_status IN ($ph)
                   AND payment_status NOT IN ('draft','cancelled','void','paid')
                   AND invoice_date BETWEEN ? AND ?
                 ORDER BY invoice_date, id"
            );
            $q->execute(array_merge([(int)$d['party_id']], $open, [$d['period_start'], $d['period_end']]));
            foreach ($q->fetchAll(\PDO::FETCH_ASSOC) as $r) {
                $amt = (float)$r['gross_amount'];
                $credit += $amt;
                $partNote = ($r['payment_status'] === 'part_paid')
                    ? ' · part_paid (full gross — no allocation amount in portal)'
                    : '';
                $this->addLine(
                    $id,
                    (string)$r['invoice_date'],
                    (string)($r['supplier_invoice_number'] ?: $r['invoice_number']),
                    'Supplier invoice · ' . ($r['payment_terms_label'] ?: 'terms n/a')
                        . ' · due ' . ($r['due_date'] ?: '—')
                        . ' · ' . $r['payment_status'] . $partNote,
                    0,
                    $amt
                );
            }
        }
        return [round($debit, 2), round($credit, 2)];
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
