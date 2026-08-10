<?php
namespace App\Models;

use App\Core\Model;

/**
 * Controlled storage profiles for Product Master.
 * Numeric limits live here; users select a profile (not free-typed temps).
 * Stock/batch movements remain in Stock Management.
 */
class StorageProfile extends Model
{
    public const STATUSES = [
        'active' => 'Active',
        'inactive' => 'Inactive',
        'void' => 'Void',
    ];

    /** Simple toggle. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'active'   => ['inactive'],
        'inactive' => ['active'],
    ];

    public const CREATE_STATUSES = [
        'active'   => 'Active',
        'inactive' => 'Inactive',
    ];

    public function all(bool $activeOnly = true): array
    {
        $sql = 'SELECT * FROM storage_profiles';
        if ($activeOnly) {
            $sql .= " WHERE status='active'";
        }
        $sql .= ' ORDER BY sort_order, label';
        try {
            return $this->db->query($sql)->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function allWithUsage(): array
    {
        try {
            return $this->db->query(
                "SELECT sp.*,
                        (SELECT COUNT(*) FROM products p WHERE p.storage_profile_id = sp.id AND p.status <> 'void') AS usage_count
                 FROM storage_profiles sp
                 ORDER BY sp.sort_order, sp.label"
            )->fetchAll();
        } catch (\Throwable $e) {
            return $this->all(false);
        }
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM storage_profiles WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findByCode(string $code): ?array
    {
        $s = $this->db->prepare('SELECT * FROM storage_profiles WHERE code=?');
        $s->execute([$code]);
        return $s->fetch() ?: null;
    }

    public function codeExists(string $code, int $excludeId = 0): bool
    {
        if ($excludeId > 0) {
            $s = $this->db->prepare('SELECT COUNT(*) FROM storage_profiles WHERE code=? AND id!=?');
            $s->execute([$code, $excludeId]);
        } else {
            $s = $this->db->prepare('SELECT COUNT(*) FROM storage_profiles WHERE code=?');
            $s->execute([$code]);
        }
        return (int)$s->fetchColumn() > 0;
    }

    public function usageCount(int $id): int
    {
        try {
            $s = $this->db->prepare("SELECT COUNT(*) FROM products WHERE storage_profile_id=? AND status<>'void'");
            $s->execute([$id]);
            return (int)$s->fetchColumn();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function create(array $d): int
    {
        $s = $this->db->prepare(
            'INSERT INTO storage_profiles
             (code, label, icon, colour, min_temp_celsius, max_temp_celsius, alarm_low_celsius, alarm_high_celsius,
              special_instructions, source_reference, sort_order, status)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $s->execute([
            $d['code'], $d['label'], $d['icon'] ?: 'thermometer-half', $d['colour'] ?: '#0d6efd',
            $this->numOrNull($d['min_temp_celsius'] ?? null),
            $this->numOrNull($d['max_temp_celsius'] ?? null),
            $this->numOrNull($d['alarm_low_celsius'] ?? null),
            $this->numOrNull($d['alarm_high_celsius'] ?? null),
            ($d['special_instructions'] ?? '') !== '' ? $d['special_instructions'] : null,
            ($d['source_reference'] ?? '') !== '' ? $d['source_reference'] : null,
            (int)($d['sort_order'] ?? 0),
            $d['status'] ?: 'active',
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $this->db->prepare(
            'UPDATE storage_profiles SET
             code=?, label=?, icon=?, colour=?, min_temp_celsius=?, max_temp_celsius=?,
             alarm_low_celsius=?, alarm_high_celsius=?, special_instructions=?, source_reference=?,
             sort_order=?, status=?
             WHERE id=?'
        )->execute([
            $d['code'], $d['label'], $d['icon'] ?: 'thermometer-half', $d['colour'] ?: '#0d6efd',
            $this->numOrNull($d['min_temp_celsius'] ?? null),
            $this->numOrNull($d['max_temp_celsius'] ?? null),
            $this->numOrNull($d['alarm_low_celsius'] ?? null),
            $this->numOrNull($d['alarm_high_celsius'] ?? null),
            ($d['special_instructions'] ?? '') !== '' ? $d['special_instructions'] : null,
            ($d['source_reference'] ?? '') !== '' ? $d['source_reference'] : null,
            (int)($d['sort_order'] ?? 0),
            $d['status'] ?: 'active',
            $id,
        ]);
    }

    /** Human label for selectors */
    public function optionLabel(array $p): string
    {
        $band = '';
        if ($p['min_temp_celsius'] !== null && $p['max_temp_celsius'] !== null) {
            $band = sprintf(' (%s to %s °C)', $p['min_temp_celsius'], $p['max_temp_celsius']);
        } elseif ($p['min_temp_celsius'] !== null || $p['max_temp_celsius'] !== null) {
            $band = ' (limits configured)';
        }
        return $p['label'] . $band;
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for Storage Profiles. Use SoftLifecycle::void() with a mandatory reason.');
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
            return ['ok' => false, 'message' => 'Storage profile not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if ($from === 'void') {
            return ['ok' => false, 'message' => 'Profile is void; status cannot advance.', 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextStatuses($from, $row);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $sets = ['status=?'];
        $params = [$to];
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'storage_profiles' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE storage_profiles SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    private function numOrNull($v): ?float
    {
        if ($v === null || $v === '') {
            return null;
        }
        return (float)$v;
    }
}
