<?php
namespace App\Models;

use App\Core\Model;

/**
 * Site ↔ Contractor assignment — one contractor master, many sites.
 * Do not duplicate contractor rows per site.
 */
class SiteContractorAssignment extends Model
{
    public const SERVICE_TYPES = [
        'pest_control' => 'Pest control',
        'fire_safety' => 'Fire and safety',
        'cleaning' => 'Cleaning',
        'fridge_engineer' => 'Fridge engineer',
        'calibration' => 'Calibration',
        'temperature_monitoring' => 'Temperature monitoring',
        'security' => 'Security / CCTV',
        'alarm' => 'Alarm',
        'waste' => 'Waste',
        'transport' => 'Transport',
        'maintenance' => 'Maintenance',
        'it_hosting' => 'IT / hosting',
        'developer' => 'Developer',
        'insurance' => 'Insurance',
        'other' => 'Other',
    ];

    public const APPROVAL = [
        'draft' => 'Draft',
        'pending' => 'Pending',
        'approved' => 'Approved',
        'suspended' => 'Suspended',
        'expired' => 'Expired',
        'terminated' => 'Terminated',
    ];

    public const STATUSES = [
        'active' => 'Active',
        'suspended' => 'Suspended',
        'expired' => 'Expired',
        'terminated' => 'Terminated',
        'void' => 'Void',
    ];

    /**
     * active→suspended|expired|terminated; suspended→active|terminated;
     * expired→active|terminated. Void via SoftLifecycle.
     */
    public const TRANSITIONS = [
        'active' => ['suspended', 'expired', 'terminated'],
        'suspended' => ['active', 'terminated'],
        'expired' => ['active', 'terminated'],
    ];

    public const CREATE_STATUSES = [
        'active' => 'Active',
        'suspended' => 'Suspended',
    ];

    public const SCOPE_MODES = [
        'all_sites' => 'All sites',
        'include_sites' => 'Selected sites',
        'exclude_sites' => 'Exclude these sites',
    ];

    public function forSite(int $siteId): array
    {
        $site = $this->findSiteRow($siteId);
        $companyId = $site ? (int)($site['company_id'] ?? 0) : 0;

        // Load candidate assignments: direct site_id match OR same-company scoped rows
        if ($companyId > 0) {
            $s = $this->db->prepare(
                "SELECT a.*, c.contractor_name, c.service_type AS contractor_service_type,
                        c.main_contact, c.phone, c.email, c.emergency_phone,
                        u.name AS owner_name, sp.site_name AS anchor_site_name, sp.company_id AS company_id
                 FROM site_contractor_assignments a
                 JOIN contractors c ON c.id = a.contractor_id
                 JOIN site_profiles sp ON sp.id = a.site_id
                 LEFT JOIN users u ON u.id = a.internal_owner_id
                 WHERE a.status <> 'void'
                   AND (a.site_id = ? OR sp.company_id = ?)
                 ORDER BY a.service_type, c.contractor_name"
            );
            $s->execute([$siteId, $companyId]);
        } else {
            $s = $this->db->prepare(
                "SELECT a.*, c.contractor_name, c.service_type AS contractor_service_type,
                        c.main_contact, c.phone, c.email, c.emergency_phone,
                        u.name AS owner_name, sp.site_name AS anchor_site_name, sp.company_id AS company_id
                 FROM site_contractor_assignments a
                 JOIN contractors c ON c.id = a.contractor_id
                 JOIN site_profiles sp ON sp.id = a.site_id
                 LEFT JOIN users u ON u.id = a.internal_owner_id
                 WHERE a.site_id = ? AND a.status <> 'void'
                 ORDER BY a.service_type, c.contractor_name"
            );
            $s->execute([$siteId]);
        }

        $rows = $s->fetchAll();
        $out = [];
        $seen = [];
        foreach ($rows as $row) {
            if (!$this->assignmentAppliesToSite($row, $siteId, $companyId)) {
                continue;
            }
            $aid = (int)$row['id'];
            if (isset($seen[$aid])) {
                continue;
            }
            $seen[$aid] = true;
            $out[] = $row;
        }
        return $out;
    }

    /** Whether assignment applies to target site given scope_mode. */
    public function assignmentAppliesToSite(array $assignment, int $siteId, ?int $companyId = null): bool
    {
        if (($assignment['status'] ?? '') === 'void') {
            return false;
        }
        $mode = (string)($assignment['scope_mode'] ?? 'include_sites');
        if ($mode === '' || !isset(self::SCOPE_MODES[$mode])) {
            $mode = 'include_sites';
        }

        if ($mode === 'all_sites') {
            $anchorCompany = (int)($assignment['company_id'] ?? 0);
            if ($companyId === null) {
                $site = $this->findSiteRow($siteId);
                $companyId = $site ? (int)($site['company_id'] ?? 0) : 0;
            }
            if ($anchorCompany > 0 && $companyId > 0) {
                return $anchorCompany === $companyId;
            }
            // Fallback: apply only to the anchor site when company unknown
            return (int)$assignment['site_id'] === $siteId;
        }

        $scoped = $this->scopeSiteIds((int)$assignment['id']);
        if ($mode === 'include_sites') {
            if ($scoped === []) {
                return (int)$assignment['site_id'] === $siteId;
            }
            return in_array($siteId, $scoped, true);
        }

        // exclude_sites: all company sites except listed
        if ($companyId === null) {
            $site = $this->findSiteRow($siteId);
            $companyId = $site ? (int)($site['company_id'] ?? 0) : 0;
        }
        $anchorCompany = (int)($assignment['company_id'] ?? 0);
        if ($anchorCompany > 0 && $companyId > 0 && $anchorCompany !== $companyId) {
            return false;
        }
        return !in_array($siteId, $scoped, true);
    }

    /** @return list<int> */
    public function scopeSiteIds(int $assignmentId): array
    {
        try {
            $s = $this->db->prepare(
                "SELECT site_id FROM site_contractor_assignment_sites
                 WHERE assignment_id=? AND COALESCE(status,'active')<>'void'"
            );
            $s->execute([$assignmentId]);
            return array_map('intval', $s->fetchAll(\PDO::FETCH_COLUMN));
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function syncScopeSites(int $assignmentId, array $siteIds): void
    {
        $siteIds = array_values(array_unique(array_filter(array_map('intval', $siteIds))));
        try {
            $existing = $this->db->prepare(
                'SELECT id, site_id, status FROM site_contractor_assignment_sites WHERE assignment_id=?'
            );
            $existing->execute([$assignmentId]);
            $rows = $existing->fetchAll();
        } catch (\Throwable $e) {
            return;
        }

        $bySite = [];
        foreach ($rows as $r) {
            $bySite[(int)$r['site_id']] = $r;
        }

        foreach ($siteIds as $sid) {
            if (isset($bySite[$sid])) {
                if (($bySite[$sid]['status'] ?? '') === 'void') {
                    $this->db->prepare(
                        "UPDATE site_contractor_assignment_sites SET status='active', void_reason=NULL, status_changed_at=NOW() WHERE id=?"
                    )->execute([(int)$bySite[$sid]['id']]);
                }
                unset($bySite[$sid]);
            } else {
                $this->db->prepare(
                    'INSERT INTO site_contractor_assignment_sites (assignment_id, site_id, status) VALUES (?,?,?)'
                )->execute([$assignmentId, $sid, 'active']);
            }
        }

        // Soft-void removed sites (never hard delete)
        foreach ($bySite as $r) {
            if (($r['status'] ?? '') === 'void') {
                continue;
            }
            $this->db->prepare(
                "UPDATE site_contractor_assignment_sites SET status='void', void_reason=?, status_changed_at=NOW() WHERE id=?"
            )->execute(['Removed from assignment scope', (int)$r['id']]);
        }
    }

    private function findSiteRow(int $siteId): ?array
    {
        try {
            $s = $this->db->prepare('SELECT id, company_id, site_name FROM site_profiles WHERE id=?');
            $s->execute([$siteId]);
            return $s->fetch() ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function forContractor(int $contractorId): array
    {
        $s = $this->db->prepare(
            "SELECT a.*, sp.site_name, sp.site_code
             FROM site_contractor_assignments a
             JOIN site_profiles sp ON sp.id = a.site_id
             WHERE a.contractor_id = ? AND a.status <> 'void'
             ORDER BY sp.site_name"
        );
        $s->execute([$contractorId]);
        return $s->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare(
            "SELECT a.*, c.contractor_name, sp.site_name, sp.site_code, sp.company_id
             FROM site_contractor_assignments a
             JOIN contractors c ON c.id = a.contractor_id
             JOIN site_profiles sp ON sp.id = a.site_id
             WHERE a.id = ?"
        );
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function create(array $d, int $by): int
    {
        $cols = $this->assignmentColumns();
        $fields = [
            'site_id', 'contractor_id', 'service_type', 'scope', 'contract_reference', 'start_date', 'expiry_review_date',
            'service_frequency', 'emergency_contact', 'emergency_phone', 'insurance_status', 'approval_status',
            'last_service_date', 'next_due_date', 'internal_owner_id', 'sla_notes', 'status', 'notes', 'created_by',
        ];
        $params = [
            (int)$d['site_id'], (int)$d['contractor_id'], ($d['service_type'] ?? '') ?: 'other',
            ($d['scope'] ?? null) ?: null, ($d['contract_reference'] ?? null) ?: null,
            ($d['start_date'] ?? null) ?: null, ($d['expiry_review_date'] ?? null) ?: null,
            ($d['service_frequency'] ?? null) ?: null, ($d['emergency_contact'] ?? null) ?: null, ($d['emergency_phone'] ?? null) ?: null,
            ($d['insurance_status'] ?? '') ?: 'unknown', ($d['approval_status'] ?? '') ?: 'draft',
            ($d['last_service_date'] ?? null) ?: null, ($d['next_due_date'] ?? null) ?: null,
            ($d['internal_owner_id'] ?? null) ?: null, ($d['sla_notes'] ?? null) ?: null,
            ($d['status'] ?? '') ?: 'active', ($d['notes'] ?? null) ?: null, $by,
        ];
        if (isset($cols['scope_mode'])) {
            $fields[] = 'scope_mode';
            $params[] = ($d['scope_mode'] ?? '') ?: 'include_sites';
        }
        $placeholders = implode(',', array_fill(0, count($fields), '?'));
        $this->db->prepare(
            'INSERT INTO site_contractor_assignments (' . implode(',', $fields) . ') VALUES (' . $placeholders . ')'
        )->execute($params);
        $id = (int)$this->db->lastInsertId();

        $mode = ($d['scope_mode'] ?? '') ?: 'include_sites';
        $scopeSites = array_map('intval', (array)($d['scope_site_ids'] ?? []));
        if ($mode === 'include_sites' && $scopeSites === []) {
            $scopeSites = [(int)$d['site_id']];
        }
        if ($mode !== 'all_sites') {
            $this->syncScopeSites($id, $scopeSites);
        } else {
            $this->syncScopeSites($id, []);
        }
        return $id;
    }

    public function update(int $id, array $d): void
    {
        $cols = $this->assignmentColumns();
        $sets = [
            'site_id=?', 'contractor_id=?', 'service_type=?', 'scope=?', 'contract_reference=?',
            'start_date=?', 'expiry_review_date=?', 'service_frequency=?', 'emergency_contact=?', 'emergency_phone=?',
            'insurance_status=?', 'approval_status=?', 'last_service_date=?', 'next_due_date=?',
            'internal_owner_id=?', 'sla_notes=?', 'status=?', 'notes=?',
        ];
        $params = [
            (int)$d['site_id'], (int)$d['contractor_id'], ($d['service_type'] ?? '') ?: 'other',
            ($d['scope'] ?? null) ?: null, ($d['contract_reference'] ?? null) ?: null,
            ($d['start_date'] ?? null) ?: null, ($d['expiry_review_date'] ?? null) ?: null,
            ($d['service_frequency'] ?? null) ?: null, ($d['emergency_contact'] ?? null) ?: null, ($d['emergency_phone'] ?? null) ?: null,
            ($d['insurance_status'] ?? '') ?: 'unknown', ($d['approval_status'] ?? '') ?: 'draft',
            ($d['last_service_date'] ?? null) ?: null, ($d['next_due_date'] ?? null) ?: null,
            ($d['internal_owner_id'] ?? null) ?: null, ($d['sla_notes'] ?? null) ?: null,
            ($d['status'] ?? '') ?: 'active', ($d['notes'] ?? null) ?: null,
        ];
        if (isset($cols['scope_mode'])) {
            $sets[] = 'scope_mode=?';
            $params[] = ($d['scope_mode'] ?? '') ?: 'include_sites';
        }
        $params[] = $id;
        $this->db->prepare(
            'UPDATE site_contractor_assignments SET ' . implode(', ', $sets) . ' WHERE id=?'
        )->execute($params);

        $mode = ($d['scope_mode'] ?? '') ?: 'include_sites';
        $scopeSites = array_map('intval', (array)($d['scope_site_ids'] ?? []));
        if ($mode === 'include_sites' && $scopeSites === []) {
            $scopeSites = [(int)$d['site_id']];
        }
        if ($mode === 'all_sites') {
            $this->syncScopeSites($id, []);
        } else {
            $this->syncScopeSites($id, $scopeSites);
        }
    }

    /** @return array<string,bool> */
    private function assignmentColumns(): array
    {
        static $cols = null;
        if ($cols !== null) {
            return $cols;
        }
        $cols = [];
        try {
            foreach ($this->db->query('SHOW COLUMNS FROM site_contractor_assignments') as $r) {
                $cols[$r['Field']] = true;
            }
        } catch (\Throwable $e) {
        }
        return $cols;
    }

    public function sites(): array
    {
        return $this->db->query('SELECT id, site_name, site_code FROM site_profiles WHERE status<>\'inactive\' ORDER BY site_name')->fetchAll();
    }

    public function contractors(): array
    {
        return $this->db->query('SELECT id, contractor_name, service_type FROM contractors ORDER BY contractor_name')->fetchAll();
    }

    public function users(): array
    {
        return $this->db->query('SELECT id, name FROM users WHERE status=\'active\' ORDER BY name')->fetchAll();
    }

    /**
     * Set the active contractor for a site + service type (pest/fire/etc.).
     * Creates or updates one non-void assignment; does not hard-delete.
     */
    public function setSiteServiceContractor(int $siteId, string $serviceType, ?int $contractorId, int $by): void
    {
        if ($siteId <= 0 || $serviceType === '') {
            return;
        }
        $stmt = $this->db->prepare(
            "SELECT id, contractor_id FROM site_contractor_assignments
             WHERE site_id=? AND service_type=? AND status<>'void'
             ORDER BY id ASC"
        );
        $stmt->execute([$siteId, $serviceType]);
        $rows = $stmt->fetchAll();

        if (!$contractorId) {
            return;
        }

        $primary = $rows[0] ?? null;
        if ($primary && (int)$primary['contractor_id'] === $contractorId) {
            return;
        }
        if ($primary) {
            $this->db->prepare(
                'UPDATE site_contractor_assignments SET contractor_id=?, approval_status=IF(approval_status=\'terminated\',\'draft\',approval_status), status=\'active\', notes=CONCAT(COALESCE(notes,\'\'), ?) WHERE id=?'
            )->execute([
                $contractorId,
                "\n[" . date('Y-m-d') . "] Reassigned via Site Profile.",
                (int)$primary['id'],
            ]);
            // Void duplicate actives for same service
            foreach (array_slice($rows, 1) as $dup) {
                $this->db->prepare(
                    "UPDATE site_contractor_assignments SET status='void', notes=CONCAT(COALESCE(notes,''), ?) WHERE id=?"
                )->execute(["\n[" . date('Y-m-d') . "] Superseded by Site Profile reassignment.", (int)$dup['id']]);
            }
            return;
        }

        $this->create([
            'site_id' => $siteId,
            'contractor_id' => $contractorId,
            'service_type' => $serviceType,
            'scope' => 'Assigned from Site Profile',
            'approval_status' => 'approved',
            'status' => 'active',
            'notes' => 'Created from Site Profile contractor picker',
        ], $by);
    }

    /** Active contractor id for site + service, or null (honours scope_mode). */
    public function activeContractorId(int $siteId, string $serviceType): ?int
    {
        foreach ($this->forSite($siteId) as $row) {
            if (($row['service_type'] ?? '') === $serviceType && ($row['status'] ?? '') !== 'void') {
                return (int)$row['contractor_id'];
            }
        }
        return null;
    }

    /** Contractors preferred for a service type (master filtered, else all). */
    public function contractorsForService(string $serviceType): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, contractor_name, service_type FROM contractors WHERE service_type=? ORDER BY contractor_name'
        );
        $stmt->execute([$serviceType]);
        $rows = $stmt->fetchAll();
        if ($rows) {
            return $rows;
        }
        return $this->contractors();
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
            return ['ok' => false, 'message' => 'Assignment not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['terminated', 'void'], true)) {
            return ['ok' => false, 'message' => "Assignment is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $sets = ['status=?'];
        $params = [$to];
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'site_contractor_assignments' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE site_contractor_assignments SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for site–contractor assignments. Use SoftLifecycle::void() with a mandatory reason.');
    }
}
