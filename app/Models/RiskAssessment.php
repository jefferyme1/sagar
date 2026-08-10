<?php
namespace App\Models;

use App\Core\Model;

class RiskAssessment extends Model
{
    public const AREAS = [
        'site' => 'Site',
        'process' => 'Process',
        'product' => 'Product',
        'customer' => 'Customer',
        'supplier' => 'Supplier',
        'equipment' => 'Equipment',
        'transport' => 'Transport',
        'other' => 'Other',
    ];

    public const RATINGS = [
        'low' => 'Low',
        'medium' => 'Medium',
        'high' => 'High',
        'critical' => 'Critical',
    ];

    public const STATUSES = [
        'draft' => 'Draft',
        'active' => 'Active',
        'under_review' => 'Under Review',
        'closed' => 'Closed',
        'void' => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'draft' => ['active', 'under_review'],
        'active' => ['under_review', 'closed'],
        'under_review' => ['active', 'closed'],
    ];

    public const CREATE_STATUSES = [
        'draft' => 'Draft',
        'active' => 'Active',
        'under_review' => 'Under Review',
    ];

    private function buildWhere(array $filters): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['q'])) {
            $like = "%{$filters['q']}%";
            $where[] = "(r.risk_number LIKE ? OR r.title LIKE ? OR r.risk_description LIKE ?)";
            $params = array_merge($params, [$like, $like, $like]);
        }
        if (!empty($filters['area']) && isset(self::AREAS[$filters['area']])) {
            $where[] = "r.risk_area = ?";
            $params[] = $filters['area'];
        }
        if (!empty($filters['rating']) && isset(self::RATINGS[$filters['rating']])) {
            $where[] = "r.risk_rating = ?";
            $params[] = $filters['rating'];
        }
        if (!empty($filters['status']) && isset(self::STATUSES[$filters['status']])) {
            $where[] = "r.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['site_id'])) {
            $where[] = 'r.site_id = ?';
            $params[] = (int)$filters['site_id'];
        }
        $scope = \App\Helpers\Auth::siteScopeSql('r.site_id');
        $where[] = $scope['sql'];
        $params = array_merge($params, $scope['params']);
        return [$where, $params];
    }

    private const BASE_SELECT = "SELECT r.*, u.name AS created_by_name, sp.site_name
         FROM risk_assessments r
         LEFT JOIN users u ON u.id = r.created_by
         LEFT JOIN site_profiles sp ON sp.id = r.site_id";

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);
        $cnt = $this->db->prepare("SELECT COUNT(*) FROM risk_assessments r {$wsql}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();
        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY r.review_date ASC, r.id DESC LIMIT {$perPage} OFFSET {$offset}");
        $stmt->execute($params);
        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function exportRows(array $filters): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY r.review_date ASC");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare("SELECT * FROM risk_assessments WHERE id = ?");
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $s = $this->db->prepare(
            "SELECT r.*, u.name AS created_by_name, sp.site_name, sp.site_code
             FROM risk_assessments r
             LEFT JOIN users u ON u.id = r.created_by
             LEFT JOIN site_profiles sp ON sp.id = r.site_id
             WHERE r.id = ?"
        );
        $s->execute([$id]);
        return $s->fetch() ?: null;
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
        $number = $this->nextRiskNumber();
        $stmt = $this->db->prepare(
            "INSERT INTO risk_assessments
                (risk_number, risk_area, title, risk_description, likelihood, impact, risk_rating, mitigation, owner, site_id, review_date, status, created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        $stmt->execute([
            $number, $d['risk_area'], $d['title'], $d['risk_description'], $d['likelihood'], $d['impact'], $d['risk_rating'],
            $d['mitigation'] ?? null, $d['owner'] ?? null, !empty($d['site_id']) ? (int)$d['site_id'] : null,
            $d['review_date'] ?: null, $d['status'], $createdBy,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $stmt = $this->db->prepare(
            "UPDATE risk_assessments SET
                risk_area=?, title=?, risk_description=?, likelihood=?, impact=?, risk_rating=?, mitigation=?, owner=?, site_id=?, review_date=?, status=?
             WHERE id=?"
        );
        $stmt->execute([
            $d['risk_area'], $d['title'], $d['risk_description'], $d['likelihood'], $d['impact'], $d['risk_rating'],
            $d['mitigation'] ?? null, $d['owner'] ?? null, !empty($d['site_id']) ? (int)$d['site_id'] : null,
            $d['review_date'] ?: null, $d['status'], $id,
        ]);
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for Risk Assessments. Use Void.');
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
    public function advanceStatus(int $id, string $to, int $by = 0): array
    {
        $risk = $this->find($id);
        if (!$risk) {
            return ['ok' => false, 'message' => 'Risk assessment not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$risk['status'];
        if (in_array($from, ['closed', 'void'], true)) {
            return ['ok' => false, 'message' => "Risk is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextStatuses($from), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }
        if ($to === 'closed' && trim((string)($risk['mitigation'] ?? '')) === '') {
            return ['ok' => false, 'message' => 'Mitigation is required before closing.', 'from' => $from, 'to' => $to];
        }
        if (in_array($to, ['active', 'under_review', 'closed'], true)
            && in_array((string)($risk['risk_rating'] ?? ''), ['high', 'critical'], true)
            && trim((string)($risk['mitigation'] ?? '')) === '') {
            return ['ok' => false, 'message' => 'High/critical risks require mitigation before leaving draft.', 'from' => $from, 'to' => $to];
        }

        $sets = ['status=?'];
        $params = [$to];
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'risk_assessments' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE risk_assessments SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    private function nextRiskNumber(): string
    {
        $year = date('Y');
        $stmt = $this->db->prepare("SELECT risk_number FROM risk_assessments WHERE risk_number LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute(["RISK-{$year}-%"]);
        $last = $stmt->fetchColumn();
        if ($last && preg_match('/RISK-\d{4}-(\d+)/', $last, $m)) {
            $next = (int)$m[1] + 1;
        } else {
            $next = (int)$this->db->query("SELECT COUNT(*) FROM risk_assessments")->fetchColumn() + 1;
        }
        return sprintf('RISK-%s-%04d', $year, $next);
    }

    public function kpis(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('site_id');
        $run = function (string $extra) use ($scope): int {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM risk_assessments WHERE {$extra} AND {$scope['sql']}");
            $stmt->execute($scope['params']);
            return (int)$stmt->fetchColumn();
        };
        return [
            'total' => $run('1=1'),
            'high' => $run("risk_rating = 'high' AND status != 'closed' AND status != 'void'"),
            'critical' => $run("risk_rating = 'critical' AND status != 'closed' AND status != 'void'"),
            'review_due' => $run("review_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) AND status != 'closed' AND status != 'void'"),
        ];
    }
}
