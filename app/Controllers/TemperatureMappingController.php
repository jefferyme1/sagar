<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\TemperatureMapping;
use App\Services\AuditService;

class TemperatureMappingController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('temperature_mappings', 'view');
        $m = new TemperatureMapping();
        $this->render('temperature_mappings/index', [
            'pageTitle' => 'Temperature Mapping',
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
        $this->requireAccess('temperature_mappings', 'view');
        $m = new TemperatureMapping();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->findForView($id);
        if (!$row) {
            Session::flash('flash_error', 'Mapping not found.');
            $this->redirect('temperature_mappings');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('temperature_mappings', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            if ($to === 'approved') {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'temperature_mapping',
                    'record_id' => $id,
                    'approval_context' => 'Temperature mapping advance ' . $row['mapping_number'] . ' → approved',
                    'meaning' => 'I approve this temperature mapping study under e-signature. Remapping interval follows AARJAY risk assessment / SOP (not a universal MHRA 6-month rule).',
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('temperature_mapping_view', ['id' => $id]);
                }
            }
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Temperature Mappings',
                    "Advanced MAP {$row['mapping_number']} {$result['from']} → {$result['to']}" . ($to === 'approved' ? ' (e-signed)' : ''),
                    $id,
                    'temperature_mapping',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('temperature_mapping_view', ['id' => $id]);
        }

        $this->render('temperature_mappings/view', [
            'pageTitle' => $row['mapping_number'],
            'row' => $row,
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$row['status'], $row),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('temperature_mappings', $id ? 'edit' : 'create');
        $m = new TemperatureMapping();
        $errors = [];
        $old = null;
        $d = $id
            ? ($m->find($id) ?: [])
            : [
                'asset_id' => $_GET['asset_id'] ?? '',
                'fridge_area' => '',
                'mapping_date' => date('Y-m-d'),
                'mapping_report_file' => '',
                'contractor_id' => '',
                'result' => 'pending',
                'next_mapping_due' => date('Y-m-d', strtotime('+1 year')),
                'notes' => '',
                'approved_by' => '',
                'approval_date' => '',
                'status' => 'draft',
                'site_id' => \App\Helpers\Auth::primarySiteId() ?? 0,
            ];
        if (!$d) {
            Session::flash('flash_error', 'Mapping not found.');
            $this->redirect('temperature_mappings');
        }
        if ($id) {
            $old = $d;
            if (in_array($d['status'], ['superseded', 'void'], true)) {
                Session::flash('flash_error', "Cannot edit mapping in status {$d['status']}.");
                $this->redirect('temperature_mapping_view', ['id' => $id]);
            }
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                if (!in_array($k, ['id', 'created_at', 'updated_at', 'created_by', 'mapping_number', 'status_changed_at'], true)) {
                    $d[$k] = trim($_POST[$k] ?? '');
                }
            }
            $d['site_id'] = (int)($d['site_id'] ?? 0);
            if (!$d['asset_id']) {
                $errors['asset_id'] = 'Asset required.';
            }
            if (!$d['fridge_area']) {
                $errors['fridge_area'] = 'Fridge/area required.';
            }
            if (!$d['site_id']) {
                $errors['site_id'] = 'Site is required.';
            }
            if ($id) {
                $newStatus = (string)($d['status'] ?? $old['status']);
                if (!$m->isAllowedStatusChange((string)$old['status'], $newStatus, $old)) {
                    $errors['status'] = 'Illegal status jump. Use Advance status on the view (one step at a time).';
                    $d['status'] = $old['status'];
                    $newStatus = (string)$old['status'];
                }
            } else {
                if (!isset(TemperatureMapping::CREATE_STATUSES[$d['status'] ?? ''])) {
                    $errors['status'] = 'New mappings must start as Draft or Under Review. Advance status from the view.';
                    $d['status'] = 'draft';
                }
                $newStatus = (string)$d['status'];
            }
            $priorStatus = $id ? (string)($old['status'] ?? '') : '';
            $approving = ($newStatus === 'approved') && $priorStatus !== 'approved';
            if ($approving && empty($errors)) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'temperature_mapping',
                    'record_id' => $id ?: 0,
                    'approval_context' => 'Temperature mapping approval' . ($id ? (' #' . $id) : ' (create)'),
                    'meaning' => 'I approve this temperature mapping study under e-signature. Remapping interval follows AARJAY risk assessment / SOP (not a universal MHRA 6-month rule).',
                ], true);
                if (!$auth['ok']) {
                    $errors = array_merge($errors, $auth['errors']);
                }
            }
            if (empty($errors)) {
                if ($id) {
                    $m->update($id, $d);
                    AuditService::updated('Temperature Mappings', 'Updated temperature mapping' . ($approving ? ' (e-signed approve)' : ''), $id, 'temperature_mapping', $old ?: [], $d);
                } else {
                    $id = $m->create($d, (int)Session::get('user_id'));
                    AuditService::created('Temperature Mappings', 'Created temperature mapping', $id, 'temperature_mapping', $d);
                }
                Session::flash('flash_success', 'Temperature mapping saved.');
                $this->redirect('temperature_mapping_view', ['id' => $id]);
            }
        }
        $allowedStatuses = $id
            ? array_unique(array_merge([(string)$old['status']], $m->allowedNextStatuses((string)$old['status'], $old)))
            : array_keys(TemperatureMapping::CREATE_STATUSES);
        $this->render('temperature_mappings/form', [
            'pageTitle' => $id ? 'Edit Temperature Mapping' : 'New Temperature Mapping',
            'd' => $d,
            'errors' => $errors,
            'assets' => $m->assets(),
            'contractors' => $m->contractors(),
            'users' => $m->users(),
            'id' => $id,
            'allowedStatuses' => $allowedStatuses,
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
            'sites' => $m->siteProfiles(),
        ]);
    }
}
