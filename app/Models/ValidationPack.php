<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

class ValidationPack extends Model
{
    public const TYPES = [
        'computerized_system' => 'Computerized System',
        'process' => 'Process',
        'premises' => 'Premises',
        'equipment' => 'Equipment',
        'other' => 'Other',
    ];

    public const STATUS = [
        'draft' => 'Draft',
        'in_progress' => 'In Progress',
        'reviewed' => 'Reviewed',
        'approved' => 'Approved',
        'void' => 'Void',
    ];

    public const RESULTS = [
        'pending' => 'Pending',
        'pass' => 'Pass',
        'fail' => 'Fail',
        'na' => 'N/A',
    ];

    public const TRANSITIONS = [
        'draft' => ['in_progress'],
        'in_progress' => ['reviewed', 'draft'],
        'reviewed' => ['approved', 'in_progress'],
        'approved' => [],
    ];

    public const SECTIONS = [
        'urs' => 'URS — User Requirements',
        'risk' => 'GxP / GDP risk assessment',
        'iq' => 'IQ — Installation Qualification',
        'oq' => 'OQ — Operational Qualification',
        'pq' => 'PQ / UAT — Performance / User Acceptance',
        'trace' => 'Requirements traceability matrix',
        'defects' => 'Deviation / defect log',
        'training' => 'Training / SOP impact',
        'rp' => 'RP review / release recommendation',
    ];

    public function rows(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('vp.site_id');
        $s = $this->db->prepare(
            "SELECT vp.*, u.name prepared_by_name, a.name approved_by_name, sp.site_name, cc.change_number
             FROM validation_packs vp
             LEFT JOIN users u ON u.id = vp.prepared_by
             LEFT JOIN users a ON a.id = vp.approved_by
             LEFT JOIN site_profiles sp ON sp.id = vp.site_id
             LEFT JOIN change_controls cc ON cc.id = vp.change_control_id
             WHERE {$scope['sql']}
             ORDER BY vp.created_at DESC, vp.id DESC"
        );
        $s->execute($scope['params']);
        return $s->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare(
            "SELECT vp.*, u.name prepared_by_name, a.name approved_by_name, sp.site_name, cc.change_number
             FROM validation_packs vp
             LEFT JOIN users u ON u.id = vp.prepared_by
             LEFT JOIN users a ON a.id = vp.approved_by
             LEFT JOIN site_profiles sp ON sp.id = vp.site_id
             LEFT JOIN change_controls cc ON cc.id = vp.change_control_id
             WHERE vp.id=?"
        );
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function items(int $id): array
    {
        $s = $this->db->prepare(
            "SELECT * FROM validation_pack_items
             WHERE pack_id=? AND COALESCE(status,'active')<>'void'
             ORDER BY sort_order, id"
        );
        $s->execute([$id]);
        return $s->fetchAll();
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

    public function changeControls(): array
    {
        try {
            return $this->db->query(
                "SELECT id, change_number, title FROM change_controls
                 WHERE status NOT IN ('void','rejected')
                 ORDER BY id DESC LIMIT 100"
            )->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function create(array $d, int $by): int
    {
        $d = $this->applySiteId($d);
        if (empty($d['site_id'])) {
            throw new \RuntimeException('Site is required for validation packs.');
        }
        $num = $this->nextNumber();
        $this->db->beginTransaction();
        try {
            $s = $this->db->prepare(
                'INSERT INTO validation_packs
                 (pack_number, title, system_name, validation_type, scope, version_under_test,
                  period_start, period_end, site_id, change_control_id, prepared_by, status, notes, created_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $num,
                $d['title'],
                $d['system_name'],
                $d['validation_type'] ?? 'computerized_system',
                $d['scope'] ?: null,
                $d['version_under_test'] ?: null,
                $d['period_start'] ?: null,
                $d['period_end'] ?: null,
                (int)$d['site_id'],
                !empty($d['change_control_id']) ? (int)$d['change_control_id'] : null,
                $d['prepared_by'] ?: $by,
                $d['status'] ?: 'draft',
                $d['notes'] ?: null,
                $by,
            ]);
            $id = (int)$this->db->lastInsertId();
            $this->seedItems($id);
            $this->db->commit();
            return $id;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function update(int $id, array $d): void
    {
        $d = $this->applySiteId($d);
        if (empty($d['site_id'])) {
            throw new \RuntimeException('Site is required for validation packs.');
        }
        $this->db->prepare(
            'UPDATE validation_packs SET title=?, system_name=?, validation_type=?, scope=?, version_under_test=?,
             period_start=?, period_end=?, site_id=?, change_control_id=?, prepared_by=?, status=?, notes=? WHERE id=?'
        )->execute([
            $d['title'],
            $d['system_name'],
            $d['validation_type'],
            $d['scope'] ?: null,
            $d['version_under_test'] ?: null,
            $d['period_start'] ?: null,
            $d['period_end'] ?: null,
            (int)$d['site_id'],
            !empty($d['change_control_id']) ? (int)$d['change_control_id'] : null,
            $d['prepared_by'] ?: null,
            $d['status'],
            $d['notes'] ?: null,
            $id,
        ]);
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

    public function updateItem(int $itemId, array $d): void
    {
        $result = $d['result'] ?? 'pending';
        if (!isset(self::RESULTS[$result])) {
            $result = 'pending';
        }
        $this->db->prepare(
            "UPDATE validation_pack_items SET included=?, result=?, evidence_summary=?, source_route=?, sort_order=?
             WHERE id=? AND COALESCE(status,'active')<>'void'"
        )->execute([
            !empty($d['included']) ? 1 : 0,
            $result,
            $d['evidence_summary'] ?: null,
            $d['source_route'] ?: null,
            (int)($d['sort_order'] ?? 0),
            $itemId,
        ]);
    }

    public function voidItem(int $itemId, string $reason): array
    {
        $s = $this->db->prepare('SELECT * FROM validation_pack_items WHERE id=?');
        $s->execute([$itemId]);
        $row = $s->fetch() ?: null;
        if (!$row) {
            return ['ok' => false, 'message' => 'Validation pack item not found.'];
        }
        return SoftLifecycle::void(
            'validation_pack_items',
            $itemId,
            $reason,
            'Validation Packs',
            'validation_pack_item',
            (string)($row['section_key'] ?? $itemId)
        );
    }

    public function deleteItem(int $itemId): void
    {
        throw new \RuntimeException('Hard delete disabled for validation pack items. Use SoftLifecycle::void() with a mandatory reason.');
    }

    public function advanceStatus(int $id, string $to, int $by = 0): array
    {
        $pack = $this->find($id);
        if (!$pack) {
            return ['ok' => false, 'message' => 'Pack not found.'];
        }
        $from = $pack['status'];
        $allowed = self::TRANSITIONS[$from] ?? [];
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}."];
        }
        $stamp = $this->hasStatusChangedAt() ? ', status_changed_at=NOW()' : '';
        if ($to === 'approved') {
            $comp = $this->completeness($id);
            if ($comp['failed'] > 0) {
                return ['ok' => false, 'message' => 'Cannot approve while included sections have Fail results.'];
            }
            if ($comp['pending'] > 0) {
                return ['ok' => false, 'message' => 'Cannot approve while included sections are still Pending.'];
            }
            $this->db->prepare("UPDATE validation_packs SET status='approved', approved_by=?, approved_at=NOW(){$stamp} WHERE id=?")
                ->execute([$by ?: null, $id]);
        } else {
            $this->db->prepare("UPDATE validation_packs SET status=?{$stamp} WHERE id=?")->execute([$to, $id]);
        }
        return ['ok' => true, 'message' => 'Status updated to ' . (self::STATUS[$to] ?? $to) . '.'];
    }

    private function hasStatusChangedAt(): bool
    {
        try {
            $n = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'validation_packs' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            return $n > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function completeness(int $id): array
    {
        $items = $this->items($id);
        $included = 0;
        $passed = 0;
        $failed = 0;
        $pending = 0;
        $withSummary = 0;
        foreach ($items as $it) {
            if (empty($it['included'])) {
                continue;
            }
            $included++;
            if (($it['result'] ?? '') === 'pass' || ($it['result'] ?? '') === 'na') {
                $passed++;
            } elseif (($it['result'] ?? '') === 'fail') {
                $failed++;
            } else {
                $pending++;
            }
            if (trim((string)($it['evidence_summary'] ?? '')) !== '') {
                $withSummary++;
            }
        }
        $pct = $included > 0 ? (int)round((($passed) / $included) * 100) : 0;
        return [
            'total' => count($items),
            'included' => $included,
            'passed' => $passed,
            'failed' => $failed,
            'pending' => $pending,
            'with_summary' => $withSummary,
            'percent' => $pct,
        ];
    }

    public function exportData(int $id): array
    {
        return [
            'pack' => $this->find($id),
            'items' => $this->items($id),
            'completeness' => $this->completeness($id),
            'disclaimer' => 'Internal validation evidence pack only. Does not constitute MHRA approval, GDP certification, or authorization for regulated production use.',
            'generated_at' => date('c'),
        ];
    }

    public function void(int $id, string $reason): array
    {
        $pack = $this->find($id);
        if (!$pack) {
            return ['ok' => false, 'message' => 'Pack not found.'];
        }
        return SoftLifecycle::void(
            'validation_packs',
            $id,
            $reason,
            'Validation Packs',
            'validation_pack',
            $pack['pack_number'] ?? (string)$id
        );
    }

    public function kpis(): array
    {
        return [
            'packs' => (int)$this->db->query("SELECT COUNT(*) FROM validation_packs WHERE status<>'void'")->fetchColumn(),
            'draft' => (int)$this->db->query("SELECT COUNT(*) FROM validation_packs WHERE status='draft'")->fetchColumn(),
            'in_progress' => (int)$this->db->query("SELECT COUNT(*) FROM validation_packs WHERE status IN ('in_progress','reviewed')")->fetchColumn(),
            'approved' => (int)$this->db->query("SELECT COUNT(*) FROM validation_packs WHERE status='approved'")->fetchColumn(),
        ];
    }

    private function seedItems(int $id): void
    {
        $defs = [
            ['urs', 'Document / link approved URS for the system under test.', '/document-control'],
            ['risk', 'Risk rating and controls for computerized system impact on GDP.', '/risk-assessment'],
            ['iq', 'Environment, config, dependencies and install evidence.', '/system-health'],
            ['oq', 'Functional tests of critical GDP workflows (QMS, stock, recall, e-sign).', '/gdp-gap-analysis'],
            ['pq', 'Business UAT scripts and sign-off evidence.', '/workflow-tasks'],
            ['trace', 'URS IDs mapped to OQ/UAT cases and evidence.', '/evidence-attachment'],
            ['defects', 'Open defects closed or accepted with rationale before approval.', '/deviation'],
            ['training', 'Affected SOPs updated and staff trained / signed.', '/training-matrix'],
            ['rp', 'Responsible Person review of validation pack (internal).', '/mhra-inspection'],
        ];
        $this->ensureItemCatalogue($id, $defs);
    }

    /**
     * Soft-void removed sections; reactivate or INSERT missing. Never hard DELETE.
     * @param list<array{0:string,1:string,2:string}> $defs
     */
    private function ensureItemCatalogue(int $packId, array $defs): void
    {
        $wanted = [];
        $sort = 10;
        foreach ($defs as $it) {
            $wanted[$it[0]] = [$it[0], self::SECTIONS[$it[0]], $it[1], $it[2], $sort];
            $sort += 10;
        }
        $codes = array_keys($wanted);
        try {
            $hasStatus = $this->hasItemStatusColumn();
            $hasTs = $this->hasItemStatusChangedAt();
            $ts = $hasTs ? ', status_changed_at=NOW()' : '';

            if ($hasStatus && $codes) {
                $placeholders = implode(',', array_fill(0, count($codes), '?'));
                $this->db->prepare(
                    "UPDATE validation_pack_items SET status='void', void_reason=?{$ts}
                     WHERE pack_id=? AND COALESCE(status,'active')<>'void'
                       AND section_key NOT IN ({$placeholders})"
                )->execute(array_merge(
                    ['Section removed from validation pack catalogue'],
                    [$packId],
                    $codes
                ));
            }

            $find = $this->db->prepare(
                'SELECT id FROM validation_pack_items WHERE pack_id=? AND section_key=? ORDER BY id DESC LIMIT 1'
            );
            foreach ($wanted as $code => $row) {
                $find->execute([$packId, $code]);
                $existingId = $find->fetchColumn();
                if ($existingId) {
                    if ($hasStatus) {
                        $this->db->prepare(
                            "UPDATE validation_pack_items SET section_title=?, evidence_summary=?, source_route=?, sort_order=?,
                             status='active', void_reason=NULL{$ts} WHERE id=?"
                        )->execute([$row[1], $row[2], $row[3], $row[4], $existingId]);
                    }
                    continue;
                }
                try {
                    $this->db->prepare(
                        'INSERT INTO validation_pack_items
                         (pack_id, section_key, section_title, included, result, evidence_summary, source_route, sort_order, status)
                         VALUES (?,?,?,?,?,?,?,?,?)'
                    )->execute([$packId, $row[0], $row[1], 1, 'pending', $row[2], $row[3], $row[4], 'active']);
                } catch (\Throwable $e) {
                    $this->db->prepare(
                        'INSERT INTO validation_pack_items
                         (pack_id, section_key, section_title, included, result, evidence_summary, source_route, sort_order)
                         VALUES (?,?,?,?,?,?,?,?)'
                    )->execute([$packId, $row[0], $row[1], 1, 'pending', $row[2], $row[3], $row[4]]);
                }
            }
        } catch (\Throwable $e) {
            throw new \RuntimeException(
                'Hard delete disabled for validation pack items. Soft-void requires status column (migration 204).'
            );
        }
    }

    private function hasItemStatusColumn(): bool
    {
        try {
            return (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='validation_pack_items' AND COLUMN_NAME='status'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function hasItemStatusChangedAt(): bool
    {
        try {
            return (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='validation_pack_items' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function nextNumber(): string
    {
        $y = date('Y');
        $s = $this->db->prepare('SELECT pack_number FROM validation_packs WHERE pack_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["VAL-{$y}-%"]);
        $last = $s->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('VAL-%s-%04d', $y, $n);
    }
}
