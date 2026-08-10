<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

class ColdChainImport extends Model
{
    public const SOURCES = [
        'manual_csv' => 'Manual CSV paste',
        'portal_csv' => 'Cold-chain portal CSV file',
        'pdf_extract' => 'PDF extract (paste text as CSV)',
        'api_stub' => 'API stub (no live fetch)',
    ];

    public const STATUSES = [
        'draft' => 'Draft',
        'processed' => 'Processed',
        'failed' => 'Failed',
        'void' => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. Live API remains blocked. */
    public const TRANSITIONS = [
        'draft' => ['processed', 'failed'],
    ];

    public const CREATE_STATUSES = [
        'draft' => 'Draft',
    ];

    public function imports(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('i.site_id');
        $s = $this->db->prepare(
            "SELECT i.*, u.name AS imported_by_name, a.asset_tag, sp.site_name, sp.site_code
             FROM cold_chain_imports i
             LEFT JOIN users u ON u.id=i.imported_by
             LEFT JOIN equipment_assets a ON a.id=i.asset_id
             LEFT JOIN site_profiles sp ON sp.id=i.site_id
             WHERE {$scope['sql']}
             ORDER BY i.import_date DESC, i.id DESC LIMIT 100"
        );
        $s->execute($scope['params']);
        return $s->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare(
            "SELECT i.*, u.name AS imported_by_name, a.asset_tag, a.asset_name, sp.site_name, sp.site_code
             FROM cold_chain_imports i
             LEFT JOIN users u ON u.id=i.imported_by
             LEFT JOIN equipment_assets a ON a.id=i.asset_id
             LEFT JOIN site_profiles sp ON sp.id=i.site_id
             WHERE i.id=?"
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
        $assetId = (int)($d['asset_id'] ?? 0);
        if ($assetId) {
            try {
                $s = $this->db->prepare('SELECT site_id FROM equipment_assets WHERE id=? AND site_id IS NOT NULL');
                $s->execute([$assetId]);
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

    public function rows(int $id): array
    {
        $s = $this->db->prepare(
            "SELECT * FROM cold_chain_import_rows
             WHERE import_id=? AND COALESCE(status,'active')<>'void'
             ORDER BY reading_date, reading_time, id"
        );
        $s->execute([$id]);
        return $s->fetchAll();
    }

    public function assets(): array
    {
        try {
            return $this->db->query(
                "SELECT id, asset_tag, asset_name, logger_id, site, location
                 FROM equipment_assets
                 WHERE asset_type IN ('fridge','temperature_logger','temperature_probe')
                 ORDER BY asset_tag"
            )->fetchAll();
        } catch (\Exception $e) {
            return [];
        }
    }

    /** Count configured cold_chain_api credentials (for UI status; never fetches remotely). */
    public function apiCredentialCount(): int
    {
        try {
            return (int)$this->db->query(
                "SELECT COUNT(*) FROM secure_credentials
                 WHERE service_type='cold_chain_api' AND status NOT IN ('disabled','revoked')"
            )->fetchColumn();
        } catch (\Exception $e) {
            return 0;
        }
    }

    public function validate(array $d): array
    {
        $errors = [];
        if (empty($d['import_date'])) {
            $errors['import_date'] = 'Import date required.';
        }
        if (!isset(self::SOURCES[$d['source'] ?? ''])) {
            $errors['source'] = 'Invalid source.';
        }
        if (($d['source'] ?? '') === 'api_stub') {
            $errors['source'] = 'Live cold-chain API fetch is not implemented. Use CSV file upload or paste. Store credentials under Secure Credentials (cold_chain_api) for a future connector only.';
        }
        $payload = trim((string)($d['raw_payload'] ?? ''));
        if ($payload === '') {
            $errors['raw_payload'] = 'CSV content required (upload a .csv file or paste rows).';
        }
        if (empty($d['site_id'])) {
            $errors['site_id'] = 'Site is required.';
        }
        return $errors;
    }

    public function create(array $d, int $by): int
    {
        $d = $this->applySiteId($d);
        $errors = $this->validate($d);
        if ($errors) {
            throw new \RuntimeException(reset($errors));
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO cold_chain_imports
                 (import_number,source,portal_name,logger_id,asset_id,import_date,raw_payload,source_file_path,status,notes,imported_by,site_id)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $stmt->execute([
                $this->nextNumber(),
                $d['source'],
                $d['portal_name'] ?: null,
                $d['logger_id'] ?: null,
                $d['asset_id'] ?: null,
                $d['import_date'],
                $d['raw_payload'] ?: null,
                $d['source_file_path'] ?? null,
                'draft',
                $d['notes'] ?? null,
                $by,
                $d['site_id'],
            ]);
            $id = (int)$this->db->lastInsertId();
            [$ok, $fail] = $this->parseRows($id, $d, $by);
            if ($ok + $fail === 0) {
                throw new \RuntimeException('No valid CSV data rows found. Expected columns: date,time,location,min,max,alarm,notes');
            }
            $status = $fail > 0 && $ok === 0 ? 'failed' : ($fail > 0 ? 'failed' : 'processed');
            $this->db->prepare(
                'UPDATE cold_chain_imports SET row_count=?, imported_count=?, failed_count=?, status=? WHERE id=?'
            )->execute([$ok + $fail, $ok, $fail, $status, $id]);
            $this->db->commit();
            return $id;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * @return array{0:int,1:int} [ok, fail]
     */
    private function parseRows(int $importId, array $d, int $by): array
    {
        $ok = 0;
        $fail = 0;
        $lines = preg_split('/\r\n|\r|\n/', trim((string)($d['raw_payload'] ?? ''))) ?: [];
        $equipmentRef = $d['logger_id'] ?: null;

        foreach ($lines as $i => $line) {
            if (trim($line) === '') {
                continue;
            }
            if ($i === 0 && preg_match('/date/i', $line) && preg_match('/time|min|max|temp/i', $line)) {
                continue;
            }
            $cols = str_getcsv($line, ',', '"', '\\');
            if (count($cols) < 2) {
                $fail++;
                $this->insertFailedRow($importId, null, null, '', 0, 0, 0, $line, 'Row needs at least date and a temperature value.');
                continue;
            }

            $dateRaw = trim((string)($cols[0] ?? ''));
            $timeRaw = trim((string)($cols[1] ?? '00:00'));
            $label = trim((string)($cols[2] ?? ($d['logger_id'] ?? '')));
            $min = (float)($cols[3] ?? 0);
            $max = (float)($cols[4] ?? $min);
            $alarm = strtolower(trim((string)($cols[5] ?? '')));
            $notes = trim((string)($cols[6] ?? ''));

            $date = $this->normalizeDate($dateRaw);
            $time = $this->normalizeTime($timeRaw);
            if (!$date) {
                $fail++;
                $this->insertFailedRow($importId, null, $time, $label, $min, $max, 0, $notes, "Invalid date: {$dateRaw}");
                continue;
            }

            // Cold-chain fridge import default band 2–8°C (product-specific bands stay on Product Master)
            $oor = ($alarm === 'yes' || $alarm === '1' || $alarm === 'true' || $min < 2 || $max > 8) ? 1 : 0;

            try {
                $this->db->prepare(
                    'INSERT INTO cold_chain_import_rows
                     (import_id,reading_date,reading_time,location_label,min_temp,max_temp,alarm,notes,import_status)
                     VALUES (?,?,?,?,?,?,?,?,?)'
                )->execute([$importId, $date, $time, $label, $min, $max, $oor, $notes ?: null, 'imported']);

                $loc = 'other';
                if (stripos($label, 'fridge') !== false) {
                    $loc = 'fridge_1';
                }
                if (stripos($label, 'warehouse') !== false) {
                    $loc = 'warehouse';
                }
                $this->db->prepare(
                    'INSERT INTO temperature_logs
                     (log_date,log_time,location,location_label,temp_celsius,recorded_by,equipment_id,out_of_range,deviation_notes)
                     VALUES (?,?,?,?,?,?,?,?,?)'
                )->execute([
                    $date, $time, $loc, $label ?: null, $max, $by, $equipmentRef,
                    $oor, $oor ? ('Imported cold-chain alert: ' . ($notes ?: 'out of 2-8C band')) : ($notes ?: null),
                ]);
                $ok++;
            } catch (\Exception $e) {
                $fail++;
                $this->insertFailedRow($importId, $date, $time, $label, $min, $max, $oor, $notes, $e->getMessage());
            }
        }
        return [$ok, $fail];
    }

    private function insertFailedRow(
        int $importId,
        ?string $date,
        ?string $time,
        string $label,
        float $min,
        float $max,
        int $oor,
        string $notes,
        string $error
    ): void {
        $this->db->prepare(
            'INSERT INTO cold_chain_import_rows
             (import_id,reading_date,reading_time,location_label,min_temp,max_temp,alarm,notes,import_status,error_message)
             VALUES (?,?,?,?,?,?,?,?,?,?)'
        )->execute([$importId, $date, $time, $label ?: null, $min, $max, $oor, $notes ?: null, 'failed', $error]);
    }

    private function normalizeDate(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            return $raw;
        }
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $raw, $m)) {
            // Prefer UK d/m/Y
            return sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[2], (int)$m[1]);
        }
        $ts = strtotime($raw);
        return $ts ? date('Y-m-d', $ts) : null;
    }

    private function normalizeTime(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return '00:00:00';
        }
        if (preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $raw)) {
            $parts = explode(':', $raw);
            return sprintf('%02d:%02d:%02d', (int)$parts[0], (int)$parts[1], (int)($parts[2] ?? 0));
        }
        $ts = strtotime($raw);
        return $ts ? date('H:i:s', $ts) : '00:00:00';
    }

    public function storeVoidReason(int $id, string $reason): void
    {
        try {
            $this->db->prepare('UPDATE cold_chain_imports SET void_reason=? WHERE id=?')->execute([$reason, $id]);
        } catch (\Throwable $e) {
        }
    }

    public function voidRecord(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Import not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Import is already void.'];
        }
        $ref = (string)($row['import_number'] ?? ('#' . $id));
        $result = SoftLifecycle::void(
            'cold_chain_imports',
            $id,
            $reason,
            'Cold-chain Imports',
            'cold_chain_import',
            $ref
        );
        if ($result['ok']) {
            $this->storeVoidReason($id, $reason);
            $this->voidRows($id, $reason);
        }
        return $result;
    }

    /** Soft-void child rows with parent import (never hard DELETE). */
    private function voidRows(int $importId, string $reason): void
    {
        try {
            $hasTs = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cold_chain_import_rows' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
            $ts = $hasTs ? ', status_changed_at=NOW()' : '';
            $this->db->prepare(
                "UPDATE cold_chain_import_rows SET status='void', void_reason=?{$ts}
                 WHERE import_id=? AND COALESCE(status,'active')<>'void'"
            )->execute([$reason ?: 'Parent cold-chain import voided', $importId]);
        } catch (\Throwable $e) {
        }
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for cold-chain imports. Use SoftLifecycle::void() with a mandatory reason.');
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
     * draft→processed runs CSV parse into temperature_logs; draft→failed abandons without import.
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Import not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['processed', 'failed', 'void'], true)) {
            return ['ok' => false, 'message' => "Import is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextStatuses($from, $row);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        if ($to === 'processed') {
            $payload = trim((string)($row['raw_payload'] ?? ''));
            if ($payload === '') {
                return ['ok' => false, 'message' => 'CSV payload required before processing.', 'from' => $from, 'to' => $to];
            }
            $existing = (int)$this->db->query(
                "SELECT COUNT(*) FROM cold_chain_import_rows
                 WHERE import_id=" . (int)$id . " AND COALESCE(status,'active')<>'void'"
            )->fetchColumn();
            if ($existing > 0) {
                return ['ok' => false, 'message' => 'Import rows already exist — cannot re-process. Void and re-upload if needed.', 'from' => $from, 'to' => $to];
            }
            try {
                [$ok, $fail] = $this->parseRows($id, [
                    'raw_payload' => $payload,
                    'logger_id' => $row['logger_id'] ?? null,
                ], $by ?: (int)($row['imported_by'] ?? 0));
                if ($ok + $fail === 0) {
                    return ['ok' => false, 'message' => 'No valid CSV data rows found.', 'from' => $from, 'to' => $to];
                }
                $final = ($fail > 0) ? 'failed' : 'processed';
                $this->touchStatus($id, $final, [
                    'row_count' => $ok + $fail,
                    'imported_count' => $ok,
                    'failed_count' => $fail,
                ]);
                return [
                    'ok' => true,
                    'message' => "Import processed: {$ok} imported, {$fail} failed (status={$final}).",
                    'from' => $from,
                    'to' => $final,
                ];
            } catch (\Throwable $e) {
                $this->touchStatus($id, 'failed');
                return ['ok' => false, 'message' => 'Process failed: ' . $e->getMessage(), 'from' => $from, 'to' => 'failed'];
            }
        }

        // draft → failed (abandon)
        $this->touchStatus($id, 'failed');
        return [
            'ok' => true,
            'message' => 'Import marked failed (no temperature logs written).',
            'from' => $from,
            'to' => 'failed',
        ];
    }

    private function touchStatus(int $id, string $status, array $counts = []): void
    {
        $sets = ['status=?'];
        $params = [$status];
        if (isset($counts['row_count'])) {
            $sets[] = 'row_count=?';
            $params[] = (int)$counts['row_count'];
        }
        if (isset($counts['imported_count'])) {
            $sets[] = 'imported_count=?';
            $params[] = (int)$counts['imported_count'];
        }
        if (isset($counts['failed_count'])) {
            $sets[] = 'failed_count=?';
            $params[] = (int)$counts['failed_count'];
        }
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cold_chain_imports' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE cold_chain_imports SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);
    }

    public function kpis(): array
    {
        return [
            'imports' => (int)$this->db->query('SELECT COUNT(*) FROM cold_chain_imports WHERE status<>\'void\'')->fetchColumn(),
            'failed' => (int)$this->db->query("SELECT COUNT(*) FROM cold_chain_imports WHERE status='failed'")->fetchColumn(),
            'alerts' => (int)$this->db->query(
                "SELECT COUNT(*) FROM cold_chain_import_rows WHERE alarm=1 AND COALESCE(status,'active')<>'void'"
            )->fetchColumn(),
            'last_rows' => (int)$this->db->query('SELECT COALESCE(SUM(imported_count),0) FROM cold_chain_imports WHERE import_date>=DATE_SUB(CURDATE(),INTERVAL 30 DAY) AND status<>\'void\'')->fetchColumn(),
        ];
    }

    private function nextNumber(): string
    {
        $year = date('Y');
        $s = $this->db->prepare('SELECT import_number FROM cold_chain_imports WHERE import_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["CCI-{$year}-%"]);
        $last = $s->fetchColumn();
        $next = ($last && preg_match('/CCI-\d{4}-(\d+)/', $last, $m))
            ? ((int)$m[1] + 1)
            : ((int)$this->db->query('SELECT COUNT(*) FROM cold_chain_imports')->fetchColumn() + 1);
        return sprintf('CCI-%s-%04d', $year, $next);
    }
}
