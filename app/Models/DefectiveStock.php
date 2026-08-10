<?php
namespace App\Models;

use App\Core\Model;

class DefectiveStock extends Model
{
    public const STATUSES = [
        'open' => 'Open',
        'quarantined' => 'Quarantined',
        'qa_review' => 'QA Review',
        'awaiting_disposal' => 'Awaiting Disposal',
        'disposed' => 'Disposed',
        'released' => 'Released',
        'capa_required' => 'CAPA Required',
        'closed' => 'Closed',
        'void' => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'open'              => ['quarantined'],
        'quarantined'       => ['qa_review'],
        'qa_review'         => ['awaiting_disposal', 'released', 'capa_required'],
        'awaiting_disposal' => ['disposed'],
        'disposed'          => ['closed', 'capa_required'],
        'released'          => ['closed', 'capa_required'],
        'capa_required'     => ['closed'],
    ];

    public const CREATE_STATUSES = [
        'open'        => 'Open',
        'quarantined' => 'Quarantined',
    ];

    public const DECISIONS = [
        'immediate_quarantine' => 'Immediate Quarantine',
        'maintain_quarantine' => 'Maintain Quarantine',
        'release_after_review' => 'Release After QA/RP Review',
        'dispose' => 'Dispose / Destroy',
        'return_to_supplier' => 'Return to Supplier',
    ];

    private const BASE_SELECT = "SELECT ds.*, p.name AS product_name, p.sku, sb.expiry_date, sb.quantity_available, sb.status AS batch_status,
                    s.company_name AS supplier_name, d.deviation_number, c.capa_number, u.name AS created_by_name, q.name AS qa_review_by_name,
                    sp.site_name, sp.site_code
             FROM defective_stock ds
             LEFT JOIN products p ON p.id = ds.product_id
             LEFT JOIN stock_batches sb ON sb.id = ds.batch_id
             LEFT JOIN suppliers s ON s.id = ds.supplier_id
             LEFT JOIN deviations d ON d.id = ds.deviation_id
             LEFT JOIN capas c ON c.id = ds.capa_id
             LEFT JOIN users u ON u.id = ds.created_by
             LEFT JOIN users q ON q.id = ds.qa_review_by
             LEFT JOIN site_profiles sp ON sp.id = ds.site_id";

    private function buildWhere(array $filters): array
    {
        $where=['1=1']; $params=[];
        if(!empty($filters['q'])){ $like='%'.$filters['q'].'%'; $where[]="(ds.defect_number LIKE ? OR p.name LIKE ? OR ds.batch_number LIKE ? OR ds.damage_description LIKE ? OR ds.disposal_reference LIKE ?)"; array_push($params,$like,$like,$like,$like,$like); }
        if(!empty($filters['status']) && isset(self::STATUSES[$filters['status']])){ $where[]='ds.status=?'; $params[]=$filters['status']; }
        if(!empty($filters['decision']) && isset(self::DECISIONS[$filters['decision']])){ $where[]='ds.quarantine_decision=?'; $params[]=$filters['decision']; }
        if(!empty($filters['product_id'])){ $where[]='ds.product_id=?'; $params[]=(int)$filters['product_id']; }
        if(!empty($filters['site_id'])){ $where[]='ds.site_id=?'; $params[]=(int)$filters['site_id']; }
        $scope = \App\Helpers\Auth::siteScopeSql('ds.site_id');
        $where[] = $scope['sql'];
        $params = array_merge($params, $scope['params']);
        return [$where,$params];
    }

    public function paginate(array $filters,int $page,int $perPage): array
    {
        [$where,$params]=$this->buildWhere($filters); $wsql='WHERE '.implode(' AND ',$where);
        $cnt=$this->db->prepare("SELECT COUNT(*) FROM defective_stock ds LEFT JOIN products p ON p.id=ds.product_id {$wsql}"); $cnt->execute($params); $total=(int)$cnt->fetchColumn();
        $offset=max(0,($page-1)*$perPage); $stmt=$this->db->prepare(self::BASE_SELECT." {$wsql} ORDER BY ds.reported_date DESC, ds.id DESC LIMIT {$perPage} OFFSET {$offset}"); $stmt->execute($params);
        return ['rows'=>$stmt->fetchAll(),'total'=>$total];
    }
    public function exportRows(array $filters): array { [$w,$p]=$this->buildWhere($filters); $stmt=$this->db->prepare(self::BASE_SELECT.' WHERE '.implode(' AND ',$w).' ORDER BY ds.reported_date DESC, ds.id DESC'); $stmt->execute($p); return $stmt->fetchAll(); }
    public function find(int $id): ?array { $s=$this->db->prepare('SELECT * FROM defective_stock WHERE id=?'); $s->execute([$id]); return $s->fetch()?:null; }
    public function findForView(int $id): ?array { $s=$this->db->prepare(self::BASE_SELECT.' WHERE ds.id=?'); $s->execute([$id]); return $s->fetch()?:null; }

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

    public function activeProducts(): array { return $this->db->query("SELECT id,name,sku FROM products WHERE status='active' ORDER BY name")->fetchAll(); }
    public function users(): array { return $this->db->query("SELECT id,name FROM users ORDER BY name")->fetchAll(); }
    public function capas(): array { return $this->db->query("SELECT id,capa_number,title FROM capas ORDER BY id DESC LIMIT 100")->fetchAll(); }
    public function deviations(): array { return $this->db->query("SELECT id,deviation_number,title FROM deviations ORDER BY id DESC LIMIT 100")->fetchAll(); }
    public function allBatches(): array { return $this->db->query("SELECT sb.*,p.name AS product_name,p.sku,s.company_name AS supplier_name FROM stock_batches sb LEFT JOIN products p ON p.id=sb.product_id LEFT JOIN suppliers s ON s.id=sb.supplier_id ORDER BY p.name,sb.expiry_date")->fetchAll(); }
    public function batchesForProduct(int $productId): array { $s=$this->db->prepare("SELECT sb.*,p.name AS product_name,p.sku,s.company_name AS supplier_name FROM stock_batches sb LEFT JOIN products p ON p.id=sb.product_id LEFT JOIN suppliers s ON s.id=sb.supplier_id WHERE sb.product_id=? ORDER BY sb.expiry_date"); $s->execute([$productId]); return $s->fetchAll(); }
    public function batchTrace(int $batchId): array { $s=$this->db->prepare("SELECT sb.*,p.name AS product_name,p.sku,s.company_name AS supplier_name FROM stock_batches sb LEFT JOIN products p ON p.id=sb.product_id LEFT JOIN suppliers s ON s.id=sb.supplier_id WHERE sb.id=?"); $s->execute([$batchId]); return $s->fetch()?:[]; }

    public function create(array $d,int $createdBy): int
    {
        $d = $this->applySiteId($d);
        $batch=$this->batchTrace((int)$d['batch_id']); if(!$batch) throw new \RuntimeException('Selected batch not found.'); $num=$this->nextNumber();
        $this->db->beginTransaction();
        try{
            $stmt=$this->db->prepare("INSERT INTO defective_stock (defect_number,product_id,batch_id,batch_number,supplier_id,reported_date,damage_description,photos_file,quarantine_decision,qa_review_by,qa_review_date,qa_decision,disposal_required,disposal_date,disposal_method,disposal_reference,deviation_id,capa_id,status,created_by,site_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$num,$batch['product_id'],$batch['id'],$batch['batch_number'],$batch['supplier_id']?:null,$d['reported_date'],$d['damage_description'],$d['photos_file']?:null,$d['quarantine_decision'],$d['qa_review_by']?:null,$d['qa_review_date']?:null,$d['qa_decision']?:null,!empty($d['disposal_required'])?1:0,$d['disposal_date']?:null,$d['disposal_method']?:null,$d['disposal_reference']?:null,$d['deviation_id']?:null,$d['capa_id']?:null,$d['status'],$createdBy,$d['site_id']]);
            $id=(int)$this->db->lastInsertId();
            if(in_array($d['quarantine_decision'],['immediate_quarantine','maintain_quarantine','dispose','return_to_supplier'],true)) $this->quarantineBatch((int)$batch['id'],$num,$d['damage_description'],$createdBy);
            if($d['quarantine_decision']==='dispose' || !empty($d['disposal_required'])) $this->markWriteOff((int)$batch['id'],$num,$d['disposal_method']?:'Disposal pending',$createdBy);
            $this->db->commit(); return $id;
        }catch(\Throwable $e){$this->db->rollBack(); throw $e;}
    }
    public function update(int $id,array $d,int $updatedBy): void
    {
        $d = $this->applySiteId($d);
        $old=$this->find($id); if(!$old) throw new \RuntimeException('Defect not found.'); $batch=$this->batchTrace((int)$d['batch_id']); if(!$batch) throw new \RuntimeException('Selected batch not found.');
        $stmt=$this->db->prepare("UPDATE defective_stock SET product_id=?,batch_id=?,batch_number=?,supplier_id=?,reported_date=?,damage_description=?,photos_file=?,quarantine_decision=?,qa_review_by=?,qa_review_date=?,qa_decision=?,disposal_required=?,disposal_date=?,disposal_method=?,disposal_reference=?,deviation_id=?,capa_id=?,status=?,site_id=? WHERE id=?");
        $stmt->execute([$batch['product_id'],$batch['id'],$batch['batch_number'],$batch['supplier_id']?:null,$d['reported_date'],$d['damage_description'],$d['photos_file']?:null,$d['quarantine_decision'],$d['qa_review_by']?:null,$d['qa_review_date']?:null,$d['qa_decision']?:null,!empty($d['disposal_required'])?1:0,$d['disposal_date']?:null,$d['disposal_method']?:null,$d['disposal_reference']?:null,$d['deviation_id']?:null,$d['capa_id']?:null,$d['status'],$d['site_id'],$id]);
        if(in_array($d['quarantine_decision'],['immediate_quarantine','maintain_quarantine','dispose','return_to_supplier'],true)) $this->quarantineBatch((int)$batch['id'],$old['defect_number'],$d['damage_description'],$updatedBy);
    }
    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for Defective Stock. Use Void.');
    }

    public function allowedNextStatuses(string $from, ?array $row = null): array
    {
        $next = self::TRANSITIONS[$from] ?? [];
        if ($from === 'qa_review' && $row) {
            $decision = (string)($row['quarantine_decision'] ?? '');
            if (in_array($decision, ['dispose', 'return_to_supplier'], true) || !empty($row['disposal_required'])) {
                $next = array_values(array_filter($next, static fn ($s) => $s !== 'released'));
            }
            if ($decision === 'release_after_review') {
                $next = array_values(array_filter($next, static fn ($s) => $s !== 'awaiting_disposal'));
            }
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
            return ['ok' => false, 'message' => 'Defect not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$rec['status'];
        if (in_array($from, ['closed', 'void'], true)) {
            return ['ok' => false, 'message' => "Defect is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextStatuses($from, $rec);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        if (in_array($to, ['disposed', 'released', 'closed'], true)) {
            $qa = trim((string)($extra['qa_decision'] ?? $rec['qa_decision'] ?? ''));
            if ($qa === '' && $to !== 'disposed') {
                return ['ok' => false, 'message' => 'QA decision is required before ' . $to . '.', 'from' => $from, 'to' => $to];
            }
        }
        if ($to === 'disposed') {
            $method = trim((string)($extra['disposal_method'] ?? $rec['disposal_method'] ?? ''));
            if ($method === '') {
                return ['ok' => false, 'message' => 'Disposal method is required before marking disposed.', 'from' => $from, 'to' => $to];
            }
        }
        if ($to === 'closed' && $from === 'capa_required' && !empty($rec['capa_id'])) {
            try {
                $st = $this->db->prepare('SELECT status FROM capas WHERE id=?');
                $st->execute([(int)$rec['capa_id']]);
                $capaStatus = (string)$st->fetchColumn();
                if ($capaStatus && !in_array($capaStatus, ['closed', 'completed', 'void'], true)) {
                    return ['ok' => false, 'message' => 'Linked CAPA must be completed/closed before closing this defect.', 'from' => $from, 'to' => $to];
                }
            } catch (\Throwable $e) {
            }
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($to === 'closed' || $to === 'released') {
            $sets[] = 'qa_decision=?';
            $params[] = trim((string)($extra['qa_decision'] ?? $rec['qa_decision'] ?? ''));
        }
        if ($to === 'disposed') {
            $sets[] = 'disposal_method=?';
            $params[] = trim((string)($extra['disposal_method'] ?? $rec['disposal_method'] ?? ''));
            if (!empty($extra['disposal_reference']) || !empty($rec['disposal_reference'])) {
                $sets[] = 'disposal_reference=?';
                $params[] = trim((string)($extra['disposal_reference'] ?? $rec['disposal_reference'] ?? ''));
            }
            if (!empty($extra['disposal_date']) || !empty($rec['disposal_date'])) {
                $sets[] = 'disposal_date=?';
                $params[] = trim((string)($extra['disposal_date'] ?? $rec['disposal_date'] ?? date('Y-m-d')));
            }
            $sets[] = 'disposal_required=1';
        }
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'defective_stock' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE defective_stock SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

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
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM defective_stock WHERE {$extra} AND {$scope['sql']}");
            $stmt->execute($scope['params']);
            return (int)$stmt->fetchColumn();
        };
        return [
            'open' => $run("status NOT IN ('closed','void','disposed','released')"),
            'quarantined' => $run("status='quarantined'"),
            'awaiting_disposal' => $run("status='awaiting_disposal'"),
            'disposed' => $run("status='disposed'"),
        ];
    }
    private function nextNumber(): string { $year=date('Y'); $s=$this->db->prepare('SELECT defect_number FROM defective_stock WHERE defect_number LIKE ? ORDER BY id DESC LIMIT 1'); $s->execute(["DEF-{$year}-%"]); $last=$s->fetchColumn(); $next=($last&&preg_match('/DEF-\d{4}-(\d+)/',$last,$m))?((int)$m[1]+1):((int)$this->db->query('SELECT COUNT(*) FROM defective_stock')->fetchColumn()+1); return sprintf('DEF-%s-%04d',$year,$next); }
    private function quarantineBatch(int $batchId, string $num, string $reason, int $userId): void
    {
        $sb = new StockBatch();
        $sb->recordMovement(
            $batchId,
            'quarantine',
            0.0,
            $num,
            "Batch quarantined by Defective Stock workflow: {$reason}",
            $userId,
            'quarantined',
            null,
            [
                'require_site_access' => false,
                'allow_restricted_status' => true,
                'idempotency_key' => 'defective-quarantine-' . $num . '-batch-' . $batchId,
            ]
        );
        $this->db->prepare('UPDATE stock_batches SET status_reason=? WHERE id=?')
            ->execute(["Defective stock {$num}: {$reason}", $batchId]);
    }

    private function markWriteOff(int $batchId, string $num, string $reason, int $userId): void
    {
        $sb = new StockBatch();
        $sb->recordMovement(
            $batchId,
            'write_off',
            0.0,
            $num,
            "Disposal/write-off decision recorded: {$reason}",
            $userId,
            'damaged',
            null,
            [
                'require_site_access' => false,
                'allow_restricted_status' => true,
                'idempotency_key' => 'defective-writeoff-' . $num . '-batch-' . $batchId,
            ]
        );
        $this->db->prepare('UPDATE stock_batches SET status_reason=? WHERE id=?')
            ->execute(["Defective stock disposal {$num}: {$reason}", $batchId]);
    }
}
