<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Helpers\PaymentTermHelper;
use App\Helpers\UploadHelper;
use App\Models\PurchaseRequest;
use App\Models\Supplier;

/**
 * PurchaseRequestController - GDP Internal Purchase Request / Internal PO
 * Spec: 06-orders-dispatch.md §6.3 - internal traceability even when real order placed by phone/email/text/web portal
 */
class PurchaseRequestController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('purchase_requests', 'view');
        $db = Database::connection();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('purchase_requests', 'purchase_requests', 'Purchase Request', 'purchase_request', 'request_number', 'purchase_requests');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled for purchase requests. Use Void with a mandatory reason.');
            $this->redirect('purchase_requests');
        }

        $model = new PurchaseRequest();

        // CSV Export
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('purchase_requests', 'export');
            $rows = $model->exportRows([
                'q' => trim($_GET['q'] ?? ''),
                'supplier_id' => (int)($_GET['supplier_id'] ?? 0),
                'status' => trim($_GET['status'] ?? ''),
                'order_method' => trim($_GET['order_method'] ?? ''),
                'date_from' => trim($_GET['date_from'] ?? ''),
                'date_to' => trim($_GET['date_to'] ?? ''),
                'site_id' => (int)($_GET['site_id'] ?? 0),
            ]);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="purchase_requests_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['ID', 'Request Number', 'Supplier', 'Site', 'Order Method', 'Order Date', 'Expected Delivery', 'Status', 'Subtotal', 'VAT', 'Total']);
            foreach ($rows as $r) {
                fputcsv($fh, [
                    $r['id'], $r['request_number'], $r['supplier_name'] ?? '', $r['site_name'] ?? '', $r['order_method'], $r['order_date'],
                    $r['expected_delivery_date'] ?? '', $r['status'], $r['subtotal'], $r['vat_amount'], $r['total_amount']
                ]);
            }
            fclose($fh);
            exit;
        }

        $q = trim($_GET['q'] ?? '');
        $supplierFilter = (int)($_GET['supplier_id'] ?? 0);
        $status = trim($_GET['status'] ?? '');
        $orderMethod = trim($_GET['order_method'] ?? '');
        $dateFrom = trim($_GET['date_from'] ?? '');
        $dateTo = trim($_GET['date_to'] ?? '');
        $siteFilter = (int)($_GET['site_id'] ?? 0);
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;

        $result = $model->paginate([
            'q' => $q,
            'supplier_id' => $supplierFilter ?: '',
            'status' => $status,
            'order_method' => $orderMethod,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'site_id' => $siteFilter ?: '',
        ], $page, $perPage);

        $pag = paginate($result['total'], $perPage, $page, '');
        $suppliers = $db->query("SELECT id, company_name FROM suppliers ORDER BY company_name")->fetchAll();
        $kpis = $model->kpis();

        $this->render('purchase_requests/index', [
            'pageTitle' => 'Purchase Requests',
            'breadcrumb' => [['label' => 'Purchase Requests']],
            'requests' => $result['rows'],
            'total' => $result['total'],
            'pag' => $pag,
            'suppliers' => $suppliers,
            'sites' => $model->siteProfiles(),
            'q' => $q,
            'supplierFilter' => $supplierFilter,
            'status' => $status,
            'orderMethod' => $orderMethod,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'siteFilter' => $siteFilter,
            'page' => $page,
            'perPage' => $perPage,
            'kpis' => $kpis,
        ]);
    }

    public function addAction(): void
    {
        $this->requireAccess('purchase_requests', 'create');
        $db = Database::connection();
        $errors = [];

        $model = new PurchaseRequest();
        $suppliers = $model->activeSuppliers();
        $products = $model->activeProducts();
        $users = $db->query("SELECT id, name FROM users ORDER BY name")->fetchAll();

        $d = [
            'supplier_id' => (int)($_GET['supplier_id'] ?? 0),
            'sales_order_id' => (int)($_GET['sales_order_id'] ?? 0),
            'order_method' => 'email',
            'order_date' => date('Y-m-d'),
            'expected_delivery_date' => date('Y-m-d', strtotime('+7 days')),
            'status' => 'draft',
            'payment_terms_code' => 'net_30',
            'payment_terms_days' => 30,
            'payment_terms_label' => '30 days',
            'payment_due_date' => date('Y-m-d', strtotime('+30 days')),
            'ordered_by' => Session::get('user_id') ?? '',
            'notes' => '',
            'supplier_confirmation_file' => '',
            'supplier_invoice_file' => '',
            'site_id' => \App\Helpers\Auth::primarySiteId() ?? 0,
        ];
        if ($d['sales_order_id']) {
            $d['notes'] = 'Linked to sales order #' . $d['sales_order_id'];
        }
        if ($d['supplier_id']) {
            foreach ($suppliers as $supplier) {
                if ((int)$supplier['id'] === $d['supplier_id']) {
                    $d['payment_terms_code'] = $supplier['default_payment_terms_code'] ?? 'net_30';
                    $party = (new Supplier())->find((int)$d['supplier_id']) ?: $supplier;
                    PaymentTermHelper::apply($d, 'order_date', 'payment_due_date', 'net_30', $party);
                    break;
                }
            }
        }

        $initItems = [['product_id' => 0, 'pn' => '', 'qty_ordered' => 1, 'qty_received' => 0, 'up' => 0, 'vr' => 20, 'lt' => 0, 'notes' => '']];
        $postedItems = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();

            foreach (['supplier_id', 'order_method', 'order_date', 'expected_delivery_date', 'status', 'payment_terms_code', 'payment_due_date', 'ordered_by', 'notes', 'sales_order_id', 'site_id'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['supplier_id'] = (int)$d['supplier_id'];
            $d['site_id'] = (int)$d['site_id'];
            $d['sales_order_id'] = (int)($d['sales_order_id'] ?: ($_GET['sales_order_id'] ?? 0));
            $party = $d['supplier_id'] ? ((new Supplier())->find($d['supplier_id']) ?: []) : [];
            PaymentTermHelper::apply($d, 'order_date', 'payment_due_date', 'net_30', $party);

            // File uploads
            $confFile = $this->handleUpload('supplier_confirmation_file', $errors);
            if ($confFile) $d['supplier_confirmation_file'] = $confFile;

            $invFile = $this->handleUpload('supplier_invoice_file', $errors);
            if ($invFile) $d['supplier_invoice_file'] = $invFile;

            // Parse items (commercial pricing + rebate)
            $postedItems = \App\Helpers\LineItemHelper::parsePricedBuyLines($_POST, true);

            if (!$d['supplier_id']) $errors['supplier_id'] = 'Supplier is required.';
            if (!$d['site_id']) $errors['site_id'] = 'Site is required.';
            if (!$d['order_date']) $errors['order_date'] = 'Order date required.';
            if (!isset(PurchaseRequest::CREATE_STATUSES[$d['status'] ?? ''])) {
                $errors['status'] = 'Create status must be Draft or Ordered. Use Advance on the view for further steps.';
            }
            if (empty($postedItems)) $errors['items'] = 'At least one product line required.';
            foreach ($postedItems as $idx => $it) {
                if ($it['product_name'] === '') $errors["item_{$idx}_name"] = "Row " . ($idx+1) . ": product name required.";
                if ($it['quantity_ordered'] <= 0) $errors["item_{$idx}_qty"] = "Row " . ($idx+1) . ": quantity > 0 required.";
            }

            if ($d['supplier_id'] && empty($errors['supplier_id'])) {
                $gate = \App\Services\TradeGateService::assertSupplier(
                    (int)$d['supplier_id'],
                    true,
                    trim($_POST['trade_override_reason'] ?? '')
                );
                if (!$gate['ok']) {
                    $errors = array_merge($errors, $gate['errors']);
                }
            }

            if (empty($errors)) {
                try {
                    $requestId = $model->create($d, $this->transformItemsForModel($postedItems), (int)Session::get('user_id'));
                    $requestNumber = $db->query("SELECT request_number FROM purchase_requests WHERE id = {$requestId}")->fetchColumn();
                    \App\Services\TradeCaseLinker::linkDocument(
                        'purchase_requests',
                        (int)$requestId,
                        'purchase_request',
                        (int)($d['sales_order_id'] ?? 0) ?: null,
                        null,
                        'supporting',
                        (int)Session::get('user_id')
                    );
                    $this->logActivity('CREATE', 'Purchase Requests', "Created Purchase Request {$requestNumber} (ID {$requestId})", [
                        'record_id' => $requestId, 'record_type' => 'purchase_request', 'new_values' => $d, 'retention_flag' => 1,
                    ]);
                    Session::flash('flash_success', "Purchase Request {$requestNumber} created.");
                    $this->redirect('purchase_request_view', ['id' => $requestId]);
                } catch (\Exception $e) {
                    $errors['db'] = 'Database error: ' . $e->getMessage();
                }
            }
        }

        $displayItems = !empty($postedItems) ? $postedItems : $initItems;

        $this->render('purchase_requests/add', [
            'pageTitle' => 'New Purchase Request',
            'breadcrumb' => [['label' => 'Purchase Requests', 'url' => \App\Core\Url::to('purchase_requests')], ['label' => 'New Request']],
            'errors' => $errors,
            'd' => $d,
            'suppliers' => $suppliers,
            'products' => $products,
            'users' => $users,
            'displayItems' => $displayItems,
            'allowedStatuses' => array_keys(PurchaseRequest::CREATE_STATUSES),
            'sites' => $model->siteProfiles(),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    public function editAction(): void
    {
        $this->requireAccess('purchase_requests', 'edit');
        $db = Database::connection();
        $id = (int)($_GET['id'] ?? 0);

        $model = new PurchaseRequest();
        $pr = $model->find($id);
        if (!$pr) {
            Session::flash('flash_error', 'Purchase Request not found.');
            $this->redirect('purchase_requests');
        }
        $this->requireSiteAccess(
            isset($pr['site_id']) && $pr['site_id'] !== null && $pr['site_id'] !== '' ? (int)$pr['site_id'] : null,
            'purchase_requests'
        );
        if (in_array($pr['status'], ['fully_received', 'cancelled', 'void'], true)) {
            Session::flash('flash_error', "Cannot edit request in status {$pr['status']}.");
            $this->redirect('purchase_request_view', ['id' => $id]);
        }

        $suppliers = $model->activeSuppliers();
        $products = $model->activeProducts();
        $users = $db->query("SELECT id, name FROM users ORDER BY name")->fetchAll();
        $errors = [];
        $d = $pr;
        $existingItems = $model->itemsRaw($id);
        $postedItems = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['supplier_id','order_method','order_date','expected_delivery_date','status','payment_terms_code','payment_due_date','ordered_by','notes','site_id'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['supplier_id'] = (int)$d['supplier_id'];
            $d['site_id'] = (int)$d['site_id'];
            $party = $d['supplier_id'] ? ((new Supplier())->find($d['supplier_id']) ?: []) : [];
            PaymentTermHelper::apply($d, 'order_date', 'payment_due_date', 'net_30', $party);

            $confFile = $this->handleUpload('supplier_confirmation_file', $errors);
            if ($confFile) {
                if (!empty($pr['supplier_confirmation_file'])) {
                    $oldFull = dirname(__DIR__,2) . '/' . $pr['supplier_confirmation_file'];
                    // Retain superseded file bytes (Commercial Pilot P1.6 — no unlink).
                }
                $d['supplier_confirmation_file'] = $confFile;
            } else {
                $d['supplier_confirmation_file'] = $pr['supplier_confirmation_file'];
            }

            $invFile = $this->handleUpload('supplier_invoice_file', $errors);
            if ($invFile) {
                if (!empty($pr['supplier_invoice_file'])) {
                    $oldFull = dirname(__DIR__,2) . '/' . $pr['supplier_invoice_file'];
                    // Retain superseded file bytes (Commercial Pilot P1.6 — no unlink).
                }
                $d['supplier_invoice_file'] = $invFile;
            } else {
                $d['supplier_invoice_file'] = $pr['supplier_invoice_file'];
            }

            $postedItems = \App\Helpers\LineItemHelper::parsePricedBuyLines($_POST, false);

            if (!$d['supplier_id']) $errors['supplier_id'] = 'Supplier required.';
            if (!$d['site_id']) $errors['site_id'] = 'Site is required.';
            if (!$d['order_date']) $errors['order_date'] = 'Order date required.';
            if (!$model->isAllowedStatusChange((string)$pr['status'], (string)$d['status'], array_merge($pr, $d))) {
                $errors['status'] = 'Invalid status transition. Use Advance status on the view for forward steps.';
            }
            if (empty($postedItems)) $errors['items'] = 'At least one line required.';

            if ($d['supplier_id'] && empty($errors['supplier_id'])) {
                $gate = \App\Services\TradeGateService::assertSupplier(
                    (int)$d['supplier_id'],
                    true,
                    trim($_POST['trade_override_reason'] ?? '')
                );
                if (!$gate['ok']) {
                    $errors = array_merge($errors, $gate['errors']);
                }
            }

            if (empty($errors)) {
                try {
                    $model->update($id, $d, $this->transformItemsForModel($postedItems));
                    \App\Services\TradeCaseLinker::linkDocument(
                        'purchase_requests',
                        (int)$id,
                        'purchase_request',
                        (int)($d['sales_order_id'] ?? 0) ?: null,
                        null,
                        'supporting',
                        (int)Session::get('user_id')
                    );
                    $this->logActivity('UPDATE', 'Purchase Requests', "Updated Purchase Request {$pr['request_number']} (ID {$id})", [
                        'record_id' => $id, 'record_type' => 'purchase_request', 'old_values' => $pr, 'new_values' => $d, 'retention_flag' => 1,
                    ]);
                    Session::flash('flash_success', "Purchase Request {$pr['request_number']} updated.");
                    $this->redirect('purchase_request_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }

        $displayItems = !empty($postedItems) ? $postedItems : array_map(function($it){
            return [
                'product_id' => $it['product_id'],
                'pn' => $it['product_name'],
                'qty_ordered' => $it['quantity_ordered'],
                'qty_received' => $it['quantity_received'],
                'up' => $it['unit_price'],
                'vr' => $it['vat_rate'],
                'lt' => $it['line_total'],
                'notes' => $it['notes'] ?? '',
            ];
        }, $existingItems);

        // Normalize to expected format for view
        $displayItemsNormalized = [];
        foreach ($displayItems as $di) {
            if (isset($di['pn'])) {
                // from existing mapping
                $displayItemsNormalized[] = [
                    'product_id' => $di['product_id'],
                    'product_name' => $di['pn'],
                    'quantity_ordered' => $di['qty_ordered'],
                    'quantity_received' => $di['qty_received'],
                    'unit_price' => $di['up'],
                    'vat_rate' => $di['vr'],
                    'line_total' => $di['lt'],
                    'notes' => $di['notes'],
                ];
            } else {
                $displayItemsNormalized[] = $di;
            }
        }
        $displayItems = $displayItemsNormalized ?: [['product_id'=>0,'product_name'=>'','quantity_ordered'=>1,'quantity_received'=>0,'unit_price'=>0,'vat_rate'=>20,'line_total'=>0,'notes'=>'']];

        $this->render('purchase_requests/edit', [
            'pageTitle' => 'Edit ' . $pr['request_number'],
            'breadcrumb' => [
                ['label' => 'Purchase Requests', 'url' => \App\Core\Url::to('purchase_requests')],
                ['label' => $pr['request_number'], 'url' => \App\Core\Url::to('purchase_request_view', ['id' => $id])],
                ['label' => 'Edit'],
            ],
            'id' => $id,
            'pr' => $pr,
            'errors' => $errors,
            'd' => $d,
            'suppliers' => $suppliers,
            'products' => $products,
            'users' => $users,
            'displayItems' => $displayItems,
            'allowedStatuses' => array_unique(array_merge([(string)$pr['status']], $model->allowedNextStatuses((string)$pr['status'], $pr))),
            'sites' => $model->siteProfiles(),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    public function viewAction(): void
    {
        $this->requireAccess('purchase_requests', 'view');
        $id = (int)($_GET['id'] ?? 0);

        $model = new PurchaseRequest();
        $pr = $model->findForView($id);
        if (!$pr) {
            Session::flash('flash_error', 'Purchase Request not found.');
            $this->redirect('purchase_requests');
        }
        $this->requireSiteAccess(
            isset($pr['site_id']) && $pr['site_id'] !== null && $pr['site_id'] !== '' ? (int)$pr['site_id'] : null,
            'purchase_requests'
        );

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $to = trim((string)$_POST['advance_status']);
            if ($to === 'ordered') {
                $this->requireAccess('purchase_requests', 'submit');
            } else {
                $this->requireAccess('purchase_requests', 'edit');
            }
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                $this->logActivity('UPDATE', 'Purchase Requests', "Advanced Purchase Request {$pr['request_number']} {$result['from']} → {$result['to']}", [
                    'record_id' => $id, 'record_type' => 'purchase_request',
                    'old_values' => ['status' => $result['from']], 'new_values' => ['status' => $result['to']], 'retention_flag' => 1,
                ]);
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('purchase_request_view', ['id' => $id]);
        }

        $items = $model->items($id);

        $this->render('purchase_requests/view', [
            'pageTitle' => $pr['request_number'],
            'breadcrumb' => [['label' => 'Purchase Requests', 'url' => \App\Core\Url::to('purchase_requests')], ['label' => $pr['request_number']]],
            'id' => $id,
            'pr' => $pr,
            'items' => $items,
            'nextStatuses' => $model->allowedNextStatuses((string)$pr['status'], $pr),
        ]);
    }

    private function transformItemsForModel(array $items): array
    {
        $out = [];
        foreach ($items as $it) {
            $out[] = [
                'product_id' => $it['product_id'] ?? null,
                'product_name' => $it['product_name'] ?? $it['pn'] ?? '',
                'quantity_ordered' => $it['quantity_ordered'] ?? $it['qty_ordered'] ?? 0,
                'quantity_received' => $it['quantity_received'] ?? $it['qty_received'] ?? 0,
                'unit_price' => $it['unit_price'] ?? $it['up'] ?? 0,
                'list_price' => $it['list_price'] ?? $it['unit_price'] ?? $it['up'] ?? 0,
                'discount_percent' => $it['discount_percent'] ?? 0,
                'rebate_per_unit' => $it['rebate_per_unit'] ?? 0,
                'net_unit_cost' => $it['net_unit_cost'] ?? $it['unit_price'] ?? $it['up'] ?? 0,
                'vat_rate' => $it['vat_rate'] ?? $it['vr'] ?? 20,
                'line_total' => $it['line_total'] ?? $it['lt'] ?? 0,
                'notes' => $it['notes'] ?? '',
                // legacy keys for Model::create which expects lt, vr, etc.
                'lt' => $it['line_total'] ?? $it['lt'] ?? 0,
                'vr' => $it['vat_rate'] ?? $it['vr'] ?? 20,
                'pn' => $it['product_name'] ?? $it['pn'] ?? '',
                'qty_ordered' => $it['quantity_ordered'] ?? $it['qty_ordered'] ?? 0,
                'qty_received' => $it['quantity_received'] ?? $it['qty_received'] ?? 0,
                'up' => $it['unit_price'] ?? $it['up'] ?? 0,
            ];
        }
        return $out;
    }

    private function handleUpload(string $field, array &$errors): ?string
    {
        $upload = UploadHelper::store($field, 'purchase_requests', [
            'prefix' => strtoupper($field),
            'max_bytes' => 10 * 1024 * 1024,
            'allowed_extensions' => ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'],
        ]);
        if ($upload['error']) {
            $errors[$field] = $upload['error'];
            return null;
        }
        return $upload['path'];
    }
}
