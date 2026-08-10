<?php
namespace App\Models;

use App\Core\Model;

class SiteCompliance extends Model
{
    public const MODULES = [
        'premises_checks' => [
            'table' => 'premises_checks',
            'title' => 'Premises Checks',
            'num' => 'PC',
            'date' => 'check_date',
            'icon' => 'building-check',
            'ref' => 'check_number',
            'service_type' => null,
        ],
        'cleaning_logs' => [
            'table' => 'cleaning_logs',
            'title' => 'Cleaning Logs',
            'num' => 'CLN',
            'date' => 'cleaning_date',
            'icon' => 'stars',
            'ref' => 'log_number',
            'service_type' => 'cleaning',
        ],
        'pest_control_logs' => [
            'table' => 'pest_control_logs',
            'title' => 'Pest Control',
            'num' => 'PST',
            'date' => 'visit_date',
            'icon' => 'bug',
            'ref' => 'log_number',
            'service_type' => 'pest_control',
        ],
        'fire_safety_records' => [
            'table' => 'fire_safety_records',
            'title' => 'Fire & Safety',
            'num' => 'FS',
            'date' => 'record_date',
            'icon' => 'fire',
            'ref' => 'record_number',
            'service_type' => 'fire_safety',
        ],
    ];

    public const STATUS = [
        'pass' => 'Pass',
        'issue_found' => 'Issue Found',
        'follow_up_required' => 'Follow-up Required',
        'closed' => 'Closed',
        'void' => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. Shared by Premises/Cleaning/Pest/Fire. */
    public const TRANSITIONS = [
        'pass'               => ['issue_found', 'follow_up_required', 'closed'],
        'issue_found'        => ['follow_up_required', 'closed'],
        'follow_up_required' => ['closed'],
    ];

    public const CREATE_STATUSES = [
        'pass'               => 'Pass',
        'issue_found'        => 'Issue Found',
        'follow_up_required' => 'Follow-up Required',
    ];

    public function siteProfiles(): array
    {
        return $this->db->query(
            "SELECT id, site_code, site_name FROM site_profiles
             WHERE status <> 'inactive'
             ORDER BY site_name"
        )->fetchAll();
    }

    public function siteName(int $siteId): ?string
    {
        $s = $this->db->prepare('SELECT site_name FROM site_profiles WHERE id=?');
        $s->execute([$siteId]);
        $n = $s->fetchColumn();
        return $n !== false ? (string)$n : null;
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


    /**
     * Contractors for a site + service type via site_contractor_assignments when available;
     * falls back to contractor master filtered by service_type.
     */
    public function contractorsForSite(int $siteId, ?string $serviceType): array
    {
        if ($siteId > 0 && $serviceType) {
            $s = $this->db->prepare(
                "SELECT DISTINCT c.id, c.contractor_name, c.service_type
                 FROM site_contractor_assignments a
                 JOIN contractors c ON c.id = a.contractor_id
                 WHERE a.site_id=? AND a.service_type=? AND a.status <> 'void'
                   AND COALESCE(a.approval_status,'approved') NOT IN ('terminated','suspended')
                 ORDER BY c.contractor_name"
            );
            $s->execute([$siteId, $serviceType]);
            $rows = $s->fetchAll();
            if ($rows) {
                return $rows;
            }
        }
        if ($serviceType) {
            $s = $this->db->prepare(
                'SELECT id, contractor_name, service_type FROM contractors WHERE service_type=? ORDER BY contractor_name'
            );
            $s->execute([$serviceType]);
            $rows = $s->fetchAll();
            if ($rows) {
                return $rows;
            }
        }
        return $this->contractors();
    }

    public function rows(string $module): array
    {
        $cfg = self::MODULES[$module];
        $t = $cfg['table'];
        $date = $cfg['date'];
        $contractorJoin = in_array($module, ['pest_control_logs', 'fire_safety_records'], true)
            ? 'LEFT JOIN contractors c ON c.id = r.contractor_id'
            : 'LEFT JOIN contractors c ON 1=0';
        $scope = \App\Helpers\Auth::siteScopeSql('r.site_id');
        $s = $this->db->prepare(
            "SELECT r.*, u.name AS created_by_name, sp.site_name AS site_name, sp.site_name AS site_profile_name, sp.site_code,
                    c.contractor_name
             FROM {$t} r
             LEFT JOIN users u ON u.id = r.created_by
             LEFT JOIN site_profiles sp ON sp.id = r.site_id
             {$contractorJoin}
             WHERE {$scope['sql']}
             ORDER BY r.{$date} DESC, r.id DESC"
        );
        $s->execute($scope['params']);
        return $s->fetchAll();
    }

    public function find(string $module, int $id): ?array
    {
        $t = self::MODULES[$module]['table'];
        $s = $this->db->prepare("SELECT * FROM {$t} WHERE id=?");
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findForView(string $module, int $id): ?array
    {
        $t = self::MODULES[$module]['table'];
        $contractorJoin = in_array($module, ['pest_control_logs', 'fire_safety_records'], true)
            ? 'LEFT JOIN contractors c ON c.id = r.contractor_id'
            : 'LEFT JOIN contractors c ON 1=0';
        $staffJoin = $module === 'premises_checks'
            ? 'LEFT JOIN users cu ON cu.id = r.checked_by'
            : ($module === 'cleaning_logs'
                ? 'LEFT JOIN users cu ON cu.id = r.staff_id'
                : 'LEFT JOIN users cu ON 1=0');
        $s = $this->db->prepare(
            "SELECT r.*, u.name AS created_by_name, sp.site_name AS site_name, sp.site_name AS site_profile_name, sp.site_code,
                    c.contractor_name, cu.name AS staff_name
             FROM {$t} r
             LEFT JOIN users u ON u.id = r.created_by
             LEFT JOIN site_profiles sp ON sp.id = r.site_id
             {$contractorJoin}
             {$staffJoin}
             WHERE r.id=?"
        );
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function users(): array
    {
        return $this->db->query('SELECT id, name FROM users ORDER BY name')->fetchAll();
    }

    public function contractors(): array
    {
        return $this->db->query('SELECT id, contractor_name, service_type FROM contractors ORDER BY contractor_name')->fetchAll();
    }

    /** Normalize DB row → form defaults keys. */
    public function toForm(string $module, array $row): array
    {
        $d = [
            'site_id' => (string)($row['site_id'] ?? ''),
            'record_date' => (string)($row[self::MODULES[$module]['date']] ?? date('Y-m-d')),
            'status' => (string)($row['status'] ?? 'pass'),
            'follow_up_action' => (string)($row['follow_up_action'] ?? ''),
        ];
        if ($module === 'premises_checks') {
            return $d + [
                'area' => (string)($row['area'] ?? ''),
                'staff_id' => (string)($row['checked_by'] ?? ''),
                'storage_condition' => (string)($row['storage_condition'] ?? ''),
                'cleanliness' => (string)($row['cleanliness'] ?? ''),
                'security' => (string)($row['security'] ?? ''),
                'pest_signs' => (string)($row['pest_signs'] ?? ''),
                'fire_exits' => (string)($row['fire_exits'] ?? ''),
                'lighting' => (string)($row['lighting'] ?? ''),
                'damage' => (string)($row['damage'] ?? ''),
            ];
        }
        if ($module === 'cleaning_logs') {
            return $d + [
                'area' => (string)($row['area_cleaned'] ?? ''),
                'staff_id' => (string)($row['staff_id'] ?? ''),
                'checklist' => (string)($row['checklist'] ?? ''),
                'issue_notes' => (string)($row['issue_notes'] ?? ''),
            ];
        }
        if ($module === 'pest_control_logs') {
            return $d + [
                'contractor_id' => (string)($row['contractor_id'] ?? ''),
                'report_reference' => (string)($row['report_reference'] ?? ''),
                'findings' => (string)($row['findings'] ?? ''),
                'actions' => (string)($row['actions'] ?? ''),
                'next_due_date' => (string)($row['next_visit_date'] ?? ''),
                'trends' => (string)($row['trends'] ?? ''),
            ];
        }
        return $d + [
            'record_type' => (string)($row['record_type'] ?? 'alarm_test'),
            'contractor_id' => (string)($row['contractor_id'] ?? ''),
            'details' => (string)($row['details'] ?? ''),
            'actions' => (string)($row['actions'] ?? ''),
            'next_due_date' => (string)($row['next_due_date'] ?? ''),
            'emergency_contacts' => (string)($row['emergency_contacts'] ?? ''),
        ];
    }

    public function validate(string $module, array $d): array
    {
        $errors = [];
        if (empty($d['site_id'])) {
            $errors['site_id'] = 'Site (Company & Sites profile) is required.';
        }
        if (empty($d['record_date'])) {
            $errors['record_date'] = 'Date required.';
        }
        if (!isset(self::STATUS[$d['status'] ?? ''])) {
            $errors['status'] = 'Invalid status.';
        }
        if ($module === 'premises_checks' && empty($d['area'])) {
            $errors['area'] = 'Area required.';
        }
        if ($module === 'cleaning_logs' && empty($d['area'])) {
            $errors['area'] = 'Area cleaned required.';
        }
        if ($module === 'fire_safety_records' && empty($d['record_type'])) {
            $errors['record_type'] = 'Record type required.';
        }
        return $errors;
    }

    public function create(string $module, array $d, int $by): int
    {
        $cfg = self::MODULES[$module];
        $t = $cfg['table'];
        $num = $this->nextNumber($module);
        $d = $this->applySiteId($d);
        $siteId = (int)($d['site_id'] ?? 0);

        if ($module === 'premises_checks') {
            $s = $this->db->prepare(
                'INSERT INTO premises_checks
                 (check_number,site_id,area,check_date,checked_by,storage_condition,cleanliness,security,pest_signs,fire_exits,lighting,damage,status,follow_up_action,created_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $num, $siteId, $d['area'], $d['record_date'], $d['staff_id'] ?: null,
                $d['storage_condition'] ?: null, $d['cleanliness'] ?: null, $d['security'] ?: null,
                $d['pest_signs'] ?: null, $d['fire_exits'] ?: null, $d['lighting'] ?: null, $d['damage'] ?: null,
                $d['status'], $d['follow_up_action'] ?: null, $by,
            ]);
        } elseif ($module === 'cleaning_logs') {
            $s = $this->db->prepare(
                'INSERT INTO cleaning_logs
                 (log_number,site_id,area_cleaned,cleaning_date,staff_id,checklist,issue_notes,status,follow_up_action,created_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $num, $siteId, $d['area'], $d['record_date'], $d['staff_id'] ?: null,
                $d['checklist'] ?: null, $d['issue_notes'] ?: null, $d['status'], $d['follow_up_action'] ?: null, $by,
            ]);
        } elseif ($module === 'pest_control_logs') {
            $s = $this->db->prepare(
                'INSERT INTO pest_control_logs
                 (log_number,site_id,contractor_id,visit_date,report_reference,findings,actions,next_visit_date,trends,status,created_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $num, $siteId, $d['contractor_id'] ?: null, $d['record_date'], $d['report_reference'] ?: null,
                $d['findings'] ?: null, $d['actions'] ?: null, $d['next_due_date'] ?: null, $d['trends'] ?: null,
                $d['status'], $by,
            ]);
        } else {
            $s = $this->db->prepare(
                'INSERT INTO fire_safety_records
                 (record_number,site_id,record_type,record_date,contractor_id,details,actions,next_due_date,emergency_contacts,status,created_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $num, $siteId, $d['record_type'], $d['record_date'], $d['contractor_id'] ?: null,
                $d['details'] ?: null, $d['actions'] ?: null, $d['next_due_date'] ?: null,
                $d['emergency_contacts'] ?: null, $d['status'], $by,
            ]);
        }
        return (int)$this->db->lastInsertId();
    }

    public function update(string $module, int $id, array $d): void
    {
        $d = $this->applySiteId($d);
        $siteId = (int)($d['site_id'] ?? 0);

        if ($module === 'premises_checks') {
            $this->db->prepare(
                'UPDATE premises_checks SET site_id=?,area=?,check_date=?,checked_by=?,storage_condition=?,cleanliness=?,security=?,pest_signs=?,fire_exits=?,lighting=?,damage=?,status=?,follow_up_action=? WHERE id=?'
            )->execute([
                $siteId, $d['area'], $d['record_date'], $d['staff_id'] ?: null,
                $d['storage_condition'] ?: null, $d['cleanliness'] ?: null, $d['security'] ?: null,
                $d['pest_signs'] ?: null, $d['fire_exits'] ?: null, $d['lighting'] ?: null, $d['damage'] ?: null,
                $d['status'], $d['follow_up_action'] ?: null, $id,
            ]);
        } elseif ($module === 'cleaning_logs') {
            $this->db->prepare(
                'UPDATE cleaning_logs SET site_id=?,area_cleaned=?,cleaning_date=?,staff_id=?,checklist=?,issue_notes=?,status=?,follow_up_action=? WHERE id=?'
            )->execute([
                $siteId, $d['area'], $d['record_date'], $d['staff_id'] ?: null,
                $d['checklist'] ?: null, $d['issue_notes'] ?: null, $d['status'], $d['follow_up_action'] ?: null, $id,
            ]);
        } elseif ($module === 'pest_control_logs') {
            $this->db->prepare(
                'UPDATE pest_control_logs SET site_id=?,contractor_id=?,visit_date=?,report_reference=?,findings=?,actions=?,next_visit_date=?,trends=?,status=? WHERE id=?'
            )->execute([
                $siteId, $d['contractor_id'] ?: null, $d['record_date'], $d['report_reference'] ?: null,
                $d['findings'] ?: null, $d['actions'] ?: null, $d['next_due_date'] ?: null, $d['trends'] ?: null,
                $d['status'], $id,
            ]);
        } else {
            $this->db->prepare(
                'UPDATE fire_safety_records SET site_id=?,record_type=?,record_date=?,contractor_id=?,details=?,actions=?,next_due_date=?,emergency_contacts=?,status=? WHERE id=?'
            )->execute([
                $siteId, $d['record_type'], $d['record_date'], $d['contractor_id'] ?: null,
                $d['details'] ?: null, $d['actions'] ?: null, $d['next_due_date'] ?: null,
                $d['emergency_contacts'] ?: null, $d['status'], $id,
            ]);
        }
    }

    public function storeVoidReason(string $module, int $id, string $reason): void
    {
        $t = self::MODULES[$module]['table'];
        try {
            $this->db->prepare("UPDATE {$t} SET void_reason=? WHERE id=?")->execute([$reason, $id]);
        } catch (\Throwable $e) {
            // Column may be missing on older DBs
        }
    }

    public function delete(string $module, int $id): void
    {
        $title = self::MODULES[$module]['title'] ?? 'Site compliance';
        throw new \RuntimeException("Hard delete disabled for {$title}. Use SoftLifecycle::void() with a mandatory reason.");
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
    public function advanceStatus(string $module, int $id, string $to, int $by = 0, array $extra = []): array
    {
        if (!isset(self::MODULES[$module])) {
            return ['ok' => false, 'message' => 'Unknown module.', 'from' => null, 'to' => null];
        }
        $row = $this->find($module, $id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Record not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['closed', 'void'], true)) {
            return ['ok' => false, 'message' => "Record is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextStatuses($from, $row);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        if (in_array($to, ['follow_up_required', 'closed'], true) && in_array($from, ['issue_found', 'follow_up_required'], true)) {
            $followUp = trim((string)($extra['follow_up_action'] ?? $row['follow_up_action'] ?? ''));
            if ($followUp === '' && in_array($module, ['premises_checks', 'cleaning_logs'], true)) {
                return ['ok' => false, 'message' => 'Follow-up action is required before advancing from an issue.', 'from' => $from, 'to' => $to];
            }
        }

        $t = self::MODULES[$module]['table'];
        $sets = ['status=?'];
        $params = [$to];
        if (!empty($extra['follow_up_action']) && in_array($module, ['premises_checks', 'cleaning_logs'], true)) {
            $sets[] = 'follow_up_action=?';
            $params[] = trim((string)$extra['follow_up_action']);
        }
        try {
            $col = $this->db->prepare(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'status_changed_at'"
            );
            $col->execute([$t]);
            if ((int)$col->fetchColumn() > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare("UPDATE {$t} SET " . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUS[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    public function kpis(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('site_id');
        $q = function (string $sql, array $params) {
            $s = $this->db->prepare($sql);
            $s->execute($params);
            return (int)$s->fetchColumn();
        };
        return [
            'premises_issues' => $q("SELECT COUNT(*) FROM premises_checks WHERE status IN ('issue_found','follow_up_required') AND " . $scope['sql'], $scope['params']),
            'cleaning_open' => $q("SELECT COUNT(*) FROM cleaning_logs WHERE status IN ('issue_found','follow_up_required') AND " . $scope['sql'], $scope['params']),
            'pest_due' => $q("SELECT COUNT(*) FROM pest_control_logs WHERE status<>'void' AND next_visit_date<=DATE_ADD(CURDATE(),INTERVAL 30 DAY) AND " . $scope['sql'], $scope['params']),
            'fire_due' => $q("SELECT COUNT(*) FROM fire_safety_records WHERE status<>'void' AND next_due_date<=DATE_ADD(CURDATE(),INTERVAL 30 DAY) AND " . $scope['sql'], $scope['params']),
        ];
    }

    private function nextNumber(string $module): string
    {
        $cfg = self::MODULES[$module];
        $t = $cfg['table'];
        $prefix = $cfg['num'] . '-' . date('Y') . '-';
        $col = $cfg['ref'];
        $s = $this->db->prepare("SELECT {$col} FROM {$t} WHERE {$col} LIKE ? ORDER BY id DESC LIMIT 1");
        $s->execute([$prefix . '%']);
        $last = $s->fetchColumn();
        $next = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return $prefix . sprintf('%04d', $next);
    }
}
