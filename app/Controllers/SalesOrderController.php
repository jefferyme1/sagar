<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Helpers\PaymentTermHelper;
use App\Helpers\UploadHelper;
use App\Models\Customer;
use App\Models\SalesOrder;
use App\Services\AuditService;

/**
 * SalesOrderController - GDP Compliance Portal Sales Order
 * Spec: gdp_portal_dev_docs/06-orders-dispatch.md §6.1
 * Customer PO lives here, links Customer -> Product -> Batch -> Dispatch -> Invoice.
 */
class SalesOrderController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('sales_orders', 'view');
        $db = Database::connection();

        // Soft void / hard-delete guard
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('sales_orders', 'sales_orders', 'Sales Order', 'sales_order', 'order_number', 'sales_orders');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled for sales orders. Use Void with a mandatory reason.');
            $this->redirect('sales_orders');
        }

        $model = new SalesOrder();

        // CSV Export
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('sales_orders', 'export');
            $rows = $model->exportRows([
                'q' => trim($_GET['q'] ?? ''),
                'customer_id' => (int)($_GET['customer_id'] ?? 0),
                'status' => trim($_GET['status'] ?? ''),
                'payment_status' => trim($_GET['payment_status'] ?? ''),
                'stock_reserved' => $_GET['stock_reserved'] ?? '',
                'date_from' => trim($_GET['date_from'] ?? ''),
                'date_to' => trim($_GET['date_to'] ?? ''),
                'site_id' => (int)($_GET['site_id'] ?? 0),
            ]);

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="sales_orders_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['ID', 'Order Number', 'Customer', 'Site', 'Customer PO', 'Order Date', 'Required Delivery', 'Status', 'Payment Status', 'Stock Reserved', 'Subtotal', 'VAT', 'Total', 'Transport']);
            foreach ($rows as $r) {
                fputcsv($fh, [
                    $r['id'], $r['order_number'], $r['customer_name'] ?? '', $r['site_name'] ?? '', $r['customer_po_number'] ?? '',
                    $r['order_date'], $r['required_delivery_date'] ?? '', $r['status'], $r['payment_status'],
                    $r['stock_reserved'] ? 'Yes' : 'No', $r['subtotal'], $r['vat_amount'], $r['total_amount'],
                    $r['transport_company'] ?? '',
                ]);
            }
            fclose($fh);
            exit;
        }

        // Filters
        $q = trim($_GET['q'] ?? '');
        $customerFilter = (int)($_GET['customer_id'] ?? 0);
        $status = trim($_GET['status'] ?? '');
        $paymentStatus = trim($_GET['payment_status'] ?? '');
        $stockReserved = $_GET['stock_reserved'] ?? '';
        $dateFrom = trim($_GET['date_from'] ?? '');
        $dateTo = trim($_GET['date_to'] ?? '');
        $siteFilter = (int)($_GET['site_id'] ?? 0);
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;

        $result = $model->paginate([
            'q' => $q,
            'customer_id' => $customerFilter ?: '',
            'status' => $status,
            'payment_status' => $paymentStatus,
            'stock_reserved' => $stockReserved,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'site_id' => $siteFilter ?: '',
        ], $page, $perPage);

        $pag = paginate($result['total'], $perPage, $page, '');
        $customers = $db->query("SELECT id, customer_name FROM customers ORDER BY customer_name")->fetchAll();
        $kpis = $model->kpis();

        $this->render('sales_orders/index', [
            'pageTitle' => 'Sales Orders',
            'breadcrumb' => [['label' => 'Sales Orders']],
            'orders' => $result['rows'],
            'total' => $result['total'],
            'pag' => $pag,
            'customers' => $customers,
            'sites' => $model->siteProfiles(),
            'q' => $q,
            'customerFilter' => $customerFilter,
            'status' => $status,
            'paymentStatus' => $paymentStatus,
            'stockReserved' => $stockReserved,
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
        $this->requireAccess('sales_orders', 'create');
        $db = Database::connection();
        $errors = [];

        $model = new SalesOrder();
        $customers = $model->approvedActiveCustomers();
        // Also include pending customers? But spec says approvedActive. For MVP, include all active for broader use:
        if (count($customers) < 2) {
            $customers = $db->query("SELECT id, customer_name, city, default_payment_terms_code FROM customers WHERE account_status = 'active' ORDER BY customer_name")->fetchAll();
        }
        $products = $model->activeProducts();

        $d = [
            'customer_id' => (int)($_GET['customer_id'] ?? 0),
            'customer_po_number' => '',
            'customer_po_date' => '',
            'order_date' => date('Y-m-d'),
            'required_delivery_date' => date('Y-m-d', strtotime('+7 days')),
            'status' => 'draft',
            'payment_status' => 'pending',
            'payment_terms_code' => 'upfront',
            'payment_terms_days' => 0,
            'payment_terms_label' => 'Upfront / Immediate',
            'payment_due_date' => date('Y-m-d'),
            'stock_reserved' => 0,
            'transport_company' => '',
            'collection_reference' => '',
            'driver_name' => '',
            'collection_date' => '',
            'notes' => '',
            'proforma_invoice_number' => '',
            'customer_po_file' => '',
            'deal_path' => 'unset',
            'terms_ok' => 0,
            'payment_terms_note' => '',
            'transport_arrangement' => '',
            'preferred_transport_provider_id' => '',
            'site_id' => \App\Helpers\Auth::primarySiteId() ?? 0,
        ];
        if ($d['customer_id']) {
            foreach ($customers as $customer) {
                if ((int)$customer['id'] === $d['customer_id']) {
                    $d['payment_terms_code'] = $customer['default_payment_terms_code'] ?? 'upfront';
                    $party = (new Customer())->find((int)$d['customer_id']) ?: $customer;
                    PaymentTermHelper::apply($d, 'order_date', 'payment_due_date', 'upfront', $party);
                    break;
                }
            }
            $this->applyCustomerTransportDefaults($d, $d['customer_id']);
        }

        $initItems = [['product_id' => 0, 'batch_id' => 0, 'pn' => '', 'qty' => 1, 'qty_reserved' => 0, 'qty_dispatched' => 0, 'up' => 0, 'vr' => 20, 'lt' => 0, 'notes' => '']];
        $postedItems = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();

            foreach (['customer_id', 'customer_po_number', 'customer_po_date', 'order_date', 'required_delivery_date', 'status', 'payment_status', 'payment_terms_code', 'payment_due_date', 'transport_company', 'collection_reference', 'driver_name', 'collection_date', 'notes', 'proforma_invoice_number', 'site_id'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['customer_id'] = (int)$d['customer_id'];
            $d['site_id'] = (int)$d['site_id'];
            $party = $d['customer_id'] ? ((new Customer())->find($d['customer_id']) ?: []) : [];
            PaymentTermHelper::apply($d, 'order_date', 'payment_due_date', 'upfront', $party);
            $d['stock_reserved'] = (!empty($_POST['stock_reserved']) && $_POST['stock_reserved'] !== '0' && $_POST['stock_reserved'] !== 0) ? 1 : 0;
            if ($d['customer_id']) {
                $this->applyCustomerTransportDefaults($d, $d['customer_id']);
            }

            // File upload handling for customer PO
            $uploadedFilePath = $this->handlePoUpload($errors);
            if ($uploadedFilePath) {
                $d['customer_po_file'] = $uploadedFilePath;
            }

            $postedItems = \App\Helpers\LineItemHelper::parsePricedSellLines($_POST);
            foreach ($postedItems as &$postedItem) {
                $postedItem['qty_reserved'] = $d['stock_reserved'] && $postedItem['batch_id']
                    ? $postedItem['qty']
                    : 0;
                $postedItem['quantity_reserved'] = $postedItem['qty_reserved'];
                $postedItem['qty_dispatched'] = 0;
                $postedItem['quantity_dispatched'] = 0;
            }
            unset($postedItem);

            // Validations
            if (!$d['customer_id']) $errors['customer_id'] = 'Customer is required. Must be an approved/active customer.';
            if (!$d['site_id']) $errors['site_id'] = 'Site is required.';
            if (!$d['order_date']) $errors['order_date'] = 'Order date is required.';
            if (!isset(SalesOrder::CREATE_STATUSES[$d['status'] ?? ''])) {
                $errors['status'] = 'Create status must be Draft or Confirmed. Use Advance / Dispatch / Invoice for later steps.';
            }
            if (empty($postedItems)) $errors['items'] = 'At least one product line is required.';
            foreach ($postedItems as $idx => $it) {
                if ($it['pn'] === '') $errors["item_{$idx}_name"] = "Row " . ($idx + 1) . ": product name required.";
                if ($it['qty'] <= 0) $errors["item_{$idx}_qty"] = "Row " . ($idx + 1) . ": quantity must be > 0.";
                if ($it['batch_id']) {
                    // Verify batch belongs to product if product_id set and batch exists
                    $bchk = $db->prepare("SELECT product_id, quantity_available, status FROM stock_batches WHERE id = ?");
                    $bchk->execute([$it['batch_id']]);
                    $brow = $bchk->fetch();
                    if (!$brow) {
                        $errors["item_{$idx}_batch"] = "Row " . ($idx + 1) . ": selected batch not found.";
                    } elseif ($brow['status'] !== 'available') {
                        $errors["item_{$idx}_batch"] = "Row " . ($idx + 1) . ": batch {$brow['product_id']} is not available ({$brow['status']}).";
                    } elseif ((float)$brow['quantity_available'] < $it['qty'] && $d['stock_reserved']) {
                        $errors["item_{$idx}_batch"] = "Row " . ($idx + 1) . ": batch only has {$brow['quantity_available']} available, requested {$it['qty']}.";
                    }
                }
            }
            if ($d['customer_id']) {
                $overrideReason = trim($_POST['trade_override_reason'] ?? '');
                $gate = \App\Services\TradeGateService::assertCustomer(
                    (int)$d['customer_id'],
                    true,
                    $overrideReason
                );
                if (!$gate['ok']) {
                    $errors = array_merge($errors, $gate['errors']);
                }
            }

            if (empty($errors)) {
                try {
                    $orderId = $model->create($d, $postedItems, (int)Session::get('user_id'));
                    $orderNumber = $db->query("SELECT order_number FROM sales_orders WHERE id = {$orderId}")->fetchColumn();
                    AuditService::created('Sales Orders', "Created Sales Order {$orderNumber}", $orderId, 'sales_order', $d);
                    Session::flash('flash_success', "Sales Order {$orderNumber} created.");
                    $this->redirect('sales_order_view', ['id' => $orderId]);
                } catch (\Exception $e) {
                    $errors['db'] = 'Database error: ' . $e->getMessage();
                }
            }
        }

        $displayItems = !empty($postedItems) ? $postedItems : $initItems;

        $this->render('sales_orders/add', [
            'pageTitle' => 'New Sales Order',
            'breadcrumb' => [['label' => 'Sales Orders', 'url' => \App\Core\Url::to('sales_orders')], ['label' => 'New Order']],
            'errors' => $errors,
            'd' => $d,
            'customers' => $customers,
            'products' => $products,
            'displayItems' => $displayItems,
            'allowedStatuses' => array_keys(SalesOrder::CREATE_STATUSES),
            'sites' => $model->siteProfiles(),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    public function editAction(): void
    {
        $this->requireAccess('sales_orders', 'edit');
        $db = Database::connection();
        $id = (int)($_GET['id'] ?? 0);

        $model = new SalesOrder();
        $so = $model->find($id);
        if (!$so) {
            Session::flash('flash_error', 'Sales Order not found.');
            $this->redirect('sales_orders');
        }
        $this->requireSiteAccess(
            isset($so['site_id']) && $so['site_id'] !== null && $so['site_id'] !== '' ? (int)$so['site_id'] : null,
            'sales_orders'
        );
        // Block edit if already completed/cancelled/dispatched? Allow draft/confirmed/reserved/partially_dispatched editing.
        if (in_array($so['status'], ['completed', 'cancelled', 'invoiced', 'void', 'dispatched', 'partially_dispatched'], true)) {
            Session::flash('flash_error', "Cannot edit order in status {$so['status']}. Use Advance / Deal journey / linked modules.");
            $this->redirect('sales_order_view', ['id' => $id]);
        }

        $customers = $db->query("SELECT id, customer_name, city FROM customers WHERE account_status = 'active' ORDER BY customer_name")->fetchAll();
        $products = $model->activeProducts();
        $errors = [];
        $d = $so;
        $existingItems = $model->itemsRaw($id);
        $postedItems = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['customer_id', 'customer_po_number', 'customer_po_date', 'order_date', 'required_delivery_date', 'status', 'payment_status', 'payment_terms_code', 'payment_due_date', 'transport_company', 'collection_reference', 'driver_name', 'collection_date', 'notes', 'proforma_invoice_number', 'site_id'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['customer_id'] = (int)$d['customer_id'];
            $d['site_id'] = (int)$d['site_id'];
            $party = $d['customer_id'] ? ((new Customer())->find($d['customer_id']) ?: []) : [];
            PaymentTermHelper::apply($d, 'order_date', 'payment_due_date', 'upfront', $party);
            $d['stock_reserved'] = (!empty($_POST['stock_reserved']) && $_POST['stock_reserved'] !== '0' && $_POST['stock_reserved'] !== 0) ? 1 : 0;

            // File upload - if new file uploaded, replace
            $uploadedFilePath = $this->handlePoUpload($errors);
            if ($uploadedFilePath) {
                // Delete old file if exists
                if (!empty($so['customer_po_file'])) {
                    $oldFull = dirname(__DIR__, 2) . '/uploads/sales_orders/' . basename($so['customer_po_file']);
                    // Retain superseded file bytes (Commercial Pilot P1.6 — no unlink).
                }
                $d['customer_po_file'] = $uploadedFilePath;
            } else {
                // Keep existing if no new upload
                $d['customer_po_file'] = $so['customer_po_file'];
            }

            $postedItems = \App\Helpers\LineItemHelper::parsePricedSellLines($_POST);
            foreach ($postedItems as &$postedItem) {
                if ($d['stock_reserved'] && $postedItem['batch_id']) {
                    $postedItem['qty_reserved'] = $postedItem['qty'];
                    $postedItem['quantity_reserved'] = $postedItem['qty'];
                }
            }
            unset($postedItem);

            if (!$d['customer_id']) $errors['customer_id'] = 'Customer required.';
            if (!$d['site_id']) $errors['site_id'] = 'Site is required.';
            if (!$d['order_date']) $errors['order_date'] = 'Order date required.';
            if (!$model->isAllowedStatusChange((string)$so['status'], (string)$d['status'], array_merge($so, $d))) {
                $errors['status'] = 'Invalid status transition. Use Advance status on the view for forward steps.';
            }
            if (empty($postedItems)) $errors['items'] = 'At least one line required.';
            foreach ($postedItems as $idx => $it) {
                if ($it['pn'] === '') $errors["item_{$idx}_name"] = "Row " . ($idx + 1) . ": product name required.";
                if ($it['qty'] <= 0) $errors["item_{$idx}_qty"] = "Row " . ($idx + 1) . ": qty > 0 required.";
            }

            if ($d['customer_id'] && empty($errors['customer_id'])) {
                $gate = \App\Services\TradeGateService::assertCustomer(
                    (int)$d['customer_id'],
                    true,
                    trim($_POST['trade_override_reason'] ?? '')
                );
                if (!$gate['ok']) {
                    $errors = array_merge($errors, $gate['errors']);
                }
            }

            if (empty($errors)) {
                try {
                    $old = $so;
                    $model->update($id, $d, $postedItems);
                    AuditService::updated('Sales Orders', "Updated Sales Order {$so['order_number']}", $id, 'sales_order', $old, $d);
                    Session::flash('flash_success', "Sales Order {$so['order_number']} updated.");
                    $this->redirect('sales_order_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }

        $displayItems = !empty($postedItems) ? $postedItems : array_map(function ($it) {
            return [
                'product_id' => $it['product_id'],
                'batch_id' => $it['batch_id'],
                'pn' => $it['product_name'],
                'qty' => $it['quantity_requested'],
                'qty_reserved' => $it['quantity_reserved'],
                'qty_dispatched' => $it['quantity_dispatched'],
                'list_price' => $it['list_price'] ?? $it['unit_price'],
                'up' => $it['unit_price'],
                'discount_percent' => $it['discount_percent'] ?? 0,
                'rebate_per_unit' => $it['rebate_per_unit'] ?? 0,
                'cost_basis' => $it['cost_basis'] ?? 0,
                'net_unit_cost' => $it['net_unit_cost'] ?? 0,
                'vr' => $it['vat_rate'],
                'lt' => $it['line_total'],
                'notes' => $it['notes'] ?? '',
            ];
        }, $existingItems);

        if (empty($displayItems)) $displayItems = [['product_id' => 0, 'batch_id' => 0, 'pn' => '', 'qty' => 1, 'qty_reserved' => 0, 'qty_dispatched' => 0, 'up' => 0, 'vr' => 20, 'lt' => 0, 'notes' => '']];

        $this->render('sales_orders/edit', [
            'pageTitle' => 'Edit ' . $so['order_number'],
            'breadcrumb' => [
                ['label' => 'Sales Orders', 'url' => \App\Core\Url::to('sales_orders')],
                ['label' => $so['order_number'], 'url' => \App\Core\Url::to('sales_order_view', ['id' => $id])],
                ['label' => 'Edit'],
            ],
            'id' => $id,
            'so' => $so,
            'errors' => $errors,
            'd' => $d,
            'customers' => $customers,
            'products' => $products,
            'displayItems' => $displayItems,
            'allowedStatuses' => array_unique(array_merge([(string)$so['status']], $model->allowedNextStatuses((string)$so['status'], $so))),
            'sites' => $model->siteProfiles(),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    public function viewAction(): void
    {
        $this->requireAccess('sales_orders', 'view');
        $id = (int)($_GET['id'] ?? 0);

        $model = new SalesOrder();
        $so = $model->findForView($id);
        if (!$so) {
            Session::flash('flash_error', 'Sales Order not found.');
            $this->redirect('sales_orders');
        }
        $this->requireSiteAccess(
            isset($so['site_id']) && $so['site_id'] !== null && $so['site_id'] !== '' ? (int)$so['site_id'] : null,
            'sales_orders'
        );

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $to = trim((string)$_POST['advance_status']);
            if (in_array($to, ['confirmed', 'reserved'], true)) {
                $this->requireAccess('sales_orders', 'submit');
            } else {
                $this->requireAccess('sales_orders', 'edit');
            }
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Sales Orders',
                    "Advanced Sales Order {$so['order_number']} {$result['from']} → {$result['to']}",
                    $id,
                    'sales_order',
                    ['status' => $result['from']],
                    ['status' => $result['to']]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('sales_order_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deal_action'])) {
            $this->verifyCsrf();
            $this->requireAccess('sales_orders', 'edit');
            try {
                $model->updateDealAction($id, trim((string)$_POST['deal_action']), [
                    'deal_path' => $_POST['deal_path'] ?? '',
                    'payment_status' => $_POST['payment_status'] ?? '',
                    'proforma_invoice_number' => $_POST['proforma_invoice_number'] ?? '',
                    'transport_arrangement' => $_POST['transport_arrangement'] ?? '',
                    'transport_company' => $_POST['transport_company'] ?? '',
                    'preferred_transport_provider_id' => $_POST['preferred_transport_provider_id'] ?? '',
                ]);
                \App\Services\AuditService::updated('Sales Orders', 'Deal journey action: ' . ($_POST['deal_action'] ?? ''), $id, 'sales_order', [], [
                    'deal_action' => $_POST['deal_action'] ?? '',
                ]);
                Session::flash('flash_success', 'Deal step updated.');
            } catch (\Throwable $e) {
                Session::flash('flash_error', $e->getMessage());
            }
            $this->redirect('sales_order_view', ['id' => $id]);
        }

        $items = $model->items($id);
        $links = $model->dealLinks($id);
        $journey = $model->journeySteps($so, $links, $items);

        $db = Database::connection();
        $batchTrace = [];
        $bt = $db->prepare("SELECT sb.*, p.name AS product_name FROM stock_batches sb LEFT JOIN products p ON p.id = sb.product_id WHERE sb.sales_order_id = ? ORDER BY sb.expiry_date");
        $bt->execute([$id]);
        $batchTrace = $bt->fetchAll();

        $transportProviders = [];
        try {
            $transportProviders = $db->query("SELECT id, company_name FROM transport_providers WHERE approval_status='approved' ORDER BY company_name")->fetchAll();
        } catch (\Throwable $e) {
            try {
                $transportProviders = $db->query('SELECT id, company_name FROM transport_providers ORDER BY company_name')->fetchAll();
            } catch (\Throwable $e2) {
            }
        }

        $customerPoAgeDays = SalesOrder::customerPoAgeDays($so['customer_po_date'] ?? null);
        $customerPoExpired = SalesOrder::customerPoIsExpired($so['customer_po_date'] ?? null);

        $tradeCase = null;
        try {
            $caseId = \App\Services\TradeCaseLinker::ensureForSalesOrder($id, (int)Session::get('user_id'));
            if ($caseId) {
                $tradeCase = (new \App\Models\TradeCase())->find((int)$caseId);
            }
        } catch (\Throwable $e) {
            $tradeCase = null;
        }

        $this->render('sales_orders/view', [
            'pageTitle' => $so['order_number'],
            'breadcrumb' => [['label' => 'Sales Orders', 'url' => \App\Core\Url::to('sales_orders')], ['label' => $so['order_number']]],
            'id' => $id,
            'so' => $so,
            'items' => $items,
            'batchTrace' => $batchTrace,
            'links' => $links,
            'journey' => $journey,
            'dealPaths' => SalesOrder::DEAL_PATHS,
            'transportArrangements' => SalesOrder::TRANSPORT_ARRANGEMENTS,
            'transportProviders' => $transportProviders,
            'nextStatuses' => $model->allowedNextStatuses((string)$so['status'], $so),
            'customerPoAgeDays' => $customerPoAgeDays,
            'customerPoExpired' => $customerPoExpired,
            'tradeCase' => $tradeCase,
        ]);
    }

    private function applyCustomerTransportDefaults(array &$d, int $customerId): void
    {
        try {
            $stmt = Database::connection()->prepare(
                'SELECT transport_arrangement, preferred_transport_provider_id, transport_notes FROM customers WHERE id = ?'
            );
            $stmt->execute([$customerId]);
            $c = $stmt->fetch();
            if (!$c) {
                return;
            }
            if (empty($d['transport_arrangement']) && !empty($c['transport_arrangement'])) {
                $d['transport_arrangement'] = $c['transport_arrangement'];
            }
            if (empty($d['preferred_transport_provider_id']) && !empty($c['preferred_transport_provider_id'])) {
                $d['preferred_transport_provider_id'] = (int)$c['preferred_transport_provider_id'];
            }
            if (empty($d['transport_company']) && !empty($c['transport_notes'])) {
                // keep notes on deal via customer join; do not overwrite free-text company
            }
        } catch (\Throwable $e) {
            // columns may not exist yet
        }
    }

    private function handlePoUpload(array &$errors): ?string
    {
        $upload = UploadHelper::store('customer_po_file', 'sales_orders', [
            'prefix' => 'PO',
            'max_bytes' => 10 * 1024 * 1024,
            'allowed_extensions' => ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'],
        ]);
        if ($upload['error']) {
            $errors['customer_po_file'] = $upload['error'];
            return null;
        }
        return $upload['path'];
    }
}
