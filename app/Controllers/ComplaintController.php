<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Helpers\Auth;
use App\Models\Complaint;
use App\Services\AuditService;
use App\Services\WorkflowTaskEmitter;

class ComplaintController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('complaints', 'view');
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $pre = (new Complaint())->find((int)$_POST['void_id']);
            if ($pre) {
                $this->requireSiteAccess(!empty($pre['site_id']) ? (int)$pre['site_id'] : null, 'complaints');
            }
            $this->processVoidPost('complaints', 'complaints', 'Complaints', 'complaint', 'complaint_number', 'complaints');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled for GDP records. Use Void with a mandatory reason.');
            $this->redirect('complaints');
        }
        $model = new Complaint();
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('complaints', 'export');
            $rows = $model->exportRows(['q' => trim($_GET['q'] ?? ''), 'source' => trim($_GET['source'] ?? ''), 'status' => trim($_GET['status'] ?? '')]);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="complaints_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['ID', 'Complaint Number', 'Title', 'Source', 'Site', 'Status', 'Priority', 'Received Date']);
            foreach ($rows as $r) {
                fputcsv($fh, [$r['id'], $r['complaint_number'], $r['title'], $r['source'], $r['site_name'] ?? '', $r['status'], $r['priority'], $r['received_date']]);
            }
            fclose($fh);
            exit;
        }
        $q = trim($_GET['q'] ?? '');
        $source = trim($_GET['source'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;
        $result = $model->paginate(['q' => $q, 'source' => $source, 'status' => $status], $page, $perPage);
        $pag = paginate($result['total'], $perPage, $page, '');
        $this->render('complaints/index', [
            'pageTitle' => 'Complaints',
            'breadcrumb' => [['label' => 'Complaints']],
            'complaints' => $result['rows'],
            'total' => $result['total'],
            'pag' => $pag,
            'q' => $q,
            'source' => $source,
            'status' => $status,
            'page' => $page,
            'perPage' => $perPage,
            'kpis' => $model->kpis(),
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
        $this->requireAccess('complaints', 'view');
        $id = (int)($_GET['id'] ?? 0);
        $model = new Complaint();
        $comp = $model->findForView($id);
        if (!$comp) {
            Session::flash('flash_error', 'Complaint not found.');
            $this->redirect('complaints');
        }
        $this->requireSiteAccess(!empty($comp['site_id']) ? (int)$comp['site_id'] : null, 'complaints');
        if ($this->handleEvidenceAttach('complaint', $id, 'complaint_view', $comp['complaint_number'] ?? '')) {
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('complaints', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            if ($to === 'closed') {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'complaint',
                    'record_id' => $id,
                    'approval_context' => 'Complaint advance ' . $comp['complaint_number'] . ' → closed',
                    'meaning' => 'I close this complaint. Investigation and outcome are adequate for the declared scope.',
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('complaint_view', ['id' => $id]);
                }
            }
            $extra = [];
            if ($to === 'closed') {
                $extra['closure_date'] = date('Y-m-d');
            }
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'), $extra);
            if ($result['ok']) {
                AuditService::updated(
                    'Complaints',
                    "Advanced Complaint {$comp['complaint_number']} {$result['from']} → {$result['to']}" . ($to === 'closed' ? ' (e-signed)' : ''),
                    $id,
                    'complaint',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                if ($to === 'closed') {
                    WorkflowTaskEmitter::completeOpenForRecord('complaint', $id, 'Complaint ' . $comp['complaint_number'] . ' closed.', (int)Session::get('user_id'));
                }
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('complaint_view', ['id' => $id]);
        }

        $this->render('complaints/view', array_merge([
            'pageTitle' => $comp['complaint_number'],
            'breadcrumb' => [['label' => 'Complaints', 'url' => \App\Core\Url::to('complaints')], ['label' => $comp['complaint_number']]],
            'id' => $id,
            'comp' => $comp,
            'nextStatuses' => $model->allowedNextStatuses((string)$comp['status'], $comp),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ], $this->evidencePanelData('complaint', $id), $this->workflowTasksPanelData('complaint', $id)));
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('complaints', $id ? 'edit' : 'create');
        $db = Database::connection();
        $model = new Complaint();
        $errors = [];
        $d = $id
            ? ($model->find($id) ?: [])
            : [
                'source' => 'customer', 'customer_id' => '', 'supplier_id' => '', 'product_id' => '', 'batch_id' => '',
                'title' => '', 'description' => '', 'received_date' => date('Y-m-d'), 'investigation' => '',
                'root_cause' => '', 'outcome' => '', 'capa_id' => '', 'status' => 'open', 'priority' => 'medium',
                'assigned_to' => '', 'site_id' => Auth::primarySiteId() ?? '', 'closure_date' => '',
            ];
        if (!$d) {
            Session::flash('flash_error', 'Complaint not found.');
            $this->redirect('complaints');
        }
        if ($id) {
            $this->requireSiteAccess(!empty($d['site_id']) ? (int)$d['site_id'] : null, 'complaints');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach ([
                'source', 'customer_id', 'supplier_id', 'product_id', 'batch_id', 'title', 'description',
                'received_date', 'investigation', 'root_cause', 'outcome', 'capa_id', 'status', 'priority',
                'assigned_to', 'site_id', 'closure_date',
            ] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if (($d['source'] ?? '') === 'customer') {
                $d['supplier_id'] = '';
                if (!(int)$d['customer_id']) {
                    $errors['customer_id'] = 'Customer required for customer-source complaints.';
                }
            } elseif (($d['source'] ?? '') === 'supplier') {
                $d['customer_id'] = '';
                if (!(int)$d['supplier_id']) {
                    $errors['supplier_id'] = 'Supplier required for supplier-source complaints.';
                }
            }
            if (empty($d['title'])) {
                $errors['title'] = 'Title required.';
            }
            if (empty($d['description'])) {
                $errors['description'] = 'Description required.';
            }
            if (empty($d['received_date'])) {
                $errors['received_date'] = 'Received date required.';
            }
            if (!empty($d['site_id']) && !Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to the selected site.';
            }
            if ((int)$d['batch_id'] && (int)$d['product_id']) {
                $chk = $db->prepare('SELECT product_id FROM stock_batches WHERE id=?');
                $chk->execute([(int)$d['batch_id']]);
                $bp = $chk->fetchColumn();
                if ($bp && (int)$bp !== (int)$d['product_id']) {
                    $errors['batch_id'] = 'Selected batch does not belong to the selected product.';
                }
            }

            $priorStatus = $id ? (string)(($model->find($id)['status'] ?? '')) : '';
            if ($id) {
                $rowForGate = array_merge($model->find($id) ?: [], $d);
                if (!$model->isAllowedStatusChange($priorStatus, (string)$d['status'], $rowForGate)) {
                    $errors['status'] = 'Invalid status transition. Use Advance status on the view for forward steps.';
                }
            } else {
                if (!isset(Complaint::CREATE_STATUSES[$d['status'] ?? ''])) {
                    $errors['status'] = 'New complaints may only start as Open or Under Investigation.';
                }
            }

            $closing = (($d['status'] ?? '') === 'closed') && $priorStatus !== 'closed';
            if ($closing && empty($errors)) {
                if (trim((string)($d['investigation'] ?? '')) === '') {
                    $errors['investigation'] = 'Investigation required before closing.';
                }
                if (trim((string)($d['root_cause'] ?? '')) === '' || trim((string)($d['outcome'] ?? '')) === '') {
                    $errors['outcome'] = 'Root cause and outcome required before closing.';
                }
            }
            if ($closing && empty($errors)) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'complaint',
                    'record_id' => $id ?: 0,
                    'approval_context' => 'Complaint closure' . ($id ? (' #' . $id) : ' (create)'),
                    'meaning' => 'I close this complaint. Investigation and outcome are adequate for the declared scope.',
                ], true);
                if (!$auth['ok']) {
                    $errors = array_merge($errors, $auth['errors']);
                }
            }

            if (empty($errors)) {
                try {
                    if ($id) {
                        $old = $model->find($id);
                        $model->update($id, $d);
                        $this->logActivity('UPDATE', 'Complaints', "Updated Complaint {$old['complaint_number']} (ID {$id})" . ($closing ? ' (e-signed close)' : ''), [
                            'record_id' => $id, 'record_type' => 'complaint', 'old_values' => $old, 'new_values' => $d, 'retention_flag' => 1,
                        ]);
                        if (in_array($d['status'] ?? '', ['closed', 'void'], true)) {
                            WorkflowTaskEmitter::completeOpenForRecord('complaint', $id, 'Complaint ' . $old['complaint_number'] . ' marked ' . $d['status'] . '.', (int)Session::get('user_id'));
                        } else {
                            WorkflowTaskEmitter::ensureOpen('complaint', $id, [
                                'ref' => $old['complaint_number'],
                                'title' => "Follow up: Complaint {$old['complaint_number']} — {$d['title']}",
                                'description' => $d['description'] ?: null,
                                'priority' => WorkflowTaskEmitter::mapSeverityToPriority($d['priority'] ?? null),
                                'assigned_to' => $d['assigned_to'] ?? null,
                                'site_id' => $d['site_id'] ?? null,
                            ], (int)Session::get('user_id'));
                        }
                        Session::flash('flash_success', "Complaint {$old['complaint_number']} updated.");
                    } else {
                        $id = $model->create($d, (int)Session::get('user_id'));
                        $num = $db->query("SELECT complaint_number FROM complaints WHERE id={$id}")->fetchColumn();
                        $this->logActivity('CREATE', 'Complaints', "Created Complaint {$num} (ID {$id}): {$d['title']}", [
                            'record_id' => $id, 'record_type' => 'complaint', 'new_values' => $d, 'retention_flag' => 1,
                        ]);
                        WorkflowTaskEmitter::ensureOpen('complaint', $id, [
                            'ref' => $num,
                            'title' => "Follow up: Complaint {$num} — {$d['title']}",
                            'description' => $d['description'] ?: null,
                            'priority' => WorkflowTaskEmitter::mapSeverityToPriority($d['priority'] ?? null),
                            'assigned_to' => $d['assigned_to'] ?? null,
                            'due_date' => date('Y-m-d', strtotime('+14 days')),
                            'site_id' => $d['site_id'] ?? null,
                        ], (int)Session::get('user_id'));
                        Session::flash('flash_success', "Complaint {$num} created.");
                    }
                    $this->redirect('complaint_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }

        $productId = (int)($d['product_id'] ?? 0);
        if ($productId) {
            $bst = $db->prepare('SELECT id, batch_number, product_id FROM stock_batches WHERE product_id=? ORDER BY expiry_date ASC LIMIT 200');
            $bst->execute([$productId]);
            $batches = $bst->fetchAll();
        } else {
            $batches = $db->query('SELECT id, batch_number, product_id FROM stock_batches ORDER BY expiry_date ASC LIMIT 100')->fetchAll();
        }

        $currentRow = $id ? ($model->find($id) ?: $d) : $d;
        $currentStatus = (string)($currentRow['status'] ?? 'open');
        $allowedStatuses = $id
            ? array_unique(array_merge([$currentStatus], $model->allowedNextStatuses($currentStatus, $currentRow)))
            : array_keys(Complaint::CREATE_STATUSES);

        $this->render($id ? 'complaints/edit' : 'complaints/add', [
            'pageTitle' => $id ? ('Edit ' . ($d['complaint_number'] ?? '')) : 'New Complaint',
            'breadcrumb' => $id
                ? [['label' => 'Complaints', 'url' => \App\Core\Url::to('complaints')], ['label' => $d['complaint_number'] ?? '', 'url' => \App\Core\Url::to('complaint_view', ['id' => $id])], ['label' => 'Edit']]
                : [['label' => 'Complaints', 'url' => \App\Core\Url::to('complaints')], ['label' => 'New Complaint']],
            'errors' => $errors,
            'd' => $d,
            'id' => $id,
            'comp' => $d,
            'customers' => $db->query("SELECT id, customer_name FROM customers WHERE account_status='active' ORDER BY customer_name")->fetchAll(),
            'suppliers' => $db->query("SELECT id, company_name FROM suppliers WHERE status='active' ORDER BY company_name")->fetchAll(),
            'products' => $db->query("SELECT id, name, sku FROM products WHERE status='active' ORDER BY name")->fetchAll(),
            'batches' => $batches,
            'users' => $db->query('SELECT id, name FROM users ORDER BY name')->fetchAll(),
            'sites' => $model->sites(),
            'capas' => $db->query("SELECT id, capa_number, title FROM capas WHERE status NOT IN ('void','closed') ORDER BY id DESC LIMIT 100")->fetchAll(),
            'allowedStatuses' => $allowedStatuses,
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }
}
