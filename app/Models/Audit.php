<?php
namespace App\Models;

use App\Core\Model;

class Audit extends Model
{
    public const TYPES = [
        'internal' => 'Internal GDP Audit',
        'self_inspection' => 'Self Inspection',
        'supplier' => 'Supplier Audit',
        'customer' => 'Customer Audit',
        'mhra_preparation' => 'MHRA Inspection Preparation',
        'for_cause' => 'For Cause Audit',
        'mock_recall' => 'Mock Recall Audit',
        'other' => 'Other',
    ];

    public const RATINGS = [
        'satisfactory' => 'Satisfactory',
        'minor_findings' => 'Minor Findings',
        'major_findings' => 'Major Findings',
        'critical' => 'Critical',
        'not_rated' => 'Not Rated',
    ];

    public const STATUSES = [
        'planned' => 'Planned',
        'in_progress' => 'In Progress',
        'report_draft' => 'Report Draft',
        'capa_required' => 'CAPA Required',
        'closed' => 'Closed',
        'void' => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'planned'       => ['in_progress'],
        'in_progress'   => ['report_draft'],
        'report_draft'  => ['capa_required', 'closed'],
        'capa_required' => ['closed'],
    ];

    public const CREATE_STATUSES = [
        'planned'     => 'Planned',
        'in_progress' => 'In Progress',
    ];

    private const BASE_SELECT = "SELECT a.*, u.name AS auditor_user_name, c.capa_number, cr.name AS created_by_name, sp.site_name
             FROM audits a
             LEFT JOIN users u ON u.id = a.auditor_user_id
             LEFT JOIN capas c ON c.id = a.capa_id
             LEFT JOIN users cr ON cr.id = a.created_by
             LEFT JOIN site_profiles sp ON sp.id = a.site_id";

    private function buildWhere(array $filters): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['q'])) {
            $like = '%' . $filters['q'] . '%';
            $where[] = '(a.audit_number LIKE ? OR a.title LIKE ? OR a.auditor_name LIKE ? OR a.scope LIKE ? OR a.findings_summary LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }
        if (!empty($filters['type']) && isset(self::TYPES[$filters['type']])) {
            $where[] = 'a.audit_type=?';
            $params[] = $filters['type'];
        }
        if (!empty($filters['rating']) && isset(self::RATINGS[$filters['rating']])) {
            $where[] = 'a.overall_rating=?';
            $params[] = $filters['rating'];
        }
        if (!empty($filters['status']) && isset(self::STATUSES[$filters['status']])) {
            $where[] = 'a.status=?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['site_id'])) {
            $where[] = 'a.site_id=?';
            $params[] = (int)$filters['site_id'];
        }
        $scope = \App\Helpers\Auth::siteScopeSql('a.site_id');
        $where[] = $scope['sql'];
        $params = array_merge($params, $scope['params']);
        return [$where, $params];
    }

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$w, $p] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $w);
        $cnt = $this->db->prepare("SELECT COUNT(*) FROM audits a {$wsql}");
        $cnt->execute($p);
        $total = (int)$cnt->fetchColumn();
        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY a.audit_date DESC, a.id DESC LIMIT {$perPage} OFFSET {$offset}");
        $stmt->execute($p);
        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function exportRows(array $filters): array
    {
        [$w, $p] = $this->buildWhere($filters);
        $stmt = $this->db->prepare(self::BASE_SELECT . ' WHERE ' . implode(' AND ', $w) . ' ORDER BY a.audit_date DESC, a.id DESC');
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM audits WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $s = $this->db->prepare(self::BASE_SELECT . ' WHERE a.id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function users(): array
    {
        return $this->db->query('SELECT id, name FROM users ORDER BY name')->fetchAll();
    }

    public function sites(): array
    {
        try {
            return $this->db->query('SELECT id, site_name FROM site_profiles ORDER BY site_name')->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function capas(): array
    {
        return $this->db->query('SELECT id, capa_number, title FROM capas ORDER BY id DESC LIMIT 100')->fetchAll();
    }

    public function create(array $d, int $createdBy): int
    {
        $num = $this->nextNumber();
        $stmt = $this->db->prepare(
            'INSERT INTO audits
                (audit_number, audit_type, title, audit_date, auditor_name, auditor_user_id, site_id, scope, findings_summary, critical_findings, major_findings, minor_findings, overall_rating, capa_required, capa_id, next_audit_due, closure_notes, status, created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $stmt->execute([
            $num, $d['audit_type'], $d['title'], $d['audit_date'], $d['auditor_name'] ?: null, $d['auditor_user_id'] ?: null,
            !empty($d['site_id']) ? (int)$d['site_id'] : null, $d['scope'], $d['findings_summary'] ?: null,
            $d['critical_findings'] ?: null, $d['major_findings'] ?: null, $d['minor_findings'] ?: null,
            $d['overall_rating'], !empty($d['capa_required']) ? 1 : 0, $d['capa_id'] ?: null,
            $d['next_audit_due'] ?: null, $d['closure_notes'] ?: null, $d['status'], $createdBy,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $stmt = $this->db->prepare(
            'UPDATE audits SET
                audit_type=?, title=?, audit_date=?, auditor_name=?, auditor_user_id=?, site_id=?, scope=?, findings_summary=?,
                critical_findings=?, major_findings=?, minor_findings=?, overall_rating=?, capa_required=?, capa_id=?,
                next_audit_due=?, closure_notes=?, status=?
             WHERE id=?'
        );
        $stmt->execute([
            $d['audit_type'], $d['title'], $d['audit_date'], $d['auditor_name'] ?: null, $d['auditor_user_id'] ?: null,
            !empty($d['site_id']) ? (int)$d['site_id'] : null, $d['scope'], $d['findings_summary'] ?: null,
            $d['critical_findings'] ?: null, $d['major_findings'] ?: null, $d['minor_findings'] ?: null,
            $d['overall_rating'], !empty($d['capa_required']) ? 1 : 0, $d['capa_id'] ?: null,
            $d['next_audit_due'] ?: null, $d['closure_notes'] ?: null, $d['status'], $id,
        ]);
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for Audits. Use SoftLifecycle::void() with a mandatory reason.');
    }

    /** @return list<string> */
    public function allowedNextStatuses(string $from, ?array $row = null): array
    {
        $next = self::TRANSITIONS[$from] ?? [];
        if ($from === 'report_draft' && $row) {
            $needsCapa = !empty($row['capa_required'])
                || in_array((string)($row['overall_rating'] ?? ''), ['critical', 'major_findings'], true);
            if ($needsCapa) {
                $next = array_values(array_filter($next, static fn ($s) => $s !== 'closed'));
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
        $audit = $this->find($id);
        if (!$audit) {
            return ['ok' => false, 'message' => 'Audit not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$audit['status'];
        if (in_array($from, ['closed', 'void'], true)) {
            return ['ok' => false, 'message' => "Audit is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextStatuses($from, $audit);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        if ($to === 'report_draft' || $to === 'capa_required' || $to === 'closed') {
            if (trim((string)($audit['findings_summary'] ?? '')) === '') {
                return ['ok' => false, 'message' => 'Findings summary is required before advancing.', 'from' => $from, 'to' => $to];
            }
        }
        if ($to === 'closed') {
            $notes = trim((string)($extra['closure_notes'] ?? $audit['closure_notes'] ?? ''));
            if ($notes === '') {
                return ['ok' => false, 'message' => 'Closure notes are required before closing.', 'from' => $from, 'to' => $to];
            }
            if (!empty($audit['capa_required']) && !empty($audit['capa_id'])) {
                try {
                    $st = $this->db->prepare('SELECT status FROM capas WHERE id=?');
                    $st->execute([(int)$audit['capa_id']]);
                    $capaStatus = (string)$st->fetchColumn();
                    if ($capaStatus && !in_array($capaStatus, ['closed', 'completed', 'void'], true)) {
                        return ['ok' => false, 'message' => 'Linked CAPA must be completed/closed before closing this audit.', 'from' => $from, 'to' => $to];
                    }
                } catch (\Throwable $e) {
                    return ['ok' => false, 'message' => 'Unable to verify linked CAPA status before close: ' . $e->getMessage(), 'from' => $from, 'to' => $to];
                }
            } elseif (!empty($audit['capa_required']) && empty($audit['capa_id'])) {
                return ['ok' => false, 'message' => 'Link a completed CAPA before closing when CAPA is required.', 'from' => $from, 'to' => $to];
            }
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($to === 'closed') {
            $sets[] = 'closure_notes=?';
            $params[] = trim((string)($extra['closure_notes'] ?? $audit['closure_notes'] ?? ''));
        }
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'audits' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) { error_log("[catch] " . $e->getMessage()); }
        $params[] = $id;
        $this->db->prepare('UPDATE audits SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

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
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM audits WHERE {$extra} AND {$scope['sql']}");
            $stmt->execute($scope['params']);
            return (int)$stmt->fetchColumn();
        };
        return [
            'open' => $run("status NOT IN ('closed','void')"),
            'critical' => $run("overall_rating='critical' AND status NOT IN ('closed','void')"),
            'capa_required' => $run("capa_required=1 AND status NOT IN ('closed','void')"),
            'due_soon' => $run("next_audit_due IS NOT NULL AND next_audit_due <= DATE_ADD(CURDATE(), INTERVAL 60 DAY) AND status='closed'"),
        ];
    }

    private function nextNumber(): string
    {
        $year = date('Y');
        $s = $this->db->prepare('SELECT audit_number FROM audits WHERE audit_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["AUD-{$year}-%"]);
        $last = $s->fetchColumn();
        $next = ($last && preg_match('/AUD-\d{4}-(\d+)/', $last, $m))
            ? ((int)$m[1] + 1)
            : ((int)$this->db->query('SELECT COUNT(*) FROM audits')->fetchColumn() + 1);
        return sprintf('AUD-%s-%04d', $year, $next);
    }
}
