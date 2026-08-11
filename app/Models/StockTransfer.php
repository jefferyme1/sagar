<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Inter-site stock transfer — controlled movement with site FKs and qty guard.
 * Stock is only moved when status reaches received (process once).
 */
class StockTransfer extends Model
{
    public const STATUSES = [
        'draft' => 'Draft',
        'pending_approval' => 'Pending Approval',
        'approved' => 'Approved',
        'sent' => 'Sent',
        'received' => 'Received',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        'void' => 'Void',
    ];

    public const TEMP_REQ = [
        'ambient' => 'Ambient',
        'cold_chain_2_8' => 'Cold Chain 2-8C',
        'frozen' => 'Frozen',
        'controlled_drug' => 'Controlled Drug',
        'other' => 'Other',
    ];

    /** Allowed forward transitions (excluding void/cancel). */
    public const TRANSITIONS = [
        'draft' => ['pending_approval', 'approved'],
        'pending_approval' => ['approved', 'draft'],
        'approved' => ['sent'],
        'sent' => ['received'],
        'received' => ['completed'], // auto via process
    ];

    private const BASE = "SELECT st.*, p.name product_name, sb.batch_number source_batch_number, sb.expiry_date,
         sb.quantity_available AS source_qty_available, bsp.site_name AS source_batch_site,
         fs.site_name AS from_site_name, ts.site_name AS to_site_name,
         fs.site_code AS from_site_code, ts.site_code AS to_site_code,
         req.name requested_by_name, app.name approved_by_name, dis.name dispatched_by_name, rec.name received_by_name
         FROM stock_transfers st
         LEFT JOIN products p ON p.id=st.product_id
         LEFT JOIN stock_batches sb ON sb.id=st.batch_id
         LEFT JOIN site_profiles bsp ON bsp.id=sb.site_id
         LEFT JOIN site_profiles fs ON fs.id=st.from_site_id
         LEFT JOIN site_profiles ts ON ts.id=st.to_site_id
         LEFT JOIN users req ON req.id=st.requested_by
         LEFT JOIN users app ON app.id=st.approved_by
         LEFT JOIN users dis ON dis.id=st.dispatched_by
         LEFT JOIN users rec ON rec.id=st.received_by";

    public function rows(): array
    {
        return $this->db->query(self::BASE . " WHERE st.status<>'void' ORDER BY st.created_at DESC, st.id DESC")->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM stock_transfers WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $s = $this->db->prepare(self::BASE . ' WHERE st.id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function batches(): array
    {
        return $this->db->query(
            "SELECT sb.*, p.name product_name, p.sku, sp.site_name AS site_profile_name, sp.site_code
             FROM stock_batches sb
             LEFT JOIN products p ON p.id=sb.product_id
             LEFT JOIN site_profiles sp ON sp.id=sb.site_id
             WHERE sb.quantity_available>0 AND sb.status IN ('available','quarantined')
             ORDER BY p.name,sb.expiry_date"
        )->fetchAll();
    }

    public function users(): array
    {
        return $this->db->query('SELECT id,name FROM users ORDER BY name')->fetchAll();
    }

    /** @return list<array{id:int,site_code:?string,site_name:string}> */
    public function siteProfiles(): array
    {
        try {
            return $this->db->query(
                "SELECT id, site_code, site_name FROM site_profiles WHERE status<>'inactive' ORDER BY site_name"
            )->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** Validate from_site_id / to_site_id against site_profiles (no varchar snapshots). */
    public function applySiteIds(array $d): array
    {
        foreach (['from_site_id', 'to_site_id'] as $idKey) {
            $siteId = (int)($d[$idKey] ?? 0) ?: null;
            if ($siteId) {
                try {
                    $s = $this->db->prepare('SELECT id FROM site_profiles WHERE id=?');
                    $s->execute([$siteId]);
                    if ($s->fetchColumn()) {
                        $d[$idKey] = $siteId;
                        continue;
                    }
                } catch (\Throwable $e) { error_log("[catch] " . $e->getMessage()); }
            }
            $d[$idKey] = null;
        }
        return $d;
    }

    private function siteName(?int $siteId): string
    {
        if (!$siteId) {
            return '—';
        }
        try {
            $s = $this->db->prepare('SELECT site_name FROM site_profiles WHERE id=?');
            $s->execute([$siteId]);
            $name = $s->fetchColumn();
            return $name ? (string)$name : '—';
        } catch (\Throwable $e) {
            return '—';
        }
    }

    /** @return array<string,string> */
    public function validate(array $d, ?int $excludeId = null): array
    {
        $errors = [];
        $d = $this->applySiteIds($d);
        if (empty($d['from_site_id'])) {
            $errors['from_site_id'] = 'From site (Company & Sites profile) is required.';
        }
        if (empty($d['to_site_id'])) {
            $errors['to_site_id'] = 'To site (Company & Sites profile) is required.';
        }
        if (!empty($d['from_site_id']) && !empty($d['to_site_id']) && (int)$d['from_site_id'] === (int)$d['to_site_id']) {
            $errors['to_site_id'] = 'To site must differ from from site.';
        }
        if (empty($d['batch_id'])) {
            $errors['batch_id'] = 'Source batch required.';
        }
        $qty = (float)($d['quantity'] ?? 0);
        if ($qty <= 0) {
            $errors['quantity'] = 'Quantity must be greater than 0.';
        }
        if (empty(trim((string)($d['reason'] ?? '')))) {
            $errors['reason'] = 'Reason required.';
        }
        if (!empty($d['batch_id']) && $qty > 0) {
            $batch = $this->batch((int)$d['batch_id']);
            if (!$batch) {
                $errors['batch_id'] = 'Source batch not found.';
            } else {
                $available = (float)$batch['quantity_available'];
                // When editing a draft that already reserved nothing, compare against live available
                if ($qty > $available + 0.0001) {
                    $errors['quantity'] = 'Quantity exceeds available stock on batch (' . number_format($available, 2) . ').';
                }
            }
        }
        $status = $d['status'] ?? 'draft';
        if (in_array($status, ['approved', 'sent', 'received', 'completed'], true) && empty($d['approved_by'])) {
            $errors['approved_by'] = 'RP approval required before transfer progresses past draft/pending.';
        }
        return $errors;
    }

    public function create(array $d, int $by): int
    {
        $d = $this->applySiteIds($d);
        $batch = $this->batch((int)$d['batch_id']);
        if (!$batch) {
            throw new \RuntimeException('Source batch not found.');
        }
        $num = $this->nextNumber();
        $status = $d['status'] ?: 'draft';
        // Never create already-received; force workflow
        if (in_array($status, ['received', 'completed'], true)) {
            $status = 'sent';
        }
        $s = $this->db->prepare(
            'INSERT INTO stock_transfers
             (transfer_number,from_site_id,to_site_id,product_id,batch_id,batch_number,expiry_date,quantity,reason,transport_method,temperature_requirement,requested_by,approved_by,approval_date,dispatched_by,received_by,sent_at,received_at,status,created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $s->execute([
            $num, $d['from_site_id'], $d['to_site_id'],
            $batch['product_id'], $batch['id'], $batch['batch_number'], $batch['expiry_date'],
            $d['quantity'], $d['reason'], $d['transport_method'] ?: null, $d['temperature_requirement'],
            $d['requested_by'] ?: $by, $d['approved_by'] ?? null, $d['approval_date'] ?? null,
            $d['dispatched_by'] ?? null, $d['received_by'] ?? null,
            $d['sent_at'] ?? null, $d['received_at'] ?? null, $status, $by,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d, int $by): void
    {
        $existing = $this->find($id);
        if (!$existing) {
            throw new \RuntimeException('Transfer not found.');
        }
        if (in_array($existing['status'], ['completed', 'void', 'cancelled'], true)) {
            throw new \RuntimeException('Cannot edit a ' . $existing['status'] . ' transfer.');
        }
        if (!empty($existing['processed_at'])) {
            throw new \RuntimeException('Transfer already processed into stock; edit blocked.');
        }
        $d = $this->applySiteIds($d);
        $batch = $this->batch((int)$d['batch_id']);
        if (!$batch) {
            throw new \RuntimeException('Source batch not found.');
        }
        // Status changes via transitionAction only when posting workflow buttons;
        // form may still set draft/pending/approved carefully
        $status = $d['status'] ?: $existing['status'];
        if (in_array($status, ['received', 'completed'], true)) {
            $status = $existing['status']; // block jumping to received via free form
        }
        $this->db->prepare(
            'UPDATE stock_transfers SET from_site_id=?,to_site_id=?,product_id=?,batch_id=?,batch_number=?,expiry_date=?,quantity=?,reason=?,transport_method=?,temperature_requirement=?,requested_by=?,approved_by=?,approval_date=?,dispatched_by=?,received_by=?,sent_at=?,received_at=?,status=? WHERE id=?'
        )->execute([
            $d['from_site_id'], $d['to_site_id'],
            $batch['product_id'], $batch['id'], $batch['batch_number'], $batch['expiry_date'],
            $d['quantity'], $d['reason'], $d['transport_method'] ?: null, $d['temperature_requirement'],
            $d['requested_by'] ?: $by, $d['approved_by'] ?: null, $d['approval_date'] ?: null,
            $d['dispatched_by'] ?: null, $d['received_by'] ?: null,
            $d['sent_at'] ?: null, $d['received_at'] ?: null, $status, $id,
        ]);
    }

    /**
     * Advance workflow. Receiving posts stock via ledger BEFORE completed status.
     * @return array{ok:bool,message:string}
     */
    public function transition(int $id, string $toStatus, int $by, array $extra = []): array
    {
        $ownedTx = !$this->db->inTransaction();
        if ($ownedTx) {
            $this->db->beginTransaction();
        }
        try {
            $lock = $this->db->prepare('SELECT * FROM stock_transfers WHERE id=? FOR UPDATE');
            $lock->execute([$id]);
            $tr = $lock->fetch(\PDO::FETCH_ASSOC);
            if (!$tr) {
                throw new \RuntimeException('Transfer not found.');
            }
            if (in_array($tr['status'], ['completed', 'void', 'cancelled'], true)) {
                throw new \RuntimeException('Transfer is closed (' . $tr['status'] . ').');
            }
            $from = $tr['status'];
            $allowed = self::TRANSITIONS[$from] ?? [];
            if (!in_array($toStatus, $allowed, true) && !($from === 'sent' && $toStatus === 'received')) {
                throw new \RuntimeException("Cannot move from {$from} to {$toStatus}.");
            }

            if ($toStatus === 'approved' && empty($tr['approved_by']) && empty($extra['approved_by'])) {
                $extra['approved_by'] = $by;
            }
            if ($toStatus === 'approved' && empty($tr['approval_date'])) {
                $extra['approval_date'] = date('Y-m-d');
            }
            if ($toStatus === 'sent') {
                $extra['dispatched_by'] = $extra['dispatched_by'] ?? $by;
                $extra['sent_at'] = $extra['sent_at'] ?? date('Y-m-d H:i:s');
                if (empty($tr['approved_by']) && empty($extra['approved_by'])) {
                    throw new \RuntimeException('Approve before sending.');
                }
                $batchPre = $this->lockBatch((int)$tr['batch_id']);
                $this->assertBatchEligibleForTransfer($batchPre, (float)$tr['quantity']);
            }
            if ($toStatus === 'received') {
                $extra['received_by'] = $extra['received_by'] ?? $by;
                $extra['received_at'] = $extra['received_at'] ?? date('Y-m-d H:i:s');
                // Stock first — status completed applied inside processReceipt last.
                $this->processReceipt($id, $by, false);
                if ($ownedTx) {
                    $this->db->commit();
                }
                return ['ok' => true, 'message' => 'Transfer received — destination batch created and source qty reduced.'];
            }

            $sets = ['status=?'];
            $params = [$toStatus];
            foreach (['approved_by', 'approval_date', 'dispatched_by', 'sent_at', 'received_by', 'received_at'] as $col) {
                if (isset($extra[$col]) && $extra[$col] !== '') {
                    $sets[] = "{$col}=?";
                    $params[] = $extra[$col];
                }
            }
            try {
                $col = $this->db->query(
                    "SELECT COUNT(*) FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'stock_transfers' AND COLUMN_NAME = 'status_changed_at'"
                )->fetchColumn();
                if ((int)$col > 0) {
                    $sets[] = 'status_changed_at=NOW()';
                }
            } catch (\Throwable $e) { error_log("[catch] " . $e->getMessage()); }
            $params[] = $id;
            $this->db->prepare('UPDATE stock_transfers SET ' . implode(',', $sets) . ' WHERE id=?')->execute($params);

            if ($ownedTx) {
                $this->db->commit();
            }
            return ['ok' => true, 'message' => 'Status updated to ' . (self::STATUSES[$toStatus] ?? $toStatus) . '.'];
        } catch (\Throwable $e) {
            if ($ownedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    private function lockBatch(int $batchId): array
    {
        $s = $this->db->prepare('SELECT * FROM stock_batches WHERE id=? FOR UPDATE');
        $s->execute([$batchId]);
        $batch = $s->fetch(\PDO::FETCH_ASSOC);
        if (!$batch) {
            throw new \RuntimeException('Source batch missing.');
        }
        return $batch;
    }

    private function assertBatchEligibleForTransfer(array $batch, float $qty): void
    {
        $status = (string)($batch['status'] ?? '');
        if ($status !== 'available') {
            throw new \RuntimeException("Only available stock may be transferred (current status: {$status}).");
        }
        if (!empty($batch['expiry_date']) && $batch['expiry_date'] < date('Y-m-d')) {
            throw new \RuntimeException('Cannot transfer an expired batch.');
        }
        if ($qty > ((float)$batch['quantity_available'] + 0.0001)) {
            throw new \RuntimeException('Insufficient quantity on source batch (available ' . number_format((float)$batch['quantity_available'], 2) . ').');
        }
    }

    /**
     * @param bool $manageTx When false, caller already owns the transaction.
     */
    private function processReceipt(int $id, int $by, bool $manageTx = true): void
    {
        if ($manageTx) {
            $this->db->beginTransaction();
        }
        try {
            $lock = $this->db->prepare('SELECT * FROM stock_transfers WHERE id=? FOR UPDATE');
            $lock->execute([$id]);
            $tr = $lock->fetch(\PDO::FETCH_ASSOC);
            if (!$tr) {
                throw new \RuntimeException('Transfer not found.');
            }
            if (!empty($tr['processed_at']) || ($tr['status'] ?? '') === 'completed') {
                if ($manageTx) {
                    $this->db->commit();
                }
                return;
            }
            $batch = $this->lockBatch((int)$tr['batch_id']);
            $qty = (float)$tr['quantity'];
            $this->assertBatchEligibleForTransfer($batch, $qty);

            $fromLabel = $this->siteName((int)($tr['from_site_id'] ?? 0) ?: null);
            $toLabel = $this->siteName((int)($tr['to_site_id'] ?? 0) ?: null);
            $sb = new \App\Models\StockBatch();
            $sb->recordMovement(
                (int)$batch['id'],
                'transfer',
                -$qty,
                (string)$tr['transfer_number'],
                "Transfer from {$fromLabel} to {$toLabel}",
                $by,
                null,
                null,
                [
                    'manage_transaction' => false,
                    'require_site_access' => false,
                    'idempotency_key' => 'transfer-' . $id . '-source-out',
                    'external_transaction_ref' => (string)$tr['transfer_number'],
                ]
            );

            $destId = $sb->create([
                'product_id' => $batch['product_id'],
                'batch_number' => $batch['batch_number'],
                'expiry_date' => $batch['expiry_date'],
                'supplier_id' => $batch['supplier_id'],
                'purchase_order_id' => $batch['purchase_order_id'],
                'delivery_id' => $batch['delivery_id'],
                'purchase_date' => $batch['purchase_date'],
                'site_id' => $tr['to_site_id'] ?: null,
                'storage_location' => 'Transfer receipt',
                'quantity_received' => $qty,
                'status' => 'available',
                'status_reason' => 'Received via ' . $tr['transfer_number'],
                'linked_purchase_invoice' => $batch['linked_purchase_invoice'],
                'notes' => 'Created by stock transfer ' . $tr['transfer_number'],
            ], $by);

            try {
                $this->db->prepare(
                    "UPDATE stock_transfers SET destination_batch_id=?, processed_at=NOW(), status='completed', status_changed_at=NOW() WHERE id=?"
                )->execute([$destId, $id]);
            } catch (\Throwable $e) {
                $this->db->prepare(
                    "UPDATE stock_transfers SET destination_batch_id=?, processed_at=NOW(), status='completed' WHERE id=?"
                )->execute([$destId, $id]);
            }

            \App\Services\AuditService::record('STATUS', 'Stock Transfers', "Transfer #{$id} received/completed", [
                'record_id' => $id,
                'record_type' => 'stock_transfer',
                'new_values' => ['destination_batch_id' => $destId, 'qty' => $qty],
                'severity' => 'warning',
            ]);

            if ($manageTx) {
                $this->db->commit();
            }
        } catch (\Throwable $e) {
            if ($manageTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function voidTransfer(int $id, string $reason): array
    {
        $tr = $this->find($id);
        if (!$tr) {
            return ['ok' => false, 'message' => 'Not found.'];
        }
        if (!empty($tr['processed_at']) || $tr['status'] === 'completed') {
            return ['ok' => false, 'message' => 'Cannot void a completed/processed transfer. Raise a reverse transfer instead.'];
        }
        $res = SoftLifecycle::void('stock_transfers', $id, $reason, 'Stock Transfers', 'stock_transfer', $tr['transfer_number'] ?? (string)$id);
        if ($res['ok']) {
            try {
                $this->db->prepare('UPDATE stock_transfers SET void_reason=? WHERE id=?')->execute([$reason, $id]);
            } catch (\Throwable $e) { error_log("[catch] " . $e->getMessage()); }
        }
        return $res;
    }

    public function kpis(): array
    {
        return [
            'open' => (int)$this->db->query("SELECT COUNT(*) FROM stock_transfers WHERE status NOT IN ('completed','cancelled','void')")->fetchColumn(),
            'pending' => (int)$this->db->query("SELECT COUNT(*) FROM stock_transfers WHERE status='pending_approval'")->fetchColumn(),
            'in_transit' => (int)$this->db->query("SELECT COUNT(*) FROM stock_transfers WHERE status='sent'")->fetchColumn(),
            'completed' => (int)$this->db->query("SELECT COUNT(*) FROM stock_transfers WHERE status='completed'")->fetchColumn(),
        ];
    }

    private function batch(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM stock_batches WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    private function nextNumber(): string
    {
        $y = date('Y');
        $s = $this->db->prepare('SELECT transfer_number FROM stock_transfers WHERE transfer_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["ST-$y-%"]);
        $last = $s->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('ST-%s-%04d', $y, $n);
    }
}
