<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Helpers\UploadHelper;
use App\Models\Dispatch;
use App\Services\AuditService;

/**
 * DispatchController - GDP Dispatch (outbound handover-evidence)
 * Spec: gdp_portal_dev_docs/06-orders-dispatch.md §6.5
 * Records medicines leaving site with GDP evidence: picked/checked by,
 * consignment, logger, collection date/time, driver/company, signature.
 */
class DispatchController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('dispatches', 'view');
        $db = Database::connection();

        // Soft void / hard-delete guard
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('dispatches', 'dispatches', 'Dispatch', 'dispatch', 'dispatch_number', 'dispatches');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled for dispatches. Use Void with a mandatory reason.');
            $this->redirect('dispatches');
        }

        $model = new Dispatch();

        // CSV Export
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('dispatches', 'export');
            $rows = $model->exportRows([
                'q' => trim($_GET['q'] ?? ''),
                'customer_id' => (int)($_GET['customer_id'] ?? 0),
                'sales_order_id' => (int)($_GET['sales_order_id'] ?? 0),
                'status' => trim($_GET['status'] ?? ''),
                'date_from' => trim($_GET['date_from'] ?? ''),
                'date_to' => trim($_GET['date_to'] ?? ''),
                'site_id' => (int)($_GET['site_id'] ?? 0),
            ]);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="dispatches_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['ID', 'Dispatch Number', 'Sales Order', 'Customer', 'Site', 'Dispatch Date', 'Status', 'Transport', 'Driver', 'Consignment Note', 'Collection Date']);
            foreach ($rows as $r) {
                fputcsv($fh, [
                    $r['id'], $r['dispatch_number'], $r['sales_order_number'] ?? '', $r['customer_name'] ?? '',
                    $r['site_name'] ?? '', $r['dispatch_date'], $r['status'], $r['transport_company'] ?? '', $r['driver_name'] ?? '',
                    $r['consignment_note'] ?? '', $r['collection_date'] ?? '',
                ]);
            }
            fclose($fh);
            exit;
        }

        $q = trim($_GET['q'] ?? '');
        $customerFilter = (int)($_GET['customer_id'] ?? 0);
        $soFilter = (int)($_GET['sales_order_id'] ?? 0);
        $status = trim($_GET['status'] ?? '');
        $dateFrom = trim($_GET['date_from'] ?? '');
        $dateTo = trim($_GET['date_to'] ?? '');
        $siteFilter = (int)($_GET['site_id'] ?? 0);
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;

        $result = $model->paginate([
            'q' => $q,
            'customer_id' => $customerFilter ?: '',
            'sales_order_id' => $soFilter ?: '',
            'status' => $status,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'site_id' => $siteFilter ?: '',
        ], $page, $perPage);

        $pag = paginate($result['total'], $perPage, $page, '');
        $customers = $db->query("SELECT id, customer_name FROM customers ORDER BY customer_name")->fetchAll();
        $salesOrders = $db->query("SELECT id, order_number FROM sales_orders ORDER BY order_date DESC LIMIT 100")->fetchAll();
        $kpis = $model->kpis();
        $sites = $model->siteProfiles();

        $this->render('dispatches/index', [
            'pageTitle' => 'Dispatch',
            'breadcrumb' => [['label' => 'Dispatch']],
            'dispatches' => $result['rows'],
            'total' => $result['total'],
            'pag' => $pag,
            'customers' => $customers,
            'salesOrders' => $salesOrders,
            'sites' => $sites,
            'q' => $q,
            'customerFilter' => $customerFilter,
            'soFilter' => $soFilter,
            'status' => $status,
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
        $this->requireAccess('dispatches', 'create');
        $db = Database::connection();
        $errors = [];

        $model = new Dispatch();
        $customers = $model->activeCustomers();
        $eligibleSOs = $model->eligibleSalesOrders();
        $products = $model->activeProducts();
        $availableBatches = $model->availableBatches();
        $users = $db->query("SELECT id, name FROM users ORDER BY name")->fetchAll();

        $d = [
            'sales_order_id' => (int)($_GET['sales_order_id'] ?? 0),
            'customer_id' => (int)($_GET['customer_id'] ?? 0),
            'dispatch_date' => date('Y-m-d'),
            'dispatch_time' => date('H:i'),
            'picked_by' => Session::get('user_id') ?? '',
            'checked_by' => '',
            'consignment_note' => '',
            'consignment_type' => 'manual',
            'number_of_boxes' => '0',
            'number_of_pallets' => '0',
            'transport_company' => '',
            'driver_name' => '',
            'driver_company' => '',
            'vehicle_registration' => '',
            'collection_date' => '',
            'collection_reference' => '',
            'logger_details' => '',
            'handover_temperature' => '',
            'temperature_unit' => 'C',
            'seal_condition' => '',
            'signed_by_name' => '',
            'signed_at' => '',
            'status' => 'draft',
            'notes' => '',
            'collection_evidence_file' => '',
            'signed_consignment_file' => '',
            'temperature_evidence_file' => '',
            'site_id' => \App\Helpers\Auth::primarySiteId() ?? 0,
        ];

        // If sales order pre-selected, auto-fill customer and transport from SO + customer defaults
        if ($d['sales_order_id']) {
            $soStmt = $db->prepare("SELECT so.*, c.transport_arrangement AS cust_arr, c.transport_notes AS cust_notes, c.preferred_transport_provider_id AS cust_tp, tp.company_name AS tp_name
                 FROM sales_orders so
                 LEFT JOIN customers c ON c.id = so.customer_id
                 LEFT JOIN transport_providers tp ON tp.id = COALESCE(so.preferred_transport_provider_id, c.preferred_transport_provider_id)
                 WHERE so.id = ?");
            try {
                $soStmt->execute([$d['sales_order_id']]);
                $soRow = $soStmt->fetch();
            } catch (\Throwable $e) {
                $soStmt = $db->prepare("SELECT * FROM sales_orders WHERE id = ?");
                $soStmt->execute([$d['sales_order_id']]);
                $soRow = $soStmt->fetch();
            }
            if ($soRow) {
                $d['customer_id'] = (int)$soRow['customer_id'];
                $d['transport_company'] = $soRow['transport_company'] ?: ($soRow['tp_name'] ?? '');
                $d['collection_reference'] = $soRow['collection_reference'] ?? '';
                $d['driver_name'] = $soRow['driver_name'] ?? '';
                $arr = $soRow['transport_arrangement'] ?? ($soRow['cust_arr'] ?? '');
                if ($arr === 'customer_own_vehicle' && $d['transport_company'] === '') {
                    $d['transport_company'] = 'Buyer / customer arranged collection';
                }
                if (!empty($soRow['cust_notes']) && $d['notes'] === '') {
                    $d['notes'] = 'Customer transport notes: ' . $soRow['cust_notes'];
                }
            }
        }

        $displayItems = [];
        // If sales_order_id provided, pre-load its items as dispatch items
        if ($d['sales_order_id']) {
            $soItems = $model->salesOrderItemsForDispatch($d['sales_order_id']);
            foreach ($soItems as $soi) {
                $displayItems[] = [
                    'sales_order_item_id' => $soi['id'],
                    'product_id' => $soi['product_id'],
                    'product_name' => $soi['product_name'] ?? $soi['product_name_full'] ?? '',
                    'batch_id' => $soi['batch_id'] ?? 0,
                    'batch_number' => $soi['batch_number'] ?? '',
                    'expiry_date' => $soi['expiry_date'] ?? '',
                    'quantity_dispatched' => $soi['quantity_requested'] ?? 1,
                    'notes' => '',
                ];
            }
        }
        if (empty($displayItems)) {
            $displayItems = [['sales_order_item_id' => 0, 'product_id' => 0, 'product_name' => '', 'batch_id' => 0, 'batch_number' => '', 'expiry_date' => '', 'quantity_dispatched' => 1, 'notes' => '']];
        }

        $postedItems = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();

            foreach (['sales_order_id', 'customer_id', 'dispatch_date', 'dispatch_time', 'picked_by', 'checked_by', 'consignment_note', 'consignment_type', 'number_of_boxes', 'number_of_pallets', 'transport_company', 'driver_name', 'driver_company', 'vehicle_registration', 'collection_date', 'collection_reference', 'logger_details', 'handover_temperature', 'temperature_unit', 'seal_condition', 'signed_by_name', 'signed_at', 'status', 'notes', 'site_id'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['sales_order_id'] = (int)$d['sales_order_id'];
            $d['customer_id'] = (int)$d['customer_id'];
            $d['site_id'] = (int)$d['site_id'];
            $d['picked_by'] = $d['picked_by'] !== '' ? (int)$d['picked_by'] : null;
            $d['checked_by'] = $d['checked_by'] !== '' ? (int)$d['checked_by'] : null;
            $d['signed_at']=str_replace('T',' ',$d['signed_at']);

            // File upload for collection evidence
            $uploadedFilePath = $this->handleEvidenceUpload($errors);
            if ($uploadedFilePath) {
                $d['collection_evidence_file'] = $uploadedFilePath;
            }
            $signedFile=$this->handleEvidenceUpload($errors,'signed_consignment_file','SIGNED_CONSIGNMENT');
            if($signedFile)$d['signed_consignment_file']=$signedFile;
            $temperatureFile=$this->handleEvidenceUpload($errors,'temperature_evidence_file','TEMPERATURE_EVIDENCE');
            if($temperatureFile)$d['temperature_evidence_file']=$temperatureFile;

            // Parse items
            $soItemIds = $_POST['sales_order_item_id'] ?? [];
            $productIds = $_POST['product_id'] ?? [];
            $productNames = $_POST['product_name'] ?? [];
            $batchIds = $_POST['batch_id'] ?? [];
            $batchNumbers = $_POST['batch_number'] ?? [];
            $expiryDates = $_POST['expiry_date'] ?? [];
            $qtyDisp = $_POST['quantity_dispatched'] ?? [];
            $itemNotes = $_POST['item_notes'] ?? [];

            $postedItems = [];
            for ($i = 0; $i < count($productNames); $i++) {
                $pn = trim($productNames[$i] ?? '');
                $qty = (float)($qtyDisp[$i] ?? 0);
                $pid = (int)($productIds[$i] ?? 0);
                $bid = (int)($batchIds[$i] ?? 0);
                $bn = trim($batchNumbers[$i] ?? '');
                $ed = trim($expiryDates[$i] ?? '');
                $soItemId = (int)($soItemIds[$i] ?? 0);
                $inotes = trim($itemNotes[$i] ?? '');
                if ($pn === '' && $qty == 0) continue;
                $postedItems[] = [
                    'sales_order_item_id' => $soItemId ?: null,
                    'product_id' => $pid ?: null,
                    'product_name' => $pn,
                    'batch_id' => $bid ?: null,
                    'batch_number' => $bn ?: null,
                    'expiry_date' => $ed ?: null,
                    'quantity_dispatched' => $qty,
                    'notes' => $inotes,
                ];
            }

            // Validation
            if (!$d['customer_id']) $errors['customer_id'] = 'Customer is required.';
            if (!$d['site_id']) $errors['site_id'] = 'Site is required.';
            if (!$d['dispatch_date']) $errors['dispatch_date'] = 'Dispatch date required.';
            if (!isset(Dispatch::CREATE_STATUSES[$d['status'] ?? ''])) {
                $errors['status'] = 'Create status must be Draft or Ready. Use Advance on the view for Dispatched (e-sign + stock).';
            }
            if (empty($postedItems)) $errors['items'] = 'At least one line required.';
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
            foreach ($postedItems as $idx => $it) {
                if ($it['product_name'] === '') $errors["item_{$idx}_name"] = "Row " . ($idx+1) . ": product name required.";
                if ($it['quantity_dispatched'] <= 0) $errors["item_{$idx}_qty"] = "Row " . ($idx+1) . ": qty > 0 required.";
                if(!empty($it['sales_order_item_id'])){$remaining=$model->remainingForSalesOrderItem((int)$it['sales_order_item_id']);if($it['quantity_dispatched']>$remaining+0.0001)$errors["item_{$idx}_qty"]="Row ".($idx+1).": only {$remaining} remains on the customer order.";}
                if ($it['batch_id']) {
                    $bchk = $db->prepare("SELECT id, quantity_available, status, product_id, expiry_date FROM stock_batches WHERE id = ?");
                    $bchk->execute([$it['batch_id']]);
                    $brow = $bchk->fetch(\PDO::FETCH_ASSOC);
                    if (!$brow) {
                        $errors["item_{$idx}_batch"] = "Row " . ($idx+1) . ": batch not found.";
                    } elseif (!\App\Models\StockBatch::isOutboundSaleable($brow)) {
                        $st = (string)($brow['status'] ?? '?');
                        $errors["item_{$idx}_batch"] = "Row " . ($idx+1) . ": batch not saleable (status {$st}"
                            . (!empty($brow['expiry_date']) && $brow['expiry_date'] < date('Y-m-d') ? ', expired' : '')
                            . "). Quarantined / restricted stock cannot be bound to a dispatch.";
                    } elseif ((float)$brow['quantity_available'] < $it['quantity_dispatched'] && in_array($d['status'], ['ready','dispatched','collected','delivered'], true)) {
                        $errors["item_{$idx}_batch"] = "Row " . ($idx+1) . ": batch only has {$brow['quantity_available']} available, requested {$it['quantity_dispatched']}.";
                    }
                }
            }
            // GDP mandatory collection evidence if buyer-arranged and status dispatched
            if (in_array($d['status'], ['dispatched','collected','delivered'], true)) {
                if((int)$d['number_of_boxes']+(int)$d['number_of_pallets']<=0)$errors['number_of_boxes']='Record at least one box or pallet.';
                if (stripos($d['transport_company'] ?? '', 'buyer') !== false || stripos($d['transport_company'] ?? '', 'customer') !== false || stripos($d['driver_company'] ?? '', 'buyer') !== false) {
                    if (!$d['driver_name'] || !$d['collection_date']) {
                        $errors['driver_name'] = 'Driver name and collection date/time are mandatory when transport is buyer-arranged (GDP audit finding area).';
                    }
                }
            }
            if(in_array($d['status'],['collected','delivered'],true)){if($d['handover_temperature']==='')$errors['handover_temperature']='Handover temperature is required.';if(!$d['signed_by_name']||!$d['signed_at'])$errors['signed_by_name']='Signer name and signed date/time are required.';if(empty($d['signed_consignment_file']))$errors['signed_consignment_file']='Upload the signed consignment PDF/photo as proof.';}

            if (empty($errors)) {
                try {
                    $dispatchId = $model->create($d, $postedItems, (int)Session::get('user_id'));
                    $dispatchNumber = $db->query("SELECT dispatch_number FROM dispatches WHERE id = {$dispatchId}")->fetchColumn();
                    AuditService::created('Dispatch', "Created Dispatch {$dispatchNumber}", $dispatchId, 'dispatch', $d);
                    Session::flash('flash_success', "Dispatch {$dispatchNumber} created.");
                    $this->redirect('dispatch_view', ['id' => $dispatchId]);
                } catch (\Exception $e) {
                    $errors['db'] = 'Database error: ' . $e->getMessage();
                }
            }
        }

        $displayRows = !empty($postedItems) ? $postedItems : $displayItems;

        $this->render('dispatches/add', [
            'pageTitle' => 'New Dispatch',
            'breadcrumb' => [['label' => 'Dispatch', 'url' => \App\Core\Url::to('dispatches')], ['label' => 'New Dispatch']],
            'errors' => $errors,
            'd' => $d,
            'customers' => $customers,
            'eligibleSOs' => $eligibleSOs,
            'products' => $products,
            'availableBatches' => $availableBatches,
            'users' => $users,
            'sites' => $model->siteProfiles(),
            'displayItems' => $displayRows,
            'allowedStatuses' => array_keys(Dispatch::CREATE_STATUSES),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    public function editAction(): void
    {
        $this->requireAccess('dispatches', 'edit');
        $db = Database::connection();
        $id = (int)($_GET['id'] ?? 0);

        $model = new Dispatch();
        $disp = $model->find($id);
        if (!$disp) {
            Session::flash('flash_error', 'Dispatch not found.');
            $this->redirect('dispatches');
        }
        $this->requireSiteAccess(
            isset($disp['site_id']) && $disp['site_id'] !== null && $disp['site_id'] !== '' ? (int)$disp['site_id'] : null,
            'dispatches'
        );
        if (in_array($disp['status'], ['delivered', 'cancelled', 'void', 'dispatched', 'collected'], true)) {
            Session::flash('flash_error', "Cannot edit dispatch in status {$disp['status']}. Use Advance status on the view for collection/delivery.");
            $this->redirect('dispatch_view', ['id' => $id]);
        }

        $customers = $model->activeCustomers();
        $eligibleSOs = $model->eligibleSalesOrders();
        $products = $model->activeProducts();
        $availableBatches = $model->availableBatches();
        $users = $db->query("SELECT id, name FROM users ORDER BY name")->fetchAll();

        $errors = [];
        $d = $disp;
        $existingItems = $model->itemsRaw($id);
        $postedItems = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['sales_order_id', 'customer_id', 'dispatch_date', 'dispatch_time', 'picked_by', 'checked_by', 'consignment_note', 'consignment_type', 'number_of_boxes', 'number_of_pallets', 'transport_company', 'driver_name', 'driver_company', 'vehicle_registration', 'collection_date', 'collection_reference', 'logger_details', 'handover_temperature', 'temperature_unit', 'seal_condition', 'signed_by_name', 'signed_at', 'status', 'notes', 'site_id'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['sales_order_id'] = (int)$d['sales_order_id'];
            $d['customer_id'] = (int)$d['customer_id'];
            $d['site_id'] = (int)$d['site_id'];
            $d['signed_at']=str_replace('T',' ',$d['signed_at']);

            $uploadedFilePath = $this->handleEvidenceUpload($errors);
            if ($uploadedFilePath) {
                if (!empty($disp['collection_evidence_file'])) {
                    $oldFull = dirname(__DIR__, 2) . '/' . $disp['collection_evidence_file'];
                    // Retain superseded file bytes (Commercial Pilot P1.6 — no unlink).
                }
                $d['collection_evidence_file'] = $uploadedFilePath;
            } else {
                $d['collection_evidence_file'] = $disp['collection_evidence_file'];
            }
            foreach(['signed_consignment_file'=>'SIGNED_CONSIGNMENT','temperature_evidence_file'=>'TEMPERATURE_EVIDENCE'] as $field=>$prefix){
                $newFile=$this->handleEvidenceUpload($errors,$field,$prefix);
                $d[$field]=$newFile?:($disp[$field]??null);
            }

            $soItemIds = $_POST['sales_order_item_id'] ?? [];
            $productIds = $_POST['product_id'] ?? [];
            $productNames = $_POST['product_name'] ?? [];
            $batchIds = $_POST['batch_id'] ?? [];
            $batchNumbers = $_POST['batch_number'] ?? [];
            $expiryDates = $_POST['expiry_date'] ?? [];
            $qtyDisp = $_POST['quantity_dispatched'] ?? [];
            $itemNotes = $_POST['item_notes'] ?? [];

            $postedItems = [];
            for ($i = 0; $i < count($productNames); $i++) {
                $pn = trim($productNames[$i] ?? '');
                $qty = (float)($qtyDisp[$i] ?? 0);
                $pid = (int)($productIds[$i] ?? 0);
                $bid = (int)($batchIds[$i] ?? 0);
                $bn = trim($batchNumbers[$i] ?? '');
                $ed = trim($expiryDates[$i] ?? '');
                $soItemId = (int)($soItemIds[$i] ?? 0);
                $inotes = trim($itemNotes[$i] ?? '');
                if ($pn === '' && $qty == 0) continue;
                $postedItems[] = [
                    'sales_order_item_id' => $soItemId ?: null,
                    'product_id' => $pid ?: null,
                    'product_name' => $pn,
                    'batch_id' => $bid ?: null,
                    'batch_number' => $bn ?: null,
                    'expiry_date' => $ed ?: null,
                    'quantity_dispatched' => $qty,
                    'notes' => $inotes,
                ];
            }

            if (!$d['customer_id']) $errors['customer_id'] = 'Customer required.';
            if (!$d['site_id']) $errors['site_id'] = 'Site required.';
            if (!$d['dispatch_date']) $errors['dispatch_date'] = 'Dispatch date required.';
            if (!$model->isAllowedStatusChange((string)$disp['status'], (string)$d['status'], array_merge($disp, $d))) {
                $errors['status'] = 'Invalid status transition. Use Advance status on the view for forward steps.';
            }
            if (empty($postedItems)) $errors['items'] = 'At least one line required.';
            foreach ($postedItems as $idx => $it) {
                if ($it['product_name'] === '') {
                    $errors["item_{$idx}_name"] = "Row " . ($idx + 1) . ": product name required.";
                }
                if ($it['quantity_dispatched'] <= 0) {
                    $errors["item_{$idx}_qty"] = "Row " . ($idx + 1) . ": qty > 0 required.";
                }
                if (!empty($it['sales_order_item_id'])) {
                    $remaining = $model->remainingForSalesOrderItem((int)$it['sales_order_item_id'], $id);
                    if ($it['quantity_dispatched'] > $remaining + 0.0001) {
                        $errors["item_{$idx}_qty"] = "Row " . ($idx + 1) . ": only {$remaining} remains on the customer order.";
                    }
                }
                if (!empty($it['batch_id'])) {
                    $bchk = $db->prepare('SELECT id, quantity_available, status, expiry_date FROM stock_batches WHERE id = ?');
                    $bchk->execute([(int)$it['batch_id']]);
                    $brow = $bchk->fetch(\PDO::FETCH_ASSOC);
                    if (!$brow) {
                        $errors["item_{$idx}_batch"] = "Row " . ($idx + 1) . ": batch not found.";
                    } elseif (!\App\Models\StockBatch::isOutboundSaleable($brow)) {
                        $st = (string)($brow['status'] ?? '?');
                        $errors["item_{$idx}_batch"] = "Row " . ($idx + 1) . ": batch not saleable (status {$st}). Quarantined / restricted stock cannot be bound to a dispatch.";
                    } elseif ((float)$brow['quantity_available'] < $it['quantity_dispatched'] && in_array($d['status'], ['ready', 'dispatched', 'collected', 'delivered'], true)) {
                        $errors["item_{$idx}_batch"] = "Row " . ($idx + 1) . ": batch only has {$brow['quantity_available']} available, requested {$it['quantity_dispatched']}.";
                    }
                }
            }
            if(in_array($d['status'],['dispatched','collected','delivered'],true)&&((int)$d['number_of_boxes']+(int)$d['number_of_pallets']<=0))$errors['number_of_boxes']='Record at least one box or pallet.';
            if(in_array($d['status'],['collected','delivered'],true)){if($d['handover_temperature']==='')$errors['handover_temperature']='Handover temperature is required.';if(!$d['signed_by_name']||!$d['signed_at'])$errors['signed_by_name']='Signer name and signed date/time are required.';if(empty($d['signed_consignment_file']))$errors['signed_consignment_file']='Upload the signed consignment PDF/photo as proof.';}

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
                    $old = $disp;
                    $model->update($id, $d, $postedItems, (int)Session::get('user_id'));
                    AuditService::updated('Dispatch', "Updated Dispatch {$disp['dispatch_number']}", $id, 'dispatch', $old, $d);
                    Session::flash('flash_success', "Dispatch {$disp['dispatch_number']} updated.");
                    $this->redirect('dispatch_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }

        $displayRows = !empty($postedItems) ? $postedItems : array_map(function($it){
            return [
                'sales_order_item_id' => $it['sales_order_item_id'],
                'product_id' => $it['product_id'],
                'product_name' => $it['product_name'],
                'batch_id' => $it['batch_id'],
                'batch_number' => $it['batch_number'],
                'expiry_date' => $it['expiry_date'],
                'quantity_dispatched' => $it['quantity_dispatched'],
                'notes' => $it['notes'] ?? '',
            ];
        }, $existingItems);

        if (empty($displayRows)) $displayRows = [['sales_order_item_id'=>0,'product_id'=>0,'product_name'=>'','batch_id'=>0,'batch_number'=>'','expiry_date'=>'','quantity_dispatched'=>1,'notes'=>'']];

        $this->render('dispatches/edit', [
            'pageTitle' => 'Edit ' . $disp['dispatch_number'],
            'breadcrumb' => [
                ['label' => 'Dispatch', 'url' => \App\Core\Url::to('dispatches')],
                ['label' => $disp['dispatch_number'], 'url' => \App\Core\Url::to('dispatch_view', ['id' => $id])],
                ['label' => 'Edit'],
            ],
            'id' => $id,
            'disp' => $disp,
            'errors' => $errors,
            'd' => $d,
            'customers' => $customers,
            'eligibleSOs' => $eligibleSOs,
            'products' => $products,
            'availableBatches' => $availableBatches,
            'users' => $users,
            'sites' => $model->siteProfiles(),
            'displayItems' => $displayRows,
            'allowedStatuses' => array_unique(array_merge([(string)$disp['status']], $model->allowedNextStatuses((string)$disp['status'], $disp))),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    public function viewAction(): void
    {
        $this->requireAccess('dispatches', 'view');
        $id = (int)($_GET['id'] ?? 0);

        $model = new Dispatch();
        $disp = $model->findForView($id);
        if (!$disp) {
            Session::flash('flash_error', 'Dispatch not found.');
            $this->redirect('dispatches');
        }
        $this->requireSiteAccess(
            isset($disp['site_id']) && $disp['site_id'] !== null && $disp['site_id'] !== '' ? (int)$disp['site_id'] : null,
            'dispatches'
        );

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('dispatches', 'void');
            $ocModel = new \App\Models\OutboundCommunication();
            $ocId = (int)$_POST['void_id'];
            $oc = $ocModel->find($ocId);
            if (!$oc || (int)($oc['dispatch_id'] ?? 0) !== $id) {
                Session::flash('flash_error', 'Outbound communication not found for this dispatch.');
                $this->redirect('dispatch_view', ['id' => $id]);
            }
            $result = $ocModel->voidRecord($ocId, trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                AuditService::updated(
                    'Outbound Communication',
                    'Voided ' . ($oc['communication_number'] ?? ('#' . $ocId)),
                    $ocId,
                    'outbound_communication',
                    ['status' => $oc['status'] ?? null],
                    ['status' => 'void']
                );
                Session::flash('flash_success', 'Outbound communication voided (record retained).');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('dispatch_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $to = trim((string)$_POST['advance_status']);
            if ($to === 'dispatched') {
                $this->requireAccessAll('dispatches', ['release', 'sign']);
            } else {
                $this->requireAccess('dispatches', 'edit');
            }
            $auth = null;
            $extra = [];
            if (in_array($to, ['collected', 'delivered'], true)) {
                $extra['handover_temperature'] = trim((string)($_POST['handover_temperature'] ?? ''));
                $extra['signed_by_name'] = trim((string)($_POST['signed_by_name'] ?? ''));
                $extra['signed_at'] = trim((string)($_POST['signed_at'] ?? ''));
                $extra['seal_condition'] = trim((string)($_POST['seal_condition'] ?? ''));
            }
            if ($to === 'dispatched') {
                $payload = Dispatch::releaseCanonicalPayload($id, $disp, $model->itemsRaw($id));
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'mfa_code' => $_POST['mfa_code'] ?? null,
                    'record_type' => 'dispatch',
                    'record_id' => $id,
                    'approval_context' => 'Dispatch release ' . $disp['dispatch_number'] . ' → dispatched',
                    'meaning' => 'released',
                    'canonical_payload' => $payload,
                    'defer_write' => true,
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('dispatch_view', ['id' => $id]);
                }
                $extra['bound_esign'] = $auth;
            }
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'), $extra);
            if ($result['ok']) {
                AuditService::updated(
                    'Dispatch',
                    "Advanced Dispatch {$disp['dispatch_number']} {$result['from']} → {$result['to']}" . ($to === 'dispatched' ? ' (e-signed)' : ''),
                    $id,
                    'dispatch',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => $result['approval_id'] ?? null]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('dispatch_view', ['id' => $id]);
        }

        $items = $model->items($id);

        // Fetch linked stock batches for traceability
        $db = Database::connection();
        $batchTrace = [];
        if ($id) {
            $bt = $db->prepare("SELECT sb.*, p.name AS product_name FROM stock_batches sb LEFT JOIN products p ON p.id = sb.product_id WHERE sb.dispatch_id = ? ORDER BY sb.expiry_date");
            $bt->execute([$id]);
            $batchTrace = $bt->fetchAll();
        }

        // Also fetch sales order for context
        $salesOrder = null;
        if (!empty($disp['sales_order_id'])) {
            $soStmt = $db->prepare("SELECT * FROM sales_orders WHERE id = ?");
            $soStmt->execute([$disp['sales_order_id']]);
            $salesOrder = $soStmt->fetch();
        }

        $this->render('dispatches/view', [
            'pageTitle' => $disp['dispatch_number'],
            'breadcrumb' => [['label' => 'Dispatch', 'url' => \App\Core\Url::to('dispatches')], ['label' => $disp['dispatch_number']]],
            'id' => $id,
            'disp' => $disp,
            'items' => $items,
            'batchTrace' => $batchTrace,
            'salesOrder' => $salesOrder,
            'fulfillment' => $model->fulfillmentSummary($id),
            'consignmentDocuments' => $model->consignmentDocuments($id),
            'communications' => (new \App\Models\OutboundCommunication())->forDispatch($id),
            'nextStatuses' => $model->allowedNextStatuses((string)$disp['status'], $disp),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    public function consignmentIssueAction(): void
    {
        $this->requireAccess('dispatches','edit');
        if($_SERVER['REQUEST_METHOD']!=='POST') $this->redirect('dispatches');
        $this->verifyCsrf();
        $id=(int)($_GET['id']??0);$model=new Dispatch();
        $disp = $model->find($id);
        if (!$disp) {
            Session::flash('flash_error', 'Dispatch not found.');
            $this->redirect('dispatches');
        }
        $this->requireSiteAccess(
            isset($disp['site_id']) && $disp['site_id'] !== null && $disp['site_id'] !== '' ? (int)$disp['site_id'] : null,
            'dispatches'
        );
        try{$documentId=$model->issueConsignmentDocument($id,(int)Session::get('user_id'));AuditService::created('Consignment Document','Issued consignment document',$documentId,'consignment_document',['dispatch_id'=>$id]);$this->redirect('dispatch_consignment_document',['id'=>$documentId]);}
        catch(\Throwable $e){Session::flash('flash_error',$e->getMessage());$this->redirect('dispatch_view',['id'=>$id]);}
    }

    public function consignmentDocumentAction(): void
    {
        $this->requireAccess('dispatches','view');
        $id=(int)($_GET['id']??0);
        $model=new Dispatch();
        $document=$model->consignmentDocument($id);
        if(!$document){Session::flash('flash_error','Consignment document not found.');$this->redirect('dispatches');}
        $parentDisp = $model->find((int)($document['dispatch_id'] ?? 0));
        if (!$parentDisp) {
            Session::flash('flash_error', 'Linked dispatch not found.');
            $this->redirect('dispatches');
        }
        $this->requireSiteAccess(
            isset($parentDisp['site_id']) && $parentDisp['site_id'] !== null && $parentDisp['site_id'] !== '' ? (int)$parentDisp['site_id'] : null,
            'dispatches'
        );

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireAccess('dispatches', 'edit');
            $this->verifyCsrf();
            if (isset($_POST['advance_status'])) {
                $to = trim((string)$_POST['advance_status']);
                $result = $model->advanceConsignmentStatus($id, $to, (int)Session::get('user_id'));
                if ($result['ok']) {
                    AuditService::updated(
                        'Consignment Document',
                        "Advanced {$document['document_number']} {$result['from']} → {$result['to']}",
                        $id,
                        'consignment_document',
                        ['status' => $result['from']],
                        ['status' => $result['to']]
                    );
                    Session::flash('flash_success', $result['message']);
                } else {
                    Session::flash('flash_error', $result['message']);
                }
                $this->redirect('dispatch_consignment_document', ['id' => $id]);
            }
            if (isset($_POST['void_doc'])) {
                $this->requireAccess('dispatches', 'void');
                $reason = trim((string)($_POST['void_reason'] ?? ''));
                $result = $model->voidConsignmentDocument($id, $reason);
                Session::flash($result['ok'] ? 'flash_success' : 'flash_error', $result['message']);
                if ($result['ok']) {
                    $this->redirect('dispatch_view', ['id' => (int)$document['dispatch_id']]);
                }
                $this->redirect('dispatch_consignment_document', ['id' => $id]);
            }
        }

        $this->render('dispatches/consignment_document',[
            'pageTitle'=>$document['document_number'],
            'document'=>$document,
            'payload'=>$document['payload'],
            'nextStatuses'=>$model->allowedNextConsignmentStatuses((string)$document['status'], $document),
        ]);
    }

    private function handleEvidenceUpload(array &$errors,string $field='collection_evidence_file',string $prefix='DISP_EVIDENCE'): ?string
    {
        $upload = UploadHelper::store($field, 'dispatches', [
            'prefix' => preg_replace('/[^A-Z0-9_]/', '_', $prefix) ?: 'DISP_EVIDENCE',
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
