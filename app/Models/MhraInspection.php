<?php
namespace App\Models;

use App\Core\Model;

class MhraInspection extends Model
{
    public const TYPES = [
        'routine' => 'Routine Inspection',
        'for_cause' => 'For Cause',
        'follow_up' => 'Follow-up',
        'remote' => 'Remote/Desk-based',
        'other' => 'Other',
    ];

    public const STATUS = [
        'planned' => 'Planned',
        'completed' => 'Completed',
        'findings_open' => 'Findings Open',
        'capa_in_progress' => 'CAPA In Progress',
        'closed' => 'Closed',
        'void' => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'planned'          => ['completed'],
        'completed'        => ['findings_open', 'closed'],
        'findings_open'    => ['capa_in_progress', 'closed'],
        'capa_in_progress' => ['closed'],
    ];

    public const CREATE_STATUSES = [
        'planned'   => 'Planned',
        'completed' => 'Completed',
    ];

    public function rows(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('m.site_id');
        $stmt = $this->db->prepare(
            "SELECT m.*, u.name inspector_user_name, c.capa_number, sp.site_name
             FROM mhra_inspections m
             LEFT JOIN users u ON u.id = m.responsible_user_id
             LEFT JOIN capas c ON c.id = m.capa_id
             LEFT JOIN site_profiles sp ON sp.id = m.site_id
             WHERE {$scope['sql']}
             ORDER BY inspection_date DESC, id DESC"
        );
        $stmt->execute($scope['params']);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM mhra_inspections WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $s = $this->db->prepare(
            "SELECT m.*, u.name responsible_user_name, c.capa_number, sp.site_name, sp.site_code
             FROM mhra_inspections m
             LEFT JOIN users u ON u.id = m.responsible_user_id
             LEFT JOIN capas c ON c.id = m.capa_id
             LEFT JOIN site_profiles sp ON sp.id = m.site_id
             WHERE m.id=?"
        );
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


    public function create(array $d, int $by): int
    {
        $d = $this->applySiteId($d);
        $num = $this->nextNumber();
        $s = $this->db->prepare(
            'INSERT INTO mhra_inspections
                (inspection_number, site_id, inspection_type, inspection_date, inspector_name, authority_reference, scope, findings, critical_findings, major_findings, minor_findings, capa_id, closure_status, closure_date, evidence_file, next_inspection_prep_notes, responsible_user_id, status, created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $s->execute([
            $num, !empty($d['site_id']) ? (int)$d['site_id'] : null, $d['inspection_type'], $d['inspection_date'],
            $d['inspector_name'] ?: null, $d['authority_reference'] ?: null, $d['scope'], $d['findings'] ?: null,
            $d['critical_findings'] ?: null, $d['major_findings'] ?: null, $d['minor_findings'] ?: null,
            $d['capa_id'] ?: null, $d['closure_status'] ?: null, $d['closure_date'] ?: null, $d['evidence_file'] ?: null,
            $d['next_inspection_prep_notes'] ?: null, $d['responsible_user_id'] ?: null, $d['status'], $by,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $d = $this->applySiteId($d);
        $this->db->prepare(
            'UPDATE mhra_inspections SET
                site_id=?, inspection_type=?, inspection_date=?, inspector_name=?, authority_reference=?, scope=?, findings=?,
                critical_findings=?, major_findings=?, minor_findings=?, capa_id=?, closure_status=?, closure_date=?, evidence_file=?,
                next_inspection_prep_notes=?, responsible_user_id=?, status=?
             WHERE id=?'
        )->execute([
            !empty($d['site_id']) ? (int)$d['site_id'] : null, $d['inspection_type'], $d['inspection_date'],
            $d['inspector_name'] ?: null, $d['authority_reference'] ?: null, $d['scope'], $d['findings'] ?: null,
            $d['critical_findings'] ?: null, $d['major_findings'] ?: null, $d['minor_findings'] ?: null,
            $d['capa_id'] ?: null, $d['closure_status'] ?: null, $d['closure_date'] ?: null, $d['evidence_file'] ?: null,
            $d['next_inspection_prep_notes'] ?: null, $d['responsible_user_id'] ?: null, $d['status'], $id,
        ]);
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for MHRA Inspections. Use SoftLifecycle::void() with a mandatory reason.');
    }

    private function hasSignificantFindings(?array $row): bool
    {
        if (!$row) {
            return false;
        }
        return trim((string)($row['critical_findings'] ?? '')) !== ''
            || trim((string)($row['major_findings'] ?? '')) !== '';
    }

    /** @return list<string> */
    public function allowedNextStatuses(string $from, ?array $row = null): array
    {
        $next = self::TRANSITIONS[$from] ?? [];
        if ($from === 'completed' && $this->hasSignificantFindings($row)) {
            $next = array_values(array_filter($next, static fn ($s) => $s !== 'closed'));
        }
        if ($from === 'findings_open' && $this->hasSignificantFindings($row) && empty($row['capa_id'])) {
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
            return ['ok' => false, 'message' => 'Inspection not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['closed', 'void'], true)) {
            return ['ok' => false, 'message' => "Inspection is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextStatuses($from, $row);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        if ($to === 'completed' || $to === 'findings_open') {
            if (trim((string)($row['scope'] ?? '')) === '') {
                return ['ok' => false, 'message' => 'Scope is required before advancing.', 'from' => $from, 'to' => $to];
            }
        }
        if ($to === 'closed') {
            $notes = trim((string)($extra['closure_status'] ?? $row['closure_status'] ?? ''));
            if ($notes === '') {
                return ['ok' => false, 'message' => 'Closure status notes are required before closing.', 'from' => $from, 'to' => $to];
            }
            if ($from === 'capa_in_progress' && !empty($row['capa_id'])) {
                try {
                    $st = $this->db->prepare('SELECT status FROM capas WHERE id=?');
                    $st->execute([(int)$row['capa_id']]);
                    $capaStatus = (string)$st->fetchColumn();
                    if ($capaStatus && !in_array($capaStatus, ['closed', 'completed', 'void'], true)) {
                        return ['ok' => false, 'message' => 'Linked CAPA must be completed/closed before closing this inspection.', 'from' => $from, 'to' => $to];
                    }
                } catch (\Throwable $e) {
                }
            }
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($to === 'closed') {
            $sets[] = 'closure_status=?';
            $params[] = trim((string)($extra['closure_status'] ?? $row['closure_status'] ?? ''));
            if (empty($row['closure_date'])) {
                $sets[] = 'closure_date=?';
                $params[] = date('Y-m-d');
            }
        }
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mhra_inspections' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE mhra_inspections SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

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
        $run = function (string $extra) use ($scope): int {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM mhra_inspections WHERE {$extra} AND {$scope['sql']}");
            $stmt->execute($scope['params']);
            return (int)$stmt->fetchColumn();
        };
        return [
            'open' => $run("status NOT IN ('closed','void')"),
            'critical' => $run("critical_findings IS NOT NULL AND critical_findings<>'' AND status NOT IN ('closed','void')"),
            'closed' => $run("status='closed'"),
        ];
    }

    private function nextNumber(): string
    {
        $y = date('Y');
        $s = $this->db->prepare('SELECT inspection_number FROM mhra_inspections WHERE inspection_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["MHRA-$y-%"]);
        $last = $s->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('MHRA-%s-%04d', $y, $n);
    }
}
