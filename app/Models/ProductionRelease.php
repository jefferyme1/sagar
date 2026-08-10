<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

class ProductionRelease extends Model
{
    public const ENVIRONMENTS = [
        'staging' => 'Staging',
        'production' => 'Production',
        'other' => 'Other',
    ];

    public const STATUS = [
        'draft' => 'Draft',
        'pending_rp' => 'Pending RP',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'released' => 'Released',
        'void' => 'Void',
    ];

    /** Forward path. Void via SoftLifecycle. E-sign on approve/released (RP). */
    public const TRANSITIONS = [
        'draft' => ['pending_rp'],
        'rejected' => ['pending_rp'],
        'pending_rp' => ['approved', 'rejected'],
        'approved' => ['released'],
    ];

    public const CREATE_STATUSES = [
        'draft' => 'Draft',
    ];

    public const CHECKLIST_KEYS = [
        'validation_pack_approved' => 'Linked validation pack is Approved',
        'gap_analysis_final' => 'Linked GDP gap analysis is Final (optional if none linked)',
        'system_health_ok' => 'System Health / preflight reviewed',
        'backups_confirmed' => 'Backup / rollback point confirmed',
        'rollback_plan' => 'Rollback plan documented',
        'non_claim_acknowledged' => 'Non-claim acknowledged (not MHRA approval)',
    ];

    public function rows(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('pr.site_id');
        $stmt = $this->db->prepare(
            "SELECT pr.*,
                    rq.name requested_by_name,
                    rp.name rp_user_name,
                    vp.pack_number validation_pack_number,
                    vp.status validation_pack_status,
                    ga.analysis_number gap_analysis_number,
                    ga.status gap_analysis_status,
                    sp.site_name
             FROM production_releases pr
             LEFT JOIN users rq ON rq.id = pr.requested_by
             LEFT JOIN users rp ON rp.id = pr.rp_user_id
             LEFT JOIN validation_packs vp ON vp.id = pr.validation_pack_id
             LEFT JOIN gdp_gap_analyses ga ON ga.id = pr.gap_analysis_id
             LEFT JOIN site_profiles sp ON sp.id = pr.site_id
             WHERE {$scope['sql']}
             ORDER BY pr.created_at DESC, pr.id DESC"
        );
        $stmt->execute($scope['params']);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare(
            "SELECT pr.*,
                    rq.name requested_by_name,
                    rp.name rp_user_name,
                    vp.pack_number validation_pack_number,
                    vp.status validation_pack_status,
                    ga.analysis_number gap_analysis_number,
                    ga.status gap_analysis_status,
                    cc.change_number,
                    sp.site_name
             FROM production_releases pr
             LEFT JOIN users rq ON rq.id = pr.requested_by
             LEFT JOIN users rp ON rp.id = pr.rp_user_id
             LEFT JOIN validation_packs vp ON vp.id = pr.validation_pack_id
             LEFT JOIN gdp_gap_analyses ga ON ga.id = pr.gap_analysis_id
             LEFT JOIN change_controls cc ON cc.id = pr.change_control_id
             LEFT JOIN site_profiles sp ON sp.id = pr.site_id
             WHERE pr.id=?"
        );
        $s->execute([$id]);
        $row = $s->fetch() ?: null;
        if ($row) {
            $row['checklist'] = $this->decodeChecklist($row['checklist_json'] ?? null);
        }
        return $row;
    }

    public function users(): array
    {
        return $this->db->query('SELECT id, name, role FROM users ORDER BY name')->fetchAll();
    }

    public function sites(): array
    {
        try {
            return $this->db->query('SELECT id, site_name FROM site_profiles ORDER BY site_name')->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function validationPacks(): array
    {
        try {
            return $this->db->query(
                "SELECT id, pack_number, system_name, status FROM validation_packs
                 WHERE status <> 'void' ORDER BY id DESC LIMIT 100"
            )->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function gapAnalyses(): array
    {
        try {
            return $this->db->query(
                "SELECT id, analysis_number, overall_status, status FROM gdp_gap_analyses
                 WHERE status <> 'void' ORDER BY id DESC LIMIT 100"
            )->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function changeControls(): array
    {
        try {
            return $this->db->query(
                "SELECT id, change_number, title FROM change_controls
                 WHERE status NOT IN ('void','rejected') ORDER BY id DESC LIMIT 100"
            )->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function evaluateGates(array $d): array
    {
        $checklist = $this->decodeChecklist($d['checklist_json'] ?? null);
        // Auto-derive from linked records
        $valOk = false;
        if (!empty($d['validation_pack_id'])) {
            $s = $this->db->prepare('SELECT status FROM validation_packs WHERE id=?');
            $s->execute([(int)$d['validation_pack_id']]);
            $valOk = $s->fetchColumn() === 'approved';
        }
        $gapOk = true;
        if (!empty($d['gap_analysis_id'])) {
            $s = $this->db->prepare('SELECT status FROM gdp_gap_analyses WHERE id=?');
            $s->execute([(int)$d['gap_analysis_id']]);
            $gapOk = $s->fetchColumn() === 'final';
        } else {
            // optional when not linked
            $gapOk = true;
            $checklist['gap_analysis_final'] = true;
        }
        $checklist['validation_pack_approved'] = $valOk;
        $checklist['gap_analysis_final'] = !empty($d['gap_analysis_id']) ? $gapOk : (bool)($checklist['gap_analysis_final'] ?? true);

        $missing = [];
        foreach (self::CHECKLIST_KEYS as $key => $label) {
            if ($key === 'gap_analysis_final' && empty($d['gap_analysis_id'])) {
                continue;
            }
            if (empty($checklist[$key])) {
                $missing[] = $label;
            }
        }
        return [
            'checklist' => $checklist,
            'ready' => $valOk && $gapOk && empty($missing),
            'missing' => $missing,
            'validation_ok' => $valOk,
            'gap_ok' => $gapOk,
        ];
    }

    public function create(array $d, int $by): int
    {
        $checklist = $this->normalizeChecklist($d['checklist'] ?? []);
        $num = $this->nextNumber();
        $s = $this->db->prepare(
            'INSERT INTO production_releases
             (release_number, title, system_name, target_environment, version_label,
              validation_pack_id, gap_analysis_id, change_control_id, site_id,
              checklist_json, release_notes, known_limitations, status, requested_by, created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $s->execute([
            $num,
            $d['title'],
            $d['system_name'] ?: 'AARJAY GDP Compliance Portal',
            $d['target_environment'] ?? 'production',
            $d['version_label'] ?: null,
            !empty($d['validation_pack_id']) ? (int)$d['validation_pack_id'] : null,
            !empty($d['gap_analysis_id']) ? (int)$d['gap_analysis_id'] : null,
            !empty($d['change_control_id']) ? (int)$d['change_control_id'] : null,
            !empty($d['site_id']) ? (int)$d['site_id'] : null,
            json_encode($checklist),
            $d['release_notes'] ?: null,
            $d['known_limitations'] ?: null,
            'draft',
            $d['requested_by'] ?: $by,
            $by,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $row = $this->find($id);
        if (!$row || in_array($row['status'], ['released', 'void', 'approved'], true)) {
            throw new \RuntimeException('Cannot edit release in current status.');
        }
        $checklist = $this->normalizeChecklist($d['checklist'] ?? []);
        $this->db->prepare(
            'UPDATE production_releases SET title=?, system_name=?, target_environment=?, version_label=?,
             validation_pack_id=?, gap_analysis_id=?, change_control_id=?, site_id=?,
             checklist_json=?, release_notes=?, known_limitations=?, requested_by=? WHERE id=?'
        )->execute([
            $d['title'],
            $d['system_name'],
            $d['target_environment'],
            $d['version_label'] ?: null,
            !empty($d['validation_pack_id']) ? (int)$d['validation_pack_id'] : null,
            !empty($d['gap_analysis_id']) ? (int)$d['gap_analysis_id'] : null,
            !empty($d['change_control_id']) ? (int)$d['change_control_id'] : null,
            !empty($d['site_id']) ? (int)$d['site_id'] : null,
            json_encode($checklist),
            $d['release_notes'] ?: null,
            $d['known_limitations'] ?: null,
            $d['requested_by'] ?: null,
            $id,
        ]);
    }

    public function submitForRp(int $id): array
    {
        return $this->advanceStatus($id, 'pending_rp');
    }

    public function rpDecide(int $id, string $decision, string $comments, int $rpUserId): array
    {
        if (!in_array($decision, ['approve', 'reject'], true)) {
            return ['ok' => false, 'message' => 'Invalid decision.'];
        }
        $to = $decision === 'approve' ? 'approved' : 'rejected';
        return $this->advanceStatus($id, $to, $rpUserId, [
            'rp_decision' => $decision,
            'rp_comments' => $comments,
        ]);
    }

    public function markReleased(int $id): array
    {
        return $this->advanceStatus($id, 'released');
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

    public function requiresEsign(string $to): bool
    {
        return in_array($to, ['approved', 'rejected', 'released'], true);
    }

    /**
     * draft/rejected→pending_rp (gates); pending_rp→approved|rejected; approved→released.
     * E-sign on approve/reject/released (controller). Void via SoftLifecycle.
     * @return array{ok:bool,message:string,from:?string,to:?string,requires_esign:bool}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Release not found.', 'from' => null, 'to' => null, 'requires_esign' => false];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['released', 'void'], true)) {
            return ['ok' => false, 'message' => "Release is {$from}; status cannot advance.", 'from' => $from, 'to' => null, 'requires_esign' => false];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to, 'requires_esign' => false];
        }

        if ($to === 'pending_rp') {
            $gates = $this->evaluateGates($row);
            $this->db->prepare('UPDATE production_releases SET checklist_json=? WHERE id=?')
                ->execute([json_encode($gates['checklist']), $id]);
            if (!$gates['validation_ok']) {
                return ['ok' => false, 'message' => 'Linked validation pack must be Approved before RP submission.', 'from' => $from, 'to' => $to, 'requires_esign' => false];
            }
            if (!empty($row['gap_analysis_id']) && !$gates['gap_ok']) {
                return ['ok' => false, 'message' => 'Linked gap analysis must be Final before RP submission.', 'from' => $from, 'to' => $to, 'requires_esign' => false];
            }
            foreach (['system_health_ok', 'backups_confirmed', 'rollback_plan', 'non_claim_acknowledged'] as $k) {
                if (empty($gates['checklist'][$k])) {
                    return ['ok' => false, 'message' => 'Checklist incomplete: ' . (self::CHECKLIST_KEYS[$k] ?? $k), 'from' => $from, 'to' => $to, 'requires_esign' => false];
                }
            }
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($to === 'pending_rp') {
            $sets[] = "rp_decision='pending'";
        }
        if (in_array($to, ['approved', 'rejected'], true)) {
            $decision = $extra['rp_decision'] ?? ($to === 'approved' ? 'approve' : 'reject');
            $sets[] = 'rp_decision=?';
            $sets[] = 'rp_decision_at=NOW()';
            $sets[] = 'rp_user_id=?';
            $sets[] = 'rp_comments=?';
            $params[] = $decision;
            $params[] = $by ?: null;
            $params[] = isset($extra['rp_comments']) ? (trim((string)$extra['rp_comments']) ?: null) : null;
        }
        if ($to === 'released') {
            $sets[] = 'released_at=NOW()';
        }
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'production_releases' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE production_releases SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        $msg = match ($to) {
            'pending_rp' => 'Submitted for RP decision.',
            'approved' => 'Release approved by RP.',
            'rejected' => 'Release rejected by RP.',
            'released' => 'Marked released (internal gate record only).',
            default => 'Status advanced from ' . $from . ' to ' . $to . '.',
        };

        return [
            'ok' => true,
            'message' => $msg,
            'from' => $from,
            'to' => $to,
            'requires_esign' => $this->requiresEsign($to),
        ];
    }

    public function void(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Release not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Release is already void.'];
        }
        return SoftLifecycle::void(
            'production_releases',
            $id,
            $reason,
            'Production Releases',
            'production_release',
            $row['release_number'] ?? (string)$id
        );
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for production releases. Use SoftLifecycle::void() with a mandatory reason.');
    }

    public function exportData(int $id): array
    {
        $row = $this->find($id);
        return [
            'release' => $row,
            'gates' => $row ? $this->evaluateGates($row) : null,
            'disclaimer' => 'Internal controlled-release gate only. Does not constitute MHRA approval, GDP certification, or legal authorization to trade.',
            'generated_at' => date('c'),
        ];
    }

    public function kpis(): array
    {
        return [
            'open' => (int)$this->db->query("SELECT COUNT(*) FROM production_releases WHERE status IN ('draft','pending_rp','approved')")->fetchColumn(),
            'pending_rp' => (int)$this->db->query("SELECT COUNT(*) FROM production_releases WHERE status='pending_rp'")->fetchColumn(),
            'released' => (int)$this->db->query("SELECT COUNT(*) FROM production_releases WHERE status='released'")->fetchColumn(),
            'rejected' => (int)$this->db->query("SELECT COUNT(*) FROM production_releases WHERE status='rejected'")->fetchColumn(),
        ];
    }

    private function normalizeChecklist($raw): array
    {
        $out = [];
        foreach (array_keys(self::CHECKLIST_KEYS) as $k) {
            if (is_array($raw)) {
                $out[$k] = !empty($raw[$k]);
            } else {
                $out[$k] = false;
            }
        }
        return $out;
    }

    private function decodeChecklist(?string $json): array
    {
        $decoded = [];
        if ($json) {
            $tmp = json_decode($json, true);
            if (is_array($tmp)) {
                $decoded = $tmp;
            }
        }
        return $this->normalizeChecklist($decoded);
    }

    private function nextNumber(): string
    {
        $y = date('Y');
        $s = $this->db->prepare('SELECT release_number FROM production_releases WHERE release_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["REL-{$y}-%"]);
        $last = $s->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('REL-%s-%04d', $y, $n);
    }
}
