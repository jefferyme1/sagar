<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

class User extends Model
{
    /** System roles (users.role enum). */
    public const ROLES = [
        'admin' => 'Admin',
        'rp' => 'Responsible Person (RP)',
        'deputy_rp' => 'Deputy RP',
        'qa' => 'QA',
        'warehouse' => 'Warehouse',
        'accounts' => 'Accounts',
        'viewer' => 'Viewer',
        'inspector' => 'Inspector',
        'manager' => 'Manager',
        'staff' => 'Staff',
    ];

    /** Short descriptions shown on user add/edit. */
    public const ROLE_DESCRIPTIONS = [
        'admin' => 'Full system access including users and permissions.',
        'rp' => 'Elevated QMS, e-sign and RP disposition authority.',
        'deputy_rp' => 'Same elevated QMS/e-sign template as RP; acts as deputy.',
        'qa' => 'Quality systems, training and document control.',
        'warehouse' => 'Stock, receiving, dispatch and premises operations.',
        'accounts' => 'Invoices, payments, VAT and statements.',
        'viewer' => 'Read-only across GDP compliance modules.',
        'inspector' => 'Read-only inspector overview; optional access end date.',
        'manager' => 'Operational oversight across trading and QMS.',
        'staff' => 'Day-to-day warehouse and order tasks.',
    ];

    public const STATUSES = [
        'active' => 'Active',
        'inactive' => 'Inactive',
        'void' => 'Void',
    ];

    /** active↔inactive. Void via SoftLifecycle (Phase 0g). */
    public const TRANSITIONS = [
        'active' => ['inactive'],
        'inactive' => ['active'],
    ];

    public const CREATE_STATUSES = [
        'active' => 'Active',
        'inactive' => 'Inactive',
    ];

    public function findByEmailActive(string $email): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function all(): array
    {
        return $this->db->query("SELECT * FROM users ORDER BY name")->fetchAll();
    }

    public function allNonAdminActive(): array
    {
        return $this->db->query(
            "SELECT id, name, email, role FROM users WHERE role != 'admin' AND status = 'active' ORDER BY name"
        )->fetchAll();
    }

    public function create(array $data): int
    {
        $hasUntil = $this->hasInspectorAccessUntilColumn();
        if ($hasUntil) {
            $stmt = $this->db->prepare(
                "INSERT INTO users (name, email, password, role, inspector_access_until, status, must_change_password, created_at) VALUES (?,?,?,?,?,?,?,NOW())"
            );
            $stmt->execute([
                $data['name'],
                $data['email'],
                $data['password'],
                $data['role'],
                ($data['inspector_access_until'] ?? null) ?: null,
                $data['status'],
                (int)($data['must_change_password'] ?? 1),
            ]);
        } else {
            $stmt = $this->db->prepare(
                "INSERT INTO users (name, email, password, role, status, must_change_password, created_at) VALUES (?,?,?,?,?,?,NOW())"
            );
            $stmt->execute([
                $data['name'],
                $data['email'],
                $data['password'],
                $data['role'],
                $data['status'],
                (int)($data['must_change_password'] ?? 1),
            ]);
        }
        return (int)$this->db->lastInsertId();
    }

    private function hasInspectorAccessUntilColumn(): bool
    {
        try {
            $n = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='inspector_access_until'"
            )->fetchColumn();
            return $n > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function update(int $id, array $data): void
    {
        $fields = [];
        $params = [];
        foreach ($data as $col => $val) {
            $fields[] = "{$col} = ?";
            $params[] = $val;
        }
        $params[] = $id;
        $this->db->prepare("UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?")->execute($params);
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete is disabled for users. Use SoftLifecycle::void.');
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
     * active↔inactive. Void via SoftLifecycle. Does not affect login session of other users.
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'User not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if ($from === 'void') {
            return ['ok' => false, 'message' => 'User is void; status cannot advance.', 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $sets = ['status=?'];
        $params = [$to];
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    public function voidRecord(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'User not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'User is already void.'];
        }
        return SoftLifecycle::void(
            'users',
            $id,
            $reason,
            'Users',
            'user',
            $row['email'] ?: ($row['name'] ?? ('#' . $id))
        );
    }

    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        if ($excludeId) {
            $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $excludeId]);
        } else {
            $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
        }
        return (bool)$stmt->fetchColumn();
    }

    public function paginate(int $page, int $perPage): array
    {
        $total  = (int)$this->db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $offset = max(0, ($page - 1) * $perPage);
        $stmt   = $this->db->query(
            "SELECT u.*,
                    (SELECT sp.site_name FROM user_site_assignments a
                     JOIN site_profiles sp ON sp.id = a.site_id
                     WHERE a.user_id = u.id AND a.status = 'active'
                     ORDER BY a.is_primary DESC, a.id ASC LIMIT 1) AS primary_site_name,
                    (SELECT COUNT(*) FROM user_site_assignments a2
                     WHERE a2.user_id = u.id AND a2.status = 'active') AS site_count
             FROM users u ORDER BY u.created_at DESC LIMIT {$perPage} OFFSET {$offset}"
        );
        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    /**
     * Verify a plaintext password against the stored hash for a given
     * user id (used by the Profile "change password" form to require
     * the user's current password before accepting a new one).
     */
    public function verifyPassword(int $id, string $plainPassword): bool
    {
        $stmt = $this->db->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $hash = $stmt->fetchColumn();
        return $hash && password_verify($plainPassword, $hash);
    }

    /**
     * Count of activity_log rows for this user (used by the Profile
     * "recent activity" panel).
     */
    public function recentActivity(int $id, int $limit = 10): array
    {
        $stmt = $this->db->prepare(
            "SELECT action, module, description, severity, created_at
             FROM activity_log WHERE user_id = ? ORDER BY created_at DESC LIMIT " . (int)$limit
        );
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }
}
