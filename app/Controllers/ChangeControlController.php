<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Helpers\Auth;
use App\Models\ChangeControl;
use App\Services\WorkflowTaskEmitter;

/**
 * ChangeControlController - GDP Change Control
 * Spec: 07-gdp-compliance.md §7.6
 * Example workflow new fridge: Change Control -> Site Profile -> Fridge Asset -> Contractor -> Temp Mapping -> Logger Calibration -> Cold Chain SOP -> Training -> RP Approval -> Fridge Active
 */
class ChangeControlController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('change_controls', 'view');
        $db = Database::connection();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $pre = (new ChangeControl())->find((int)$_POST['void_id']);
            if ($pre) {
                $this->requireSiteAccess(!empty($pre['site_id']) ? (int)$pre['site_id'] : null, 'change_controls');
            }
            $this->processVoidPost('change_controls', 'change_controls', 'Change Controls', 'change_control', 'change_number', 'change_controls');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled for GDP records. Use Void with a mandatory reason.');
            $this->redirect('change_controls');
        }

        $model = new ChangeControl();

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $rows = $model->exportRows([
                'q' => trim($_GET['q'] ?? ''),
                'type' => trim($_GET['type'] ?? ''),
                'risk_rating' => trim($_GET['risk_rating'] ?? ''),
                'status' => trim($_GET['status'] ?? ''),
            ]);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="change_controls_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['ID', 'Change Number', 'Title', 'Type', 'Risk Rating', 'Status', 'Site', 'Site Impact', 'Requested By', 'Approval Status']);
            foreach ($rows as $r) {
                fputcsv($fh, [$r['id'], $r['change_number'], $r['title'], $r['change_type'], $r['risk_rating'], $r['status'], $r['site_name'] ?? '', $r['site_impact'] ?? '', $r['requested_by_name'] ?? '', $r['approval_status']]);
            }
            fclose($fh);
            exit;
        }

        $q = trim($_GET['q'] ?? '');
        $type = trim($_GET['type'] ?? '');
        $risk = trim($_GET['risk_rating'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;

        $result = $model->paginate([
            'q' => $q,
            'type' => $type,
            'risk_rating' => $risk,
            'status' => $status,
        ], $page, $perPage);

        $pag = paginate($result['total'], $perPage, $page, '');
        $kpis = $model->kpis();

        $this->render('change_controls/index', [
            'pageTitle' => 'Change Control',
            'breadcrumb' => [['label' => 'Change Control']],
            'changeControls' => $result['rows'],
            'total' => $result['total'],
            'pag' => $pag,
            'q' => $q,
            'type' => $type,
            'risk' => $risk,
            'status' => $status,
            'page' => $page,
            'perPage' => $perPage,
            'kpis' => $kpis,
        ]);
    }

    public function addAction(): void
    {
        $this->requireAccess('change_controls', 'create');
        $db = Database::connection();
        $errors = [];

        $model = new ChangeControl();
        $users = $db->query("SELECT id, name FROM users ORDER BY name")->fetchAll();

        $d = [
            'title' => '',
            'description' => '',
            'change_type' => 'other',
            'risk_assessment' => '',
            'risk_assessment_id' => '',
            'risk_rating' => 'medium',
            'sop_impact' => '',
            'primary_sop_id' => '',
            'training_impact' => '',
            'equipment_impact' => '',
            'equipment_asset_id' => '',
            'site_impact' => 'Both',
            'site_id' => Auth::primarySiteId() ?? '',
            'requested_by' => Session::get('user_id') ?? '',
            'approved_by' => '',
            'approval_date' => '',
            'approval_status' => 'draft',
            'completion_date' => '',
            'completion_evidence' => '',
            'status' => 'draft',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }

            if (empty($d['title'])) $errors['title'] = 'Title is required.';
            if (empty($d['description'])) $errors['description'] = 'Description is required.';
            if (!empty($d['site_id']) && !Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to the selected site.';
            }
            if (!isset(ChangeControl::CREATE_STATUSES[$d['status']])) {
                $errors['status'] = 'New Change Controls must start as Draft or Pending Approval. Advance from the view.';
                $d['status'] = 'draft';
            }
            $d['approval_status'] = ChangeControl::approvalStatusFor($d['status']);
            if (in_array($d['status'], ['pending_approval', 'approved'], true)
                || in_array($d['risk_rating'], ['high', 'critical'], true)) {
                if (!(int)$d['risk_assessment_id']) {
                    $errors['risk_assessment_id'] = 'Link a Risk Assessment record before pending approval, or when risk is high/critical.';
                }
            }

            if (empty($errors)) {
                try {
                    $ccId = $model->create($d, (int)Session::get('user_id'));
                    $ccNumber = $db->query("SELECT change_number FROM change_controls WHERE id = {$ccId}")->fetchColumn();
                    $this->logActivity('CREATE', 'Change Controls', "Created Change Control {$ccNumber} (ID {$ccId}): {$d['title']}", [
                        'record_id' => $ccId, 'record_type' => 'change_control', 'new_values' => $d, 'retention_flag' => 1,
                    ]);
                    WorkflowTaskEmitter::ensureOpen('change_control', $ccId, [
                        'ref' => $ccNumber,
                        'title' => "Progress change: {$ccNumber} — {$d['title']}",
                        'description' => $d['description'] ?: null,
                        'priority' => WorkflowTaskEmitter::mapSeverityToPriority($d['risk_rating'] ?? null),
                        'assigned_to' => $d['requested_by'] ?? null,
                        'due_date' => date('Y-m-d', strtotime('+30 days')),
                        'site_id' => $d['site_id'] ?? null,
                    ], (int)Session::get('user_id'));
                    Session::flash('flash_success', "Change Control {$ccNumber} created.");
                    $this->redirect('change_control_view', ['id' => $ccId]);
                } catch (\Exception $e) {
                    $errors['db'] = 'Database error: ' . $e->getMessage();
                }
            }
        }

        $this->render('change_controls/add', [
            'pageTitle' => 'New Change Control',
            'breadcrumb' => [['label' => 'Change Control', 'url' => \App\Core\Url::to('change_controls')], ['label' => 'New Change Control']],
            'errors' => $errors,
            'd' => $d,
            'users' => $users,
            'sites' => $model->sites(),
            'risks' => $model->riskOptions(),
            'sops' => $model->sopOptions(),
            'equipment' => $model->equipmentOptions(),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    public function editAction(): void
    {
        $this->requireAccess('change_controls', 'edit');
        $db = Database::connection();
        $id = (int)($_GET['id'] ?? 0);

        $model = new ChangeControl();
        $cc = $model->find($id);
        if (!$cc) {
            Session::flash('flash_error', 'Change Control not found.');
            $this->redirect('change_controls');
        }
        $this->requireSiteAccess(!empty($cc['site_id']) ? (int)$cc['site_id'] : null, 'change_controls');
        if (in_array($cc['status'], ['closed','void'], true)) {
            Session::flash('flash_error', "Cannot edit change control in status {$cc['status']}.");
            $this->redirect('change_control_view', ['id' => $id]);
        }

        $users = $db->query("SELECT id, name FROM users ORDER BY name")->fetchAll();
        $errors = [];
        $d = $cc;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['title','description','change_type','risk_assessment','risk_assessment_id','risk_rating','sop_impact','primary_sop_id','training_impact','equipment_impact','equipment_asset_id','site_impact','site_id','requested_by','approved_by','approval_date','approval_status','completion_date','completion_evidence','status'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }

            if (empty($d['title'])) $errors['title'] = 'Title is required.';
            if (empty($d['description'])) $errors['description'] = 'Description is required.';
            if (!empty($d['site_id']) && !Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to the selected site.';
            }

            $newStatus = (string)($d['status'] ?? $cc['status']);
            if (!$model->isAllowedStatusChange((string)$cc['status'], $newStatus)) {
                $errors['status'] = 'Illegal status jump. Use Advance status on the Change Control view (one step at a time).';
                $d['status'] = $cc['status'];
                $newStatus = (string)$cc['status'];
            }
            $d['approval_status'] = ChangeControl::approvalStatusFor($newStatus);

            if (in_array($newStatus, ['pending_approval', 'approved'], true)
                || in_array($d['risk_rating'], ['high', 'critical'], true)) {
                if (!(int)$d['risk_assessment_id']) {
                    $errors['risk_assessment_id'] = 'Link a Risk Assessment record before pending/approved approval, or when risk is high/critical.';
                }
            }
            if ($newStatus === 'completed' && trim((string)($d['completion_evidence'] ?? '')) === '') {
                $errors['completion_evidence'] = 'Completion evidence is required before marking completed.';
            }

            $needsEsign = (
                ($newStatus === 'approved' && ($cc['status'] ?? '') !== 'approved')
                || ($newStatus === 'closed' && ($cc['status'] ?? '') !== 'closed')
            );
            if ($needsEsign && empty($errors)) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'change_control',
                    'record_id' => $id,
                    'approval_context' => 'Change Control ' . $cc['change_number'] . ' approve/close',
                    'meaning' => 'I approve or close this Change Control. Linked risk/SOP/equipment impacts are considered.',
                ], true);
                if (!$auth['ok']) {
                    $errors = array_merge($errors, $auth['errors']);
                }
            }

            if (empty($errors)) {
                try {
                    $model->update($id, $d);
                    $this->logActivity('UPDATE', 'Change Controls', "Updated Change Control {$cc['change_number']} (ID {$id})" . ($needsEsign ? ' (e-signed)' : ''), [
                        'record_id' => $id, 'record_type' => 'change_control', 'old_values' => $cc, 'new_values' => $d, 'retention_flag' => 1,
                    ]);
                    if (in_array($d['status'] ?? '', ['closed', 'void', 'completed'], true)) {
                        WorkflowTaskEmitter::completeOpenForRecord('change_control', $id, 'Change Control ' . $cc['change_number'] . ' marked ' . $d['status'] . '.', (int)Session::get('user_id'));
                    } else {
                        WorkflowTaskEmitter::ensureOpen('change_control', $id, [
                            'ref' => $cc['change_number'],
                            'title' => "Progress change: {$cc['change_number']} — {$d['title']}",
                            'description' => $d['description'] ?: null,
                            'priority' => WorkflowTaskEmitter::mapSeverityToPriority($d['risk_rating'] ?? null),
                            'assigned_to' => $d['requested_by'] ?? null,
                            'site_id' => $d['site_id'] ?? null,
                        ], (int)Session::get('user_id'));
                    }
                    Session::flash('flash_success', "Change Control {$cc['change_number']} updated.");
                    $this->redirect('change_control_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }

        $this->render('change_controls/edit', [
            'pageTitle' => 'Edit ' . $cc['change_number'],
            'breadcrumb' => [
                ['label' => 'Change Control', 'url' => \App\Core\Url::to('change_controls')],
                ['label' => $cc['change_number'], 'url' => \App\Core\Url::to('change_control_view', ['id' => $id])],
                ['label' => 'Edit'],
            ],
            'id' => $id,
            'cc' => $cc,
            'errors' => $errors,
            'd' => $d,
            'users' => $users,
            'sites' => $model->sites(),
            'risks' => $model->riskOptions(),
            'sops' => $model->sopOptions(),
            'equipment' => $model->equipmentOptions(),
            'allowedStatuses' => array_unique(array_merge([(string)$cc['status']], $model->allowedNextStatuses((string)$cc['status']))),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    public function viewAction(): void
    {
        $this->requireAccess('change_controls', 'view');
        $id = (int)($_GET['id'] ?? 0);

        $model = new ChangeControl();
        $cc = $model->findForView($id);
        if (!$cc) {
            Session::flash('flash_error', 'Change Control not found.');
            $this->redirect('change_controls');
        }
        $this->requireSiteAccess(!empty($cc['site_id']) ? (int)$cc['site_id'] : null, 'change_controls');

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('change_controls', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            if (in_array($to, ['approved', 'closed'], true)) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'change_control',
                    'record_id' => $id,
                    'approval_context' => 'Change Control advance ' . $cc['change_number'] . ' → ' . $to,
                    'meaning' => 'I approve or close this Change Control. Linked risk/SOP/equipment impacts are considered.',
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('change_control_view', ['id' => $id]);
                }
            }
            $extra = [
                'approved_by' => (int)Session::get('user_id'),
                'approval_date' => date('Y-m-d'),
                'completion_date' => date('Y-m-d'),
            ];
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'), $extra);
            if ($result['ok']) {
                $this->logActivity('UPDATE', 'Change Controls', "Advanced Change Control {$cc['change_number']} {$result['from']} → {$result['to']}" . (in_array($to, ['approved', 'closed'], true) ? ' (e-signed)' : ''), [
                    'record_id' => $id,
                    'record_type' => 'change_control',
                    'old_values' => ['status' => $result['from']],
                    'new_values' => ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null],
                    'retention_flag' => 1,
                ]);
                if (in_array($to, ['closed', 'completed'], true)) {
                    WorkflowTaskEmitter::completeOpenForRecord('change_control', $id, 'Change Control ' . $cc['change_number'] . ' marked ' . $to . '.', (int)Session::get('user_id'));
                }
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('change_control_view', ['id' => $id]);
        }

        $this->render('change_controls/view', array_merge([
            'pageTitle' => $cc['change_number'],
            'breadcrumb' => [['label' => 'Change Control', 'url' => \App\Core\Url::to('change_controls')], ['label' => $cc['change_number']]],
            'id' => $id,
            'cc' => $cc,
            'nextStatuses' => $model->allowedNextStatuses((string)$cc['status']),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ], $this->workflowTasksPanelData('change_control', $id)));
    }
}
