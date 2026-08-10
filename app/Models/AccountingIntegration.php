<?php
namespace App\Models;

use App\Core\Model;

class AccountingIntegration extends Model
{
    public const PROVIDERS = ['xero' => 'Xero', 'quickbooks' => 'QuickBooks', 'sage' => 'Sage', 'other' => 'Other'];

    public const STATUSES = [
        'not_configured' => 'Not Configured',
        'configured' => 'Configured',
        'test_mode' => 'Test Mode',
        'connected' => 'Connected',
        'error' => 'Error',
        'disabled' => 'Disabled',
    ];

    /**
     * Integration lifecycle (no e-sign, no void).
     * not_configured → configured|test_mode|disabled;
     * configured ↔ test_mode → connected; error/disabled recoverable.
     */
    public const TRANSITIONS = [
        'not_configured' => ['configured', 'test_mode', 'disabled'],
        'configured' => ['test_mode', 'connected', 'error', 'disabled'],
        'test_mode' => ['configured', 'connected', 'error', 'disabled'],
        'connected' => ['test_mode', 'error', 'disabled', 'configured'],
        'error' => ['configured', 'test_mode', 'connected', 'disabled'],
        'disabled' => ['not_configured', 'configured', 'test_mode'],
    ];

    public const CREATE_STATUSES = [
        'not_configured' => 'Not Configured',
        'configured' => 'Configured',
        'test_mode' => 'Test Mode',
    ];

    public const SYNC_TYPES = [
        'sales_invoices' => 'Sales Invoices',
        'purchase_invoices' => 'Purchase Invoices',
        'contractor_invoices' => 'Contractor Invoices',
        'payments' => 'Payments',
        'vat_report' => 'VAT Report',
        'credit_notes' => 'Credit Notes',
    ];

    public function settings(): array
    {
        return $this->db->query('SELECT * FROM accounting_integrations ORDER BY provider')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM accounting_integrations WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function logs(int $limit = 100): array
    {
        $s = $this->db->prepare(
            'SELECT l.*, i.provider FROM accounting_sync_logs l
             LEFT JOIN accounting_integrations i ON i.id=l.integration_id
             ORDER BY l.created_at DESC LIMIT ' . (int)$limit
        );
        $s->execute();
        return $s->fetchAll();
    }

    public function upsert(array $d, int $by): int
    {
        if (!empty($d['id'])) {
            $s = $this->db->prepare(
                'UPDATE accounting_integrations SET provider=?, display_name=?, status=?, client_id=?, tenant_id=?, api_base_url=?, sync_sales_invoices=?, sync_purchase_invoices=?, sync_contractor_invoices=?, sync_payments=?, sync_vat_report=?, notes=?, updated_by=? WHERE id=?'
            );
            $s->execute([
                $d['provider'], $d['display_name'], $d['status'],
                $d['client_id'] ?: null, $d['tenant_id'] ?: null, $d['api_base_url'] ?: null,
                !empty($d['sync_sales_invoices']) ? 1 : 0, !empty($d['sync_purchase_invoices']) ? 1 : 0,
                !empty($d['sync_contractor_invoices']) ? 1 : 0, !empty($d['sync_payments']) ? 1 : 0,
                !empty($d['sync_vat_report']) ? 1 : 0, $d['notes'] ?: null, $by, $d['id'],
            ]);
            return (int)$d['id'];
        }
        $hasChangedAt = $this->hasStatusChangedAt();
        if ($hasChangedAt) {
            $s = $this->db->prepare(
                'INSERT INTO accounting_integrations (provider,display_name,status,status_changed_at,client_id,tenant_id,api_base_url,sync_sales_invoices,sync_purchase_invoices,sync_contractor_invoices,sync_payments,sync_vat_report,notes,created_by,updated_by) VALUES (?,?,?,NOW(),?,?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $d['provider'], $d['display_name'], $d['status'],
                $d['client_id'] ?: null, $d['tenant_id'] ?: null, $d['api_base_url'] ?: null,
                !empty($d['sync_sales_invoices']) ? 1 : 0, !empty($d['sync_purchase_invoices']) ? 1 : 0,
                !empty($d['sync_contractor_invoices']) ? 1 : 0, !empty($d['sync_payments']) ? 1 : 0,
                !empty($d['sync_vat_report']) ? 1 : 0, $d['notes'] ?: null, $by, $by,
            ]);
        } else {
            $s = $this->db->prepare(
                'INSERT INTO accounting_integrations (provider,display_name,status,client_id,tenant_id,api_base_url,sync_sales_invoices,sync_purchase_invoices,sync_contractor_invoices,sync_payments,sync_vat_report,notes,created_by,updated_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $d['provider'], $d['display_name'], $d['status'],
                $d['client_id'] ?: null, $d['tenant_id'] ?: null, $d['api_base_url'] ?: null,
                !empty($d['sync_sales_invoices']) ? 1 : 0, !empty($d['sync_purchase_invoices']) ? 1 : 0,
                !empty($d['sync_contractor_invoices']) ? 1 : 0, !empty($d['sync_payments']) ? 1 : 0,
                !empty($d['sync_vat_report']) ? 1 : 0, $d['notes'] ?: null, $by, $by,
            ]);
        }
        return (int)$this->db->lastInsertId();
    }

    public function createDryRunLog(int $integrationId, string $syncType, int $by): int
    {
        $counts = $this->recordCounts();
        $count = $counts[$syncType] ?? 0;
        $msg = "Dry-run sync prepared {$count} {$syncType} record(s). No external API call was made; credentials/tokens are not stored in this stub.";
        $s = $this->db->prepare(
            'INSERT INTO accounting_sync_logs (integration_id,sync_type,direction,status,records_attempted,records_succeeded,records_failed,message,created_by) VALUES (?,?,?,?,?,?,?,?,?)'
        );
        $s->execute([$integrationId, $syncType, 'export', 'dry_run', $count, $count, 0, $msg, $by]);
        return (int)$this->db->lastInsertId();
    }

    public function recordCounts(): array
    {
        $out = [];
        $q = fn($sql) => (int)$this->db->query($sql)->fetchColumn();
        try {
            $out['sales_invoices'] = $q("SELECT COUNT(*) FROM customer_invoices WHERE invoice_type='final' AND payment_status NOT IN ('draft','cancelled')");
        } catch (\Exception $e) {
            $out['sales_invoices'] = 0;
        }
        try {
            $out['purchase_invoices'] = $q("SELECT COUNT(*) FROM supplier_invoices WHERE payment_status NOT IN ('draft','cancelled')");
        } catch (\Exception $e) {
            $out['purchase_invoices'] = 0;
        }
        try {
            $out['contractor_invoices'] = $q("SELECT COUNT(*) FROM contractor_invoices WHERE status NOT IN ('cancelled','void')");
        } catch (\Exception $e) {
            $out['contractor_invoices'] = 0;
        }
        try {
            $out['payments'] = $q("SELECT (SELECT COUNT(*) FROM customer_invoices WHERE invoice_type='final' AND payment_status NOT IN ('draft','cancelled')) + (SELECT COUNT(*) FROM supplier_invoices WHERE payment_status NOT IN ('draft','cancelled'))");
        } catch (\Exception $e) {
            $out['payments'] = 0;
        }
        try {
            $out['vat_report'] = $q("SELECT COUNT(*) FROM customer_invoices WHERE invoice_type='final' AND payment_status NOT IN ('draft','cancelled')")
                + $q("SELECT COUNT(*) FROM supplier_invoices WHERE payment_status NOT IN ('draft','cancelled')");
        } catch (\Exception $e) {
            $out['vat_report'] = 0;
        }
        try {
            $out['credit_notes'] = $q("SELECT COUNT(*) FROM credit_notes WHERE status<>'void'");
        } catch (\Exception $e) {
            $out['credit_notes'] = 0;
        }
        return $out;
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
            return ['ok' => false, 'message' => 'Integration not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($this->hasStatusChangedAt()) {
            $sets[] = 'status_changed_at=NOW()';
        }
        if ($by > 0) {
            $sets[] = 'updated_by=?';
            $params[] = $by;
        }
        $params[] = $id;
        $this->db->prepare('UPDATE accounting_integrations SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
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
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='accounting_integrations' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }
}
