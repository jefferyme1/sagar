<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SmtpMailer;
use App\Services\SoftLifecycle;

/**
 * Outbound email log. send() inserts queued then advances to sent|failed.
 * SoftLifecycle void. draft→queued→sent|failed; failed→queued retry.
 */
final class OutboundCommunication extends Model
{
    public const STATUS = [
        'draft' => 'Draft',
        'queued' => 'Queued',
        'sent' => 'Sent',
        'failed' => 'Failed',
        'void' => 'Void',
    ];

    /** Forward path. send() may set queued→sent|failed directly. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'draft' => ['queued'],
        'queued' => ['sent', 'failed'],
        'sent' => [],
        'failed' => ['queued'],
    ];

    public function dispatchContext(int $id): ?array
    {
        $s = $this->db->prepare(
            "SELECT d.id,d.dispatch_number,d.sales_order_id,d.customer_id,c.customer_name,
            COALESCE(NULLIF(c.order_email,''),NULLIF(c.accounts_email,'')) recipient_email,
            cd.pdf_path,cd.document_number
            FROM dispatches d JOIN customers c ON c.id=d.customer_id
            LEFT JOIN consignment_documents cd ON cd.dispatch_id=d.id AND cd.status='issued'
            WHERE d.id=? ORDER BY cd.version DESC LIMIT 1"
        );
        $s->execute([$id]);
        $r = $s->fetch();
        if (!$r) {
            return null;
        }
        return $r + [
            'party_type' => 'customer',
            'party_id' => $r['customer_id'],
            'dispatch_id' => $id,
            'customer_invoice_id' => null,
            'subject' => 'Consignment ' . $r['dispatch_number'] . ' - ' . $r['customer_name'],
            'body' => "Dear Customer,\n\nPlease find attached the consignment note for dispatch {$r['dispatch_number']}.\n\nKind regards",
        ];
    }

    public function customerInvoiceContext(int $id): ?array
    {
        $s = $this->db->prepare(
            "SELECT ci.*,c.customer_name,
            COALESCE(NULLIF(c.accounts_email,''),NULLIF(c.order_email,'')) recipient_email
            FROM customer_invoices ci JOIN customers c ON c.id=ci.customer_id WHERE ci.id=?"
        );
        $s->execute([$id]);
        $r = $s->fetch();
        if (!$r) {
            return null;
        }
        $items = $this->db->prepare(
            'SELECT product_name,quantity,unit_price,vat_rate,vat_amount,gross_amount FROM customer_invoice_items WHERE customer_invoice_id=? ORDER BY id'
        );
        $items->execute([$id]);
        $lines = [
            'Customer: ' . $r['customer_name'],
            'Invoice date: ' . $r['invoice_date'] . '  Due: ' . ($r['due_date'] ?: '-'),
            'Type: ' . strtoupper($r['invoice_type']),
            '',
            'PRODUCT | QTY | RATE | VAT | GROSS',
        ];
        foreach ($items->fetchAll() as $item) {
            $lines[] = ($item['product_name'] ?? '-') . ' | ' . $item['quantity'] . ' | GBP ' . $item['unit_price'] . ' | ' . $item['vat_rate'] . '% | GBP ' . $item['gross_amount'];
        }
        $lines = array_merge($lines, [
            '',
            'Net: GBP ' . $r['net_amount'],
            'VAT: GBP ' . $r['vat_amount'],
            'Total: GBP ' . $r['gross_amount'],
            'Payment terms: ' . ($r['payment_terms_label'] ?? '-'),
        ]);
        $safe = preg_replace('/[^A-Za-z0-9_-]/', '_', $r['invoice_number']);
        $relative = 'uploads/generated/invoices/' . $safe . '.pdf';
        \App\Helpers\SimplePdf::save(dirname(__DIR__, 2) . '/' . $relative, 'INVOICE ' . $r['invoice_number'], $lines);
        return $r + [
            'party_type' => 'customer',
            'party_id' => $r['customer_id'],
            'dispatch_id' => null,
            'customer_invoice_id' => $id,
            'pdf_path' => $relative,
            'subject' => 'Invoice ' . $r['invoice_number'] . ' - ' . $r['customer_name'],
            'body' => "Dear Customer,\n\nPlease find invoice {$r['invoice_number']} attached.\n\nKind regards",
        ];
    }

    public function creditNoteContext(int $id): ?array
    {
        $s = $this->db->prepare(
            "SELECT cn.*,ci.customer_id,ci.sales_order_id,c.customer_name,COALESCE(NULLIF(c.accounts_email,''),NULLIF(c.order_email,'')) recipient_email
             FROM credit_notes cn
             LEFT JOIN customer_invoices ci ON ci.id=cn.customer_invoice_id
             LEFT JOIN customers c ON c.id=ci.customer_id WHERE cn.id=?"
        );
        $s->execute([$id]);
        $r = $s->fetch();
        if (!$r) {
            return null;
        }
        $party = $r['customer_name'] ?: $r['party_name'];
        $lines = [
            'Customer: ' . ($party ?: '-'),
            'Linked invoice: ' . ($r['linked_invoice_reference'] ?: '-'),
            'Credit date: ' . $r['credit_date'],
            'Reason: ' . $r['reason'],
            '',
            'Net credit: GBP ' . $r['net_amount'],
            'VAT credit: GBP ' . $r['vat_amount'],
            'Total credit: GBP ' . $r['gross_amount'],
            'Status: ' . strtoupper($r['status']),
        ];
        $safe = preg_replace('/[^A-Za-z0-9_-]/', '_', $r['credit_number']);
        $relative = 'uploads/generated/credit-notes/' . $safe . '.pdf';
        \App\Helpers\SimplePdf::save(dirname(__DIR__, 2) . '/' . $relative, 'CREDIT NOTE ' . $r['credit_number'], $lines);
        return $r + [
            'party_type' => 'customer',
            'party_id' => $r['customer_id'] ?: null,
            'dispatch_id' => $r['dispatch_id'] ?: null,
            'customer_invoice_id' => $r['customer_invoice_id'] ?: null,
            'credit_note_id' => $id,
            'pdf_path' => $relative,
            'subject' => 'Credit note ' . $r['credit_number'] . ' - ' . $party,
            'body' => "Dear Customer,\n\nPlease find credit note {$r['credit_number']} attached.\n\nKind regards",
        ];
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM outbound_communications WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function send(array $context, array $d, int $createdBy): int
    {
        $number = 'COM-' . date('Ymd') . '-' . str_pad(
            (string)((int)$this->db->query('SELECT COALESCE(MAX(id),0)+1 FROM outbound_communications')->fetchColumn()),
            5,
            '0',
            STR_PAD_LEFT
        );
        $relative = $context['pdf_path'] ?? null;
        $hasChangedAt = $this->hasStatusChangedAt();
        if ($hasChangedAt) {
            $s = $this->db->prepare(
                "INSERT INTO outbound_communications (communication_number,party_type,party_id,sales_order_id,customer_invoice_id,dispatch_id,credit_note_id,recipient_email,subject,body,attachment_path,status,status_changed_at,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,NOW(),?)"
            );
            $s->execute([
                $number, $context['party_type'], $context['party_id'] ?? null,
                !empty($context['sales_order_id']) ? $context['sales_order_id'] : null,
                !empty($context['customer_invoice_id']) ? $context['customer_invoice_id'] : null,
                !empty($context['dispatch_id']) ? $context['dispatch_id'] : null,
                !empty($context['credit_note_id']) ? $context['credit_note_id'] : null,
                $d['recipient_email'], $d['subject'], $d['body'], $relative, 'queued', $createdBy,
            ]);
        } else {
            $s = $this->db->prepare(
                "INSERT INTO outbound_communications (communication_number,party_type,party_id,sales_order_id,customer_invoice_id,dispatch_id,credit_note_id,recipient_email,subject,body,attachment_path,status,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)"
            );
            $s->execute([
                $number, $context['party_type'], $context['party_id'] ?? null,
                !empty($context['sales_order_id']) ? $context['sales_order_id'] : null,
                !empty($context['customer_invoice_id']) ? $context['customer_invoice_id'] : null,
                !empty($context['dispatch_id']) ? $context['dispatch_id'] : null,
                !empty($context['credit_note_id']) ? $context['credit_note_id'] : null,
                $d['recipient_email'], $d['subject'], $d['body'], $relative, 'queued', $createdBy,
            ]);
        }
        $id = (int)$this->db->lastInsertId();
        try {
            $absolute = $relative ? dirname(__DIR__, 2) . '/' . $relative : null;
            SmtpMailer::send($d['recipient_email'], $d['subject'], $d['body'], $absolute);
            $this->touchStatus($id, 'sent', ['sent_at' => true]);
        } catch (\Throwable $e) {
            $this->touchStatus($id, 'failed', ['failure_message' => $e->getMessage()]);
            throw $e;
        }
        return $id;
    }

    public function forDispatch(int $id): array
    {
        $s = $this->db->prepare(
            "SELECT oc.*,u.name created_by_name FROM outbound_communications oc
             LEFT JOIN users u ON u.id=oc.created_by
             WHERE dispatch_id=? AND oc.status<>'void'
             ORDER BY created_at DESC"
        );
        $s->execute([$id]);
        return $s->fetchAll();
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
     * Manual advance (rare). send() owns the primary queued→sent|failed path.
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Communication not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['sent', 'void'], true)) {
            return ['ok' => false, 'message' => "Communication is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }
        $extraTouch = [];
        if ($to === 'sent') {
            $extraTouch['sent_at'] = true;
        }
        if ($to === 'queued') {
            $extraTouch['clear_failure'] = true;
        }
        $this->touchStatus($id, $to, $extraTouch);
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
            return ['ok' => false, 'message' => 'Communication not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Communication is already void.'];
        }
        return SoftLifecycle::void(
            'outbound_communications',
            $id,
            $reason,
            'Outbound Communication',
            'outbound_communication',
            $row['communication_number'] ?? ('#' . $id)
        );
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for outbound communications. Use SoftLifecycle::void() with a mandatory reason.');
    }

    private function touchStatus(int $id, string $status, array $extra = []): void
    {
        $sets = ['status=?'];
        $params = [$status];
        if (!empty($extra['sent_at'])) {
            $sets[] = 'sent_at=NOW()';
        }
        if (array_key_exists('failure_message', $extra)) {
            $sets[] = 'failure_message=?';
            $params[] = $extra['failure_message'];
        }
        if (!empty($extra['clear_failure'])) {
            $sets[] = 'failure_message=NULL';
        }
        if ($this->hasStatusChangedAt()) {
            $sets[] = 'status_changed_at=NOW()';
        }
        $params[] = $id;
        $this->db->prepare('UPDATE outbound_communications SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);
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
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='outbound_communications' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }
}
