<?php
namespace App\Models;

use App\Core\Model;

/**
 * Temperature Mapping — controlled GDP premises record.
 * Remapping interval is risk/SOP-based (and after significant change).
 * Not a universal MHRA rule that every fridge must be remapped every six months.
 */
class TemperatureMapping extends Model
{
    public const RESULTS = [
        'pass' => 'Pass',
        'fail' => 'Fail',
        'conditional' => 'Conditional',
        'pending' => 'Pending',
    ];

    public const STATUS = [
        'draft' => 'Draft',
        'under_review' => 'Under Review',
        'approved' => 'Approved',
        'failed' => 'Failed',
        'superseded' => 'Superseded',
        'void' => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'draft'        => ['under_review'],
        'under_review' => ['approved', 'failed'],
        'approved'     => ['superseded'],
        'failed'       => ['superseded'],
    ];

    public const CREATE_STATUSES = [
        'draft'        => 'Draft',
        'under_review' => 'Under Review',
    ];

    private const BASE = "SELECT tm.*, e.asset_tag, e.asset_name, sp.site_name AS site, sp.site_name, sp.site_code, e.location,
                                  c.contractor_name, u.name approved_by_name, cu.name created_by_name
                           FROM temperature_mappings tm
                           LEFT JOIN equipment_assets e ON e.id = tm.asset_id
                           LEFT JOIN site_profiles sp ON sp.id = COALESCE(tm.site_id, e.site_id)
                           LEFT JOIN contractors c ON c.id = tm.contractor_id
                           LEFT JOIN users u ON u.id = tm.approved_by
                           LEFT JOIN users cu ON cu.id = tm.created_by";

    public function rows(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('COALESCE(tm.site_id, e.site_id)');
        $stmt = $this->db->prepare(self::BASE . ' WHERE ' . $scope['sql'] . ' ORDER BY tm.next_mapping_due ASC, tm.mapping_date DESC');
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
        // Inherit from asset when picker empty
        $assetId = (int)($d['asset_id'] ?? 0);
        if ($assetId) {
            try {
                $s = $this->db->prepare('SELECT site_id FROM equipment_assets WHERE id=? AND site_id IS NOT NULL');
                $s->execute([$assetId]);
                $fromAsset = $s->fetchColumn();
                if ($fromAsset) {
                    $d['site_id'] = (int)$fromAsset;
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
        $s = $this->db->prepare('SELECT * FROM temperature_mappings WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $s = $this->db->prepare(self::BASE . ' WHERE tm.id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function assets(): array
    {
        return $this->db->query(
            "SELECT e.id, e.asset_tag, e.asset_name, sp.site_name AS site, e.location
             FROM equipment_assets e
             LEFT JOIN site_profiles sp ON sp.id = e.site_id
             WHERE e.asset_type IN ('fridge','temperature_logger','temperature_probe')
             ORDER BY e.asset_tag"
        )->fetchAll();
    }

    public function contractors(): array
    {
        return $this->db->query('SELECT id, contractor_name FROM contractors ORDER BY contractor_name')->fetchAll();
    }

    public function users(): array
    {
        return $this->db->query('SELECT id, name FROM users ORDER BY name')->fetchAll();
    }

    public function create(array $d, int $by): int
    {
        $d = $this->applySiteId($d);
        $num = $this->nextNumber();
        $s = $this->db->prepare(
            'INSERT INTO temperature_mappings
             (mapping_number, asset_id, fridge_area, mapping_date, mapping_report_file, contractor_id,
              result, next_mapping_due, notes, approved_by, approval_date, status, created_by, site_id)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $s->execute([
            $num, $d['asset_id'], $d['fridge_area'], $d['mapping_date'],
            $d['mapping_report_file'] ?: null, $d['contractor_id'] ?: null, $d['result'],
            $d['next_mapping_due'] ?: null, $d['notes'] ?: null,
            $d['approved_by'] ?: null, $d['approval_date'] ?: null, $d['status'], $by, $d['site_id'],
        ]);
        $id = (int)$this->db->lastInsertId();
        $this->syncAsset((int)$d['asset_id'], $d['result']);
        return $id;
    }

    public function update(int $id, array $d): void
    {
        $d = $this->applySiteId($d);
        $this->db->prepare(
            'UPDATE temperature_mappings SET
             asset_id=?, fridge_area=?, mapping_date=?, mapping_report_file=?, contractor_id=?,
             result=?, next_mapping_due=?, notes=?, approved_by=?, approval_date=?, status=?, site_id=?
             WHERE id=?'
        )->execute([
            $d['asset_id'], $d['fridge_area'], $d['mapping_date'],
            $d['mapping_report_file'] ?: null, $d['contractor_id'] ?: null, $d['result'],
            $d['next_mapping_due'] ?: null, $d['notes'] ?: null,
            $d['approved_by'] ?: null, $d['approval_date'] ?: null, $d['status'], $d['site_id'], $id,
        ]);
        $this->syncAsset((int)$d['asset_id'], $d['result']);
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for Temperature Mapping. Use SoftLifecycle::void() with a mandatory reason.');
    }

    public function kpis(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('site_id');
        $run = function (string $extra) use ($scope): int {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM temperature_mappings WHERE {$extra} AND {$scope['sql']}");
            $stmt->execute($scope['params']);
            return (int)$stmt->fetchColumn();
        };
        return [
            'due' => $run("next_mapping_due<=DATE_ADD(CURDATE(),INTERVAL 60 DAY) AND status='approved'"),
            'failed' => $run("result='fail' AND status NOT IN ('superseded','void')"),
            'pending' => $run("status IN ('draft','under_review')"),
        ];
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
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Mapping not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['superseded', 'void'], true)) {
            return ['ok' => false, 'message' => "Mapping is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextStatuses($from, $row);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        if ($to === 'under_review' || $to === 'approved' || $to === 'failed') {
            if (empty($row['mapping_date']) || empty($row['fridge_area'])) {
                return ['ok' => false, 'message' => 'Mapping date and fridge/area are required before advancing.', 'from' => $from, 'to' => $to];
            }
        }
        if ($to === 'approved') {
            $result = (string)($row['result'] ?? '');
            if (!in_array($result, ['pass', 'conditional'], true)) {
                return ['ok' => false, 'message' => 'Result must be Pass or Conditional before approval.', 'from' => $from, 'to' => $to];
            }
        }
        if ($to === 'failed') {
            if ((string)($row['result'] ?? '') !== 'fail') {
                return ['ok' => false, 'message' => 'Result must be Fail before marking mapping Failed.', 'from' => $from, 'to' => $to];
            }
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($to === 'approved') {
            if (empty($row['approved_by']) && $by > 0) {
                $sets[] = 'approved_by=?';
                $params[] = $by;
            }
            if (empty($row['approval_date'])) {
                $sets[] = 'approval_date=?';
                $params[] = date('Y-m-d');
            }
        }
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'temperature_mappings' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE temperature_mappings SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUS[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    private function syncAsset(int $assetId, string $result): void
    {
        $status = $result === 'pass' ? 'Mapping passed'
            : ($result === 'fail' ? 'Mapping failed'
                : ($result === 'conditional' ? 'Conditional mapping' : 'Mapping pending'));
        $this->db->prepare('UPDATE equipment_assets SET mapping_status=? WHERE id=?')->execute([$status, $assetId]);
    }

    private function nextNumber(): string
    {
        $y = date('Y');
        $s = $this->db->prepare('SELECT mapping_number FROM temperature_mappings WHERE mapping_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["MAP-$y-%"]);
        $last = $s->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('MAP-%s-%04d', $y, $n);
    }
}
