<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Helpers\Auth;
use App\Models\MhraInspection;
use App\Services\AuditService;

class MhraInspectionController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('mhra_inspections', 'view');
        $m = new MhraInspection();
        $this->render('mhra_inspections/index', [
            'pageTitle' => 'MHRA Inspection History',
            'rows' => $m->rows(),
            'kpis' => $m->kpis(),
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
        $this->requireAccess('mhra_inspections', 'view');
        $m = new MhraInspection();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->findForView($id);
        if (!$row) {
            Session::flash('flash_error', 'Inspection not found.');
            $this->redirect('mhra_inspections');
        }
        $this->requireSiteAccess(!empty($row['site_id']) ? (int)$row['site_id'] : null, 'mhra_inspections');

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('mhra_inspections', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            $extra = [];
            if ($to === 'closed') {
                $extra['closure_status'] = trim((string)($_POST['closure_status'] ?? $row['closure_status'] ?? ''));
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'mhra_inspection',
                    'record_id' => $id,
                    'approval_context' => 'MHRA inspection advance ' . $row['inspection_number'] . ' → closed',
                    'meaning' => 'I close this MHRA inspection record. Findings and CAPA linkage are adequate.',
                    'notes' => $extra['closure_status'],
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('mhra_inspection_view', ['id' => $id]);
                }
            }
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'), $extra);
            if ($result['ok']) {
                AuditService::updated(
                    'MHRA Inspections',
                    "Advanced MHRA {$row['inspection_number']} {$result['from']} → {$result['to']}" . ($to === 'closed' ? ' (e-signed)' : ''),
                    $id,
                    'mhra_inspection',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('mhra_inspection_view', ['id' => $id]);
        }

        $this->render('mhra_inspections/view', [
            'pageTitle' => $row['inspection_number'],
            'row' => $row,
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$row['status'], $row),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('mhra_inspections', $id ? 'edit' : 'create');
        $m = new MhraInspection();
        $errors = [];
        $old = null;
        $d = $id
            ? ($m->find($id) ?: [])
            : [
                'site' => '',
                'site_id' => Auth::primarySiteId() ?? '',
                'inspection_type' => 'routine',
                'inspection_date' => date('Y-m-d'),
                'inspector_name' => '',
                'authority_reference' => '',
                'scope' => '',
                'findings' => '',
                'critical_findings' => '',
                'major_findings' => '',
                'minor_findings' => '',
                'capa_id' => '',
                'closure_status' => '',
                'closure_date' => '',
                'evidence_file' => '',
                'next_inspection_prep_notes' => '',
                'responsible_user_id' => '',
                'status' => 'planned',
            ];
        if (!$d) {
            Session::flash('flash_error', 'Inspection not found.');
            $this->redirect('mhra_inspections');
        }
        if ($id) {
            $this->requireSiteAccess(!empty($d['site_id']) ? (int)$d['site_id'] : null, 'mhra_inspections');
            $old = $d;
            if (in_array($d['status'], ['closed', 'void'], true)) {
                Session::flash('flash_error', "Cannot edit inspection in status {$d['status']}.");
                $this->redirect('mhra_inspection_view', ['id' => $id]);
            }
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                if (!in_array($k, ['id', 'created_at', 'updated_at', 'created_by', 'inspection_number', 'site'], true)) {
                    $d[$k] = trim($_POST[$k] ?? '');
                }
            }
            $d['site_id'] = (int)($_POST['site_id'] ?? $d['site_id'] ?? 0);
            $d['site'] = ''; // synced snapshot via applySiteId — no free-text write
            if (!$d['scope']) {
                $errors['scope'] = 'Scope required.';
            }
            if (!(int)$d['site_id']) {
                $errors['site_id'] = 'Site required.';
            } elseif (!Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to the selected site.';
            }
            if ($id) {
                $newStatus = (string)($d['status'] ?? $old['status']);
                if (!$m->isAllowedStatusChange((string)$old['status'], $newStatus, $old)) {
                    $errors['status'] = 'Illegal status jump. Use Advance status on the inspection view (one step at a time).';
                    $d['status'] = $old['status'];
                    $newStatus = (string)$old['status'];
                }
            } else {
                if (!isset(MhraInspection::CREATE_STATUSES[$d['status'] ?? ''])) {
                    $errors['status'] = 'New inspections must start as Planned or Completed. Advance status from the view.';
                    $d['status'] = 'planned';
                }
                $newStatus = (string)$d['status'];
            }
            $priorStatus = $id ? (string)(($old['status'] ?? '')) : '';
            $closing = ($newStatus === 'closed') && $priorStatus !== 'closed';
            if ($closing && empty($errors)) {
                if (trim((string)($d['closure_status'] ?? '')) === '') {
                    $errors['closure_status'] = 'Closure status notes are required before closing.';
                }
            }
            if ($closing && empty($errors)) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'mhra_inspection',
                    'record_id' => $id ?: 0,
                    'approval_context' => 'MHRA inspection closure' . ($id ? (' #' . $id) : ' (create)'),
                    'meaning' => 'I close this MHRA inspection record. Findings and CAPA linkage are adequate.',
                    'notes' => $d['closure_status'] ?? '',
                ], true);
                if (!$auth['ok']) {
                    $errors = array_merge($errors, $auth['errors']);
                }
            }
            if (empty($errors)) {
                if ($id) {
                    $m->update($id, $d);
                    AuditService::updated('MHRA Inspections', 'Updated MHRA inspection' . ($closing ? ' (e-signed close)' : ''), $id, 'mhra_inspection', $old ?: [], $d);
                } else {
                    $id = $m->create($d, (int)Session::get('user_id'));
                    AuditService::created('MHRA Inspections', 'Created MHRA inspection' . ($closing ? ' (e-signed)' : ''), $id, 'mhra_inspection', $d);
                }
                Session::flash('flash_success', 'Inspection saved.');
                $this->redirect('mhra_inspection_view', ['id' => $id]);
            }
        }
        $allowedStatuses = $id
            ? array_unique(array_merge([(string)$old['status']], $m->allowedNextStatuses((string)$old['status'], $old)))
            : array_keys(MhraInspection::CREATE_STATUSES);
        $this->render('mhra_inspections/form', [
            'pageTitle' => $id ? 'Edit MHRA Inspection' : 'New MHRA Inspection',
            'd' => $d,
            'errors' => $errors,
            'users' => $m->users(),
            'sites' => $m->sites(),
            'capas' => $m->capas(),
            'id' => $id,
            'allowedStatuses' => $allowedStatuses,
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }
}
