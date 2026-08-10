<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Expired / Damaged / Dead Stock — GDP non-saleable control register.
 * Status advances via advanceStatus(); SoftLifecycle void.
 * site_id → site_profiles (display via join).
 */
class NonSaleableStock extends Model
{
    public const TYPES = [
        'expired' => 'Expired',
        'damaged' => 'Damaged',
        'dead_stock' => 'Dead Stock',
    ];

    public const ACTIONS = [
        'quarantine' => 'Quarantine',
        'dispose' => 'Dispose',
        'return_to_supplier' => 'Return to Supplier',
        'discount_review' => 'Discount Review',
        'transfer_review' => 'Transfer Review',
        'no_action' => 'No Action',
    ];

    public const STATUS = [
        'open' => 'Open',
        'quarantined' => 'Quarantined',
        'disposed' => 'Disposed',
        'returned' => 'Returned',
        'reviewed' => 'Reviewed',
        'closed' => 'Closed',
        'void' => 'Void',
    ];

    /** Forward path. Void via SoftLifecycle. E-sign on dispose/close. */
    public const TRANSITIONS = [
        'open' => ['quarantined', 'reviewed'],
        'quarantined' => ['disposed', 'returned', 'reviewed'],
        'reviewed' => ['disposed', 'returned', 'closed'],
        'disposed' => ['closed'],
        'returned' => ['closed'],
    ];

    public const CREATE_STATUSES = [
        'open' => 'Open',
        'quarantined' => 'Quarantined',
    ];

    /** Statuses that require e-sign when advancing into them. */
    public const ESIGN_STATUSES = ['disposed', 'closed'];

    private const BASE = "SELECT ns.*,p.name product_name,sb.quantity_available,d.deviation_number,c.capa_number,u.name created_by_name,
                                 sp.site_name AS site_name, sp.site_name AS site_profile_name, sp.site_code
                          FROM non_saleable_stock ns
                          LEFT JOIN products p ON p.id=ns.product_id
                          LEFT JOIN stock_batches sb ON sb.id=ns.batch_id
                          LEFT JOIN deviations d ON d.id=ns.deviation_id
                          LEFT JOIN capas c ON c.id=ns.capa_id
                          LEFT JOIN users u ON u.id=ns.created_by
                          LEFT JOIN site_profiles sp ON sp.id=ns.site_id";

    public function rows(): array
    {
        return $this->db->query(self::BASE . " WHERE ns.status <> 'void' ORDER BY ns.created_at DESC, ns.id DESC")->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM non_saleable_stock WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $s = $this->db->prepare(self::BASE . ' WHERE ns.id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function batches(): array
    {
        return $this->db->query(
            "SELECT sb.*,p.name product_name FROM stock_batches sb
             LEFT JOIN products p ON p.id=sb.product_id
             WHERE sb.status <> 'void'
             ORDER BY sb.expiry_date ASC,p.name"
        )->fetchAll();
    }

    public function deviations(): array
    {
        return $this->db->query('SELECT id,deviation_number,title FROM deviations ORDER BY id DESC LIMIT 100')->fetchAll();
    }

    public function capas(): array
    {
        return $this->db->query('SELECT id,capa_number,title FROM capas ORDER BY id DESC LIMIT 100')->fetchAll();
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

    /** Prefer site_id FK from picker; validate against site_profiles. */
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


    public function create(array $d, int $by): int
    {
        $b = $this->batch((int)$d['batch_id']);
        if (!$b) {
            throw new \RuntimeException('Batch not found.');
        }
        if (empty($d['site_id']) && !empty($b['site_id'])) {
            $d['site_id'] = (int)$b['site_id'];
        }
        $d = $this->applySiteId($d);
        $num = $this->nextNumber();
        $days = $this->daysInStock($b);
        $s = $this->db->prepare(
            'INSERT INTO non_saleable_stock
             (record_number,record_type,product_id,batch_id,batch_number,expiry_date,site_id,quantity,days_in_stock,last_sold_date,reason,suggested_action,action_taken,disposal_reference,deviation_id,capa_id,status,status_changed_at,created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),?)'
        );
        $s->execute([
            $num, $d['record_type'], $b['product_id'], $b['id'], $b['batch_number'], $b['expiry_date'],
            !empty($d['site_id']) ? (int)$d['site_id'] : null,
            $d['quantity'], $days, $d['last_sold_date'] ?: null, $d['reason'], $d['suggested_action'],
            $d['action_taken'] ?: null, $d['disposal_reference'] ?: null,
            $d['deviation_id'] ?: null, $d['capa_id'] ?: null, $d['status'], $by,
        ]);
        $id = (int)$this->db->lastInsertId();
        $this->applyStockAction((int)$b['id'], $num, $d, $by);
        return $id;
    }

    public function update(int $id, array $d, int $by): void
    {
        $b = $this->batch((int)$d['batch_id']);
        if (!$b) {
            throw new \RuntimeException('Batch not found.');
        }
        if (empty($d['site_id']) && !empty($b['site_id'])) {
            $d['site_id'] = (int)$b['site_id'];
        }
        $d = $this->applySiteId($d);
        $days = $this->daysInStock($b);
        $this->db->prepare(
            'UPDATE non_saleable_stock SET
             record_type=?,product_id=?,batch_id=?,batch_number=?,expiry_date=?,site_id=?,quantity=?,days_in_stock=?,last_sold_date=?,reason=?,suggested_action=?,action_taken=?,disposal_reference=?,deviation_id=?,capa_id=?,status=?
             WHERE id=?'
        )->execute([
            $d['record_type'], $b['product_id'], $b['id'], $b['batch_number'], $b['expiry_date'],
            !empty($d['site_id']) ? (int)$d['site_id'] : null,
            $d['quantity'], $days, $d['last_sold_date'] ?: null, $d['reason'], $d['suggested_action'],
            $d['action_taken'] ?: null, $d['disposal_reference'] ?: null,
            $d['deviation_id'] ?: null, $d['capa_id'] ?: null, $d['status'], $id,
        ]);
        $row = $this->find($id);
        $this->applyStockAction((int)$b['id'], $row['record_number'], $d, $by);
    }

    public function kpis(): array
    {
        return [
            'open' => (int)$this->db->query("SELECT COUNT(*) FROM non_saleable_stock WHERE status NOT IN ('closed','void','disposed','returned')")->fetchColumn(),
            'expired' => (int)$this->db->query("SELECT COUNT(*) FROM stock_batches WHERE expiry_date<CURDATE() AND status NOT IN ('sold','recalled','void')")->fetchColumn(),
            'dead' => (int)$this->db->query("SELECT COUNT(*) FROM non_saleable_stock WHERE record_type='dead_stock' AND status NOT IN ('closed','void')")->fetchColumn(),
            'disposed' => (int)$this->db->query("SELECT COUNT(*) FROM non_saleable_stock WHERE status='disposed'")->fetchColumn(),
        ];
    }

    public function suggestedExpired(): array
    {
        return $this->db->query(
            "SELECT sb.*,p.name product_name FROM stock_batches sb
             LEFT JOIN products p ON p.id=sb.product_id
             WHERE sb.expiry_date<=DATE_ADD(CURDATE(),INTERVAL 90 DAY) AND sb.quantity_available>0 AND sb.status<>'void'
             ORDER BY sb.expiry_date ASC LIMIT 50"
        )->fetchAll();
    }

    /** @return list<string> */
    public function allowedNextStatuses(string $from, ?array $row = null): array
    {
        $next = self::TRANSITIONS[$from] ?? [];
        if (!$row) {
            return $next;
        }
        $action = (string)($row['suggested_action'] ?? '');
        if ($action === 'dispose') {
            $next = array_values(array_filter($next, static fn ($s) => $s !== 'returned'));
        } elseif ($action === 'return_to_supplier') {
            $next = array_values(array_filter($next, static fn ($s) => $s !== 'disposed'));
        }
        return $next;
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
        return in_array($to, self::ESIGN_STATUSES, true);
    }

    /**
     * @return array{ok:bool,message:string,from:?string,to:?string,requires_esign:bool}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Record not found.', 'from' => null, 'to' => null, 'requires_esign' => false];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['closed', 'void'], true)) {
            return ['ok' => false, 'message' => "Record is {$from}; status cannot advance.", 'from' => $from, 'to' => null, 'requires_esign' => false];
        }
        $allowed = $this->allowedNextStatuses($from, $row);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to, 'requires_esign' => false];
        }

        if ($to === 'disposed') {
            $ref = trim((string)($extra['disposal_reference'] ?? $row['disposal_reference'] ?? ''));
            if ($ref === '') {
                return ['ok' => false, 'message' => 'Disposal reference is required before marking disposed.', 'from' => $from, 'to' => $to, 'requires_esign' => true];
            }
        }
        if ($to === 'closed') {
            $actionTaken = trim((string)($extra['action_taken'] ?? $row['action_taken'] ?? ''));
            if ($actionTaken === '' && !in_array($from, ['disposed', 'returned'], true)) {
                return ['ok' => false, 'message' => 'Action taken is required before closing (unless already disposed/returned).', 'from' => $from, 'to' => $to, 'requires_esign' => true];
            }
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($to === 'disposed' && !empty($extra['disposal_reference'])) {
            $sets[] = 'disposal_reference=?';
            $params[] = trim((string)$extra['disposal_reference']);
        }
        if (!empty($extra['action_taken'])) {
            $sets[] = 'action_taken=?';
            $params[] = trim((string)$extra['action_taken']);
        }
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'non_saleable_stock' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE non_saleable_stock SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        if (in_array($to, ['quarantined', 'disposed'], true) && !empty($row['batch_id'])) {
            $merged = array_merge($row, ['status' => $to, 'disposal_reference' => $extra['disposal_reference'] ?? $row['disposal_reference']]);
            $this->applyStockAction((int)$row['batch_id'], $row['record_number'], $merged, $by);
        }

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUS[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
            'requires_esign' => $this->requiresEsign($to),
        ];
    }

    public function void(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Record not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Record is already void.'];
        }
        return SoftLifecycle::void(
            'non_saleable_stock',
            $id,
            $reason,
            'Expired / Dead Stock',
            'non_saleable_stock',
            $row['record_number'] ?? ('#' . $id)
        );
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for non-saleable stock. Use SoftLifecycle::void() with a mandatory reason.');
    }

    private function batch(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM stock_batches WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    private function daysInStock(array $b): int
    {
        return !empty($b['purchase_date']) ? max(0, (int)((time() - strtotime($b['purchase_date'])) / 86400)) : 0;
    }

    private function applyStockAction(int $batchId, string $num, array $d, int $by): void
    {
        if (!in_array($d['suggested_action'] ?? '', ['quarantine', 'dispose'], true)
            && !in_array($d['status'] ?? '', ['quarantined', 'disposed'], true)) {
            return;
        }
        $new = (($d['suggested_action'] ?? '') === 'dispose' || ($d['status'] ?? '') === 'disposed') ? 'dead_stock' : 'quarantined';
        if (($d['record_type'] ?? '') === 'expired') {
            $new = 'expired';
        }
        if (($d['record_type'] ?? '') === 'damaged') {
            $new = 'damaged';
        }
        $move = (($d['suggested_action'] ?? '') === 'dispose' || ($d['status'] ?? '') === 'disposed') ? 'write_off' : 'quarantine';
        if (in_array($new, ['expired', 'damaged', 'dead_stock'], true)) {
            $move = 'write_off';
        }
        $sb = new StockBatch();
        $sb->recordMovement(
            $batchId,
            $move,
            0.0,
            $num,
            'Non-saleable stock action: ' . ($d['suggested_action'] ?? $d['status'] ?? ''),
            $by,
            $new,
            null,
            [
                'require_site_access' => false,
                'allow_restricted_status' => true,
                'idempotency_key' => 'nonsaleable-' . $num . '-batch-' . $batchId . '-' . $new,
            ]
        );
        $this->db->prepare('UPDATE stock_batches SET status_reason=? WHERE id=?')->execute([
            "Non-saleable {$num}: " . ($d['reason'] ?? ''),
            $batchId,
        ]);
    }

    private function nextNumber(): string
    {
        $y = date('Y');
        $s = $this->db->prepare('SELECT record_number FROM non_saleable_stock WHERE record_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["NS-$y-%"]);
        $last = $s->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('NS-%s-%04d', $y, $n);
    }
}
