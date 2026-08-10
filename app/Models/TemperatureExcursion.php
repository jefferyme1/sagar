<?php
namespace App\Models;

use App\Core\Model;

/**
 * Temperature Excursion — controlled GDP quality event.
 * Does NOT auto-declare stock saleable when temperature returns to range.
 * Disposition requires RP/Admin approval with rationale.
 */
class TemperatureExcursion extends Model
{
    public const DETECTION = [
        'logger_alarm' => 'Logger alarm',
        'manual' => 'Manual observation',
        'review' => 'Temperature review',
        'mapping' => 'Mapping study',
        'transport' => 'In-transit / transport',
        'other' => 'Other',
    ];

    public const STATUSES = [
        'open' => 'Open',
        'investigating' => 'Investigating',
        'pending_rp' => 'Pending RP disposition',
        'closed' => 'Closed',
        'void' => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. Close via RP disposition or advance + e-sign. */
    public const TRANSITIONS = [
        'open'          => ['investigating'],
        'investigating' => ['pending_rp'],
        'pending_rp'    => ['closed'],
    ];

    public const CREATE_STATUSES = [
        'open'          => 'Open',
        'investigating' => 'Investigating',
    ];

    public const DISPOSITIONS = [
        'pending' => 'Pending',
        'saleable' => 'Saleable (evidence-based)',
        'not_saleable' => 'Not saleable',
        'mixed' => 'Mixed (per batch)',
        'return_to_supplier' => 'Return to supplier',
        'destroy' => 'Destroy',
    ];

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


    public function rows(array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['q'])) {
            $like = '%' . $filters['q'] . '%';
            $where[] = '(te.excursion_number LIKE ? OR sp.site_name LIKE ? OR te.area_equipment LIKE ? OR te.logger_id LIKE ?)';
            $params = array_merge($params, [$like, $like, $like, $like]);
        }
        if (!empty($filters['status']) && isset(self::STATUSES[$filters['status']])) {
            $where[] = 'te.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['site_id'])) {
            $where[] = 'te.site_id = ?';
            $params[] = (int)$filters['site_id'];
        }
        $sql = "SELECT te.*, u.name AS recorded_by_name, sp.site_name AS site_name, sp.site_name AS site_profile_name, sp.site_code,
                       (SELECT COUNT(*) FROM temperature_excursion_batches b WHERE b.excursion_id = te.id AND COALESCE(b.status,'active')<>'void') AS batch_count
                FROM temperature_excursions te
                LEFT JOIN users u ON u.id = te.recorded_by
                LEFT JOIN site_profiles sp ON sp.id = te.site_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY te.excursion_start DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM temperature_excursions WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT te.*, u1.name AS recorded_by_name, u2.name AS disposition_by_name,
                    d.deviation_number, a.asset_tag, a.asset_name, c.capa_number,
                    sp.site_name AS site_name, sp.site_name AS site_profile_name, sp.site_code
             FROM temperature_excursions te
             LEFT JOIN users u1 ON u1.id = te.recorded_by
             LEFT JOIN users u2 ON u2.id = te.disposition_by
             LEFT JOIN deviations d ON d.id = te.deviation_id
             LEFT JOIN capas c ON c.id = te.capa_id
             LEFT JOIN equipment_assets a ON a.id = te.asset_id
             LEFT JOIN site_profiles sp ON sp.id = te.site_id
             WHERE te.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function batches(int $excursionId): array
    {
        $stmt = $this->db->prepare(
            "SELECT eb.*, sb.batch_number, sb.expiry_date, sb.status AS batch_status,
                    sp.site_name AS batch_site, p.name AS product_name, p.sku
             FROM temperature_excursion_batches eb
             JOIN stock_batches sb ON sb.id = eb.batch_id
             LEFT JOIN site_profiles sp ON sp.id = sb.site_id
             LEFT JOIN products p ON p.id = COALESCE(eb.product_id, sb.product_id)
             WHERE eb.excursion_id = ? AND COALESCE(eb.status,'active')<>'void'
             ORDER BY eb.id"
        );
        $stmt->execute([$excursionId]);
        return $stmt->fetchAll();
    }

    public function kpis(): array
    {
        return [
            'open' => (int)$this->db->query("SELECT COUNT(*) FROM temperature_excursions WHERE status IN ('open','investigating','pending_rp')")->fetchColumn(),
            'pending_rp' => (int)$this->db->query("SELECT COUNT(*) FROM temperature_excursions WHERE status='pending_rp'")->fetchColumn(),
            'quarantined_batches' => (int)$this->db->query("SELECT COUNT(*) FROM temperature_excursion_batches WHERE quarantine_status='quarantined' AND COALESCE(status,'active')<>'void'")->fetchColumn(),
            'closed' => (int)$this->db->query("SELECT COUNT(*) FROM temperature_excursions WHERE status='closed'")->fetchColumn(),
        ];
    }

    public function assets(): array
    {
        try {
            return $this->db->query(
                "SELECT e.id, e.asset_tag, e.asset_name, sp.site_name AS site, e.location
                 FROM equipment_assets e
                 LEFT JOIN site_profiles sp ON sp.id = e.site_id
                 ORDER BY e.asset_tag LIMIT 200"
            )->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function availableBatches(): array
    {
        return $this->db->query(
            "SELECT sb.id, sb.batch_number, sb.expiry_date, sb.quantity_available, sb.status, sb.storage_location,
                    sp.site_name AS site, p.name AS product_name, p.id AS product_id
             FROM stock_batches sb
             LEFT JOIN products p ON p.id = sb.product_id
             LEFT JOIN site_profiles sp ON sp.id = sb.site_id
             WHERE sb.status IN ('available','quarantined')
             ORDER BY sb.expiry_date ASC LIMIT 300"
        )->fetchAll();
    }

    public function nextNumber(): string
    {
        $year = date('Y');
        $stmt = $this->db->prepare(
            "SELECT excursion_number FROM temperature_excursions WHERE excursion_number LIKE ? ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute(["TE-{$year}-%"]);
        $last = $stmt->fetchColumn();
        $n = 1;
        if ($last && preg_match('/TE-\d{4}-(\d+)/', $last, $m)) {
            $n = (int)$m[1] + 1;
        }
        return sprintf('TE-%s-%04d', $year, $n);
    }

    public function create(array $d, array $batchRows, int $createdBy): int
    {
        $d = $this->applySiteId($d);
        $number = $this->nextNumber();
        $duration = null;
        if (!empty($d['excursion_start']) && !empty($d['excursion_end'])) {
            $duration = max(0, (int)round((strtotime($d['excursion_end']) - strtotime($d['excursion_start'])) / 60));
        }

        $stmt = $this->db->prepare(
            'INSERT INTO temperature_excursions
              (excursion_number, site_id, area_equipment, asset_id, logger_id, logger_serial, logger_calibrated,
               storage_requirement, alarm_threshold_low, alarm_threshold_high, detected_at, excursion_start, excursion_end,
               duration_minutes, min_temp, max_temp, affected_readings, detection_method, recorded_by,
               immediate_action, suspected_cause, status, notes, created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $stmt->execute([
            $number,
            !empty($d['site_id']) ? (int)$d['site_id'] : null,
            $d['area_equipment'],
            $d['asset_id'] ?: null,
            $d['logger_id'] ?: null,
            $d['logger_serial'] ?: null,
            (int)($d['logger_calibrated'] ?? 0),
            $d['storage_requirement'] ?: '2-8C',
            $d['alarm_threshold_low'] !== '' ? $d['alarm_threshold_low'] : null,
            $d['alarm_threshold_high'] !== '' ? $d['alarm_threshold_high'] : null,
            $d['detected_at'],
            $d['excursion_start'],
            $d['excursion_end'] ?: null,
            $duration,
            $d['min_temp'],
            $d['max_temp'],
            (int)($d['affected_readings'] ?? 0),
            $d['detection_method'] ?: 'manual',
            $d['recorded_by'] ?: $createdBy,
            $d['immediate_action'] ?: null,
            $d['suspected_cause'] ?: null,
            $d['status'] ?: 'open',
            $d['notes'] ?: null,
            $createdBy,
        ]);
        $id = (int)$this->db->lastInsertId();
        $this->replaceBatches($id, $batchRows);
        return $id;
    }

    public function update(int $id, array $d, array $batchRows): void
    {
        $d = $this->applySiteId($d);
        $duration = null;
        if (!empty($d['excursion_start']) && !empty($d['excursion_end'])) {
            $duration = max(0, (int)round((strtotime($d['excursion_end']) - strtotime($d['excursion_start'])) / 60));
        }
        $stmt = $this->db->prepare(
            'UPDATE temperature_excursions SET
                site_id=?, area_equipment=?, asset_id=?, logger_id=?, logger_serial=?, logger_calibrated=?,
                storage_requirement=?, alarm_threshold_low=?, alarm_threshold_high=?, detected_at=?,
                excursion_start=?, excursion_end=?, duration_minutes=?, min_temp=?, max_temp=?,
                affected_readings=?, detection_method=?, immediate_action=?, suspected_cause=?,
                root_cause=?, manufacturer_contacted=?, supplier_contacted=?, stability_evidence=?,
                quality_impact=?, patient_safety_impact=?, status=?, notes=?
             WHERE id=?'
        );
        $stmt->execute([
            !empty($d['site_id']) ? (int)$d['site_id'] : null,
            $d['area_equipment'], $d['asset_id'] ?: null, $d['logger_id'] ?: null,
            $d['logger_serial'] ?: null, (int)($d['logger_calibrated'] ?? 0),
            $d['storage_requirement'] ?: '2-8C',
            $d['alarm_threshold_low'] !== '' ? $d['alarm_threshold_low'] : null,
            $d['alarm_threshold_high'] !== '' ? $d['alarm_threshold_high'] : null,
            $d['detected_at'], $d['excursion_start'], $d['excursion_end'] ?: null, $duration,
            $d['min_temp'], $d['max_temp'], (int)($d['affected_readings'] ?? 0),
            $d['detection_method'] ?: 'manual', $d['immediate_action'] ?: null, $d['suspected_cause'] ?: null,
            $d['root_cause'] ?: null, (int)($d['manufacturer_contacted'] ?? 0), (int)($d['supplier_contacted'] ?? 0),
            $d['stability_evidence'] ?: null, $d['quality_impact'] ?: null, $d['patient_safety_impact'] ?: null,
            $d['status'] ?: 'open', $d['notes'] ?: null, $id,
        ]);
        // Only replace batch list if not yet quarantined (preserve quarantine rows)
        $row = $this->find($id);
        if ($row && !(int)$row['quarantine_applied']) {
            $this->softVoidBatches($id, 'Batch list re-linked on excursion update');
            $this->replaceBatches($id, $batchRows);
        }
    }

    /** Soft-void active batch links (never hard DELETE). */
    private function softVoidBatches(int $excursionId, string $reason): void
    {
        try {
            $hasTs = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='temperature_excursion_batches' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
            $ts = $hasTs ? ', status_changed_at=NOW()' : '';
            $this->db->prepare(
                "UPDATE temperature_excursion_batches SET status='void', void_reason=?{$ts}
                 WHERE excursion_id=? AND COALESCE(status,'active')<>'void'"
            )->execute([$reason, $excursionId]);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Hard delete disabled for temperature excursion batches. Soft-void requires status column (migration 190).');
        }
    }

    private function replaceBatches(int $excursionId, array $batchRows): void
    {
        // Reactivate existing voided link for same batch when possible; else INSERT.
        $find = $this->db->prepare(
            'SELECT id FROM temperature_excursion_batches WHERE excursion_id=? AND batch_id=? ORDER BY id DESC LIMIT 1'
        );
        $upd = null;
        try {
            $upd = $this->db->prepare(
                "UPDATE temperature_excursion_batches SET product_id=?, quantity_affected=?, storage_location=?,
                 quarantine_location=?, quarantine_status=?, notes=?, status='active', void_reason=NULL, status_changed_at=NOW()
                 WHERE id=?"
            );
        } catch (\Throwable $e) {
            $upd = null;
        }
        $ins = $this->db->prepare(
            'INSERT INTO temperature_excursion_batches
              (excursion_id, batch_id, product_id, quantity_affected, storage_location, quarantine_location, quarantine_status, notes)
             VALUES (?,?,?,?,?,?,?,?)'
        );
        foreach ($batchRows as $b) {
            $batchId = (int)($b['batch_id'] ?? 0);
            if ($batchId <= 0) {
                continue;
            }
            $productId = $b['product_id'] ?: null;
            if (!$productId) {
                $pid = $this->db->prepare('SELECT product_id FROM stock_batches WHERE id = ?');
                $pid->execute([$batchId]);
                $productId = $pid->fetchColumn() ?: null;
            }
            $qty = (float)($b['quantity_affected'] ?? 0);
            $storage = $b['storage_location'] ?: null;
            $qLoc = $b['quarantine_location'] ?: null;
            $qStatus = $b['quarantine_status'] ?? 'pending';
            $notes = $b['notes'] ?: null;

            $find->execute([$excursionId, $batchId]);
            $existingId = $find->fetchColumn();
            if ($existingId && $upd) {
                try {
                    $upd->execute([$productId, $qty, $storage, $qLoc, $qStatus, $notes, $existingId]);
                    continue;
                } catch (\Throwable $e) {
                    // fall through to insert
                }
            }
            $ins->execute([
                $excursionId,
                $batchId,
                $productId,
                $qty,
                $storage,
                $qLoc,
                $qStatus,
                $notes,
            ]);
        }
    }

    /**
     * Quarantine all linked batches (status change + zero-qty movement).
     * Does not change quantity_available — stock remains but is not saleable.
     */
    public function applyQuarantine(int $excursionId, int $userId, string $quarantineLocation = 'Quarantine'): int
    {
        $row = $this->find($excursionId);
        if (!$row) {
            throw new \RuntimeException('Excursion not found.');
        }
        $batches = $this->batches($excursionId);
        $stock = new StockBatch();
        $n = 0;
        foreach ($batches as $b) {
            $batchId = (int)$b['batch_id'];
            if (($b['batch_status'] ?? '') === 'quarantined' && ($b['quarantine_status'] ?? '') === 'quarantined') {
                continue;
            }
            $stock->recordMovement(
                $batchId,
                'quarantine',
                0.0,
                $row['excursion_number'],
                'Temperature excursion quarantine: ' . $row['excursion_number'],
                $userId,
                'quarantined'
            );
            $this->db->prepare(
                'UPDATE stock_batches SET status_reason=?, storage_location=COALESCE(?, storage_location) WHERE id=?'
            )->execute([
                'TE quarantine ' . $row['excursion_number'],
                $quarantineLocation ?: null,
                $batchId,
            ]);
            $this->db->prepare(
                "UPDATE temperature_excursion_batches SET quarantine_status='quarantined', quarantine_location=? WHERE id=?"
            )->execute([$quarantineLocation, $b['id']]);
            $n++;
        }
        $this->db->prepare(
            "UPDATE temperature_excursions SET quarantine_applied=1, status=IF(status='open','investigating',status) WHERE id=?"
        )->execute([$excursionId]);
        return $n;
    }

    public function linkDeviation(int $excursionId, int $deviationId): void
    {
        $this->db->prepare("UPDATE temperature_excursions SET deviation_id=?, status=IF(status='closed','closed','investigating') WHERE id=?")
            ->execute([$deviationId, $excursionId]);
        try {
            $this->db->prepare('UPDATE deviations SET temperature_excursion_id=? WHERE id=?')->execute([$excursionId, $deviationId]);
        } catch (\Throwable $e) {
            // column may not exist on very old DB — ignore
        }
    }

    public function dispose(int $excursionId, array $d, int $rpUserId): void
    {
        $disp = $d['disposition'] ?? 'pending';
        if (!isset(self::DISPOSITIONS[$disp]) || $disp === 'pending') {
            throw new \InvalidArgumentException('Valid disposition required.');
        }
        if (trim((string)($d['disposition_rationale'] ?? '')) === '') {
            throw new \InvalidArgumentException('Disposition rationale is required.');
        }

        $this->db->prepare(
            "UPDATE temperature_excursions SET
                disposition=?, disposition_rationale=?, disposition_by=?, disposition_at=NOW(),
                stability_evidence=?, quality_impact=?, patient_safety_impact=?,
                capa_id=?, status='closed'
             WHERE id=?"
        )->execute([
            $disp,
            $d['disposition_rationale'],
            $rpUserId,
            $d['stability_evidence'] ?? null,
            $d['quality_impact'] ?? null,
            $d['patient_safety_impact'] ?? null,
            $d['capa_id'] ?: null,
            $excursionId,
        ]);

        $row = $this->find($excursionId);
        $batches = $this->batches($excursionId);
        $stock = new StockBatch();

        foreach ($batches as $b) {
            $batchId = (int)$b['batch_id'];
            if ($disp === 'saleable') {
                $stock->recordMovement($batchId, 'release', 0.0, $row['excursion_number'], 'RP release after TE disposition', $rpUserId, 'available');
                $this->db->prepare("UPDATE temperature_excursion_batches SET quarantine_status='released' WHERE id=?")->execute([$b['id']]);
                $this->db->prepare('UPDATE stock_batches SET status_reason=? WHERE id=?')->execute(['Released after ' . $row['excursion_number'], $batchId]);
            } elseif (in_array($disp, ['not_saleable', 'destroy'], true)) {
                $stock->recordMovement($batchId, 'write_off', 0.0, $row['excursion_number'], 'RP write-off after TE disposition', $rpUserId, 'damaged');
                $this->db->prepare("UPDATE temperature_excursion_batches SET quarantine_status='destroyed' WHERE id=?")->execute([$b['id']]);
            } elseif ($disp === 'return_to_supplier') {
                $this->db->prepare("UPDATE temperature_excursion_batches SET quarantine_status='returned' WHERE id=?")->execute([$b['id']]);
            }
            // mixed: leave batches quarantined for per-batch handling
        }
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for Temperature Excursions. Use SoftLifecycle::void() with a mandatory reason.');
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
            return ['ok' => false, 'message' => 'Excursion not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['closed', 'void'], true)) {
            return ['ok' => false, 'message' => "Excursion is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextStatuses($from, $row);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        if ($to === 'investigating' || $to === 'pending_rp') {
            if (trim((string)($row['immediate_action'] ?? '')) === '') {
                return ['ok' => false, 'message' => 'Immediate action is required before advancing.', 'from' => $from, 'to' => $to];
            }
        }
        if ($to === 'pending_rp') {
            if (!(int)($row['quarantine_applied'] ?? 0)) {
                return ['ok' => false, 'message' => 'Apply quarantine before requesting RP disposition.', 'from' => $from, 'to' => $to];
            }
        }
        if ($to === 'closed') {
            $disp = (string)($row['disposition'] ?? 'pending');
            if (!isset(self::DISPOSITIONS[$disp]) || $disp === 'pending') {
                return ['ok' => false, 'message' => 'Record RP disposition (with rationale) before closing. Use the disposition panel.', 'from' => $from, 'to' => $to];
            }
            if (trim((string)($row['disposition_rationale'] ?? '')) === '') {
                return ['ok' => false, 'message' => 'Disposition rationale is required before closing.', 'from' => $from, 'to' => $to];
            }
        }

        $sets = ['status=?'];
        $params = [$to];
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'temperature_excursions' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE temperature_excursions SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }
}
