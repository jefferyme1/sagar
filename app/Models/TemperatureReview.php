<?php
namespace App\Models;

use App\Core\Model;

/**
 * Temperature Review — periodic logger/data review record.
 */
class TemperatureReview extends Model
{
    public const SOURCES = [
        'manual' => 'Manual',
        'cold_chain_portal' => 'Cold-chain Portal',
        'pdf_upload' => 'PDF Upload',
        'csv_upload' => 'CSV Upload',
        'api_import' => 'API Import',
    ];

    public const STATUS = [
        'draft' => 'Draft',
        'reviewed' => 'Reviewed',
        'deviation_required' => 'Deviation Required',
        'closed' => 'Closed',
        'void' => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'draft'               => ['reviewed', 'deviation_required'],
        'reviewed'            => ['closed', 'deviation_required'],
        'deviation_required'  => ['closed'],
    ];

    public const CREATE_STATUSES = [
        'draft' => 'Draft',
    ];

    private const BASE = "SELECT tr.*, e.asset_tag, e.asset_name, d.deviation_number, c.capa_number,
                                 u.name reviewed_by_name, cu.name created_by_name,
                                 sp.site_name AS site_name, sp.site_name AS site_profile_name, sp.site_code
                          FROM temperature_reviews tr
                          LEFT JOIN equipment_assets e ON e.id = tr.asset_id
                          LEFT JOIN deviations d ON d.id = tr.deviation_id
                          LEFT JOIN capas c ON c.id = tr.capa_id
                          LEFT JOIN users u ON u.id = tr.reviewed_by
                          LEFT JOIN users cu ON cu.id = tr.created_by
                          LEFT JOIN site_profiles sp ON sp.id = tr.site_id";

    public function rows(): array
    {
        return $this->db->query(self::BASE . ' ORDER BY tr.review_date DESC, tr.id DESC')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM temperature_reviews WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $s = $this->db->prepare(self::BASE . ' WHERE tr.id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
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


    public function assets(): array
    {
        try {
            return $this->db->query(
                "SELECT e.id, e.asset_tag, e.asset_name, e.logger_id, sp.site_name AS site, e.location
                 FROM equipment_assets e
                 LEFT JOIN site_profiles sp ON sp.id = e.site_id
                 WHERE e.asset_type IN ('fridge','temperature_logger','temperature_probe')
                 ORDER BY e.asset_tag"
            )->fetchAll();
        } catch (\Exception $e) {
            return [];
        }
    }

    public function users(): array
    {
        return $this->db->query('SELECT id, name FROM users ORDER BY name')->fetchAll();
    }

    public function deviations(): array
    {
        return $this->db->query('SELECT id, deviation_number, title FROM deviations ORDER BY id DESC LIMIT 100')->fetchAll();
    }

    public function capas(): array
    {
        return $this->db->query('SELECT id, capa_number, title FROM capas ORDER BY id DESC LIMIT 100')->fetchAll();
    }

    public function create(array $d, int $by): int
    {
        $d = $this->applySiteId($d);
        $num = $this->nextNumber();
        $s = $this->db->prepare(
            'INSERT INTO temperature_reviews
             (review_number, site_id, asset_id, logger_id, review_date, period_start, period_end,
              min_temp, max_temp, alarm_count, report_file, portal_source, reviewed_by, reviewed_date,
              deviation_required, deviation_id, capa_id, status, notes, created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $s->execute([
            $num, !empty($d['site_id']) ? (int)$d['site_id'] : null,
            $d['asset_id'] ?: null, $d['logger_id'] ?: null,
            $d['review_date'], $d['period_start'], $d['period_end'],
            $d['min_temp'], $d['max_temp'], (int)$d['alarm_count'],
            $d['report_file'] ?: null, $d['portal_source'],
            $d['reviewed_by'] ?: null, $d['reviewed_date'] ?: null,
            !empty($d['deviation_required']) ? 1 : 0,
            $d['deviation_id'] ?: null, $d['capa_id'] ?: null,
            $d['status'], $d['notes'] ?: null, $by,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $d = $this->applySiteId($d);
        $this->db->prepare(
            'UPDATE temperature_reviews SET
             site_id=?, asset_id=?, logger_id=?, review_date=?, period_start=?, period_end=?,
             min_temp=?, max_temp=?, alarm_count=?, report_file=?, portal_source=?,
             reviewed_by=?, reviewed_date=?, deviation_required=?, deviation_id=?, capa_id=?,
             status=?, notes=?
             WHERE id=?'
        )->execute([
            !empty($d['site_id']) ? (int)$d['site_id'] : null,
            $d['asset_id'] ?: null, $d['logger_id'] ?: null,
            $d['review_date'], $d['period_start'], $d['period_end'],
            $d['min_temp'], $d['max_temp'], (int)$d['alarm_count'],
            $d['report_file'] ?: null, $d['portal_source'],
            $d['reviewed_by'] ?: null, $d['reviewed_date'] ?: null,
            !empty($d['deviation_required']) ? 1 : 0,
            $d['deviation_id'] ?: null, $d['capa_id'] ?: null,
            $d['status'], $d['notes'] ?: null, $id,
        ]);
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for Temperature Review. Use SoftLifecycle::void() with a mandatory reason.');
    }

    public function kpis(): array
    {
        return [
            'open' => (int)$this->db->query(
                "SELECT COUNT(*) FROM temperature_reviews WHERE status IN ('draft','deviation_required')"
            )->fetchColumn(),
            'alarms' => (int)$this->db->query(
                "SELECT COALESCE(SUM(alarm_count),0) FROM temperature_reviews WHERE review_date>=DATE_SUB(CURDATE(),INTERVAL 30 DAY)"
            )->fetchColumn(),
            'deviation_required' => (int)$this->db->query(
                "SELECT COUNT(*) FROM temperature_reviews WHERE deviation_required=1 AND status<>'closed'"
            )->fetchColumn(),
        ];
    }

    public function suggestFromLogs(string $start, string $end, ?int $assetId = null): array
    {
        $where = 'log_date BETWEEN ? AND ?';
        $p = [$start, $end];
        if ($assetId) {
            $where .= ' AND equipment_id=(SELECT logger_id FROM equipment_assets WHERE id=?)';
            $p[] = $assetId;
        }
        $s = $this->db->prepare(
            "SELECT COALESCE(MIN(temp_celsius),0) min_temp, COALESCE(MAX(temp_celsius),0) max_temp,
                    COALESCE(SUM(out_of_range),0) alarms
             FROM temperature_logs WHERE {$where}"
        );
        $s->execute($p);
        return $s->fetch() ?: ['min_temp' => 0, 'max_temp' => 0, 'alarms' => 0];
    }

    /** @return list<string> */
    public function allowedNextStatuses(string $from, ?array $row = null): array
    {
        $next = self::TRANSITIONS[$from] ?? [];
        if ($from === 'reviewed' && !empty($row['deviation_required'])) {
            $next = array_values(array_filter($next, static fn ($s) => $s !== 'closed'));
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
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Review not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['closed', 'void'], true)) {
            return ['ok' => false, 'message' => "Review is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextStatuses($from, $row);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        if ($to === 'reviewed' || $to === 'deviation_required') {
            if (empty($row['review_date']) || empty($row['period_start']) || empty($row['period_end'])) {
                return ['ok' => false, 'message' => 'Review date and period are required before advancing.', 'from' => $from, 'to' => $to];
            }
        }
        if ($to === 'closed' && $from === 'deviation_required') {
            if (empty($row['deviation_id'])) {
                return ['ok' => false, 'message' => 'Link a deviation before closing a review that requires deviation.', 'from' => $from, 'to' => $to];
            }
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($to === 'reviewed' || $to === 'deviation_required') {
            if (empty($row['reviewed_by']) && $by > 0) {
                $sets[] = 'reviewed_by=?';
                $params[] = $by;
            }
            if (empty($row['reviewed_date'])) {
                $sets[] = 'reviewed_date=?';
                $params[] = date('Y-m-d');
            }
            if ($to === 'deviation_required') {
                $sets[] = 'deviation_required=1';
            }
        }
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'temperature_reviews' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE temperature_reviews SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUS[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    private function nextNumber(): string
    {
        $y = date('Y');
        $s = $this->db->prepare('SELECT review_number FROM temperature_reviews WHERE review_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["TRV-$y-%"]);
        $last = $s->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('TRV-%s-%04d', $y, $n);
    }
}
