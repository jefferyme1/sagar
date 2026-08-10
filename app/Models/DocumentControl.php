<?php
namespace App\Models;

use App\Core\Model;

class DocumentControl extends Model
{
    public const TYPES = [
        'sop' => 'SOP',
        'policy' => 'Policy',
        'form' => 'Form',
        'template' => 'Template',
        'licence' => 'Licence',
        'certificate' => 'Certificate',
        'agreement' => 'Agreement',
        'mapping_report' => 'Mapping Report',
        'audit_report' => 'Audit Report',
        'inspection_letter' => 'Inspection Letter',
        'other' => 'Other',
    ];

    public const STATUSES = [
        'draft' => 'Draft',
        'under_review' => 'Under Review',
        'approved' => 'Approved',
        'effective' => 'Effective',
        'superseded' => 'Superseded',
        'void' => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'draft'        => ['under_review'],
        'under_review' => ['approved'],
        'approved'     => ['effective'],
        'effective'    => ['superseded'],
    ];

    public const CREATE_STATUSES = [
        'draft'        => 'Draft',
        'under_review' => 'Under Review',
    ];

    private function buildWhere(array $filters): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['q'])) {
            $like = "%{$filters['q']}%";
            $where[] = "(d.document_number LIKE ? OR d.title LIKE ?)";
            $params = array_merge($params, [$like, $like]);
        }
        if (!empty($filters['type']) && isset(self::TYPES[$filters['type']])) {
            $where[] = "d.document_type = ?";
            $params[] = $filters['type'];
        }
        if (!empty($filters['status']) && isset(self::STATUSES[$filters['status']])) {
            $where[] = "d.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['site_id'])) {
            $where[] = 'd.site_id = ?';
            $params[] = (int)$filters['site_id'];
        }
        $scope = \App\Helpers\Auth::siteScopeSql('d.site_id');
        $where[] = $scope['sql'];
        $params = array_merge($params, $scope['params']);
        return [$where, $params];
    }

    private const BASE_SELECT = "SELECT d.*, u.name AS created_by_name, sd.document_number AS superseded_by_number, sp.site_name FROM document_controls d LEFT JOIN users u ON u.id = d.created_by LEFT JOIN document_controls sd ON sd.id = d.superseded_by_id LEFT JOIN site_profiles sp ON sp.id = d.site_id";

    /** @return list<array{id:int,site_name:string}> */
    public function siteProfiles(): array
    {
        try {
            return $this->db->query("SELECT id, site_name FROM site_profiles WHERE status IN ('active','under_review') ORDER BY site_name")->fetchAll();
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

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);
        $cnt = $this->db->prepare("SELECT COUNT(*) FROM document_controls d {$wsql}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();
        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY d.effective_date DESC LIMIT {$perPage} OFFSET {$offset}");
        $stmt->execute($params);
        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function exportRows(array $filters): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY d.effective_date DESC");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array { $s = $this->db->prepare("SELECT * FROM document_controls WHERE id = ?"); $s->execute([$id]); return $s->fetch() ?: null; }
    public function findForView(int $id): ?array { $s = $this->db->prepare(self::BASE_SELECT . " WHERE d.id = ?"); $s->execute([$id]); return $s->fetch() ?: null; }
    public function allDocsForSupersede(int $excludeId=0): array { if($excludeId){$s=$this->db->prepare("SELECT id, document_number, title, version FROM document_controls WHERE id != ? ORDER BY document_number");$s->execute([$excludeId]);}else{$s=$this->db->query("SELECT id, document_number, title, version FROM document_controls ORDER BY document_number");} return $s->fetchAll(); }

    public function create(array $d, int $createdBy): int
    {
        $number = $this->nextDocNumber();
        $d = $this->applySiteId($d);
        $stmt = $this->db->prepare("INSERT INTO document_controls (document_number, document_type, title, version, effective_date, review_date, owner, approval_status, file_path, superseded_by_id, change_history, status, created_by, site_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$number, $d['document_type'], $d['title'], $d['version'], $d['effective_date']?:null, $d['review_date']?:null, $d['owner']?:null, $d['approval_status'], $d['file_path']?:null, $d['superseded_by_id']?:null, $d['change_history']?:null, $d['status'], $createdBy, $d['site_id']]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $d = $this->applySiteId($d);
        $stmt = $this->db->prepare("UPDATE document_controls SET document_type=?, title=?, version=?, effective_date=?, review_date=?, owner=?, approval_status=?, file_path=?, superseded_by_id=?, change_history=?, status=?, site_id=? WHERE id=?");
        $stmt->execute([$d['document_type'], $d['title'], $d['version'], $d['effective_date']?:null, $d['review_date']?:null, $d['owner']?:null, $d['approval_status'], $d['file_path']?:null, $d['superseded_by_id']?:null, $d['change_history']?:null, $d['status'], $d['site_id'], $id]);
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for Document Control. Use SoftLifecycle::void() with a mandatory reason.');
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
        $doc = $this->find($id);
        if (!$doc) {
            return ['ok' => false, 'message' => 'Document not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$doc['status'];
        if (in_array($from, ['superseded', 'void'], true)) {
            return ['ok' => false, 'message' => "Document is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextStatuses($from, $doc);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        if (in_array($to, ['approved', 'effective'], true) && trim((string)($doc['title'] ?? '')) === '') {
            return ['ok' => false, 'message' => 'Title is required before approval/effective.', 'from' => $from, 'to' => $to];
        }
        if ($to === 'effective' && empty($doc['effective_date']) && empty($extra['effective_date'])) {
            // allow advance; stamp today below
        }
        if ($to === 'superseded') {
            $sid = (int)($extra['superseded_by_id'] ?? $doc['superseded_by_id'] ?? 0);
            if ($sid <= 0) {
                return ['ok' => false, 'message' => 'Select the superseding document before marking superseded.', 'from' => $from, 'to' => $to];
            }
        }

        $sets = ['status=?', 'approval_status=?'];
        $params = [$to, $to];
        if ($to === 'effective') {
            $eff = trim((string)($extra['effective_date'] ?? $doc['effective_date'] ?? ''));
            if ($eff === '') {
                $eff = date('Y-m-d');
            }
            $sets[] = 'effective_date=?';
            $params[] = $eff;
        }
        if ($to === 'superseded') {
            $sets[] = 'superseded_by_id=?';
            $params[] = (int)($extra['superseded_by_id'] ?? $doc['superseded_by_id']);
        }
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'document_controls' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE document_controls SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    private function nextDocNumber(): string
    {
        $year = date('Y');
        $stmt = $this->db->prepare("SELECT document_number FROM document_controls WHERE document_number LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute(["DOC-{$year}-%"]);
        $last = $stmt->fetchColumn();
        if ($last && preg_match('/DOC-\d{4}-(\d+)/', $last, $m)) $next = (int)$m[1]+1; else $next = (int)$this->db->query("SELECT COUNT(*) FROM document_controls")->fetchColumn()+1;
        return sprintf('DOC-%s-%04d', $year, $next);
    }

    public function kpis(): array
    {
        return [
            'total' => (int)$this->db->query("SELECT COUNT(*) FROM document_controls")->fetchColumn(),
            'effective' => (int)$this->db->query("SELECT COUNT(*) FROM document_controls WHERE status = 'effective'")->fetchColumn(),
            'under_review' => (int)$this->db->query("SELECT COUNT(*) FROM document_controls WHERE status = 'under_review'")->fetchColumn(),
            'draft' => (int)$this->db->query("SELECT COUNT(*) FROM document_controls WHERE status = 'draft'")->fetchColumn(),
        ];
    }
}
