<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * IT / Portal Admin — backup register + developer access status workflows.
 */
class ItPortalAdmin extends Model
{
    public const CHANGE_TYPES = [
        'feature' => 'Feature',
        'bugfix' => 'Bugfix',
        'security' => 'Security',
        'config' => 'Configuration',
        'deployment' => 'Deployment',
        'data_fix' => 'Data Fix',
    ];

    public const ACCESS_STATUS = [
        'pending' => 'Pending',
        'active' => 'Active',
        'revoked' => 'Revoked',
        'expired' => 'Expired',
    ];

    /** pending→active→revoked|expired. SoftLifecycle revoke → revoked. */
    public const ACCESS_TRANSITIONS = [
        'pending' => ['active'],
        'active' => ['revoked', 'expired'],
        'revoked' => [],
        'expired' => [],
    ];

    public const ACCESS_CREATE_STATUSES = [
        'pending' => 'Pending',
    ];

    public const BACKUP_STATUS = [
        'scheduled' => 'Scheduled',
        'completed' => 'Completed',
        'failed' => 'Failed',
        'verified' => 'Verified',
        'void' => 'Void',
    ];

    /** scheduled→completed|failed→verified. Void via SoftLifecycle. */
    public const BACKUP_TRANSITIONS = [
        'scheduled' => ['completed', 'failed'],
        'completed' => ['verified'],
        'failed' => ['verified'],
        'verified' => [],
    ];

    public const BACKUP_CREATE_STATUSES = [
        'scheduled' => 'Scheduled',
        'completed' => 'Completed',
        'failed' => 'Failed',
    ];

    public function settings(): array
    {
        return $this->db->query('SELECT * FROM it_portal_settings ORDER BY id LIMIT 1')->fetch() ?: [];
    }

    public function changes(): array
    {
        return $this->db->query(
            'SELECT scl.*,u.name created_by_name FROM system_change_logs scl LEFT JOIN users u ON u.id=scl.created_by ORDER BY scl.change_date DESC,scl.id DESC LIMIT 100'
        )->fetchAll();
    }

    public function developerAccess(): array
    {
        return $this->db->query(
            'SELECT dal.*,u.name approved_by_name FROM developer_access_logs dal LEFT JOIN users u ON u.id=dal.approved_by ORDER BY dal.access_start DESC,dal.id DESC'
        )->fetchAll();
    }

    public function findDeveloperAccess(int $id): ?array
    {
        $s = $this->db->prepare(
            'SELECT dal.*,u.name approved_by_name FROM developer_access_logs dal LEFT JOIN users u ON u.id=dal.approved_by WHERE dal.id=?'
        );
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function backups(): array
    {
        return $this->db->query(
            "SELECT br.*,u.name verified_by_name FROM backup_register br
             LEFT JOIN users u ON u.id=br.verified_by
             WHERE COALESCE(br.status,'completed')<>'void'
             ORDER BY br.backup_date DESC,br.id DESC"
        )->fetchAll();
    }

    public function findBackup(int $id): ?array
    {
        $s = $this->db->prepare(
            'SELECT br.*,u.name verified_by_name FROM backup_register br LEFT JOIN users u ON u.id=br.verified_by WHERE br.id=?'
        );
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function users(): array
    {
        return $this->db->query('SELECT id,name FROM users ORDER BY name')->fetchAll();
    }

    public function createChange(array $d, int $by): int
    {
        $s = $this->db->prepare(
            'INSERT INTO system_change_logs (change_number,change_date,change_type,title,description,modules_affected,risk_level,test_evidence,approved_by,approval_date,status,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $s->execute([
            $this->nextNumber('CHG', 'system_change_logs', 'change_number'),
            $d['change_date'], $d['change_type'], $d['title'], $d['description'],
            $d['modules_affected'] ?: null, $d['risk_level'], $d['test_evidence'] ?: null,
            $d['approved_by'] ?: null, $d['approval_date'] ?: null, $d['status'], $by,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function createDeveloperAccess(array $d, int $by): int
    {
        $status = $d['status'] ?? 'pending';
        if (!isset(self::ACCESS_CREATE_STATUSES[$status])) {
            $status = 'pending';
        }
        if ($this->hasDeveloperStatusChangedAt()) {
            $s = $this->db->prepare(
                'INSERT INTO developer_access_logs (developer_name,company,access_reason,access_start,access_end,approved_by,approval_notes,access_scope,status,status_changed_at,created_by) VALUES (?,?,?,?,?,?,?,?,?,NOW(),?)'
            );
            $s->execute([
                $d['developer_name'], $d['company'] ?: null, $d['access_reason'], $d['access_start'],
                $d['access_end'] ?: null, $d['approved_by'] ?: null, $d['approval_notes'] ?: null,
                $d['access_scope'] ?: null, $status, $by,
            ]);
        } else {
            $s = $this->db->prepare(
                'INSERT INTO developer_access_logs (developer_name,company,access_reason,access_start,access_end,approved_by,approval_notes,access_scope,status,created_by) VALUES (?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $d['developer_name'], $d['company'] ?: null, $d['access_reason'], $d['access_start'],
                $d['access_end'] ?: null, $d['approved_by'] ?: null, $d['approval_notes'] ?: null,
                $d['access_scope'] ?: null, $status, $by,
            ]);
        }
        return (int)$this->db->lastInsertId();
    }

    public function createBackup(array $d, int $by): int
    {
        $status = $d['status'] ?? 'scheduled';
        if (!isset(self::BACKUP_CREATE_STATUSES[$status])) {
            $status = 'scheduled';
        }
        if ($this->hasBackupStatusChangedAt()) {
            $s = $this->db->prepare(
                'INSERT INTO backup_register (backup_number,backup_date,backup_type,storage_location,file_reference,status,status_changed_at,verified_by,verified_date,restore_tested,notes,created_by) VALUES (?,?,?,?,?,?,NOW(),?,?,?,?,?)'
            );
            $s->execute([
                $this->nextNumber('BKP', 'backup_register', 'backup_number'),
                $d['backup_date'], $d['backup_type'], $d['storage_location'], $d['file_reference'] ?: null,
                $status, $d['verified_by'] ?: null, $d['verified_date'] ?: null,
                !empty($d['restore_tested']) ? 1 : 0, $d['notes'] ?: null, $by,
            ]);
        } else {
            $s = $this->db->prepare(
                'INSERT INTO backup_register (backup_number,backup_date,backup_type,storage_location,file_reference,status,verified_by,verified_date,restore_tested,notes,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $this->nextNumber('BKP', 'backup_register', 'backup_number'),
                $d['backup_date'], $d['backup_type'], $d['storage_location'], $d['file_reference'] ?: null,
                $status, $d['verified_by'] ?: null, $d['verified_date'] ?: null,
                !empty($d['restore_tested']) ? 1 : 0, $d['notes'] ?: null, $by,
            ]);
        }
        return (int)$this->db->lastInsertId();
    }

    public function kpis(): array
    {
        return [
            'changes' => (int)$this->db->query('SELECT COUNT(*) FROM system_change_logs')->fetchColumn(),
            'active_developer_access' => (int)$this->db->query("SELECT COUNT(*) FROM developer_access_logs WHERE status='active'")->fetchColumn(),
            'backup_failures' => (int)$this->db->query(
                "SELECT COUNT(*) FROM backup_register WHERE status='failed'"
            )->fetchColumn(),
            'restore_tested' => (int)$this->db->query(
                "SELECT COUNT(*) FROM backup_register WHERE restore_tested=1 AND COALESCE(status,'completed')<>'void'"
            )->fetchColumn(),
        ];
    }

    /** @return list<string> */
    public function allowedNextBackupStatuses(string $from, ?array $row = null): array
    {
        return self::BACKUP_TRANSITIONS[$from] ?? [];
    }

    public function isAllowedBackupStatusChange(string $from, string $to, ?array $row = null): bool
    {
        if ($from === $to) {
            return true;
        }
        return in_array($to, $this->allowedNextBackupStatuses($from, $row), true);
    }

    /**
     * scheduled→completed|failed→verified.
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceBackupStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->findBackup($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Backup record not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if ($from === 'verified') {
            return ['ok' => false, 'message' => 'Backup is verified; status cannot advance.', 'from' => $from, 'to' => null];
        }
        if ($from === 'void') {
            return ['ok' => false, 'message' => 'Backup is void; status cannot advance.', 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextBackupStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($this->hasBackupStatusChangedAt()) {
            $sets[] = 'status_changed_at=NOW()';
        }
        if ($to === 'verified' && $by > 0) {
            $sets[] = 'verified_by=?';
            $params[] = $by;
            $sets[] = 'verified_date=CURDATE()';
        }
        $params[] = $id;
        $this->db->prepare('UPDATE backup_register SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Backup status advanced from ' . $from . ' to ' . $to . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    /** @return list<string> */
    public function allowedNextAccessStatuses(string $from, ?array $row = null): array
    {
        // revoked is SoftLifecycle-only (needs reason); expire via advance.
        $next = self::ACCESS_TRANSITIONS[$from] ?? [];
        return array_values(array_filter($next, static fn($s) => $s !== 'revoked'));
    }

    public function isAllowedAccessStatusChange(string $from, string $to, ?array $row = null): bool
    {
        if ($from === $to) {
            return true;
        }
        if ($to === 'revoked') {
            return false; // SoftLifecycle only
        }
        return in_array($to, $this->allowedNextAccessStatuses($from, $row), true);
    }

    /**
     * pending→active→expired. SoftLifecycle revoke for revoked.
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceAccessStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->findDeveloperAccess($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Developer access record not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['revoked', 'expired'], true)) {
            return ['ok' => false, 'message' => "Access is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        if ($to === 'revoked') {
            return ['ok' => false, 'message' => 'Use revoke with a mandatory reason.', 'from' => $from, 'to' => $to];
        }
        if (!in_array($to, $this->allowedNextAccessStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($this->hasDeveloperStatusChangedAt()) {
            $sets[] = 'status_changed_at=NOW()';
        }
        if ($to === 'active' && $by > 0 && empty($row['approved_by'])) {
            $sets[] = 'approved_by=?';
            $params[] = $by;
        }
        $params[] = $id;
        $this->db->prepare('UPDATE developer_access_logs SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Access status advanced from ' . $from . ' to ' . $to . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    /** Soft revoke — terminal revoked. */
    public function revokeDeveloperAccess(int $id, string $reason): array
    {
        $row = $this->findDeveloperAccess($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Developer access record not found.'];
        }
        if (($row['status'] ?? '') === 'revoked') {
            return ['ok' => false, 'message' => 'Access is already revoked.'];
        }
        if (($row['status'] ?? '') === 'expired') {
            return ['ok' => false, 'message' => 'Access is expired; cannot revoke.'];
        }
        return SoftLifecycle::transition(
            'developer_access_logs',
            $id,
            'void',
            'revoked',
            $reason,
            'IT / Portal Admin',
            'developer_access',
            $row['developer_name'] ?? ('#' . $id)
        );
    }

    /** SoftLifecycle void for backup register entries. */
    public function voidBackup(int $id, string $reason): array
    {
        $row = $this->findBackup($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Backup record not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Backup is already void.'];
        }
        return SoftLifecycle::void(
            'backup_register',
            $id,
            $reason,
            'IT / Portal Admin',
            'backup_register',
            $row['backup_number'] ?? ('#' . $id)
        );
    }

    public function deleteBackup(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for backup register. Use SoftLifecycle::void() with a mandatory reason.');
    }

    private function nextNumber(string $prefix, string $table, string $col): string
    {
        $y = date('Y');
        $s = $this->db->prepare("SELECT {$col} FROM {$table} WHERE {$col} LIKE ? ORDER BY id DESC LIMIT 1");
        $s->execute(["$prefix-$y-%"]);
        $last = $s->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('%s-%s-%04d', $prefix, $y, $n);
    }

    private function hasBackupStatusChangedAt(): bool
    {
        static $has = null;
        if ($has !== null) {
            return $has;
        }
        try {
            $has = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='backup_register' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }

    private function hasDeveloperStatusChangedAt(): bool
    {
        static $has = null;
        if ($has !== null) {
            return $has;
        }
        try {
            $has = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='developer_access_logs' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }
}
