<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Asset purchase register — accounts/depreciation linked to equipment assets.
 * SoftLifecycle void. Optional e-sign on dispose.
 */
class AssetPurchase extends Model
{
    public const STATUS = [
        'draft' => 'Draft',
        'capitalised' => 'Capitalised',
        'expensed' => 'Expensed',
        'sent_to_accountant' => 'Sent to Accountant',
        'disposed' => 'Disposed',
        'void' => 'Void',
    ];

    /** Forward/side paths. Void via SoftLifecycle. E-sign optional on dispose. */
    public const TRANSITIONS = [
        'draft' => ['capitalised', 'expensed', 'sent_to_accountant'],
        'capitalised' => ['sent_to_accountant', 'disposed'],
        'expensed' => ['sent_to_accountant', 'disposed'],
        'sent_to_accountant' => ['capitalised', 'expensed', 'disposed'],
    ];

    public const CREATE_STATUSES = [
        'draft' => 'Draft',
    ];

    private const BASE = "SELECT ap.*, ea.asset_tag, ea.asset_name, ea.asset_type, ea.site_id, sp.site_name AS site, tc.name tax_category_name, u.name created_by_name
                          FROM asset_purchase_register ap
                          LEFT JOIN equipment_assets ea ON ea.id=ap.asset_id
                          LEFT JOIN site_profiles sp ON sp.id=ea.site_id
                          LEFT JOIN tax_categories tc ON tc.id=ap.tax_category_id
                          LEFT JOIN users u ON u.id=ap.created_by";

    public function rows(): array
    {
        return $this->db->query(self::BASE . ' ORDER BY ap.purchase_date DESC, ap.id DESC')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM asset_purchase_register WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $s = $this->db->prepare(self::BASE . ' WHERE ap.id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function assets(): array
    {
        return $this->db->query(
            'SELECT ea.id, ea.asset_tag, ea.asset_name, ea.asset_type, ea.purchase_date, ea.purchase_invoice, ea.warranty_expiry, ea.site_id, sp.site_name AS site
             FROM equipment_assets ea
             LEFT JOIN site_profiles sp ON sp.id=ea.site_id
             ORDER BY ea.asset_tag'
        )->fetchAll();
    }

    public function taxCategories(): array
    {
        try {
            return $this->db->query("SELECT id,name FROM tax_categories WHERE COALESCE(status,'active')='active' ORDER BY sort_order,name")->fetchAll();
        } catch (\Throwable $e) {
            return $this->db->query('SELECT id,name FROM tax_categories ORDER BY sort_order,name')->fetchAll();
        }
    }

    public function create(array $d, int $by): int
    {
        $num = $this->nextNumber();
        $status = $d['status'] ?? 'draft';
        if (!isset(self::CREATE_STATUSES[$status])) {
            $status = 'draft';
        }
        $hasChangedAt = $this->hasStatusChangedAt();
        if ($hasChangedAt) {
            $s = $this->db->prepare(
                'INSERT INTO asset_purchase_register (purchase_number,asset_id,purchase_date,supplier_name,invoice_reference,net_amount,vat_amount,gross_amount,tax_category_id,depreciation_category,warranty_expiry,status,status_changed_at,accountant_notes,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,NOW(),?,?)'
            );
            $s->execute([
                $num, $d['asset_id'], $d['purchase_date'], $d['supplier_name'] ?: null, $d['invoice_reference'] ?: null,
                $d['net_amount'], $d['vat_amount'], $d['gross_amount'], $d['tax_category_id'] ?: null,
                $d['depreciation_category'] ?: null, $d['warranty_expiry'] ?: null, $status,
                $d['accountant_notes'] ?: null, $by,
            ]);
        } else {
            $s = $this->db->prepare(
                'INSERT INTO asset_purchase_register (purchase_number,asset_id,purchase_date,supplier_name,invoice_reference,net_amount,vat_amount,gross_amount,tax_category_id,depreciation_category,warranty_expiry,status,accountant_notes,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $num, $d['asset_id'], $d['purchase_date'], $d['supplier_name'] ?: null, $d['invoice_reference'] ?: null,
                $d['net_amount'], $d['vat_amount'], $d['gross_amount'], $d['tax_category_id'] ?: null,
                $d['depreciation_category'] ?: null, $d['warranty_expiry'] ?: null, $status,
                $d['accountant_notes'] ?: null, $by,
            ]);
        }
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $this->db->prepare(
            'UPDATE asset_purchase_register SET asset_id=?,purchase_date=?,supplier_name=?,invoice_reference=?,net_amount=?,vat_amount=?,gross_amount=?,tax_category_id=?,depreciation_category=?,warranty_expiry=?,status=?,accountant_notes=? WHERE id=?'
        )->execute([
            $d['asset_id'], $d['purchase_date'], $d['supplier_name'] ?: null, $d['invoice_reference'] ?: null,
            $d['net_amount'], $d['vat_amount'], $d['gross_amount'], $d['tax_category_id'] ?: null,
            $d['depreciation_category'] ?: null, $d['warranty_expiry'] ?: null, $d['status'],
            $d['accountant_notes'] ?: null, $id,
        ]);
    }

    public function kpis(): array
    {
        return [
            'total' => (float)$this->db->query('SELECT COALESCE(SUM(gross_amount),0) FROM asset_purchase_register WHERE status<>"void"')->fetchColumn(),
            'capitalised' => (int)$this->db->query("SELECT COUNT(*) FROM asset_purchase_register WHERE status='capitalised'")->fetchColumn(),
            'pending' => (int)$this->db->query("SELECT COUNT(*) FROM asset_purchase_register WHERE status IN ('draft','sent_to_accountant')")->fetchColumn(),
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
        return $to === 'disposed';
    }

    /**
     * @return array{ok:bool,message:string,from:?string,to:?string,requires_esign:bool}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Asset purchase not found.', 'from' => null, 'to' => null, 'requires_esign' => false];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['disposed', 'void'], true)) {
            return ['ok' => false, 'message' => "Asset purchase is {$from}; status cannot advance.", 'from' => $from, 'to' => null, 'requires_esign' => false];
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
        $this->db->prepare('UPDATE asset_purchase_register SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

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
            return ['ok' => false, 'message' => 'Asset purchase not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Asset purchase is already void.'];
        }
        $result = SoftLifecycle::void(
            'asset_purchase_register',
            $id,
            $reason,
            'Asset Purchases',
            'asset_purchase',
            $row['purchase_number'] ?? ('#' . $id)
        );
        if ($result['ok'] && $this->hasStatusChangedAt()) {
            try {
                $this->db->prepare('UPDATE asset_purchase_register SET status_changed_at=NOW() WHERE id=?')->execute([$id]);
            } catch (\Throwable $e) {
            }
        }
        return $result;
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for asset purchases. Use SoftLifecycle::void() with a mandatory reason.');
    }

    private function nextNumber(): string
    {
        $y = date('Y');
        $s = $this->db->prepare('SELECT purchase_number FROM asset_purchase_register WHERE purchase_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["AST-$y-%"]);
        $last = $s->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('AST-%s-%04d', $y, $n);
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
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='asset_purchase_register' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }
}
