<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Staged data import jobs. Validation pipeline sets validated/failed on create.
 * SoftLifecycle void. Live entity import remains staged-only.
 */
class DataImport extends Model
{
    public const TARGETS = [
        'suppliers' => 'Suppliers',
        'customers' => 'Customers',
        'products' => 'Products',
        'stock_batches' => 'Batch / Stock',
        'training_matrix' => 'Training Matrix',
        'equipment_assets' => 'Equipment Assets',
    ];

    public const STATUS = [
        'draft' => 'Draft',
        'validated' => 'Validated',
        'failed' => 'Failed',
        'imported' => 'Imported',
        'void' => 'Void',
    ];

    /** Forward path. Create/validate may set validated|failed directly. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'draft' => ['validated', 'failed'],
        'validated' => ['imported', 'failed'],
        'failed' => [],
        'imported' => [],
    ];

    public function jobs(): array
    {
        return $this->db->query(
            'SELECT j.*,u.name created_by_name FROM data_import_jobs j
             LEFT JOIN users u ON u.id=j.created_by
             ORDER BY j.created_at DESC,j.id DESC LIMIT 100'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM data_import_jobs WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function rows(int $id): array
    {
        $s = $this->db->prepare(
            "SELECT * FROM data_import_rows
             WHERE job_id=? AND COALESCE(status,'active')<>'void'
             ORDER BY row_number,id"
        );
        $s->execute([$id]);
        return $s->fetchAll();
    }

    public function create(array $d, int $by): int
    {
        $this->db->beginTransaction();
        try {
            $hasChangedAt = $this->hasStatusChangedAt();
            if ($hasChangedAt) {
                $s = $this->db->prepare(
                    'INSERT INTO data_import_jobs (job_number,target_entity,source_filename,raw_payload,status,status_changed_at,created_by) VALUES (?,?,?,?,?,NOW(),?)'
                );
                $s->execute([$this->nextNumber(), $d['target_entity'], $d['source_filename'] ?: null, $d['raw_payload'], 'draft', $by]);
            } else {
                $s = $this->db->prepare(
                    'INSERT INTO data_import_jobs (job_number,target_entity,source_filename,raw_payload,status,created_by) VALUES (?,?,?,?,?,?)'
                );
                $s->execute([$this->nextNumber(), $d['target_entity'], $d['source_filename'] ?: null, $d['raw_payload'], 'draft', $by]);
            }
            $id = (int)$this->db->lastInsertId();
            [$total, $valid, $invalid] = $this->validateRows($id, $d['target_entity'], $d['raw_payload']);
            $final = $invalid ? 'failed' : 'validated';
            if ($hasChangedAt) {
                $this->db->prepare(
                    'UPDATE data_import_jobs SET row_count=?,valid_count=?,invalid_count=?,status=?,status_changed_at=NOW() WHERE id=?'
                )->execute([$total, $valid, $invalid, $final, $id]);
            } else {
                $this->db->prepare(
                    'UPDATE data_import_jobs SET row_count=?,valid_count=?,invalid_count=?,status=? WHERE id=?'
                )->execute([$total, $valid, $invalid, $final, $id]);
            }
            $this->db->commit();
            return $id;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function validateRows(int $jobId, string $target, string $payload): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($payload));
        if (!$lines) {
            return [0, 0, 0];
        }
        $headers = str_getcsv(array_shift($lines));
        $required = $this->requiredHeaders($target);
        $total = 0;
        $valid = 0;
        $invalid = 0;
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $total++;
            $cols = str_getcsv($line);
            $data = [];
            foreach ($headers as $i => $h) {
                $data[trim($h)] = $cols[$i] ?? '';
            }
            $missing = [];
            foreach ($required as $r) {
                if (!array_key_exists($r, $data) || trim((string)$data[$r]) === '') {
                    $missing[] = $r;
                }
            }
            $status = $missing ? 'invalid' : 'valid';
            $msg = $missing ? ('Missing required: ' . implode(', ', $missing)) : 'Ready for staged import';
            if ($missing) {
                $invalid++;
            } else {
                $valid++;
            }
            try {
                $this->db->prepare(
                    "INSERT INTO data_import_rows (job_id,row_number,row_json,validation_status,validation_message,status) VALUES (?,?,?,?,?,'active')"
                )->execute([$jobId, $total, json_encode($data), $status, $msg]);
            } catch (\Throwable $e) {
                $this->db->prepare(
                    'INSERT INTO data_import_rows (job_id,row_number,row_json,validation_status,validation_message) VALUES (?,?,?,?,?)'
                )->execute([$jobId, $total, json_encode($data), $status, $msg]);
            }
        }
        return [$total, $valid, $invalid];
    }

    private function requiredHeaders(string $target): array
    {
        return [
            'suppliers' => ['company_name', 'contact_name', 'email'],
            'customers' => ['customer_name', 'licence_number'],
            'products' => ['name', 'sku'],
            'stock_batches' => ['product_sku', 'batch_number', 'expiry_date', 'quantity_available'],
            'training_matrix' => ['user_email', 'training_title', 'due_date'],
            'equipment_assets' => ['asset_name', 'asset_type', 'site'],
        ][$target] ?? [];
    }

    public function template(string $target): string
    {
        $headers = $this->requiredHeaders($target);
        $extra = ['notes'];
        return implode(',', array_merge($headers, $extra)) . "\n";
    }

    public function kpis(): array
    {
        return [
            'jobs' => (int)$this->db->query('SELECT COUNT(*) FROM data_import_jobs WHERE status<>"void"')->fetchColumn(),
            'failed' => (int)$this->db->query("SELECT COUNT(*) FROM data_import_jobs WHERE status='failed'")->fetchColumn(),
            'valid_rows' => (int)$this->db->query('SELECT COALESCE(SUM(valid_count),0) FROM data_import_jobs WHERE status<>"void"')->fetchColumn(),
            'invalid_rows' => (int)$this->db->query('SELECT COALESCE(SUM(invalid_count),0) FROM data_import_jobs WHERE status<>"void"')->fetchColumn(),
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
     * validated→imported marks staging complete (no live entity write).
     * draft→validated|failed reserved for re-validate edge; create() is primary path.
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Import job not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['imported', 'void'], true)) {
            return ['ok' => false, 'message' => "Import job is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }
        if ($to === 'imported' && (int)($row['invalid_count'] ?? 0) > 0) {
            return ['ok' => false, 'message' => 'Cannot mark imported while invalid rows remain.', 'from' => $from, 'to' => $to];
        }
        if ($to === 'validated' && (int)($row['invalid_count'] ?? 0) > 0) {
            return ['ok' => false, 'message' => 'Cannot mark validated while invalid rows remain.', 'from' => $from, 'to' => $to];
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($this->hasStatusChangedAt()) {
            $sets[] = 'status_changed_at=NOW()';
        }
        $params[] = $id;
        $this->db->prepare('UPDATE data_import_jobs SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        $msg = $to === 'imported'
            ? 'Marked imported (staged complete; live entity write not performed).'
            : 'Status advanced from ' . $from . ' to ' . $to . '.';
        return ['ok' => true, 'message' => $msg, 'from' => $from, 'to' => $to];
    }

    public function voidRecord(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Import job not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Import job is already void.'];
        }
        $result = SoftLifecycle::void(
            'data_import_jobs',
            $id,
            $reason,
            'Data Imports',
            'data_import',
            $row['job_number'] ?? ('#' . $id)
        );
        if ($result['ok']) {
            $this->voidRows($id, $reason);
        }
        return $result;
    }

    /** Soft-void child rows with parent job (never hard DELETE). */
    private function voidRows(int $jobId, string $reason): void
    {
        try {
            $hasTs = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='data_import_rows' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
            $ts = $hasTs ? ', status_changed_at=NOW()' : '';
            $this->db->prepare(
                "UPDATE data_import_rows SET status='void', void_reason=?{$ts}
                 WHERE job_id=? AND COALESCE(status,'active')<>'void'"
            )->execute([$reason ?: 'Parent data import job voided', $jobId]);
        } catch (\Throwable $e) {
        }
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for data import jobs. Use SoftLifecycle::void() with a mandatory reason.');
    }

    private function nextNumber(): string
    {
        $y = date('Y');
        $s = $this->db->prepare('SELECT job_number FROM data_import_jobs WHERE job_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["IMP-$y-%"]);
        $last = $s->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('IMP-%s-%04d', $y, $n);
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
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='data_import_jobs' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }
}
