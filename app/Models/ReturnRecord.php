<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

class ReturnRecord extends Model
{
    public const TYPES = [
        'customer' => 'Customer Return',
        'supplier' => 'Supplier Return',
        'contractor' => 'Contractor/3PL',
    ];

    public const STATUSES = [
        'open' => 'Open',
        'received' => 'Received',
        'quarantined' => 'Quarantined',
        'qa_review' => 'QA Review',
        'credited' => 'Credited',
        'closed' => 'Closed',
        'void' => 'Void',
    ];

    public const DECISIONS = [
        'quarantine' => 'Quarantine',
        'release' => 'Release to Stock',
        'dispose' => 'Dispose',
        'return_to_supplier' => 'Return to Supplier',
        'credit_only' => 'Credit Only',
    ];

    /** Forward path only. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'open' => ['received', 'quarantined'],
        'received' => ['quarantined', 'qa_review'],
        'quarantined' => ['qa_review'],
        'qa_review' => ['credited', 'closed'],
        'credited' => ['closed'],
    ];

    public const CREATE_STATUSES = [
        'open' => 'Open',
        'received' => 'Received',
        'quarantined' => 'Quarantined',
    ];

    private const QUARANTINE_DECISIONS = ['quarantine', 'dispose', 'return_to_supplier'];

    private const BASE = "SELECT r.*,p.name product_name,sb.expiry_date,c.customer_name,s.company_name,co.contractor_name,cn.credit_number,d.deviation_number,ca.capa_number,u.name created_by_name,sp.site_name,sp.site_code FROM returns r LEFT JOIN products p ON p.id=r.product_id LEFT JOIN stock_batches sb ON sb.id=r.batch_id LEFT JOIN customers c ON c.id=r.customer_id LEFT JOIN suppliers s ON s.id=r.supplier_id LEFT JOIN contractors co ON co.id=r.contractor_id LEFT JOIN credit_notes cn ON cn.id=r.credit_note_id LEFT JOIN deviations d ON d.id=r.deviation_id LEFT JOIN capas ca ON ca.id=r.capa_id LEFT JOIN users u ON u.id=r.created_by LEFT JOIN site_profiles sp ON sp.id=r.site_id";

    public function rows(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('r.site_id');
        $stmt = $this->db->prepare(self::BASE . ' WHERE ' . $scope['sql'] . ' ORDER BY r.return_date DESC,r.id DESC');
        $stmt->execute($scope['params']);
        return $stmt->fetchAll();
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
        $d['site_id'] = null;
        return $d;
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM returns WHERE id=?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $st = $this->db->prepare(self::BASE . ' WHERE r.id=?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function customers(): array
    {
        return $this->db->query('SELECT id,customer_name FROM customers ORDER BY customer_name')->fetchAll();
    }

    public function suppliers(): array
    {
        return $this->db->query('SELECT id,company_name FROM suppliers ORDER BY company_name')->fetchAll();
    }

    public function contractors(): array
    {
        try {
            return $this->db->query('SELECT id,contractor_name,service_type FROM contractors ORDER BY contractor_name')->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function products(): array
    {
        return $this->db->query('SELECT id,name,sku FROM products ORDER BY name')->fetchAll();
    }

    public function batches(): array
    {
        return $this->db->query('SELECT sb.id,sb.batch_number,sb.product_id,p.name product_name FROM stock_batches sb LEFT JOIN products p ON p.id=sb.product_id ORDER BY p.name,sb.expiry_date')->fetchAll();
    }

    public function creditNotes(): array
    {
        try {
            return $this->db->query("SELECT id,credit_number,party_name FROM credit_notes WHERE status<>'void' ORDER BY credit_date DESC")->fetchAll();
        } catch (\Exception $e) {
            return [];
        }
    }

    public function deviations(): array
    {
        return $this->db->query('SELECT id,deviation_number,title FROM deviations ORDER BY id DESC LIMIT 100')->fetchAll();
    }

    public function capas(): array
    {
        return $this->db->query('SELECT id,capa_number,title FROM capas ORDER BY id DESC LIMIT 100')->fetchAll();
    }

    /** @return list<string> */
    public function allowedNextStatuses(string $from): array
    {
        return self::TRANSITIONS[$from] ?? [];
    }

    public function isAllowedStatusChange(string $from, string $to): bool
    {
        if ($from === $to) {
            return true;
        }
        return in_array($to, $this->allowedNextStatuses($from), true);
    }

    public function create(array $d, int $by): int
    {
        $d = $this->applySiteId($d);
        $num = $this->nextNumber();
        $hasContractor = $this->hasContractorColumn();
        if ($hasContractor) {
            $st = $this->db->prepare('INSERT INTO returns (return_number,return_type,customer_id,supplier_id,contractor_id,product_id,batch_id,batch_number,return_date,return_reason,quantity,condition_on_return,quarantine_decision,credit_note_id,deviation_id,capa_id,status,created_by,site_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $st->execute([
                $num, $d['return_type'], $d['customer_id'] ?: null, $d['supplier_id'] ?: null, $d['contractor_id'] ?: null,
                $d['product_id'] ?: null, $d['batch_id'] ?: null, $d['batch_number'] ?: null, $d['return_date'], $d['return_reason'],
                $d['quantity'], $d['condition_on_return'] ?: null, $d['quarantine_decision'], $d['credit_note_id'] ?: null,
                $d['deviation_id'] ?: null, $d['capa_id'] ?: null, $d['status'], $by, $d['site_id'],
            ]);
        } else {
            $st = $this->db->prepare('INSERT INTO returns (return_number,return_type,customer_id,supplier_id,product_id,batch_id,batch_number,return_date,return_reason,quantity,condition_on_return,quarantine_decision,credit_note_id,deviation_id,capa_id,status,created_by,site_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $st->execute([
                $num, $d['return_type'], $d['customer_id'] ?: null, $d['supplier_id'] ?: null,
                $d['product_id'] ?: null, $d['batch_id'] ?: null, $d['batch_number'] ?: null, $d['return_date'], $d['return_reason'],
                $d['quantity'], $d['condition_on_return'] ?: null, $d['quarantine_decision'], $d['credit_note_id'] ?: null,
                $d['deviation_id'] ?: null, $d['capa_id'] ?: null, $d['status'], $by, $d['site_id'],
            ]);
        }
        $id = (int)$this->db->lastInsertId();
        $this->touchStatusChangedAt($id);
        $this->syncBatchFromDecision($d, null, $num, $by);
        return $id;
    }

    public function update(int $id, array $d, int $by = 0): void
    {
        $d = $this->applySiteId($d);
        $old = $this->find($id);
        if ($this->hasContractorColumn()) {
            $this->db->prepare('UPDATE returns SET return_type=?,customer_id=?,supplier_id=?,contractor_id=?,product_id=?,batch_id=?,batch_number=?,return_date=?,return_reason=?,quantity=?,condition_on_return=?,quarantine_decision=?,credit_note_id=?,deviation_id=?,capa_id=?,status=?,site_id=? WHERE id=?')->execute([
                $d['return_type'], $d['customer_id'] ?: null, $d['supplier_id'] ?: null, $d['contractor_id'] ?: null,
                $d['product_id'] ?: null, $d['batch_id'] ?: null, $d['batch_number'] ?: null, $d['return_date'], $d['return_reason'],
                $d['quantity'], $d['condition_on_return'] ?: null, $d['quarantine_decision'], $d['credit_note_id'] ?: null,
                $d['deviation_id'] ?: null, $d['capa_id'] ?: null, $d['status'], $d['site_id'], $id,
            ]);
        } else {
            $this->db->prepare('UPDATE returns SET return_type=?,customer_id=?,supplier_id=?,product_id=?,batch_id=?,batch_number=?,return_date=?,return_reason=?,quantity=?,condition_on_return=?,quarantine_decision=?,credit_note_id=?,deviation_id=?,capa_id=?,status=?,site_id=? WHERE id=?')->execute([
                $d['return_type'], $d['customer_id'] ?: null, $d['supplier_id'] ?: null,
                $d['product_id'] ?: null, $d['batch_id'] ?: null, $d['batch_number'] ?: null, $d['return_date'], $d['return_reason'],
                $d['quantity'], $d['condition_on_return'] ?: null, $d['quarantine_decision'], $d['credit_note_id'] ?: null,
                $d['deviation_id'] ?: null, $d['capa_id'] ?: null, $d['status'], $d['site_id'], $id,
            ]);
        }
        if ($old && (($old['status'] ?? '') !== ($d['status'] ?? ''))) {
            $this->touchStatusChangedAt($id);
        }
        $row = $this->find($id);
        $num = $row['return_number'] ?? ('RET#' . $id);
        $this->syncBatchFromDecision($d, $old, $num, $by);
    }

    /**
     * Advance return along gated workflow. Does not perform e-sign (controller does).
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Return not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['closed', 'void'], true)) {
            return ['ok' => false, 'message' => "Return is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextStatuses($from), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }
        if ($to === 'quarantined') {
            if (empty($row['batch_id'])) {
                return ['ok' => false, 'message' => 'Batch required before quarantining.', 'from' => $from, 'to' => $to];
            }
            if (!in_array((string)$row['quarantine_decision'], self::QUARANTINE_DECISIONS, true)) {
                return ['ok' => false, 'message' => 'Set quarantine decision to Quarantine, Dispose, or Return to Supplier first.', 'from' => $from, 'to' => $to];
            }
        }
        if ($to === 'credited' && empty($row['credit_note_id'])) {
            return ['ok' => false, 'message' => 'Link a credit note before marking Credited.', 'from' => $from, 'to' => $to];
        }

        $this->db->prepare('UPDATE returns SET status=? WHERE id=?')->execute([$to, $id]);
        $this->touchStatusChangedAt($id);

        // Sync batch when entering quarantined status
        if ($to === 'quarantined') {
            $fresh = $this->find($id);
            $this->syncBatchFromDecision($fresh ?: $row, $row, $row['return_number'], $by);
        }

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete is disabled for returns. Use SoftLifecycle::void.');
    }

    public function void(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Return not found.'];
        }
        return SoftLifecycle::void(
            'returns',
            $id,
            $reason,
            'Returns',
            'return',
            $row['return_number'] ?? ('#' . $id)
        );
    }

    /**
     * Apply stock quarantine/release/dispose when decision (or status) changes.
     * Idempotent when decision/batch unchanged.
     */
    public function syncBatchFromDecision(array $d, ?array $old, string $returnNumber, int $by): void
    {
        $batchId = (int)($d['batch_id'] ?? 0);
        if ($batchId < 1) {
            return;
        }
        $decision = (string)($d['quarantine_decision'] ?? '');
        $status = (string)($d['status'] ?? '');
        $oldDecision = (string)($old['quarantine_decision'] ?? '');
        $oldBatch = (int)($old['batch_id'] ?? 0);
        $oldStatus = (string)($old['status'] ?? '');

        $changed = !$old
            || $decision !== $oldDecision
            || $batchId !== $oldBatch
            || ($status === 'quarantined' && $oldStatus !== 'quarantined');

        if (!$changed) {
            return;
        }

        $reason = trim((string)($d['return_reason'] ?? ''));
        $notes = "Return {$returnNumber}: {$reason}";
        $sb = new StockBatch();

        try {
            $cur = $this->db->prepare('SELECT id, status FROM stock_batches WHERE id=?');
            $cur->execute([$batchId]);
            $batch = $cur->fetch() ?: null;
            if (!$batch) {
                return;
            }
            $batchStatus = (string)($batch['status'] ?? '');

            if (in_array($decision, self::QUARANTINE_DECISIONS, true) || $status === 'quarantined') {
                if ($batchStatus !== 'quarantined') {
                    $sb->recordMovement($batchId, 'quarantine', 0.0, $returnNumber, $notes, $by, 'quarantined');
                    $this->db->prepare('UPDATE stock_batches SET status_reason=? WHERE id=?')->execute([$notes, $batchId]);
                } else {
                    $this->db->prepare('UPDATE stock_batches SET status_reason=? WHERE id=?')->execute([$notes, $batchId]);
                }
                if ($decision === 'dispose' && $batchStatus !== 'damaged') {
                    $sb->recordMovement($batchId, 'write_off', 0.0, $returnNumber, "Disposal: {$notes}", $by, 'damaged');
                    $this->db->prepare('UPDATE stock_batches SET status_reason=? WHERE id=?')
                        ->execute(["Disposal {$returnNumber}: {$reason}", $batchId]);
                }
                return;
            }

            if ($decision === 'release') {
                if ($batchStatus !== 'available') {
                    $sb->recordMovement($batchId, 'release', 0.0, $returnNumber, "Released: {$notes}", $by, 'available');
                    $this->db->prepare('UPDATE stock_batches SET status_reason=? WHERE id=?')
                        ->execute(["Released after {$returnNumber}", $batchId]);
                }
            }
            // credit_only: no stock movement
        } catch (\Throwable $e) {
            throw new \RuntimeException('Return stock synchronisation failed: ' . $e->getMessage(), 0, $e);
        }
    }

    public function kpis(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('site_id');
        $run = function (string $extra) use ($scope): int {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM returns WHERE {$extra} AND {$scope['sql']}");
            $stmt->execute($scope['params']);
            return (int)$stmt->fetchColumn();
        };
        return [
            'open' => $run("status NOT IN ('closed','void')"),
            'quarantine' => $run("quarantine_decision='quarantine' AND status NOT IN ('closed','void')"),
            'credited' => $run("status='credited'"),
        ];
    }

    private function touchStatusChangedAt(int $id): void
    {
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'returns' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $this->db->prepare('UPDATE returns SET status_changed_at=NOW() WHERE id=?')->execute([$id]);
            }
        } catch (\Throwable $e) {
        }
    }

    private function nextNumber(): string
    {
        $y = date('Y');
        $s = $this->db->prepare('SELECT return_number FROM returns WHERE return_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["RET-{$y}-%"]);
        $last = $s->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('RET-%s-%04d', $y, $n);
    }

    private function hasContractorColumn(): bool
    {
        static $has = null;
        if ($has !== null) {
            return $has;
        }
        try {
            $has = (int)$this->db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='returns' AND COLUMN_NAME='contractor_id'")->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }
}
