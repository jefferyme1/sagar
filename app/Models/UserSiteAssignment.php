<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Staff ↔ Site assignment — one user, many sites (role_at_site snapshot).
 * Global users.role remains the system role; this is site membership.
 */
class UserSiteAssignment extends Model
{
    public const ROLES = [
        'admin' => 'Admin',
        'rp' => 'Responsible Person',
        'deputy_rp' => 'Deputy RP',
        'qa' => 'QA',
        'warehouse' => 'Warehouse',
        'accounts' => 'Accounts',
        'viewer' => 'Viewer',
        'inspector' => 'Inspector',
        'manager' => 'Manager',
        'staff' => 'Staff',
    ];

    public const STATUSES = [
        'active' => 'Active',
        'suspended' => 'Suspended',
        'void' => 'Void',
    ];

    /** active↔suspended. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'active' => ['suspended'],
        'suspended' => ['active'],
    ];

    public const CREATE_STATUSES = [
        'active' => 'Active',
        'suspended' => 'Suspended',
    ];

    public function find(int $id): ?array
    {
        $s = $this->db->prepare(
            "SELECT a.*, sp.site_name, sp.site_code, u.name AS user_name, u.email AS user_email
             FROM user_site_assignments a
             JOIN site_profiles sp ON sp.id = a.site_id
             JOIN users u ON u.id = a.user_id
             WHERE a.id = ?"
        );
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function forUser(int $userId): array
    {
        $s = $this->db->prepare(
            "SELECT a.*, sp.site_name, sp.site_code
             FROM user_site_assignments a
             JOIN site_profiles sp ON sp.id = a.site_id
             WHERE a.user_id = ? AND a.status <> 'void'
             ORDER BY a.is_primary DESC, sp.site_name"
        );
        $s->execute([$userId]);
        return $s->fetchAll();
    }

    /** @return list<int> */
    public function idsForUser(int $userId): array
    {
        $s = $this->db->prepare(
            "SELECT site_id FROM user_site_assignments WHERE user_id=? AND status='active' ORDER BY is_primary DESC, id ASC"
        );
        $s->execute([$userId]);
        return array_map('intval', $s->fetchAll(\PDO::FETCH_COLUMN));
    }

    public function primaryForUser(int $userId): ?int
    {
        $s = $this->db->prepare(
            "SELECT site_id FROM user_site_assignments WHERE user_id=? AND status='active' ORDER BY is_primary DESC, id ASC LIMIT 1"
        );
        $s->execute([$userId]);
        $id = $s->fetchColumn();
        return $id ? (int)$id : null;
    }

    public function siteProfiles(): array
    {
        return $this->db->query(
            "SELECT id, site_code, site_name FROM site_profiles WHERE status <> 'inactive' ORDER BY site_name"
        )->fetchAll();
    }

    /**
     * Replace active assignments from posted rows.
     * Suspended rows not in the post set are left alone; posted sites reactivate.
     * @param array<int,array{site_id:int,role_at_site:string,is_primary:int,notes?:string}> $rows
     */
    public function syncForUser(int $userId, array $rows, int $by): void
    {
        $this->db->beginTransaction();
        try {
            $hasTs = false;
            try {
                $hasTs = (int)$this->db->query(
                    "SELECT COUNT(*) FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user_site_assignments' AND COLUMN_NAME = 'status_changed_at'"
                )->fetchColumn() > 0;
            } catch (\Throwable $e) {
            }
            $tsSql = $hasTs ? ', status_changed_at=NOW()' : '';

            $this->db->prepare(
                "UPDATE user_site_assignments SET status='void'{$tsSql} WHERE user_id=? AND status='active'"
            )->execute([$userId]);

            $seen = [];
            $primarySet = false;
            foreach ($rows as $r) {
                $siteId = (int)($r['site_id'] ?? 0);
                if ($siteId <= 0 || isset($seen[$siteId])) {
                    continue;
                }
                $seen[$siteId] = true;
                $role = $r['role_at_site'] ?? 'staff';
                if (!isset(self::ROLES[$role])) {
                    $role = 'staff';
                }
                $isPrimary = !$primarySet && !empty($r['is_primary']) ? 1 : 0;
                if ($isPrimary) {
                    $primarySet = true;
                }
                // Re-activate existing unique row or insert
                $find = $this->db->prepare('SELECT id FROM user_site_assignments WHERE user_id=? AND site_id=?');
                $find->execute([$userId, $siteId]);
                $existingId = $find->fetchColumn();
                if ($existingId) {
                    $this->db->prepare(
                        "UPDATE user_site_assignments SET role_at_site=?, is_primary=?, status='active', notes=?, updated_at=NOW(){$tsSql} WHERE id=?"
                    )->execute([$role, $isPrimary, $r['notes'] ?? null, $existingId]);
                } else {
                    $insTs = $hasTs ? ', status_changed_at' : '';
                    $insVal = $hasTs ? ',NOW()' : '';
                    $this->db->prepare(
                        "INSERT INTO user_site_assignments (user_id,site_id,role_at_site,is_primary,status,notes,created_by{$insTs})
                         VALUES (?,?,?,?,'active',?,?{$insVal})"
                    )->execute([$userId, $siteId, $role, $isPrimary, $r['notes'] ?? null, $by]);
                }
            }
            // If none marked primary but we have rows, mark first active as primary
            if (!$primarySet) {
                $pick = $this->db->prepare(
                    "SELECT id FROM user_site_assignments WHERE user_id=? AND status='active' ORDER BY id ASC LIMIT 1"
                );
                $pick->execute([$userId]);
                $pid = $pick->fetchColumn();
                if ($pid) {
                    $this->db->prepare('UPDATE user_site_assignments SET is_primary=1 WHERE id=?')->execute([$pid]);
                }
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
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
     * active↔suspended. Void via SoftLifecycle. Multi-site membership unchanged.
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Assignment not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if ($from === 'void') {
            return ['ok' => false, 'message' => 'Assignment is void; status cannot advance.', 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $sets = ['status=?'];
        $params = [$to];
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user_site_assignments' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE user_site_assignments SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Assignment status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    public function voidRecord(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Assignment not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Assignment is already void.'];
        }
        $ref = ($row['user_name'] ?? '') . '@' . ($row['site_name'] ?? ('#' . $id));
        return SoftLifecycle::void(
            'user_site_assignments',
            $id,
            $reason,
            'Users',
            'user_site_assignment',
            trim($ref, '@') ?: ('#' . $id)
        );
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for user–site assignments. Use SoftLifecycle::void() with a mandatory reason.');
    }
}
