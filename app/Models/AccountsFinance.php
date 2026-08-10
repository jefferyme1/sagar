<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Accounts finance helpers + accounts communication log + accounts payments.
 * Comm log path: open→waiting_response→closed. Void via SoftLifecycle.
 * Accounts payments: SoftLifecycle void on payment_status.
 */
class AccountsFinance extends Model
{
    public const PAYMENT_STATUSES = [
        'pending' => 'Pending',
        'part_paid' => 'Part Paid',
        'paid' => 'Paid',
        'overdue' => 'Overdue',
        'cancelled' => 'Cancelled',
        'void' => 'Void',
    ];

    public const COMM_STATUSES = [
        'open' => 'Open',
        'waiting_response' => 'Waiting Response',
        'closed' => 'Closed',
        'void' => 'Void',
    ];

    /** Forward path only. Closed is terminal for advances. Void via SoftLifecycle. */
    public const COMM_TRANSITIONS = [
        'open' => ['waiting_response'],
        'waiting_response' => ['closed'],
    ];

    public const COMM_CREATE_STATUSES = [
        'open' => 'Open',
    ];

    public function kpis(): array
    {
        $q=fn($sql)=>(float)$this->db->query($sql)->fetchColumn();
        return [
            'sales_net'=>$q("SELECT COALESCE(SUM(net_amount),0) FROM customer_invoices WHERE invoice_type='final' AND payment_status NOT IN ('draft','cancelled')"),
            'sales_vat'=>$q("SELECT COALESCE(SUM(vat_amount),0) FROM customer_invoices WHERE invoice_type='final' AND payment_status NOT IN ('draft','cancelled')"),
            'purchase_net'=>$q("SELECT COALESCE(SUM(net_amount),0) FROM supplier_invoices WHERE payment_status NOT IN ('draft','cancelled')"),
            'purchase_vat'=>$q("SELECT COALESCE(SUM(vat_amount),0) FROM supplier_invoices WHERE payment_status NOT IN ('draft','cancelled')"),
            'contractor_net'=>$q("SELECT COALESCE(SUM(net_amount),0) FROM contractor_invoices WHERE status NOT IN ('cancelled','void')"),
            'contractor_vat'=>$q("SELECT COALESCE(SUM(vat_amount),0) FROM contractor_invoices WHERE status NOT IN ('cancelled','void')"),
            'overdue_payments'=>$q("SELECT (SELECT COUNT(*) FROM customer_invoices WHERE invoice_type='final' AND payment_status IN ('sent','pending','part_paid','overdue') AND due_date<CURDATE()) + (SELECT COUNT(*) FROM supplier_invoices WHERE payment_status IN ('received','pending','part_paid','overdue') AND due_date<CURDATE())"),
            'open_queries'=>$q("SELECT COUNT(*) FROM accounts_communication_log WHERE status IN ('open','waiting_response')"),
        ];
    }
    public function paymentTracker(): array
    {
        $sql="SELECT 'customer' party_type, ci.id ref_id, ci.invoice_number invoice_reference, c.customer_name party_name, ci.gross_amount amount, ci.due_date, ci.payment_status, ci.bank_reference, ci.payment_terms_label
              FROM customer_invoices ci LEFT JOIN customers c ON c.id=ci.customer_id WHERE ci.invoice_type='final' AND ci.payment_status NOT IN ('cancelled','void')
              UNION ALL
              SELECT 'supplier', si.id, COALESCE(si.supplier_invoice_number,si.invoice_number), s.company_name, si.gross_amount, si.due_date, si.payment_status, si.bank_reference, si.payment_terms_label
              FROM supplier_invoices si LEFT JOIN suppliers s ON s.id=si.supplier_id WHERE si.payment_status NOT IN ('cancelled','void')
              UNION ALL
              SELECT 'contractor', ci.id, ci.invoice_number, co.contractor_name, ci.gross_amount, ci.due_date, ci.status, ci.bank_reference, 'As agreed'
              FROM contractor_invoices ci LEFT JOIN contractors co ON co.id=ci.contractor_id WHERE ci.status NOT IN ('cancelled','void')
              ORDER BY due_date ASC";
        return $this->db->query($sql)->fetchAll();
    }

    /** Standalone payment ledger rows (`accounts_payments`). SoftLifecycle void. */
    public function accountPayments(bool $includeVoid = false): array
    {
        $filter = $includeVoid ? '' : " WHERE payment_status <> 'void'";
        try {
            return $this->db->query(
                "SELECT * FROM accounts_payments{$filter} ORDER BY due_date ASC, id DESC"
            )->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function findAccountPayment(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM accounts_payments WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function voidAccountPayment(int $id, string $reason): array
    {
        $row = $this->findAccountPayment($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Payment record not found.'];
        }
        $from = (string)($row['payment_status'] ?? '');
        if ($from === 'void') {
            return ['ok' => false, 'message' => 'Payment is already void.'];
        }
        // Fail-closed: no allocation ledger exists — do not void settled payment evidence.
        if (in_array($from, ['paid', 'part_paid'], true)) {
            return [
                'ok' => false,
                'message' => "Cannot void a {$from} payment ledger row. There is no allocation reversal engine — change the linked invoice payment status in Accounts instead.",
            ];
        }
        if (!empty($row['paid_date']) || trim((string)($row['bank_reference'] ?? '')) !== '') {
            return [
                'ok' => false,
                'message' => 'Cannot void a payment ledger row that has paid date or bank reference evidence.',
            ];
        }
        return SoftLifecycle::void(
            'accounts_payments',
            $id,
            $reason,
            'Accounts Payments',
            'accounts_payment',
            (string)($row['invoice_reference'] ?? ('#' . $id)),
            null,
            'payment_status'
        );
    }

    public function deleteAccountPayment(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for accounts payments. Use SoftLifecycle::void() with a mandatory reason.');
    }

    public function invoicePayment(string $type,int $id): ?array
    {
        if ($type==='customer') {
            $s=$this->db->prepare("SELECT ci.id,ci.invoice_number reference,c.customer_name party_name,ci.gross_amount,ci.due_date,ci.payment_terms_label,ci.payment_status,ci.paid_date,ci.bank_reference FROM customer_invoices ci LEFT JOIN customers c ON c.id=ci.customer_id WHERE ci.id=?");
        } elseif ($type==='supplier') {
            $s=$this->db->prepare("SELECT si.id,COALESCE(si.supplier_invoice_number,si.invoice_number) reference,s.company_name party_name,si.gross_amount,si.due_date,si.payment_terms_label,si.payment_status,si.paid_date,si.bank_reference FROM supplier_invoices si LEFT JOIN suppliers s ON s.id=si.supplier_id WHERE si.id=?");
        } else return null;
        $s->execute([$id]); return $s->fetch()?:null;
    }
    public function updateInvoicePayment(string $type,int $id,array $d): void
    {
        $table=$type==='customer'?'customer_invoices':($type==='supplier'?'supplier_invoices':'');
        if(!$table) throw new \InvalidArgumentException('Invalid invoice type.');
        $allowed=$type==='customer'?['sent','pending','part_paid','paid','overdue','cancelled','credit_note_issued','sent_to_accountant']:['received','pending','part_paid','paid','overdue','cancelled','sent_to_accountant'];
        $status=in_array($d['payment_status']??'',$allowed,true)?$d['payment_status']:$allowed[0];
        // Settled statuses keep/require paid_date; leaving paid/part_paid clears paid_date (status unwind only — no allocation maths).
        if ($status === 'paid') {
            $paidDate = trim((string)($d['paid_date'] ?? '')) !== '' ? trim((string)$d['paid_date']) : date('Y-m-d');
        } elseif ($status === 'part_paid') {
            $paidDate = trim((string)($d['paid_date'] ?? '')) !== '' ? trim((string)$d['paid_date']) : null;
        } else {
            $paidDate = null;
        }
        $bankRef = trim((string)($d['bank_reference'] ?? ''));
        $this->db->prepare("UPDATE {$table} SET payment_status=?,paid_date=?,bank_reference=?,posted_at=COALESCE(posted_at,NOW()) WHERE id=?")
            ->execute([$status, $paidDate, $bankRef !== '' ? $bankRef : null, $id]);
    }
    public function vatRows(): array
    {
        $sql="SELECT 'Sales Invoice' source, DATE_FORMAT(ci.invoice_date,'%Y-%m') period, cii.vat_rate, COALESCE(SUM(cii.line_total),0) net_amount, COALESCE(SUM(cii.vat_amount),0) vat_amount, COALESCE(SUM(cii.gross_amount),0) gross_amount FROM customer_invoice_items cii JOIN customer_invoices ci ON ci.id=cii.customer_invoice_id WHERE ci.invoice_type='final' AND ci.payment_status NOT IN ('draft','cancelled') GROUP BY period,cii.vat_rate
              UNION ALL
              SELECT 'Supplier Invoice', DATE_FORMAT(si.invoice_date,'%Y-%m') period, sii.vat_rate, COALESCE(SUM(sii.line_total),0), COALESCE(SUM(sii.vat_amount),0), COALESCE(SUM(sii.gross_amount),0) FROM supplier_invoice_items sii JOIN supplier_invoices si ON si.id=sii.supplier_invoice_id WHERE si.payment_status NOT IN ('draft','cancelled') GROUP BY period,sii.vat_rate
              UNION ALL
              SELECT 'Contractor Expense', DATE_FORMAT(invoice_date,'%Y-%m') period, vat_rate, COALESCE(SUM(net_amount),0), COALESCE(SUM(vat_amount),0), COALESCE(SUM(gross_amount),0) FROM contractor_invoices WHERE status NOT IN ('cancelled','void') GROUP BY period, vat_rate
              ORDER BY period DESC, source";
        return $this->db->query($sql)->fetchAll();
    }
    public function contractorInvoices(): array
    {
        return $this->db->query("SELECT ci.*, c.contractor_name, tc.name AS tax_category_name FROM contractor_invoices ci LEFT JOIN contractors c ON c.id=ci.contractor_id LEFT JOIN tax_categories tc ON tc.id=ci.tax_category_id ORDER BY ci.invoice_date DESC, ci.id DESC")->fetchAll();
    }
    public function communicationLog(bool $includeVoid = false): array
    {
        $voidFilter = $includeVoid ? '' : " WHERE acl.status <> 'void'";
        return $this->db->query(
            "SELECT acl.*, u.name AS created_by_name FROM accounts_communication_log acl
             LEFT JOIN users u ON u.id=acl.created_by{$voidFilter}
             ORDER BY acl.communication_date DESC, acl.id DESC LIMIT 100"
        )->fetchAll();
    }

    public function findCommunication(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM accounts_communication_log WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function taxCategories(): array {
        try {
            return $this->db->query("SELECT * FROM tax_categories WHERE COALESCE(status,'active')='active' ORDER BY sort_order,name")->fetchAll();
        } catch (\Throwable $e) {
            return $this->db->query('SELECT * FROM tax_categories ORDER BY sort_order,name')->fetchAll();
        }
    }
    public function assetPurchases(): array { return $this->db->query("SELECT asset_tag, asset_name, asset_type, purchase_date, purchase_invoice, warranty_expiry, site FROM equipment_assets WHERE purchase_date IS NOT NULL ORDER BY purchase_date DESC")->fetchAll(); }
    public function creditNotes(): array {
        $scope = \App\Helpers\Auth::siteScopeSql('cn.site_id');
        $s = $this->db->prepare("SELECT cn.*, tc.name AS tax_category_name, sp.site_name FROM credit_notes cn LEFT JOIN tax_categories tc ON tc.id=cn.tax_category_id LEFT JOIN site_profiles sp ON sp.id=cn.site_id WHERE cn.status<>'void' AND {$scope['sql']} ORDER BY cn.credit_date DESC, cn.id DESC");
        $s->execute($scope['params']);
        return $s->fetchAll();
    }
    public function createCreditNote(array $d,int $by): int {
        $cn = new CreditNote();
        $d = $cn->applySiteId($d);
        $num=$this->nextCreditNumber();
        $s=$this->db->prepare('INSERT INTO credit_notes (credit_number,linked_invoice_reference,customer_invoice_id,sales_order_id,dispatch_id,party_type,party_name,reason,net_amount,vat_amount,gross_amount,credit_date,status,tax_category_id,created_by,site_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $s->execute([$num,$d['linked_invoice_reference']?:null,$d['customer_invoice_id']?:null,$d['sales_order_id']?:null,$d['dispatch_id']?:null,$d['party_type'],$d['party_name']?:null,$d['reason'],$d['net_amount'],$d['vat_amount'],$d['gross_amount'],$d['credit_date'],$d['status'],$d['tax_category_id']?:null,$by,$d['site_id']]);
        return (int)$this->db->lastInsertId();
    }

    public function createCommunication(array $d, int $by): int
    {
        $status = $d['status'] ?? 'open';
        if (!isset(self::COMM_CREATE_STATUSES[$status])) {
            $status = 'open';
        }
        if ($this->hasCommStatusChangedAt()) {
            $s = $this->db->prepare('INSERT INTO accounts_communication_log (communication_date,party_type,party_name,subject,notes,status,status_changed_at,created_by) VALUES (?,?,?,?,?,?,NOW(),?)');
            $s->execute([$d['communication_date'], $d['party_type'], $d['party_name'] ?: null, $d['subject'], $d['notes'] ?: null, $status, $by]);
        } else {
            $s = $this->db->prepare('INSERT INTO accounts_communication_log (communication_date,party_type,party_name,subject,notes,status,created_by) VALUES (?,?,?,?,?,?,?)');
            $s->execute([$d['communication_date'], $d['party_type'], $d['party_name'] ?: null, $d['subject'], $d['notes'] ?: null, $status, $by]);
        }
        return (int)$this->db->lastInsertId();
    }

    /** @return list<string> */
    public function allowedCommNextStatuses(string $from, ?array $row = null): array
    {
        return self::COMM_TRANSITIONS[$from] ?? [];
    }

    /**
     * @return array{ok:bool,message:string,from:?string,to:?string,requires_esign:bool}
     */
    public function advanceCommunicationStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->findCommunication($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Communication not found.', 'from' => null, 'to' => null, 'requires_esign' => false];
        }
        $from = (string)$row['status'];
        if ($from === 'void') {
            return ['ok' => false, 'message' => 'Communication is void; status cannot advance.', 'from' => $from, 'to' => null, 'requires_esign' => false];
        }
        if ($from === 'closed') {
            return ['ok' => false, 'message' => 'Communication is closed; status cannot advance.', 'from' => $from, 'to' => null, 'requires_esign' => false];
        }
        if (!in_array($to, $this->allowedCommNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to, 'requires_esign' => false];
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($this->hasCommStatusChangedAt()) {
            $sets[] = 'status_changed_at=NOW()';
        }
        $params[] = $id;
        $this->db->prepare('UPDATE accounts_communication_log SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status advanced from ' . $from . ' to ' . $to . '.',
            'from' => $from,
            'to' => $to,
            'requires_esign' => false,
        ];
    }

    public function voidCommunication(int $id, string $reason): array
    {
        $row = $this->findCommunication($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Communication not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Communication is already void.'];
        }
        return SoftLifecycle::void(
            'accounts_communication_log',
            $id,
            $reason,
            'Accounts Communication Log',
            'accounts_communication_log',
            (string)($row['subject'] ?? $id)
        );
    }

    public function deleteCommunication(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for accounts communication logs. Use SoftLifecycle::void() with a mandatory reason.');
    }

    private function hasCommStatusChangedAt(): bool
    {
        static $has = null;
        if ($has !== null) {
            return $has;
        }
        try {
            $has = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='accounts_communication_log' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }

    private function nextCreditNumber(): string { $year=date('Y'); $s=$this->db->prepare('SELECT credit_number FROM credit_notes WHERE credit_number LIKE ? ORDER BY id DESC LIMIT 1'); $s->execute(["CN-{$year}-%"]); $last=$s->fetchColumn(); $next=($last&&preg_match('/CN-\d{4}-(\d+)/',$last,$m))?((int)$m[1]+1):((int)$this->db->query('SELECT COUNT(*) FROM credit_notes')->fetchColumn()+1); return sprintf('CN-%s-%04d',$year,$next); }
}
