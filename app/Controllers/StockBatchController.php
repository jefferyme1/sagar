<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Models\StockBatch;
use App\Services\AuditService;

/**
 * Batch / Stock -- GDP batch and stock traceability register.
 * Section 5 (Products & Stock) of the AARJAY GDP Compliance Portal.
 */
class StockBatchController extends Controller
{
    private const STATUSES = StockBatch::STATUSES;

    public function indexAction(): void
    {
        $this->requireAccess('stock_batches', 'view');
        $db = Database::connection();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('stock_batches', 'stock_batches', 'Batch/Stock', 'stock_batch', 'batch_number', 'stock_batches');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled for GDP batch records. Use Void with a mandatory reason.');
            $this->redirect('stock_batches');
        }

        $q            = trim($_GET['q'] ?? '');
        $productId    = (int)($_GET['product_id'] ?? 0);
        $supplierId   = (int)($_GET['supplier_id'] ?? 0);
        $status       = trim($_GET['status'] ?? '');
        $siteId       = (int)($_GET['site_id'] ?? 0);
        $site         = trim($_GET['site'] ?? ''); // legacy query param
        $expiringDays = (int)($_GET['expiring_days'] ?? 0);
        $page         = max(1, (int)($_GET['page'] ?? 1));
        $perPage      = 20;

        $model  = new StockBatch();
        $result = $model->paginate([
            'q'             => $q,
            'product_id'    => $productId,
            'supplier_id'   => $supplierId,
            'status'        => $status,
            'site_id'       => $siteId,
            'site'          => $siteId ? '' : $site,
            'expiring_days' => $expiringDays,
        ], $page, $perPage);

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->exportCsv($model, [
                'q' => $q, 'product_id' => $productId, 'supplier_id' => $supplierId,
                'status' => $status, 'site_id' => $siteId, 'site' => $siteId ? '' : $site, 'expiring_days' => $expiringDays,
            ]);
            return;
        }

        $pag = paginate($result['total'], $perPage, $page, '');

        $this->render('stock_batches/index', [
            'pageTitle'    => 'Batch / Stock',
            'breadcrumb'   => [['label' => 'Batch / Stock']],
            'batches'      => $result['rows'],
            'total'        => $result['total'],
            'pag'          => $pag,
            'products'     => $model->activeProducts(),
            'suppliers'    => $model->activeSuppliers(),
            'sites'        => $model->siteProfiles(),
            'statuses'     => self::STATUSES,
            'kpis'         => $model->kpis(),
            'q'            => $q,
            'productId'    => $productId,
            'supplierId'   => $supplierId,
            'status'       => $status,
            'siteId'       => $siteId,
            'expiringDays' => $expiringDays,
            'page'         => $page,
            'perPage'      => $perPage,
        ]);
    }

    private function exportCsv(StockBatch $model, array $filters): void
    {
        $this->requireAccess('stock_batches', 'export');
        $rows = $model->exportRows($filters);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="stock_batches_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Batch Number', 'Product', 'SKU', 'Supplier', 'Expiry Date', 'Site', 'Storage Location', 'Qty Received', 'Qty Available', 'Status', 'Sold To', 'Sale Date']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['batch_number'], $r['product_name'], $r['sku'], $r['supplier_name'], $r['expiry_date'],
                ($r['site_name'] ?? $r['site_profile_name'] ?? ''), $r['storage_location'], $r['quantity_received'], $r['quantity_available'],
                self::STATUSES[$r['status']] ?? $r['status'], $r['sold_to_customer'], $r['sale_date'],
            ]);
        }
        fclose($out);
        exit;
    }

    public function addAction(): void
    {
        $this->requireAccess('stock_batches', 'create');
        $model = new StockBatch();
        $errors = [];

        $d = [
            'product_id'              => (int)($_GET['product_id'] ?? 0),
            'batch_number'            => '',
            'expiry_date'             => '',
            'supplier_id'             => (int)($_GET['supplier_id'] ?? 0),
            'purchase_order_id'       => '',
            'delivery_id'             => '',
            'purchase_date'           => date('Y-m-d'),
            'site_id'                 => 0,
            'site'                    => '',
            'storage_location'        => '',
            'quantity_received'       => '',
            'status'                  => 'available',
            'status_reason'           => '',
            'linked_purchase_invoice' => '',
            'notes'                   => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) { $d[$k] = trim($_POST[$k] ?? ''); }
            $d['product_id']  = (int)$d['product_id'];
            $d['supplier_id'] = (int)$d['supplier_id'];
            $d['site_id']     = (int)$d['site_id'];

            if (!$d['product_id'])                       $errors['product_id']        = 'Product required.';
            if (!$d['batch_number'])                      $errors['batch_number']      = 'Batch number required.';
            if (!$d['expiry_date'])                        $errors['expiry_date']       = 'Expiry date required.';
            if (!$d['site_id'])                            $errors['site_id']           = 'Site required.';
            if ($d['quantity_received'] === '' || (float)$d['quantity_received'] <= 0) $errors['quantity_received'] = 'Quantity received must be greater than zero.';
            if (!isset(self::STATUSES[$d['status']]))      $errors['status']            = 'Invalid status.';
            if (!$errors && !isset(StockBatch::CREATE_STATUSES[$d['status']])) {
                $errors['status'] = 'New batches must start as Available or Quarantined.';
            }
            if (!$errors && $model->batchNumberExistsForProduct($d['product_id'], $d['batch_number'])) {
                $errors['batch_number'] = 'This batch number already exists for this product.';
            }

            if (empty($errors)) {
                $newId = $model->create($d, (int)Session::get('user_id'));
                AuditService::created('Batch/Stock', "Created batch {$d['batch_number']}, qty {$d['quantity_received']}", $newId, 'stock_batch', $d);
                Session::flash('flash_success', "Batch {$d['batch_number']} recorded.");
                $this->redirect('stock_batch_view', ['id' => $newId]);
            }
        }

        $this->render('stock_batches/add', [
            'pageTitle'  => 'New Batch',
            'breadcrumb' => [['label' => 'Batch / Stock', 'url' => \App\Core\Url::to('stock_batches')], ['label' => 'New Batch']],
            'errors'     => $errors,
            'd'          => $d,
            'products'   => $model->activeProducts(),
            'suppliers'  => $model->activeSuppliers(),
            'sites'      => $model->siteProfiles(),
            'statuses'   => StockBatch::CREATE_STATUSES,
        ]);
    }

    public function editAction(): void
    {
        $this->requireAccess('stock_batches', 'edit');
        $model = new StockBatch();
        $id = (int)($_GET['id'] ?? 0);

        $batch = $model->find($id);
        if (!$batch) {
            Session::flash('flash_error', 'Batch not found.');
            $this->redirect('stock_batches');
        }
        $this->requireSiteAccess(
            isset($batch['site_id']) && $batch['site_id'] !== null && $batch['site_id'] !== '' ? (int)$batch['site_id'] : null,
            'stock_batches'
        );
        if (($batch['status'] ?? '') === 'void') {
            Session::flash('flash_error', 'Void batches cannot be edited.');
            $this->redirect('stock_batch_view', ['id' => $id]);
        }

        $errors = [];
        $d = $batch;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['product_id', 'batch_number', 'expiry_date', 'supplier_id', 'purchase_order_id', 'delivery_id', 'purchase_date', 'site_id', 'storage_location', 'status', 'status_reason', 'linked_purchase_invoice', 'notes'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['product_id']  = (int)$d['product_id'];
            $d['supplier_id'] = (int)$d['supplier_id'];
            $d['site_id']     = (int)$d['site_id'];

            if (!$d['product_id'])                  $errors['product_id']   = 'Product required.';
            if (!$d['batch_number'])                 $errors['batch_number'] = 'Batch number required.';
            if (!$d['expiry_date'])                  $errors['expiry_date']  = 'Expiry date required.';
            if (!$d['site_id'])                      $errors['site_id']      = 'Site required.';
            if (!isset(self::STATUSES[$d['status']])) $errors['status']      = 'Invalid status.';
            if (!$errors && !$model->isAllowedStatusChange((string)$batch['status'], $d['status'], $batch)) {
                $errors['status'] = 'Illegal status change — use Advance on the batch view (or Record Movement).';
            }
            if (!$errors && $model->batchNumberExistsForProduct($d['product_id'], $d['batch_number'], $id)) {
                $errors['batch_number'] = 'This batch number already exists for this product.';
            }

            if (empty($errors)) {
                $model->update($id, $d);
                AuditService::updated('Batch/Stock', "Updated batch {$batch['batch_number']}", $id, 'stock_batch', $batch, $d);
                Session::flash('flash_success', "Batch {$d['batch_number']} updated.");
                $this->redirect('stock_batch_view', ['id' => $id]);
            }
        }

        $allowedStatuses = array_unique(array_merge(
            [(string)$batch['status']],
            $model->allowedNextStatuses((string)$batch['status'], $batch)
        ));
        $statusOptions = [];
        foreach ($allowedStatuses as $k) {
            if (isset(self::STATUSES[$k]) && $k !== 'void') {
                $statusOptions[$k] = self::STATUSES[$k];
            }
        }

        $this->render('stock_batches/edit', [
            'pageTitle'  => 'Edit ' . $batch['batch_number'],
            'breadcrumb' => [
                ['label' => 'Batch / Stock', 'url' => \App\Core\Url::to('stock_batches')],
                ['label' => $batch['batch_number'], 'url' => \App\Core\Url::to('stock_batch_view', ['id' => $id])],
                ['label' => 'Edit'],
            ],
            'id'         => $id,
            'batch'      => $batch,
            'errors'     => $errors,
            'd'          => $d,
            'products'   => $model->activeProducts(),
            'suppliers'  => $model->activeSuppliers(),
            'sites'      => $model->siteProfiles(),
            'statuses'   => $statusOptions,
        ]);
    }

    public function viewAction(): void
    {
        $this->requireAccess('stock_batches', 'view');
        $model = new StockBatch();
        $id = (int)($_GET['id'] ?? 0);

        $batch = $model->findForView($id);
        if (!$batch) {
            Session::flash('flash_error', 'Batch not found.');
            $this->redirect('stock_batches');
        }
        $this->requireSiteAccess(
            isset($batch['site_id']) && $batch['site_id'] !== null && $batch['site_id'] !== '' ? (int)$batch['site_id'] : null,
            'stock_batches'
        );

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_movement_id'])) {
            $this->requireAccess('stock_batches', 'edit');
            $this->verifyCsrf();
            $result = $model->voidMovement(
                (int)$_POST['void_movement_id'],
                trim((string)($_POST['void_reason'] ?? '')),
                (int)Session::get('user_id')
            );
            if ($result['ok']) {
                $this->logActivity('UPDATE', 'Batch/Stock', "Voided movement #{$_POST['void_movement_id']} on batch {$batch['batch_number']}: " . trim((string)($_POST['void_reason'] ?? '')), [
                    'record_id' => $id, 'record_type' => 'stock_batch_movement', 'severity' => 'warning', 'retention_flag' => 1,
                    'new_values' => ['reverse_id' => $result['reverse_id'] ?? null],
                ]);
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('stock_batch_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $to = trim((string)$_POST['advance_status']);
            $from = (string)$batch['status'];
            $extra = ['status_reason' => trim($_POST['status_reason'] ?? '')];
            if ($model->releaseRequiresEsign($from, $to)) {
                $this->requireAccessAll('stock_batches', ['release', 'sign']);
                $payload = \App\Models\StockBatch::quarantineReleaseCanonicalPayload($id, $batch);
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'mfa_code' => $_POST['mfa_code'] ?? null,
                    'record_type' => 'stock_batch',
                    'record_id' => $id,
                    'approval_context' => 'Batch ' . $batch['batch_number'] . ' quarantine release → available',
                    'meaning' => 'released',
                    'canonical_payload' => $payload,
                    'notes' => trim($_POST['status_reason'] ?? ''),
                    'defer_write' => true,
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('stock_batch_view', ['id' => $id]);
                }
                $extra['bound_esign'] = $auth;
            } else {
                $this->requireAccess('stock_batches', 'edit');
            }
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'), $extra);
            if ($result['ok']) {
                $esigned = $model->releaseRequiresEsign((string)$result['from'], (string)$result['to']);
                $this->logActivity('UPDATE', 'Batch/Stock', "Advanced batch {$batch['batch_number']} {$result['from']} → {$result['to']}" . ($esigned ? ' (e-signed)' : ''), [
                    'record_id' => $id, 'record_type' => 'stock_batch', 'retention_flag' => 1,
                    'new_values' => ['status' => $result['to'], 'approval_id' => $result['approval_id'] ?? null],
                ]);
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('stock_batch_view', ['id' => $id]);
        }

        $batch = $model->findForView($id);
        $today       = date('Y-m-d');
        $warn90      = date('Y-m-d', strtotime('+90 days'));
        $isExpired   = ($batch['expiry_date'] < $today);
        $isExpiring  = (!$isExpired && $batch['expiry_date'] <= $warn90);

        $this->render('stock_batches/view', [
            'pageTitle'      => $batch['batch_number'],
            'breadcrumb'     => [['label' => 'Batch / Stock', 'url' => \App\Core\Url::to('stock_batches')], ['label' => $batch['batch_number']]],
            'id'             => $id,
            'batch'          => $batch,
            'movements'      => $model->movements($id),
            'otherBatches'   => $model->otherBatchesForProduct((int)$batch['product_id'], $id),
            'statuses'       => self::STATUSES,
            'nextStatuses'   => $model->allowedNextStatuses((string)$batch['status'], $batch),
            'esignSignatures'=> \App\Services\EsignService::profilesForCurrentUser('approval'),
            'isExpired'      => $isExpired,
            'isExpiring'     => $isExpiring,
        ]);
    }

    /**
     * Record a movement against a batch: sale, transfer, adjustment,
     * quarantine, release, write-off, recall. POST-only action reached
     * from the batch view page's "Record Movement" form.
     */
    public function addMovementAction(): void
    {
        $this->requireAccess('stock_batches', 'edit');
        $id = (int)($_GET['id'] ?? 0);
        $model = new StockBatch();
        $batch = $model->find($id);
        if (!$batch) {
            Session::flash('flash_error', 'Batch not found.');
            $this->redirect('stock_batches');
        }
        $this->requireSiteAccess(
            isset($batch['site_id']) && $batch['site_id'] !== null && $batch['site_id'] !== '' ? (int)$batch['site_id'] : null,
            'stock_batches'
        );

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('stock_batch_view', ['id' => $id]);
        }
        $this->verifyCsrf();

        $type      = trim($_POST['movement_type'] ?? '');
        $qty       = (float)($_POST['quantity'] ?? 0);
        $reference = trim($_POST['reference'] ?? '');
        $notes     = trim($_POST['notes'] ?? '');
        $soldTo    = trim($_POST['sold_to_customer'] ?? '');

        $validTypes = ['sale', 'transfer', 'adjustment', 'quarantine', 'release', 'write_off', 'recall'];
        if (!in_array($type, $validTypes, true) || $qty <= 0) {
            Session::flash('flash_error', 'Invalid movement type or quantity.');
            $this->redirect('stock_batch_view', ['id' => $id]);
        }
        if ($qty > (float)$batch['quantity_available'] && in_array($type, ['sale', 'transfer', 'write_off'], true)) {
            Session::flash('flash_error', 'Quantity exceeds available stock for this batch.');
            $this->redirect('stock_batch_view', ['id' => $id]);
        }

        $newStatus = match ($type) {
            'quarantine' => 'quarantined',
            'release'    => 'available',
            'write_off'  => null,
            'recall'     => 'recalled',
            default      => null,
        };
        $qtyChange = in_array($type, ['sale', 'transfer', 'write_off'], true) ? -$qty : ($type === 'adjustment' ? $qty : 0);

        if ($type === 'release' && $model->releaseRequiresEsign((string)$batch['status'], 'available')) {
            $auth = \App\Services\EsignService::authenticate([
                'signature_id' => $_POST['signature_id'] ?? '',
                'signature_phrase' => $_POST['signature_phrase'] ?? '',
                'esign_password' => $_POST['esign_password'] ?? '',
                'record_type' => 'stock_batch',
                'record_id' => $id,
                'approval_context' => 'Batch ' . $batch['batch_number'] . ' quarantine release (movement)',
                'meaning' => 'I release this batch from quarantine under electronic signature.',
                'notes' => $notes,
            ], true);
            if (!$auth['ok']) {
                Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                $this->redirect('stock_batch_view', ['id' => $id]);
            }
        }

        $extra = ($type === 'sale') ? ['sold_to_customer' => $soldTo ?: null, 'sale_date' => date('Y-m-d'), 'linked_sales_invoice' => $reference ?: null] : null;

        try {
            $model->recordMovement($id, $type, $qtyChange, $reference, $notes, (int)Session::get('user_id'), $newStatus, $extra);
        } catch (\Throwable $e) {
            Session::flash('flash_error', $e->getMessage());
            $this->redirect('stock_batch_view', ['id' => $id]);
        }

        $this->logActivity('UPDATE', 'Batch/Stock', "Movement '{$type}' recorded on batch {$batch['batch_number']}: qty {$qty}" . ($reference ? " ref {$reference}" : ''), [
            'record_id' => $id, 'record_type' => 'stock_batch', 'severity' => in_array($type, ['recall', 'write_off'], true) ? 'warning' : 'info', 'retention_flag' => 1,
        ]);
        Session::flash('flash_success', 'Movement recorded.');
        $this->redirect('stock_batch_view', ['id' => $id]);
    }

    /**
     * Recall lookup: given a product (and optional batch number),
     * show every batch + every movement so a recall notice can be
     * traced end-to-end in one screen.
     */
    public function recallAction(): void
    {
        $this->requireAccess('stock_batches', 'view');
        $model = new StockBatch();

        $productId   = (int)($_GET['product_id'] ?? 0);
        $batchNumber = trim($_GET['batch_number'] ?? '');
        $formError = '';
        $trace = [];
        $productLabel = '';

        if ($productId) {
            try {
                $p = (new \App\Models\Product())->find($productId);
                if ($p) {
                    $productLabel = $p['name'] . (!empty($p['sku']) ? ' [' . $p['sku'] . ']' : '');
                }
            } catch (\Throwable $e) {
            }
        }

        $submitted = isset($_GET['product_id']) || isset($_GET['batch_number']);
        if ($submitted) {
            if ($productId <= 0) {
                $formError = 'Product is required — type and select from the suggestions.';
            } elseif ($batchNumber === '') {
                $formError = 'Batch number is required — type and select (or enter the exact batch) to run the recall trace.';
            } else {
                $trace = $model->recallTrace($productId, $batchNumber);
            }
        }

        $this->render('stock_batches/recall', [
            'pageTitle'    => 'Batch Recall Trace',
            'breadcrumb'   => [['label' => 'Batch / Stock', 'url' => \App\Core\Url::to('stock_batches')], ['label' => 'Recall Trace']],
            'productId'    => $productId,
            'productLabel' => $productLabel,
            'batchNumber'  => $batchNumber,
            'trace'        => $trace,
            'formError'    => $formError,
            'statuses'     => self::STATUSES,
        ]);
    }
}
