<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Electronic signature profiles — active→expired; SoftLifecycle revoke → revoked.
 * Auth (verifyPhrase / activeForUser) always requires status=active; never weaken.
 */
class ElectronicSignature extends Model
{
    public const PURPOSES = [
        'sop_signoff' => 'SOP Signoff',
        'approval' => 'Approval',
        'review' => 'Review',
        'closure' => 'Closure',
        'other' => 'Other',
    ];

    public const STATUS = [
        'active' => 'Active',
        'revoked' => 'Revoked',
        'expired' => 'Expired',
    ];

    /** Alias used by views/controllers mirroring other modules. */
    public const STATUSES = self::STATUS;

    /** active→expired. SoftLifecycle revoke → revoked (terminal). */
    public const TRANSITIONS = [
        'active' => ['expired'],
        'expired' => [],
        'revoked' => [],
    ];

    public const CREATE_STATUSES = [
        'active' => 'Active',
    ];

    public function signatures(): array
    {
        return $this->db->query(
            'SELECT es.*,u.name user_name FROM electronic_signatures es LEFT JOIN users u ON u.id=es.user_id ORDER BY u.name, es.created_at DESC'
        )->fetchAll();
    }

    public function approvals(): array
    {
        return $this->db->query(
            "SELECT al.*,u.name user_name FROM approval_signatures al
             LEFT JOIN users u ON u.id=al.user_id
             WHERE COALESCE(al.status,'active')<>'void'
             ORDER BY al.signed_at DESC LIMIT 200"
        )->fetchAll();
    }

    public function users(): array
    {
        return $this->db->query('SELECT id,name,email FROM users ORDER BY name')->fetchAll();
    }

    public function findSignature(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM electronic_signatures WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function createSignature(array $d, int $by): int
    {
        $hash = password_hash($d['signature_phrase'], PASSWORD_DEFAULT);
        $status = $d['status'] ?? 'active';
        if (!isset(self::CREATE_STATUSES[$status])) {
            $status = 'active';
        }
        $s = $this->db->prepare(
            'INSERT INTO electronic_signatures (user_id,signature_label,signature_hash,purpose,status,created_by) VALUES (?,?,?,?,?,?)'
        );
        $s->execute([$d['user_id'], $d['signature_label'], $hash, $d['purpose'], $status, $by]);
        return (int)$this->db->lastInsertId();
    }

    public function updateSignature(int $id, array $d): void
    {
        $row = $this->findSignature($id);
        if (!$row) {
            return;
        }
        // Status preserved here; advanceStatus / SoftLifecycle revoke own transitions.
        $status = $row['status'] ?? 'active';
        $hash = $row['signature_hash'];
        if (!empty($d['signature_phrase'])) {
            $hash = password_hash($d['signature_phrase'], PASSWORD_DEFAULT);
        }
        $this->db->prepare(
            'UPDATE electronic_signatures SET user_id=?,signature_label=?,signature_hash=?,purpose=?,status=? WHERE id=?'
        )->execute([$d['user_id'], $d['signature_label'], $hash, $d['purpose'], $status, $id]);
    }

    public function createApproval(array $d, int $by): int
    {
        $notes = trim((string)($d['notes'] ?? ''));
        $role = (string)($d['role_at_signing'] ?? '');
        $hash = trim((string)($d['content_hash'] ?? ''));
        $version = trim((string)($d['record_version'] ?? ''));
        $meaningCode = trim((string)($d['meaning_code'] ?? ''));

        try {
            $s = $this->db->prepare(
                "INSERT INTO approval_signatures
                    (record_type,record_id,approval_context,user_id,signature_id,meaning,meaning_code,content_hash,record_version,role_at_signing,signed_at,ip_address,user_agent,notes,status)
                 VALUES (?,?,?,?,?,?,?,?,?,?,NOW(),?,?,?,'active')"
            );
            $s->execute([
                $d['record_type'],
                $d['record_id'] ?: null,
                $d['approval_context'],
                $d['user_id'] ?: $by,
                $d['signature_id'] ?: null,
                $d['meaning'],
                $meaningCode !== '' ? $meaningCode : null,
                $hash !== '' ? $hash : null,
                $version !== '' ? $version : null,
                $role !== '' ? $role : null,
                $this->ip(),
                substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
                $notes ?: null,
            ]);
        } catch (\Throwable $e) {
            // Pre-migration fallback — embed binding metadata in notes.
            if ($hash !== '') {
                $notes = trim($notes . "\n[content_hash={$hash}]");
            }
            if ($version !== '') {
                $notes = trim($notes . "\n[record_version={$version}]");
            }
            if ($role !== '') {
                $notes = trim($notes . "\n[role_at_signing={$role}; authenticated=1]");
            }
            if ($meaningCode !== '') {
                $notes = trim($notes . "\n[meaning_code={$meaningCode}]");
            }
            try {
                $s = $this->db->prepare(
                    "INSERT INTO approval_signatures (record_type,record_id,approval_context,user_id,signature_id,meaning,signed_at,ip_address,user_agent,notes,status) VALUES (?,?,?,?,?,?,NOW(),?,?,?,'active')"
                );
                $s->execute([
                    $d['record_type'],
                    $d['record_id'] ?: null,
                    $d['approval_context'],
                    $d['user_id'] ?: $by,
                    $d['signature_id'] ?: null,
                    $d['meaning'],
                    $this->ip(),
                    substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
                    $notes ?: null,
                ]);
            } catch (\Throwable $e2) {
                $s = $this->db->prepare(
                    'INSERT INTO approval_signatures (record_type,record_id,approval_context,user_id,signature_id,meaning,signed_at,ip_address,user_agent,notes) VALUES (?,?,?,?,?,?,NOW(),?,?,?)'
                );
                $s->execute([
                    $d['record_type'],
                    $d['record_id'] ?: null,
                    $d['approval_context'],
                    $d['user_id'] ?: $by,
                    $d['signature_id'] ?: null,
                    $d['meaning'],
                    $this->ip(),
                    substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
                    $notes ?: null,
                ]);
            }
        }
        return (int)$this->db->lastInsertId();
    }

    /** Active signature profiles for a user (optional purpose filter). */
    public function activeForUser(int $userId, ?string $purpose = null): array
    {
        $sql = "SELECT id, signature_label, purpose, status FROM electronic_signatures WHERE user_id=? AND status='active'";
        $params = [$userId];
        if ($purpose) {
            $sql .= ' AND (purpose=? OR purpose=\'other\')';
            $params[] = $purpose;
        }
        $sql .= ' ORDER BY signature_label';
        $s = $this->db->prepare($sql);
        $s->execute($params);
        return $s->fetchAll();
    }

    /** Verify signature phrase against stored hash. Only active profiles authenticate. */
    public function verifyPhrase(int $signatureId, string $phrase): bool
    {
        $row = $this->findSignature($signatureId);
        if (!$row || ($row['status'] ?? '') !== 'active') {
            return false;
        }
        return password_verify($phrase, (string)$row['signature_hash']);
    }

    public function kpis(): array
    {
        return [
            'active' => (int)$this->db->query("SELECT COUNT(*) FROM electronic_signatures WHERE status='active'")->fetchColumn(),
            'users' => (int)$this->db->query('SELECT COUNT(DISTINCT user_id) FROM electronic_signatures')->fetchColumn(),
            'approvals' => (int)$this->db->query("SELECT COUNT(*) FROM approval_signatures WHERE COALESCE(status,'active')<>'void'")->fetchColumn(),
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
     * active→expired. SoftLifecycle revoke for revoked.
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->findSignature($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Signature profile not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if ($from === 'revoked') {
            return ['ok' => false, 'message' => 'Signature is revoked; status cannot advance.', 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($this->hasStatusChangedAt()) {
            $sets[] = 'status_changed_at=NOW()';
        }
        $params[] = $id;
        $this->db->prepare('UPDATE electronic_signatures SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUS[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    /** Soft revoke — terminal revoked. Hash retained; verifyPhrase still rejects. */
    public function voidRecord(int $id, string $reason): array
    {
        $row = $this->findSignature($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Signature profile not found.'];
        }
        if (($row['status'] ?? '') === 'revoked') {
            return ['ok' => false, 'message' => 'Signature is already revoked.'];
        }
        return SoftLifecycle::transition(
            'electronic_signatures',
            $id,
            'void',
            'revoked',
            $reason,
            'Electronic Signatures',
            'electronic_signature',
            $row['signature_label'] ?? ('#' . $id)
        );
    }

    /** Soft-void an approval signature evidence row (never hard delete). */
    public function voidApproval(int $id, string $reason): array
    {
        $s = $this->db->prepare('SELECT * FROM approval_signatures WHERE id=?');
        $s->execute([$id]);
        $row = $s->fetch(\PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => false, 'message' => 'Approval signature not found.'];
        }
        if (($row['status'] ?? 'active') === 'void') {
            return ['ok' => false, 'message' => 'Approval signature is already void.'];
        }
        $ref = ($row['record_type'] ?? 'record') . '#' . ($row['record_id'] ?? $id);
        return SoftLifecycle::void(
            'approval_signatures',
            $id,
            $reason,
            'Electronic Signatures',
            'approval_signature',
            $ref
        );
    }

    public function deleteApproval(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for approval signatures. Use SoftLifecycle::void() with a mandatory reason.');
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for electronic signatures. Use SoftLifecycle revoke with a mandatory reason.');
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
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='electronic_signatures' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }

    private function ip(): ?string
    {
        return $_SERVER['REMOTE_ADDR'] ?? null;
    }
}
