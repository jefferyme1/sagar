<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Helpers\UploadHelper;
use App\Models\DefectiveStock;
use App\Services\AuditService;
use App\Services\WorkflowTaskEmitter;

class DefectiveStockController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('defective_stock', 'view');
        $model = new DefectiveStock();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('defective_stock', 'defective_stock', 'Defective Stock', 'defective_stock', 'defect_number', 'defective_stock');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled for GDP records. Use Void with a mandatory reason.');
            $this->redirect('defective_stock');
        }
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('defective_stock', 'export');
            $rows = $model->exportRows(['q' => trim($_GET['q'] ?? ''), 'status' => trim($_GET['status'] ?? ''), 'decision' => trim($_GET['decision'] ?? ''), 'product_id' => (int)($_GET['product_id'] ?? 0), 'site_id' => (int)($_GET['site_id'] ?? 0)]);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="defective_stock_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['ID', 'Defect #', 'Product', 'Batch', 'Site', 'Supplier', 'Reported', 'Decision', 'Status', 'Deviation', 'CAPA']);
            foreach ($rows as $r) {
                fputcsv($fh, [$r['id'], $r['defect_number'], $r['product_name'], $r['batch_number'], $r['site_name'] ?? '', $r['supplier_name'], $r['reported_date'], $r['quarantine_decision'], $r['status'], $r['deviation_number'] ?? '', $r['capa_number'] ?? '']);
            }
            fclose($fh);
            exit;
        }
        $q = trim($_GET['q'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $decision = trim($_GET['decision'] ?? '');
        $productId = (int)($_GET['product_id'] ?? 0);
        $siteFilter = (int)($_GET['site_id'] ?? 0);
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;
        $result = $model->paginate(['q' => $q, 'status' => $status, 'decision' => $decision, 'product_id' => $productId, 'site_id' => $siteFilter ?: ''], $page, $perPage);
        $this->render('defective_stock/index', [
            'pageTitle' => 'Defective Stock',
            'breadcrumb' => [['label' => 'Defective Stock']],
            'defects' => $result['rows'],
            'total' => $result['total'],
            'q' => $q,
            'status' => $status,
            'decision' => $decision,
            'productId' => $productId,
            'siteFilter' => $siteFilter,
            'sites' => $model->siteProfiles(),
            'products' => $model->activeProducts(),
            'kpis' => $model->kpis(),
        ]);
    }

    public function addAction(): void
    {
        $this->requireAccess('defective_stock', 'create');
        $model = new DefectiveStock();
        $errors = [];
        $d = [
            'product_id' => (int)($_GET['product_id'] ?? 0),
            'batch_id' => (int)($_GET['batch_id'] ?? 0),
            'reported_date' => date('Y-m-d'),
            'damage_description' => '',
            'photos_file' => '',
            'quarantine_decision' => 'immediate_quarantine',
            'qa_review_by' => '',
            'qa_review_date' => '',
            'qa_decision' => '',
            'disposal_required' => '0',
            'disposal_date' => '',
            'disposal_method' => '',
            'disposal_reference' => '',
            'deviation_id' => '',
            'capa_id' => '',
            'status' => 'quarantined',
            'site_id' => \App\Helpers\Auth::primarySiteId() ?? 0,
        ];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['site_id'] = (int)$d['site_id'];
            $this->handleUpload($d, $errors);
            $this->validate($d, $errors);
            if (!isset(DefectiveStock::CREATE_STATUSES[$d['status'] ?? ''])) {
                $errors['status'] = 'New defects may only start as Open or Quarantined.';
            }
            if (empty($errors)) {
                try {
                    $id = $model->create($d, (int)Session::get('user_id'));
                    $num = Database::connection()->query("SELECT defect_number FROM defective_stock WHERE id={$id}")->fetchColumn();
                    $this->logActivity('CREATE', 'Defective Stock', "Created Defective Stock {$num} (ID {$id})", [
                        'record_id' => $id, 'record_type' => 'defective_stock', 'new_values' => $d, 'retention_flag' => 1, 'severity' => 'warning',
                    ]);
                    Session::flash('flash_success', "Defect {$num} created and batch quarantined.");
                    $this->redirect('defective_stock_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }
        $this->render('defective_stock/add', [
            'pageTitle' => 'New Defective Stock',
            'breadcrumb' => [['label' => 'Defective Stock', 'url' => \App\Core\Url::to('defective_stock')], ['label' => 'New Defect']],
            'errors' => $errors,
            'd' => $d,
            'products' => $model->activeProducts(),
            'batches' => $d['product_id'] ? $model->batchesForProduct((int)$d['product_id']) : $model->allBatches(),
            'users' => $model->users(),
            'capas' => $model->capas(),
            'deviations' => $model->deviations(),
            'trace' => $d['batch_id'] ? $model->batchTrace((int)$d['batch_id']) : [],
            'allowedStatuses' => array_keys(DefectiveStock::CREATE_STATUSES),
            'sites' => $model->siteProfiles(),
        ]);
    }

    public function editAction(): void
    {
        $this->requireAccess('defective_stock', 'edit');
        $id = (int)($_GET['id'] ?? 0);
        $model = new DefectiveStock();
        $defect = $model->find($id);
        if (!$defect) {
            Session::flash('flash_error', 'Defect not found.');
            $this->redirect('defective_stock');
        }
        $this->requireSiteAccess(
            isset($defect['site_id']) && $defect['site_id'] !== null && $defect['site_id'] !== '' ? (int)$defect['site_id'] : null,
            'defective_stock'
        );
        $errors = [];
        $d = $defect;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['product_id', 'batch_id', 'reported_date', 'damage_description', 'quarantine_decision', 'qa_review_by', 'qa_review_date', 'qa_decision', 'disposal_required', 'disposal_date', 'disposal_method', 'disposal_reference', 'deviation_id', 'capa_id', 'status', 'site_id'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['site_id'] = (int)$d['site_id'];
            $d['photos_file'] = $defect['photos_file'];
            $this->handleUpload($d, $errors, $defect);
            $this->validate($d, $errors);
            $rowForGate = array_merge($defect, $d);
            if (!$model->isAllowedStatusChange((string)$defect['status'], (string)$d['status'], $rowForGate)) {
                $errors['status'] = 'Invalid status transition. Use Advance status on the view for forward steps.';
            }
            $gatedStatuses = ['closed', 'disposed', 'released'];
            $needsEsign = in_array($d['status'] ?? '', $gatedStatuses, true) && !in_array($defect['status'] ?? '', $gatedStatuses, true);
            if ($needsEsign && empty($errors)) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'defective_stock',
                    'record_id' => $id,
                    'approval_context' => 'Defective stock ' . ($d['status'] ?? '') . ' ' . $defect['defect_number'],
                    'meaning' => 'I confirm disposition of this defective stock case under e-signature (closed / disposed / released).',
                    'notes' => $d['qa_decision'] ?? '',
                ], true);
                if (!$auth['ok']) {
                    $errors = array_merge($errors, $auth['errors']);
                }
            }
            if (empty($errors)) {
                try {
                    $model->update($id, $d, (int)Session::get('user_id'));
                    $this->logActivity('UPDATE', 'Defective Stock', "Updated Defective Stock {$defect['defect_number']} (ID {$id})" . ($needsEsign ? ' (e-signed)' : ''), [
                        'record_id' => $id, 'record_type' => 'defective_stock', 'old_values' => $defect, 'new_values' => $d, 'retention_flag' => 1,
                    ]);
                    if (($d['status'] ?? '') === 'closed' && ($defect['status'] ?? '') !== 'closed') {
                        WorkflowTaskEmitter::completeOpenForRecord('defective_stock', $id, 'Defective stock ' . $defect['defect_number'] . ' closed.', (int)Session::get('user_id'));
                    }
                    Session::flash('flash_success', "Defect {$defect['defect_number']} updated.");
                    $this->redirect('defective_stock_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }
        $currentStatus = (string)$defect['status'];
        $allowedStatuses = array_unique(array_merge([$currentStatus], $model->allowedNextStatuses($currentStatus, $defect)));
        $this->render('defective_stock/edit', [
            'pageTitle' => 'Edit ' . $defect['defect_number'],
            'breadcrumb' => [
                ['label' => 'Defective Stock', 'url' => \App\Core\Url::to('defective_stock')],
                ['label' => $defect['defect_number'], 'url' => \App\Core\Url::to('defective_stock_view', ['id' => $id])],
                ['label' => 'Edit'],
            ],
            'id' => $id,
            'defect' => $defect,
            'errors' => $errors,
            'd' => $d,
            'products' => $model->activeProducts(),
            'batches' => !empty($d['product_id']) ? $model->batchesForProduct((int)$d['product_id']) : $model->allBatches(),
            'users' => $model->users(),
            'capas' => $model->capas(),
            'deviations' => $model->deviations(),
            'trace' => !empty($d['batch_id']) ? $model->batchTrace((int)$d['batch_id']) : [],
            'allowedStatuses' => $allowedStatuses,
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
            'sites' => $model->siteProfiles(),
        ]);
    }

    public function viewAction(): void
    {
        $this->requireAccess('defective_stock', 'view');
        $id = (int)($_GET['id'] ?? 0);
        $model = new DefectiveStock();
        $defect = $model->findForView($id);
        if (!$defect) {
            Session::flash('flash_error', 'Defect not found.');
            $this->redirect('defective_stock');
        }
        $this->requireSiteAccess(
            isset($defect['site_id']) && $defect['site_id'] !== null && $defect['site_id'] !== '' ? (int)$defect['site_id'] : null,
            'defective_stock'
        );

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('defective_stock', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            $extra = [];
            $gated = ['closed', 'disposed', 'released'];
            if (in_array($to, $gated, true)) {
                $extra['qa_decision'] = trim((string)($_POST['qa_decision'] ?? $defect['qa_decision'] ?? ''));
                $extra['disposal_method'] = trim((string)($_POST['disposal_method'] ?? $defect['disposal_method'] ?? ''));
                $extra['disposal_reference'] = trim((string)($_POST['disposal_reference'] ?? $defect['disposal_reference'] ?? ''));
                $extra['disposal_date'] = trim((string)($_POST['disposal_date'] ?? $defect['disposal_date'] ?? ''));
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'defective_stock',
                    'record_id' => $id,
                    'approval_context' => 'Defective stock advance ' . $defect['defect_number'] . ' → ' . $to,
                    'meaning' => 'I confirm disposition of this defective stock case under e-signature (closed / disposed / released).',
                    'notes' => $extra['qa_decision'] ?: $extra['disposal_method'],
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('defective_stock_view', ['id' => $id]);
                }
            }
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'), $extra);
            if ($result['ok']) {
                AuditService::updated(
                    'Defective Stock',
                    "Advanced Defective Stock {$defect['defect_number']} {$result['from']} → {$result['to']}" . (in_array($to, $gated, true) ? ' (e-signed)' : ''),
                    $id,
                    'defective_stock',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                if ($to === 'closed') {
                    WorkflowTaskEmitter::completeOpenForRecord('defective_stock', $id, 'Defective stock ' . $defect['defect_number'] . ' closed.', (int)Session::get('user_id'));
                }
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('defective_stock_view', ['id' => $id]);
        }

        $trace = !empty($defect['batch_id']) ? $model->batchTrace((int)$defect['batch_id']) : [];
        $this->render('defective_stock/view', [
            'pageTitle' => $defect['defect_number'],
            'breadcrumb' => [['label' => 'Defective Stock', 'url' => \App\Core\Url::to('defective_stock')], ['label' => $defect['defect_number']]],
            'id' => $id,
            'defect' => $defect,
            'trace' => $trace,
            'nextStatuses' => $model->allowedNextStatuses((string)$defect['status'], $defect),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    private function validate(array $d, array &$errors): void
    {
        if (empty($d['batch_id'])) {
            $errors['batch_id'] = 'Batch required.';
        }
        if (empty($d['site_id'])) {
            $errors['site_id'] = 'Site is required.';
        }
        if (empty($d['reported_date'])) {
            $errors['reported_date'] = 'Reported date required.';
        }
        if (empty($d['damage_description'])) {
            $errors['damage_description'] = 'Damage/defect description required.';
        }
        if (!isset(DefectiveStock::DECISIONS[$d['quarantine_decision'] ?? ''])) {
            $errors['quarantine_decision'] = 'Invalid quarantine decision.';
        }
        if (!isset(DefectiveStock::STATUSES[$d['status'] ?? ''])) {
            $errors['status'] = 'Invalid status.';
        }
        if (!empty($d['disposal_required']) && empty($d['disposal_method'])) {
            $errors['disposal_method'] = 'Disposal method required when disposal is required.';
        }
        if (in_array($d['status'] ?? '', ['closed', 'released'], true) && empty($d['qa_decision'])) {
            $errors['qa_decision'] = 'QA decision is required for this status.';
        }
        if (($d['status'] ?? '') === 'disposed' && empty($d['disposal_method'])) {
            $errors['disposal_method'] = 'Disposal method is required when marking disposed.';
        }
    }

    private function handleUpload(array &$d, array &$errors, ?array $old = null): void
    {
        $upload = UploadHelper::store('photos', 'defective_stock', [
            'prefix' => 'DEF',
            'max_bytes' => 20 * 1024 * 1024,
            'allowed_extensions' => ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'],
        ]);
        if (!$upload['path'] && !$upload['error']) {
            return;
        }
        if ($upload['error']) {
            $errors['photos'] = $upload['error'];
            return;
        }
        if ($old && !empty($old['photos_file'])) {
            UploadHelper::deleteIfLocal($old['photos_file']);
        }
        $d['photos_file'] = $upload['path'];
    }
}
