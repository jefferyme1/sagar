<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Helpers\UploadHelper;
use App\Models\TechnicalAgreement;
use App\Models\TechnicalAgreementAttachment;
use App\Models\TechnicalAgreementResponsibility;
use App\Models\TechnicalAgreementSite;
use App\Services\AuditService;

class TechnicalAgreementController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('technical_agreements', 'view');
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('technical_agreements', 'technical_agreements', 'Technical Agreements', 'technical_agreement', 'agreement_number', 'technical_agreements');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled for GDP records. Use Void with a mandatory reason.');
            $this->redirect('technical_agreements');
        }
        $m = new TechnicalAgreement();
        $q = trim($_GET['q'] ?? '');
        $type = trim($_GET['type'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $this->render('technical_agreements/index', [
            'pageTitle' => 'Technical Agreements',
            'rows' => $m->rows(['q' => $q, 'type' => $type, 'status' => $status]),
            'kpis' => $m->kpis(),
            'q' => $q,
            'type' => $type,
            'status' => $status,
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
        $this->requireAccess('technical_agreements', 'view');
        $m = new TechnicalAgreement();
        $rm = new TechnicalAgreementResponsibility();
        $sm = new TechnicalAgreementSite();
        $am = new TechnicalAgreementAttachment();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->findForView($id);
        if (!$row) {
            Session::flash('flash_error', 'Agreement not found.');
            $this->redirect('technical_agreements');
        }

        $rm->seedDefaults($id);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->requireAccess('technical_agreements', 'edit');
            $this->verifyCsrf();
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            $extra = [];
            if (!empty($_POST['approval_date'])) {
                $extra['approval_date'] = trim((string)$_POST['approval_date']);
            }
            $needsEsign = in_array($to, ['active', 'signed'], true);
            if ($needsEsign) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'technical_agreement',
                    'record_id' => $id,
                    'approval_context' => 'TA ' . $row['agreement_number'] . ' → ' . $to,
                    'meaning' => $to === 'signed'
                        ? 'I countersign / confirm this technical agreement under e-signature.'
                        : 'I activate this technical agreement under e-signature.',
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('technical_agreement_view', ['id' => $id]);
                }
            }
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'), $extra);
            if ($result['ok']) {
                AuditService::updated(
                    'Technical Agreements',
                    "Advanced TA {$row['agreement_number']} {$result['from']} → {$result['to']}" . ($needsEsign ? ' (e-signed)' : ''),
                    $id,
                    'technical_agreement',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('technical_agreement_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_matrix'])) {
            $this->requireAccess('technical_agreements', 'edit');
            $this->verifyCsrf();
            $posted = $_POST['resp'] ?? [];
            if (!is_array($posted)) {
                $posted = [];
            }
            $rm->syncFromPost($id, $posted);
            AuditService::updated(
                'Technical Agreements',
                'Updated TA responsibility matrix',
                $id,
                'technical_agreement',
                [],
                ['matrix_rows' => count($posted)]
            );
            Session::flash('flash_success', 'Responsibility matrix saved (AARJAY / Counterparty / Shared / N/A).');
            $this->redirect('technical_agreement_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_sites'])) {
            $this->requireAccess('technical_agreements', 'edit');
            $this->verifyCsrf();
            $siteIds = array_map('intval', (array)($_POST['site_ids'] ?? []));
            $sm->syncSites($id, $siteIds);
            if ($siteIds) {
                $this->dbQuickSetTaSite($id, $siteIds[0]);
            }
            AuditService::updated('Technical Agreements', 'Updated TA site coverage', $id, 'technical_agreement', [], ['sites' => $siteIds]);
            Session::flash('flash_success', 'Site coverage updated.');
            $this->redirect('technical_agreement_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_attachment'])) {
            $this->requireAccess('technical_agreements', 'edit');
            $this->verifyCsrf();
            $type = trim((string)($_POST['attachment_type'] ?? 'other'));
            $up = UploadHelper::store('attachment_file', 'technical_agreements', [
                'prefix' => 'TA',
                'allowed_extensions' => UploadHelper::DOCUMENT_EXTENSIONS,
                'required' => true,
            ]);
            if ($up['error']) {
                Session::flash('flash_error', $up['error']);
                $this->redirect('technical_agreement_view', ['id' => $id]);
            }
            $am->add($id, $type, (string)$up['path'], $up['original_name'], (int)Session::get('user_id'), trim((string)($_POST['attachment_notes'] ?? '')));
            $cur = $m->find($id);
            if ($cur && $type === 'signed_copy') {
                $cur['signed_copy_file'] = $up['path'];
                $m->update($id, $cur);
            }
            if ($cur && $type === 'inbound_ta') {
                $cur['inbound_source_file'] = $up['path'];
                $m->update($id, $cur);
            }
            AuditService::updated('Technical Agreements', 'Uploaded TA attachment ' . $type, $id, 'technical_agreement', [], ['path' => $up['path']]);
            Session::flash('flash_success', 'Attachment uploaded to uploads/technical_agreements/.');
            $this->redirect('technical_agreement_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_attachment_id'])) {
            $this->requireAccess('technical_agreements', 'void');
            $this->verifyCsrf();
            $aid = (int)$_POST['void_attachment_id'];
            $reason = trim((string)($_POST['void_reason'] ?? ''));
            $res = $am->voidAttachment($aid, $reason ?: 'Voided attachment');
            Session::flash($res['ok'] ? 'flash_success' : 'flash_error', $res['message'] ?? ($res['ok'] ? 'Attachment voided.' : 'Could not void.'));
            $this->redirect('technical_agreement_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_inbound_review'])) {
            $this->requireAccess('technical_agreements', 'edit');
            $this->verifyCsrf();
            $cur = $m->find($id) ?: $row;
            $cur['rp_review_notes'] = trim((string)($_POST['rp_review_notes'] ?? ''));
            $cur['countersign_optional'] = !empty($_POST['countersign_optional']) ? '1' : '0';
            $m->update($id, $cur);
            AuditService::updated('Technical Agreements', 'Updated inbound RP review notes', $id, 'technical_agreement', [], []);
            Session::flash('flash_success', 'RP review notes saved.');
            $this->redirect('technical_agreement_view', ['id' => $id]);
        }

        $this->render('technical_agreements/view', [
            'pageTitle' => $row['agreement_number'],
            'row' => $row,
            'id' => $id,
            'responsibilities' => $rm->forAgreement($id),
            'partyLabels' => TechnicalAgreementResponsibility::PARTIES,
            'sites' => $rm->sites(),
            'siteCoverage' => $sm->forAgreement($id),
            'selectedSiteIds' => $sm->siteIds($id),
            'attachments' => $am->forAgreement($id),
            'attachmentTypes' => TechnicalAgreementAttachment::TYPES,
            'matrixCounts' => $rm->summaryCounts($id),
            'nextStatuses' => $m->allowedNextStatuses((string)$row['status'], $row),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    private function dbQuickSetTaSite(int $id, int $siteId): void
    {
        $m = new TechnicalAgreement();
        $cur = $m->find($id);
        if ($cur) {
            $cur['site_id'] = $siteId;
            $m->update($id, $cur);
        }
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('technical_agreements', $id ? 'edit' : 'create');
        $m = new TechnicalAgreement();
        $sm = new TechnicalAgreementSite();
        $errors = [];
        $old = null;
        $d = $id
            ? ($m->find($id) ?: [])
            : [
                'agreement_type' => 'supplier',
                'direction' => 'outbound_aarjay_template',
                'party_name' => '',
                'supplier_id' => '',
                'customer_id' => '',
                'contractor_id' => '',
                'start_date' => date('Y-m-d'),
                'review_date' => date('Y-m-d', strtotime('+1 year')),
                'expiry_date' => date('Y-m-d', strtotime('+2 years')),
                'signed_copy_file' => '',
                'inbound_source_file' => '',
                'rp_review_notes' => '',
                'countersign_optional' => '1',
                'gdp_responsibility_summary' => '',
                'cold_chain_responsibility' => '',
                'third_party_collection_responsibility' => '',
                'recall_responsibility' => '',
                'returns_responsibility' => '',
                'complaint_responsibility' => '',
                'approved_by' => '',
                'approval_date' => '',
                'status' => 'draft',
                'site_id' => \App\Helpers\Auth::primarySiteId() ?? '',
            ];
        if (!$d) {
            Session::flash('flash_error', 'Agreement not found.');
            $this->redirect('technical_agreements');
        }
        $selectedSiteIds = $id ? $sm->siteIds($id) : ((int)($d['site_id'] ?? 0) ? [(int)$d['site_id']] : []);
        if ($id) {
            $old = $d;
            if (in_array((string)$d['status'], ['superseded', 'void'], true)) {
                Session::flash('flash_error', "Cannot edit agreement in status {$d['status']}.");
                $this->redirect('technical_agreement_view', ['id' => $id]);
            }
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                if (!in_array($k, ['id', 'created_by', 'created_at', 'updated_at', 'agreement_number', 'status_changed_at', 'void_reason', 'countersigned_by', 'countersigned_at'], true)) {
                    if ($k === 'countersign_optional') {
                        $d[$k] = !empty($_POST[$k]) ? '1' : '0';
                    } else {
                        $d[$k] = trim($_POST[$k] ?? '');
                    }
                }
            }
            $selectedSiteIds = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['site_ids'] ?? [])))));
            if (empty($d['party_name'])) {
                $errors['party_name'] = 'Party name required.';
            }
            if (($d['direction'] ?? '') === 'outbound_aarjay_template' && empty($d['gdp_responsibility_summary'])) {
                $errors['gdp_responsibility_summary'] = 'GDP responsibility summary required for outbound TA.';
            }
            if (($d['direction'] ?? '') === 'inbound_counterparty' && empty($d['gdp_responsibility_summary'])) {
                $d['gdp_responsibility_summary'] = 'Inbound counterparty technical agreement — see uploaded TA PDF and RP review notes.';
            }
            if (!$selectedSiteIds) {
                $errors['site_ids'] = 'Select at least one site (use One / Two / Both / All helpers).';
            } else {
                foreach ($selectedSiteIds as $sid) {
                    if (!\App\Helpers\Auth::canAccessSite($sid)) {
                        $errors['site_ids'] = 'You do not have access to one of the selected sites.';
                        break;
                    }
                }
                $d['site_id'] = (string)$selectedSiteIds[0];
            }

            // Signed copy / inbound upload via UploadHelper
            $signedUp = UploadHelper::store('signed_copy_upload', 'technical_agreements', [
                'prefix' => 'TA_SIGNED',
                'allowed_extensions' => UploadHelper::DOCUMENT_EXTENSIONS,
            ]);
            if ($signedUp['error']) {
                $errors['signed_copy_file'] = $signedUp['error'];
            } elseif ($signedUp['path']) {
                $d['signed_copy_file'] = $signedUp['path'];
            }
            $inboundUp = UploadHelper::store('inbound_ta_upload', 'technical_agreements', [
                'prefix' => 'TA_INBOUND',
                'allowed_extensions' => UploadHelper::DOCUMENT_EXTENSIONS,
            ]);
            if ($inboundUp['error']) {
                $errors['inbound_source_file'] = $inboundUp['error'];
            } elseif ($inboundUp['path']) {
                $d['inbound_source_file'] = $inboundUp['path'];
            }

            if ($id) {
                $newStatus = (string)($d['status'] ?? $old['status']);
                if (!$m->isAllowedStatusChange((string)$old['status'], $newStatus, $old)) {
                    $errors['status'] = 'Illegal status jump. Use Advance status on the view (one step at a time).';
                    $d['status'] = $old['status'];
                    $newStatus = (string)$old['status'];
                }
                $needsEsign = in_array($newStatus, ['active', 'signed'], true) && (string)$old['status'] !== $newStatus;
                if ($needsEsign && empty($errors)) {
                    $auth = \App\Services\EsignService::authenticate([
                        'signature_id' => $_POST['signature_id'] ?? '',
                        'signature_phrase' => $_POST['signature_phrase'] ?? '',
                        'esign_password' => $_POST['esign_password'] ?? '',
                        'record_type' => 'technical_agreement',
                        'record_id' => $id,
                        'approval_context' => 'TA activate ' . ($old['agreement_number'] ?? $id),
                        'meaning' => 'I activate this technical agreement under e-signature.',
                    ], true);
                    if (!$auth['ok']) {
                        $errors = array_merge($errors, $auth['errors']);
                    }
                }
            } else {
                if (!isset(TechnicalAgreement::CREATE_STATUSES[$d['status'] ?? ''])) {
                    $errors['status'] = 'New agreements must start as Draft or Under Review. Advance status from the view.';
                    $d['status'] = 'draft';
                }
            }

            if (empty($errors)) {
                if ($id) {
                    $m->update($id, $d);
                    AuditService::updated('Technical Agreements', 'Updated technical agreement', $id, 'technical_agreement', $old ?: [], $d);
                } else {
                    $id = $m->create($d, (int)Session::get('user_id'));
                    (new TechnicalAgreementResponsibility())->seedDefaults($id);
                    AuditService::created('Technical Agreements', 'Created technical agreement', $id, 'technical_agreement', $d);
                }
                $sm->syncSites($id, $selectedSiteIds);
                $att = new TechnicalAgreementAttachment();
                $by = (int)Session::get('user_id');
                if (!empty($signedUp['path'])) {
                    $att->add($id, 'signed_copy', $signedUp['path'], $signedUp['original_name'], $by);
                }
                if (!empty($inboundUp['path'])) {
                    $att->add($id, 'inbound_ta', $inboundUp['path'], $inboundUp['original_name'], $by);
                }
                Session::flash('flash_success', 'Technical agreement saved.');
                $this->redirect('technical_agreement_view', ['id' => $id]);
            }
        }

        $allowedStatuses = $id
            ? array_unique(array_merge([(string)$old['status']], $m->allowedNextStatuses((string)$old['status'], $old)))
            : array_keys(TechnicalAgreement::CREATE_STATUSES);

        $this->render('technical_agreements/form', [
            'pageTitle' => $id ? 'Edit Technical Agreement' : 'New Technical Agreement',
            'd' => $d,
            'errors' => $errors,
            'users' => $m->users(),
            'suppliers' => $m->suppliers(),
            'customers' => $m->customers(),
            'contractors' => $m->contractors(),
            'sites' => $m->siteProfiles(),
            'selectedSiteIds' => $selectedSiteIds,
            'id' => $id,
            'allowedStatuses' => $allowedStatuses,
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }
}
