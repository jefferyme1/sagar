<?php
namespace App\Models;

use App\Core\Model;

/**
 * Deviation - GDP Deviations: anything that went wrong
 * Spec: 07-gdp-compliance.md §7.4
 * Links to: Temperature, Dispatch, SOP, CAPA, Product, Batch
 */
class Deviation extends Model
{
    public const TYPES = [
        'temperature_excursion' => 'Temperature Excursion',
        'dispatch_error'        => 'Dispatch Error',
        'documentation'         => 'Documentation Error',
        'product_quality'       => 'Product Quality',
        'equipment'             => 'Equipment Failure',
        'premises'              => 'Premises Issue',
        'supplier'              => 'Supplier Issue',
        'customer_complaint'    => 'Customer Complaint',
        'other'                 => 'Other',
    ];

    public const SEVERITIES = [
        'minor'    => 'Minor',
        'major'    => 'Major',
        'critical' => 'Critical',
    ];

    public const STATUSES = [
        'open'               => 'Open',
        'under_investigation'=> 'Under Investigation',
        'pending_capa'       => 'Pending CAPA',
        'closed'             => 'Closed',
        'void'               => 'Void',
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
            $where[] = "(d.deviation_number LIKE ? OR d.title LIKE ? OR d.description LIKE ? OR p.name LIKE ? OR sb.batch_number LIKE ?)";
            $params = array_merge($params, [$like, $like, $like, $like, $like]);
        }
        if (!empty($filters['type']) && isset(self::TYPES[$filters['type']])) {
            $where[] = "d.deviation_type = ?";
            $params[] = $filters['type'];
        }
        if (!empty($filters['severity']) && isset(self::SEVERITIES[$filters['severity']])) {
            $where[] = "d.severity = ?";
            $params[] = $filters['severity'];
        }
        if (!empty($filters['status']) && isset(self::STATUSES[$filters['status']])) {
            $where[] = "d.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = "d.deviation_date >= ?";
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = "d.deviation_date <= ?";
            $params[] = $filters['date_to'];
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

    private const BASE_SELECT = "SELECT d.*, p.name AS product_name, p.sku, sb.batch_number, sb.expiry_date, disp.dispatch_number, u1.name AS reported_by_name, u2.name AS assigned_to_name, u3.name AS created_by_name, sp.site_name
         FROM deviations d
         LEFT JOIN products p ON p.id = d.product_id
         LEFT JOIN stock_batches sb ON sb.id = d.batch_id
         LEFT JOIN dispatches disp ON disp.id = d.dispatch_id
         LEFT JOIN users u1 ON u1.id = d.reported_by
         LEFT JOIN users u2 ON u2.id = d.assigned_to
         LEFT JOIN users u3 ON u3.id = d.created_by
         LEFT JOIN site_profiles sp ON sp.id = d.site_id";

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);

        $cnt = $this->db->prepare("SELECT COUNT(*) FROM deviations d LEFT JOIN products p ON p.id = d.product_id LEFT JOIN stock_batches sb ON sb.id = d.batch_id {$wsql}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY d.deviation_date DESC, d.id DESC LIMIT {$perPage} OFFSET {$offset}");
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function exportRows(array $filters): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY d.deviation_date DESC");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM deviations WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT d.*, p.name AS product_name, p.sku, p.category,
                    sb.batch_number, sb.expiry_date, sb.quantity_available, sb.status AS batch_status, bsp.site_name AS site, sb.storage_location,
                    disp.dispatch_number, disp.customer_id, c.customer_name,
                    u1.name AS reported_by_name, u2.name AS assigned_to_name, u3.name AS created_by_name,
                    sp.site_name, sp.site_code
             FROM deviations d
             LEFT JOIN products p ON p.id = d.product_id
             LEFT JOIN stock_batches sb ON sb.id = d.batch_id
             LEFT JOIN site_profiles bsp ON bsp.id = sb.site_id
             LEFT JOIN dispatches disp ON disp.id = d.dispatch_id
             LEFT JOIN customers c ON c.id = disp.customer_id
             LEFT JOIN users u1 ON u1.id = d.reported_by
             LEFT JOIN users u2 ON u2.id = d.assigned_to
             LEFT JOIN users u3 ON u3.id = d.created_by
             LEFT JOIN site_profiles sp ON sp.id = d.site_id
             WHERE d.id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function activeProducts(): array
    {
        return $this->db->query("SELECT id, name, sku FROM products WHERE status = 'active' ORDER BY name")->fetchAll();
    }

    public function availableBatches(): array
    {
        return $this->db->query("SELECT id, batch_number, expiry_date, product_id FROM stock_batches WHERE status IN ('available','quarantined') ORDER BY expiry_date ASC LIMIT 200")->fetchAll();
    }

    public function recentDispatches(): array
    {
        return $this->db->query("SELECT id, dispatch_number, customer_id FROM dispatches ORDER BY dispatch_date DESC LIMIT 100")->fetchAll();
    }

    public function create(array $d, int $createdBy): int
    {
        $number = $this->nextDeviationNumber();

        $stmt = $this->db->prepare(
            "INSERT INTO deviations
                (deviation_number, title, description, deviation_date, reported_by, assigned_to, site_id, deviation_type, severity, immediate_action, root_cause, impact_assessment, product_id, batch_id, dispatch_id, status, closure_date, closure_notes, created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        $stmt->execute([
            $number,
            $d['title'],
            $d['description'],
            $d['deviation_date'],
            $d['reported_by'] ?: null,
            $d['assigned_to'] ?: null,
            !empty($d['site_id']) ? (int)$d['site_id'] : null,
            $d['deviation_type'],
            $d['severity'],
            $d['immediate_action'] ?: null,
            $d['root_cause'] ?: null,
            $d['impact_assessment'] ?: null,
            $d['product_id'] ?: null,
            $d['batch_id'] ?: null,
            $d['dispatch_id'] ?: null,
            $d['status'],
            $d['closure_date'] ?: null,
            $d['closure_notes'] ?: null,
            $createdBy,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $stmt = $this->db->prepare(
            "UPDATE deviations SET
                title=?, description=?, deviation_date=?, reported_by=?, assigned_to=?, site_id=?, deviation_type=?, severity=?, immediate_action=?, root_cause=?, impact_assessment=?, product_id=?, batch_id=?, dispatch_id=?, status=?, closure_date=?, closure_notes=?
             WHERE id=?"
        );
        $stmt->execute([
            $d['title'],
            $d['description'],
            $d['deviation_date'],
            $d['reported_by'] ?: null,
            $d['assigned_to'] ?: null,
            !empty($d['site_id']) ? (int)$d['site_id'] : null,
            $d['deviation_type'],
            $d['severity'],
            $d['immediate_action'] ?: null,
            $d['root_cause'] ?: null,
            $d['impact_assessment'] ?: null,
            $d['product_id'] ?: null,
            $d['batch_id'] ?: null,
            $d['dispatch_id'] ?: null,
            $d['status'],
            $d['closure_date'] ?: null,
            $d['closure_notes'] ?: null,
            $id,
        ]);
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for GDP deviations. Use SoftLifecycle::void() with a mandatory reason.');
    }

    /** @return list<string> */
    public function allowedNextStatuses(string $from, ?array $row = null): array
    {
        $next = self::TRANSITIONS[$from] ?? [];
        // Major/critical cannot skip CAPA path by closing from under_investigation
        if ($from === 'under_investigation' && $row) {
            $sev = (string)($row['severity'] ?? 'minor');
            if (in_array($sev, ['major', 'critical'], true)) {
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
        $dev = $this->find($id);
        if (!$dev) {
            return ['ok' => false, 'message' => 'Deviation not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$dev['status'];
        if (in_array($from, ['closed', 'void'], true)) {
            return ['ok' => false, 'message' => "Deviation is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextStatuses($from, $dev);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        if ($to === 'pending_capa' || $to === 'closed') {
            if (trim((string)($dev['immediate_action'] ?? '')) === '') {
                return ['ok' => false, 'message' => 'Immediate action / containment is required before advancing.', 'from' => $from, 'to' => $to];
            }
        }
        if ($to === 'closed') {
            if (trim((string)($dev['root_cause'] ?? '')) === '' || trim((string)($dev['impact_assessment'] ?? '')) === '') {
                return ['ok' => false, 'message' => 'Root cause and impact assessment are required before closing.', 'from' => $from, 'to' => $to];
            }
            if ($from === 'pending_capa' && !empty($dev['capa_id'])) {
                try {
                    $st = $this->db->prepare("SELECT status FROM capas WHERE id=?");
                    $st->execute([(int)$dev['capa_id']]);
                    $capaStatus = (string)$st->fetchColumn();
                    if ($capaStatus && !in_array($capaStatus, ['closed', 'completed', 'void'], true)) {
                        return ['ok' => false, 'message' => 'Linked CAPA must be completed/closed before closing this deviation.', 'from' => $from, 'to' => $to];
                    }
                } catch (\Throwable $e) {
                }
            }
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($to === 'closed') {
            $sets[] = 'closure_date=?';
            $params[] = $extra['closure_date'] ?? ($dev['closure_date'] ?: date('Y-m-d'));
            if (!empty($extra['closure_notes'])) {
                $sets[] = 'closure_notes=?';
                $params[] = $extra['closure_notes'];
            }
        }
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'deviations' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE deviations SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    private function nextDeviationNumber(): string
    {
        $year = date('Y');
        $stmt = $this->db->prepare("SELECT deviation_number FROM deviations WHERE deviation_number LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute(["DEV-{$year}-%"]);
        $last = $stmt->fetchColumn();
        if ($last && preg_match('/DEV-\d{4}-(\d+)/', $last, $m)) {
            $next = (int)$m[1] + 1;
        } else {
            $cnt = (int)$this->db->query("SELECT COUNT(*) FROM deviations")->fetchColumn();
            $next = $cnt + 1;
        }
        return sprintf('DEV-%s-%04d', $year, $next);
    }

    public function sites(): array
    {
        try {
            return $this->db->query('SELECT id, site_name FROM site_profiles ORDER BY site_name')->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function kpis(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('site_id');
        $run = function (string $extra) use ($scope): int {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM deviations WHERE {$extra} AND {$scope['sql']}");
            $stmt->execute($scope['params']);
            return (int)$stmt->fetchColumn();
        };
        return [
            'total'               => $run('1=1'),
            'open'                => $run("status = 'open'"),
            'under_investigation' => $run("status = 'under_investigation'"),
            'pending_capa'        => $run("status = 'pending_capa'"),
            'critical'            => $run("severity = 'critical' AND status != 'closed' AND status != 'void'"),
        ];
    }
}
