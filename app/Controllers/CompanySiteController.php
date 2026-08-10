<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Core\Session;
use App\Helpers\UploadHelper;
use App\Models\CompanySite;
use App\Models\SiteContractorAssignment;
use App\Models\WdaLicence;
use App\Services\AuditService;

class CompanySiteController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('company_sites', 'view');
        $m = new CompanySite();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->requireAccess('company_sites', 'void');
            $this->verifyCsrf();
            $vid = (int)$_POST['void_id'];
            $result = $m->voidContact($vid, trim((string)($_POST['void_reason'] ?? '')));
            Session::flash($result['ok'] ? 'flash_success' : 'flash_error', $result['message']);
            $this->redirect('company_sites');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_company_status'])) {
            $this->requireAccess('company_sites', 'edit');
            $this->verifyCsrf();
            $companyId = (int)($_POST['company_id'] ?? 0);
            $to = trim((string)$_POST['advance_company_status']);
            $company = $m->findCompany($companyId);
            if (!$company) {
                Session::flash('flash_error', 'Company not found.');
            } else {
                $result = $m->advanceCompanyStatus($companyId, $to, (int)Session::get('user_id'));
                if ($result['ok']) {
                    AuditService::updated(
                        'Company & Sites',
                        "Advanced company {$company['company_name']} {$result['from']} → {$result['to']}",
                        $companyId,
                        'company_profile',
                        ['status' => $result['from']],
                        ['status' => $result['to']]
                    );
                    Session::flash('flash_success', $result['message']);
                } else {
                    Session::flash('flash_error', $result['message']);
                }
            }
            $this->redirect('company_sites');
        }

        $wda = new WdaLicence();
        $this->render('company_sites/index', [
            'pageTitle' => 'Company & Sites',
            'companies' => $m->companies(),
            'sites' => $m->sites(),
            'licences' => $wda->all(),
            'continuity' => $m->continuity(),
            'contacts' => $m->contacts(),
        ]);
    }

    /** Wizard step 1 — company type + name. */
    public function companyAddAction(): void
    {
        $this->requireAccess('company_sites', 'create');
        $m = new CompanySite();
        $errors = [];
        $d = [
            'company_name' => '',
            'company_type' => 'wholesale',
            'status' => 'active',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            $d['company_name'] = trim((string)($_POST['company_name'] ?? ''));
            $d['company_type'] = trim((string)($_POST['company_type'] ?? 'wholesale'));
            $d['status'] = trim((string)($_POST['status'] ?? 'active'));
            if ($d['company_name'] === '') {
                $errors['company_name'] = 'Company name required.';
            }
            if (!isset(CompanySite::COMPANY_TYPES[$d['company_type']])) {
                $errors['company_type'] = 'Invalid company type.';
                $d['company_type'] = 'wholesale';
            }
            if (!isset(CompanySite::COMPANY_CREATE_STATUSES[$d['status']])) {
                $errors['status'] = 'Invalid status.';
                $d['status'] = 'active';
            }
            if (empty($errors)) {
                $id = $m->createCompany([
                    'company_name' => $d['company_name'],
                    'legal_name' => $d['company_name'],
                    'company_type' => $d['company_type'],
                    'status' => $d['status'],
                ]);
                AuditService::created('Company & Sites', 'Created company (wizard step 1)', $id, 'company_profile', $d);
                Session::flash('flash_success', 'Company created. Complete legal details next.');
                $this->redirect('company_profile_edit', ['id' => $id, 'wizard' => 2]);
            }
        }

        $this->render('company_sites/company_wizard_step1', [
            'pageTitle' => 'Add Company',
            'd' => $d,
            'errors' => $errors,
        ]);
    }

    public function companyEditAction(): void
    {
        $this->companyForm((int)($_GET['id'] ?? 0));
    }

    public function companyViewAction(): void
    {
        $this->requireAccess('company_sites', 'view');
        $m = new CompanySite();
        $id = (int)($_GET['id'] ?? 0);
        $company = $m->findCompany($id);
        if (!$company) {
            Session::flash('flash_error', 'Company not found.');
            $this->redirect('company_sites');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['void_company_doc_id'])) {
                $this->requireAccess('company_sites', 'void');
                $this->verifyCsrf();
                $result = $m->voidCompanyDocument((int)$_POST['void_company_doc_id'], trim((string)($_POST['void_reason'] ?? '')));
                Session::flash($result['ok'] ? 'flash_success' : 'flash_error', $result['ok'] ? 'Document voided (record retained).' : $result['message']);
                $this->redirect('company_profile_view', ['id' => $id]);
            }

            $this->requireAccess('company_sites', 'edit');
            $this->verifyCsrf();

            if (isset($_POST['advance_company_status'])) {
                $to = trim((string)$_POST['advance_company_status']);
                $result = $m->advanceCompanyStatus($id, $to, (int)Session::get('user_id'));
                if ($result['ok']) {
                    AuditService::updated(
                        'Company & Sites',
                        "Advanced company {$company['company_name']} {$result['from']} → {$result['to']}",
                        $id,
                        'company_profile',
                        ['status' => $result['from']],
                        ['status' => $result['to']]
                    );
                    Session::flash('flash_success', $result['message']);
                } else {
                    Session::flash('flash_error', $result['message']);
                }
                $this->redirect('company_profile_view', ['id' => $id]);
            }

            if (isset($_POST['upload_company_doc'])) {
                $this->handleCompanyDocUpload($m, $id);
                $this->redirect('company_profile_view', ['id' => $id]);
            }
        }

        $this->render('company_sites/company_view', [
            'pageTitle' => $company['company_name'],
            'company' => $company,
            'id' => $id,
            'sites' => $m->sitesForCompany($id),
            'licences' => $m->licencesForCompany($id),
            'contractors' => $m->contractorsForCompany($id),
            'documents' => $m->companyDocuments($id),
            'nextStatuses' => $m->allowedNextCompanyStatuses((string)$company['status'], $company),
        ]);
    }

    private function companyForm(int $id = 0): void
    {
        $this->requireAccess('company_sites', 'edit');
        $m = new CompanySite();
        $errors = [];
        $wizard = (int)($_GET['wizard'] ?? 0);
        $defaults = [
            'company_name' => '',
            'company_type' => 'wholesale',
            'legal_name' => '',
            'company_reg_number' => '',
            'vat_number' => '',
            'wda_licence_number' => '',
            'registered_office' => '',
            'trading_addresses' => '',
            'rp_name' => '',
            'rp_email' => '',
            'rp_phone' => '',
            'deputy_rp_name' => '',
            'deputy_rp_email' => '',
            'company_email' => '',
            'company_phone' => '',
            'gdp_scope' => '',
            'status' => 'active',
        ];
        $d = $id ? ($m->findCompany($id) ?: []) : [];
        if (!$d) {
            Session::flash('flash_error', 'Company not found.');
            $this->redirect('company_sites');
        }
        $d = array_merge($defaults, $d);
        $old = $d;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($defaults) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if ($d['company_name'] === '') {
                $errors['company_name'] = 'Company name required.';
            }
            if ($d['company_type'] !== '' && !isset(CompanySite::COMPANY_TYPES[$d['company_type']])) {
                $errors['company_type'] = 'Invalid company type.';
                $d['company_type'] = $old['company_type'] ?: 'wholesale';
            }
            $newStatus = (string)($d['status'] ?? $old['status']);
            if (!$m->isAllowedCompanyStatusChange((string)$old['status'], $newStatus, $old)) {
                $errors['status'] = 'Illegal status jump. Use Advance status on Company & Sites.';
                $d['status'] = $old['status'];
            }
            if (empty($errors)) {
                $m->updateCompany($id, $d);
                AuditService::updated('Company & Sites', 'Updated company profile', $id, 'company_profile', $old, $d);
                Session::flash('flash_success', $wizard === 2 ? 'Company details saved.' : 'Company profile saved.');
                $this->redirect('company_profile_view', ['id' => $id]);
            }
        }

        $allowedStatuses = array_unique(array_merge(
            [(string)$old['status']],
            $m->allowedNextCompanyStatuses((string)$old['status'], $old)
        ));

        $this->render('company_sites/company_form', [
            'pageTitle' => $wizard === 2 ? 'Company details' : 'Edit Company Profile',
            'd' => $d,
            'errors' => $errors,
            'id' => $id,
            'allowedStatuses' => $allowedStatuses,
            'wizard' => $wizard,
        ]);
    }

    public function siteAddAction(): void
    {
        $this->siteForm();
    }

    public function siteEditAction(): void
    {
        $this->siteForm((int)($_GET['id'] ?? 0));
    }

    public function siteViewAction(): void
    {
        $this->requireAccess('company_sites', 'view');
        $m = new CompanySite();
        $id = (int)($_GET['id'] ?? 0);
        $site = $m->findSite($id);
        if (!$site) {
            Session::flash('flash_error', 'Site not found.');
            $this->redirect('company_sites');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->requireAccess('company_sites', 'edit');
            $this->verifyCsrf();
            $to = trim((string)$_POST['advance_status']);
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Company & Sites',
                    "Advanced site {$site['site_name']} {$result['from']} → {$result['to']}",
                    $id,
                    'site_profile',
                    ['status' => $result['from']],
                    ['status' => $result['to']]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('company_site_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_site_doc'])) {
            $this->requireAccess('company_sites', 'edit');
            $this->verifyCsrf();
            $this->handleSiteDocUpload($m, $id);
            $this->redirect('company_site_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_site_doc_id'])) {
            $this->requireAccess('company_sites', 'void');
            $this->verifyCsrf();
            $result = $m->voidSiteDocument((int)$_POST['void_site_doc_id'], trim((string)($_POST['void_reason'] ?? '')));
            Session::flash($result['ok'] ? 'flash_success' : 'flash_error', $result['ok'] ? 'Document voided (record retained).' : $result['message']);
            $this->redirect('company_site_view', ['id' => $id]);
        }

        $contractors = [];
        try {
            $contractors = (new SiteContractorAssignment())->forSite($id);
        } catch (\Throwable $e) {
        }
        $activities = [];
        try {
            $activities = (new WdaLicence())->siteActivityCodes($id);
        } catch (\Throwable $e) {
        }
        $this->render('company_sites/site_view', [
            'pageTitle' => $site['site_name'],
            'site' => $site,
            'evidence' => $m->siteEvidence((int)$site['id']),
            'contractors' => $contractors,
            'siteActivities' => $activities,
            'documents' => $m->siteDocuments($id),
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$site['status'], $site),
        ]);
    }

    private function siteForm(int $id = 0): void
    {
        $this->requireAccess('company_sites', $id ? 'edit' : 'create');
        $m = new CompanySite();
        $errors = [];
        $defaults = [
            'company_id' => (int)($_GET['company_id'] ?? 0) ?: '',
            'site_name' => '',
            'site_code' => '',
            'address' => '',
            'postcode' => '',
            'site_type' => 'both',
            'storage_description' => '',
            'responsible_user_id' => '',
            'fridge_available' => '1',
            'logger_available' => '1',
            'cleaning_responsibility' => '',
            'security_details' => '',
            'status' => 'active',
        ];
        $d = $id ? ($m->findSite($id) ?: []) : $defaults;
        if (!$d) {
            Session::flash('flash_error', 'Site not found.');
            $this->redirect('company_sites');
        }
        $d = array_merge($defaults, $d);
        $old = $id ? $d : null;

        $assign = new SiteContractorAssignment();
        $pestContractorId = $id ? ($assign->activeContractorId($id, 'pest_control') ?: '') : '';
        $fireContractorId = $id ? ($assign->activeContractorId($id, 'fire_safety') ?: '') : '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($defaults) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $pestContractorId = (int)($_POST['pest_contractor_id'] ?? 0);
            $fireContractorId = (int)($_POST['fire_contractor_id'] ?? 0);
            $activityCodes = array_values(array_filter((array)($_POST['site_activities'] ?? [])));
            if ($d['site_name'] === '') {
                $errors['site_name'] = 'Site name required.';
            }
            if (!(int)($d['company_id'] ?? 0)) {
                $errors['company_id'] = 'Company is required.';
            }
            if ($id) {
                $newStatus = (string)($d['status'] ?? $old['status']);
                if (!$m->isAllowedStatusChange((string)$old['status'], $newStatus, $old)) {
                    $errors['status'] = 'Illegal status jump. Use Advance status on the view.';
                    $d['status'] = $old['status'];
                }
            } else {
                if (!isset(CompanySite::CREATE_STATUSES[$d['status'] ?? ''])) {
                    $errors['status'] = 'Invalid starting status.';
                    $d['status'] = 'active';
                }
            }
            if (empty($errors)) {
                $uid = (int)Session::get('user_id');
                $companyId = (int)$d['company_id'];
                if ($id) {
                    $m->updateSite($id, $d);
                } else {
                    $id = $m->createSite($d, $uid);
                }
                try {
                    $assign->setSiteServiceContractor($id, 'pest_control', $pestContractorId ?: null, $uid);
                    $assign->setSiteServiceContractor($id, 'fire_safety', $fireContractorId ?: null, $uid);
                    (new WdaLicence())->syncSiteActivities($id, $activityCodes);
                } catch (\Throwable $e) {
                    Session::flash('flash_error', 'Site saved, but contractor/activity sync failed: ' . $e->getMessage());
                    $this->redirect('company_site_edit', ['id' => $id]);
                }
                Session::flash('flash_success', 'Site profile saved. Pest/fire contractors and GDP activities linked.');
                if ($companyId > 0 && isset($_POST['return_company'])) {
                    $this->redirect('company_profile_view', ['id' => $companyId]);
                }
                $this->redirect('company_site_view', ['id' => $id]);
            }
        }

        $siteActivities = [];
        try {
            $siteActivities = $id ? (new WdaLicence())->siteActivityCodes($id) : [];
        } catch (\Throwable $e) {
        }

        $allowedStatuses = $id
            ? array_unique(array_merge([(string)$old['status']], $m->allowedNextStatuses((string)$old['status'], $old)))
            : array_keys(CompanySite::CREATE_STATUSES);

        $this->render('company_sites/site_form', [
            'pageTitle' => $id ? 'Edit Site' : 'New Site',
            'd' => $d,
            'errors' => $errors,
            'users' => $m->users(),
            'companies' => $m->companies(),
            'id' => $id,
            'pestContractorId' => $pestContractorId,
            'fireContractorId' => $fireContractorId,
            'pestContractors' => $assign->contractorsForService('pest_control'),
            'fireContractors' => $assign->contractorsForService('fire_safety'),
            'siteActivities' => $siteActivities,
            'activityOptions' => WdaLicence::SITE_ACTIVITIES,
            'allowedStatuses' => $allowedStatuses,
        ]);
    }

    public function contactAddAction(): void
    {
        $this->contactForm();
    }

    public function contactEditAction(): void
    {
        $this->contactForm((int)($_GET['id'] ?? 0));
    }

    private function contactForm(int $id = 0): void
    {
        $this->requireAccess('company_sites', $id ? 'edit' : 'create');
        $m = new CompanySite();
        $errors = [];
        $defaults = [
            'contact_name' => '',
            'role' => '',
            'site_id' => '',
            'site' => '',
            'phone' => '',
            'mobile' => '',
            'email' => '',
            'availability' => '',
            'notes' => '',
        ];
        $d = $id ? ($m->findContact($id) ?: []) : $defaults;
        if ($id && !$d) {
            Session::flash('flash_error', 'Emergency contact not found.');
            $this->redirect('company_sites');
        }
        if ($id && ($d['status'] ?? '') === 'void') {
            Session::flash('flash_error', 'Voided emergency contact cannot be edited.');
            $this->redirect('company_sites');
        }
        $d = array_merge($defaults, $d);
        $old = $id ? $d : null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($defaults) as $k) {
                if ($k === 'site') {
                    continue; // synced snapshot via applySiteId — no free-text write
                }
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['site_id'] = (int)($_POST['site_id'] ?? 0);
            $d['site'] = '';
            if ($d['contact_name'] === '') {
                $errors['contact_name'] = 'Contact name required.';
            }
            if ($d['role'] === '') {
                $errors['role'] = 'Role required.';
            }
            if (!(int)$d['site_id']) {
                $errors['site_id'] = 'Site required.';
            }
            if (empty($errors)) {
                if ($id) {
                    $m->updateContact($id, $d);
                    AuditService::updated('Company & Sites', 'Updated emergency contact', $id, 'emergency_contact', $old, $d);
                } else {
                    $id = $m->createContact($d);
                    AuditService::created('Company & Sites', 'Created emergency contact', $id, 'emergency_contact', $d);
                }
                Session::flash('flash_success', 'Emergency contact saved.');
                $this->redirect('company_sites');
            }
        }

        $this->render('company_sites/contact_form', [
            'pageTitle' => $id ? 'Edit Emergency Contact' : 'New Emergency Contact',
            'd' => $d,
            'errors' => $errors,
            'sites' => $m->sites(),
            'id' => $id,
        ]);
    }

    private function handleCompanyDocUpload(CompanySite $m, int $companyId): void
    {
        $title = trim((string)($_POST['doc_title'] ?? ''));
        $docType = trim((string)($_POST['doc_type'] ?? 'other'));
        $notes = trim((string)($_POST['doc_notes'] ?? ''));
        if ($title === '') {
            Session::flash('flash_error', 'Document title required.');
            return;
        }
        if (!isset(CompanySite::DOC_TYPES[$docType])) {
            $docType = 'other';
        }
        $upload = UploadHelper::store('doc_file', 'company_documents', [
            'prefix' => 'CDOC',
            'required' => true,
            'allowed_extensions' => array_merge(UploadHelper::DOCUMENT_EXTENSIONS, UploadHelper::IMAGE_EXTENSIONS),
        ]);
        if ($upload['error']) {
            Session::flash('flash_error', $upload['error']);
            return;
        }
        $docId = $m->createCompanyDocument([
            'company_id' => $companyId,
            'doc_type' => $docType,
            'title' => $title,
            'file_path' => $upload['path'],
            'original_filename' => $upload['original_name'],
            'file_size' => $upload['size'],
            'file_extension' => $upload['extension'],
            'notes' => $notes,
        ], (int)Session::get('user_id'));
        AuditService::created('Company & Sites', 'Uploaded company document', $docId, 'company_document', [
            'title' => $title, 'doc_type' => $docType, 'company_id' => $companyId,
        ]);
        Session::flash('flash_success', 'Document uploaded.');
    }

    private function handleSiteDocUpload(CompanySite $m, int $siteId): void
    {
        $title = trim((string)($_POST['doc_title'] ?? ''));
        $docType = trim((string)($_POST['doc_type'] ?? 'other'));
        $notes = trim((string)($_POST['doc_notes'] ?? ''));
        if ($title === '') {
            Session::flash('flash_error', 'Document title required.');
            return;
        }
        if (!isset(CompanySite::DOC_TYPES[$docType])) {
            $docType = 'other';
        }
        $upload = UploadHelper::store('doc_file', 'site_documents', [
            'prefix' => 'SDOC',
            'required' => true,
            'allowed_extensions' => array_merge(UploadHelper::DOCUMENT_EXTENSIONS, UploadHelper::IMAGE_EXTENSIONS),
        ]);
        if ($upload['error']) {
            Session::flash('flash_error', $upload['error']);
            return;
        }
        $docId = $m->createSiteDocument([
            'site_id' => $siteId,
            'doc_type' => $docType,
            'title' => $title,
            'file_path' => $upload['path'],
            'original_filename' => $upload['original_name'],
            'file_size' => $upload['size'],
            'file_extension' => $upload['extension'],
            'notes' => $notes,
        ], (int)Session::get('user_id'));
        AuditService::created('Company & Sites', 'Uploaded site document', $docId, 'site_document', [
            'title' => $title, 'doc_type' => $docType, 'site_id' => $siteId,
        ]);
        Session::flash('flash_success', 'Document uploaded.');
    }
}
