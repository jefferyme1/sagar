<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Models\PurchaseOrder;

/**
 * Legacy Purchase Orders — read-only create/edit; status advance + SoftLifecycle void on view.
 * Operational path: Purchase Requests → Goods Receiving.
 */
class PurchaseOrderController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('purchase_orders', 'view');
        $db = Database::connection();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('purchase_orders', 'purchase_orders', 'Purchase Order', 'purchase_order', 'po_number', 'purchase_orders');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            Session::flash('flash_error', 'Hard delete is disabled. Use Void with a mandatory reason (legacy POs are otherwise read-only).');
            $this->redirect('purchase_orders');
        }

        $status     = trim($_GET['status'] ?? '');
        $suppFilter = (int)($_GET['supplier_id'] ?? 0);
        $dateFrom   = trim($_GET['date_from'] ?? '');
        $dateTo     = trim($_GET['date_to'] ?? '');
        $page       = max(1, (int)($_GET['page'] ?? 1));
        $perPage    = 20;

        $validStatuses = array_keys(array_diff_key(PurchaseOrder::STATUSES, ['void' => true]));

        $model  = new PurchaseOrder();
        $result = $model->paginate([
            'status'      => in_array($status, $validStatuses, true) ? $status : '',
            'supplier_id' => $suppFilter,
            'date_from'   => $dateFrom,
            'date_to'     => $dateTo,
        ], $page, $perPage);

        $pag = paginate($result['total'], $perPage, $page, '');

        $suppliers = $db->query("SELECT id, company_name FROM suppliers ORDER BY company_name")->fetchAll();

        $this->render('purchase_orders/index', [
            'pageTitle'   => 'Purchase Orders (Legacy — Read Only)',
            'breadcrumb'  => [['label' => 'Purchase Orders']],
            'orders'      => $result['rows'],
            'total'       => $result['total'],
            'pag'         => $pag,
            'suppliers'   => $suppliers,
            'status'      => $status,
            'suppFilter'  => $suppFilter,
            'dateFrom'    => $dateFrom,
            'dateTo'      => $dateTo,
            'page'        => $page,
            'perPage'     => $perPage,
        ]);
    }

    public function addAction(): void
    {
        Session::flash('flash_error', 'Legacy Purchase Orders are read-only. Use Purchase Requests and Goods Receiving.');
        $this->redirect('purchase_requests');
    }

    public function editAction(): void
    {
        Session::flash('flash_error', 'Legacy Purchase Orders are read-only. Use Purchase Requests and Goods Receiving.');
        $id = (int)($_GET['id'] ?? 0);
        if ($id) {
            $this->redirect('po_view', ['id' => $id]);
        }
        $this->redirect('purchase_orders');
    }

    public function viewAction(): void
    {
        $this->requireAccess('purchase_orders', 'view');
        $id = (int)($_GET['id'] ?? 0);

        $model = new PurchaseOrder();
        $po = $model->findForView($id);
        if (!$po) {
            Session::flash('flash_error', 'PO not found.');
            $this->redirect('purchase_orders');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('purchase_orders', 'purchase_orders', 'Purchase Order', 'purchase_order', 'po_number', 'purchase_orders');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('purchase_orders', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            if ($to === 'submitted') {
                $sigId = trim((string)($_POST['signature_id'] ?? ''));
                $phrase = trim((string)($_POST['signature_phrase'] ?? ''));
                $pass = trim((string)($_POST['esign_password'] ?? ''));
                if ($sigId !== '' || $phrase !== '' || $pass !== '') {
                    $auth = \App\Services\EsignService::authenticate([
                        'signature_id' => $sigId,
                        'signature_phrase' => $phrase,
                        'esign_password' => $pass,
                        'record_type' => 'purchase_order',
                        'record_id' => $id,
                        'approval_context' => 'PO submit ' . $po['po_number'] . ' → submitted',
                        'meaning' => 'I submit this purchase order under optional e-signature.',
                    ], true);
                    if (!$auth['ok']) {
                        Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                        $this->redirect('po_view', ['id' => $id]);
                    }
                }
            }
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                $this->logActivity('UPDATE', 'Purchase Orders', "Advanced PO {$po['po_number']} {$result['from']} → {$result['to']}" . (is_array($auth) ? ' (e-signed)' : ''), [
                    'record_id' => $id, 'record_type' => 'purchase_order',
                    'old_values' => ['status' => $result['from']],
                    'new_values' => ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null],
                    'retention_flag' => 1,
                ]);
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('po_view', ['id' => $id]);
        }

        $lineItems = $model->items($id);

        $this->render('purchase_orders/view', [
            'pageTitle'  => $po['po_number'],
            'breadcrumb' => [['label' => 'Purchase Orders', 'url' => \App\Core\Url::to('purchase_orders')], ['label' => $po['po_number']]],
            'id'         => $id,
            'po'         => $po,
            'lineItems'  => $lineItems,
            'nextStatuses' => $model->allowedNextStatuses((string)$po['status'], $po),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }
}
