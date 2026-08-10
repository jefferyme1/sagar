<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Credit notes — commercial finance with optional GDP link via returns.
 * SoftLifecycle void. E-sign on issue when linked to a return.
 */
class CreditNote extends Model
{
    public const STATUSES = [
        'draft' => 'Draft',
        'issued' => 'Issued',
        'sent_to_accountant' => 'Sent to Accountant',
        'void' => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'draft' => ['issued'],
        'issued' => ['sent_to_accountant'],
    ];

    private const BASE = "SELECT cn.*, tc.name AS tax_category_name, u.name AS created_by_name,
            ci.invoice_number AS customer_invoice_number, so.order_number, sp.site_name, sp.site_code
         FROM credit_notes cn
         LEFT JOIN tax_categories tc ON tc.id = cn.tax_category_id
         LEFT JOIN users u ON u.id = cn.created_by
         LEFT JOIN customer_invoices ci ON ci.id = cn.customer_invoice_id
         LEFT JOIN sales_orders so ON so.id = cn.sales_order_id
         LEFT JOIN site_profiles sp ON sp.id = cn.site_id";

    public function rows(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('cn.site_id');
        $s = $this->db->prepare(self::BASE . " WHERE cn.status<>'void' AND {$scope['sql']} ORDER BY cn.credit_date DESC, cn.id DESC");
        $s->execute($scope['params']);
        return $s->fetchAll();
    }

    /** @return list<array{id:int,site_code:?string,site_name:string}> */
    public function siteProfiles(): array
    {
        try {
            return $this->db->query(
                "SELECT id, site_code, site_name FROM site_profiles WHERE status IN ('active','under_review') ORDER BY site_name"
            )->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function applySiteId(array $d): array
    {
        $siteId = (int)($d['site_id'] ?? 0) ?: null;
        if ($siteId) {
            try {
                $s = $this->db->prepare('SELECT id FROM site_profiles WHERE id=?');
                $s->execute([$siteId]);
                if ($s->fetchColumn()) {
                    $d['site_id'] = $siteId;
                    return $d;
                }
            } catch (\Throwable $e) {
            }
        }
        $ciId = (int)($d['customer_invoice_id'] ?? 0);
        if ($ciId) {
            try {
                $s = $this->db->prepare('SELECT site_id FROM customer_invoices WHERE id=? AND site_id IS NOT NULL');
                $s->execute([$ciId]);
                $from = $s->fetchColumn();
                if ($from) {
                    $d['site_id'] = (int)$from;
                    return $d;
                }
            } catch (\Throwable $e) {
            }
        }
        $soId = (int)($d['sales_order_id'] ?? 0);
        if ($soId) {
            try {
                $s = $this->db->prepare('SELECT site_id FROM sales_orders WHERE id=? AND site_id IS NOT NULL');
                $s->execute([$soId]);
                $from = $s->fetchColumn();
                if ($from) {
                    $d['site_id'] = (int)$from;
                    return $d;
                }
            } catch (\Throwable $e) {
            }
        }
        $d['site_id'] = null;
        return $d;
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM credit_notes WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $s = $this->db->prepare(self::BASE . ' WHERE cn.id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    /** True when a non-void return references this credit note (GDP evidence path). */
    public function isGdpLinked(int $id): bool
    {
        try {
            $s = $this->db->prepare("SELECT COUNT(*) FROM returns WHERE credit_note_id=? AND status<>'void'");
            $s->execute([$id]);
            return (int)$s->fetchColumn() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** @return list<array> */
    public function linkedReturns(int $id): array
    {
        try {
            $s = $this->db->prepare(
                "SELECT id, return_number, status, return_date FROM returns WHERE credit_note_id=? AND status<>'void' ORDER BY id DESC"
            );
            $s->execute([$id]);
            return $s->fetchAll();
        } catch (\Throwable $e) {
            return [];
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
     * @return array{ok:bool,message:string,from:?string,to:?string,requires_esign:bool}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Credit note not found.', 'from' => null, 'to' => null, 'requires_esign' => false];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['void', 'sent_to_accountant'], true)) {
            return ['ok' => false, 'message' => "Credit note is {$from}; status cannot advance.", 'from' => $from, 'to' => null, 'requires_esign' => false];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to, 'requires_esign' => false];
        }
        if ($to === 'issued' && trim((string)($row['reason'] ?? '')) === '') {
            return ['ok' => false, 'message' => 'Reason is required before issuing.', 'from' => $from, 'to' => $to, 'requires_esign' => false];
        }

        $sets = ['status=?'];
        $params = [$to];
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'credit_notes' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE credit_notes SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status advanced from ' . $from . ' to ' . $to . '.',
            'from' => $from,
            'to' => $to,
            'requires_esign' => false,
        ];
    }

    /** Issue step needs e-sign when GDP-linked (returns). */
    public function issueRequiresEsign(int $id): bool
    {
        return $this->isGdpLinked($id);
    }

    public function void(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Credit note not found.'];
        }
        $from = (string)($row['status'] ?? '');
        if ($from === 'void') {
            return ['ok' => false, 'message' => 'Credit note is already void.'];
        }
        // Fail-closed: issued credits affect open balances; no allocation unwind exists.
        if (in_array($from, ['issued', 'sent_to_accountant'], true)) {
            return [
                'ok' => false,
                'message' => "Cannot void a credit note that is {$from}. There is no allocation reversal engine — raise a correcting credit/debit process instead.",
            ];
        }
        $ciId = (int)($row['customer_invoice_id'] ?? 0);
        if ($ciId > 0) {
            $s = $this->db->prepare('SELECT payment_status FROM customer_invoices WHERE id=?');
            $s->execute([$ciId]);
            $invStatus = (string)($s->fetchColumn() ?: '');
            if (in_array($invStatus, ['paid', 'part_paid', 'credit_note_issued'], true)) {
                return [
                    'ok' => false,
                    'message' => "Cannot void this credit note while linked invoice is {$invStatus}.",
                ];
            }
        }
        return SoftLifecycle::void(
            'credit_notes',
            $id,
            $reason,
            'Credit Notes',
            'credit_note',
            $row['credit_number'] ?? ('#' . $id)
        );
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for credit notes. Use SoftLifecycle::void() with a mandatory reason.');
    }
}
