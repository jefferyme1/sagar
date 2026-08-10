<?php
namespace App\Models;

use App\Core\Model;
use App\Helpers\SecretVault;
use App\Services\SoftLifecycle;

/**
 * Encrypted credential vault metadata. Never log plaintext secrets.
 * Soft void/revoke → revoked via SoftLifecycle transition.
 */
class SecureCredential extends Model
{
    public const SERVICES = [
        'xero' => 'Xero',
        'quickbooks' => 'QuickBooks',
        'smtp' => 'SMTP Email',
        'supplier_portal' => 'Supplier Web Portal',
        'cold_chain_api' => 'Cold-chain API',
        'ai_api' => 'AI / LLM API',
        'other' => 'Other',
    ];

    public const ENVS = [
        'sandbox' => 'Sandbox',
        'production' => 'Production',
        'staging' => 'Staging',
        'development' => 'Development',
    ];

    public const STATUS = [
        'placeholder' => 'Placeholder Only',
        'configured' => 'Configured',
        'rotation_due' => 'Rotation Due',
        'disabled' => 'Disabled',
        'revoked' => 'Revoked',
    ];

    /** Forward/side paths. Soft void/revoke → revoked. No secret values in audit. */
    public const TRANSITIONS = [
        'placeholder' => ['configured', 'disabled', 'revoked'],
        'configured' => ['rotation_due', 'disabled', 'revoked'],
        'rotation_due' => ['configured', 'disabled', 'revoked'],
        'disabled' => ['placeholder', 'configured', 'revoked'],
        'revoked' => [],
    ];

    public const CREATE_STATUSES = [
        'placeholder' => 'Placeholder Only',
        'configured' => 'Configured',
    ];

    public function rows(): array
    {
        return $this->db->query(
            'SELECT sc.*,cu.name created_by_name,uu.name updated_by_name
             FROM secure_credentials sc
             LEFT JOIN users cu ON cu.id=sc.created_by
             LEFT JOIN users uu ON uu.id=sc.updated_by
             ORDER BY sc.service_type,sc.credential_name'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare(
            'SELECT sc.*,cu.name created_by_name,uu.name updated_by_name
             FROM secure_credentials sc
             LEFT JOIN users cu ON cu.id=sc.created_by
             LEFT JOIN users uu ON uu.id=sc.updated_by
             WHERE sc.id=?'
        );
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function create(array $d, int $by): int
    {
        $secret = !empty($d['secret_placeholder'])
            ? SecretVault::encrypt($d['secret_placeholder'])
            : ['fingerprint' => null, 'ciphertext' => null, 'nonce' => null];
        $status = $d['status'] ?? 'placeholder';
        if (!isset(self::CREATE_STATUSES[$status])) {
            $status = 'placeholder';
        }
        $hasChangedAt = $this->hasStatusChangedAt();
        if ($hasChangedAt) {
            $s = $this->db->prepare(
                'INSERT INTO secure_credentials (credential_name,service_type,environment,public_identifier,secret_fingerprint,encrypted_secret,secret_nonce,encryption_hint,status,status_changed_at,last_rotated_at,rotation_due_date,access_notes,created_by,updated_by) VALUES (?,?,?,?,?,?,?,?,?,NOW(),?,?,?,?,?)'
            );
            $s->execute([
                $d['credential_name'], $d['service_type'], $d['environment'], $d['public_identifier'] ?: null,
                $secret['fingerprint'], $secret['ciphertext'], $secret['nonce'], $d['encryption_hint'] ?: null,
                $status, $d['last_rotated_at'] ?: null, $d['rotation_due_date'] ?: null, $d['access_notes'] ?: null, $by, $by,
            ]);
        } else {
            $s = $this->db->prepare(
                'INSERT INTO secure_credentials (credential_name,service_type,environment,public_identifier,secret_fingerprint,encrypted_secret,secret_nonce,encryption_hint,status,last_rotated_at,rotation_due_date,access_notes,created_by,updated_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $d['credential_name'], $d['service_type'], $d['environment'], $d['public_identifier'] ?: null,
                $secret['fingerprint'], $secret['ciphertext'], $secret['nonce'], $d['encryption_hint'] ?: null,
                $status, $d['last_rotated_at'] ?: null, $d['rotation_due_date'] ?: null, $d['access_notes'] ?: null, $by, $by,
            ]);
        }
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d, int $by): void
    {
        $old = $this->find($id);
        $hash = $old['secret_fingerprint'] ?? null;
        $cipher = $old['encrypted_secret'] ?? null;
        $nonce = $old['secret_nonce'] ?? null;
        if (!empty($d['secret_placeholder'])) {
            $secret = SecretVault::encrypt($d['secret_placeholder']);
            $hash = $secret['fingerprint'];
            $cipher = $secret['ciphertext'];
            $nonce = $secret['nonce'];
        }
        // Status preserved here; advanceStatus owns transitions (form posts current only).
        $status = $d['status'] ?? ($old['status'] ?? 'placeholder');
        if ($old && !$this->isAllowedStatusChange((string)$old['status'], (string)$status, $old)) {
            $status = $old['status'];
        }
        $this->db->prepare(
            'UPDATE secure_credentials SET credential_name=?,service_type=?,environment=?,public_identifier=?,secret_fingerprint=?,encrypted_secret=?,secret_nonce=?,encryption_hint=?,status=?,last_rotated_at=?,rotation_due_date=?,access_notes=?,updated_by=? WHERE id=?'
        )->execute([
            $d['credential_name'], $d['service_type'], $d['environment'], $d['public_identifier'] ?: null,
            $hash, $cipher, $nonce, $d['encryption_hint'] ?: null, $status,
            $d['last_rotated_at'] ?: null, $d['rotation_due_date'] ?: null, $d['access_notes'] ?: null, $by, $id,
        ]);
    }

    public function reveal(int $id, int $user): ?string
    {
        $row = $this->find($id);
        if (!$row) {
            return null;
        }
        if (in_array((string)($row['status'] ?? ''), ['disabled', 'revoked'], true)) {
            $this->logAccess($id, $user, 'reveal_blocked', 'Reveal blocked for disabled/revoked credential; secret not exposed.');
            return null;
        }
        $secret = SecretVault::decrypt($row['encrypted_secret'] ?? null, $row['secret_nonce'] ?? null);
        // Notes never include secret values.
        $this->logAccess($id, $user, $secret === null ? 'reveal_failed' : 'revealed', 'Secret reveal requested from supplier portal workflow');
        return $secret;
    }

    public function accessLogs(int $id = 0): array
    {
        if ($id) {
            $s = $this->db->prepare(
                'SELECT l.*,u.name user_name FROM secure_credential_access_log l
                 LEFT JOIN users u ON u.id=l.user_id WHERE credential_id=? ORDER BY l.created_at DESC LIMIT 100'
            );
            $s->execute([$id]);
            return $s->fetchAll();
        }
        return $this->db->query(
            'SELECT l.*,u.name user_name,sc.credential_name FROM secure_credential_access_log l
             LEFT JOIN users u ON u.id=l.user_id
             LEFT JOIN secure_credentials sc ON sc.id=l.credential_id
             ORDER BY l.created_at DESC LIMIT 100'
        )->fetchAll();
    }

    public function logAccess(int $id, int $user, string $action, string $notes = ''): void
    {
        $this->db->prepare(
            'INSERT INTO secure_credential_access_log (credential_id,user_id,action,notes) VALUES (?,?,?,?)'
        )->execute([$id, $user, $action, $notes ?: null]);
    }

    public function kpis(): array
    {
        return [
            'total' => (int)$this->db->query("SELECT COUNT(*) FROM secure_credentials WHERE status<>'revoked'")->fetchColumn(),
            'production' => (int)$this->db->query("SELECT COUNT(*) FROM secure_credentials WHERE environment='production' AND status NOT IN ('disabled','revoked')")->fetchColumn(),
            'rotation_due' => (int)$this->db->query("SELECT COUNT(*) FROM secure_credentials WHERE rotation_due_date IS NOT NULL AND rotation_due_date<=DATE_ADD(CURDATE(),INTERVAL 30 DAY) AND status NOT IN ('disabled','revoked')")->fetchColumn(),
            'placeholders' => (int)$this->db->query("SELECT COUNT(*) FROM secure_credentials WHERE status='placeholder'")->fetchColumn(),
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
            return ['ok' => false, 'message' => 'Credential not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if ($from === 'revoked') {
            return ['ok' => false, 'message' => 'Credential is revoked; status cannot advance.', 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($this->hasStatusChangedAt()) {
            $sets[] = 'status_changed_at=NOW()';
        }
        if ($by > 0) {
            $sets[] = 'updated_by=?';
            $params[] = $by;
        }
        $params[] = $id;
        $this->db->prepare('UPDATE secure_credentials SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        $this->logAccess($id, $by, 'status_advance', "Status {$from} → {$to} (metadata only; secret not exposed)");

        return [
            'ok' => true,
            'message' => 'Status advanced from ' . $from . ' to ' . $to . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    /** Soft void/revoke — terminal revoked (no 'void' enum value). Never logs secret. */
    public function voidRecord(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Credential not found.'];
        }
        if (($row['status'] ?? '') === 'revoked') {
            return ['ok' => false, 'message' => 'Credential is already revoked.'];
        }
        $result = SoftLifecycle::transition(
            'secure_credentials',
            $id,
            'void',
            'revoked',
            $reason,
            'Secure Credentials',
            'secure_credential',
            $row['credential_name'] ?? ('#' . $id)
        );
        if ($result['ok']) {
            $this->logAccess($id, (int)(\App\Core\Session::get('user_id') ?: 0), 'revoked', 'Credential revoked (soft void); secret retained encrypted, never logged.');
        }
        return $result;
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for secure credentials. Use SoftLifecycle revoke/void with a mandatory reason.');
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
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='secure_credentials' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }
}
