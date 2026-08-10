<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Models\Delivery;

class DeliveryController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('deliveries', 'view');
        $db = Database::connection();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('deliveries', 'deliveries', 'Delivery', 'delivery', 'delivery_reference', 'deliveries');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            Session::flash('flash_error', 'Hard delete is disabled. Use Void with a mandatory reason (legacy Deliveries are otherwise read-only).');
            $this->redirect('deliveries');
        }

        $validStatuses = array_keys(array_diff_key(Delivery::STATUSES, ['void' => true]));

        $status     = trim($_GET['status'] ?? '');
        $suppFilter = (int)($_GET['supplier_id'] ?? 0);
        $dateFrom   = trim($_GET['date_from'] ?? '');
        $dateTo     = trim($_GET['date_to'] ?? '');
        $page       = max(1, (int)($_GET['page'] ?? 1));
        $perPage    = 20;

        $model  = new Delivery();
        $result = $model->paginate([
            'status'      => in_array($status, $validStatuses, true) ? $status : '',
            'supplier_id' => $suppFilter,
            'date_from'   => $dateFrom,
            'date_to'     => $dateTo,
        ], $page, $perPage);

        $pag = paginate($result['total'], $perPage, $page, '');

        $suppliers = $db->query("SELECT id, company_name FROM suppliers ORDER BY company_name")->fetchAll();

        $this->render('deliveries/index', [
            'pageTitle'     => 'Deliveries',
            'breadcrumb'    => [['label' => 'Deliveries']],
            'deliveries'    => $result['rows'],
            'total'         => $result['total'],
            'pag'           => $pag,
            'suppliers'     => $suppliers,
            'validStatuses' => $validStatuses,
            'status'        => $status,
            'suppFilter'    => $suppFilter,
            'dateFrom'      => $dateFrom,
            'dateTo'        => $dateTo,
            'page'          => $page,
            'perPage'       => $perPage,
        ]);
    }

    public function addAction(): void
    {
        Session::flash('flash_error', 'Legacy Deliveries are read-only. Use Goods Receiving.');
        $this->redirect('goods_receivings');
        $this->requireAccess('deliveries', 'create');
        $db = Database::connection();
        $errors = [];

        $suppliers = $db->query("SELECT id, company_name FROM suppliers WHERE status='active' ORDER BY company_name")->fetchAll();
        $products  = $db->query("SELECT id, name, sku FROM products WHERE status='active' ORDER BY name")->fetchAll();
        $users     = $db->query("SELECT id, name FROM users ORDER BY name")->fetchAll();
        $poList    = $db->query("SELECT id, po_number FROM purchase_orders WHERE status NOT IN ('received','cancelled') ORDER BY po_number DESC")->fetchAll();

        $d = [
            'supplier_id'               => (int)($_GET['supplier_id'] ?? 0),
            'purchase_order_id'         => (int)($_GET['po_id'] ?? 0),
            'delivery_date'             => date('Y-m-d'),
            'received_by'               => Session::get('user_id') ?? '',
            'carrier'                   => '',
            'status'                    => 'arrived',
            'was_cold_chain_maintained' => '',
            'cold_chain_notes'          => '',
            'notes'                     => '',
            'document_reference'       => '',
        ];
        $postedItems = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['supplier_id','purchase_order_id','delivery_date','received_by','carrier','status','was_cold_chain_maintained','cold_chain_notes','notes','document_reference'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['supplier_id']       = (int)$d['supplier_id'];
            $d['purchase_order_id'] = (int)$d['purchase_order_id'];

            $productIds   = $_POST['product_id']              ?? [];
            $productNames = $_POST['product_name']             ?? [];
            $batchNos     = $_POST['batch_number']             ?? [];
            $expiries     = $_POST['expiry_date']              ?? [];
            $qtyExp       = $_POST['quantity_expected']        ?? [];
            $qtyRec       = $_POST['quantity_received']        ?? [];
            $qtyRej       = $_POST['quantity_rejected']        ?? [];
            $rejReasons   = $_POST['rejection_reason']         ?? [];
            $tempArrival  = $_POST['temperature_on_arrival']   ?? [];

            $postedItems = [];
            for ($i = 0; $i < count($productNames); $i++) {
                $pn = trim($productNames[$i] ?? '');
                if ($pn === '' && !($productIds[$i] ?? 0)) continue;
                $postedItems[] = [
                    'product_id' => (int)($productIds[$i] ?? 0),
                    'pn'         => $pn,
                    'batch'      => trim($batchNos[$i] ?? ''),
                    'expiry'     => trim($expiries[$i] ?? ''),
                    'qty_exp'    => (float)($qtyExp[$i] ?? 0),
                    'qty_rec'    => (float)($qtyRec[$i] ?? 0),
                    'qty_rej'    => (float)($qtyRej[$i] ?? 0),
                    'rej_reason' => trim($rejReasons[$i] ?? ''),
                    'temp'       => trim($tempArrival[$i] ?? ''),
                ];
            }

            if (!$d['supplier_id'])   $errors['supplier_id']   = 'Supplier required.';
            if (!$d['delivery_date']) $errors['delivery_date'] = 'Delivery date required.';
            if (empty($postedItems))  $errors['items']         = 'At least one line item required.';

            if (empty($errors)) {
                $db->beginTransaction();
                try {
                    $model = new Delivery();
                    $delId = $model->create($d, $postedItems);
                    $refNum = $db->query("SELECT delivery_reference FROM deliveries WHERE id = {$delId}")->fetchColumn();
                    $db->commit();

                    $this->logActivity('CREATE', 'Deliveries', "Recorded delivery {$refNum} (ID {$delId}) from supplier ID {$d['supplier_id']}", [
                        'record_id' => $delId, 'record_type' => 'delivery', 'retention_flag' => 1,
                    ]);
                    Session::flash('flash_success', "Delivery {$refNum} recorded.");
                    $this->redirect('delivery_view', ['id' => $delId]);
                } catch (\Exception $e) {
                    $db->rollBack();
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }

        $initItems = !empty($postedItems) ? $postedItems : [[
            'product_id' => 0, 'pn' => '', 'batch' => '', 'expiry' => '',
            'qty_exp' => 0, 'qty_rec' => 0, 'qty_rej' => 0, 'rej_reason' => '', 'temp' => '',
        ]];

        $this->render('deliveries/add', [
            'pageTitle'  => 'New Delivery',
            'breadcrumb' => [['label' => 'Deliveries', 'url' => \App\Core\Url::to('deliveries')], ['label' => 'New Delivery']],
            'errors'     => $errors,
            'd'          => $d,
            'suppliers'  => $suppliers,
            'products'   => $products,
            'users'      => $users,
            'poList'     => $poList,
            'initItems'  => $initItems,
        ]);
    }

    public function editAction(): void
    {
        Session::flash('flash_error', 'Legacy Deliveries are read-only. Use Goods Receiving.');
        $id = (int)($_GET['id'] ?? 0);
        if ($id) {
            $this->redirect('delivery_view', ['id' => $id]);
        }
        $this->redirect('deliveries');
        $this->requireAccess('deliveries', 'edit');
        $db = Database::connection();
        $id = (int)($_GET['id'] ?? 0);

        $model = new Delivery();
        $del   = $model->find($id);
        if (!$del) {
            Session::flash('flash_error', 'Delivery not found.');
            $this->redirect('deliveries');
        }
        if (in_array($del['status'], ['accepted', 'rejected'], true)) {
            Session::flash('flash_error', 'Cannot edit an accepted or rejected delivery.');
            $this->redirect('delivery_view', ['id' => $id]);
        }

        $suppliers = $db->query("SELECT id, company_name FROM suppliers WHERE status='active' ORDER BY company_name")->fetchAll();
        $products  = $db->query("SELECT id, name, sku FROM products WHERE status='active' ORDER BY name")->fetchAll();
        $users     = $db->query("SELECT id, name FROM users ORDER BY name")->fetchAll();
        $poList    = $db->query("SELECT id, po_number FROM purchase_orders WHERE status NOT IN ('received','cancelled') ORDER BY po_number DESC")->fetchAll();

        $errors = [];
        $d = $del;
        $existingItems = $model->itemsRaw($id);
        $postedItems = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['supplier_id','purchase_order_id','delivery_date','received_by','carrier','status','was_cold_chain_maintained','cold_chain_notes','notes','document_reference'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['supplier_id'] = (int)$d['supplier_id'];

            $productIds  = $_POST['product_id']            ?? [];
            $productNames= $_POST['product_name']           ?? [];
            $batchNos    = $_POST['batch_number']            ?? [];
            $expiries    = $_POST['expiry_date']             ?? [];
            $qtyExp      = $_POST['quantity_expected']       ?? [];
            $qtyRec      = $_POST['quantity_received']       ?? [];
            $qtyRej      = $_POST['quantity_rejected']       ?? [];
            $rejReasons  = $_POST['rejection_reason']        ?? [];
            $tempArrival = $_POST['temperature_on_arrival']  ?? [];

            $postedItems = [];
            for ($i = 0; $i < count($productNames); $i++) {
                $pn = trim($productNames[$i] ?? '');
                if ($pn === '' && !($productIds[$i] ?? 0)) continue;
                $postedItems[] = [
                    'product_id' => (int)($productIds[$i] ?? 0),
                    'pn'         => $pn,
                    'batch'      => trim($batchNos[$i] ?? ''),
                    'expiry'     => trim($expiries[$i] ?? ''),
                    'qty_exp'    => (float)($qtyExp[$i] ?? 0),
                    'qty_rec'    => (float)($qtyRec[$i] ?? 0),
                    'qty_rej'    => (float)($qtyRej[$i] ?? 0),
                    'rej_reason' => trim($rejReasons[$i] ?? ''),
                    'temp'       => trim($tempArrival[$i] ?? ''),
                ];
            }

            if (!$d['supplier_id'])   $errors['supplier_id']   = 'Supplier required.';
            if (!$d['delivery_date']) $errors['delivery_date'] = 'Delivery date required.';
            if (empty($postedItems))  $errors['items']         = 'At least one item required.';

            if (empty($errors)) {
                $db->beginTransaction();
                try {
                    $model->update($id, $d, $postedItems, $del);
                    $db->commit();

                    $this->logActivity('UPDATE', 'Deliveries', "Updated delivery {$del['delivery_reference']} (ID {$id})", [
                        'record_id' => $id, 'record_type' => 'delivery', 'old_values' => $del, 'retention_flag' => 1,
                    ]);
                    Session::flash('flash_success', "Delivery {$del['delivery_reference']} updated.");
                    $this->redirect('delivery_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $db->rollBack();
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }

        $displayItems = !empty($postedItems) ? $postedItems : array_map(fn($i) => [
            'product_id' => $i['product_id'], 'pn' => $i['product_name'], 'batch' => $i['batch_number'],
            'expiry' => $i['expiry_date'], 'qty_exp' => $i['quantity_expected'], 'qty_rec' => $i['quantity_received'],
            'qty_rej' => $i['quantity_rejected'], 'rej_reason' => $i['rejection_reason'], 'temp' => $i['temperature_on_arrival'],
        ], $existingItems);
        if (empty($displayItems)) {
            $displayItems = [[
                'product_id' => 0, 'pn' => '', 'batch' => '', 'expiry' => '',
                'qty_exp' => 0, 'qty_rec' => 0, 'qty_rej' => 0, 'rej_reason' => '', 'temp' => '',
            ]];
        }

        $this->render('deliveries/edit', [
            'pageTitle'     => 'Edit ' . $del['delivery_reference'],
            'breadcrumb'    => [
                ['label' => 'Deliveries', 'url' => \App\Core\Url::to('deliveries')],
                ['label' => $del['delivery_reference'], 'url' => \App\Core\Url::to('delivery_view', ['id' => $id])],
                ['label' => 'Edit'],
            ],
            'id'            => $id,
            'del'           => $del,
            'errors'        => $errors,
            'd'             => $d,
            'suppliers'     => $suppliers,
            'products'      => $products,
            'users'         => $users,
            'poList'        => $poList,
            'displayItems'  => $displayItems,
        ]);
    }

    public function viewAction(): void
    {
        $this->requireAccess('deliveries', 'view');
        $id = (int)($_GET['id'] ?? 0);

        $model = new Delivery();
        $del = $model->findForView($id);
        if (!$del) {
            Session::flash('flash_error', 'Delivery not found.');
            $this->redirect('deliveries');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('deliveries', 'deliveries', 'Delivery', 'delivery', 'delivery_reference', 'deliveries');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('deliveries', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                $this->logActivity('UPDATE', 'Deliveries', "Advanced delivery {$del['delivery_reference']} {$result['from']} → {$result['to']}", [
                    'record_id' => $id, 'record_type' => 'delivery',
                    'old_values' => ['status' => $result['from']],
                    'new_values' => ['status' => $result['to']],
                    'retention_flag' => 1,
                ]);
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('delivery_view', ['id' => $id]);
        }

        $lineItems = $model->items($id);

        $this->render('deliveries/view', [
            'pageTitle'  => $del['delivery_reference'],
            'breadcrumb' => [['label' => 'Deliveries', 'url' => \App\Core\Url::to('deliveries')], ['label' => $del['delivery_reference']]],
            'id'         => $id,
            'del'        => $del,
            'lineItems'  => $lineItems,
            'nextStatuses' => $model->allowedNextStatuses((string)$del['status'], $del),
        ]);
    }
}
