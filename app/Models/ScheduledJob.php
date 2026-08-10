<?php
namespace App\Models;

use App\Core\Model;

/**
 * Cron/scheduler definitions + dry-run logs. No SoftLifecycle void (disabled is terminal-ish).
 * active↔paused; active|paused→disabled; disabled→active.
 */
class ScheduledJob extends Model
{
    public const TYPES = [
        'email_reminders' => 'Email Reminders',
        'cold_chain_import' => 'Cold-chain Import',
        'accounting_sync' => 'Accounting Sync',
        'backup_check' => 'Backup Check',
        'dashboard_snapshot' => 'Dashboard Snapshot',
        'custom' => 'Custom',
    ];

    public const STATUS = [
        'active' => 'Active',
        'paused' => 'Paused',
        'disabled' => 'Disabled',
    ];

    public const RUN_STATUS = [
        'dry_run' => 'Dry Run',
        'success' => 'Success',
        'failed' => 'Failed',
        'skipped' => 'Skipped',
    ];

    public const TRANSITIONS = [
        'active' => ['paused', 'disabled'],
        'paused' => ['active', 'disabled'],
        'disabled' => ['active'],
    ];

    public const CREATE_STATUSES = [
        'active' => 'Active',
        'paused' => 'Paused',
    ];

    public function jobs(): array
    {
        return $this->db->query(
            'SELECT sj.*,u.name created_by_name FROM scheduled_jobs sj LEFT JOIN users u ON u.id=sj.created_by ORDER BY sj.next_run_at ASC,sj.id DESC'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM scheduled_jobs WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function runs(int $jobId = 0): array
    {
        if ($jobId) {
            $s = $this->db->prepare('SELECT * FROM scheduled_job_runs WHERE job_id=? ORDER BY started_at DESC LIMIT 100');
            $s->execute([$jobId]);
            return $s->fetchAll();
        }
        return $this->db->query(
            'SELECT r.*,j.job_name,j.job_type FROM scheduled_job_runs r LEFT JOIN scheduled_jobs j ON j.id=r.job_id ORDER BY r.started_at DESC LIMIT 100'
        )->fetchAll();
    }

    public function create(array $d, int $by): int
    {
        $status = $d['status'] ?? 'active';
        if (!isset(self::CREATE_STATUSES[$status])) {
            $status = 'active';
        }
        if ($this->hasJobStatusChangedAt()) {
            $s = $this->db->prepare(
                'INSERT INTO scheduled_jobs (job_number,job_name,job_type,frequency_cron,next_run_at,status,status_changed_at,handler,config_json,notes,created_by) VALUES (?,?,?,?,?,?,NOW(),?,?,?,?)'
            );
            $s->execute([
                $this->nextNumber(), $d['job_name'], $d['job_type'], $d['frequency_cron'], $d['next_run_at'] ?: null,
                $status, $d['handler'] ?: null, $d['config_json'] ?: null, $d['notes'] ?: null, $by,
            ]);
        } else {
            $s = $this->db->prepare(
                'INSERT INTO scheduled_jobs (job_number,job_name,job_type,frequency_cron,next_run_at,status,handler,config_json,notes,created_by) VALUES (?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $this->nextNumber(), $d['job_name'], $d['job_type'], $d['frequency_cron'], $d['next_run_at'] ?: null,
                $status, $d['handler'] ?: null, $d['config_json'] ?: null, $d['notes'] ?: null, $by,
            ]);
        }
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $row = $this->find($id);
        $status = (string)($row['status'] ?? 'active');
        // Preserve status on form edit; advanceStatus owns transitions.
        if (!empty($d['status']) && isset(self::STATUS[$d['status']])) {
            if ($this->isAllowedStatusChange($status, (string)$d['status'], $row)) {
                $status = $d['status'];
            }
        }
        $this->db->prepare(
            'UPDATE scheduled_jobs SET job_name=?,job_type=?,frequency_cron=?,next_run_at=?,status=?,handler=?,config_json=?,notes=? WHERE id=?'
        )->execute([
            $d['job_name'], $d['job_type'], $d['frequency_cron'], $d['next_run_at'] ?: null, $status,
            $d['handler'] ?: null, $d['config_json'] ?: null, $d['notes'] ?: null, $id,
        ]);
    }

    public function dryRun(int $id, int $by): int
    {
        $job = $this->find($id);
        if (!$job) {
            throw new \RuntimeException('Job not found.');
        }
        $msg = $this->dryRunMessage($job);
        if ($this->hasRunStatusChangedAt()) {
            $s = $this->db->prepare(
                'INSERT INTO scheduled_job_runs (job_id,status,status_changed_at,started_at,finished_at,records_processed,message,created_by) VALUES (?,?,NOW(),NOW(),NOW(),?,?,?)'
            );
            $s->execute([$id, 'dry_run', 0, $msg, $by]);
        } else {
            $s = $this->db->prepare(
                'INSERT INTO scheduled_job_runs (job_id,status,started_at,finished_at,records_processed,message,created_by) VALUES (?,?,NOW(),NOW(),?,?,?)'
            );
            $s->execute([$id, 'dry_run', 0, $msg, $by]);
        }
        return (int)$this->db->lastInsertId();
    }

    public function kpis(): array
    {
        return [
            'active' => (int)$this->db->query("SELECT COUNT(*) FROM scheduled_jobs WHERE status='active'")->fetchColumn(),
            'paused' => (int)$this->db->query("SELECT COUNT(*) FROM scheduled_jobs WHERE status='paused'")->fetchColumn(),
            'failed_runs' => (int)$this->db->query("SELECT COUNT(*) FROM scheduled_job_runs WHERE status='failed'")->fetchColumn(),
            'due_now' => (int)$this->db->query("SELECT COUNT(*) FROM scheduled_jobs WHERE next_run_at IS NOT NULL AND next_run_at<=NOW() AND status='active'")->fetchColumn(),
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
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Job not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($this->hasJobStatusChangedAt()) {
            $sets[] = 'status_changed_at=NOW()';
        }
        $params[] = $id;
        $this->db->prepare('UPDATE scheduled_jobs SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status advanced from ' . $from . ' to ' . $to . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    private function dryRunMessage(array $job): string
    {
        return "Dry-run only: {$job['job_type']} handler {$job['handler']} would execute according to {$job['frequency_cron']}. No external API/email/backup action was performed.";
    }

    private function nextNumber(): string
    {
        $y = date('Y');
        $s = $this->db->prepare('SELECT job_number FROM scheduled_jobs WHERE job_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["JOB-$y-%"]);
        $last = $s->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('JOB-%s-%04d', $y, $n);
    }

    private function hasJobStatusChangedAt(): bool
    {
        static $has = null;
        if ($has !== null) {
            return $has;
        }
        try {
            $has = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='scheduled_jobs' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }

    private function hasRunStatusChangedAt(): bool
    {
        static $has = null;
        if ($has !== null) {
            return $has;
        }
        try {
            $has = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='scheduled_job_runs' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }
}
