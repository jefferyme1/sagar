<?php
namespace App\Models;

use App\Core\Model;

class SupplierAudit extends Model
{
    public const AUDIT_TYPES = ['initial_qualification', 'periodic', 'for_cause', 'remote', 'desk_based', 'follow_up'];
    public const RATINGS     = ['satisfactory', 'conditional', 'unsatisfactory', 'critical'];
    public const CAPA_STATUSES = ['not_required', 'open', 'in_progress', 'completed', 'overdue'];

    /** Lifecycle status (DB enum). Forward path only. Void via SoftLifecycle. */
    public const STATUSES = [
        'planned'       => 'Planned',
        'in_progress'   => 'In Progress',
        'report_draft'  => 'Report Draft',
        'capa_required' => 'CAPA Required',
        'closed'        => 'Closed',
        'void'          => 'Void',
    ];

    public const TRANSITIONS = [
        'planned'       => ['in_progress'],
        'in_progress'   => ['report_draft'],
        'report_draft'  => ['capa_required', 'closed'],
        'capa_required' => ['closed'],
    ];

    public const CREATE_STATUSES = [
        'planned'      => 'Planned',
        'in_progress'  => 'In Progress',
        'report_draft' => 'Report Draft',
    ];

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM supplier_audits WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function supplierWithCategorySlugs(int $supplierId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT s.*, GROUP_CONCAT(sc.slug SEPARATOR ',') AS cat_slugs
             FROM suppliers s
             LEFT JOIN supplier_category_map scm ON scm.supplier_id = s.id
             LEFT JOIN supplier_categories sc ON sc.id = scm.category_id
             WHERE s.id = ?
             GROUP BY s.id"
        );
        $stmt->execute([$supplierId]);
        return $stmt->fetch() ?: null;
    }

    public function findForView(int $auditId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT sa.*, s.company_name, s.responsible_person_name, s.wda_licence_number,
                    u.name AS created_by_name, sp.site_name
             FROM supplier_audits sa
             JOIN suppliers s ON s.id = sa.supplier_id
             LEFT JOIN users u ON u.id = sa.created_by
             LEFT JOIN site_profiles sp ON sp.id = sa.site_id
             WHERE sa.id = ?"
        );
        $stmt->execute([$auditId]);
        return $stmt->fetch() ?: null;
    }

    public function sites(): array
    {
        try {
            return $this->db->query('SELECT id, site_name FROM site_profiles ORDER BY site_name')->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function create(int $supplierId, array $d, bool $isManufacturer, int $createdBy): int
    {
        $capaStatus = $d['capa_required'] === '1' ? ($d['capa_status'] ?: 'open') : 'not_required';
        $status = $d['status'] ?? 'report_draft';
        if (!isset(self::CREATE_STATUSES[$status])) {
            $status = 'report_draft';
        }
        if ($d['capa_required'] === '1' && $status === 'report_draft') {
            // Leave at report_draft; advance to capa_required via workflow
        }

        $stmt = $this->db->prepare("
            INSERT INTO supplier_audits (
                supplier_id, audit_type, audit_date, next_audit_date,
                auditor_name, auditor_role, audit_scope,
                gdp_compliance_score, gmp_compliance_score, overall_rating,
                findings_summary, critical_findings, major_findings, minor_findings,
                capa_required, capa_details, capa_due_date, capa_status,
                follow_up_required, follow_up_date,
                report_reference, created_by, site_id, status, closure_notes
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ");
        $stmt->execute([
            $supplierId,
            $d['audit_type'],
            $d['audit_date'],
            $d['next_audit_date'] ?: null,
            $d['auditor_name'],
            $d['auditor_role']    ?: null,
            $d['audit_scope'],
            $d['gdp_compliance_score'] !== '' ? (float)$d['gdp_compliance_score'] : null,
            ($isManufacturer && $d['gmp_compliance_score'] !== '') ? (float)$d['gmp_compliance_score'] : null,
            $d['overall_rating'],
            $d['findings_summary'],
            $d['critical_findings'] ?: null,
            $d['major_findings']    ?: null,
            $d['minor_findings']    ?: null,
            (int)$d['capa_required'],
            $d['capa_required'] === '1' ? $d['capa_details'] : null,
            $d['capa_required'] === '1' && $d['capa_due_date'] ? $d['capa_due_date'] : null,
            $capaStatus,
            (int)$d['follow_up_required'],
            $d['follow_up_required'] === '1' && $d['follow_up_date'] ? $d['follow_up_date'] : null,
            $d['report_reference'],
            $createdBy,
            !empty($d['site_id']) ? (int)$d['site_id'] : null,
            $status,
            $d['closure_notes'] ?? null,
        ]);
        $newAuditId = (int)$this->db->lastInsertId();

        $this->db->prepare("UPDATE suppliers SET last_audit_date=?, next_audit_due=? WHERE id=?")
            ->execute([$d['audit_date'], $d['next_audit_date'] ?: null, $supplierId]);

        if (in_array($d['overall_rating'], ['critical', 'unsatisfactory'], true)) {
            $this->db->prepare("UPDATE suppliers SET approved_status='suspended' WHERE id=?")->execute([$supplierId]);
        }

        return $newAuditId;
    }

    public function updateCapaStatus(int $auditId, string $newCapaStatus, ?string $capaCompletedDate): void
    {
        $this->db->prepare("UPDATE supplier_audits SET capa_status=?, capa_completed_date=? WHERE id=?")
            ->execute([
                $newCapaStatus,
                ($newCapaStatus === 'completed' && $capaCompletedDate) ? $capaCompletedDate : null,
                $auditId,
            ]);
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for Supplier Audits. Use SoftLifecycle::void() with a mandatory reason.');
    }

    /** @return list<string> */
    public function allowedNextStatuses(string $from, ?array $row = null): array
    {
        $next = self::TRANSITIONS[$from] ?? [];
        if ($from === 'report_draft' && $row) {
            $needsCapa = !empty($row['capa_required'])
                || in_array((string)($row['overall_rating'] ?? ''), ['critical', 'unsatisfactory'], true);
            if ($needsCapa) {
                $next = array_values(array_filter($next, static fn ($s) => $s !== 'closed'));
            }
        }
        return $next;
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
        $audit = $this->find($id);
        if (!$audit) {
            return ['ok' => false, 'message' => 'Supplier audit not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$audit['status'];
        if (in_array($from, ['closed', 'void'], true)) {
            return ['ok' => false, 'message' => "Supplier audit is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextStatuses($from, $audit);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        if ($to === 'report_draft' || $to === 'capa_required' || $to === 'closed') {
            if (trim((string)($audit['findings_summary'] ?? '')) === '') {
                return ['ok' => false, 'message' => 'Findings summary is required before advancing.', 'from' => $from, 'to' => $to];
            }
        }
        if ($to === 'closed') {
            $notes = trim((string)($extra['closure_notes'] ?? $audit['closure_notes'] ?? ''));
            if ($notes === '') {
                return ['ok' => false, 'message' => 'Closure notes are required before closing.', 'from' => $from, 'to' => $to];
            }
            if (!empty($audit['capa_required'])) {
                $capaStatus = (string)($audit['capa_status'] ?? '');
                if (!in_array($capaStatus, ['completed', 'not_required'], true)) {
                    return ['ok' => false, 'message' => 'CAPA status must be completed before closing this supplier audit.', 'from' => $from, 'to' => $to];
                }
                try {
                    $st = $this->db->prepare(
                        "SELECT status FROM capas WHERE supplier_audit_id=? AND status NOT IN ('closed','completed','void') LIMIT 1"
                    );
                    $st->execute([$id]);
                    $openCapa = $st->fetchColumn();
                    if ($openCapa) {
                        return ['ok' => false, 'message' => 'Linked CAPA must be completed/closed before closing this supplier audit.', 'from' => $from, 'to' => $to];
                    }
                } catch (\Throwable $e) {
                }
            }
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($to === 'closed') {
            $sets[] = 'closure_notes=?';
            $params[] = trim((string)($extra['closure_notes'] ?? $audit['closure_notes'] ?? ''));
        }
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'supplier_audits' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE supplier_audits SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }
}
