<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Helpers\Auth;
use App\Services\WorkflowTaskEmitter;
use App\Models\Deviation;
use App\Services\AuditService;

/**
 * DeviationController - GDP Deviations
 * Spec: 07-gdp-compliance.md §7.4
 * Anything that went wrong, links to CAPA, Product, Batch, Dispatch, Temperature
 */
class DeviationController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('deviations', 'view');
        $db = Database::connection();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $pre = (new Deviation())->find((int)$_POST['void_id']);
            if ($pre) {
                $this->requireSiteAccess(!empty($pre['site_id']) ? (int)$pre['site_id'] : null, 'deviations');
            }
            $this->processVoidPost('deviations', 'deviations', 'Deviations', 'deviation', 'deviation_number', 'deviations');
        }
        // Legacy delete_id blocked — Master Spec: no hard delete
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled for GDP records. Use Void with a mandatory reason.');
            $this->redirect('deviations');
        }

        $model = new Deviation();

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('deviations', 'export');
            $rows = $model->exportRows([
                'q' => trim($_GET['q'] ?? ''),
                'type' => trim($_GET['type'] ?? ''),
                'severity' => trim($_GET['severity'] ?? ''),
                'status' => trim($_GET['status'] ?? ''),
                'date_from' => trim($_GET['date_from'] ?? ''),
                'date_to' => trim($_GET['date_to'] ?? ''),
            ]);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="deviations_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['ID', 'Deviation Number', 'Title', 'Date', 'Type', 'Severity', 'Status', 'Site', 'Product', 'Batch', 'Dispatch', 'Reported By']);
            foreach ($rows as $r) {
                fputcsv($fh, [
                    $r['id'], $r['deviation_number'], $r['title'], $r['deviation_date'], $r['deviation_type'], $r['severity'], $r['status'],
                    $r['site_name'] ?? '', $r['product_name'] ?? '', $r['batch_number'] ?? '', $r['dispatch_number'] ?? '', $r['reported_by_name'] ?? ''
                ]);
            }
            fclose($fh);
            exit;
        }

        $q = trim($_GET['q'] ?? '');
        $type = trim($_GET['type'] ?? '');
        $severity = trim($_GET['severity'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $dateFrom = trim($_GET['date_from'] ?? '');
        $dateTo = trim($_GET['date_to'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;

        $result = $model->paginate([
            'q' => $q,
            'type' => $type,
            'severity' => $severity,
            'status' => $status,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ], $page, $perPage);

        $pag = paginate($result['total'], $perPage, $page, '');
        $kpis = $model->kpis();

        $this->render('deviations/index', [
            'pageTitle' => 'Deviations',
            'breadcrumb' => [['label' => 'Deviations']],
            'deviations' => $result['rows'],
            'total' => $result['total'],
            'pag' => $pag,
            'q' => $q,
            'type' => $type,
            'severity' => $severity,
            'status' => $status,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'page' => $page,
            'perPage' => $perPage,
            'kpis' => $kpis,
        ]);
    }

    public function addAction(): void
    {
        $this->requireAccess('deviations', 'create');
        $db = Database::connection();
        $errors = [];

        $model = new Deviation();
        $products = $model->activeProducts();
        $batches = $model->availableBatches();
        $dispatches = $model->recentDispatches();
        $users = $db->query("SELECT id, name FROM users ORDER BY name")->fetchAll();
        $sites = $model->sites();

        $d = [
            'title' => '',
            'description' => '',
            'deviation_date' => date('Y-m-d'),
            'reported_by' => Session::get('user_id') ?? '',
            'assigned_to' => '',
            'site_id' => Auth::primarySiteId() ?? '',
            'deviation_type' => 'other',
            'severity' => 'minor',
            'immediate_action' => '',
            'root_cause' => '',
            'impact_assessment' => '',
            'product_id' => '',
            'batch_id' => '',
            'dispatch_id' => '',
            'status' => 'open',
            'closure_date' => '',
            'closure_notes' => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();

            foreach (array_keys($d) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }

            if (empty($d['title'])) $errors['title'] = 'Title is required.';
            if (empty($d['description'])) $errors['description'] = 'Description (what went wrong) is required.';
            if (empty($d['deviation_date'])) $errors['deviation_date'] = 'Deviation date is required.';
            if (!isset(Deviation::TYPES[$d['deviation_type']])) $errors['deviation_type'] = 'Invalid deviation type.';
            if (!isset(Deviation::SEVERITIES[$d['severity']])) $errors['severity'] = 'Invalid severity.';
            if (!isset(Deviation::CREATE_STATUSES[$d['status']])) {
                $errors['status'] = 'New deviations must start as Open or Under Investigation. Advance status from the view.';
                $d['status'] = 'open';
            }
            if (!empty($d['site_id']) && !Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to the selected site.';
            }

            if (empty($errors)) {
                try {
                    $deviationId = $model->create($d, (int)Session::get('user_id'));
                    $deviationNumber = $db->query("SELECT deviation_number FROM deviations WHERE id = {$deviationId}")->fetchColumn();
                    AuditService::created('Deviations', "Created Deviation {$deviationNumber}: {$d['title']}", $deviationId, 'deviation', $d);
                    WorkflowTaskEmitter::ensureOpen('deviation', $deviationId, [
                        'ref' => $deviationNumber,
                        'title' => "Investigate: Deviation {$deviationNumber} — {$d['title']}",
                        'description' => $d['description'] ?: null,
                        'priority' => WorkflowTaskEmitter::mapSeverityToPriority($d['severity'] ?? null),
                        'assigned_to' => $d['assigned_to'] ?? null,
                        'due_date' => date('Y-m-d', strtotime('+7 days')),
                        'site_id' => $d['site_id'] ?? null,
                    ], (int)Session::get('user_id'));
                    Session::flash('flash_success', "Deviation {$deviationNumber} created.");
                    $this->redirect('deviation_view', ['id' => $deviationId]);
                } catch (\Exception $e) {
                    $errors['db'] = 'Database error: ' . $e->getMessage();
                }
            }
        }

        $this->render('deviations/add', [
            'pageTitle' => 'New Deviation',
            'breadcrumb' => [['label' => 'Deviations', 'url' => \App\Core\Url::to('deviations')], ['label' => 'New Deviation']],
            'errors' => $errors,
            'd' => $d,
            'products' => $products,
            'batches' => $batches,
            'dispatches' => $dispatches,
            'users' => $users,
            'sites' => $sites,
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    public function editAction(): void
    {
        $this->requireAccess('deviations', 'edit');
        $db = Database::connection();
        $id = (int)($_GET['id'] ?? 0);

        $model = new Deviation();
        $dev = $model->find($id);
        if (!$dev) {
            Session::flash('flash_error', 'Deviation not found.');
            $this->redirect('deviations');
        }
        $this->requireSiteAccess(!empty($dev['site_id']) ? (int)$dev['site_id'] : null, 'deviations');
        if (in_array($dev['status'], ['closed','void'], true)) {
            Session::flash('flash_error', "Cannot edit deviation in status {$dev['status']}. Reopen first if needed.");
            $this->redirect('deviation_view', ['id' => $id]);
        }

        $products = $model->activeProducts();
        $batches = $model->availableBatches();
        $dispatches = $model->recentDispatches();
        $users = $db->query("SELECT id, name FROM users ORDER BY name")->fetchAll();
        $sites = $model->sites();

        $errors = [];
        $d = $dev;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();

            foreach (['title','description','deviation_date','reported_by','assigned_to','site_id','deviation_type','severity','immediate_action','root_cause','impact_assessment','product_id','batch_id','dispatch_id','status','closure_date','closure_notes'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }

            if (empty($d['title'])) $errors['title'] = 'Title is required.';
            if (empty($d['description'])) $errors['description'] = 'Description is required.';
            if (empty($d['deviation_date'])) $errors['deviation_date'] = 'Deviation date is required.';
            if (!empty($d['site_id']) && !Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to the selected site.';
            }

            $newStatus = (string)($d['status'] ?? $dev['status']);
            if (!$model->isAllowedStatusChange((string)$dev['status'], $newStatus, $dev)) {
                $errors['status'] = 'Illegal status jump. Use Advance status on the deviation view (one step at a time).';
                $d['status'] = $dev['status'];
                $newStatus = (string)$dev['status'];
            }

            $closing = ($newStatus === 'closed' && ($dev['status'] ?? '') !== 'closed');
            if ($closing && empty($errors)) {
                if (trim((string)($d['root_cause'] ?? '')) === '' || trim((string)($d['impact_assessment'] ?? '')) === '') {
                    $errors['root_cause'] = 'Root cause and impact assessment are required before closing.';
                }
            }
            if ($closing && empty($errors)) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'deviation',
                    'record_id' => $id,
                    'approval_context' => 'Deviation closure ' . $dev['deviation_number'],
                    'meaning' => 'I close this deviation. Investigation and impact assessment are adequate for the declared scope.',
                    'notes' => $d['closure_notes'] ?? '',
                ], true);
                if (!$auth['ok']) {
                    $errors = array_merge($errors, $auth['errors']);
                }
            }

            if (empty($errors)) {
                try {
                    $model->update($id, $d);
                    AuditService::updated('Deviations', "Updated Deviation {$dev['deviation_number']}" . ($closing ? ' (e-signed close)' : ''), $id, 'deviation', $dev, $d);
                    if (in_array($d['status'] ?? '', ['closed', 'void'], true)) {
                        WorkflowTaskEmitter::completeOpenForRecord('deviation', $id, 'Deviation ' . $dev['deviation_number'] . ' marked ' . $d['status'] . '.', (int)Session::get('user_id'));
                    } else {
                        WorkflowTaskEmitter::ensureOpen('deviation', $id, [
                            'ref' => $dev['deviation_number'],
                            'title' => "Investigate: Deviation {$dev['deviation_number']} — {$d['title']}",
                            'description' => $d['description'] ?: null,
                            'priority' => WorkflowTaskEmitter::mapSeverityToPriority($d['severity'] ?? null),
                            'assigned_to' => $d['assigned_to'] ?? null,
                            'site_id' => $d['site_id'] ?? null,
                        ], (int)Session::get('user_id'));
                    }
                    Session::flash('flash_success', "Deviation {$dev['deviation_number']} updated.");
                    $this->redirect('deviation_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }

        $this->render('deviations/edit', [
            'pageTitle' => 'Edit ' . $dev['deviation_number'],
            'breadcrumb' => [
                ['label' => 'Deviations', 'url' => \App\Core\Url::to('deviations')],
                ['label' => $dev['deviation_number'], 'url' => \App\Core\Url::to('deviation_view', ['id' => $id])],
                ['label' => 'Edit'],
            ],
            'id' => $id,
            'dev' => $dev,
            'errors' => $errors,
            'd' => $d,
            'products' => $products,
            'batches' => $batches,
            'dispatches' => $dispatches,
            'users' => $users,
            'sites' => $sites,
            'allowedStatuses' => array_unique(array_merge([(string)$dev['status']], $model->allowedNextStatuses((string)$dev['status'], $dev))),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    public function viewAction(): void
    {
        $this->requireAccess('deviations', 'view');
        $id = (int)($_GET['id'] ?? 0);

        $model = new Deviation();
        $dev = $model->findForView($id);
        if (!$dev) {
            Session::flash('flash_error', 'Deviation not found.');
            $this->redirect('deviations');
        }
        $this->requireSiteAccess(!empty($dev['site_id']) ? (int)$dev['site_id'] : null, 'deviations');

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('deviations', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            if ($to === 'closed') {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'deviation',
                    'record_id' => $id,
                    'approval_context' => 'Deviation advance ' . $dev['deviation_number'] . ' → closed',
                    'meaning' => 'I close this deviation. Investigation and impact assessment are adequate for the declared scope.',
                    'notes' => trim((string)($_POST['closure_notes'] ?? $dev['closure_notes'] ?? '')),
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('deviation_view', ['id' => $id]);
                }
            }
            $extra = [];
            if ($to === 'closed') {
                $extra['closure_notes'] = trim((string)($_POST['closure_notes'] ?? ''));
                $extra['closure_date'] = date('Y-m-d');
            }
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'), $extra);
            if ($result['ok']) {
                AuditService::updated(
                    'Deviations',
                    "Advanced Deviation {$dev['deviation_number']} {$result['from']} → {$result['to']}" . ($to === 'closed' ? ' (e-signed)' : ''),
                    $id,
                    'deviation',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                if ($to === 'closed') {
                    WorkflowTaskEmitter::completeOpenForRecord('deviation', $id, 'Deviation ' . $dev['deviation_number'] . ' closed.', (int)Session::get('user_id'));
                }
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('deviation_view', ['id' => $id]);
        }

        if ($this->handleEvidenceAttach('deviation', $id, 'deviation_view', $dev['deviation_number'] ?? '')) {
            return;
        }

        $this->render('deviations/view', array_merge([
            'pageTitle' => $dev['deviation_number'],
            'breadcrumb' => [['label' => 'Deviations', 'url' => \App\Core\Url::to('deviations')], ['label' => $dev['deviation_number']]],
            'id' => $id,
            'dev' => $dev,
            'nextStatuses' => $model->allowedNextStatuses((string)$dev['status'], $dev),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ], $this->evidencePanelData('deviation', $id), $this->workflowTasksPanelData('deviation', $id)));
    }
}
