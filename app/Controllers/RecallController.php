<?php
namespace App\Controllers;

use App\Core\Database;
use App\Core\Controller;
use App\Core\Session;
use App\Helpers\Auth;
use App\Models\Recall;
use App\Services\AuditService;
use App\Services\WorkflowTaskEmitter;

class RecallController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('recalls', 'view');
        $db = Database::connection();
        $model = new Recall();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $pre = (new Recall())->find((int)$_POST['void_id']);
            if ($pre) {
                $this->requireSiteAccess(!empty($pre['site_id']) ? (int)$pre['site_id'] : null, 'recalls');
            }
            $this->processVoidPost('recalls', 'recalls', 'Recalls', 'recall', 'recall_number', 'recalls');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled for GDP records. Use Void with a mandatory reason.');
            $this->redirect('recalls');
        }

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('recalls', 'export');
            $rows = $model->exportRows([
                'q' => trim($_GET['q'] ?? ''),
                'status' => trim($_GET['status'] ?? ''),
                'class' => trim($_GET['class'] ?? ''),
                'product_id' => (int)($_GET['product_id'] ?? 0),
            ]);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="recalls_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['ID', 'Recall Number', 'Reference', 'Product', 'Batch', 'Expiry', 'Class', 'Source', 'Date Received', 'Status', 'Site', 'Qty In Stock', 'Qty Purchased', 'Returned', 'Remaining', 'CAPA']);
            foreach ($rows as $r) {
                fputcsv($fh, [$r['id'], $r['recall_number'], $r['recall_reference'], $r['product_name'], $r['batch_number'], $r['expiry_date'], $r['recall_class'], $r['source_of_recall'], $r['date_received'], $r['status'], $r['site_name'] ?? '', $r['quantity_in_stock'], $r['quantity_purchased'], $r['returned_quantity'], $r['remaining_quantity'], $r['capa_number'] ?? '']);
            }
            fclose($fh);
            exit;
        }

        $q = trim($_GET['q'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $class = trim($_GET['class'] ?? '');
        $productId = (int)($_GET['product_id'] ?? 0);
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;
        $result = $model->paginate(['q' => $q, 'status' => $status, 'class' => $class, 'product_id' => $productId], $page, $perPage);

        $this->render('recalls/index', [
            'pageTitle' => 'Recalls',
            'breadcrumb' => [['label' => 'Recalls']],
            'recalls' => $result['rows'],
            'total' => $result['total'],
            'q' => $q,
            'status' => $status,
            'class' => $class,
            'productId' => $productId,
            'products' => $model->activeProducts(),
            'kpis' => $model->kpis(),
        ]);
    }

    public function addAction(): void
    {
        $this->requireAccess('recalls', 'create');
        $model = new Recall();
        $errors = [];
        $d = [
            'recall_reference' => '',
            'product_id' => (int)($_GET['product_id'] ?? 0),
            'batch_id' => (int)($_GET['batch_id'] ?? 0),
            'finder_run_id' => (int)($_GET['finder_run_id'] ?? 0),
            'recall_class' => 'class_2',
            'source_of_recall' => '',
            'date_received' => date('Y-m-d'),
            'status' => 'open',
            'returned_quantity' => '0',
            'remaining_quantity' => '',
            'final_closure' => '',
            'capa_id' => '',
            'assigned_to' => (int)Session::get('user_id'),
            'site_id' => Auth::primarySiteId() ?? '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) { $d[$k] = trim($_POST[$k] ?? ''); }
            if (!empty($d['site_id']) && !Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to the selected site.';
            }
            $this->validate($d, $errors);
            if (!isset(Recall::CREATE_STATUSES[$d['status'] ?? ''])) {
                $errors['status'] = 'New recalls may only start as Open or Tracing.';
            }
            if (empty($errors)) {
                try {
                    $id = $model->create($d, (int)Session::get('user_id'));
                    $num = Database::connection()->query("SELECT recall_number FROM recalls WHERE id={$id}")->fetchColumn();
                    $this->logActivity('CREATE', 'Recalls', "Created Recall {$num} (ID {$id})", [
                        'record_id' => $id, 'record_type' => 'recall', 'new_values' => $d, 'retention_flag' => 1,
                    ]);
                    $prio = match (strtoupper((string)($d['recall_class'] ?? ''))) {
                        'I', 'CLASS I', '1' => 'critical',
                        'II', 'CLASS II', '2' => 'high',
                        default => 'high',
                    };
                    WorkflowTaskEmitter::ensureOpen('recall', $id, [
                        'ref' => $num,
                        'title' => "Execute recall: {$num}",
                        'description' => 'Auto follow-up for recall case ' . $num . ' (class ' . ($d['recall_class'] ?? '?') . ').',
                        'priority' => $prio,
                        'assigned_to' => $d['assigned_to'] ?? null,
                        'due_date' => date('Y-m-d', strtotime('+3 days')),
                        'site_id' => $d['site_id'] ?? null,
                    ], (int)Session::get('user_id'));
                    Session::flash('flash_success', "Recall {$num} created and batch marked recalled.");
                    $this->redirect('recall_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }

        $openForBatch = $d['batch_id'] ? $model->openRecallForBatch((int)$d['batch_id']) : null;
        $finderRun = null;
        if ($d['finder_run_id']) {
            $finderRun = (new \App\Models\RecallFinder())->findRun((int)$d['finder_run_id']);
        }

        $this->render('recalls/add', [
            'pageTitle' => 'New Recall',
            'breadcrumb' => [['label' => 'Recalls', 'url' => \App\Core\Url::to('recalls')], ['label' => 'New Recall']],
            'errors' => $errors,
            'd' => $d,
            'products' => $model->activeProducts(),
            'batches' => $d['product_id'] ? $model->batchesForProduct((int)$d['product_id']) : $model->allBatches(),
            'users' => $model->users(),
            'sites' => $model->sites(),
            'capas' => $model->capas(),
            'trace' => $d['batch_id'] ? $model->batchTrace((int)$d['batch_id']) : [],
            'openForBatch' => $openForBatch,
            'finderRun' => $finderRun,
            'allowedStatuses' => array_keys(Recall::CREATE_STATUSES),
        ]);
    }

    public function editAction(): void
    {
        $this->requireAccess('recalls', 'edit');
        $id = (int)($_GET['id'] ?? 0);
        $model = new Recall();
        $recall = $model->find($id);
        if (!$recall) {
            Session::flash('flash_error', 'Recall not found.');
            $this->redirect('recalls');
        }
        $this->requireSiteAccess(!empty($recall['site_id']) ? (int)$recall['site_id'] : null, 'recalls');
        $errors = [];
        $d = $recall;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['recall_reference','product_id','batch_id','recall_class','source_of_recall','date_received','status','quantity_in_stock','quantity_purchased','returned_quantity','remaining_quantity','final_closure','capa_id','assigned_to','site_id'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if (!empty($d['site_id']) && !Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to the selected site.';
            }
            $this->validate($d, $errors, true);
            $rowForGate = array_merge($recall, $d);
            if (!$model->isAllowedStatusChange((string)$recall['status'], (string)$d['status'], $rowForGate)) {
                $errors['status'] = 'Invalid status transition. Use Advance status on the view for forward steps.';
            }
            $closing = (($d['status'] ?? '') === 'closed' && ($recall['status'] ?? '') !== 'closed');
            if ($closing && empty($errors)) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'recall',
                    'record_id' => $id,
                    'approval_context' => 'Recall closure ' . $recall['recall_number'],
                    'meaning' => 'I close this recall. Final closure notes and customer contact outcomes are adequate.',
                    'notes' => $d['final_closure'] ?? '',
                ], true);
                if (!$auth['ok']) {
                    $errors = array_merge($errors, $auth['errors']);
                }
            }
            if (empty($errors)) {
                try {
                    $model->update($id, $d, (int)Session::get('user_id'));
                    $this->logActivity('UPDATE', 'Recalls', "Updated Recall {$recall['recall_number']} (ID {$id})" . ($closing ? ' (e-signed close)' : ''), [
                        'record_id' => $id, 'record_type' => 'recall', 'old_values' => $recall, 'new_values' => $d, 'retention_flag' => 1,
                    ]);
                    if ($closing) {
                        WorkflowTaskEmitter::completeOpenForRecord('recall', $id, 'Recall ' . $recall['recall_number'] . ' closed.', (int)Session::get('user_id'));
                    }
                    Session::flash('flash_success', "Recall {$recall['recall_number']} updated.");
                    $this->redirect('recall_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }

        $currentStatus = (string)$recall['status'];
        $allowedStatuses = array_unique(array_merge([$currentStatus], $model->allowedNextStatuses($currentStatus, $recall)));

        $this->render('recalls/edit', [
            'pageTitle' => 'Edit ' . $recall['recall_number'],
            'breadcrumb' => [['label' => 'Recalls', 'url' => \App\Core\Url::to('recalls')], ['label' => $recall['recall_number'], 'url' => \App\Core\Url::to('recall_view', ['id' => $id])], ['label' => 'Edit']],
            'id' => $id,
            'recall' => $recall,
            'errors' => $errors,
            'd' => $d,
            'products' => $model->activeProducts(),
            'batches' => !empty($d['product_id']) ? $model->batchesForProduct((int)$d['product_id']) : $model->allBatches(),
            'users' => $model->users(),
            'sites' => $model->sites(),
            'capas' => $model->capas(),
            'trace' => !empty($d['batch_id']) ? $model->batchTrace((int)$d['batch_id']) : [],
            'allowedStatuses' => $allowedStatuses,
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    public function viewAction(): void
    {
        $this->requireAccess('recalls', 'view');
        $id = (int)($_GET['id'] ?? 0);
        $model = new Recall();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('recalls', 'edit');
            $pre = $model->find($id);
            if ($pre) {
                $this->requireSiteAccess(!empty($pre['site_id']) ? (int)$pre['site_id'] : null, 'recalls');
            }
            $contactId = (int)$_POST['contact_id'];
            $d = [
                'contact_status' => trim($_POST['contact_status'] ?? 'pending'),
                'contacted_at' => trim($_POST['contacted_at'] ?? ''),
                'returned_quantity' => trim($_POST['returned_quantity'] ?? '0'),
                'remaining_quantity' => trim($_POST['remaining_quantity'] ?? '0'),
                'notes' => trim($_POST['notes'] ?? ''),
            ];
            if (!isset(Recall::CONTACT_STATUSES[$d['contact_status']])) {
                Session::flash('flash_error', 'Invalid contact status.');
            } else {
                $model->updateContact($contactId, $d);
                $this->logActivity('UPDATE', 'Recalls', "Updated recall customer contact {$contactId}", [
                    'record_id' => $id, 'record_type' => 'recall', 'new_values' => $d, 'retention_flag' => 1,
                ]);
                Session::flash('flash_success', 'Customer contact line updated.');
            }
            $this->redirect('recall_view', ['id' => $id]);
        }

        $recall = $model->findForView($id);
        if (!$recall) {
            Session::flash('flash_error', 'Recall not found.');
            $this->redirect('recalls');
        }
        $this->requireSiteAccess(!empty($recall['site_id']) ? (int)$recall['site_id'] : null, 'recalls');

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('recalls', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            $extra = [];
            if ($to === 'closed') {
                $extra['final_closure'] = trim((string)($_POST['final_closure'] ?? $recall['final_closure'] ?? ''));
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'recall',
                    'record_id' => $id,
                    'approval_context' => 'Recall advance ' . $recall['recall_number'] . ' → closed',
                    'meaning' => 'I close this recall. Final closure notes and customer contact outcomes are adequate.',
                    'notes' => $extra['final_closure'],
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('recall_view', ['id' => $id]);
                }
            }
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'), $extra);
            if ($result['ok']) {
                AuditService::updated(
                    'Recalls',
                    "Advanced Recall {$recall['recall_number']} {$result['from']} → {$result['to']}" . ($to === 'closed' ? ' (e-signed)' : ''),
                    $id,
                    'recall',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                if ($to === 'closed') {
                    WorkflowTaskEmitter::completeOpenForRecord('recall', $id, 'Recall ' . $recall['recall_number'] . ' closed.', (int)Session::get('user_id'));
                }
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('recall_view', ['id' => $id]);
        }

        if ($this->handleEvidenceAttach('recall', $id, 'recall_view', $recall['recall_number'] ?? '')) {
            return;
        }

        $contacts = $model->contacts($id);
        $trace = !empty($recall['batch_id']) ? $model->batchTrace((int)$recall['batch_id']) : [];

        $this->render('recalls/view', array_merge([
            'pageTitle' => $recall['recall_number'],
            'breadcrumb' => [['label' => 'Recalls', 'url' => \App\Core\Url::to('recalls')], ['label' => $recall['recall_number']]],
            'id' => $id,
            'recall' => $recall,
            'contacts' => $contacts,
            'trace' => $trace,
            'nextStatuses' => $model->allowedNextStatuses((string)$recall['status'], $recall),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ], $this->evidencePanelData('recall', $id), $this->workflowTasksPanelData('recall', $id)));
    }

    private function validate(array $d, array &$errors, bool $edit = false): void
    {
        if (empty($d['batch_id'])) { $errors['batch_id'] = 'Batch required.'; }
        if (empty($d['source_of_recall'])) { $errors['source_of_recall'] = 'Source of recall / reason required.'; }
        if (empty($d['date_received'])) { $errors['date_received'] = 'Date received required.'; }
        if (!isset(Recall::CLASSES[$d['recall_class'] ?? ''])) { $errors['recall_class'] = 'Invalid recall class.'; }
        if (!isset(Recall::STATUSES[$d['status'] ?? ''])) { $errors['status'] = 'Invalid status.'; }
        if (($d['status'] ?? '') === 'closed' && empty($d['final_closure'])) { $errors['final_closure'] = 'Final closure notes are required when closing a recall.'; }
    }
}
