<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Core\Url;
use App\Helpers\UploadHelper;
use App\Models\Notification;
use App\Models\Qualification;
use App\Services\AuditService;
use App\Services\AuthorityDelegationService;
use App\Services\EsignService;
use App\Services\WorkflowTaskEmitter;

class QualificationController extends Controller
{
    public function indexAction(): void
    {
        $this->requireQualificationViewAccess();
        $m = new Qualification();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('qualifications', 'void');
            $vid = (int)$_POST['void_id'];
            $result = $m->voidRecord($vid, trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Qualification dossier voided. Record retained for audit. Documents under it are no longer editable.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('qualifications');
        }

        $type = trim($_GET['type'] ?? '');
        $decision = trim($_GET['decision'] ?? '');
        $dossierStatusRaw = trim($_GET['dossier_status'] ?? '');
        $dossierStatus = isset(Qualification::DOSSIER[$dossierStatusRaw]) ? $dossierStatusRaw : '';
        $queueRaw = trim((string)($_GET['queue'] ?? ''));
        $queue = in_array($queueRaw, ['working', 'awaiting_rp', 'returned'], true) ? $queueRaw : '';
        $siteFilter = \App\Helpers\Auth::resolveListSiteFilter(
            array_key_exists('site_id', $_GET) ? (string)$_GET['site_id'] : null
        );
        if ($siteFilter['denied'] && $siteFilter['message']) {
            Session::flash('flash_error', $siteFilter['message']);
        }
        $this->render('qualifications/index', [
            'pageTitle' => 'Customer / Supplier Qualification',
            'rows' => $m->rows([
                'type' => $type,
                'decision' => $decision,
                'dossier_status' => $dossierStatus,
                'queue' => $queue,
                'site_id' => $siteFilter['site_id'],
                'all_sites' => $siteFilter['all_sites'],
            ]),
            'kpis' => $m->kpis(),
            'type' => $type,
            'decision' => $decision,
            'dossier_status' => $dossierStatus,
            'queue' => $queue,
            'siteId' => $siteFilter['filter_value'],
            'canListAllSites' => \App\Helpers\Auth::canListAllSites(),
            'sites' => $this->accessibleSites(),
        ]);
    }

    public function addAction(): void
    {
        $this->form();
    }

    public function editAction(): void
    {
        $this->form((int)($_GET['id'] ?? 0));
    }

    public function viewAction(): void
    {
        $this->requireQualificationViewAccess();
        $m = new Qualification();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->findForView($id);
        if (!$row) {
            Session::flash('flash_error', 'Qualification not found.');
            $this->redirect('qualifications');
        }

        // Do not mutate submitted or terminal packs merely by viewing them.
        if ($m->isDossierEditable($id)) {
            $m->ensureChecklist($id);
            $m->refreshCompleteness($id);
            $row = $m->findForView($id) ?: $row;
        }
        $isVoid = ($row['status'] ?? 'active') === 'void';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['void_id'])) {
                $this->verifyCsrf();
                $this->requireAccess('qualifications', 'void');
                $result = $m->voidRecord($id, trim((string)($_POST['void_reason'] ?? '')));
                if ($result['ok']) {
                    Session::flash('flash_success', 'Qualification dossier voided. Record retained for audit.');
                } else {
                    Session::flash('flash_error', $result['message']);
                }
                $this->redirect('qualification_view', ['id' => $id]);
                return;
            }
            if ($isVoid) {
                Session::flash('flash_error', 'This dossier is void. Documents and checklist cannot be changed.');
                $this->redirect('qualification_view', ['id' => $id]);
                return;
            }
            $this->handleDossierPost($m, $id, $row);
            return;
        }

        $role = (string)Session::get('user_role');
        $uid = (int)Session::get('user_id');
        $dossier = (string)($row['dossier_status'] ?? 'draft');
        $canRpApprove = !$isVoid && $this->canApproveQualificationAsRp($uid, $role);
        $esignSignatures = EsignService::profilesForCurrentUser('approval');
        $hasActiveApprovalProfile = $esignSignatures !== [];
        $missing = $m->incompleteRequiredItems($id, false);
        $checklist = $m->checklist($id);
        $canEdit = !$isVoid && $m->isDossierEditable($id) && $this->hasAccess('qualifications', 'edit');
        $canVoid = !$isVoid && $this->hasAccess('qualifications', 'void');
        $missingDetails = $m->missingRequiredDetails($id, false);
        $activelyReturned = $m->isActivelyReturned($row);

        $this->render('qualifications/view', [
            'pageTitle' => $row['qualification_number'],
            'row' => $row,
            'id' => $id,
            'checklist' => $checklist,
            'documents' => $m->documents($id),
            'documentsByItem' => $m->documentsGroupedByChecklistItem($id),
            'licenceReviews' => $m->licenceReviews($id),
            'agreements' => $m->technicalAgreements($row['party_type'] ?? null),
            'canEdit' => $canEdit,
            'canVoid' => $canVoid,
            'isVoid' => $isVoid,
            'canRpApprove' => $canRpApprove,
            'hasActiveApprovalProfile' => $hasActiveApprovalProfile,
            'qualificationDecisionDisplay' => $this->qualificationDecisionDisplay($row),
            'dossierStatus' => $dossier,
            'missing' => $missing,
            'missingDetails' => $missingDetails,
            'activelyReturned' => $activelyReturned,
            'returnedCorrectionItems' => $m->returnedCorrectionItems($row, $checklist),
            'esignSignatures' => $esignSignatures,
            'itemStatuses' => Qualification::ITEM_STATUS,
            'decisions' => Qualification::DECISIONS,
            'dossierLabels' => Qualification::DOSSIER,
            'docStatuses' => Qualification::DOC_STATUSES,
        ]);
    }

    /**
     * Qualification-local RP approval authority (Phase 1A).
     * Permanent RP office, or active dated RP delegation — never admin/deputy_rp role alone.
     * Qualification-local only; does not use the global RP-authority helper.
     */
    /**
     * Phase 1B.1 — atomic Submit for RP Approval with private notifications + assignee tasks.
     */
    private function submitForRpApproval(Qualification $m, int $id): void
    {
        $uid = (int)Session::get('user_id');
        $row = $m->find($id);
        if (!$row || ($row['status'] ?? 'active') === 'void') {
            Session::flash('flash_error', 'This dossier is void or not found.');
            return;
        }

        $terminal = ['approved', 'conditional', 'rejected', 'suspended'];
        $dossier = (string)($row['dossier_status'] ?? 'draft');
        if (in_array($dossier, $terminal, true)) {
            Session::flash('flash_error', 'This dossier is in a terminal state and cannot be submitted.');
            return;
        }

        if ($dossier === 'pending_rp') {
            AuditService::record('UPDATE', 'Qualifications', 'Submit for RP approval — already pending (idempotent)', [
                'record_id' => $id,
                'record_type' => 'qualification',
                'severity' => 'info',
                'new_values' => [
                    'dossier_status' => 'pending_rp',
                    'idempotent' => true,
                ],
            ]);
            Session::flash('flash_success', 'This dossier is already pending RP approval.');
            return;
        }

        $missing = $m->incompleteRequiredItems($id, false);
        if ($missing !== []) {
            Session::flash('flash_error', 'Cannot submit to RP. Incomplete: ' . implode('; ', $missing));
            return;
        }

        $recipients = $m->resolveSignatureReadyRpRecipients();
        if ($recipients === []) {
            $why = $m->explainMissingRpSubmitRecipients();
            AuditService::record('UPDATE', 'Qualifications', 'Submit for RP approval blocked — no signature-ready recipients', [
                'record_id' => $id,
                'record_type' => 'qualification',
                'severity' => 'warning',
                'new_values' => [
                    'recipient_count' => 0,
                    'dossier_status_unchanged' => $dossier,
                    'blockers' => $why,
                ],
            ]);
            Session::flash(
                'flash_error',
                'Cannot submit for RP approval: no authorised recipient can review and sign. '
                . implode(' ', $why)
                . ' Sign in as RP → Electronic Signatures → create an Approval profile, then retry.'
            );
            return;
        }

        $db = Database::connection();
        $ownedTx = !$db->inTransaction();
        $recipientIds = array_map(static fn(array $r): int => (int)$r['id'], $recipients);
        try {
            if ($ownedTx) {
                $db->beginTransaction();
            }
            $lock = $db->prepare(
                'SELECT id, dossier_status, status, submission_version, qualification_number, party_type,
                        customer_id, supplier_id, site_id
                 FROM qualifications WHERE id = ? FOR UPDATE'
            );
            try {
                $lock->execute([$id]);
            } catch (\Throwable $e) {
                // Pre-migration fallback without submission_version column.
                $lock = $db->prepare(
                    'SELECT id, dossier_status, status, qualification_number, party_type,
                            customer_id, supplier_id, site_id
                     FROM qualifications WHERE id = ? FOR UPDATE'
                );
                $lock->execute([$id]);
            }
            $locked = $lock->fetch(\PDO::FETCH_ASSOC);
            if (!$locked || ($locked['status'] ?? 'active') === 'void') {
                if ($ownedTx) {
                    $db->rollBack();
                }
                Session::flash('flash_error', 'This dossier is void or not found.');
                return;
            }
            $lockedDossier = (string)($locked['dossier_status'] ?? 'draft');
            if ($lockedDossier === 'pending_rp') {
                if ($ownedTx) {
                    $db->rollBack();
                }
                AuditService::record('UPDATE', 'Qualifications', 'Submit for RP approval — already pending (idempotent)', [
                    'record_id' => $id,
                    'record_type' => 'qualification',
                    'severity' => 'info',
                    'new_values' => [
                        'dossier_status' => 'pending_rp',
                        'idempotent' => true,
                    ],
                ]);
                Session::flash('flash_success', 'This dossier is already pending RP approval.');
                return;
            }
            if (!in_array($lockedDossier, ['draft', 'in_progress', 'under_review'], true)) {
                if ($ownedTx) {
                    $db->rollBack();
                }
                Session::flash('flash_error', 'This dossier cannot be submitted in its current status.');
                return;
            }

            $prevVersion = (int)($locked['submission_version'] ?? 0);
            $newVersion = $prevVersion + 1;
            $m->applyPendingRpSubmission($id, $uid, $newVersion);

            $partyLabel = $this->qualificationPartyLabel($locked);
            $ref = (string)($locked['qualification_number'] ?? ('#' . $id));
            $linkUrl = Url::to('qualification_view', ['id' => $id]);
            $notif = new Notification();
            $createdNotifIds = [];
            $createdTaskIds = [];

            foreach ($recipients as $recipient) {
                $rid = (int)$recipient['id'];
                $dedupe = sprintf(
                    'qualification:%d:pending_rp:%d:user:%d',
                    $id,
                    $newVersion,
                    $rid
                );
                try {
                    $nid = $notif->createPrivate([
                        'user_id' => $rid,
                        'alert_type' => 'qualification_pending_rp',
                        'title' => 'RP approval required: ' . $ref,
                        'message' => 'Supplier/customer qualification dossier ' . $ref
                            . ' for ' . $partyLabel . ' is awaiting RP approval.',
                        'link_url' => $linkUrl,
                        'priority' => 'high',
                        'reference_id' => $id,
                        'reference_type' => 'qualification',
                        'dedupe_key' => $dedupe,
                    ]);
                    $createdNotifIds[] = $nid;
                } catch (\Throwable $ne) {
                    throw new \RuntimeException('Notification creation failed for recipient.', 0, $ne);
                }

                $taskRes = WorkflowTaskEmitter::ensureOpenForAssignee(
                    'qualification',
                    $id,
                    $rid,
                    [
                        'title' => 'RP supplier qualification approval: ' . $ref,
                        'description' => 'Review and record an RP decision for qualification dossier '
                            . $ref . ' (' . $partyLabel . ').',
                        'priority' => 'high',
                        'site_id' => $locked['site_id'] ?? null,
                        'notes' => 'submission_version=' . $newVersion,
                        'ref' => $ref,
                    ],
                    $uid
                );
                if (empty($taskRes['ok']) || (int)($taskRes['task_id'] ?? 0) <= 0) {
                    throw new \RuntimeException('Workflow task creation failed for recipient.');
                }
                $createdTaskIds[] = (int)$taskRes['task_id'];
            }

            if ($ownedTx) {
                $db->commit();
            }
            AuditService::updated('Qualifications', 'Submitted dossier for RP approval', $id, 'qualification', [
                'dossier_status' => $lockedDossier,
            ], [
                'dossier_status' => 'pending_rp',
                'submission_version' => $newVersion,
                'submitted_by' => $uid,
                'recipient_ids' => $recipientIds,
                'recipient_count' => count($recipientIds),
                'notification_ids' => $createdNotifIds,
                'task_ids' => $createdTaskIds,
            ]);
            Session::flash('flash_success', 'Dossier submitted for RP approval.');
        } catch (\Throwable $e) {
            try {
                if ($ownedTx && $db->inTransaction()) {
                    $db->rollBack();
                }
            } catch (\Throwable $e2) {
            }
            AuditService::record('UPDATE', 'Qualifications', 'Submit for RP approval failed — rolled back', [
                'record_id' => $id,
                'record_type' => 'qualification',
                'severity' => 'critical',
                'new_values' => [
                    'error' => 'Submission effects could not be completed.',
                    'recipient_count' => count($recipientIds),
                ],
            ]);
            Session::flash(
                'flash_error',
                'Submission could not be completed. The dossier was left unchanged. Please try again or contact support.'
            );
        }
    }

    private function qualificationPartyLabel(array $row): string
    {
        $type = (string)($row['party_type'] ?? '');
        if ($type === 'supplier' && !empty($row['supplier_id'])) {
            try {
                $s = Database::connection()->prepare('SELECT company_name FROM suppliers WHERE id=?');
                $s->execute([(int)$row['supplier_id']]);
                $name = (string)($s->fetchColumn() ?: '');
                if ($name !== '') {
                    return $name;
                }
            } catch (\Throwable $e) {
            }
            return 'supplier #' . (int)$row['supplier_id'];
        }
        if ($type === 'customer' && !empty($row['customer_id'])) {
            try {
                $s = Database::connection()->prepare('SELECT customer_name FROM customers WHERE id=?');
                $s->execute([(int)$row['customer_id']]);
                $name = (string)($s->fetchColumn() ?: '');
                if ($name !== '') {
                    return $name;
                }
            } catch (\Throwable $e) {
            }
            return 'customer #' . (int)$row['customer_id'];
        }
        return $type !== '' ? $type : 'trading partner';
    }

    private function returnForCorrection(Qualification $m, int $id): void
    {
        $uid = (int)Session::get('user_id');
        $role = (string)Session::get('user_role');
        if (!$this->canApproveQualificationAsRp($uid, $role)) {
            Session::flash('flash_error', 'Only an authorised RP or user with an active RP delegation may return this dossier. Admin or Deputy RP role alone is not sufficient.');
            return;
        }
        $reason = trim((string)($_POST['return_reason'] ?? ''));
        if ($reason === '') {
            Session::flash('flash_error', 'A non-empty return reason is required.');
            return;
        }
        $itemIds = array_map('intval', (array)($_POST['return_item_ids'] ?? []));
        $db = Database::connection();
        $ownedTx = !$db->inTransaction();
        try {
            if ($ownedTx) {
                $db->beginTransaction();
            }
            $lock = $db->prepare(
                'SELECT id, dossier_status, status, submission_version, submitted_by, created_by,
                        qualification_number, party_type, customer_id, supplier_id
                 FROM qualifications WHERE id=? FOR UPDATE'
            );
            $lock->execute([$id]);
            $row = $lock->fetch(\PDO::FETCH_ASSOC);
            if (!$row || ($row['status'] ?? 'active') === 'void') {
                throw new \RuntimeException('Qualification dossier not found or void.');
            }
            if ((string)($row['dossier_status'] ?? '') !== 'pending_rp') {
                throw new \RuntimeException('Only a dossier awaiting RP approval can be returned.');
            }

            $selected = $m->returnForCorrection($id, $uid, $reason, $itemIds);
            $closedTasks = WorkflowTaskEmitter::completeOpenForRecordOrFail(
                'qualification',
                $id,
                'Closed after RP returned submission version ' . (int)($row['submission_version'] ?? 0) . ' for correction.',
                $uid
            );

            $recipientId = (int)($row['submitted_by'] ?? 0) ?: (int)($row['created_by'] ?? 0);
            $notificationId = null;
            if ($recipientId > 0) {
                $ref = (string)($row['qualification_number'] ?? ('#' . $id));
                $notificationId = (new Notification())->createPrivate([
                    'user_id' => $recipientId,
                    'alert_type' => 'qualification_returned',
                    'title' => 'Correction required: ' . $ref,
                    'message' => 'The RP returned qualification dossier ' . $ref . ' for correction. Reason: ' . $reason,
                    'link_url' => Url::to('qualification_view', ['id' => $id]),
                    'priority' => 'high',
                    'reference_id' => $id,
                    'reference_type' => 'qualification',
                    'dedupe_key' => sprintf(
                        'qualification:%d:returned:%d:user:%d',
                        $id,
                        (int)($row['submission_version'] ?? 0),
                        $recipientId
                    ),
                ]);
            }
            if ($ownedTx) {
                $db->commit();
            }
            AuditService::updated('Qualifications', 'RP returned dossier for correction', $id, 'qualification', [
                'dossier_status' => 'pending_rp',
                'submission_version' => (int)($row['submission_version'] ?? 0),
            ], [
                'dossier_status' => 'in_progress',
                'return_reason' => $reason,
                'returned_by' => $uid,
                'return_submission_version' => (int)($row['submission_version'] ?? 0),
                'correction_items' => $selected,
                'notification_id' => $notificationId,
                'closed_task_count' => $closedTasks,
            ]);
            Session::flash('flash_success', 'Dossier returned for correction. The submitted pack is editable again.');
        } catch (\Throwable $e) {
            if ($ownedTx && $db->inTransaction()) {
                $db->rollBack();
            }
            Session::flash('flash_error', $e->getMessage());
        }
    }

    private function canApproveQualificationAsRp(int $userId, string $role): bool
    {
        if ($userId <= 0) {
            return false;
        }
        if ($role === 'rp') {
            return true;
        }
        return AuthorityDelegationService::hasActiveRpDelegation($userId);
    }

    /**
     * List/view access for qualification dossiers.
     * Module permission OR RP / Deputy RP / active RP delegation (so RP Portal Review works
     * even when the permissions row was never seeded). Does not grant edit/create/void/decide.
     */
    private function requireQualificationViewAccess(): void
    {
        $this->requireLogin();
        if ($this->hasAccess('qualifications', 'view') || \App\Helpers\Auth::hasRpAuthority(false)) {
            return;
        }
        try {
            \App\Services\AuditService::record('PERMISSION_DENIED', 'Security', 'Module action denied', [
                'severity' => 'warning',
                'new_values' => ['module' => 'qualifications', 'action' => 'view'],
            ]);
        } catch (\Throwable $e) {
        }
        Session::flash(
            'flash_error',
            'You do not have permission to view on module "qualifications". '
            . 'Regulated actions (approve/release/sign/override) require explicit permission and/or RP authority — Admin role alone is not sufficient.'
        );
        $this->redirect('dashboard');
    }

    /** Decision KPI / panel label for the current dossier state. */
    private function qualificationDecisionDisplay(array $row): string
    {
        $dossier = (string)($row['dossier_status'] ?? 'draft');
        if (in_array($dossier, ['draft', 'in_progress', 'under_review'], true)) {
            return 'Not submitted';
        }
        if ($dossier === 'pending_rp') {
            return 'Awaiting RP approval';
        }
        $decision = (string)($row['approval_decision'] ?? '');
        return Qualification::DECISIONS[$decision] ?? ($decision !== '' ? $decision : '—');
    }

    /** Map existing RP decision values to controlled high-risk e-sign meanings. */
    private function qualificationDecisionMeaning(string $decision): string
    {
        return match ($decision) {
            'approved', 'conditional' => 'approved',
            'rejected' => 'rejected',
            'suspended' => 'closed',
            default => '',
        };
    }

    private function handleDossierPost(Qualification $m, int $id, array $row): void
    {
        $this->verifyCsrf();
        $action = trim((string)($_POST['qd_action'] ?? ''));
        $uid = (int)Session::get('user_id');

        try {
            if (!in_array($action, ['rp_approve', 'rp_return'], true) && !$m->isDossierEditable($id)) {
                throw new \RuntimeException('This dossier is locked. Awaiting-RP and terminal dossiers cannot be changed by staff.');
            }
            switch ($action) {
                case 'update_item':
                    $this->requireAccess('qualifications', 'edit');
                    $itemId = (int)($_POST['item_id'] ?? 0);
                    try {
                        $m->updateChecklistItem($itemId, [
                            'status' => trim((string)($_POST['status'] ?? 'not_started')),
                            'notes' => trim((string)($_POST['notes'] ?? '')),
                            'na_reason' => trim((string)($_POST['na_reason'] ?? '')),
                            'due_date' => trim((string)($_POST['due_date'] ?? '')),
                        ], $uid);
                        AuditService::updated('Qualifications', 'Updated checklist item', $id, 'qualification', [], [
                            'item_id' => $itemId,
                            'status' => $_POST['status'] ?? '',
                            'na_reason' => trim((string)($_POST['na_reason'] ?? '')),
                        ]);
                        Session::flash('flash_success', 'Checklist item updated.');
                    } catch (\InvalidArgumentException $e) {
                        Session::flash('flash_error', $e->getMessage());
                    }
                    break;

                case 'advance_item':
                    $this->requireAccess('qualifications', 'edit');
                    $itemId = (int)($_POST['item_id'] ?? 0);
                    $to = trim((string)($_POST['advance_status'] ?? ''));
                    $item = $m->findChecklistItem($itemId);
                    if (!$item || (int)$item['qualification_id'] !== $id) {
                        Session::flash('flash_error', 'Checklist item not found on this dossier.');
                        break;
                    }
                    // No e-sign on verify — was never gated historically
                    $result = $m->advanceChecklistItemStatus($itemId, $to, $uid, [
                        'notes' => trim((string)($_POST['notes'] ?? '')),
                        'na_reason' => trim((string)($_POST['na_reason'] ?? '')),
                        'due_date' => trim((string)($_POST['due_date'] ?? '')),
                    ]);
                    if ($result['ok']) {
                        AuditService::updated(
                            'Qualifications',
                            "Advanced checklist item {$result['from']} → {$result['to']}",
                            $itemId,
                            'qualification_checklist_item',
                            ['status' => $result['from']],
                            [
                                'status' => $result['to'],
                                'na_reason' => $result['to'] === 'na'
                                    ? trim((string)($_POST['na_reason'] ?? ''))
                                    : null,
                            ]
                        );
                        Session::flash('flash_success', $result['message']);
                    } else {
                        Session::flash('flash_error', $result['message']);
                    }
                    break;

                case 'upload_doc':
                    $this->requireAccess('qualifications', 'edit');
                    $itemId = (int)($_POST['checklist_item_id'] ?? 0) ?: null;
                    $title = trim((string)($_POST['title'] ?? ''));
                    if ($title === '') {
                        $title = 'Evidence document';
                    }
                    $up = UploadHelper::store('evidence_file', 'qualifications', [
                        'required' => true,
                        'prefix' => 'QD',
                        'allowed_extensions' => array_merge(UploadHelper::DOCUMENT_EXTENSIONS, UploadHelper::IMAGE_EXTENSIONS),
                    ]);
                    if ($up['error']) {
                        Session::flash('flash_error', $up['error']);
                        break;
                    }
                    $docId = $m->addDocument($id, $itemId, [
                        'title' => $title,
                        'doc_type' => trim((string)($_POST['doc_type'] ?? 'evidence')) ?: 'evidence',
                        'file_path' => $up['path'],
                        'original_filename' => $up['original_name'],
                        'file_size' => $up['size'],
                        'file_extension' => $up['extension'],
                        'notes' => trim((string)($_POST['notes'] ?? '')),
                    ], $uid);
                    AuditService::created('Qualifications', 'Uploaded qualification document', $docId, 'qualification_document', [
                        'qualification_id' => $id,
                        'path' => $up['path'],
                    ]);
                    Session::flash('flash_success', 'Document uploaded.');
                    break;

                case 'licence_review':
                    $this->requireAccess('qualifications', 'edit');
                    $reviewDate = trim((string)($_POST['review_date'] ?? ''));
                    if ($reviewDate === '') {
                        Session::flash('flash_error', 'Review date is required.');
                        break;
                    }
                    $evidencePath = null;
                    if (!empty($_FILES['licence_evidence']['name'])) {
                        $up = UploadHelper::store('licence_evidence', 'qualifications', [
                            'prefix' => 'LIC',
                            'allowed_extensions' => array_merge(UploadHelper::DOCUMENT_EXTENSIONS, UploadHelper::IMAGE_EXTENSIONS),
                        ]);
                        if ($up['error']) {
                            Session::flash('flash_error', $up['error']);
                            break;
                        }
                        $evidencePath = $up['path'];
                    }
                    $rid = $m->addLicenceReview($id, [
                        'review_date' => $reviewDate,
                        'review_type' => trim((string)($_POST['review_type'] ?? 'monthly_licence')),
                        'licence_number' => trim((string)($_POST['licence_number'] ?? '')),
                        'licence_expiry' => trim((string)($_POST['licence_expiry'] ?? '')),
                        'outcome' => trim((string)($_POST['outcome'] ?? 'satisfactory')),
                        'notes' => trim((string)($_POST['notes'] ?? '')),
                        'evidence_file' => $evidencePath,
                    ], $uid);
                    AuditService::created('Qualifications', 'Recorded licence review', $rid, 'qualification_licence_review', [
                        'qualification_id' => $id,
                        'outcome' => $_POST['outcome'] ?? '',
                    ]);
                    Session::flash('flash_success', 'Licence review recorded.');
                    break;

                case 'link_ta':
                    $this->requireAccess('qualifications', 'edit');
                    $taId = (int)($_POST['technical_agreement_id'] ?? 0) ?: null;
                    $cur = $m->find($id) ?: [];
                    $cur['technical_agreement_id'] = $taId;
                    $m->update($id, $cur);
                    AuditService::updated('Qualifications', 'Linked technical agreement', $id, 'qualification', [], [
                        'technical_agreement_id' => $taId,
                    ]);
                    Session::flash('flash_success', 'Technical agreement linked.');
                    break;

                case 'advance_doc':
                    $this->requireAccess('qualifications', 'edit');
                    $docId = (int)($_POST['doc_id'] ?? 0);
                    $to = trim((string)($_POST['advance_status'] ?? 'superseded'));
                    $doc = $m->findDocument($docId);
                    if (!$doc || (int)$doc['qualification_id'] !== $id) {
                        Session::flash('flash_error', 'Document not found on this dossier.');
                        break;
                    }
                    if ($to === 'superseded') {
                        $auth = \App\Services\EsignService::authenticate([
                            'signature_id' => $_POST['signature_id'] ?? '',
                            'signature_phrase' => $_POST['signature_phrase'] ?? '',
                            'esign_password' => $_POST['esign_password'] ?? '',
                            'record_type' => 'qualification_document',
                            'record_id' => $docId,
                            'approval_context' => 'Supersede qualification document #' . $docId,
                            'meaning' => 'I supersede this qualification evidence document under e-signature.',
                        ], true);
                        if (!$auth['ok']) {
                            Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                            break;
                        }
                    }
                    $result = $m->advanceDocumentStatus($docId, $to, $uid);
                    if ($result['ok']) {
                        AuditService::updated(
                            'Qualifications',
                            "Advanced qualification document {$result['from']} → {$result['to']}" . ($to === 'superseded' ? ' (e-signed)' : ''),
                            $docId,
                            'qualification_document',
                            ['status' => $result['from']],
                            ['status' => $result['to']]
                        );
                        Session::flash('flash_success', $result['message']);
                    } else {
                        Session::flash('flash_error', $result['message']);
                    }
                    break;

                case 'void_doc':
                    $this->requireAccess('qualifications', 'void');
                    $docId = (int)($_POST['doc_id'] ?? 0);
                    $reason = trim((string)($_POST['void_reason'] ?? ''));
                    $doc = $m->findDocument($docId);
                    if (!$doc || (int)$doc['qualification_id'] !== $id) {
                        Session::flash('flash_error', 'Document not found on this dossier.');
                        break;
                    }
                    $result = $m->voidDocument($docId, $reason);
                    if ($result['ok']) {
                        Session::flash('flash_success', $result['message']);
                    } else {
                        Session::flash('flash_error', $result['message']);
                    }
                    break;

                case 'submit_rp':
                    $this->requireAccess('qualifications', 'edit');
                    $this->submitForRpApproval($m, $id);
                    break;

                case 'rp_return':
                    $this->returnForCorrection($m, $id);
                    break;

                case 'rp_approve':
                    $uid = (int)Session::get('user_id');
                    $role = (string)Session::get('user_role');
                    if ($uid <= 0) {
                        Session::flash('flash_error', 'You must be signed in to record an RP decision.');
                        break;
                    }

                    $fresh = $m->find($id);
                    if (!$fresh || ($fresh['status'] ?? 'active') === 'void') {
                        Session::flash('flash_error', 'This dossier is void or not found.');
                        break;
                    }
                    if ((string)($fresh['dossier_status'] ?? '') !== 'pending_rp') {
                        Session::flash('flash_error', 'RP approval is only available when the dossier status is Pending RP approval.');
                        break;
                    }
                    if (!$this->canApproveQualificationAsRp($uid, $role)) {
                        Session::flash('flash_error', 'Only an authorised RP or user with an active RP delegation may approve this dossier. Admin or Deputy RP role alone is not sufficient.');
                        break;
                    }
                    if (EsignService::profilesForCurrentUser('approval') === []) {
                        Session::flash('flash_error', 'An active electronic-signature profile (approval purpose) is required before recording an RP decision.');
                        break;
                    }

                    $decision = trim((string)($_POST['decision'] ?? ''));
                    $notes = trim((string)($_POST['rp_notes'] ?? ''));
                    $conditions = trim((string)($_POST['rp_conditions'] ?? ''));
                    $conditionReviewDate = trim((string)($_POST['condition_review_date'] ?? ''));
                    if (!in_array($decision, ['approved', 'conditional', 'rejected', 'suspended'], true)) {
                        Session::flash('flash_error', 'Invalid RP decision.');
                        break;
                    }
                    if ($decision === 'conditional') {
                        if ($conditions === '') {
                            Session::flash('flash_error', 'Conditional approval requires conditions text (partial / temporary approval terms).');
                            break;
                        }
                        $notes = $notes !== ''
                            ? ("Conditions: {$conditions}\n{$notes}")
                            : ("Conditions: {$conditions}");
                        if ($conditionReviewDate !== '') {
                            $notes .= "\nReview/expiry date: {$conditionReviewDate}";
                        }
                    }
                    $meaning = $this->qualificationDecisionMeaning($decision);
                    if ($meaning === '') {
                        Session::flash('flash_error', 'Invalid RP decision.');
                        break;
                    }

                    $recordVersion = (string)($fresh['updated_at'] ?? '');
                    $signedAt = gmdate('c');
                    $canonicalPayload = [
                        'qualification_id' => $id,
                        'qualification_reference' => (string)($fresh['qualification_number'] ?? ''),
                        'party_type' => (string)($fresh['party_type'] ?? ''),
                        'customer_id' => (int)($fresh['customer_id'] ?? 0) ?: null,
                        'supplier_id' => (int)($fresh['supplier_id'] ?? 0) ?: null,
                        'decision' => $decision,
                        'decision_notes' => $notes,
                        'conditions' => $decision === 'conditional' ? $conditions : null,
                        'condition_expiry_date' => ($decision === 'conditional' && $conditionReviewDate !== '') ? $conditionReviewDate : null,
                        'review_date' => ($decision === 'conditional' && $conditionReviewDate !== '')
                            ? $conditionReviewDate
                            : ($fresh['review_due_date'] ?? null),
                        'signer_user_id' => $uid,
                        'signed_at' => $signedAt,
                        'dossier_status_before_decision' => 'pending_rp',
                        'record_version' => $recordVersion,
                    ];

                    $auth = EsignService::authenticate([
                        'signature_id' => $_POST['signature_id'] ?? '',
                        'signature_phrase' => $_POST['signature_phrase'] ?? '',
                        'esign_password' => $_POST['esign_password'] ?? '',
                        'mfa_code' => $_POST['mfa_code'] ?? null,
                        'record_type' => 'qualification',
                        'record_id' => $id,
                        'approval_context' => 'RP qualification decision #' . $id . ' (' . $decision . ')',
                        'meaning' => $meaning,
                        'notes' => $notes,
                        'canonical_payload' => $canonicalPayload,
                        'record_version' => $recordVersion,
                        'defer_write' => true,
                    ], true);
                    if (!$auth['ok']) {
                        Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                        break;
                    }

                    $db = Database::connection();
                    $ownedTx = !$db->inTransaction();
                    try {
                        if ($ownedTx) {
                            $db->beginTransaction();
                        }
                        $lock = $db->prepare(
                            'SELECT id, dossier_status, updated_at, status FROM qualifications WHERE id = ? FOR UPDATE'
                        );
                        $lock->execute([$id]);
                        $locked = $lock->fetch(\PDO::FETCH_ASSOC);
                        if (!$locked || ($locked['status'] ?? 'active') === 'void') {
                            if ($ownedTx) {
                                $db->rollBack();
                            }
                            Session::flash('flash_error', 'This dossier is void or not found.');
                            break;
                        }
                        if ((string)($locked['dossier_status'] ?? '') !== 'pending_rp') {
                            if ($ownedTx) {
                                $db->rollBack();
                            }
                            Session::flash('flash_error', 'Dossier status changed before approval could complete. Refresh and try again.');
                            break;
                        }
                        if ((string)($locked['updated_at'] ?? '') !== $recordVersion) {
                            if ($ownedTx) {
                                $db->rollBack();
                            }
                            Session::flash('flash_error', 'This dossier was updated by another user. Refresh and try again.');
                            break;
                        }

                        $m->rpApprove($id, $decision, $uid, $notes, [
                            'review_due_date' => ($decision === 'conditional' && $conditionReviewDate !== '')
                                ? $conditionReviewDate
                                : null,
                        ]);

                        $fin = EsignService::finalizeDeferred($auth, $canonicalPayload);
                        if (empty($fin['ok'])) {
                            if ($ownedTx) {
                                $db->rollBack();
                            }
                            AuditService::record('APPROVE_FAILED', 'Qualifications', 'RP dossier e-sign finalisation failed — approval rolled back', [
                                'record_id' => $id,
                                'record_type' => 'qualification',
                                'severity' => 'critical',
                                'new_values' => [
                                    'decision' => $decision,
                                    'signed_at' => $signedAt,
                                    'errors' => $fin['errors'] ?? [],
                                ],
                            ]);
                            Session::flash('flash_error', implode(' ', array_values($fin['errors'] ?? ['Electronic signature finalisation failed. Approval was not recorded.'])));
                            break;
                        }

                        // Phase 1B.1: close open qualification tasks only after successful signature finalisation.
                        try {
                            WorkflowTaskEmitter::completeOpenForRecordOrFail(
                                'qualification',
                                $id,
                                'Closed after successful RP signed decision (' . $decision . ').',
                                $uid
                            );
                        } catch (\Throwable $taskEx) {
                            if ($ownedTx) {
                                $db->rollBack();
                            }
                            AuditService::record('APPROVE_FAILED', 'Qualifications', 'RP dossier task closure failed — approval rolled back', [
                                'record_id' => $id,
                                'record_type' => 'qualification',
                                'severity' => 'critical',
                                'new_values' => [
                                    'decision' => $decision,
                                    'signed_at' => $signedAt,
                                    'error' => $taskEx->getMessage(),
                                ],
                            ]);
                            Session::flash('flash_error', 'RP decision could not be completed because workflow task closure failed. No changes were saved.');
                            break;
                        }

                        if ($ownedTx) {
                            $db->commit();
                        }
                        AuditService::approved('Qualifications', 'RP dossier decision (content-bound e-sign)', $id, 'qualification', [
                            'decision' => $decision,
                            'notes' => $notes,
                            'approval_id' => $fin['approval_id'] ?? null,
                            'content_hash' => $fin['content_hash'] ?? ($auth['content_hash'] ?? null),
                            'signed_at' => $signedAt,
                            'record_version' => $recordVersion,
                        ]);
                        Session::flash('flash_success', 'RP decision recorded: ' . $decision);
                    } catch (\Throwable $e) {
                        try {
                            if ($ownedTx && $db->inTransaction()) {
                                $db->rollBack();
                            }
                        } catch (\Throwable $e2) {
                        }
                        AuditService::record('APPROVE_FAILED', 'Qualifications', 'RP dossier approval failed — rolled back', [
                            'record_id' => $id,
                            'record_type' => 'qualification',
                            'severity' => 'critical',
                            'new_values' => [
                                'decision' => $decision,
                                'signed_at' => $signedAt,
                                'error' => $e->getMessage(),
                            ],
                        ]);
                        Session::flash('flash_error', $e->getMessage());
                    }
                    break;

                default:
                    Session::flash('flash_error', 'Unknown dossier action.');
            }
        } catch (\Throwable $e) {
            Session::flash('flash_error', $e->getMessage());
        }

        $this->redirect('qualification_view', ['id' => $id]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('qualifications', $id ? 'edit' : 'create');
        $m = new Qualification();
        $errors = [];
        $old = null;
        $d = $id
            ? ($m->find($id) ?: [])
            : [
                'party_type' => $_GET['type'] ?? 'customer',
                'customer_id' => '',
                'supplier_id' => '',
                'account_opening_form' => '',
                'licence_check' => '',
                'questionnaire' => '',
                'risk_assessment' => '',
                'approval_decision' => 'pending',
                'risk_rating' => 'medium',
                'rp_approved_by' => '',
                'rp_approval_date' => '',
                'review_cycle_months' => '12',
                'review_due_date' => date('Y-m-d', strtotime('+1 year')),
                'evidence_file' => '',
                'technical_agreement_id' => '',
                'next_licence_review_date' => date('Y-m-d', strtotime('+1 month')),
                'notes' => '',
                'site_id' => \App\Helpers\Auth::primarySiteId() ?? '',
            ];
        if (!$d) {
            Session::flash('flash_error', 'Qualification not found.');
            $this->redirect('qualifications');
        }
        if ($id && ($d['status'] ?? 'active') === 'void') {
            Session::flash('flash_error', 'Cannot edit a voided qualification dossier.');
            $this->redirect('qualification_view', ['id' => $id]);
        }
        if ($id && !$m->isDossierEditable($id)) {
            Session::flash('flash_error', 'This dossier is read-only while awaiting RP approval or after a terminal RP decision.');
            $this->redirect('qualification_view', ['id' => $id]);
        }
        if ($id) {
            $old = $d;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                if (!in_array($k, ['id', 'created_at', 'updated_at', 'created_by', 'qualification_number', 'dossier_status', 'dossier_complete_pct', 'last_licence_review_date', 'status', 'status_changed_at', 'void_reason'], true)) {
                    $d[$k] = trim($_POST[$k] ?? '');
                }
            }
            try {
                $d = $m->normalisePartySelection($d);
            } catch (\InvalidArgumentException $e) {
                $errors['party_type'] = $e->getMessage();
            }
            if ($d['party_type'] === 'customer' && !$d['customer_id']) {
                $errors['customer_id'] = 'Customer required.';
            }
            if ($d['party_type'] === 'supplier' && !$d['supplier_id']) {
                $errors['supplier_id'] = 'Supplier required.';
            }
            if (!$d['licence_check']) {
                $errors['licence_check'] = 'Licence/GDP check required.';
            }
            if (!(int)($d['site_id'] ?? 0)) {
                $errors['site_id'] = 'Site is required.';
            } elseif (!\App\Helpers\Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to that site.';
            }
            if (empty($errors)) {
                if ($id) {
                    $m->update($id, $d);
                    AuditService::updated('Qualifications', 'Updated qualification header', $id, 'qualification', $old ?: [], $d);
                } else {
                    $id = $m->create($d, (int)Session::get('user_id'));
                    AuditService::created('Qualifications', 'Created qualification dossier', $id, 'qualification', $d);
                }
                Session::flash('flash_success', 'Qualification saved. Complete the dossier checklist and upload evidence.');
                $this->redirect('qualification_view', ['id' => $id]);
            }
        }

        $this->render('qualifications/form', [
            'pageTitle' => $id ? 'Edit Qualification' : 'New Qualification',
            'd' => $d,
            'errors' => $errors,
            'customers' => $m->customers(),
            'suppliers' => $m->suppliers(),
            'users' => $m->users(),
            'sites' => $m->siteProfiles(),
            'agreements' => $m->technicalAgreements($d['party_type'] ?? null),
            'id' => $id,
        ]);
    }

    /** @return list<array{id:int|string,site_name:string}> */
    private function accessibleSites(): array
    {
        try {
            if (\App\Helpers\Auth::isSiteUnscoped()) {
                return Database::connection()->query(
                    "SELECT id, site_name FROM site_profiles WHERE COALESCE(status,'active')='active' ORDER BY site_name"
                )->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            }
            $ids = \App\Helpers\Auth::userSiteIds();
            if ($ids === []) {
                return [];
            }
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $stmt = Database::connection()->prepare(
                "SELECT id, site_name FROM site_profiles WHERE id IN ({$ph}) AND COALESCE(status,'active')='active' ORDER BY site_name"
            );
            $stmt->execute($ids);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }
}
