<?php
namespace App\Models;

use App\Core\Model;

class Complaint extends Model
{
    public const SOURCES = [
        'customer' => 'Customer',
        'supplier' => 'Supplier',
        'internal' => 'Internal',
        'regulatory' => 'Regulatory',
        'other' => 'Other',
    ];

    public const STATUSES = [
        'open' => 'Open',
        'under_investigation' => 'Under Investigation',
        'pending_capa' => 'Pending CAPA',
        'closed' => 'Closed',
        'void' => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'open'                => ['under_investigation'],
        'under_investigation' => ['pending_capa', 'closed'],
        'pending_capa'        => ['closed'],
    ];

    public const CREATE_STATUSES = [
        'open'                => 'Open',
        'under_investigation' => 'Under Investigation',
    ];

    private function buildWhere(array $filters): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['q'])) {
            $like = "%{$filters['q']}%";
            $where[] = "(c.complaint_number LIKE ? OR c.title LIKE ? OR c.description LIKE ? OR p.name LIKE ? OR sb.batch_number LIKE ?)";
            $params = array_merge($params, [$like, $like, $like, $like, $like]);
        }
        if (!empty($filters['source']) && isset(self::SOURCES[$filters['source']])) {
            $where[] = "c.source = ?";
            $params[] = $filters['source'];
        }
        if (!empty($filters['status']) && isset(self::STATUSES[$filters['status']])) {
            $where[] = "c.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['site_id'])) {
            $where[] = 'c.site_id = ?';
            $params[] = (int)$filters['site_id'];
        }
        $scope = \App\Helpers\Auth::siteScopeSql('c.site_id');
        $where[] = $scope['sql'];
        $params = array_merge($params, $scope['params']);
        return [$where, $params];
    }

    private const BASE_SELECT = "SELECT c.*, p.name AS product_name, sb.batch_number, cust.customer_name, sup.company_name AS supplier_name, u1.name AS assigned_to_name, u2.name AS created_by_name, sp.site_name
         FROM complaints c
         LEFT JOIN products p ON p.id = c.product_id
         LEFT JOIN stock_batches sb ON sb.id = c.batch_id
         LEFT JOIN customers cust ON cust.id = c.customer_id
         LEFT JOIN suppliers sup ON sup.id = c.supplier_id
         LEFT JOIN users u1 ON u1.id = c.assigned_to
         LEFT JOIN users u2 ON u2.id = c.created_by
         LEFT JOIN site_profiles sp ON sp.id = c.site_id";

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);
        $cnt = $this->db->prepare("SELECT COUNT(*) FROM complaints c LEFT JOIN products p ON p.id = c.product_id LEFT JOIN stock_batches sb ON sb.id = c.batch_id {$wsql}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();
        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY c.received_date DESC LIMIT {$perPage} OFFSET {$offset}");
        $stmt->execute($params);
        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function exportRows(array $filters): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY c.received_date DESC");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare("SELECT * FROM complaints WHERE id = ?");
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $s = $this->db->prepare(
            "SELECT c.*, p.name AS product_name, p.sku, sb.batch_number, sb.expiry_date, cust.customer_name, sup.company_name AS supplier_name,
                    u1.name AS assigned_to_name, u2.name AS created_by_name, cap.capa_number, sp.site_name, sp.site_code
             FROM complaints c
             LEFT JOIN products p ON p.id = c.product_id
             LEFT JOIN stock_batches sb ON sb.id = c.batch_id
             LEFT JOIN customers cust ON cust.id = c.customer_id
             LEFT JOIN suppliers sup ON sup.id = c.supplier_id
             LEFT JOIN users u1 ON u1.id = c.assigned_to
             LEFT JOIN users u2 ON u2.id = c.created_by
             LEFT JOIN capas cap ON cap.id = c.capa_id
             LEFT JOIN site_profiles sp ON sp.id = c.site_id
             WHERE c.id = ?"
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
        $number = $this->nextComplaintNumber();
        $stmt = $this->db->prepare(
            "INSERT INTO complaints
                (complaint_number, source, customer_id, supplier_id, product_id, batch_id, title, description, received_date, investigation, root_cause, outcome, capa_id, status, priority, assigned_to, site_id, closure_date, created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        $stmt->execute([
            $number, $d['source'], $d['customer_id'] ?: null, $d['supplier_id'] ?: null, $d['product_id'] ?: null, $d['batch_id'] ?: null,
            $d['title'], $d['description'], $d['received_date'], $d['investigation'] ?? null, $d['root_cause'] ?? null, $d['outcome'] ?? null,
            $d['capa_id'] ?: null, $d['status'], $d['priority'], $d['assigned_to'] ?: null,
            !empty($d['site_id']) ? (int)$d['site_id'] : null, $d['closure_date'] ?: null, $createdBy,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $stmt = $this->db->prepare(
            "UPDATE complaints SET
                source=?, customer_id=?, supplier_id=?, product_id=?, batch_id=?, title=?, description=?, received_date=?,
                investigation=?, root_cause=?, outcome=?, capa_id=?, status=?, priority=?, assigned_to=?, site_id=?, closure_date=?
             WHERE id=?"
        );
        $stmt->execute([
            $d['source'], $d['customer_id'] ?: null, $d['supplier_id'] ?: null, $d['product_id'] ?: null, $d['batch_id'] ?: null,
            $d['title'], $d['description'], $d['received_date'], $d['investigation'] ?? null, $d['root_cause'] ?? null, $d['outcome'] ?? null,
            $d['capa_id'] ?: null, $d['status'], $d['priority'], $d['assigned_to'] ?: null,
            !empty($d['site_id']) ? (int)$d['site_id'] : null, $d['closure_date'] ?: null, $id,
        ]);
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for Complaints. Use Void.');
    }

    public function allowedNextStatuses(string $from, ?array $row = null): array
    {
        $next = self::TRANSITIONS[$from] ?? [];
        // High/critical cannot skip CAPA path by closing from under_investigation
        if ($from === 'under_investigation' && $row) {
            $pri = (string)($row['priority'] ?? 'medium');
            if (in_array($pri, ['high', 'critical'], true)) {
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
        $comp = $this->find($id);
        if (!$comp) {
            return ['ok' => false, 'message' => 'Complaint not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$comp['status'];
        if (in_array($from, ['closed', 'void'], true)) {
            return ['ok' => false, 'message' => "Complaint is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextStatuses($from, $comp);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        if ($to === 'pending_capa' || $to === 'closed') {
            if (trim((string)($comp['investigation'] ?? '')) === '') {
                return ['ok' => false, 'message' => 'Investigation notes are required before advancing.', 'from' => $from, 'to' => $to];
            }
        }
        if ($to === 'closed') {
            if (trim((string)($comp['root_cause'] ?? '')) === '' || trim((string)($comp['outcome'] ?? '')) === '') {
                return ['ok' => false, 'message' => 'Root cause and outcome are required before closing.', 'from' => $from, 'to' => $to];
            }
            if ($from === 'pending_capa' && !empty($comp['capa_id'])) {
                try {
                    $st = $this->db->prepare('SELECT status FROM capas WHERE id=?');
                    $st->execute([(int)$comp['capa_id']]);
                    $capaStatus = (string)$st->fetchColumn();
                    if ($capaStatus && !in_array($capaStatus, ['closed', 'completed', 'void'], true)) {
                        return ['ok' => false, 'message' => 'Linked CAPA must be completed/closed before closing this complaint.', 'from' => $from, 'to' => $to];
                    }
                } catch (\Throwable $e) {
                }
            }
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($to === 'closed') {
            $sets[] = 'closure_date=?';
            $params[] = $extra['closure_date'] ?? ($comp['closure_date'] ?: date('Y-m-d'));
        }
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'complaints' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE complaints SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    private function nextComplaintNumber(): string
    {
        $year = date('Y');
        $stmt = $this->db->prepare("SELECT complaint_number FROM complaints WHERE complaint_number LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute(["COMP-{$year}-%"]);
        $last = $stmt->fetchColumn();
        if ($last && preg_match('/COMP-\d{4}-(\d+)/', $last, $m)) {
            $next = (int)$m[1] + 1;
        } else {
            $next = (int)$this->db->query("SELECT COUNT(*) FROM complaints")->fetchColumn() + 1;
        }
        return sprintf('COMP-%s-%04d', $year, $next);
    }

    public function kpis(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('site_id');
        $run = function (string $extra) use ($scope): int {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM complaints WHERE {$extra} AND {$scope['sql']}");
            $stmt->execute($scope['params']);
            return (int)$stmt->fetchColumn();
        };
        return [
            'total' => $run('1=1'),
            'open' => $run("status = 'open'"),
            'pending_capa' => $run("status = 'pending_capa'"),
            'closed' => $run("status = 'closed'"),
        ];
    }
}
