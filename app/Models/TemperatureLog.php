<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

class TemperatureLog extends Model
{
    public const VALID_LOCATIONS = ['warehouse', 'cold_room', 'fridge_1', 'fridge_2', 'vehicle', 'other'];
    public const STATUSES = ['active' => 'Active', 'void' => 'Void'];

    /** No forward advances. Create=active only; void via SoftLifecycle. */
    public const TRANSITIONS = [];

    public const CREATE_STATUSES = [
        'active' => 'Active',
    ];

    private function buildWhere(array $filters): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['location']) && in_array($filters['location'], self::VALID_LOCATIONS, true)) {
            $where[] = 'tl.location = ?';
            $params[] = $filters['location'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'tl.log_date >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'tl.log_date <= ?';
            $params[] = $filters['date_to'];
        }
        if (!empty($filters['oor'])) {
            $where[] = 'tl.out_of_range = 1';
        }
        if (!empty($filters['site_id'])) {
            $where[] = 'tl.site_id = ?';
            $params[] = (int)$filters['site_id'];
        }
        if (!empty($filters['include_void'])) {
            // show all
        } else {
            $where[] = "COALESCE(tl.status,'active') <> 'void'";
        }
        $scope = \App\Helpers\Auth::siteScopeSql('tl.site_id');
        $where[] = $scope['sql'];
        $params = array_merge($params, $scope['params']);
        return [$where, $params];
    }

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);

        $cnt = $this->db->prepare("SELECT COUNT(*) FROM temperature_logs tl {$wsql}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(
            "SELECT tl.*, u.name AS recorded_by_name, sp.site_name, sp.site_code FROM temperature_logs tl
             LEFT JOIN users u ON u.id = tl.recorded_by
             LEFT JOIN site_profiles sp ON sp.id = tl.site_id
             {$wsql} ORDER BY tl.log_date DESC, tl.log_time DESC LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function forExport(array $filters): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);

        $stmt = $this->db->prepare(
            "SELECT tl.*, u.name AS recorded_by_name, sp.site_name, sp.site_code FROM temperature_logs tl
             LEFT JOIN users u ON u.id = tl.recorded_by
             LEFT JOIN site_profiles sp ON sp.id = tl.site_id
             {$wsql} ORDER BY tl.log_date DESC, tl.log_time DESC"
        );
        $stmt->execute($params);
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
        $d['site_id'] = null;
        return $d;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM temperature_logs WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function todayKpi(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('site_id');
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) cnt, SUM(out_of_range) oor FROM temperature_logs
             WHERE log_date = CURDATE() AND COALESCE(status,'active') <> 'void' AND {$scope['sql']}"
        );
        $stmt->execute($scope['params']);
        $row = $stmt->fetch();
        return $row ?: ['cnt' => 0, 'oor' => 0];
    }

    public function countOn(string $date): int
    {
        $scope = \App\Helpers\Auth::siteScopeSql('site_id');
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM temperature_logs WHERE log_date = ? AND COALESCE(status,'active') <> 'void' AND {$scope['sql']}"
        );
        $stmt->execute(array_merge([$date], $scope['params']));
        return (int)$stmt->fetchColumn();
    }

    /** Mirrors legacy checkOutOfRange() used by temperature_log_add.php. */
    public static function checkOutOfRangeAdd(string $location, float $temp): bool
    {
        if ($location === 'cold_room' || str_contains($location, 'fridge')) {
            return ($temp < 2.0 || $temp > 8.0);
        }
        if ($location === 'vehicle') {
            return ($temp < 15.0 || $temp > 25.0);
        }
        if ($temp < -25 && $temp <= -15) {
            return false; // frozen OK
        }
        return ($temp < 15.0 || $temp > 25.0);
    }

    /** Mirrors legacy checkOOR2() used by temperature_log_edit.php. */
    public static function checkOutOfRangeEdit(string $location, float $temp): bool
    {
        if (in_array($location, ['cold_room', 'fridge_1', 'fridge_2'], true)) {
            return ($temp < 2.0 || $temp > 8.0);
        }
        return ($temp < 15.0 || $temp > 25.0);
    }

    public function create(array $d, bool $isOOR): int
    {
        $d = $this->applySiteId($d);
        $hasChangedAt = $this->hasStatusChangedAt();
        if ($hasChangedAt) {
            $stmt = $this->db->prepare(
                "INSERT INTO temperature_logs (log_date,log_time,location,location_label,temp_celsius,humidity_percent,recorded_by,equipment_id,site_id,out_of_range,deviation_notes,status,status_changed_at) VALUES (?,?,?,?,?,?,?,?,?,?,?, 'active', NOW())"
            );
        } else {
            $stmt = $this->db->prepare(
                "INSERT INTO temperature_logs (log_date,log_time,location,location_label,temp_celsius,humidity_percent,recorded_by,equipment_id,site_id,out_of_range,deviation_notes,status) VALUES (?,?,?,?,?,?,?,?,?,?,?, 'active')"
            );
        }
        $stmt->execute([
            $d['log_date'], $d['log_time'] . ':00', $d['location'], $d['location_label'] ?: null,
            (float)$d['temp_celsius'], $d['humidity_percent'] !== '' ? (float)$d['humidity_percent'] : null,
            $d['recorded_by'] ?: null, $d['equipment_id'] ?: null, $d['site_id'],
            $isOOR ? 1 : 0, $d['deviation_notes'] ?: null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d, bool $isOOR): void
    {
        $d = $this->applySiteId($d);
        $stmt = $this->db->prepare(
            "UPDATE temperature_logs SET log_date=?,log_time=?,location=?,location_label=?,temp_celsius=?,humidity_percent=?,recorded_by=?,equipment_id=?,site_id=?,out_of_range=?,deviation_notes=? WHERE id=? AND COALESCE(status,'active')<>'void'"
        );
        $stmt->execute([
            $d['log_date'], $d['log_time'] . ':00', $d['location'], $d['location_label'] ?: null,
            (float)$d['temp_celsius'], $d['humidity_percent'] !== '' ? (float)$d['humidity_percent'] : null,
            $d['recorded_by'] ?: null, $d['equipment_id'] ?: null, $d['site_id'],
            $isOOR ? 1 : 0, $d['deviation_notes'] ?: null, $id,
        ]);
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

    public function voidRecord(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Temperature log not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Temperature log is already void.'];
        }
        $result = SoftLifecycle::void(
            'temperature_logs',
            $id,
            $reason,
            'Temperature Logs',
            'temperature_log',
            '#' . $id
        );
        if ($result['ok'] && $this->hasStatusChangedAt()) {
            try {
                $this->db->prepare('UPDATE temperature_logs SET status_changed_at=NOW() WHERE id=?')->execute([$id]);
            } catch (\Throwable $e) {
            }
        }
        return $result;
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for temperature logs. Use SoftLifecycle::void() with a mandatory reason.');
    }

    private function hasStatusChangedAt(): bool
    {
        static $has = null;
        if ($has !== null) {
            return $has;
        }
        try {
            $has = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='temperature_logs' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }
}
