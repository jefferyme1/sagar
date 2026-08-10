<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Helpers\UploadHelper;
use App\Models\FalsifiedMedicine;
use App\Services\AuditService;
use App\Services\WorkflowTaskEmitter;

class FalsifiedMedicineController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('falsified_medicines', 'view');
        $model = new FalsifiedMedicine();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('falsified_medicines', 'falsified_medicines', 'Falsified Medicines', 'falsified_medicine', 'case_number', 'falsified_medicines');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled for GDP records. Use Void with a mandatory reason.');
            $this->redirect('falsified_medicines');
        }
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('falsified_medicines', 'export');
            $rows = $model->exportRows(['q' => trim($_GET['q'] ?? ''), 'status' => trim($_GET['status'] ?? ''), 'decision' => trim($_GET['decision'] ?? ''), 'product_id' => (int)($_GET['product_id'] ?? 0), 'site_id' => (int)($_GET['site_id'] ?? 0)]);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="falsified_medicines_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['ID', 'Case', 'Product', 'Batch', 'Site', 'Supplier', 'Decision', 'Status', 'MHRA Required', 'MHRA Ref', 'CAPA']);
            foreach ($rows as $r) {
                fputcsv($fh, [$r['id'], $r['case_number'], $r['product_name'], $r['batch_number'], $r['site_name'] ?? '', $r['supplier_name'], $r['quarantine_decision'], $r['status'], $r['mhra_notification_required'] ? 'Yes' : 'No', $r['mhra_notification_reference'], $r['capa_number'] ?? '']);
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
        $this->render('falsified_medicines/index', [
            'pageTitle' => 'Falsified Medicines',
            'breadcrumb' => [['label' => 'Falsified Medicines']],
            'cases' => $result['rows'],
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
        $this->requireAccess('falsified_medicines', 'create');
        $model = new FalsifiedMedicine();
        $errors = [];
        $d = [
            'product_id' => (int)($_GET['product_id'] ?? 0),
            'batch_id' => (int)($_GET['batch_id'] ?? 0),
            'suspicion_reason' => '',
            'evidence_file' => '',
            'photos_file' => '',
            'quarantine_decision' => 'immediate_quarantine',
            'rp_review_by' => '',
            'rp_review_date' => '',
            'rp_decision' => '',
            'mhra_notification_required' => '0',
            'mhra_notification_reference' => '',
            'mhra_notification_date' => '',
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
            $this->handleUploads($d, $errors);
            $this->validate($d, $errors);
            if (!isset(FalsifiedMedicine::CREATE_STATUSES[$d['status'] ?? ''])) {
                $errors['status'] = 'New cases may only start as Open or Quarantined.';
            }
            if (empty($errors)) {
                try {
                    $id = $model->create($d, (int)Session::get('user_id'));
                    $num = Database::connection()->query("SELECT case_number FROM falsified_medicines WHERE id={$id}")->fetchColumn();
                    $this->logActivity('CREATE', 'Falsified Medicines', "Created Falsified Medicine Case {$num} (ID {$id})", [
                        'record_id' => $id, 'record_type' => 'falsified_medicine', 'new_values' => $d, 'retention_flag' => 1, 'severity' => 'critical',
                    ]);
                    Session::flash('flash_success', "Case {$num} created and batch quarantined.");
                    $this->redirect('falsified_medicine_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }
        $this->render('falsified_medicines/add', [
            'pageTitle' => 'New Falsified Medicine Case',
            'breadcrumb' => [['label' => 'Falsified Medicines', 'url' => \App\Core\Url::to('falsified_medicines')], ['label' => 'New Case']],
            'errors' => $errors,
            'd' => $d,
            'products' => $model->activeProducts(),
            'batches' => $d['product_id'] ? $model->batchesForProduct((int)$d['product_id']) : $model->allBatches(),
            'users' => $model->users(),
            'capas' => $model->capas(),
            'trace' => $d['batch_id'] ? $model->batchTrace((int)$d['batch_id']) : [],
            'allowedStatuses' => array_keys(FalsifiedMedicine::CREATE_STATUSES),
            'sites' => $model->siteProfiles(),
        ]);
    }

    public function editAction(): void
    {
        $this->requireAccess('falsified_medicines', 'edit');
        $id = (int)($_GET['id'] ?? 0);
        $model = new FalsifiedMedicine();
        $case = $model->find($id);
        if (!$case) {
            Session::flash('flash_error', 'Case not found.');
            $this->redirect('falsified_medicines');
        }
        $this->requireSiteAccess(
            isset($case['site_id']) && $case['site_id'] !== null && $case['site_id'] !== '' ? (int)$case['site_id'] : null,
            'falsified_medicines'
        );
        $errors = [];
        $d = $case;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['product_id', 'batch_id', 'suspicion_reason', 'quarantine_decision', 'rp_review_by', 'rp_review_date', 'rp_decision', 'mhra_notification_required', 'mhra_notification_reference', 'mhra_notification_date', 'capa_id', 'status', 'site_id'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['site_id'] = (int)$d['site_id'];
            $d['evidence_file'] = $case['evidence_file'];
            $d['photos_file'] = $case['photos_file'];
            $this->handleUploads($d, $errors, $case);
            $this->validate($d, $errors);
            $rowForGate = array_merge($case, $d);
            if (!$model->isAllowedStatusChange((string)$case['status'], (string)$d['status'], $rowForGate)) {
                $errors['status'] = 'Invalid status transition. Use Advance status on the view for forward steps.';
            }
            $closing = (($d['status'] ?? '') === 'closed' && ($case['status'] ?? '') !== 'closed');
            if ($closing && empty($errors)) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'falsified_medicine',
                    'record_id' => $id,
                    'approval_context' => 'Falsified medicine closure ' . $case['case_number'],
                    'meaning' => 'I close this falsified medicine case. RP decision and MHRA notification status are adequate.',
                    'notes' => $d['rp_decision'] ?? '',
                ], true);
                if (!$auth['ok']) {
                    $errors = array_merge($errors, $auth['errors']);
                }
            }
            if (empty($errors)) {
                try {
                    $model->update($id, $d, (int)Session::get('user_id'));
                    $this->logActivity('UPDATE', 'Falsified Medicines', "Updated Falsified Medicine Case {$case['case_number']} (ID {$id})" . ($closing ? ' (e-signed close)' : ''), [
                        'record_id' => $id, 'record_type' => 'falsified_medicine', 'old_values' => $case, 'new_values' => $d, 'retention_flag' => 1,
                    ]);
                    if ($closing) {
                        WorkflowTaskEmitter::completeOpenForRecord('falsified_medicine', $id, 'Falsified medicine ' . $case['case_number'] . ' closed.', (int)Session::get('user_id'));
                    }
                    Session::flash('flash_success', "Case {$case['case_number']} updated.");
                    $this->redirect('falsified_medicine_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }
        $currentStatus = (string)$case['status'];
        $allowedStatuses = array_unique(array_merge([$currentStatus], $model->allowedNextStatuses($currentStatus, $case)));
        $this->render('falsified_medicines/edit', [
            'pageTitle' => 'Edit ' . $case['case_number'],
            'breadcrumb' => [
                ['label' => 'Falsified Medicines', 'url' => \App\Core\Url::to('falsified_medicines')],
                ['label' => $case['case_number'], 'url' => \App\Core\Url::to('falsified_medicine_view', ['id' => $id])],
                ['label' => 'Edit'],
            ],
            'id' => $id,
            'case' => $case,
            'errors' => $errors,
            'd' => $d,
            'products' => $model->activeProducts(),
            'batches' => !empty($d['product_id']) ? $model->batchesForProduct((int)$d['product_id']) : $model->allBatches(),
            'users' => $model->users(),
            'capas' => $model->capas(),
            'trace' => !empty($d['batch_id']) ? $model->batchTrace((int)$d['batch_id']) : [],
            'allowedStatuses' => $allowedStatuses,
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
            'sites' => $model->siteProfiles(),
        ]);
    }

    public function viewAction(): void
    {
        $this->requireAccess('falsified_medicines', 'view');
        $id = (int)($_GET['id'] ?? 0);
        $model = new FalsifiedMedicine();
        $case = $model->findForView($id);
        if (!$case) {
            Session::flash('flash_error', 'Case not found.');
            $this->redirect('falsified_medicines');
        }
        $this->requireSiteAccess(
            isset($case['site_id']) && $case['site_id'] !== null && $case['site_id'] !== '' ? (int)$case['site_id'] : null,
            'falsified_medicines'
        );

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('falsified_medicines', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            $extra = [];
            if ($to === 'closed') {
                $extra['rp_decision'] = trim((string)($_POST['rp_decision'] ?? $case['rp_decision'] ?? ''));
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'falsified_medicine',
                    'record_id' => $id,
                    'approval_context' => 'Falsified medicine advance ' . $case['case_number'] . ' → closed',
                    'meaning' => 'I close this falsified medicine case. RP decision and MHRA notification status are adequate.',
                    'notes' => $extra['rp_decision'],
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('falsified_medicine_view', ['id' => $id]);
                }
            }
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'), $extra);
            if ($result['ok']) {
                AuditService::updated(
                    'Falsified Medicines',
                    "Advanced Falsified Medicine {$case['case_number']} {$result['from']} → {$result['to']}" . ($to === 'closed' ? ' (e-signed)' : ''),
                    $id,
                    'falsified_medicine',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                if ($to === 'closed') {
                    WorkflowTaskEmitter::completeOpenForRecord('falsified_medicine', $id, 'Falsified medicine ' . $case['case_number'] . ' closed.', (int)Session::get('user_id'));
                }
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('falsified_medicine_view', ['id' => $id]);
        }

        $trace = !empty($case['batch_id']) ? $model->batchTrace((int)$case['batch_id']) : [];
        $this->render('falsified_medicines/view', [
            'pageTitle' => $case['case_number'],
            'breadcrumb' => [['label' => 'Falsified Medicines', 'url' => \App\Core\Url::to('falsified_medicines')], ['label' => $case['case_number']]],
            'id' => $id,
            'case' => $case,
            'trace' => $trace,
            'nextStatuses' => $model->allowedNextStatuses((string)$case['status'], $case),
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
        if (empty($d['suspicion_reason'])) {
            $errors['suspicion_reason'] = 'Suspicion reason required.';
        }
        if (!isset(FalsifiedMedicine::DECISIONS[$d['quarantine_decision'] ?? ''])) {
            $errors['quarantine_decision'] = 'Invalid quarantine decision.';
        }
        if (!isset(FalsifiedMedicine::STATUSES[$d['status'] ?? ''])) {
            $errors['status'] = 'Invalid status.';
        }
        if (!empty($d['mhra_notification_required']) && empty($d['mhra_notification_reference'])) {
            $errors['mhra_notification_reference'] = 'MHRA reference required when notification is required.';
        }
        if (($d['status'] ?? '') === 'closed' && empty($d['rp_decision'])) {
            $errors['rp_decision'] = 'RP decision is required when closing.';
        }
    }

    private function handleUploads(array &$d, array &$errors, ?array $old = null): void
    {
        foreach (['evidence_file' => 'evidence', 'photos_file' => 'photos'] as $field => $input) {
            $upload = UploadHelper::store($input, 'falsified_medicines', [
                'prefix' => 'FM_' . strtoupper($input),
                'max_bytes' => 20 * 1024 * 1024,
                'allowed_extensions' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'],
            ]);
            if (!$upload['path'] && !$upload['error']) {
                continue;
            }
            if ($upload['error']) {
                $errors[$input] = $upload['error'];
                continue;
            }
            if ($old && !empty($old[$field])) {
                UploadHelper::deleteIfLocal($old[$field]);
            }
            $d[$field] = $upload['path'];
        }
    }
}
