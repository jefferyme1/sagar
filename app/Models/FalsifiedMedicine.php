<?php
namespace App\Models;

use App\Core\Model;

class FalsifiedMedicine extends Model
{
    public const STATUSES = [
        'open' => 'Open',
        'quarantined' => 'Quarantined',
        'rp_review' => 'RP Review',
        'mhra_notified' => 'MHRA Notified',
        'capa_required' => 'CAPA Required',
        'closed' => 'Closed',
        'void' => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'open'           => ['quarantined'],
        'quarantined'    => ['rp_review'],
        'rp_review'      => ['mhra_notified', 'capa_required'],
        'mhra_notified'  => ['capa_required', 'closed'],
        'capa_required'  => ['closed'],
    ];

    public const CREATE_STATUSES = [
        'open'        => 'Open',
        'quarantined' => 'Quarantined',
    ];

    public const DECISIONS = [
        'immediate_quarantine' => 'Immediate Quarantine',
        'maintain_quarantine' => 'Maintain Quarantine',
        'release_after_review' => 'Release After RP Review',
        'dispose' => 'Dispose / Destroy',
    ];

    private const BASE_SELECT = "SELECT fm.*, p.name AS product_name, p.sku, p.generic_name, p.brand, sb.expiry_date, sb.quantity_available, sb.status AS batch_status,
                    s.company_name AS supplier_name, s.email AS supplier_email, c.capa_number,
                    rp.name AS rp_review_by_name, u.name AS created_by_name, sp.site_name, sp.site_code
             FROM falsified_medicines fm
             LEFT JOIN products p ON p.id = fm.product_id
             LEFT JOIN stock_batches sb ON sb.id = fm.batch_id
             LEFT JOIN suppliers s ON s.id = fm.supplier_id
             LEFT JOIN capas c ON c.id = fm.capa_id
             LEFT JOIN users rp ON rp.id = fm.rp_review_by
             LEFT JOIN users u ON u.id = fm.created_by
             LEFT JOIN site_profiles sp ON sp.id = fm.site_id";

    private function buildWhere(array $filters): array
    {
        $where = ['1=1']; $params = [];
        if (!empty($filters['q'])) {
            $like = '%' . $filters['q'] . '%';
            $where[] = "(fm.case_number LIKE ? OR p.name LIKE ? OR fm.batch_number LIKE ? OR fm.suspicion_reason LIKE ? OR fm.mhra_notification_reference LIKE ?)";
            array_push($params, $like, $like, $like, $like, $like);
        }
        if (!empty($filters['status']) && isset(self::STATUSES[$filters['status']])) { $where[] = 'fm.status = ?'; $params[] = $filters['status']; }
        if (!empty($filters['decision']) && isset(self::DECISIONS[$filters['decision']])) { $where[] = 'fm.quarantine_decision = ?'; $params[] = $filters['decision']; }
        if (!empty($filters['product_id'])) { $where[] = 'fm.product_id = ?'; $params[] = (int)$filters['product_id']; }
        if (!empty($filters['site_id'])) { $where[] = 'fm.site_id = ?'; $params[] = (int)$filters['site_id']; }
        $scope = \App\Helpers\Auth::siteScopeSql('fm.site_id');
        $where[] = $scope['sql'];
        $params = array_merge($params, $scope['params']);
        return [$where, $params];
    }

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where,$params] = $this->buildWhere($filters); $wsql = 'WHERE ' . implode(' AND ', $where);
        $cnt = $this->db->prepare("SELECT COUNT(*) FROM falsified_medicines fm LEFT JOIN products p ON p.id = fm.product_id {$wsql}"); $cnt->execute($params);
        $total = (int)$cnt->fetchColumn(); $offset = max(0, ($page-1)*$perPage);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY fm.created_at DESC, fm.id DESC LIMIT {$perPage} OFFSET {$offset}"); $stmt->execute($params);
        return ['rows'=>$stmt->fetchAll(), 'total'=>$total];
    }

    public function exportRows(array $filters): array
    {
        [$where,$params] = $this->buildWhere($filters); $wsql = 'WHERE ' . implode(' AND ', $where);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY fm.created_at DESC, fm.id DESC"); $stmt->execute($params); return $stmt->fetchAll();
    }

    public function find(int $id): ?array { $s=$this->db->prepare('SELECT * FROM falsified_medicines WHERE id=?'); $s->execute([$id]); return $s->fetch() ?: null; }
    public function findForView(int $id): ?array { $s=$this->db->prepare(self::BASE_SELECT . ' WHERE fm.id=?'); $s->execute([$id]); return $s->fetch() ?: null; }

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
        $batchId = (int)($d['batch_id'] ?? 0);
        if ($batchId) {
            try {
                $s = $this->db->prepare('SELECT site_id FROM stock_batches WHERE id=? AND site_id IS NOT NULL');
                $s->execute([$batchId]);
                $fromBatch = $s->fetchColumn();
                if ($fromBatch) {
                    $d['site_id'] = (int)$fromBatch;
                    return $d;
                }
            } catch (\Throwable $e) {
            }
        }
        $d['site_id'] = null;
        return $d;
    }

    public function activeProducts(): array { return $this->db->query("SELECT id, name, sku FROM products WHERE status='active' ORDER BY name")->fetchAll(); }
    public function users(): array { return $this->db->query("SELECT id, name FROM users ORDER BY name")->fetchAll(); }
    public function capas(): array { return $this->db->query("SELECT id, capa_number, title FROM capas ORDER BY id DESC LIMIT 100")->fetchAll(); }
    public function allBatches(): array { return $this->db->query("SELECT sb.*, p.name AS product_name, p.sku, s.company_name AS supplier_name FROM stock_batches sb LEFT JOIN products p ON p.id=sb.product_id LEFT JOIN suppliers s ON s.id=sb.supplier_id ORDER BY p.name, sb.expiry_date ASC")->fetchAll(); }
    public function batchesForProduct(int $productId): array { $s=$this->db->prepare("SELECT sb.*, p.name AS product_name, p.sku, s.company_name AS supplier_name FROM stock_batches sb LEFT JOIN products p ON p.id=sb.product_id LEFT JOIN suppliers s ON s.id=sb.supplier_id WHERE sb.product_id=? ORDER BY sb.expiry_date ASC"); $s->execute([$productId]); return $s->fetchAll(); }
    public function batchTrace(int $batchId): array { $s=$this->db->prepare("SELECT sb.*, p.name AS product_name, p.sku, p.generic_name, p.brand, s.company_name AS supplier_name FROM stock_batches sb LEFT JOIN products p ON p.id=sb.product_id LEFT JOIN suppliers s ON s.id=sb.supplier_id WHERE sb.id=?"); $s->execute([$batchId]); return $s->fetch() ?: []; }

    public function create(array $d, int $createdBy): int
    {
        $d = $this->applySiteId($d);
        $batch = $this->batchTrace((int)$d['batch_id']); if (!$batch) throw new \RuntimeException('Selected batch not found.');
        $number = $this->nextCaseNumber();
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("INSERT INTO falsified_medicines (case_number, product_id, batch_id, batch_number, supplier_id, suspicion_reason, evidence_file, photos_file, quarantine_decision, rp_review_by, rp_review_date, rp_decision, mhra_notification_required, mhra_notification_reference, mhra_notification_date, capa_id, status, created_by, site_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$number, $batch['product_id'], $batch['id'], $batch['batch_number'], $batch['supplier_id'] ?: null, $d['suspicion_reason'], $d['evidence_file'] ?: null, $d['photos_file'] ?: null, $d['quarantine_decision'], $d['rp_review_by'] ?: null, $d['rp_review_date'] ?: null, $d['rp_decision'] ?: null, !empty($d['mhra_notification_required']) ? 1 : 0, $d['mhra_notification_reference'] ?: null, $d['mhra_notification_date'] ?: null, $d['capa_id'] ?: null, $d['status'], $createdBy, $d['site_id']]);
            $id = (int)$this->db->lastInsertId();
            if (in_array($d['quarantine_decision'], ['immediate_quarantine','maintain_quarantine'], true)) { $this->quarantineBatch((int)$batch['id'], $number, $d['suspicion_reason'], $createdBy); }
            $this->db->commit(); return $id;
        } catch (\Throwable $e) { $this->db->rollBack(); throw $e; }
    }

    public function update(int $id, array $d, int $updatedBy): void
    {
        $d = $this->applySiteId($d);
        $old = $this->find($id); if (!$old) throw new \RuntimeException('Case not found.');
        $batch = $this->batchTrace((int)$d['batch_id']); if (!$batch) throw new \RuntimeException('Selected batch not found.');
        $stmt = $this->db->prepare("UPDATE falsified_medicines SET product_id=?, batch_id=?, batch_number=?, supplier_id=?, suspicion_reason=?, evidence_file=?, photos_file=?, quarantine_decision=?, rp_review_by=?, rp_review_date=?, rp_decision=?, mhra_notification_required=?, mhra_notification_reference=?, mhra_notification_date=?, capa_id=?, status=?, site_id=? WHERE id=?");
        $stmt->execute([$batch['product_id'], $batch['id'], $batch['batch_number'], $batch['supplier_id'] ?: null, $d['suspicion_reason'], $d['evidence_file'] ?: null, $d['photos_file'] ?: null, $d['quarantine_decision'], $d['rp_review_by'] ?: null, $d['rp_review_date'] ?: null, $d['rp_decision'] ?: null, !empty($d['mhra_notification_required']) ? 1 : 0, $d['mhra_notification_reference'] ?: null, $d['mhra_notification_date'] ?: null, $d['capa_id'] ?: null, $d['status'], $d['site_id'], $id]);
        if (in_array($d['quarantine_decision'], ['immediate_quarantine','maintain_quarantine'], true)) { $this->quarantineBatch((int)$batch['id'], $old['case_number'], $d['suspicion_reason'], $updatedBy); }
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for Falsified Medicines. Use Void.');
    }

    public function allowedNextStatuses(string $from, ?array $row = null): array
    {
        $next = self::TRANSITIONS[$from] ?? [];
        if ($from === 'rp_review' && $row && !empty($row['mhra_notification_required'])) {
            // MHRA notification required: must go via mhra_notified before CAPA/close
            $next = array_values(array_filter($next, static fn ($s) => $s === 'mhra_notified'));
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

    /**
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $rec = $this->find($id);
        if (!$rec) {
            return ['ok' => false, 'message' => 'Case not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$rec['status'];
        if (in_array($from, ['closed', 'void'], true)) {
            return ['ok' => false, 'message' => "Case is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextStatuses($from, $rec);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        if ($to === 'mhra_notified' || $to === 'closed') {
            if (!empty($rec['mhra_notification_required']) && trim((string)($rec['mhra_notification_reference'] ?? '')) === '') {
                return ['ok' => false, 'message' => 'MHRA notification reference is required.', 'from' => $from, 'to' => $to];
            }
        }

        if ($to === 'closed') {
            $decision = trim((string)($extra['rp_decision'] ?? $rec['rp_decision'] ?? ''));
            if ($decision === '') {
                return ['ok' => false, 'message' => 'RP decision is required before closing.', 'from' => $from, 'to' => $to];
            }
            if ($from === 'capa_required' && !empty($rec['capa_id'])) {
                try {
                    $st = $this->db->prepare('SELECT status FROM capas WHERE id=?');
                    $st->execute([(int)$rec['capa_id']]);
                    $capaStatus = (string)$st->fetchColumn();
                    if ($capaStatus && !in_array($capaStatus, ['closed', 'completed', 'void'], true)) {
                        return ['ok' => false, 'message' => 'Linked CAPA must be completed/closed before closing this case.', 'from' => $from, 'to' => $to];
                    }
                } catch (\Throwable $e) {
                }
            }
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($to === 'closed') {
            $sets[] = 'rp_decision=?';
            $params[] = trim((string)($extra['rp_decision'] ?? $rec['rp_decision'] ?? ''));
        }
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'falsified_medicines' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE falsified_medicines SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    public function kpis(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('site_id');
        $run = function (string $extra) use ($scope): int {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM falsified_medicines WHERE {$extra} AND {$scope['sql']}");
            $stmt->execute($scope['params']);
            return (int)$stmt->fetchColumn();
        };
        return [
            'open' => $run("status NOT IN ('closed','void')"),
            'quarantined' => $run("status='quarantined'"),
            'mhra' => $run("mhra_notification_required=1 AND status NOT IN ('closed','void')"),
            'closed' => $run("status='closed'"),
        ];
    }

    private function nextCaseNumber(): string
    {
        $year = date('Y'); $s=$this->db->prepare('SELECT case_number FROM falsified_medicines WHERE case_number LIKE ? ORDER BY id DESC LIMIT 1'); $s->execute(["FM-{$year}-%"]); $last=$s->fetchColumn();
        $next = ($last && preg_match('/FM-\d{4}-(\d+)/', $last, $m)) ? ((int)$m[1]+1) : ((int)$this->db->query('SELECT COUNT(*) FROM falsified_medicines')->fetchColumn()+1);
        return sprintf('FM-%s-%04d', $year, $next);
    }

    private function quarantineBatch(int $batchId, string $caseNumber, string $reason, int $userId): void
    {
        $sb = new StockBatch();
        $sb->recordMovement(
            $batchId,
            'quarantine',
            0.0,
            $caseNumber,
            "Batch quarantined by falsified/counterfeit medicines workflow: {$reason}",
            $userId,
            'quarantined',
            null,
            [
                'require_site_access' => false,
                'allow_restricted_status' => true,
                'idempotency_key' => 'fm-quarantine-' . $caseNumber . '-batch-' . $batchId,
            ]
        );
        $this->db->prepare('UPDATE stock_batches SET status_reason=? WHERE id=?')
            ->execute(["Falsified medicine case {$caseNumber}: {$reason}", $batchId]);
    }
}
