<?php
namespace App\Models;

use App\Core\Model;

/**
 * Capa - GDP CAPA: Corrective and Preventive Actions hub
 * Spec: 07-gdp-compliance.md §7.5
 * Links to: Deviation -> Audit -> Complaint -> Inspection -> Recall
 */
class Capa extends Model
{
    public const SOURCE_TYPES = [
        'deviation'      => 'Deviation',
        'supplier_audit' => 'Supplier Audit',
        'complaint'      => 'Complaint',
        'inspection'     => 'Inspection',
        'recall'         => 'Recall',
        'other'          => 'Other',
    ];

    public const STATUSES = [
        'open'                 => 'Open',
        'in_progress'          => 'In Progress',
        'effectiveness_check'  => 'Effectiveness Check',
        'completed'            => 'Completed',
        'overdue'              => 'Overdue',
        'closed'               => 'Closed',
        'void'                 => 'Void',
    ];

    /** Forward status path only. Void via SoftLifecycle. Terminal: closed. */
    public const TRANSITIONS = [
        'open'                => ['in_progress', 'overdue'],
        'in_progress'         => ['effectiveness_check', 'overdue'],
        'effectiveness_check' => ['completed', 'in_progress'],
        'completed'           => ['closed'],
        'overdue'             => ['in_progress', 'effectiveness_check'],
    ];

    /** Statuses allowed when creating a new CAPA (no terminal skip). */
    public const CREATE_STATUSES = [
        'open'        => 'Open',
        'in_progress' => 'In Progress',
    ];

    public const PRIORITIES = [
        'low'      => 'Low',
        'medium'   => 'Medium',
        'high'     => 'High',
        'critical' => 'Critical',
    ];

    private function buildWhere(array $filters): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['q'])) {
            $like = "%{$filters['q']}%";
            $where[] = "(c.capa_number LIKE ? OR c.title LIKE ? OR c.description LIKE ? OR d.deviation_number LIKE ? OR sa.report_reference LIKE ?)";
            $params = array_merge($params, [$like, $like, $like, $like, $like]);
        }
        if (!empty($filters['source_type']) && isset(self::SOURCE_TYPES[$filters['source_type']])) {
            $where[] = "c.source_type = ?";
            $params[] = $filters['source_type'];
        }
        if (!empty($filters['status']) && isset(self::STATUSES[$filters['status']])) {
            $where[] = "c.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['priority']) && isset(self::PRIORITIES[$filters['priority']])) {
            $where[] = "c.priority = ?";
            $params[] = $filters['priority'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = "c.created_at >= ?";
            $params[] = $filters['date_from'] . ' 00:00:00';
        }
        if (!empty($filters['date_to'])) {
            $where[] = "c.created_at <= ?";
            $params[] = $filters['date_to'] . ' 23:59:59';
        }
        if (!empty($filters['site_id'])) {
            $where[] = 'c.site_id = ?';
            $params[] = (int)$filters['site_id'];
        }
        $scope = \App\Helpers\Auth::siteScopeSql('c.site_id');
        $where[] = $scope['sql'];
        $params = array_merge($params, $scope['params']);

        return [$where, $params];
    }

    private const BASE_SELECT = "SELECT c.*, d.deviation_number, d.title AS deviation_title, sa.report_reference AS audit_report_reference, s.company_name AS audit_supplier_name,
         co.complaint_number, co.title AS complaint_title, mi.inspection_number, r.recall_number,
         u1.name AS assigned_to_name, u2.name AS created_by_name, sp.site_name
         FROM capas c
         LEFT JOIN deviations d ON d.id = c.deviation_id
         LEFT JOIN supplier_audits sa ON sa.id = c.supplier_audit_id
         LEFT JOIN suppliers s ON s.id = sa.supplier_id
         LEFT JOIN complaints co ON co.id = c.complaint_id
         LEFT JOIN mhra_inspections mi ON mi.id = c.mhra_inspection_id
         LEFT JOIN recalls r ON r.id = c.recall_id
         LEFT JOIN users u1 ON u1.id = c.assigned_to
         LEFT JOIN users u2 ON u2.id = c.created_by
         LEFT JOIN site_profiles sp ON sp.id = c.site_id";
    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);

        $cnt = $this->db->prepare(
            "SELECT COUNT(*) FROM capas c
             LEFT JOIN deviations d ON d.id = c.deviation_id
             LEFT JOIN supplier_audits sa ON sa.id = c.supplier_audit_id
             {$wsql}"
        );
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY c.due_date ASC, c.id DESC LIMIT {$perPage} OFFSET {$offset}");
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function exportRows(array $filters): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $wsql = 'WHERE ' . implode(' AND ', $where);
        $stmt = $this->db->prepare(self::BASE_SELECT . " {$wsql} ORDER BY c.due_date ASC");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM capas WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT c.*, d.deviation_number, d.title AS deviation_title, d.severity AS deviation_severity, d.status AS deviation_status,
                    sa.report_reference AS audit_report_reference, sa.overall_rating AS audit_rating, s.company_name AS audit_supplier_name,
                    co.complaint_number, co.title AS complaint_title,
                    mi.inspection_number, sp_mi.site_name AS inspection_site,
                    r.recall_number, r.batch_number AS recall_batch,
                    u1.name AS assigned_to_name, u2.name AS created_by_name,
                    sp.site_name, sp.site_code
             FROM capas c
             LEFT JOIN deviations d ON d.id = c.deviation_id
             LEFT JOIN supplier_audits sa ON sa.id = c.supplier_audit_id
             LEFT JOIN suppliers s ON s.id = sa.supplier_id
             LEFT JOIN complaints co ON co.id = c.complaint_id
             LEFT JOIN mhra_inspections mi ON mi.id = c.mhra_inspection_id
             LEFT JOIN site_profiles sp_mi ON sp_mi.id = mi.site_id
             LEFT JOIN recalls r ON r.id = c.recall_id
             LEFT JOIN users u1 ON u1.id = c.assigned_to
             LEFT JOIN users u2 ON u2.id = c.created_by
             LEFT JOIN site_profiles sp ON sp.id = c.site_id
             WHERE c.id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function activeDeviations(): array
    {
        return $this->db->query("SELECT id, deviation_number, title, severity FROM deviations WHERE status NOT IN ('closed','void') ORDER BY deviation_date DESC LIMIT 100")->fetchAll();
    }

    public function recentAudits(): array
    {
        return $this->db->query("SELECT sa.id, sa.report_reference, sa.overall_rating, s.company_name FROM supplier_audits sa LEFT JOIN suppliers s ON s.id = sa.supplier_id ORDER BY sa.audit_date DESC LIMIT 100")->fetchAll();
    }

    public function openComplaints(): array
    {
        try {
            return $this->db->query("SELECT id, complaint_number, title, source FROM complaints WHERE status NOT IN ('closed','void') ORDER BY received_date DESC LIMIT 100")->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function recentInspections(): array
    {
        try {
            return $this->db->query("SELECT mi.id, mi.inspection_number, sp.site_name AS site, mi.inspection_date, mi.status
                FROM mhra_inspections mi
                LEFT JOIN site_profiles sp ON sp.id = mi.site_id
                WHERE mi.status NOT IN ('void') ORDER BY mi.inspection_date DESC LIMIT 100")->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function recentRecalls(): array
    {
        try {
            return $this->db->query("SELECT id, recall_number, batch_number, recall_class, status FROM recalls WHERE status NOT IN ('void') ORDER BY date_received DESC LIMIT 100")->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** Clear unused source FKs and require the matching FK for non-other sources. */
    public function normalizeSourceFields(array $d): array
    {
        $d['deviation_id'] = (int)($d['deviation_id'] ?? 0) ?: null;
        $d['supplier_audit_id'] = (int)($d['supplier_audit_id'] ?? 0) ?: null;
        $d['complaint_id'] = (int)($d['complaint_id'] ?? 0) ?: null;
        $d['mhra_inspection_id'] = (int)($d['mhra_inspection_id'] ?? 0) ?: null;
        $d['recall_id'] = (int)($d['recall_id'] ?? 0) ?: null;

        $keep = match ($d['source_type'] ?? 'other') {
            'deviation' => 'deviation_id',
            'supplier_audit' => 'supplier_audit_id',
            'complaint' => 'complaint_id',
            'inspection' => 'mhra_inspection_id',
            'recall' => 'recall_id',
            default => null,
        };
        foreach (['deviation_id', 'supplier_audit_id', 'complaint_id', 'mhra_inspection_id', 'recall_id'] as $col) {
            if ($keep !== $col) {
                $d[$col] = null;
            }
        }
        return $d;
    }

    /** @return array<string,string> field => error */
    public function validateSource(array $d): array
    {
        $errors = [];
        $type = $d['source_type'] ?? 'other';
        if (!isset(self::SOURCE_TYPES[$type])) {
            $errors['source_type'] = 'Invalid source type.';
            return $errors;
        }
        $map = [
            'deviation' => ['deviation_id', 'Linked deviation is required for this source.'],
            'supplier_audit' => ['supplier_audit_id', 'Linked supplier audit is required for this source.'],
            'complaint' => ['complaint_id', 'Linked complaint is required for this source.'],
            'inspection' => ['mhra_inspection_id', 'Linked MHRA inspection is required for this source.'],
            'recall' => ['recall_id', 'Linked recall is required for this source.'],
        ];
        if (isset($map[$type]) && empty($d[$map[$type][0]])) {
            $errors[$map[$type][0]] = $map[$type][1];
        }
        return $errors;
    }

    public function create(array $d, int $createdBy): int
    {
        $d = $this->normalizeSourceFields($d);
        $number = $this->nextCapaNumber();

        $stmt = $this->db->prepare(
            "INSERT INTO capas
                (capa_number, title, description, source_type, deviation_id, supplier_audit_id, complaint_id, mhra_inspection_id, recall_id, root_cause, corrective_action, preventive_action, assigned_to, site_id, due_date, effectiveness_check, effectiveness_check_date, status, priority, closure_date, closure_notes, created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        $stmt->execute([
            $number,
            $d['title'],
            $d['description'] ?? null,
            $d['source_type'],
            $d['deviation_id'],
            $d['supplier_audit_id'],
            $d['complaint_id'],
            $d['mhra_inspection_id'],
            $d['recall_id'],
            $d['root_cause'] ?: null,
            $d['corrective_action'] ?: null,
            $d['preventive_action'] ?: null,
            $d['assigned_to'] ?: null,
            !empty($d['site_id']) ? (int)$d['site_id'] : null,
            $d['due_date'] ?: null,
            $d['effectiveness_check'] ?: null,
            $d['effectiveness_check_date'] ?: null,
            $d['status'],
            $d['priority'],
            $d['closure_date'] ?: null,
            $d['closure_notes'] ?: null,
            $createdBy,
        ]);

        $capaId = (int)$this->db->lastInsertId();
        $this->syncBackLinks($capaId, $d, null);
        return $capaId;
    }

    public function update(int $id, array $d): void
    {
        $old = $this->find($id);
        $d = $this->normalizeSourceFields($d);

        $stmt = $this->db->prepare(
            "UPDATE capas SET
                title=?, description=?, source_type=?, deviation_id=?, supplier_audit_id=?, complaint_id=?, mhra_inspection_id=?, recall_id=?,
                root_cause=?, corrective_action=?, preventive_action=?, assigned_to=?, site_id=?, due_date=?, effectiveness_check=?, effectiveness_check_date=?, status=?, priority=?, closure_date=?, closure_notes=?
             WHERE id=?"
        );
        $stmt->execute([
            $d['title'],
            $d['description'] ?? null,
            $d['source_type'],
            $d['deviation_id'],
            $d['supplier_audit_id'],
            $d['complaint_id'],
            $d['mhra_inspection_id'],
            $d['recall_id'],
            $d['root_cause'] ?: null,
            $d['corrective_action'] ?: null,
            $d['preventive_action'] ?: null,
            $d['assigned_to'] ?: null,
            !empty($d['site_id']) ? (int)$d['site_id'] : null,
            $d['due_date'] ?: null,
            $d['effectiveness_check'] ?: null,
            $d['effectiveness_check_date'] ?: null,
            $d['status'],
            $d['priority'],
            $d['closure_date'] ?: null,
            $d['closure_notes'] ?: null,
            $id,
        ]);

        $this->syncBackLinks($id, $d, $old);
    }

    private function syncBackLinks(int $capaId, array $d, ?array $old): void
    {
        $oldDev = $old['deviation_id'] ?? null;
        $newDev = $d['deviation_id'] ?? null;
        if ($oldDev && (int)$oldDev !== (int)$newDev) {
            $this->db->prepare("UPDATE deviations SET capa_id = NULL WHERE id = ? AND capa_id = ?")->execute([$oldDev, $capaId]);
        }
        if ($newDev) {
            $this->db->prepare("UPDATE deviations SET capa_id = ?, status = 'pending_capa' WHERE id = ? AND status NOT IN ('closed','void')")->execute([$capaId, $newDev]);
            // Also stamp CAPA onto any temperature excursion linked to that deviation
            try {
                $this->db->prepare(
                    'UPDATE temperature_excursions SET capa_id=? WHERE deviation_id=? AND (capa_id IS NULL OR capa_id=0)'
                )->execute([$capaId, $newDev]);
            } catch (\Throwable $e) {
            }
        }

        $oldComp = $old['complaint_id'] ?? null;
        $newComp = $d['complaint_id'] ?? null;
        if ($oldComp && (int)$oldComp !== (int)$newComp) {
            $this->db->prepare("UPDATE complaints SET capa_id = NULL WHERE id = ? AND capa_id = ?")->execute([$oldComp, $capaId]);
        }
        if ($newComp) {
            $this->db->prepare("UPDATE complaints SET capa_id = ?, status = IF(status IN ('closed','void'), status, 'pending_capa') WHERE id = ?")->execute([$capaId, $newComp]);
        }

        $oldInsp = $old['mhra_inspection_id'] ?? null;
        $newInsp = $d['mhra_inspection_id'] ?? null;
        if ($oldInsp && (int)$oldInsp !== (int)$newInsp) {
            try {
                $this->db->prepare("UPDATE mhra_inspections SET capa_id = NULL WHERE id = ? AND capa_id = ?")->execute([$oldInsp, $capaId]);
            } catch (\Throwable $e) {
            }
        }
        if ($newInsp) {
            try {
                $this->db->prepare("UPDATE mhra_inspections SET capa_id = ?, status = 'capa_in_progress' WHERE id = ? AND status NOT IN ('closed','void')")->execute([$capaId, $newInsp]);
            } catch (\Throwable $e) {
            }
        }
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for GDP CAPA records. Use SoftLifecycle::void() with a mandatory reason.');
    }

    /** @return list<string> */
    public function allowedNextStatuses(string $from): array
    {
        return self::TRANSITIONS[$from] ?? [];
    }

    /**
     * Advance CAPA along the gated workflow.
     * Completion/closure require bound_esign in $extra (finalised inside the same DB transaction).
     * @return array{ok:bool,message:string,from:?string,to:?string,approval_id:?int}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $ownedTx = !$this->db->inTransaction();
        if ($ownedTx) {
            $this->db->beginTransaction();
        }
        try {
            $lock = $this->db->prepare('SELECT * FROM capas WHERE id = ? FOR UPDATE');
            $lock->execute([$id]);
            $capa = $lock->fetch(\PDO::FETCH_ASSOC);
            if (!$capa) {
                throw new \RuntimeException('CAPA not found.');
            }
            $from = (string)$capa['status'];
            if (in_array($from, ['closed', 'void'], true)) {
                throw new \RuntimeException("CAPA is {$from}; status cannot advance.");
            }
            $allowed = $this->allowedNextStatuses($from);
            if (!in_array($to, $allowed, true)) {
                throw new \RuntimeException("Cannot move from {$from} to {$to}.");
            }

            if ($to === 'effectiveness_check') {
                if (trim((string)($capa['corrective_action'] ?? '')) === '' || trim((string)($capa['preventive_action'] ?? '')) === '') {
                    throw new \RuntimeException('Record corrective and preventive actions before effectiveness check.');
                }
            }
            if ($to === 'completed') {
                if (trim((string)($capa['effectiveness_check'] ?? '')) === '') {
                    throw new \RuntimeException('Effectiveness check plan/notes are required before completing.');
                }
                if (empty($capa['effectiveness_check_date'])) {
                    throw new \RuntimeException('Effectiveness check date is required before completing.');
                }
            }

            $approvalId = null;
            if (in_array($to, ['completed', 'closed'], true)) {
                if (empty($extra['bound_esign']) || !is_array($extra['bound_esign'])) {
                    throw new \RuntimeException('CAPA ' . $to . ' requires a bound electronic signature.');
                }
                if ($to === 'closed' && !empty($extra['closure_notes'])) {
                    $capa['closure_notes'] = $extra['closure_notes'];
                }
                $livePayload = self::closureCanonicalPayload($id, $capa, $to);
                $fin = \App\Services\EsignService::finalizeDeferred($extra['bound_esign'], $livePayload);
                if (empty($fin['ok'])) {
                    throw new \RuntimeException(implode(' ', array_values($fin['errors'] ?? ['Signature bind failed.'])));
                }
                $approvalId = (int)($fin['approval_id'] ?? 0);
            }

            $sets = ['status=?'];
            $params = [$to];
            if ($to === 'closed') {
                $closureDate = $extra['closure_date'] ?? ($capa['closure_date'] ?: date('Y-m-d'));
                $sets[] = 'closure_date=?';
                $params[] = $closureDate;
                if (!empty($extra['closure_notes'])) {
                    $sets[] = 'closure_notes=?';
                    $params[] = $extra['closure_notes'];
                }
            }
            try {
                $col = $this->db->query(
                    "SELECT COUNT(*) FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'capas' AND COLUMN_NAME = 'status_changed_at'"
                )->fetchColumn();
                if ((int)$col > 0) {
                    $sets[] = 'status_changed_at=NOW()';
                }
            } catch (\Throwable $e) {
            }
            $params[] = $id;
            $this->db->prepare('UPDATE capas SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

            if ($ownedTx) {
                $this->db->commit();
            }

            return [
                'ok' => true,
                'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
                'from' => $from,
                'to' => $to,
                'approval_id' => $approvalId,
            ];
        } catch (\Throwable $e) {
            if ($ownedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return [
                'ok' => false,
                'message' => $e->getMessage(),
                'from' => isset($from) ? $from : null,
                'to' => $to,
                'approval_id' => null,
            ];
        }
    }

    public static function closureCanonicalPayload(int $id, array $capa, string $statusTo): array
    {
        return [
            'capa_id' => $id,
            'capa_number' => $capa['capa_number'] ?? null,
            'title' => $capa['title'] ?? null,
            'site_id' => $capa['site_id'] ?? null,
            'status_from' => $capa['status'] ?? null,
            'status_to' => $statusTo,
            'corrective_action' => $capa['corrective_action'] ?? null,
            'preventive_action' => $capa['preventive_action'] ?? null,
            'effectiveness_check' => $capa['effectiveness_check'] ?? null,
            'effectiveness_check_date' => $capa['effectiveness_check_date'] ?? null,
            'closure_notes' => $capa['closure_notes'] ?? null,
        ];
    }

    /** True if moving from→to is a legal single-step (or no change). */
    public function isAllowedStatusChange(string $from, string $to): bool
    {
        if ($from === $to) {
            return true;
        }
        return in_array($to, $this->allowedNextStatuses($from), true);
    }

    private function nextCapaNumber(): string
    {
        $year = date('Y');
        $stmt = $this->db->prepare("SELECT capa_number FROM capas WHERE capa_number LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute(["CAPA-{$year}-%"]);
        $last = $stmt->fetchColumn();
        if ($last && preg_match('/CAPA-\d{4}-(\d+)/', $last, $m)) {
            $next = (int)$m[1] + 1;
        } else {
            $cnt = (int)$this->db->query("SELECT COUNT(*) FROM capas")->fetchColumn();
            $next = $cnt + 1;
        }
        return sprintf('CAPA-%s-%04d', $year, $next);
    }

    public function sites(): array
    {
        try {
            return $this->db->query('SELECT id, site_name FROM site_profiles ORDER BY site_name')->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function kpis(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('site_id');
        $run = function (string $extra) use ($scope): int {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM capas WHERE {$extra} AND {$scope['sql']}");
            $stmt->execute($scope['params']);
            return (int)$stmt->fetchColumn();
        };
        return [
            'total'       => $run('1=1'),
            'open'        => $run("status = 'open'"),
            'in_progress' => $run("status = 'in_progress'"),
            'overdue'     => $run("(status = 'overdue' OR (due_date < CURDATE() AND status NOT IN ('closed','void','completed')))"),
            'closed'      => $run("status = 'closed'"),
        ];
    }
}
