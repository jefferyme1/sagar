<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

class GdpGapAnalysis extends Model
{
    public const STATUSES = [
        'green' => 'Green - Compliant',
        'amber' => 'Amber - Needs Review',
        'red' => 'Red - Missing / Overdue',
    ];

    public const OVERALL = [
        'inspection_ready' => 'Inspection Ready',
        'minor_actions' => 'Minor Actions',
        'major_actions' => 'Major Actions',
        'not_ready' => 'Not Ready',
    ];

    public const LIFECYCLE = [
        'draft' => 'Draft',
        'final' => 'Final',
        'void' => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'draft' => ['final'],
    ];

    public const CREATE_STATUSES = [
        'draft' => 'Draft',
    ];

    private const BASE_SELECT = "SELECT g.*, u.name AS assessed_by_name, sp.site_name, mi.inspection_number,
            fb.name AS finalized_by_name
         FROM gdp_gap_analyses g
         LEFT JOIN users u ON u.id = g.assessed_by
         LEFT JOIN site_profiles sp ON sp.id = g.site_id
         LEFT JOIN mhra_inspections mi ON mi.id = g.mhra_inspection_id
         LEFT JOIN users fb ON fb.id = g.finalized_by";

    public function paginate(int $page, int $perPage, bool $includeVoid = false): array
    {
        $where = $includeVoid ? ['1=1'] : ["g.status <> 'void'"];
        $params = [];
        $scope = \App\Helpers\Auth::siteScopeSql('g.site_id');
        $where[] = $scope['sql'];
        $params = $scope['params'];
        $wsql = implode(' AND ', $where);
        $cnt = $this->db->prepare("SELECT COUNT(*) FROM gdp_gap_analyses g WHERE {$wsql}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();
        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(self::BASE_SELECT . " WHERE {$wsql} ORDER BY g.assessment_date DESC, g.id DESC LIMIT {$perPage} OFFSET {$offset}");
        $stmt->execute($params);
        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM gdp_gap_analyses WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $s = $this->db->prepare(self::BASE_SELECT . ' WHERE g.id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function items(int $analysisId): array
    {
        $s = $this->db->prepare(
            "SELECT * FROM gdp_gap_analysis_items
             WHERE analysis_id=? AND COALESCE(row_status,'active')<>'void'
             ORDER BY sort_order, id"
        );
        $s->execute([$analysisId]);
        return $s->fetchAll();
    }

    public function users(): array
    {
        return $this->db->query('SELECT id, name FROM users ORDER BY name')->fetchAll();
    }

    public function sites(): array
    {
        try {
            return $this->db->query('SELECT id, site_name FROM site_profiles ORDER BY site_name')->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function mhraInspections(): array
    {
        try {
            return $this->db->query(
                "SELECT m.id, m.inspection_number, m.inspection_date, m.site_id, sp.site_name AS site
                 FROM mhra_inspections m
                 LEFT JOIN site_profiles sp ON sp.id = m.site_id
                 WHERE COALESCE(m.status,'') <> 'void'
                 ORDER BY m.inspection_date DESC, m.id DESC LIMIT 100"
            )->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Live readiness checklist against real module data (not table-existence stubs).
     * Each item may include source_route for deep-links.
     */
    public function generateLiveChecklist(): array
    {
        $q = function (string $sql): int {
            try {
                return (int)$this->db->query($sql)->fetchColumn();
            } catch (\Throwable $e) {
                return -1;
            }
        };

        $items = [];
        $add = function (
            string $key,
            string $label,
            string $module,
            string $route,
            string $status,
            string $evidence,
            string $action,
            int $sort
        ) use (&$items): void {
            $items[] = [
                'item_key' => $key,
                'item_label' => $label,
                'linked_module' => $module,
                'source_route' => $route,
                'status' => $status,
                'evidence_summary' => $evidence,
                'action_required' => $action,
                'sort_order' => $sort,
            ];
        };

        // SOPs
        $sopsTotal = $q("SELECT COUNT(*) FROM sops WHERE COALESCE(status,'') <> 'void'");
        $sopsOverdue = $q("SELECT COUNT(*) FROM sops WHERE review_date IS NOT NULL AND review_date < CURDATE() AND status IN ('approved','effective')");
        if ($sopsTotal < 0) {
            $add('sops_reviewed', 'SOPs complete and reviewed', 'sops', '/sop', 'amber', 'SOP table unavailable.', 'Restore SOP module.', 10);
        } else {
            $st = $sopsTotal === 0 ? 'red' : ($sopsOverdue > 0 ? 'amber' : 'green');
            $add('sops_reviewed', 'SOPs complete and reviewed', 'sops', '/sop', $st,
                "{$sopsTotal} SOP(s); {$sopsOverdue} overdue review(s).",
                $sopsTotal === 0 ? 'Create controlled SOP library.' : ($sopsOverdue > 0 ? 'Review overdue SOPs.' : ''), 10);
        }

        // Document control
        $docsOverdue = $q("SELECT COUNT(*) FROM document_controls WHERE review_date IS NOT NULL AND review_date < CURDATE() AND status IN ('approved','effective')");
        $add('documents_current', 'Controlled documents current', 'document_controls', '/document-control',
            $docsOverdue > 0 ? 'amber' : 'green',
            $docsOverdue < 0 ? 'Document control unavailable.' : "{$docsOverdue} controlled document(s) overdue review.",
            $docsOverdue > 0 ? 'Review/supersede overdue controlled documents.' : '', 20);

        // Suppliers / customers
        $supDue = $q("SELECT COUNT(*) FROM suppliers WHERE next_audit_due IS NOT NULL AND next_audit_due < CURDATE() AND approved_status='approved'");
        $add('supplier_reviews', 'Supplier reviews complete', 'suppliers', '/supplier',
            $supDue > 0 ? 'amber' : 'green',
            "{$supDue} supplier review/audit(s) overdue.",
            $supDue > 0 ? 'Complete supplier reviews/audits.' : '', 30);

        $custDue = $q("SELECT COUNT(*) FROM customers WHERE next_review_date IS NOT NULL AND next_review_date < CURDATE() AND account_status='active'");
        $add('customer_reviews', 'Customer reviews complete', 'customers', '/customer',
            $custDue > 0 ? 'amber' : 'green',
            "{$custDue} customer review(s) overdue.",
            $custDue > 0 ? 'Complete customer qualification reviews.' : '', 40);

        // Temperature excursions (not just log OOR flags)
        $teOpen = $q("SELECT COUNT(*) FROM temperature_excursions WHERE status IN ('open','investigating','pending_rp')");
        $teRecent = $q("SELECT COUNT(*) FROM temperature_excursions WHERE created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY) AND status <> 'void'");
        $teStatus = $teOpen > 0 ? 'red' : ($teRecent > 3 ? 'amber' : 'green');
        $add('temperature_records', 'Temperature excursions controlled', 'temperature_excursions', '/temperature-excursion',
            $teOpen < 0 ? 'amber' : $teStatus,
            $teOpen < 0 ? 'Temperature excursion module unavailable.' : "{$teOpen} open TE(s); {$teRecent} in last 90 days.",
            $teOpen > 0 ? 'Investigate / RP disposition open temperature excursions.' : '', 50);

        // CAPA
        $capaOver = $q("SELECT COUNT(*) FROM capas WHERE due_date IS NOT NULL AND due_date < CURDATE() AND status NOT IN ('completed','closed','void')");
        $add('capa_overdue', 'CAPA overdue', 'capas', '/capa',
            $capaOver > 0 ? 'red' : 'green',
            "{$capaOver} overdue open CAPA(s).",
            $capaOver > 0 ? 'Close or re-baseline overdue CAPA.' : '', 60);

        // Change control
        $ccOpen = $q("SELECT COUNT(*) FROM change_controls WHERE status NOT IN ('closed','void','completed','rejected')");
        $add('change_controls_open', 'Change controls open', 'change_controls', '/change-control',
            $ccOpen > 5 ? 'amber' : 'green',
            "{$ccOpen} open change control(s).",
            $ccOpen > 5 ? 'Review and close stale change controls.' : '', 70);

        // Recalls / falsified / defective
        $recOpen = $q("SELECT COUNT(*) FROM recalls WHERE status NOT IN ('closed','void')");
        $add('recalls_tested', 'Recalls tested / open recalls controlled', 'recalls', '/recall',
            $recOpen > 0 ? 'amber' : 'green',
            "{$recOpen} open recall workflow(s).",
            $recOpen > 0 ? 'Close recall contact logs and closure evidence.' : '', 80);

        $fmOpen = $q("SELECT COUNT(*) FROM falsified_medicines WHERE status NOT IN ('closed','void')");
        $add('falsified_closed', 'Falsified medicine cases controlled', 'falsified_medicines', '/falsified-medicine',
            $fmOpen > 0 ? 'amber' : 'green',
            "{$fmOpen} open suspected falsified medicine case(s).",
            $fmOpen > 0 ? 'Complete RP/MHRA decision and closure.' : '', 90);

        $defOpen = $q("SELECT COUNT(*) FROM defective_stock WHERE status NOT IN ('closed','void','disposed','released')");
        $add('defective_stock_closed', 'Defective stock controlled', 'defective_stock', '/defective-stock',
            $defOpen > 0 ? 'amber' : 'green',
            "{$defOpen} active defective stock record(s).",
            $defOpen > 0 ? 'Complete QA/disposal/release workflow.' : '', 100);

        // Audits
        $audDue = $q("SELECT COUNT(*) FROM audits WHERE next_audit_due IS NOT NULL AND next_audit_due < CURDATE() AND status='closed'");
        $audOpenCrit = $q("SELECT COUNT(*) FROM audits WHERE overall_rating='critical' AND status NOT IN ('closed','void')");
        $add('audits_completed', 'Audits completed', 'audits', '/audit',
            $audOpenCrit > 0 ? 'red' : ($audDue > 0 ? 'amber' : 'green'),
            "{$audDue} audit(s) overdue next due; {$audOpenCrit} open critical audit(s).",
            $audOpenCrit > 0 ? 'Address critical audit immediately.' : ($audDue > 0 ? 'Schedule overdue audit.' : ''), 110);

        // Training — real overdue/pending counts
        $trainPending = $q("SELECT COUNT(*) FROM training_matrix WHERE status IN ('pending','overdue','due') OR (status NOT IN ('completed','void','cancelled') AND due_date IS NOT NULL AND due_date < CURDATE())");
        $signPending = $q("SELECT COUNT(*) FROM sop_signoffs WHERE status='pending'");
        $trainStatus = ($trainPending < 0 && $signPending < 0) ? 'amber'
            : (($trainPending > 0 || $signPending > 0) ? ($trainPending > 10 || $signPending > 10 ? 'red' : 'amber') : 'green');
        $add('training_read_sign', 'Staff training and read-and-sign complete', 'training_matrix', '/training-matrix',
            $trainStatus,
            ($trainPending < 0 ? 'Training matrix unavailable. ' : "{$trainPending} training matrix item(s) pending/overdue. ")
            . ($signPending < 0 ? 'SOP signoffs unavailable.' : "{$signPending} pending SOP signoff(s)."),
            ($trainPending > 0 || $signPending > 0) ? 'Complete overdue training and pending SOP signoffs.' : '', 120);

        // Premises — calibration overdue + mapping overdue + open TE already covered
        $calOver = $q("SELECT COUNT(*) FROM calibration_certificates WHERE next_due_date < CURDATE() AND COALESCE(result,'') <> 'void'");
        $mapOver = $q("SELECT COUNT(*) FROM temperature_mappings WHERE next_mapping_due IS NOT NULL AND next_mapping_due < CURDATE() AND status NOT IN ('void','not_applicable')");
        $premIssues = $q("SELECT COUNT(*) FROM premises_checks WHERE status IN ('issue_found','follow_up_required')");
        $premStatus = ($calOver > 0 || $mapOver > 0) ? 'amber' : (($premIssues > 0) ? 'amber' : 'green');
        if ($calOver < 0 && $mapOver < 0) {
            $premStatus = 'amber';
        }
        $add('premises_equipment', 'Calibration, mapping and premises checks current', 'premises_equipment', '/premises-equipment',
            $premStatus,
            ($calOver < 0 ? 'Calibration data unavailable. ' : "{$calOver} calibration(s) past next due. ")
            . ($mapOver < 0 ? 'Mapping data unavailable. ' : "{$mapOver} mapping(s) overdue. ")
            . ($premIssues < 0 ? '' : "{$premIssues} premises check(s) need follow-up."),
            ($calOver > 0 || $mapOver > 0 || $premIssues > 0) ? 'Update calibrations, remapping or premises follow-ups.' : '', 130);

        // Deviations open
        $devOpen = $q("SELECT COUNT(*) FROM deviations WHERE status NOT IN ('closed','void')");
        $add('deviations_open', 'Open deviations controlled', 'deviations', '/deviation',
            $devOpen > 10 ? 'amber' : 'green',
            "{$devOpen} open deviation(s).",
            $devOpen > 10 ? 'Review and close stale deviations / raise CAPA where needed.' : '', 140);

        // Workflow tasks overdue
        $taskOver = $q("SELECT COUNT(*) FROM workflow_tasks WHERE status IN ('open','in_progress') AND due_date IS NOT NULL AND due_date < CURDATE()");
        $add('workflow_tasks', 'Workflow tasks on track', 'workflow_tasks', '/workflow-tasks',
            $taskOver > 0 ? 'amber' : ($taskOver < 0 ? 'green' : 'green'),
            $taskOver < 0 ? 'Workflow tasks module not present.' : "{$taskOver} overdue workflow task(s).",
            $taskOver > 0 ? 'Complete or re-assign overdue workflow tasks.' : '', 150);

        // Evidence register activity
        $evCount = $q("SELECT COUNT(*) FROM evidence_attachments WHERE COALESCE(status,'active') IN ('active','superseded')");
        $add('evidence_register', 'Evidence register in use', 'evidence_attachments', '/evidence-attachment',
            $evCount === 0 ? 'amber' : 'green',
            $evCount < 0 ? 'Evidence module unavailable.' : "{$evCount} active/superseded evidence attachment(s).",
            $evCount === 0 ? 'Attach evidence to QMS records before inspection.' : '', 160);

        return $items;
    }

    public function createFromChecklist(array $d, array $items, int $createdBy): int
    {
        $counts = ['green' => 0, 'amber' => 0, 'red' => 0];
        foreach ($items as $it) {
            $counts[$it['status']] = ($counts[$it['status']] ?? 0) + 1;
        }
        $overall = $counts['red'] > 0
            ? 'not_ready'
            : ($counts['amber'] > 3 ? 'major_actions' : ($counts['amber'] > 0 ? 'minor_actions' : 'inspection_ready'));

        $this->db->beginTransaction();
        try {
            $num = $this->nextNumber();
            $stmt = $this->db->prepare(
                'INSERT INTO gdp_gap_analyses
                 (analysis_number, assessment_date, assessed_by, site_id, mhra_inspection_id, overall_status, status,
                  green_count, amber_count, red_count, summary, created_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $stmt->execute([
                $num,
                $d['assessment_date'],
                $d['assessed_by'] ?: null,
                !empty($d['site_id']) ? (int)$d['site_id'] : null,
                !empty($d['mhra_inspection_id']) ? (int)$d['mhra_inspection_id'] : null,
                $overall,
                'draft',
                $counts['green'],
                $counts['amber'],
                $counts['red'],
                $d['summary'] ?: null,
                $createdBy,
            ]);
            $id = (int)$this->db->lastInsertId();
            foreach ($items as $it) {
                try {
                    $s = $this->db->prepare(
                        "INSERT INTO gdp_gap_analysis_items
                         (analysis_id, item_key, item_label, linked_module, source_route, status, evidence_summary, action_required, sort_order, row_status)
                         VALUES (?,?,?,?,?,?,?,?,?,?)"
                    );
                    $s->execute([
                        $id,
                        $it['item_key'],
                        $it['item_label'],
                        $it['linked_module'],
                        $it['source_route'] ?? null,
                        $it['status'],
                        $it['evidence_summary'],
                        $it['action_required'],
                        $it['sort_order'],
                        'active',
                    ]);
                } catch (\Throwable $e) {
                    $s = $this->db->prepare(
                        'INSERT INTO gdp_gap_analysis_items
                         (analysis_id, item_key, item_label, linked_module, source_route, status, evidence_summary, action_required, sort_order)
                         VALUES (?,?,?,?,?,?,?,?,?)'
                    );
                    $s->execute([
                        $id,
                        $it['item_key'],
                        $it['item_label'],
                        $it['linked_module'],
                        $it['source_route'] ?? null,
                        $it['status'],
                        $it['evidence_summary'],
                        $it['action_required'],
                        $it['sort_order'],
                    ]);
                }
            }
            $this->db->commit();
            return $id;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function updateItem(int $itemId, array $d): void
    {
        $prev = $this->db->prepare('SELECT status FROM gdp_gap_analysis_items WHERE id=?');
        $prev->execute([$itemId]);
        $oldStatus = (string)($prev->fetchColumn() ?: '');
        $newStatus = (string)($d['status'] ?? '');
        $sets = 'status=?, evidence_summary=?, action_required=?';
        $params = [$newStatus, $d['evidence_summary'] ?: null, $d['action_required'] ?: null];
        if ($oldStatus !== $newStatus) {
            try {
                $chk = $this->db->query(
                    "SELECT COUNT(*) FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'gdp_gap_analysis_items' AND COLUMN_NAME = 'status_changed_at'"
                )->fetchColumn();
                if ((int)$chk > 0) {
                    $sets .= ', status_changed_at=NOW()';
                }
            } catch (\Throwable $e) {
            }
        }
        $params[] = $itemId;
        $this->db->prepare("UPDATE gdp_gap_analysis_items SET {$sets} WHERE id=?")->execute($params);
        $analysisId = (int)$this->db->query('SELECT analysis_id FROM gdp_gap_analysis_items WHERE id=' . (int)$itemId)->fetchColumn();
        $this->recount($analysisId);
    }

    public function voidItem(int $itemId, string $reason): array
    {
        $s = $this->db->prepare('SELECT * FROM gdp_gap_analysis_items WHERE id=?');
        $s->execute([$itemId]);
        $row = $s->fetch() ?: null;
        if (!$row) {
            return ['ok' => false, 'message' => 'Gap item not found.'];
        }
        $result = SoftLifecycle::void(
            'gdp_gap_analysis_items',
            $itemId,
            $reason,
            'GDP Gap Analysis',
            'gdp_gap_analysis_item',
            (string)($row['item_key'] ?? $itemId),
            null,
            'row_status'
        );
        if (!empty($result['ok'])) {
            $this->recount((int)$row['analysis_id']);
        }
        return $result;
    }

    public function deleteItem(int $itemId): void
    {
        throw new \RuntimeException('Hard delete disabled for GDP gap analysis items. Use SoftLifecycle::void() with a mandatory reason.');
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
     * draft→final with finalize guards. Void via SoftLifecycle.
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Analysis not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['final', 'void'], true)) {
            return ['ok' => false, 'message' => "Analysis is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextStatuses($from, $row);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }
        if ($to === 'final') {
            if (empty($row['assessment_date'])) {
                return ['ok' => false, 'message' => 'Assessment date is required before finalize.', 'from' => $from, 'to' => $to];
            }
            $itemCount = (int)$this->db->query(
                "SELECT COUNT(*) FROM gdp_gap_analysis_items
                 WHERE analysis_id=" . (int)$id . " AND COALESCE(row_status,'active')<>'void'"
            )->fetchColumn();
            if ($itemCount < 1) {
                return ['ok' => false, 'message' => 'Checklist items are required before finalize.', 'from' => $from, 'to' => $to];
            }
            $this->recount($id);
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($to === 'final') {
            $sets[] = 'finalized_at=NOW()';
            $sets[] = 'finalized_by=?';
            $params[] = $by ?: null;
        }
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'gdp_gap_analyses' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE gdp_gap_analyses SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => $to === 'final'
                ? 'Analysis finalized (internal snapshot only — not MHRA approval).'
                : 'Status advanced from ' . $from . ' to ' . $to . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    public function finalize(int $id, int $by): array
    {
        $result = $this->advanceStatus($id, 'final', $by);
        return ['ok' => $result['ok'], 'message' => $result['message']];
    }

    public function void(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Analysis not found.'];
        }
        return SoftLifecycle::void(
            'gdp_gap_analyses',
            $id,
            $reason,
            'GDP Gap Analysis',
            'gdp_gap_analysis',
            $row['analysis_number'] ?? (string)$id
        );
    }

    public function exportData(int $id): array
    {
        return [
            'analysis' => $this->findForView($id),
            'items' => $this->items($id),
            'disclaimer' => 'Internal GDP readiness snapshot only. Does not constitute MHRA approval, GDP certification, or a claim of inspection readiness by a competent authority.',
            'generated_at' => date('c'),
        ];
    }

    private function recount(int $id): void
    {
        if (!$id) {
            return;
        }
        $counts = ['green' => 0, 'amber' => 0, 'red' => 0];
        $s = $this->db->prepare(
            "SELECT status, COUNT(*) c FROM gdp_gap_analysis_items
             WHERE analysis_id=? AND COALESCE(row_status,'active')<>'void'
             GROUP BY status"
        );
        $s->execute([$id]);
        foreach ($s->fetchAll() as $r) {
            $counts[$r['status']] = (int)$r['c'];
        }
        $overall = $counts['red'] > 0
            ? 'not_ready'
            : ($counts['amber'] > 3 ? 'major_actions' : ($counts['amber'] > 0 ? 'minor_actions' : 'inspection_ready'));
        $this->db->prepare('UPDATE gdp_gap_analyses SET green_count=?, amber_count=?, red_count=?, overall_status=? WHERE id=?')
            ->execute([$counts['green'], $counts['amber'], $counts['red'], $overall, $id]);
    }

    private function nextNumber(): string
    {
        $year = date('Y');
        $s = $this->db->prepare('SELECT analysis_number FROM gdp_gap_analyses WHERE analysis_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["GAP-{$year}-%"]);
        $last = $s->fetchColumn();
        $next = ($last && preg_match('/GAP-\d{4}-(\d+)/', $last, $m))
            ? ((int)$m[1] + 1)
            : ((int)$this->db->query('SELECT COUNT(*) FROM gdp_gap_analyses')->fetchColumn() + 1);
        return sprintf('GAP-%s-%04d', $year, $next);
    }
}
