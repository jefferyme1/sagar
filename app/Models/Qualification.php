<?php
namespace App\Models;

use App\Core\Model;
use App\Services\AuthorityDelegationService;
use App\Services\SoftLifecycle;

/**
 * Customer / Supplier Qualification Dossier (PQD).
 * Checklist + documents + licence reviews + RP approval gate.
 */
class Qualification extends Model
{
    public const TYPES = [
        'customer' => 'Customer Qualification',
        'supplier' => 'Supplier Qualification',
    ];

    /** qualification_documents lifecycle */
    public const DOC_STATUSES = [
        'active' => 'Active',
        'superseded' => 'Superseded',
        'void' => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle. */
    public const DOC_TRANSITIONS = [
        'active' => ['superseded'],
    ];

    public const DECISIONS = [
        'pending' => 'Pending',
        'approved' => 'Approve — full approval',
        'conditional' => 'Conditional — partial / temporary approval',
        'rejected' => 'Rejected',
        'suspended' => 'Suspended',
    ];

    public const DOSSIER = [
        'draft' => 'Draft',
        'in_progress' => 'In progress',
        'pending_rp' => 'Pending RP approval',
        'approved' => 'Approved (full)',
        'conditional' => 'Conditional (partial / temporary)',
        'rejected' => 'Rejected',
        'suspended' => 'Suspended',
        'under_review' => 'Under review',
    ];

    public const RISK = [
        'low' => 'Low',
        'medium' => 'Medium',
        'high' => 'High',
        'critical' => 'Critical',
    ];

    /** SoftLifecycle: create=active; void via SoftLifecycle. Separate from dossier_status workflow. */
    public const STATUSES = [
        'active' => 'Active',
        'void' => 'Void',
    ];

    /** No forward SoftLifecycle transitions — void only. */
    public const TRANSITIONS = [];

    public const ITEM_STATUS = [
        'not_started' => 'Not started',
        'received' => 'Received',
        'verified' => 'Verified',
        'overdue' => 'Overdue',
        'na' => 'N/A',
    ];

    /**
     * Checklist item path. Side effects: verified sets verified_by/at;
     * document upload may set not_started→received. No e-sign on verify (not previously gated).
     */
    public const ITEM_TRANSITIONS = [
        'not_started' => ['received', 'overdue', 'na'],
        'received' => ['verified', 'overdue', 'na', 'not_started'],
        'verified' => [],
        'overdue' => ['received', 'verified', 'na', 'not_started'],
        'na' => ['not_started', 'received'],
    ];

    /** Default GDP account-opening checklist (customer & supplier). Interactive Yes/Received/N/A UI. */
    public const CHECKLIST_TEMPLATE = [
        ['account_opening', 'Account opening form', 'Completed application with legal entity, contacts and intended activities.', 1, 10],
        ['company_identity', 'Company identity checks', 'Companies House / VAT / trading name verification.', 1, 20],
        ['licences', 'Licences & authorisations', 'WDA / pharmacy / manufacturer / specials licences as applicable; copies held.', 1, 30],
        ['gdp_certificate', 'GDP / quality certificate', 'Current GDP certificate or equivalent quality evidence on file.', 1, 35],
        ['due_diligence', 'Due diligence questionnaire', 'Questionnaire, references, MHRA/GDP status checks.', 1, 40],
        ['risk_assessment', 'Risk assessment', 'Documented risk rating and rationale.', 1, 50],
        ['technical_agreement', 'Technical / quality agreement', 'Signed GDP responsibilities agreement (both parties).', 1, 60],
        ['sops_quality_system', 'SOPs / quality system', 'Partner confirms documented SOPs covering receipt, storage, dispatch, recall.', 0, 65],
        ['temperature_control', 'Temperature control capability', 'Ambient and/or cold-chain capability confirmed where products require it.', 0, 68],
        ['competency_contacts', 'Key contacts & competency', 'Named quality/RP/recall contacts and competency notes.', 1, 70],
        ['communication', 'Direct email / communication trail', 'Quality, recall and accounts email evidence.', 1, 80],
        ['signature_pack', 'Signed agreements pack', 'Wet-ink or e-signed agreements uploaded.', 1, 90],
        ['rp_approval', 'RP approval to trade', 'Responsible Person approval after dossier completeness check.', 1, 100],
    ];

    private const BASE = "SELECT q.*, c.customer_name, s.company_name,
        r.name rp_approved_by_name, u.name created_by_name, sp.site_name
        FROM qualifications q
        LEFT JOIN customers c ON c.id=q.customer_id
        LEFT JOIN suppliers s ON s.id=q.supplier_id
        LEFT JOIN users r ON r.id=q.rp_approved_by
        LEFT JOIN users u ON u.id=q.created_by
        LEFT JOIN site_profiles sp ON sp.id=q.site_id";

    private const BASE_DOSSIER = "SELECT q.*, c.customer_name, c.linked_supplier_id, s.company_name, s.linked_customer_id,
        r.name rp_approved_by_name, u.name created_by_name, ta.agreement_number, sp.site_name
        FROM qualifications q
        LEFT JOIN customers c ON c.id=q.customer_id
        LEFT JOIN suppliers s ON s.id=q.supplier_id
        LEFT JOIN users r ON r.id=q.rp_approved_by
        LEFT JOIN users u ON u.id=q.created_by
        LEFT JOIN technical_agreements ta ON ta.id=q.technical_agreement_id
        LEFT JOIN site_profiles sp ON sp.id=q.site_id";

    private function baseSql(): string
    {
        if (!$this->hasDossierColumns()) {
            return self::BASE;
        }
        $sql = self::BASE_DOSSIER;
        if ($this->hasSubmissionColumns()) {
            $sql = str_replace(
                'r.name rp_approved_by_name, u.name created_by_name,',
                'r.name rp_approved_by_name, u.name created_by_name, sb.name submitted_by_name,',
                $sql
            );
            $sql .= ' LEFT JOIN users sb ON sb.id=q.submitted_by';
        }
        if ($this->hasReturnColumns()) {
            $sql = str_replace(
                'r.name rp_approved_by_name, u.name created_by_name,',
                'r.name rp_approved_by_name, u.name created_by_name, rb.name returned_by_name,',
                $sql
            );
            $sql .= ' LEFT JOIN users rb ON rb.id=q.returned_by';
        }
        return $sql;
    }

    public function rows(array $f = []): array
    {
        $w = ['1=1'];
        $p = [];
        if ($this->hasSoftLifecycleColumns()) {
            $w[] = "COALESCE(q.status,'active') <> 'void'";
        }
        if (!empty($f['type'])) {
            $w[] = 'q.party_type=?';
            $p[] = $f['type'];
        }
        if (!empty($f['dossier_status']) && isset(self::DOSSIER[$f['dossier_status']])) {
            $w[] = 'q.dossier_status=?';
            $p[] = $f['dossier_status'];
        }
        if (!empty($f['decision'])) {
            $w[] = 'q.approval_decision=?';
            $p[] = $f['decision'];
        }
        if (!empty($f['site_id'])) {
            $w[] = 'q.site_id=?';
            $p[] = (int)$f['site_id'];
        }
        if ($this->hasReturnColumns()) {
            $returnedSql = "q.dossier_status IN ('draft','in_progress','under_review')
                AND q.returned_at IS NOT NULL
                AND (q.submitted_at IS NULL OR q.returned_at > q.submitted_at)";
            if (($f['queue'] ?? '') === 'returned') {
                $w[] = '(' . $returnedSql . ')';
            } elseif (($f['queue'] ?? '') === 'working') {
                $w[] = "q.dossier_status IN ('draft','in_progress','under_review')";
                $w[] = 'NOT (' . $returnedSql . ')';
            } elseif (($f['queue'] ?? '') === 'awaiting_rp') {
                $w[] = "q.dossier_status='pending_rp'";
            }
        } elseif (($f['queue'] ?? '') === 'working') {
            $w[] = "q.dossier_status IN ('draft','in_progress','under_review')";
        } elseif (($f['queue'] ?? '') === 'awaiting_rp') {
            $w[] = "q.dossier_status='pending_rp'";
        }
        $scope = \App\Helpers\Auth::siteScopeSql('q.site_id');
        $w[] = $scope['sql'];
        $p = array_merge($p, $scope['params']);
        $st = $this->db->prepare($this->baseSql() . ' WHERE ' . implode(' AND ', $w) . ' ORDER BY q.review_due_date ASC, q.id DESC');
        $st->execute($p);
        return $st->fetchAll();
    }

    /** @return list<array{id:int,site_name:string}> */
    public function siteProfiles(): array
    {
        try {
            return $this->db->query("SELECT id, site_name FROM site_profiles WHERE status IN ('active','under_review') ORDER BY site_name")->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function applySiteId(array $d): array
    {
        $siteId = (int)($d['site_id'] ?? 0) ?: null;
        if ($siteId) {
            try {
                $s = $this->db->prepare('SELECT id FROM site_profiles WHERE id=?');
                $s->execute([$siteId]);
                if ($s->fetchColumn()) {
                    $d['site_id'] = $siteId;
                    return $d;
                }
            } catch (\Throwable $e) {
            }
        }
        $d['site_id'] = null;
        return $d;
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM qualifications WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $s = $this->db->prepare($this->baseSql() . ' WHERE q.id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function customers(): array
    {
        try {
            return $this->db->query('SELECT id, customer_name, linked_supplier_id FROM customers ORDER BY customer_name')->fetchAll();
        } catch (\Throwable $e) {
            return $this->db->query('SELECT id, customer_name FROM customers ORDER BY customer_name')->fetchAll();
        }
    }

    public function suppliers(): array
    {
        try {
            return $this->db->query('SELECT id, company_name, linked_customer_id FROM suppliers ORDER BY company_name')->fetchAll();
        } catch (\Throwable $e) {
            return $this->db->query('SELECT id, company_name FROM suppliers ORDER BY company_name')->fetchAll();
        }
    }

    public function users(): array
    {
        return $this->db->query('SELECT id, name FROM users ORDER BY name')->fetchAll();
    }

    public function technicalAgreements(?string $type = null): array
    {
        try {
            if ($type === 'customer') {
                return $this->db->query("SELECT id, agreement_number, party_name FROM technical_agreements WHERE agreement_type IN ('customer','other') ORDER BY id DESC LIMIT 100")->fetchAll();
            }
            if ($type === 'supplier') {
                return $this->db->query("SELECT id, agreement_number, party_name FROM technical_agreements WHERE agreement_type IN ('supplier','transport','other') ORDER BY id DESC LIMIT 100")->fetchAll();
            }
            return $this->db->query('SELECT id, agreement_number, party_name FROM technical_agreements ORDER BY id DESC LIMIT 100')->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function create(array $d, int $by): int
    {
        $d = $this->normalisePartySelection($d);
        $d = $this->applySiteId($d);
        $num = $this->nextNumber($d['party_type']);
        $hasDossier = $this->hasDossierColumns();
        if ($hasDossier) {
            $s = $this->db->prepare(
                'INSERT INTO qualifications
                  (qualification_number,party_type,customer_id,supplier_id,account_opening_form,licence_check,questionnaire,risk_assessment,
                   approval_decision,dossier_status,risk_rating,rp_approved_by,rp_approval_date,review_cycle_months,review_due_date,
                   evidence_file,technical_agreement_id,next_licence_review_date,notes,created_by,site_id)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $num, $d['party_type'], $d['customer_id'] ?: null, $d['supplier_id'] ?: null,
                $d['account_opening_form'] ?: null, $d['licence_check'] ?: '', $d['questionnaire'] ?: null, $d['risk_assessment'] ?: null,
                $d['approval_decision'] ?: 'pending', 'draft', $d['risk_rating'] ?: 'medium',
                $d['rp_approved_by'] ?: null, $d['rp_approval_date'] ?: null, (int)($d['review_cycle_months'] ?: 12),
                $d['review_due_date'] ?: null, $d['evidence_file'] ?: null, $d['technical_agreement_id'] ?: null,
                $d['next_licence_review_date'] ?: date('Y-m-d', strtotime('+1 month')),
                $d['notes'] ?: null, $by, $d['site_id'],
            ]);
        } else {
            $s = $this->db->prepare(
                'INSERT INTO qualifications
                  (qualification_number,party_type,customer_id,supplier_id,account_opening_form,licence_check,questionnaire,risk_assessment,
                   approval_decision,risk_rating,rp_approved_by,rp_approval_date,review_cycle_months,review_due_date,evidence_file,notes,created_by,site_id)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $num, $d['party_type'], $d['customer_id'] ?: null, $d['supplier_id'] ?: null,
                $d['account_opening_form'] ?: null, $d['licence_check'] ?: '', $d['questionnaire'] ?: null, $d['risk_assessment'] ?: null,
                $d['approval_decision'] ?: 'pending', $d['risk_rating'] ?: 'medium',
                $d['rp_approved_by'] ?: null, $d['rp_approval_date'] ?: null, (int)($d['review_cycle_months'] ?: 12),
                $d['review_due_date'] ?: null, $d['evidence_file'] ?: null, $d['notes'] ?: null, $by, $d['site_id'],
            ]);
        }
        $id = (int)$this->db->lastInsertId();
        $this->seedChecklist($id);
        $this->refreshCompleteness($id);
        return $id;
    }

    public function update(int $id, array $d): void
    {
        $this->assertDossierEditable($id);
        $d = $this->normalisePartySelection($d);
        $d = $this->applySiteId($d);
        if ($this->hasDossierColumns()) {
            $this->db->prepare(
                'UPDATE qualifications SET party_type=?,customer_id=?,supplier_id=?,account_opening_form=?,licence_check=?,questionnaire=?,risk_assessment=?,
                 approval_decision=?,risk_rating=?,rp_approved_by=?,rp_approval_date=?,review_cycle_months=?,review_due_date=?,
                 evidence_file=?,technical_agreement_id=?,next_licence_review_date=?,notes=?,site_id=? WHERE id=?'
            )->execute([
                $d['party_type'], $d['customer_id'] ?: null, $d['supplier_id'] ?: null,
                $d['account_opening_form'] ?: null, $d['licence_check'] ?: '', $d['questionnaire'] ?: null, $d['risk_assessment'] ?: null,
                $d['approval_decision'], $d['risk_rating'], $d['rp_approved_by'] ?: null, $d['rp_approval_date'] ?: null,
                (int)$d['review_cycle_months'], $d['review_due_date'] ?: null, $d['evidence_file'] ?: null,
                $d['technical_agreement_id'] ?: null, $d['next_licence_review_date'] ?: null, $d['notes'] ?: null, $d['site_id'], $id,
            ]);
        } else {
            $this->db->prepare(
                'UPDATE qualifications SET party_type=?,customer_id=?,supplier_id=?,account_opening_form=?,licence_check=?,questionnaire=?,risk_assessment=?,
                 approval_decision=?,risk_rating=?,rp_approved_by=?,rp_approval_date=?,review_cycle_months=?,review_due_date=?,evidence_file=?,notes=?,site_id=? WHERE id=?'
            )->execute([
                $d['party_type'], $d['customer_id'] ?: null, $d['supplier_id'] ?: null,
                $d['account_opening_form'] ?: null, $d['licence_check'] ?: '', $d['questionnaire'] ?: null, $d['risk_assessment'] ?: null,
                $d['approval_decision'], $d['risk_rating'], $d['rp_approved_by'] ?: null, $d['rp_approval_date'] ?: null,
                (int)$d['review_cycle_months'], $d['review_due_date'] ?: null, $d['evidence_file'] ?: null, $d['notes'] ?: null, $d['site_id'], $id,
            ]);
        }
        $this->ensureChecklist($id);
        $this->refreshCompleteness($id);
    }

    public function normalisePartySelection(array $d): array
    {
        $type = (string)($d['party_type'] ?? '');
        if (!isset(self::TYPES[$type])) {
            throw new \InvalidArgumentException('Qualification party type must be customer or supplier.');
        }
        if ($type === 'customer') {
            $d['supplier_id'] = null;
        } else {
            $d['customer_id'] = null;
        }
        return $d;
    }

    public function checklist(int $qualificationId): array
    {
        try {
            $s = $this->db->prepare(
                "SELECT ci.*, u.name verified_by_name,
                        (SELECT COUNT(*) FROM qualification_documents d WHERE d.checklist_item_id=ci.id AND d.status='active') AS doc_count
                 FROM qualification_checklist_items ci
                 LEFT JOIN users u ON u.id=ci.verified_by
                 WHERE ci.qualification_id=?
                   AND COALESCE(ci.row_status,'active')<>'void'
                 ORDER BY ci.sort_order, ci.id"
            );
            $s->execute([$qualificationId]);
            return $s->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function documents(int $qualificationId, ?int $itemId = null): array
    {
        try {
            if ($itemId) {
                $s = $this->db->prepare(
                    "SELECT d.*, u.name uploaded_by_name FROM qualification_documents d
                     LEFT JOIN users u ON u.id=d.uploaded_by
                     WHERE d.qualification_id=? AND d.checklist_item_id=?
                     ORDER BY FIELD(COALESCE(d.status,'active'),'active','superseded','void'), d.id DESC"
                );
                $s->execute([$qualificationId, $itemId]);
            } else {
                $s = $this->db->prepare(
                    "SELECT d.*, u.name uploaded_by_name, ci.title AS checklist_title FROM qualification_documents d
                     LEFT JOIN users u ON u.id=d.uploaded_by
                     LEFT JOIN qualification_checklist_items ci ON ci.id=d.checklist_item_id
                     WHERE d.qualification_id=?
                     ORDER BY FIELD(COALESCE(d.status,'active'),'active','superseded','void'), d.id DESC"
                );
                $s->execute([$qualificationId]);
            }
            return $s->fetchAll();
        } catch (\Throwable $e) {
            // Fail soft when FIELD()/status is unavailable on older schemas.
            try {
                if ($itemId) {
                    $s = $this->db->prepare(
                        'SELECT d.*, u.name uploaded_by_name FROM qualification_documents d
                         LEFT JOIN users u ON u.id=d.uploaded_by
                         WHERE d.qualification_id=? AND d.checklist_item_id=? ORDER BY d.id DESC'
                    );
                    $s->execute([$qualificationId, $itemId]);
                } else {
                    $s = $this->db->prepare(
                        'SELECT d.*, u.name uploaded_by_name, ci.title AS checklist_title FROM qualification_documents d
                         LEFT JOIN users u ON u.id=d.uploaded_by
                         LEFT JOIN qualification_checklist_items ci ON ci.id=d.checklist_item_id
                         WHERE d.qualification_id=? ORDER BY d.id DESC'
                    );
                    $s->execute([$qualificationId]);
                }
                return $s->fetchAll();
            } catch (\Throwable $e2) {
                return [];
            }
        }
    }

    /**
     * Active (and superseded) documents keyed by checklist_item_id for per-item UI.
     * Unlinked documents (null checklist_item_id) are omitted here — they remain in documents().
     *
     * @return array<int, list<array<string,mixed>>>
     */
    public function documentsGroupedByChecklistItem(int $qualificationId): array
    {
        $grouped = [];
        foreach ($this->documents($qualificationId) as $doc) {
            $itemId = (int)($doc['checklist_item_id'] ?? 0);
            if ($itemId <= 0) {
                continue;
            }
            $status = (string)($doc['status'] ?? 'active');
            if ($status === 'void') {
                continue;
            }
            $grouped[$itemId][] = $doc;
        }
        return $grouped;
    }

    public function licenceReviews(int $qualificationId): array
    {
        try {
            $s = $this->db->prepare(
                "SELECT lr.*, u.name reviewed_by_name FROM qualification_licence_reviews lr
                 LEFT JOIN users u ON u.id=lr.reviewed_by
                 WHERE lr.qualification_id=?
                   AND COALESCE(lr.status,'active')<>'void'
                 ORDER BY lr.review_date DESC, lr.id DESC"
            );
            $s->execute([$qualificationId]);
            return $s->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function updateChecklistItem(int $itemId, array $d, int $userId): void
    {
        $item = $this->findChecklistItem($itemId);
        if (!$item) {
            throw new \InvalidArgumentException('Checklist item not found.');
        }
        $this->assertDossierEditable((int)($item['qualification_id'] ?? 0));
        $from = (string)($item['status'] ?? 'not_started');
        $status = $d['status'] ?? $from;
        if (!isset(self::ITEM_STATUS[$status])) {
            throw new \InvalidArgumentException('Invalid checklist status.');
        }
        if (!$this->isAllowedItemStatusChange($from, $status, $item)) {
            throw new \InvalidArgumentException("Cannot move checklist from {$from} to {$status}. Use Advance.");
        }
        $naReason = trim((string)($d['na_reason'] ?? ''));
        if ($status === 'na') {
            if ($naReason === '') {
                throw new \InvalidArgumentException('A non-empty N/A rationale is required.');
            }
            $this->assertNaRationaleStorable();
        }
        if ($status === 'verified') {
            $this->assertVerifiedHasEvidence($item);
        }
        $verifiedBy = $item['verified_by'] ?? null;
        $verifiedAt = $item['verified_at'] ?? null;
        if ($status === 'verified') {
            $verifiedBy = $userId;
            $verifiedAt = date('Y-m-d H:i:s');
        } elseif ($from === 'verified' && $status !== 'verified') {
            $verifiedBy = null;
            $verifiedAt = null;
        }
        $sets = 'status=?, notes=?, due_date=?, verified_by=?, verified_at=?';
        $params = [
            $status,
            $d['notes'] ?: null,
            $d['due_date'] ?: null,
            $verifiedBy,
            $verifiedAt,
        ];
        if ($this->hasChecklistNaReason()) {
            $sets .= ', na_reason=?';
            $params[] = $status === 'na' ? $naReason : ($item['na_reason'] ?? null);
        }
        if ($from !== $status && $this->hasChecklistStatusChangedAt()) {
            $sets .= ', status_changed_at=NOW()';
        }
        $params[] = $itemId;
        $this->db->prepare(
            "UPDATE qualification_checklist_items SET {$sets} WHERE id=?"
        )->execute($params);
        $qid = (int)($item['qualification_id'] ?? 0);
        if ($qid) {
            $this->refreshCompleteness($qid);
        }
    }

    public function findChecklistItem(int $itemId): ?array
    {
        try {
            $s = $this->db->prepare('SELECT * FROM qualification_checklist_items WHERE id=?');
            $s->execute([$itemId]);
            return $s->fetch() ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** @return list<string> */
    public function allowedNextItemStatuses(string $from, ?array $row = null): array
    {
        return self::ITEM_TRANSITIONS[$from] ?? [];
    }

    public function isAllowedItemStatusChange(string $from, string $to, ?array $row = null): bool
    {
        if ($from === $to) {
            return true;
        }
        return in_array($to, $this->allowedNextItemStatuses($from, $row), true);
    }

    /**
     * Checklist status advance. verified stamps verified_by/at. No e-sign (verify was never e-sign gated).
     * @return array{ok:bool,message:string,from:?string,to:?string,requires_esign:bool}
     */
    public function advanceChecklistItemStatus(int $itemId, string $to, int $by = 0, array $extra = []): array
    {
        $item = $this->findChecklistItem($itemId);
        if (!$item) {
            return ['ok' => false, 'message' => 'Checklist item not found.', 'from' => null, 'to' => null, 'requires_esign' => false];
        }
        try {
            $this->assertDossierEditable((int)($item['qualification_id'] ?? 0));
        } catch (\RuntimeException $e) {
            return ['ok' => false, 'message' => $e->getMessage(), 'from' => null, 'to' => null, 'requires_esign' => false];
        }
        $from = (string)($item['status'] ?? 'not_started');
        if ($from === 'verified' && $to !== 'verified') {
            // verified is terminal via advance; reopen only via locked form legal steps if any
        }
        if (!in_array($to, $this->allowedNextItemStatuses($from, $item), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to, 'requires_esign' => false];
        }
        $naReason = trim((string)($extra['na_reason'] ?? ''));
        if ($to === 'na') {
            if ($naReason === '') {
                return ['ok' => false, 'message' => 'A non-empty N/A rationale is required.', 'from' => $from, 'to' => $to, 'requires_esign' => false];
            }
            try {
                $this->assertNaRationaleStorable();
            } catch (\RuntimeException $e) {
                return ['ok' => false, 'message' => $e->getMessage(), 'from' => $from, 'to' => $to, 'requires_esign' => false];
            }
        }
        if ($to === 'verified') {
            try {
                $this->assertVerifiedHasEvidence($item);
            } catch (\InvalidArgumentException $e) {
                return ['ok' => false, 'message' => $e->getMessage(), 'from' => $from, 'to' => $to, 'requires_esign' => false];
            }
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($to === 'verified') {
            $sets[] = 'verified_by=?';
            $sets[] = 'verified_at=NOW()';
            $params[] = $by ?: null;
        }
        if ($this->hasChecklistStatusChangedAt()) {
            $sets[] = 'status_changed_at=NOW()';
        }
        if (!empty($extra['notes'])) {
            $sets[] = 'notes=?';
            $params[] = $extra['notes'];
        }
        if ($this->hasChecklistNaReason()) {
            $sets[] = 'na_reason=?';
            $params[] = $to === 'na' ? $naReason : ($item['na_reason'] ?? null);
        }
        if (array_key_exists('due_date', $extra)) {
            $sets[] = 'due_date=?';
            $params[] = $extra['due_date'] ?: null;
        }
        $params[] = $itemId;
        $this->db->prepare(
            'UPDATE qualification_checklist_items SET ' . implode(', ', $sets) . ' WHERE id=?'
        )->execute($params);

        $qid = (int)($item['qualification_id'] ?? 0);
        if ($qid) {
            $this->refreshCompleteness($qid);
        }

        return [
            'ok' => true,
            'message' => 'Checklist status updated to ' . (self::ITEM_STATUS[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
            'requires_esign' => false,
        ];
    }

    private function hasChecklistStatusChangedAt(): bool
    {
        static $v = null;
        if ($v !== null) {
            return $v;
        }
        try {
            $v = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'qualification_checklist_items' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $v = false;
        }
        return $v;
    }

    /**
     * Verified requires at least one active evidence document (N/A is the no-document path).
     */
    private function assertVerifiedHasEvidence(array $item): void
    {
        $itemId = (int)($item['id'] ?? 0);
        if ($itemId <= 0) {
            throw new \InvalidArgumentException('Checklist item not found.');
        }
        $docs = (int)($item['doc_count'] ?? -1);
        if ($docs < 0) {
            try {
                $st = $this->db->prepare(
                    "SELECT COUNT(*) FROM qualification_documents
                     WHERE checklist_item_id=? AND status='active'"
                );
                $st->execute([$itemId]);
                $docs = (int)$st->fetchColumn();
            } catch (\Throwable $e) {
                $docs = 0;
            }
        }
        if ($docs < 1) {
            throw new \InvalidArgumentException(
                'Cannot mark verified without an active evidence document. Upload evidence first, or mark N/A with a rationale.'
            );
        }
    }

    /**
     * N/A must never complete while its rationale cannot be stored on the dedicated column.
     */
    private function assertNaRationaleStorable(): void
    {
        if (!$this->hasChecklistNaReason()) {
            throw new \RuntimeException(
                'N/A cannot be recorded: the qualification_checklist_items.na_reason column is missing. '
                . 'Apply migration 291_qualification_dossier_phase_ab, then retry.'
            );
        }
    }

    protected function hasChecklistNaReason(): bool
    {
        static $v = null;
        if ($v !== null) {
            return $v;
        }
        try {
            $v = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'qualification_checklist_items' AND COLUMN_NAME = 'na_reason'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $v = false;
        }
        return $v;
    }

    public function findDocument(int $docId): ?array
    {
        try {
            $s = $this->db->prepare('SELECT * FROM qualification_documents WHERE id=?');
            $s->execute([$docId]);
            return $s->fetch() ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** @return list<string> */
    public function allowedNextDocStatuses(string $from, ?array $row = null): array
    {
        return self::DOC_TRANSITIONS[$from] ?? [];
    }

    public function isAllowedDocStatusChange(string $from, string $to, ?array $row = null): bool
    {
        if ($from === $to) {
            return true;
        }
        return in_array($to, $this->allowedNextDocStatuses($from, $row), true);
    }

    /**
     * active→superseded. Void via SoftLifecycle. E-sign gated in controller.
     * @return array{ok:bool,message:string,from:?string,to:?string,requires_esign:bool}
     */
    public function advanceDocumentStatus(int $docId, string $to, int $by = 0, array $extra = []): array
    {
        $doc = $this->findDocument($docId);
        if (!$doc) {
            return ['ok' => false, 'message' => 'Document not found.', 'from' => null, 'to' => null, 'requires_esign' => false];
        }
        try {
            $this->assertDossierEditable((int)($doc['qualification_id'] ?? 0));
        } catch (\RuntimeException $e) {
            return ['ok' => false, 'message' => $e->getMessage(), 'from' => null, 'to' => null, 'requires_esign' => false];
        }
        $from = (string)$doc['status'];
        if (in_array($from, ['superseded', 'void'], true)) {
            return ['ok' => false, 'message' => "Document is {$from}; status cannot advance.", 'from' => $from, 'to' => null, 'requires_esign' => false];
        }
        if (!in_array($to, $this->allowedNextDocStatuses($from, $doc), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to, 'requires_esign' => false];
        }

        $sets = ['status=?'];
        $params = [$to];
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'qualification_documents' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $docId;
        $this->db->prepare('UPDATE qualification_documents SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Document status updated to ' . (self::DOC_STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
            'requires_esign' => $to === 'superseded',
        ];
    }

    public function voidDocument(int $docId, string $reason): array
    {
        $doc = $this->findDocument($docId);
        if (!$doc) {
            return ['ok' => false, 'message' => 'Document not found.'];
        }
        $this->assertDossierEditable((int)($doc['qualification_id'] ?? 0));
        if (($doc['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Document is already void.'];
        }
        return SoftLifecycle::void(
            'qualification_documents',
            $docId,
            $reason,
            'Qualifications',
            'qualification_document',
            $doc['title'] ?? ('#' . $docId)
        );
    }

    public function addDocument(int $qualificationId, ?int $checklistItemId, array $fileMeta, int $userId): int
    {
        $this->assertDossierEditable($qualificationId);
        if ($checklistItemId) {
            try {
                $this->db->prepare(
                    "UPDATE qualification_documents SET status='superseded', status_changed_at=NOW() WHERE checklist_item_id=? AND status='active'"
                )->execute([$checklistItemId]);
            } catch (\Throwable $e) {
                $this->db->prepare(
                    "UPDATE qualification_documents SET status='superseded' WHERE checklist_item_id=? AND status='active'"
                )->execute([$checklistItemId]);
            }
        }
        $s = $this->db->prepare(
            "INSERT INTO qualification_documents
              (qualification_id, checklist_item_id, title, doc_type, file_path, original_filename, file_size, file_extension, version, status, notes, uploaded_by)
             VALUES (?,?,?,?,?,?,?,?,1,'active',?,?)"
        );
        $s->execute([
            $qualificationId,
            $checklistItemId ?: null,
            $fileMeta['title'],
            $fileMeta['doc_type'] ?? 'evidence',
            $fileMeta['file_path'],
            $fileMeta['original_filename'] ?? null,
            (int)($fileMeta['file_size'] ?? 0),
            $fileMeta['file_extension'] ?? null,
            $fileMeta['notes'] ?? null,
            $userId,
        ]);
        $id = (int)$this->db->lastInsertId();
        if ($checklistItemId) {
            $cur = $this->db->prepare('SELECT status FROM qualification_checklist_items WHERE id=?');
            $cur->execute([$checklistItemId]);
            $st = $cur->fetchColumn();
            if ($st === 'not_started') {
                if ($this->hasChecklistStatusChangedAt()) {
                    $this->db->prepare(
                        "UPDATE qualification_checklist_items SET status='received', status_changed_at=NOW() WHERE id=?"
                    )->execute([$checklistItemId]);
                } else {
                    $this->db->prepare("UPDATE qualification_checklist_items SET status='received' WHERE id=?")->execute([$checklistItemId]);
                }
            }
        }
        $this->refreshCompleteness($qualificationId);
        return $id;
    }

    public function addLicenceReview(int $qualificationId, array $d, int $userId): int
    {
        $this->assertDossierEditable($qualificationId);
        try {
            $s = $this->db->prepare(
                'INSERT INTO qualification_licence_reviews
                  (qualification_id, review_date, review_type, licence_number, licence_expiry, outcome, notes, evidence_file, reviewed_by, status)
                 VALUES (?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $qualificationId,
                $d['review_date'],
                $d['review_type'] ?: 'monthly_licence',
                $d['licence_number'] ?: null,
                $d['licence_expiry'] ?: null,
                $d['outcome'] ?: 'satisfactory',
                $d['notes'] ?: null,
                $d['evidence_file'] ?: null,
                $userId,
                'active',
            ]);
        } catch (\Throwable $e) {
            $s = $this->db->prepare(
                'INSERT INTO qualification_licence_reviews
                  (qualification_id, review_date, review_type, licence_number, licence_expiry, outcome, notes, evidence_file, reviewed_by)
                 VALUES (?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $qualificationId,
                $d['review_date'],
                $d['review_type'] ?: 'monthly_licence',
                $d['licence_number'] ?: null,
                $d['licence_expiry'] ?: null,
                $d['outcome'] ?: 'satisfactory',
                $d['notes'] ?: null,
                $d['evidence_file'] ?: null,
                $userId,
            ]);
        }
        $next = date('Y-m-d', strtotime('+1 month', strtotime($d['review_date'])));
        if (($d['review_type'] ?? '') === 'annual' || ($d['review_type'] ?? '') === 'requalification') {
            $next = date('Y-m-d', strtotime('+1 year', strtotime($d['review_date'])));
        }
        if ($this->hasDossierColumns()) {
            $this->db->prepare(
                'UPDATE qualifications SET last_licence_review_date=?, next_licence_review_date=? WHERE id=?'
            )->execute([$d['review_date'], $next, $qualificationId]);
        }
        return (int)$this->db->lastInsertId();
    }

    public function voidLicenceReview(int $id, string $reason): array
    {
        $s = $this->db->prepare('SELECT * FROM qualification_licence_reviews WHERE id=?');
        $s->execute([$id]);
        $row = $s->fetch() ?: null;
        if (!$row) {
            return ['ok' => false, 'message' => 'Licence review not found.'];
        }
        $this->assertDossierEditable((int)($row['qualification_id'] ?? 0));
        return SoftLifecycle::void(
            'qualification_licence_reviews',
            $id,
            $reason,
            'Qualifications',
            'qualification_licence_review',
            (string)($row['licence_number'] ?? $id)
        );
    }

    public function voidChecklistItem(int $id, string $reason): array
    {
        $item = $this->findChecklistItem($id);
        if (!$item) {
            return ['ok' => false, 'message' => 'Checklist item not found.'];
        }
        $this->assertDossierEditable((int)($item['qualification_id'] ?? 0));
        return SoftLifecycle::void(
            'qualification_checklist_items',
            $id,
            $reason,
            'Qualifications',
            'qualification_checklist_item',
            (string)($item['item_code'] ?? $id),
            null,
            'row_status'
        );
    }

    public function deleteLicenceReview(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for qualification licence reviews. Use SoftLifecycle::void() with a mandatory reason.');
    }

    public function deleteChecklistItem(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for qualification checklist items. Use SoftLifecycle::void() with a mandatory reason.');
    }

    /**
     * RP approval: required checklist verified (+ docs on required items), password already checked by controller.
     * @param array{review_due_date?:?string} $extra Optional review/expiry date for conditional approval (existing column).
     */
    public function rpApprove(int $id, string $decision, int $rpUserId, string $notes = '', array $extra = []): void
    {
        $rowBefore = $this->find($id);
        if (!$rowBefore || ($rowBefore['status'] ?? 'active') === 'void') {
            throw new \RuntimeException('Cannot decide a voided or missing qualification dossier.');
        }
        if ((string)($rowBefore['dossier_status'] ?? '') !== 'pending_rp') {
            throw new \RuntimeException('RP decision is only available for a dossier awaiting RP approval.');
        }
        if (!in_array($decision, ['approved', 'conditional', 'rejected', 'suspended'], true)) {
            throw new \InvalidArgumentException('Invalid RP decision.');
        }
        $missing = $this->incompleteRequiredItems($id);
        if (in_array($decision, ['approved', 'conditional'], true) && $missing !== []) {
            throw new \RuntimeException('Dossier incomplete. Still required: ' . implode('; ', $missing));
        }

        // Mark rp_approval checklist item verified
        if ($this->hasChecklistStatusChangedAt()) {
            $this->db->prepare(
                "UPDATE qualification_checklist_items SET status='verified', verified_by=?, verified_at=NOW(), status_changed_at=NOW()
                 WHERE qualification_id=? AND item_code='rp_approval'"
            )->execute([$rpUserId, $id]);
        } else {
            $this->db->prepare(
                "UPDATE qualification_checklist_items SET status='verified', verified_by=?, verified_at=NOW()
                 WHERE qualification_id=? AND item_code='rp_approval'"
            )->execute([$rpUserId, $id]);
        }

        $dossier = match ($decision) {
            'approved' => 'approved',
            'conditional' => 'conditional',
            'rejected' => 'rejected',
            'suspended' => 'suspended',
            default => 'pending_rp',
        };

        $reviewDue = trim((string)($extra['review_due_date'] ?? ''));
        if ($reviewDue !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $reviewDue)) {
            throw new \InvalidArgumentException('Invalid review / expiry date.');
        }
        if ($reviewDue !== '' && $reviewDue < date('Y-m-d')) {
            throw new \InvalidArgumentException('Review / expiry date must be today or a future date.');
        }

        if ($this->hasDossierColumns()) {
            if ($reviewDue !== '' && $decision === 'conditional') {
                $this->db->prepare(
                    'UPDATE qualifications SET approval_decision=?, dossier_status=?, rp_approved_by=?, rp_approval_date=CURDATE(), review_due_date=?, notes=CONCAT(IFNULL(notes,\'\'), ?) WHERE id=?'
                )->execute([
                    $decision,
                    $dossier,
                    $rpUserId,
                    $reviewDue,
                    $notes !== '' ? ("\n[RP " . date('Y-m-d H:i') . '] ' . $notes) : '',
                    $id,
                ]);
            } else {
                $this->db->prepare(
                    'UPDATE qualifications SET approval_decision=?, dossier_status=?, rp_approved_by=?, rp_approval_date=CURDATE(), notes=CONCAT(IFNULL(notes,\'\'), ?) WHERE id=?'
                )->execute([
                    $decision,
                    $dossier,
                    $rpUserId,
                    $notes !== '' ? ("\n[RP " . date('Y-m-d H:i') . '] ' . $notes) : '',
                    $id,
                ]);
            }
        } else {
            $this->db->prepare(
                'UPDATE qualifications SET approval_decision=?, rp_approved_by=?, rp_approval_date=CURDATE() WHERE id=?'
            )->execute([$decision, $rpUserId, $id]);
        }

        // Sync party approval flags for TradeGate compatibility
        $row = $this->find($id);
        if ($row && $row['party_type'] === 'customer' && !empty($row['customer_id'])) {
            $st = in_array($decision, ['approved', 'conditional'], true) ? 'approved' : ($decision === 'suspended' ? 'suspended' : 'rejected');
            if ($decision === 'rejected') {
                $st = 'rejected';
            }
            $this->db->prepare('UPDATE customers SET approval_status=? WHERE id=?')->execute([$st, $row['customer_id']]);
        }
        if ($row && $row['party_type'] === 'supplier' && !empty($row['supplier_id'])) {
            $st = in_array($decision, ['approved', 'conditional'], true) ? 'approved' : ($decision === 'suspended' ? 'suspended' : 'rejected');
            $this->db->prepare('UPDATE suppliers SET approved_status=? WHERE id=?')->execute([$st, $row['supplier_id']]);
        }

        $this->refreshCompleteness($id);
    }

    public function submitForRp(int $id): void
    {
        $this->assertDossierEditable($id);
        $missing = $this->incompleteRequiredItems($id, false);
        if ($missing !== []) {
            throw new \RuntimeException('Cannot submit to RP. Incomplete: ' . implode('; ', $missing));
        }
        if ($this->hasDossierColumns()) {
            $this->db->prepare("UPDATE qualifications SET dossier_status='pending_rp', approval_decision='pending' WHERE id=?")->execute([$id]);
        }
    }

    /**
     * Signature-ready RP approval recipients for pending-RP notifications/tasks.
     * Requires: active user + (role=rp OR active dated RP delegation)
     * + active approval e-sign profile. Qualifications view is implied by RP
     * authority (same rule as dossier view) so staging RP users without a
     * seeded permissions row can still receive submissions.
     *
     * @return list<array{id:int,name:string,role:string}>
     */
    public function resolveSignatureReadyRpRecipients(): array
    {
        $esign = new ElectronicSignature();
        $stmt = $this->db->query(
            "SELECT id, name, role, status FROM users
             WHERE COALESCE(status,'') = 'active'
             ORDER BY id ASC"
        );
        $out = [];
        foreach ($stmt->fetchAll() as $u) {
            $uid = (int)$u['id'];
            $role = (string)($u['role'] ?? '');
            $isRp = $role === 'rp';
            $hasDelegation = AuthorityDelegationService::hasActiveRpDelegation($uid);
            if (!$isRp && !$hasDelegation) {
                continue;
            }
            if ($esign->activeForUser($uid, 'approval') === []) {
                continue;
            }
            $out[] = [
                'id' => $uid,
                'name' => (string)($u['name'] ?? ''),
                'role' => $role,
            ];
        }
        return $out;
    }

    /**
     * Human-readable blockers when no signature-ready RP recipient exists.
     * @return list<string>
     */
    public function explainMissingRpSubmitRecipients(): array
    {
        $esign = new ElectronicSignature();
        $reasons = [];
        $candidates = 0;
        try {
            $stmt = $this->db->query(
                "SELECT id, name, role, status FROM users
                 WHERE COALESCE(status,'') = 'active'
                   AND (role = 'rp' OR id IN (
                        SELECT delegate_user_id FROM authority_delegations
                        WHERE COALESCE(status,'active')='active'
                          AND authority_type='rp'
                          AND CURDATE() BETWEEN start_date AND end_date
                   ))
                 ORDER BY id ASC"
            );
            $rows = $stmt->fetchAll();
        } catch (\Throwable $e) {
            $rows = $this->db->query(
                "SELECT id, name, role, status FROM users
                 WHERE COALESCE(status,'') = 'active' AND role = 'rp'
                 ORDER BY id ASC"
            )->fetchAll();
        }
        foreach ($rows as $u) {
            $candidates++;
            $uid = (int)$u['id'];
            if ($esign->activeForUser($uid, 'approval') === []) {
                $reasons[] = ($u['name'] ?? ('User #' . $uid))
                    . ' needs an active Electronic Signature profile with purpose Approval.';
            }
        }
        if ($candidates === 0) {
            $reasons[] = 'No active RP user (or active RP delegation) exists.';
        }
        if ($reasons === []) {
            $reasons[] = 'No signature-ready RP recipient is available.';
        }
        return $reasons;
    }

    /** Count non-void supplier dossiers awaiting RP approval. */
    public function countPendingRpSupplierDossiers(): int
    {
        try {
            $sql = "SELECT COUNT(*) FROM qualifications q
                    WHERE q.party_type='supplier'
                      AND q.dossier_status='pending_rp'
                      AND COALESCE(q.status,'active') <> 'void'";
            return (int)$this->db->query($sql)->fetchColumn();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /** Count non-void customer and/or supplier dossiers awaiting RP approval, within site scope. */
    public function countPendingRpDossiers(?string $partyType = null): int
    {
        if ($partyType !== null && !isset(self::TYPES[$partyType])) {
            throw new \InvalidArgumentException('Qualification party type must be customer or supplier.');
        }

        try {
            $where = [
                "q.dossier_status='pending_rp'",
                "COALESCE(q.status,'active') <> 'void'",
            ];
            $params = [];
            if ($partyType !== null) {
                $where[] = 'q.party_type=?';
                $params[] = $partyType;
            }
            $scope = \App\Helpers\Auth::siteScopeSql('q.site_id');
            $where[] = $scope['sql'];
            $params = array_merge($params, $scope['params']);

            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM qualifications q WHERE ' . implode(' AND ', $where)
            );
            $stmt->execute($params);
            return (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Apply first-successful-submit metadata inside an open transaction.
     * Caller must hold FOR UPDATE lock and have validated pre-submit state.
     */
    public function applyPendingRpSubmission(int $id, int $submittedBy, int $newVersion): void
    {
        $hasSubmitMeta = $this->hasSubmissionColumns();
        if ($hasSubmitMeta) {
            $this->db->prepare(
                "UPDATE qualifications
                 SET dossier_status='pending_rp',
                     approval_decision='pending',
                     submitted_by=?,
                     submitted_at=NOW(),
                     submission_version=?
                 WHERE id=?"
            )->execute([$submittedBy, $newVersion, $id]);
            return;
        }
        $this->db->prepare(
            "UPDATE qualifications SET dossier_status='pending_rp', approval_decision='pending' WHERE id=?"
        )->execute([$id]);
    }

    /**
     * Return a locked pending submission to staff correction without weakening RP authority checks.
     *
     * @param list<int> $itemIds
     * @return list<array{id:int,title:string}>
     */
    public function returnForCorrection(int $id, int $returnedBy, string $reason, array $itemIds): array
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new \InvalidArgumentException('A non-empty return reason is required.');
        }
        if (!$this->hasReturnColumns()) {
            throw new \RuntimeException('Qualification return metadata migration 291 is required.');
        }
        $row = $this->find($id);
        if (!$row || ($row['status'] ?? 'active') === 'void') {
            throw new \RuntimeException('Qualification dossier not found or void.');
        }
        if ((string)($row['dossier_status'] ?? '') !== 'pending_rp') {
            throw new \RuntimeException('Only a dossier awaiting RP approval can be returned.');
        }

        $selected = [];
        $wanted = array_values(array_unique(array_filter(array_map('intval', $itemIds), static fn(int $v): bool => $v > 0)));
        if ($wanted !== []) {
            $placeholders = implode(',', array_fill(0, count($wanted), '?'));
            $stmt = $this->db->prepare(
                "SELECT id, title FROM qualification_checklist_items
                 WHERE qualification_id=? AND id IN ({$placeholders})
                   AND COALESCE(row_status,'active')<>'void'
                 ORDER BY sort_order, id"
            );
            $stmt->execute(array_merge([$id], $wanted));
            $selected = array_map(
                static fn(array $it): array => ['id' => (int)$it['id'], 'title' => (string)$it['title']],
                $stmt->fetchAll()
            );
            if (count($selected) !== count($wanted)) {
                throw new \InvalidArgumentException('One or more selected correction items do not belong to this dossier.');
            }
        }

        $this->db->prepare(
            "UPDATE qualifications
             SET dossier_status='in_progress',
                 approval_decision='pending',
                 returned_by=?,
                 returned_at=NOW(),
                 return_reason=?,
                 return_item_ids=?,
                 return_submission_version=?
             WHERE id=? AND dossier_status='pending_rp'"
        )->execute([
            $returnedBy,
            $reason,
            json_encode(array_column($selected, 'id'), JSON_THROW_ON_ERROR),
            (int)($row['submission_version'] ?? 0),
            $id,
        ]);
        return $selected;
    }

    /** @return list<array{id:int,title:string}> */
    public function returnedCorrectionItems(array $row, array $checklist): array
    {
        $ids = json_decode((string)($row['return_item_ids'] ?? ''), true);
        if (!is_array($ids)) {
            return [];
        }
        $wanted = array_map('intval', $ids);
        $out = [];
        foreach ($checklist as $item) {
            if (in_array((int)$item['id'], $wanted, true)) {
                $out[] = ['id' => (int)$item['id'], 'title' => (string)$item['title']];
            }
        }
        return $out;
    }

    public function isActivelyReturned(array $row): bool
    {
        if (!in_array((string)($row['dossier_status'] ?? ''), ['draft', 'in_progress', 'under_review'], true)
            || empty($row['returned_at'])
        ) {
            return false;
        }
        return empty($row['submitted_at']) || strtotime((string)$row['returned_at']) > strtotime((string)$row['submitted_at']);
    }

    private function hasSubmissionColumns(): bool
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        try {
            $n = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='qualifications'
                   AND COLUMN_NAME IN ('submitted_by','submitted_at','submission_version')"
            )->fetchColumn();
            $cache = $n >= 3;
        } catch (\Throwable $e) {
            $cache = false;
        }
        return $cache;
    }

    private function hasReturnColumns(): bool
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        try {
            $n = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='qualifications'
                   AND COLUMN_NAME IN ('returned_by','returned_at','return_reason','return_item_ids','return_submission_version')"
            )->fetchColumn();
            $cache = $n >= 5;
        } catch (\Throwable $e) {
            $cache = false;
        }
        return $cache;
    }

    /** @return list<string> */
    public function incompleteRequiredItems(int $qualificationId, bool $includeRpApproval = true): array
    {
        return array_map(
            static fn(array $gap): string => $gap['title'] . ' (' . $gap['missing'] . ')',
            $this->missingRequiredDetails($qualificationId, $includeRpApproval)
        );
    }

    /**
     * @return list<array{item_id:int,title:string,missing:string,is_required:bool}>
     */
    public function missingRequiredDetails(int $qualificationId, bool $includeRpApproval = true): array
    {
        $missing = [];
        foreach ($this->checklist($qualificationId) as $it) {
            if (!(int)$it['is_required'] || ($it['item_code'] ?? '') === 'rp_approval') {
                continue;
            }
            $status = (string)($it['status'] ?? '');
            // N/A with saved rationale is complete without a document — never a submit blocker.
            if ($status === 'na') {
                $naReason = trim((string)($it['na_reason'] ?? ''));
                if ($naReason === '' && $this->hasChecklistNaReason()) {
                    $missing[] = [
                        'item_id' => (int)$it['id'],
                        'title' => (string)$it['title'],
                        'missing' => 'na_rationale',
                        'is_required' => true,
                    ];
                }
                continue;
            }
            $okStatus = $status === 'verified';
            $docs = (int)($it['doc_count'] ?? 0);
            if (!$okStatus) {
                $missing[] = [
                    'item_id' => (int)$it['id'],
                    'title' => (string)$it['title'],
                    'missing' => 'status',
                    'is_required' => true,
                ];
            } elseif ($docs < 1) {
                $missing[] = [
                    'item_id' => (int)$it['id'],
                    'title' => (string)$it['title'],
                    'missing' => 'document',
                    'is_required' => true,
                ];
            }
        }
        return $missing;
    }

    public function refreshCompleteness(int $id): void
    {
        if (!$this->hasDossierColumns()) {
            return;
        }
        $items = $this->checklist($id);
        $req = 0;
        $done = 0;
        foreach ($items as $it) {
            if (!(int)$it['is_required'] || ($it['item_code'] ?? '') === 'rp_approval') {
                continue;
            }
            $req++;
            if (in_array($it['status'], ['verified', 'na'], true) && ((int)($it['doc_count'] ?? 0) > 0 || $it['status'] === 'na')) {
                $done++;
            }
        }
        $pct = $req > 0 ? (int)round(($done / $req) * 100) : 0;
        $row = $this->find($id);
        $status = $row['dossier_status'] ?? 'draft';
        if (!in_array($status, ['approved', 'conditional', 'rejected', 'suspended', 'pending_rp'], true)) {
            $status = $pct >= 100 ? 'in_progress' : ($pct > 0 ? 'in_progress' : 'draft');
        }
        $this->db->prepare("UPDATE qualifications SET dossier_complete_pct=?, dossier_status=IF(dossier_status IN ('approved','conditional','rejected','suspended','pending_rp'), dossier_status, ?) WHERE id=?")
            ->execute([$pct, $status, $id]);
    }

    public function kpis(): array
    {
        $voidSql = $this->hasSoftLifecycleColumns() ? " AND COALESCE(status,'active') <> 'void'" : '';
        $scope = \App\Helpers\Auth::siteScopeSql('site_id');
        $scopeSql = ' AND ' . $scope['sql'];
        $scopeParams = $scope['params'];

        $count = function (string $extra) use ($voidSql, $scopeSql, $scopeParams): int {
            try {
                $stmt = $this->db->prepare(
                    "SELECT COUNT(*) FROM qualifications WHERE 1=1{$voidSql}{$scopeSql} AND ({$extra})"
                );
                $stmt->execute($scopeParams);
                return (int)$stmt->fetchColumn();
            } catch (\Throwable $e) {
                return 0;
            }
        };

        $k = [
            'pending' => $count("approval_decision='pending'"),
            'due' => $count("review_due_date<=DATE_ADD(CURDATE(),INTERVAL 60 DAY) AND approval_decision IN ('approved','conditional')"),
            'critical' => $count("risk_rating='critical'"),
            'pending_rp' => $count("dossier_status='pending_rp'"),
            'licence_due' => $count("next_licence_review_date<=DATE_ADD(CURDATE(),INTERVAL 14 DAY) AND approval_decision IN ('approved','conditional')"),
            'working' => 0,
            'returned' => 0,
        ];

        if ($this->hasReturnColumns()) {
            $k['returned'] = $count(
                "dossier_status IN ('draft','in_progress','under_review')
                 AND returned_at IS NOT NULL
                 AND (submitted_at IS NULL OR returned_at > submitted_at)"
            );
            $k['working'] = $count(
                "dossier_status IN ('draft','in_progress','under_review')
                 AND NOT (returned_at IS NOT NULL AND (submitted_at IS NULL OR returned_at > submitted_at))"
            );
        } else {
            $k['working'] = $count("dossier_status IN ('draft','in_progress','under_review')");
        }

        return $k;
    }

    /** Decision label for list/view — never show raw approval_decision on Draft/Working. */
    public static function decisionDisplayForRow(array $row): string
    {
        $dossier = (string)($row['dossier_status'] ?? 'draft');
        if (in_array($dossier, ['draft', 'in_progress', 'under_review'], true)) {
            return 'Not submitted';
        }
        if ($dossier === 'pending_rp') {
            return 'Awaiting RP approval';
        }
        $decision = (string)($row['approval_decision'] ?? '');
        return self::DECISIONS[$decision] ?? ($decision !== '' ? $decision : '—');
    }

    public function approvedForCustomer(int $customerId): ?array
    {
        $voidSql = $this->hasSoftLifecycleColumns() ? " AND COALESCE(status,'active') <> 'void'" : '';
        $s = $this->db->prepare(
            "SELECT * FROM qualifications WHERE party_type='customer' AND customer_id=? AND approval_decision IN ('approved','conditional'){$voidSql}
             ORDER BY rp_approval_date DESC, id DESC LIMIT 1"
        );
        $s->execute([$customerId]);
        return $s->fetch() ?: null;
    }

    public function approvedForSupplier(int $supplierId): ?array
    {
        $voidSql = $this->hasSoftLifecycleColumns() ? " AND COALESCE(status,'active') <> 'void'" : '';
        $s = $this->db->prepare(
            "SELECT * FROM qualifications WHERE party_type='supplier' AND supplier_id=? AND approval_decision IN ('approved','conditional'){$voidSql}
             ORDER BY rp_approval_date DESC, id DESC LIMIT 1"
        );
        $s->execute([$supplierId]);
        return $s->fetch() ?: null;
    }

    public function seedChecklist(int $qualificationId): void
    {
        if (!$this->hasChecklistTable()) {
            return;
        }
        $this->ensureChecklistCatalogue($qualificationId);
    }

    /**
     * Sync checklist catalogue: soft-void removed codes; reactivate or INSERT missing.
     * Never hard DELETE. Domain workflow status stays on `status`; SoftLifecycle on `row_status`.
     */
    public function ensureChecklistCatalogue(int $qualificationId): void
    {
        if (!$this->hasChecklistTable()) {
            return;
        }
        $wanted = [];
        foreach (self::CHECKLIST_TEMPLATE as [$code, $title, $desc, $req, $sort]) {
            $wanted[$code] = [$code, $title, $desc, $req, $sort];
        }
        $codes = array_keys($wanted);
        try {
            $hasRowStatus = $this->hasChecklistRowStatus();
            if ($hasRowStatus && $codes) {
                $placeholders = implode(',', array_fill(0, count($codes), '?'));
                $this->db->prepare(
                    "UPDATE qualification_checklist_items SET row_status='void', void_reason=?
                     WHERE qualification_id=? AND COALESCE(row_status,'active')<>'void'
                       AND item_code NOT IN ({$placeholders})"
                )->execute(array_merge(
                    ['Checklist item removed from dossier catalogue'],
                    [$qualificationId],
                    $codes
                ));
            }

            $find = $this->db->prepare(
                'SELECT id FROM qualification_checklist_items WHERE qualification_id=? AND item_code=? ORDER BY id DESC LIMIT 1'
            );
            foreach ($wanted as $code => $row) {
                $find->execute([$qualificationId, $code]);
                $existingId = $find->fetchColumn();
                if ($existingId) {
                    if ($hasRowStatus) {
                        $this->db->prepare(
                            "UPDATE qualification_checklist_items SET title=?, description=?, is_required=?, sort_order=?,
                             row_status='active', void_reason=NULL WHERE id=?"
                        )->execute([$row[1], $row[2], $row[3], $row[4], $existingId]);
                    }
                    continue;
                }
                try {
                    $this->db->prepare(
                        "INSERT INTO qualification_checklist_items
                          (qualification_id, item_code, title, description, is_required, sort_order, status, row_status)
                         VALUES (?,?,?,?,?,?,'not_started','active')"
                    )->execute([$qualificationId, $row[0], $row[1], $row[2], $row[3], $row[4]]);
                } catch (\Throwable $e) {
                    $this->db->prepare(
                        "INSERT IGNORE INTO qualification_checklist_items
                          (qualification_id, item_code, title, description, is_required, sort_order, status)
                         VALUES (?,?,?,?,?,?,'not_started')"
                    )->execute([$qualificationId, $row[0], $row[1], $row[2], $row[3], $row[4]]);
                }
            }
        } catch (\Throwable $e) {
            throw new \RuntimeException(
                'Hard delete disabled for qualification checklist items. Soft-void requires row_status column (migration 202).'
            );
        }
    }

    public function ensureChecklist(int $qualificationId): void
    {
        $n = 0;
        try {
            $voidSql = $this->hasChecklistRowStatus()
                ? " AND COALESCE(row_status,'active')<>'void'"
                : '';
            $n = (int)$this->db->query(
                'SELECT COUNT(*) FROM qualification_checklist_items WHERE qualification_id=' . (int)$qualificationId . $voidSql
            )->fetchColumn();
        } catch (\Throwable $e) {
            return;
        }
        if ($n === 0) {
            $this->seedChecklist($qualificationId);
        } else {
            $this->ensureChecklistCatalogue($qualificationId);
        }
    }

    private function hasChecklistRowStatus(): bool
    {
        static $v = null;
        if ($v !== null) {
            return $v;
        }
        try {
            $v = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='qualification_checklist_items'
                   AND COLUMN_NAME='row_status'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $v = false;
        }
        return $v;
    }

    private function nextNumber(string $type): string
    {
        $p = $type === 'supplier' ? 'SQ' : 'CQ';
        $y = date('Y');
        $s = $this->db->prepare('SELECT qualification_number FROM qualifications WHERE qualification_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["$p-$y-%"]);
        $last = $s->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('%s-%s-%04d', $p, $y, $n);
    }

    private function hasDossierColumns(): bool
    {
        static $v = null;
        if ($v !== null) {
            return $v;
        }
        try {
            $v = (bool)$this->db->query("SHOW COLUMNS FROM qualifications LIKE 'dossier_status'")->fetch();
        } catch (\Throwable $e) {
            $v = false;
        }
        return $v;
    }

    public function isVoid(int $id): bool
    {
        if ($id <= 0 || !$this->hasSoftLifecycleColumns()) {
            return false;
        }
        $row = $this->find($id);
        return ($row['status'] ?? 'active') === 'void';
    }

    public function voidRecord(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Qualification not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Qualification dossier is already void.'];
        }
        return SoftLifecycle::void(
            'qualifications',
            $id,
            $reason,
            'Qualifications',
            'qualification',
            $row['qualification_number'] ?? ('#' . $id)
        );
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for qualification dossiers. Use SoftLifecycle::void() with a mandatory reason.');
    }

    public function isDossierEditable(int $qualificationId): bool
    {
        $row = $this->find($qualificationId);
        if (!$row || ($row['status'] ?? 'active') === 'void') {
            return false;
        }
        return in_array((string)($row['dossier_status'] ?? 'draft'), ['draft', 'in_progress', 'under_review'], true);
    }

    private function assertDossierEditable(int $qualificationId): void
    {
        $row = $this->find($qualificationId);
        if (!$row || ($row['status'] ?? 'active') === 'void') {
            throw new \RuntimeException('Cannot modify a voided or missing qualification dossier.');
        }
        $status = (string)($row['dossier_status'] ?? 'draft');
        if ($status === 'pending_rp') {
            throw new \RuntimeException('This dossier is awaiting RP approval and is locked for staff changes.');
        }
        if (in_array($status, ['approved', 'conditional', 'rejected', 'suspended'], true)) {
            throw new \RuntimeException('This dossier has a terminal RP decision and cannot be changed.');
        }
    }

    private function hasSoftLifecycleColumns(): bool
    {
        static $v = null;
        if ($v !== null) {
            return $v;
        }
        try {
            $v = (bool)$this->db->query("SHOW COLUMNS FROM qualifications LIKE 'status'")->fetch();
        } catch (\Throwable $e) {
            $v = false;
        }
        return $v;
    }

    private function hasChecklistTable(): bool
    {
        static $v = null;
        if ($v !== null) {
            return $v;
        }
        try {
            $v = (bool)$this->db->query("SHOW TABLES LIKE 'qualification_checklist_items'")->fetch();
        } catch (\Throwable $e) {
            $v = false;
        }
        return $v;
    }
}
