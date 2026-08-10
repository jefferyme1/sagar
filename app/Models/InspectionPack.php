<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

class InspectionPack extends Model
{
    public const SECTIONS = [
        'company' => 'Company/Sites',
        'qms' => 'QMS Summary',
        'stock' => 'Stock/Recall Traceability',
        'training' => 'Training Evidence',
        'premises' => 'Premises & Equipment',
        'accounts' => 'Accounts/VAT',
        'audit' => 'Audit/GDP Gap',
    ];

    public const STATUS = [
        'draft' => 'Draft',
        'prepared' => 'Prepared',
        'reviewed' => 'Reviewed',
        'issued' => 'Issued',
        'void' => 'Void',
    ];

    /** Allowed forward transitions (void handled separately). */
    public const TRANSITIONS = [
        'draft' => ['prepared'],
        'prepared' => ['reviewed', 'draft'],
        'reviewed' => ['issued', 'prepared'],
        'issued' => [],
    ];

    public function rows(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('ip.site_id');
        $s = $this->db->prepare(
            "SELECT ip.*, u.name prepared_by_name, mi.inspection_number, sp.site_name, sp.site_code
             FROM inspection_report_packs ip
             LEFT JOIN users u ON u.id = ip.prepared_by
             LEFT JOIN mhra_inspections mi ON mi.id = ip.mhra_inspection_id
             LEFT JOIN site_profiles sp ON sp.id = ip.site_id
             WHERE {$scope['sql']}
             ORDER BY ip.created_at DESC, ip.id DESC"
        );
        $s->execute($scope['params']);
        return $s->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare(
            "SELECT ip.*, u.name prepared_by_name, mi.inspection_number, mi.inspection_date AS mhra_inspection_date, sp.site_name, sp.site_code
             FROM inspection_report_packs ip
             LEFT JOIN users u ON u.id = ip.prepared_by
             LEFT JOIN mhra_inspections mi ON mi.id = ip.mhra_inspection_id
             LEFT JOIN site_profiles sp ON sp.id = ip.site_id
             WHERE ip.id=?"
        );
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
        $mhraId = (int)($d['mhra_inspection_id'] ?? 0);
        if ($mhraId) {
            try {
                $s = $this->db->prepare('SELECT site_id FROM mhra_inspections WHERE id=? AND site_id IS NOT NULL');
                $s->execute([$mhraId]);
                $from = $s->fetchColumn();
                if ($from) {
                    $d['site_id'] = (int)$from;
                    return $d;
                }
            } catch (\Throwable $e) {
            }
        }
        $d['site_id'] = null;
        return $d;
    }

    public function items(int $id): array
    {
        $s = $this->db->prepare(
            "SELECT * FROM inspection_report_pack_items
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

    public function mhraInspections(): array
    {
        try {
            return $this->db->query(
                "SELECT m.id, m.inspection_number, m.inspection_date, m.site_id, sp.site_name AS site
                 FROM mhra_inspections m
                 LEFT JOIN site_profiles sp ON sp.id = m.site_id
                 WHERE m.status <> 'void' OR m.status IS NULL
                 ORDER BY m.inspection_date DESC, m.id DESC LIMIT 100"
            )->fetchAll();
        } catch (\Throwable $e) {
            return $this->db->query(
                'SELECT m.id, m.inspection_number, m.inspection_date, m.site_id, sp.site_name AS site
                 FROM mhra_inspections m
                 LEFT JOIN site_profiles sp ON sp.id = m.site_id
                 ORDER BY m.id DESC LIMIT 100'
            )->fetchAll();
        }
    }

    public function create(array $d, int $by): int
    {
        $d = $this->applySiteId($d);
        $num = $this->nextNumber();
        $this->db->beginTransaction();
        try {
            $s = $this->db->prepare(
                'INSERT INTO inspection_report_packs
                 (pack_number, title, inspection_context, period_start, period_end, prepared_by, mhra_inspection_id, status, notes, created_by, site_id)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $num,
                $d['title'],
                $d['inspection_context'] ?: null,
                $d['period_start'] ?: null,
                $d['period_end'] ?: null,
                $d['prepared_by'] ?: $by,
                !empty($d['mhra_inspection_id']) ? (int)$d['mhra_inspection_id'] : null,
                $d['status'] ?: 'draft',
                $d['notes'] ?: null,
                $by,
                $d['site_id'],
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
        $this->db->prepare(
            'UPDATE inspection_report_packs SET title=?, inspection_context=?, period_start=?, period_end=?, prepared_by=?, mhra_inspection_id=?, status=?, notes=?, site_id=? WHERE id=?'
        )->execute([
            $d['title'],
            $d['inspection_context'] ?: null,
            $d['period_start'] ?: null,
            $d['period_end'] ?: null,
            $d['prepared_by'] ?: null,
            !empty($d['mhra_inspection_id']) ? (int)$d['mhra_inspection_id'] : null,
            $d['status'],
            $d['notes'] ?: null,
            $d['site_id'],
            $id,
        ]);
    }

    public function updateItem(int $itemId, array $d): void
    {
        $this->db->prepare(
            "UPDATE inspection_report_pack_items SET included=?, evidence_summary=?, source_route=?, export_format=?, sort_order=?
             WHERE id=? AND COALESCE(status,'active')<>'void'"
        )->execute([
            !empty($d['included']) ? 1 : 0,
            $d['evidence_summary'] ?: null,
            $d['source_route'] ?: null,
            $d['export_format'] ?: 'view',
            (int)($d['sort_order'] ?? 0),
            $itemId,
        ]);
    }

    public function voidItem(int $itemId, string $reason): array
    {
        $s = $this->db->prepare('SELECT * FROM inspection_report_pack_items WHERE id=?');
        $s->execute([$itemId]);
        $row = $s->fetch() ?: null;
        if (!$row) {
            return ['ok' => false, 'message' => 'Inspection pack item not found.'];
        }
        return SoftLifecycle::void(
            'inspection_report_pack_items',
            $itemId,
            $reason,
            'Inspection Packs',
            'inspection_pack_item',
            (string)($row['section_key'] ?? $itemId)
        );
    }

    public function deleteItem(int $itemId): void
    {
        throw new \RuntimeException('Hard delete disabled for inspection pack items. Use SoftLifecycle::void() with a mandatory reason.');
    }

    public function advanceStatus(int $id, string $to): array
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
        $stamp = '';
        try {
            $n = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'inspection_report_packs' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ($n > 0) {
                $stamp = ', status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $this->db->prepare("UPDATE inspection_report_packs SET status=?{$stamp} WHERE id=?")->execute([$to, $id]);
        return ['ok' => true, 'message' => 'Status updated to ' . (self::STATUS[$to] ?? $to) . '.'];
    }

    public function completeness(int $id): array
    {
        $items = $this->items($id);
        $total = count($items);
        $included = 0;
        $withSummary = 0;
        foreach ($items as $it) {
            if (!empty($it['included'])) {
                $included++;
                if (trim((string)($it['evidence_summary'] ?? '')) !== '') {
                    $withSummary++;
                }
            }
        }
        $pct = $included > 0 ? (int)round(($withSummary / $included) * 100) : 0;
        return [
            'total' => $total,
            'included' => $included,
            'with_summary' => $withSummary,
            'percent' => $pct,
        ];
    }

    public function exportData(int $id): array
    {
        $pack = $this->find($id);
        return [
            'pack' => $pack,
            'items' => $this->items($id),
            'completeness' => $this->completeness($id),
            'disclaimer' => 'This pack is an internal evidence checklist. It does not constitute MHRA approval or GDP certification.',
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
            'inspection_report_packs',
            $id,
            $reason,
            'Inspection Packs',
            'inspection_pack',
            $pack['pack_number'] ?? (string)$id
        );
    }

    public function kpis(): array
    {
        return [
            'packs' => (int)$this->db->query("SELECT COUNT(*) FROM inspection_report_packs WHERE status<>'void'")->fetchColumn(),
            'prepared' => (int)$this->db->query("SELECT COUNT(*) FROM inspection_report_packs WHERE status IN ('prepared','reviewed','issued')")->fetchColumn(),
            'draft' => (int)$this->db->query("SELECT COUNT(*) FROM inspection_report_packs WHERE status='draft'")->fetchColumn(),
            'issued' => (int)$this->db->query("SELECT COUNT(*) FROM inspection_report_packs WHERE status='issued'")->fetchColumn(),
        ];
    }

    private function seedItems(int $id): void
    {
        $items = [
            ['company', 'Company profile, WDA licence, sites and emergency contacts', '/company-sites'],
            ['qms', 'Deviations, CAPA, Change Control, SOPs and Document Control', '/gdp-gap-analysis'],
            ['stock', 'Batch/Stock, recall traceability, returns and non-saleable stock', '/recall'],
            ['training', 'Training Matrix, SOP Read & Sign, Training Records and External Certificates', '/training-matrix'],
            ['premises', 'Equipment assets, calibration, temperature mapping/reviews and site-control logs', '/premises-equipment'],
            ['accounts', 'VAT report, payment tracker and accountant export pack', '/accounts'],
            ['audit', 'Audits, MHRA inspections and GDP Gap Analysis', '/audit'],
        ];
        $this->ensureItemCatalogue($id, $items);
    }

    /**
     * Soft-void removed sections; reactivate or INSERT missing. Never hard DELETE.
     * @param list<array{0:string,1:string,2:string}> $items
     */
    private function ensureItemCatalogue(int $packId, array $items): void
    {
        $wanted = [];
        $sort = 10;
        foreach ($items as $it) {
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
                    "UPDATE inspection_report_pack_items SET status='void', void_reason=?{$ts}
                     WHERE pack_id=? AND COALESCE(status,'active')<>'void'
                       AND section_key NOT IN ({$placeholders})"
                )->execute(array_merge(
                    ['Section removed from inspection pack catalogue'],
                    [$packId],
                    $codes
                ));
            }

            $find = $this->db->prepare(
                'SELECT id FROM inspection_report_pack_items WHERE pack_id=? AND section_key=? ORDER BY id DESC LIMIT 1'
            );
            foreach ($wanted as $code => $row) {
                $find->execute([$packId, $code]);
                $existingId = $find->fetchColumn();
                if ($existingId) {
                    if ($hasStatus) {
                        $this->db->prepare(
                            "UPDATE inspection_report_pack_items SET section_title=?, evidence_summary=?, source_route=?, sort_order=?,
                             status='active', void_reason=NULL{$ts} WHERE id=?"
                        )->execute([$row[1], $row[2], $row[3], $row[4], $existingId]);
                    }
                    continue;
                }
                try {
                    $this->db->prepare(
                        'INSERT INTO inspection_report_pack_items
                         (pack_id, section_key, section_title, included, evidence_summary, source_route, export_format, sort_order, status)
                         VALUES (?,?,?,?,?,?,?,?,?)'
                    )->execute([$packId, $row[0], $row[1], 1, $row[2], $row[3], 'view', $row[4], 'active']);
                } catch (\Throwable $e) {
                    $this->db->prepare(
                        'INSERT INTO inspection_report_pack_items
                         (pack_id, section_key, section_title, included, evidence_summary, source_route, export_format, sort_order)
                         VALUES (?,?,?,?,?,?,?,?)'
                    )->execute([$packId, $row[0], $row[1], 1, $row[2], $row[3], 'view', $row[4]]);
                }
            }
        } catch (\Throwable $e) {
            throw new \RuntimeException(
                'Hard delete disabled for inspection pack items. Soft-void requires status column (migration 205).'
            );
        }
    }

    private function hasItemStatusColumn(): bool
    {
        try {
            return (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inspection_report_pack_items' AND COLUMN_NAME='status'"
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
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inspection_report_pack_items' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function nextNumber(): string
    {
        $y = date('Y');
        $s = $this->db->prepare('SELECT pack_number FROM inspection_report_packs WHERE pack_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["IRP-{$y}-%"]);
        $last = $s->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('IRP-%s-%04d', $y, $n);
    }
}
