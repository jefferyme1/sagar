<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Models\GoodsReceiving;
use App\Services\AuditService;

/**
 * GoodsReceivingController - GDP Goods Receiving: turns Purchase Request into Batch/Stock
 * Spec: 06-orders-dispatch.md §6.4
 */
class GoodsReceivingController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('goods_receivings', 'view');
        $db = Database::connection();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('goods_receivings', 'void');
            $id = (int)$_POST['void_id'];
            $reason = trim((string)($_POST['void_reason'] ?? ''));
            $stmt = $db->prepare('SELECT * FROM goods_receivings WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$row) {
                Session::flash('flash_error', 'Record not found.');
                $this->redirect('goods_receivings');
            }
            try {
                \App\Services\RecordAuthorisationService::assert([
                    'module' => 'goods_receivings',
                    'action' => 'void',
                    'dual_site' => isset($row['from_site_id']) || isset($row['to_site_id']),
                ], $row);
            } catch (\RuntimeException $e) {
                Session::flash('flash_error', $e->getMessage());
                $this->redirect('goods_receivings');
            }
            $ref = (string)($row['receiving_number'] ?? ('#' . $id));
            $result = (new GoodsReceiving())->voidWithStockCompensation(
                $id,
                $reason,
                (int)Session::get('user_id', 0)
            );
            if ($result['ok']) {
                Session::flash('flash_success', $result['message'] ?: "Goods Receiving {$ref} voided. Record retained for audit.");
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('goods_receivings');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled for goods receiving. Use Void with a mandatory reason.');
            $this->redirect('goods_receivings');
        }

        $model = new GoodsReceiving();

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('goods_receivings', 'export');
            $rows = $model->exportRows([
                'q' => trim($_GET['q'] ?? ''),
                'supplier_id' => (int)($_GET['supplier_id'] ?? 0),
                'purchase_request_id' => (int)($_GET['purchase_request_id'] ?? 0),
                'status' => trim($_GET['status'] ?? ''),
                'date_from' => trim($_GET['date_from'] ?? ''),
                'date_to' => trim($_GET['date_to'] ?? ''),
                'site_id' => (int)($_GET['site_id'] ?? 0),
            ]);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="goods_receivings_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['ID', 'GRN Number', 'Purchase Request', 'Supplier', 'Site', 'Received Date', 'Status', 'Invoice Ref', 'Total Qty Received']);
            foreach ($rows as $r) {
                // Calculate total qty received for this GRN
                $qtyStmt = $db->prepare("SELECT COALESCE(SUM(quantity_received),0) FROM goods_receiving_items WHERE goods_receiving_id = ?");
                $qtyStmt->execute([$r['id']]);
                $totalQty = $qtyStmt->fetchColumn();
                fputcsv($fh, [
                    $r['id'], $r['receiving_number'], $r['purchase_request_number'] ?? '', $r['supplier_name'] ?? '',
                    $r['site_name'] ?? '', $r['received_date'], $r['status'], $r['supplier_invoice_reference'] ?? '', $totalQty
                ]);
            }
            fclose($fh);
            exit;
        }

        $q = trim($_GET['q'] ?? '');
        $supplierFilter = (int)($_GET['supplier_id'] ?? 0);
        $prFilter = (int)($_GET['purchase_request_id'] ?? 0);
        $status = trim($_GET['status'] ?? '');
        $dateFrom = trim($_GET['date_from'] ?? '');
        $dateTo = trim($_GET['date_to'] ?? '');
        $siteFilter = (int)($_GET['site_id'] ?? 0);
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;

        $result = $model->paginate([
            'q' => $q,
            'supplier_id' => $supplierFilter ?: '',
            'purchase_request_id' => $prFilter ?: '',
            'status' => $status,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'site_id' => $siteFilter ?: '',
        ], $page, $perPage);

        $pag = paginate($result['total'], $perPage, $page, '');
        $suppliers = $db->query("SELECT id, company_name FROM suppliers ORDER BY company_name")->fetchAll();
        $purchaseRequests = $db->query("SELECT id, request_number FROM purchase_requests ORDER BY order_date DESC LIMIT 100")->fetchAll();
        $kpis = $model->kpis();
        $sites = $model->siteProfiles();

        $this->render('goods_receivings/index', [
            'pageTitle' => 'Goods Receiving',
            'breadcrumb' => [['label' => 'Goods Receiving']],
            'receivings' => $result['rows'],
            'total' => $result['total'],
            'pag' => $pag,
            'suppliers' => $suppliers,
            'purchaseRequests' => $purchaseRequests,
            'sites' => $sites,
            'q' => $q,
            'supplierFilter' => $supplierFilter,
            'prFilter' => $prFilter,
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
        $this->requireAccess('goods_receivings', 'create');
        $db = Database::connection();
        $errors = [];

        $model = new GoodsReceiving();
        $suppliers = $model->activeSuppliers();
        $eligiblePRs = $model->eligiblePurchaseRequests();
        $users = $db->query("SELECT id, name FROM users ORDER BY name")->fetchAll();

        $d = [
            'purchase_request_id' => (int)($_GET['purchase_request_id'] ?? 0),
            'supplier_id' => (int)($_GET['supplier_id'] ?? 0),
            'received_date' => date('Y-m-d'),
            'received_by' => Session::get('user_id') ?? '',
            'supplier_invoice_reference' => '',
            'status' => 'draft',
            'discrepancy_notes' => '',
            'notes' => '',
            'site_id' => \App\Helpers\Auth::primarySiteId() ?? 0,
        ];

        // If PR pre-selected, auto-fill supplier
        if ($d['purchase_request_id']) {
            $prStmt = $db->prepare("SELECT * FROM purchase_requests WHERE id = ?");
            $prStmt->execute([$d['purchase_request_id']]);
            $prRow = $prStmt->fetch();
            if ($prRow) {
                $d['supplier_id'] = (int)$prRow['supplier_id'];
            }
        }

        $displayItems = [];
        if ($d['purchase_request_id']) {
            $prItems = $model->purchaseRequestItemsForReceiving($d['purchase_request_id']);
            foreach ($prItems as $pri) {
                $displayItems[] = [
                    'purchase_request_item_id' => $pri['id'],
                    'product_id' => $pri['product_id'],
                    'product_name' => $pri['product_name'] ?? $pri['product_name_full'] ?? '',
                    'batch_number' => '',
                    'expiry_date' => '',
                    'quantity_ordered' => $pri['quantity_ordered'],
                    'quantity_received' => $pri['quantity_ordered'], // default to ordered
                    'quantity_accepted' => $pri['quantity_ordered'],
                    'quantity_rejected' => 0,
                    'rejection_reason' => '',
                    'storage_location' => 'Ambient Shelf A1',
                    'notes' => '',
                ];
            }
        }
        if (empty($displayItems)) {
            $displayItems = [[
                'purchase_request_item_id' => 0,
                'product_id' => 0,
                'product_name' => '',
                'batch_number' => '',
                'expiry_date' => '',
                'quantity_ordered' => 1,
                'quantity_received' => 1,
                'quantity_accepted' => 1,
                'quantity_rejected' => 0,
                'rejection_reason' => '',
                'storage_location' => 'Ambient Shelf A1',
                'notes' => '',
            ]];
        }

        $postedItems = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();

            foreach (['purchase_request_id', 'supplier_id', 'received_date', 'received_by', 'supplier_invoice_reference', 'status', 'discrepancy_notes', 'notes', 'site_id'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['purchase_request_id'] = (int)$d['purchase_request_id'];
            $d['supplier_id'] = (int)$d['supplier_id'];
            $d['site_id'] = (int)$d['site_id'];
            $d['received_by'] = $d['received_by'] !== '' ? (int)$d['received_by'] : null;

            $prItemIds = $_POST['purchase_request_item_id'] ?? [];
            $productIds = $_POST['product_id'] ?? [];
            $productNames = $_POST['product_name'] ?? [];
            $batchNumbers = $_POST['batch_number'] ?? [];
            $expiryDates = $_POST['expiry_date'] ?? [];
            $qtyOrdered = $_POST['quantity_ordered'] ?? [];
            $qtyReceived = $_POST['quantity_received'] ?? [];
            $qtyAccepted = $_POST['quantity_accepted'] ?? [];
            $qtyRejected = $_POST['quantity_rejected'] ?? [];
            $rejectionReasons = $_POST['rejection_reason'] ?? [];
            $storageLocations = $_POST['storage_location'] ?? [];
            $itemNotes = $_POST['item_notes'] ?? [];

            $postedItems = [];
            for ($i = 0; $i < count($productNames); $i++) {
                $pn = trim($productNames[$i] ?? '');
                $bn = trim($batchNumbers[$i] ?? '');
                $ed = trim($expiryDates[$i] ?? '');
                $qo = (float)($qtyOrdered[$i] ?? 0);
                $qr = (float)($qtyReceived[$i] ?? 0);
                $qa = (float)($qtyAccepted[$i] ?? 0);
                $qrej = (float)($qtyRejected[$i] ?? 0);
                $pid = (int)($productIds[$i] ?? 0);
                $prItemId = (int)($prItemIds[$i] ?? 0);
                $rejReason = trim($rejectionReasons[$i] ?? '');
                $storLoc = trim($storageLocations[$i] ?? '');
                $inotes = trim($itemNotes[$i] ?? '');
                if ($pn === '' && $qr == 0) continue;
                $postedItems[] = [
                    'purchase_request_item_id' => $prItemId ?: null,
                    'product_id' => $pid ?: null,
                    'product_name' => $pn,
                    'batch_number' => $bn,
                    'expiry_date' => $ed,
                    'quantity_ordered' => $qo,
                    'quantity_received' => $qr,
                    'quantity_accepted' => $qa,
                    'quantity_rejected' => $qrej,
                    'rejection_reason' => $rejReason,
                    'storage_location' => $storLoc,
                    'notes' => $inotes,
                ];
            }

            if (!$d['purchase_request_id']) $errors['purchase_request_id'] = 'Purchase Request is required.';
            if (!$d['supplier_id']) $errors['supplier_id'] = 'Supplier is required.';
            if (!$d['site_id']) $errors['site_id'] = 'Site is required.';
            if (!$d['received_date']) $errors['received_date'] = 'Received date required.';
            if (!isset(GoodsReceiving::CREATE_STATUSES[$d['status'] ?? ''])) {
                $errors['status'] = 'Create status must be Draft or Inspected. Use Advance on the view for Accepted (e-sign).';
            }
            if (empty($postedItems)) $errors['items'] = 'At least one line required.';
            foreach ($postedItems as $idx => $it) {
                if ($it['product_name'] === '') $errors["item_{$idx}_name"] = "Row " . ($idx+1) . ": product name required.";
                if ($it['batch_number'] === '') $errors["item_{$idx}_batch"] = "Row " . ($idx+1) . ": batch number required for GDP traceability.";
                if ($it['expiry_date'] === '') $errors["item_{$idx}_expiry"] = "Row " . ($idx+1) . ": expiry date required.";
                if ($it['quantity_received'] <= 0) $errors["item_{$idx}_qty"] = "Row " . ($idx+1) . ": quantity received > 0 required.";
                if ($it['quantity_accepted'] + $it['quantity_rejected'] != $it['quantity_received']) {
                    // Allow but warn? For strict GDP, accepted + rejected must equal received
                    $errors["item_{$idx}_qty_match"] = "Row " . ($idx+1) . ": accepted + rejected must equal received ({$it['quantity_received']}).";
                }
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
                    $receivingId = $model->create($d, $postedItems, (int)Session::get('user_id'));
                    $receivingNumber = $db->query("SELECT receiving_number FROM goods_receivings WHERE id = {$receivingId}")->fetchColumn();
                    \App\Services\TradeCaseLinker::linkDocument(
                        'goods_receivings',
                        (int)$receivingId,
                        'goods_receiving',
                        null,
                        (int)($d['purchase_request_id'] ?? 0) ?: null,
                        'supporting',
                        (int)Session::get('user_id')
                    );
                    AuditService::created('Goods Receiving', "Created GRN {$receivingNumber}", $receivingId, 'goods_receiving', $d);
                    Session::flash('flash_success', "Goods Receiving {$receivingNumber} created.");
                    $this->redirect('goods_receiving_view', ['id' => $receivingId]);
                } catch (\Exception $e) {
                    $errors['db'] = 'Database error: ' . $e->getMessage();
                }
            }
        }

        $displayRows = !empty($postedItems) ? $postedItems : $displayItems;

        $this->render('goods_receivings/add', [
            'pageTitle' => 'New Goods Receiving',
            'breadcrumb' => [['label' => 'Goods Receiving', 'url' => \App\Core\Url::to('goods_receivings')], ['label' => 'New GRN']],
            'errors' => $errors,
            'd' => $d,
            'suppliers' => $suppliers,
            'eligiblePRs' => $eligiblePRs,
            'users' => $users,
            'sites' => $model->siteProfiles(),
            'displayItems' => $displayRows,
            'allowedStatuses' => array_keys(GoodsReceiving::CREATE_STATUSES),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    public function editAction(): void
    {
        $this->requireAccess('goods_receivings', 'edit');
        $db = Database::connection();
        $id = (int)($_GET['id'] ?? 0);

        $model = new GoodsReceiving();
        $gr = $model->find($id);
        if (!$gr) {
            Session::flash('flash_error', 'Goods Receiving not found.');
            $this->redirect('goods_receivings');
        }
        $this->requireSiteAccess(
            isset($gr['site_id']) && $gr['site_id'] !== null && $gr['site_id'] !== '' ? (int)$gr['site_id'] : null,
            'goods_receivings'
        );
        if (in_array($gr['status'], ['accepted', 'inspected', 'quarantined', 'rejected', 'void'], true)) {
            Session::flash('flash_error', 'This GRN is locked to protect batch provenance. Use Advance status on the view for forward steps, or Void.');
            $this->redirect('goods_receiving_view', ['id' => $id]);
        }

        $suppliers = $model->activeSuppliers();
        $eligiblePRs = $model->eligiblePurchaseRequests();
        $users = $db->query("SELECT id, name FROM users ORDER BY name")->fetchAll();

        $errors = [];
        $d = $gr;
        $existingItems = $model->itemsRaw($id);
        $postedItems = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['purchase_request_id','supplier_id','received_date','received_by','supplier_invoice_reference','status','discrepancy_notes','notes','site_id'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['purchase_request_id'] = (int)$d['purchase_request_id'];
            $d['supplier_id'] = (int)$d['supplier_id'];
            $d['site_id'] = (int)$d['site_id'];

            $prItemIds = $_POST['purchase_request_item_id'] ?? [];
            $productIds = $_POST['product_id'] ?? [];
            $productNames = $_POST['product_name'] ?? [];
            $batchNumbers = $_POST['batch_number'] ?? [];
            $expiryDates = $_POST['expiry_date'] ?? [];
            $qtyOrdered = $_POST['quantity_ordered'] ?? [];
            $qtyReceived = $_POST['quantity_received'] ?? [];
            $qtyAccepted = $_POST['quantity_accepted'] ?? [];
            $qtyRejected = $_POST['quantity_rejected'] ?? [];
            $rejectionReasons = $_POST['rejection_reason'] ?? [];
            $storageLocations = $_POST['storage_location'] ?? [];
            $itemNotes = $_POST['item_notes'] ?? [];

            $postedItems = [];
            for ($i = 0; $i < count($productNames); $i++) {
                $pn = trim($productNames[$i] ?? '');
                $bn = trim($batchNumbers[$i] ?? '');
                $ed = trim($expiryDates[$i] ?? '');
                $qo = (float)($qtyOrdered[$i] ?? 0);
                $qr = (float)($qtyReceived[$i] ?? 0);
                $qa = (float)($qtyAccepted[$i] ?? 0);
                $qrej = (float)($qtyRejected[$i] ?? 0);
                $pid = (int)($productIds[$i] ?? 0);
                $prItemId = (int)($prItemIds[$i] ?? 0);
                $rejReason = trim($rejectionReasons[$i] ?? '');
                $storLoc = trim($storageLocations[$i] ?? '');
                $inotes = trim($itemNotes[$i] ?? '');
                if ($pn === '' && $qr == 0) continue;
                $postedItems[] = [
                    'purchase_request_item_id' => $prItemId ?: null,
                    'product_id' => $pid ?: null,
                    'product_name' => $pn,
                    'batch_number' => $bn,
                    'expiry_date' => $ed,
                    'quantity_ordered' => $qo,
                    'quantity_received' => $qr,
                    'quantity_accepted' => $qa,
                    'quantity_rejected' => $qrej,
                    'rejection_reason' => $rejReason,
                    'storage_location' => $storLoc,
                    'notes' => $inotes,
                ];
            }

            if (!$d['purchase_request_id']) $errors['purchase_request_id'] = 'Purchase Request required.';
            if (!$d['supplier_id']) $errors['supplier_id'] = 'Supplier required.';
            if (!$d['site_id']) $errors['site_id'] = 'Site required.';
            if (!$d['received_date']) $errors['received_date'] = 'Received date required.';
            if (!$model->isAllowedStatusChange((string)$gr['status'], (string)$d['status'], array_merge($gr, $d))) {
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
                    $old = $gr;
                    $model->update($id, $d, $postedItems, (int)Session::get('user_id'));
                    AuditService::updated('Goods Receiving', "Updated GRN {$gr['receiving_number']}", $id, 'goods_receiving', $old, $d);
                    Session::flash('flash_success', "Goods Receiving {$gr['receiving_number']} updated.");
                    $this->redirect('goods_receiving_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }

        $displayRows = !empty($postedItems) ? $postedItems : array_map(function($it){
            return [
                'purchase_request_item_id' => $it['purchase_request_item_id'],
                'product_id' => $it['product_id'],
                'product_name' => $it['product_name'],
                'batch_number' => $it['batch_number'],
                'expiry_date' => $it['expiry_date'],
                'quantity_ordered' => $it['quantity_ordered'],
                'quantity_received' => $it['quantity_received'],
                'quantity_accepted' => $it['quantity_accepted'],
                'quantity_rejected' => $it['quantity_rejected'],
                'rejection_reason' => $it['rejection_reason'] ?? '',
                'storage_location' => $it['storage_location'] ?? '',
                'notes' => $it['notes'] ?? '',
            ];
        }, $existingItems);

        if (empty($displayRows)) $displayRows = [[
            'purchase_request_item_id'=>0,'product_id'=>0,'product_name'=>'','batch_number'=>'','expiry_date'=>'',
            'quantity_ordered'=>1,'quantity_received'=>1,'quantity_accepted'=>1,'quantity_rejected'=>0,
            'rejection_reason'=>'','storage_location'=>'Ambient Shelf A1','notes'=>''
        ]];

        $this->render('goods_receivings/edit', [
            'pageTitle' => 'Edit ' . $gr['receiving_number'],
            'breadcrumb' => [
                ['label' => 'Goods Receiving', 'url' => \App\Core\Url::to('goods_receivings')],
                ['label' => $gr['receiving_number'], 'url' => \App\Core\Url::to('goods_receiving_view', ['id' => $id])],
                ['label' => 'Edit'],
            ],
            'id' => $id,
            'gr' => $gr,
            'errors' => $errors,
            'd' => $d,
            'suppliers' => $suppliers,
            'eligiblePRs' => $eligiblePRs,
            'users' => $users,
            'sites' => $model->siteProfiles(),
            'displayItems' => $displayRows,
            'allowedStatuses' => array_unique(array_merge([(string)$gr['status']], $model->allowedNextStatuses((string)$gr['status'], $gr))),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    public function viewAction(): void
    {
        $this->requireAccess('goods_receivings', 'view');
        $id = (int)($_GET['id'] ?? 0);

        $model = new GoodsReceiving();
        $gr = $model->findForView($id);
        if (!$gr) {
            Session::flash('flash_error', 'Goods Receiving not found.');
            $this->redirect('goods_receivings');
        }
        $this->requireSiteAccess(
            isset($gr['site_id']) && $gr['site_id'] !== null && $gr['site_id'] !== '' ? (int)$gr['site_id'] : null,
            'goods_receivings'
        );

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $to = trim((string)$_POST['advance_status']);
            if ($to === 'accepted') {
                $this->requireAccessAll('goods_receivings', ['approve', 'sign']);
            } else {
                $this->requireAccess('goods_receivings', 'edit');
            }
            $auth = null;
            $extra = [];
            if ($to === 'accepted') {
                $payload = GoodsReceiving::acceptCanonicalPayload($id, $gr, $model->itemsRaw($id));
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'mfa_code' => $_POST['mfa_code'] ?? null,
                    'record_type' => 'goods_receiving',
                    'record_id' => $id,
                    'approval_context' => 'GRN accept ' . $gr['receiving_number'] . ' → accepted',
                    'meaning' => 'approved',
                    'canonical_payload' => $payload,
                    'defer_write' => true,
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('goods_receiving_view', ['id' => $id]);
                }
                $extra['bound_esign'] = $auth;
            }
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'), $extra);
            if ($result['ok']) {
                AuditService::updated(
                    'Goods Receiving',
                    "Advanced GRN {$gr['receiving_number']} {$result['from']} → {$result['to']}" . ($to === 'accepted' ? ' (e-signed)' : ''),
                    $id,
                    'goods_receiving',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => $result['approval_id'] ?? null]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('goods_receiving_view', ['id' => $id]);
        }

        $items = $model->items($id);

        // Fetch linked stock batches created via this GRN (by notes containing receiving number)
        $db = Database::connection();
        $batchTrace = [];
        $stmt = $db->prepare("SELECT sb.*, p.name AS product_name FROM stock_batches sb LEFT JOIN products p ON p.id = sb.product_id WHERE sb.notes LIKE ? ORDER BY sb.expiry_date");
        $stmt->execute(["%{$gr['receiving_number']}%"]);
        $batchTrace = $stmt->fetchAll();

        $this->render('goods_receivings/view', [
            'pageTitle' => $gr['receiving_number'],
            'breadcrumb' => [['label' => 'Goods Receiving', 'url' => \App\Core\Url::to('goods_receivings')], ['label' => $gr['receiving_number']]],
            'id' => $id,
            'gr' => $gr,
            'items' => $items,
            'batchTrace' => $batchTrace,
            'nextStatuses' => $model->allowedNextStatuses((string)$gr['status'], $gr),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }
}
