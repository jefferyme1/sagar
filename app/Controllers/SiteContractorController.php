<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\SiteContractorAssignment;
use App\Services\AuditService;
use App\Services\SoftLifecycle;

/**
 * Assign Contractor Master records to sites (no duplicate contractor per site).
 */
class SiteContractorController extends Controller
{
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
        $this->requireAccess('company_sites', 'view');
        $m = new SiteContractorAssignment();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->find($id);
        if (!$row) {
            Session::flash('flash_error', 'Assignment not found.');
            $this->redirect('company_sites');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->requireAccess('company_sites', 'edit');
            $this->verifyCsrf();
            $to = trim((string)$_POST['advance_status']);
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Site Contractors',
                    "Advanced assignment {$result['from']} → {$result['to']}",
                    $id,
                    'site_contractor_assignment',
                    ['status' => $result['from']],
                    ['status' => $result['to']]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('site_contractor_view', ['id' => $id]);
        }

        $this->render('site_contractors/view', [
            'pageTitle' => ($row['contractor_name'] ?? 'Contractor') . ' @ ' . ($row['site_name'] ?? 'Site'),
            'row' => $row,
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$row['status'], $row),
            'scopeSiteIds' => $m->scopeSiteIds($id),
            'sites' => $m->sites(),
        ]);
    }

    public function voidAction(): void
    {
        $this->requireAccess('company_sites', 'void');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('company_sites');
        }
        $this->verifyCsrf();
        $id = (int)($_POST['void_id'] ?? 0);
        $reason = trim((string)($_POST['void_reason'] ?? ''));
        $m = new SiteContractorAssignment();
        $row = $m->find($id);
        if (!$row) {
            Session::flash('flash_error', 'Assignment not found.');
            $this->redirect('company_sites');
        }
        $result = SoftLifecycle::void(
            'site_contractor_assignments',
            $id,
            $reason,
            'Site Contractors',
            'site_contractor_assignment',
            $row['contractor_name'] . ' @ ' . $row['site_name'],
            $row['site_name'] ?? null
        );
        Session::flash($result['ok'] ? 'flash_success' : 'flash_error', $result['ok'] ? 'Assignment voided (record retained).' : $result['message']);
        $this->redirect('company_site_view', ['id' => (int)$row['site_id']]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('company_sites', $id ? 'edit' : 'create');
        $m = new SiteContractorAssignment();
        $errors = [];
        $defaults = [
            'site_id' => (int)($_GET['site_id'] ?? 0) ?: '',
            'contractor_id' => (int)($_GET['contractor_id'] ?? 0) ?: '',
            'service_type' => 'pest_control',
            'scope' => '',
            'scope_mode' => 'include_sites',
            'contract_reference' => '',
            'start_date' => date('Y-m-d'),
            'expiry_review_date' => '',
            'service_frequency' => '',
            'emergency_contact' => '',
            'emergency_phone' => '',
            'insurance_status' => 'unknown',
            'approval_status' => 'pending',
            'last_service_date' => '',
            'next_due_date' => '',
            'internal_owner_id' => '',
            'sla_notes' => '',
            'status' => 'active',
            'notes' => '',
        ];
        $scopeSiteIds = [];
        if ($id) {
            $row = $m->find($id);
            if (!$row || $row['status'] === 'void') {
                Session::flash('flash_error', 'Assignment not found.');
                $this->redirect('company_sites');
            }
            if (in_array($row['status'], ['terminated'], true)) {
                Session::flash('flash_error', 'Terminated assignments cannot be edited. View only.');
                $this->redirect('site_contractor_view', ['id' => $id]);
            }
            $d = array_merge($defaults, $row);
            $old = $d;
            $scopeSiteIds = $m->scopeSiteIds($id);
            if ($scopeSiteIds === [] && (int)($d['site_id'] ?? 0)) {
                $scopeSiteIds = [(int)$d['site_id']];
            }
        } else {
            $d = $defaults;
            $old = null;
            if ((int)$d['site_id']) {
                $scopeSiteIds = [(int)$d['site_id']];
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($defaults) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $scopeSiteIds = array_map('intval', (array)($_POST['scope_site_ids'] ?? []));
            $d['scope_site_ids'] = $scopeSiteIds;
            if (!(int)$d['site_id']) {
                $errors['site_id'] = 'Anchor site is required.';
            }
            if (!(int)$d['contractor_id']) {
                $errors['contractor_id'] = 'Contractor (from Contractor Master) is required.';
            }
            if (!isset(SiteContractorAssignment::SERVICE_TYPES[$d['service_type']])) {
                $errors['service_type'] = 'Invalid service type.';
            }
            if (!isset(SiteContractorAssignment::SCOPE_MODES[$d['scope_mode'] ?? ''])) {
                $errors['scope_mode'] = 'Invalid scope mode.';
                $d['scope_mode'] = 'include_sites';
            }
            if (in_array($d['scope_mode'], ['include_sites', 'exclude_sites'], true) && $scopeSiteIds === []) {
                $errors['scope_site_ids'] = 'Select at least one site for this scope mode.';
            }
            if ($id) {
                $newStatus = (string)($d['status'] ?? $old['status']);
                if (!$m->isAllowedStatusChange((string)$old['status'], $newStatus, $old)) {
                    $errors['status'] = 'Illegal status jump. Use Advance status on the view.';
                    $d['status'] = $old['status'];
                }
            } else {
                if (!isset(SiteContractorAssignment::CREATE_STATUSES[$d['status'] ?? ''])) {
                    $errors['status'] = 'New assignments must start as Active or Suspended.';
                    $d['status'] = 'active';
                }
            }
            if (empty($errors)) {
                if ($id) {
                    $m->update($id, $d);
                    AuditService::updated('Site Contractors', 'Updated site–contractor assignment', $id, 'site_contractor_assignment', $row ?? [], $d);
                    Session::flash('flash_success', 'Assignment updated.');
                } else {
                    $id = $m->create($d, (int)Session::get('user_id'));
                    AuditService::created('Site Contractors', 'Assigned contractor to site', $id, 'site_contractor_assignment', $d);
                    Session::flash('flash_success', 'Contractor assigned to site (no duplicate contractor record).');
                }
                $this->redirect('site_contractor_view', ['id' => $id]);
            }
        }

        $allowedStatuses = $id
            ? array_unique(array_merge([(string)$old['status']], $m->allowedNextStatuses((string)$old['status'], $old)))
            : array_keys(SiteContractorAssignment::CREATE_STATUSES);

        $this->render('site_contractors/form', [
            'pageTitle' => $id ? 'Edit Site–Contractor Assignment' : 'Assign Contractor to Site',
            'd' => $d,
            'errors' => $errors,
            'id' => $id,
            'sites' => $m->sites(),
            'contractors' => $m->contractors(),
            'users' => $m->users(),
            'allowedStatuses' => $allowedStatuses,
            'scopeSiteIds' => $scopeSiteIds,
        ]);
    }
}
