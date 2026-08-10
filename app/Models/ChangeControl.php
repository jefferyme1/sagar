<?php
namespace App\Models;

use App\Core\Model;

/**
 * ChangeControl - GDP Change Control: planned changes such as new fridge or portal change
 * Spec: 07-gdp-compliance.md §7.6
 */
class ChangeControl extends Model
{
    public const TYPES = [
        'equipment' => 'Equipment',
        'premises' => 'Premises',
        'process' => 'Process',
        'document' => 'Document',
        'system' => 'System',
        'supplier' => 'Supplier',
        'other' => 'Other',
    ];

    public const RISK_RATINGS = [
        'low' => 'Low',
        'medium' => 'Medium',
        'high' => 'High',
        'critical' => 'Critical',
    ];

    public const APPROVAL_STATUSES = [
        'draft' => 'Draft',
        'pending_approval' => 'Pending Approval',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ];

    public const STATUSES = [
        'draft' => 'Draft',
        'pending_approval' => 'Pending Approval',
        'approved' => 'Approved',
        'in_progress' => 'In Progress',
        'completed' => 'Completed',
        'closed' => 'Closed',
        'void' => 'Void',
        'rejected' => 'Rejected',
    ];

    /** Forward path only. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'draft'            => ['pending_approval'],
        'pending_approval' => ['approved', 'rejected', 'draft'],
        'approved'         => ['in_progress'],
        'in_progress'      => ['completed'],
        'completed'        => ['closed'],
        'rejected'         => ['draft'],
    ];

    public const CREATE_STATUSES = [
        'draft'            => 'Draft',
        'pending_approval' => 'Pending Approval',
    ];

    /** Map workflow status → approval_status mirror. */
    public static function approvalStatusFor(string $status): string
    {
        return match ($status) {
            'pending_approval' => 'pending_approval',
            'approved', 'in_progress', 'completed', 'closed' => 'approved',
            'rejected' => 'rejected',
            default => 'draft',
        };
    }

    private function buildWhere(array $filters): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['q'])) {
            $like = "%{$filters['q']}%";
            $where[] = '(cc.change_number LIKE ? OR cc.title LIKE ? OR cc.description LIKE ?)';
            $params = array_merge($params, [$like, $like, $like]);
        }
        if (!empty($filters['type']) && isset(self::TYPES[$filters['type']])) {
            $where[] = 'cc.change_type = ?';
            $params[] = $filters['type'];
        }
        if (!empty($filters['risk_rating']) && isset(self::RISK_RATINGS[$filters['risk_rating']])) {
            $where[] = 'cc.risk_rating = ?';
            $params[] = $filters['risk_rating'];
        }
        if (!empty($filters['status']) && isset(self::STATUSES[$filters['status']])) {
            $where[] = 'cc.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['site_id'])) {
            $where[] = 'cc.site_id = ?';
            $params[] = (int)$filters['site_id'];
        }
        $scope = \App\Helpers\Auth::siteScopeSql('cc.site_id');
        $where[] = $scope['sql'];
        $params = array_merge($params, $scope['params']);
        return [$where, $params];
    }

    private const BASE_SELECT = "SELECT cc.*, u1.name AS requested_by_name, u2.name AS approved_by_name, u3.name AS created_by_name,
         ra.risk_number, ea.asset_tag, sp.site_name
         FROM change_controls cc
         LEFT JOIN users u1 ON u1.id = cc.requested_by
         LEFT JOIN users u2 ON u2.id = cc.approved_by
         LEFT JOIN users u3 ON u3.id = cc.created_by
         LEFT JOIN risk_assessments ra ON ra.id = cc.risk_assessment_id
         LEFT JOIN equipment_assets ea ON ea.id = cc.equipment_asset_id
         LEFT JOIN site_profiles sp ON sp.id = cc.site_id";

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);
        $cnt = $this->db->prepare("SELECT COUNT(*) FROM change_controls cc {$wsql}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();
        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY cc.created_at DESC LIMIT {$perPage} OFFSET {$offset}");
        $stmt->execute($params);
        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function exportRows(array $filters): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY cc.created_at DESC");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM change_controls WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT cc.*, u1.name AS requested_by_name, u2.name AS approved_by_name, u3.name AS created_by_name,
                    ra.risk_number, ra.title AS risk_title, s.sop_number, s.version AS sop_version, s.title AS sop_title,
                    ea.asset_tag, ea.asset_name, sp.site_name, sp.site_code
             FROM change_controls cc
             LEFT JOIN users u1 ON u1.id = cc.requested_by
             LEFT JOIN users u2 ON u2.id = cc.approved_by
             LEFT JOIN users u3 ON u3.id = cc.created_by
             LEFT JOIN risk_assessments ra ON ra.id = cc.risk_assessment_id
             LEFT JOIN sops s ON s.id = cc.primary_sop_id
             LEFT JOIN equipment_assets ea ON ea.id = cc.equipment_asset_id
             LEFT JOIN site_profiles sp ON sp.id = cc.site_id
             WHERE cc.id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function riskOptions(): array
    {
        try {
            return $this->db->query("SELECT id, risk_number, title FROM risk_assessments WHERE status NOT IN ('void','closed') ORDER BY id DESC LIMIT 100")->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function sopOptions(): array
    {
        try {
            return $this->db->query("SELECT id, sop_number, version, title FROM sops WHERE status IN ('effective','approved','draft') ORDER BY sop_number")->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function equipmentOptions(): array
    {
        try {
            return $this->db->query("SELECT id, asset_tag, asset_name FROM equipment_assets WHERE status NOT IN ('removed','sold') ORDER BY asset_tag LIMIT 200")->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function sites(): array
    {
        try {
            return $this->db->query('SELECT id, site_name FROM site_profiles ORDER BY site_name')->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function create(array $d, int $createdBy): int
    {
        $number = $this->nextChangeNumber();
        $stmt = $this->db->prepare(
            'INSERT INTO change_controls
                (change_number, title, description, change_type, risk_assessment, risk_assessment_id, risk_rating, sop_impact, primary_sop_id, training_impact, equipment_impact, equipment_asset_id, site_impact, site_id, requested_by, approved_by, approval_date, approval_status, completion_date, completion_evidence, status, created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $stmt->execute([
            $number, $d['title'], $d['description'], $d['change_type'],
            $d['risk_assessment'] ?? null, $d['risk_assessment_id'] ?: null, $d['risk_rating'],
            $d['sop_impact'] ?? null, $d['primary_sop_id'] ?: null,
            $d['training_impact'] ?? null, $d['equipment_impact'] ?? null, $d['equipment_asset_id'] ?: null,
            $d['site_impact'] ?? null, !empty($d['site_id']) ? (int)$d['site_id'] : null,
            $d['requested_by'] ?: null, $d['approved_by'] ?: null,
            $d['approval_date'] ?: null, $d['approval_status'], $d['completion_date'] ?: null,
            $d['completion_evidence'] ?? null, $d['status'], $createdBy,
        ]);
        $ccId = (int)$this->db->lastInsertId();
        if (!empty($d['risk_assessment_id'])) {
            try {
                $this->db->prepare('UPDATE risk_assessments SET change_control_id=? WHERE id=?')->execute([$ccId, (int)$d['risk_assessment_id']]);
            } catch (\Throwable $e) {
            }
        }
        return $ccId;
    }

    public function update(int $id, array $d): void
    {
        $stmt = $this->db->prepare(
            'UPDATE change_controls SET
                title=?, description=?, change_type=?, risk_assessment=?, risk_assessment_id=?, risk_rating=?, sop_impact=?, primary_sop_id=?, training_impact=?, equipment_impact=?, equipment_asset_id=?, site_impact=?, site_id=?, requested_by=?, approved_by=?, approval_date=?, approval_status=?, completion_date=?, completion_evidence=?, status=?
             WHERE id=?'
        );
        $stmt->execute([
            $d['title'], $d['description'], $d['change_type'],
            $d['risk_assessment'] ?? null, $d['risk_assessment_id'] ?: null, $d['risk_rating'],
            $d['sop_impact'] ?? null, $d['primary_sop_id'] ?: null,
            $d['training_impact'] ?? null, $d['equipment_impact'] ?? null, $d['equipment_asset_id'] ?: null,
            $d['site_impact'] ?? null, !empty($d['site_id']) ? (int)$d['site_id'] : null,
            $d['requested_by'] ?: null, $d['approved_by'] ?: null,
            $d['approval_date'] ?: null, $d['approval_status'], $d['completion_date'] ?: null,
            $d['completion_evidence'] ?? null, $d['status'], $id,
        ]);
        if (!empty($d['risk_assessment_id'])) {
            try {
                $this->db->prepare('UPDATE risk_assessments SET change_control_id=? WHERE id=?')->execute([$id, (int)$d['risk_assessment_id']]);
            } catch (\Throwable $e) {
            }
        }
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for Change Controls. Use Void.');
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

    /**
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $cc = $this->find($id);
        if (!$cc) {
            return ['ok' => false, 'message' => 'Change Control not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$cc['status'];
        if (in_array($from, ['closed', 'void'], true)) {
            return ['ok' => false, 'message' => "Change Control is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextStatuses($from);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        if (in_array($to, ['pending_approval', 'approved'], true)
            || in_array((string)($cc['risk_rating'] ?? ''), ['high', 'critical'], true)) {
            if (empty($cc['risk_assessment_id']) && in_array($to, ['pending_approval', 'approved'], true)) {
                return ['ok' => false, 'message' => 'Link a Risk Assessment before submitting for approval.', 'from' => $from, 'to' => $to];
            }
            if (in_array((string)($cc['risk_rating'] ?? ''), ['high', 'critical'], true) && empty($cc['risk_assessment_id'])) {
                return ['ok' => false, 'message' => 'High/critical risk requires a linked Risk Assessment.', 'from' => $from, 'to' => $to];
            }
        }
        if ($to === 'completed' && trim((string)($cc['completion_evidence'] ?? '')) === '') {
            return ['ok' => false, 'message' => 'Completion evidence is required before marking completed.', 'from' => $from, 'to' => $to];
        }

        $approvalStatus = self::approvalStatusFor($to);
        $sets = ['status=?', 'approval_status=?'];
        $params = [$to, $approvalStatus];

        if ($to === 'approved') {
            $sets[] = 'approved_by=?';
            $params[] = $extra['approved_by'] ?? ($cc['approved_by'] ?: ($by ?: null));
            $sets[] = 'approval_date=?';
            $params[] = $extra['approval_date'] ?? ($cc['approval_date'] ?: date('Y-m-d'));
        }
        if ($to === 'completed') {
            $sets[] = 'completion_date=?';
            $params[] = $extra['completion_date'] ?? ($cc['completion_date'] ?: date('Y-m-d'));
        }

        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'change_controls' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }

        $params[] = $id;
        $this->db->prepare('UPDATE change_controls SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    private function nextChangeNumber(): string
    {
        $year = date('Y');
        $stmt = $this->db->prepare('SELECT change_number FROM change_controls WHERE change_number LIKE ? ORDER BY id DESC LIMIT 1');
        $stmt->execute(["CC-{$year}-%"]);
        $last = $stmt->fetchColumn();
        if ($last && preg_match('/CC-\d{4}-(\d+)/', $last, $m)) {
            $next = (int)$m[1] + 1;
        } else {
            $next = (int)$this->db->query('SELECT COUNT(*) FROM change_controls')->fetchColumn() + 1;
        }
        return sprintf('CC-%s-%04d', $year, $next);
    }

    public function kpis(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('site_id');
        $run = function (string $extra) use ($scope): int {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM change_controls WHERE {$extra} AND {$scope['sql']}");
            $stmt->execute($scope['params']);
            return (int)$stmt->fetchColumn();
        };
        return [
            'total' => $run('1=1'),
            'draft' => $run("status = 'draft'"),
            'pending_approval' => $run("status = 'pending_approval'"),
            'approved' => $run("status = 'approved'"),
            'completed' => $run("status = 'completed'"),
        ];
    }
}
