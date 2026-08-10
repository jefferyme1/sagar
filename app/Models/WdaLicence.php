<?php
namespace App\Models;

use App\Core\Model;

/**
 * Company WDA(H) licence register — conditions + covered sites (not free-text only).
 */
class WdaLicence extends Model
{
    public const STATUSES = [
        'active' => 'Active',
        'under_variation' => 'Under Variation',
        'suspended' => 'Suspended',
        'expired' => 'Expired',
        'void' => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'active'           => ['under_variation', 'suspended', 'expired'],
        'under_variation'  => ['active', 'suspended', 'expired'],
        'suspended'        => ['active', 'expired'],
        'expired'          => [],
    ];

    public const CREATE_STATUSES = [
        'active'          => 'Active',
        'under_variation' => 'Under Variation',
    ];

    /** Structured GDP/WDA condition catalogue. */
    public const CONDITION_CATALOGUE = [
        'named_sites' => 'Operations limited to named licensed sites',
        'named_rp' => 'Named Responsible Person / Deputy RP on licence',
        'procurement' => 'Procurement of medicinal products authorised',
        'holding' => 'Holding / storage authorised',
        'supply' => 'Supply / wholesale distribution authorised',
        'export' => 'Export authorised (if applicable)',
        'import' => 'Import authorised (if applicable)',
        'brokering' => 'Brokering authorised (if applicable)',
        'cold_chain' => 'Cold-chain / refrigerated storage covered',
        'transport' => 'Transport arrangements under GDP control',
        'returns' => 'Returns handling authorised',
        'documentation' => 'Documentation / record-keeping conditions apply',
    ];

    /** Site-level GDP activity multi-select. */
    public const SITE_ACTIVITIES = [
        'procurement' => 'Procurement',
        'holding' => 'Holding / storage',
        'supply' => 'Supply / wholesale',
        'export' => 'Export',
        'import' => 'Import',
        'brokering' => 'Brokering',
        'cold_chain' => 'Cold-chain handling',
        'returns' => 'Returns',
        'quarantine' => 'Quarantine',
        'destruction' => 'Destruction / disposal',
    ];

    public function all(bool $includeVoid = false): array
    {
        $sql = "SELECT w.*, c.company_name,
                       (SELECT COUNT(*) FROM wda_licence_conditions x WHERE x.licence_id=w.id AND x.applies=1 AND COALESCE(x.status,'active')<>'void') AS conditions_active,
                       (SELECT GROUP_CONCAT(sp.site_name ORDER BY sp.site_name SEPARATOR ', ')
                          FROM wda_licence_sites ls JOIN site_profiles sp ON sp.id=ls.site_id
                         WHERE ls.licence_id=w.id AND COALESCE(ls.status,'active')<>'void') AS site_names
                FROM wda_licences w
                LEFT JOIN company_profiles c ON c.id = w.company_id";
        if (!$includeVoid) {
            $sql .= " WHERE w.status <> 'void'";
        }
        $sql .= ' ORDER BY w.review_date ASC, w.id ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare(
            'SELECT w.*, c.company_name FROM wda_licences w
             LEFT JOIN company_profiles c ON c.id = w.company_id WHERE w.id=?'
        );
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function conditions(int $licenceId): array
    {
        $s = $this->db->prepare(
            "SELECT * FROM wda_licence_conditions
             WHERE licence_id=? AND COALESCE(status,'active')<>'void'
             ORDER BY sort_order, id"
        );
        $s->execute([$licenceId]);
        $rows = $s->fetchAll();
        if ($rows) {
            return $rows;
        }
        $this->ensureConditions($licenceId);
        $s->execute([$licenceId]);
        return $s->fetchAll();
    }

    public function ensureConditions(int $licenceId): void
    {
        $wanted = [];
        $i = 10;
        foreach (self::CONDITION_CATALOGUE as $code => $label) {
            $wanted[$code] = [$code, $label, $i];
            $i += 10;
        }
        $codes = array_keys($wanted);

        try {
            $hasStatus = $this->hasConditionStatusColumn();
            $hasTs = $this->hasConditionStatusChangedAt();
            $ts = $hasTs ? ', status_changed_at=NOW()' : '';

            if ($hasStatus && $codes) {
                $placeholders = implode(',', array_fill(0, count($codes), '?'));
                $this->db->prepare(
                    "UPDATE wda_licence_conditions SET status='void', void_reason=?{$ts}
                     WHERE licence_id=? AND COALESCE(status,'active')<>'void'
                       AND condition_code NOT IN ({$placeholders})"
                )->execute(array_merge(
                    ['Condition removed from WDA catalogue'],
                    [$licenceId],
                    $codes
                ));
            }

            $find = $this->db->prepare(
                'SELECT id FROM wda_licence_conditions WHERE licence_id=? AND condition_code=? ORDER BY id DESC LIMIT 1'
            );
            foreach ($wanted as $code => $row) {
                $find->execute([$licenceId, $code]);
                $existingId = $find->fetchColumn();
                if ($existingId) {
                    if ($hasStatus) {
                        $this->db->prepare(
                            "UPDATE wda_licence_conditions SET condition_label=?, sort_order=?,
                             status='active', void_reason=NULL{$ts} WHERE id=?"
                        )->execute([$row[1], $row[2], $existingId]);
                    }
                    continue;
                }
                try {
                    $this->db->prepare(
                        'INSERT INTO wda_licence_conditions (licence_id, condition_code, condition_label, applies, sort_order, status)
                         VALUES (?,?,?,0,?,?)'
                    )->execute([$licenceId, $row[0], $row[1], $row[2], 'active']);
                } catch (\Throwable $e) {
                    $this->db->prepare(
                        'INSERT IGNORE INTO wda_licence_conditions (licence_id, condition_code, condition_label, applies, sort_order)
                         VALUES (?,?,?,0,?)'
                    )->execute([$licenceId, $row[0], $row[1], $row[2]]);
                }
            }
        } catch (\Throwable $e) {
            throw new \RuntimeException(
                'Hard delete disabled for WDA licence conditions. Soft-void requires status column (migration 206).'
            );
        }
    }

    public function siteIds(int $licenceId): array
    {
        $s = $this->db->prepare(
            "SELECT site_id FROM wda_licence_sites WHERE licence_id=? AND COALESCE(status,'active')<>'void'"
        );
        $s->execute([$licenceId]);
        return array_map('intval', $s->fetchAll(\PDO::FETCH_COLUMN));
    }

    public function create(array $d, array $conditionApplies, array $siteIds): int
    {
        $s = $this->db->prepare(
            'INSERT INTO wda_licences
             (company_id, licence_number, licence_holder, issuing_authority, named_rp, issue_date, review_date, expiry_date,
              licence_document, scope, conditions_notes, status)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $s->execute([
            $d['company_id'] ?: null, $d['licence_number'], $d['licence_holder'],
            $d['issuing_authority'] ?: null, $d['named_rp'] ?: null,
            $d['issue_date'] ?: null, $d['review_date'] ?: null, $d['expiry_date'] ?: null,
            $d['licence_document'] ?: null, $d['scope'] ?: null, $d['conditions_notes'] ?: null,
            $d['status'] ?: 'active',
        ]);
        $id = (int)$this->db->lastInsertId();
        $this->ensureConditions($id);
        $this->syncConditions($id, $conditionApplies);
        $this->syncSites($id, $siteIds);
        return $id;
    }

    public function update(int $id, array $d, array $conditionApplies, array $siteIds, array $conditionNotes = []): void
    {
        $this->db->prepare(
            'UPDATE wda_licences SET company_id=?, licence_number=?, licence_holder=?, issuing_authority=?, named_rp=?,
             issue_date=?, review_date=?, expiry_date=?, licence_document=?, scope=?, conditions_notes=?, status=?
             WHERE id=?'
        )->execute([
            $d['company_id'] ?: null, $d['licence_number'], $d['licence_holder'],
            $d['issuing_authority'] ?: null, $d['named_rp'] ?: null,
            $d['issue_date'] ?: null, $d['review_date'] ?: null, $d['expiry_date'] ?: null,
            $d['licence_document'] ?: null, $d['scope'] ?: null, $d['conditions_notes'] ?: null,
            $d['status'] ?: 'active', $id,
        ]);
        $this->ensureConditions($id);
        $this->syncConditions($id, $conditionApplies, $conditionNotes);
        $this->syncSites($id, $siteIds);
    }

    public function syncConditions(int $licenceId, array $applies, array $notes = []): void
    {
        $this->ensureConditions($licenceId);
        $upd = $this->db->prepare(
            "UPDATE wda_licence_conditions SET applies=?, notes=?
             WHERE licence_id=? AND condition_code=? AND COALESCE(status,'active')<>'void'"
        );
        foreach (self::CONDITION_CATALOGUE as $code => $_label) {
            $upd->execute([
                !empty($applies[$code]) ? 1 : 0,
                trim((string)($notes[$code] ?? '')) ?: null,
                $licenceId,
                $code,
            ]);
        }
    }

    private function hasConditionStatusColumn(): bool
    {
        try {
            return (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wda_licence_conditions' AND COLUMN_NAME='status'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function hasConditionStatusChangedAt(): bool
    {
        try {
            return (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wda_licence_conditions' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function syncSites(int $licenceId, array $siteIds): void
    {
        $wanted = array_values(array_unique(array_filter(array_map('intval', $siteIds), static fn ($s) => $s > 0)));

        try {
            $hasTs = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wda_licence_sites' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
            $ts = $hasTs ? ', status_changed_at=NOW()' : '';

            if ($wanted) {
                $placeholders = implode(',', array_fill(0, count($wanted), '?'));
                $this->db->prepare(
                    "UPDATE wda_licence_sites SET status='void', void_reason=?{$ts}
                     WHERE licence_id=? AND COALESCE(status,'active')<>'void' AND site_id NOT IN ({$placeholders})"
                )->execute(array_merge(
                    ['Site removed from WDA licence coverage', $licenceId],
                    $wanted
                ));
            } else {
                $this->db->prepare(
                    "UPDATE wda_licence_sites SET status='void', void_reason=?{$ts}
                     WHERE licence_id=? AND COALESCE(status,'active')<>'void'"
                )->execute(['Site removed from WDA licence coverage', $licenceId]);
            }

            $find = $this->db->prepare('SELECT id FROM wda_licence_sites WHERE licence_id=? AND site_id=?');
            $reactivate = $this->db->prepare(
                "UPDATE wda_licence_sites SET status='active', void_reason=NULL{$ts} WHERE id=?"
            );
            foreach ($wanted as $sid) {
                $find->execute([$licenceId, $sid]);
                $existingId = $find->fetchColumn();
                if ($existingId) {
                    $reactivate->execute([$existingId]);
                } else {
                    try {
                        $this->db->prepare('INSERT INTO wda_licence_sites (licence_id, site_id, status) VALUES (?,?,"active")')
                            ->execute([$licenceId, $sid]);
                    } catch (\Throwable $e) {
                        $this->db->prepare('INSERT INTO wda_licence_sites (licence_id, site_id) VALUES (?,?)')
                            ->execute([$licenceId, $sid]);
                    }
                }
            }
        } catch (\Throwable $e) {
            throw new \RuntimeException(
                'Hard delete disabled for WDA licence sites. Soft-void requires status column (migration 192).'
            );
        }
    }

    public function companies(): array
    {
        return $this->db->query('SELECT id, company_name FROM company_profiles ORDER BY company_name')->fetchAll();
    }

    public function sites(): array
    {
        return $this->db->query(
            "SELECT id, site_name, site_code FROM site_profiles WHERE status<>'inactive' ORDER BY site_name"
        )->fetchAll();
    }

    /** Site GDP activities */
    public function siteActivityCodes(int $siteId): array
    {
        $s = $this->db->prepare(
            "SELECT activity_code FROM site_profile_activities WHERE site_id=? AND COALESCE(status,'active')<>'void'"
        );
        $s->execute([$siteId]);
        return $s->fetchAll(\PDO::FETCH_COLUMN) ?: [];
    }

    public function syncSiteActivities(int $siteId, array $codes): void
    {
        $wanted = [];
        foreach (array_unique($codes) as $code) {
            if (isset(self::SITE_ACTIVITIES[$code])) {
                $wanted[] = $code;
            }
        }

        try {
            $hasTs = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='site_profile_activities' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
            $ts = $hasTs ? ', status_changed_at=NOW()' : '';

            if ($wanted) {
                $placeholders = implode(',', array_fill(0, count($wanted), '?'));
                $this->db->prepare(
                    "UPDATE site_profile_activities SET status='void', void_reason=?{$ts}
                     WHERE site_id=? AND COALESCE(status,'active')<>'void' AND activity_code NOT IN ({$placeholders})"
                )->execute(array_merge(
                    ['Activity removed from site GDP profile', $siteId],
                    $wanted
                ));
            } else {
                $this->db->prepare(
                    "UPDATE site_profile_activities SET status='void', void_reason=?{$ts}
                     WHERE site_id=? AND COALESCE(status,'active')<>'void'"
                )->execute(['Activity removed from site GDP profile', $siteId]);
            }

            $find = $this->db->prepare('SELECT id FROM site_profile_activities WHERE site_id=? AND activity_code=?');
            $reactivate = $this->db->prepare(
                "UPDATE site_profile_activities SET status='active', void_reason=NULL{$ts} WHERE id=?"
            );
            foreach ($wanted as $code) {
                $find->execute([$siteId, $code]);
                $existingId = $find->fetchColumn();
                if ($existingId) {
                    $reactivate->execute([$existingId]);
                } else {
                    try {
                        $this->db->prepare(
                            'INSERT INTO site_profile_activities (site_id, activity_code, status) VALUES (?,?,"active")'
                        )->execute([$siteId, $code]);
                    } catch (\Throwable $e) {
                        $this->db->prepare('INSERT INTO site_profile_activities (site_id, activity_code) VALUES (?,?)')
                            ->execute([$siteId, $code]);
                    }
                }
            }
        } catch (\Throwable $e) {
            throw new \RuntimeException(
                'Hard delete disabled for site profile activities. Soft-void requires status column (migration 193).'
            );
        }
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for WDA Licences. Use SoftLifecycle::void() with a mandatory reason.');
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
            return ['ok' => false, 'message' => 'WDA licence not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['expired', 'void'], true)) {
            return ['ok' => false, 'message' => "Licence is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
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
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'wda_licences' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE wda_licences SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }
}
