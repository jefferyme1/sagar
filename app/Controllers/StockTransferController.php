<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\StockTransfer;
use App\Services\AuditService;

class StockTransferController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('stock_transfers', 'view');
        $m = new StockTransfer();
        $this->render('stock_transfers/index', [
            'pageTitle' => 'Stock Transfers',
            'rows' => $m->rows(),
            'kpis' => $m->kpis(),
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
        $this->requireAccess('stock_transfers', 'view');
        $m = new StockTransfer();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->findForView($id);
        if (!$row) {
            Session::flash('flash_error', 'Transfer not found.');
            $this->redirect('stock_transfers');
        }
        $this->requireAnySiteAccess([(int)($row['from_site_id'] ?? 0), (int)($row['to_site_id'] ?? 0)], 'stock_transfers');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            if (isset($_POST['transition_to'])) {
                $this->requireAccess('stock_transfers', 'edit');
                $res = $m->transition($id, trim($_POST['transition_to']), (int)Session::get('user_id'));
                Session::flash($res['ok'] ? 'flash_success' : 'flash_error', $res['message']);
                if ($res['ok']) {
                    AuditService::updated('Stock Transfers', $res['message'], $id, 'stock_transfer', [], ['status' => $_POST['transition_to']]);
                }
                $this->redirect('stock_transfer_view', ['id' => $id]);
            }
            if (isset($_POST['void_id'])) {
                $this->requireAccess('stock_transfers', 'edit');
                $reason = trim($_POST['void_reason'] ?? '');
                $res = $m->voidTransfer($id, $reason);
                Session::flash($res['ok'] ? 'flash_success' : 'flash_error', $res['message']);
                $this->redirect($res['ok'] ? 'stock_transfers' : 'stock_transfer_view', $res['ok'] ? [] : ['id' => $id]);
            }
        }

        $this->render('stock_transfers/view', [
            'pageTitle' => $row['transfer_number'],
            'row' => $row,
            'id' => $id,
            'transitions' => StockTransfer::TRANSITIONS[$row['status']] ?? [],
        ]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('stock_transfers', $id ? 'edit' : 'create');
        $m = new StockTransfer();
        $sites = $m->siteProfiles();
        $defaultFrom = $sites[0]['id'] ?? '';
        $defaultTo = $sites[1]['id'] ?? ($sites[0]['id'] ?? '');
        $errors = [];
        $d = $id
            ? ($m->find($id) ?: [])
            : [
                'from_site' => '',
                'from_site_id' => $defaultFrom,
                'to_site' => '',
                'to_site_id' => $defaultTo,
                'batch_id' => '',
                'quantity' => '1',
                'reason' => '',
                'purpose' => 'wholesale_site_transfer',
                'requires_rp_approval' => '0',
                'transport_method' => 'Internal controlled transfer',
                'temperature_requirement' => 'ambient',
                'requested_by' => (int)Session::get('user_id'),
                'approved_by' => '',
                'approval_date' => '',
                'dispatched_by' => '',
                'received_by' => '',
                'sent_at' => '',
                'received_at' => '',
                'status' => 'draft',
            ];
        if (!$d) {
            Session::flash('flash_error', 'Transfer not found.');
            $this->redirect('stock_transfers');
        }
        if ($id) {
            $this->requireAnySiteAccess([(int)($d['from_site_id'] ?? 0), (int)($d['to_site_id'] ?? 0)], 'stock_transfers');
        }
        if ($id && in_array($d['status'], ['completed', 'void', 'cancelled'], true)) {
            Session::flash('flash_error', 'Cannot edit a closed transfer.');
            $this->redirect('stock_transfer_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                if (!in_array($k, ['id', 'created_at', 'updated_at', 'created_by', 'product_id', 'batch_number', 'expiry_date', 'destination_batch_id', 'processed_at', 'void_reason', 'from_site', 'to_site', 'supplier_invoice_id', 'supplier_invoice_item_id', 'trade_case_id'], true)) {
                    $d[$k] = trim($_POST[$k] ?? '');
                }
            }
            if (isset($_POST['purpose'])) {
                $d['purpose'] = trim((string)$_POST['purpose']);
            }
            $d['requires_rp_approval'] = !empty($_POST['requires_rp_approval']) ? '1' : '0';
            // Form status limited to early states
            if (!in_array($d['status'], ['draft', 'pending_approval', 'approved'], true)) {
                $d['status'] = 'draft';
            }
            $errors = $m->validate($d, $id ?: null);
            if (empty($errors)) {
                try {
                    if ($id) {
                        $m->update($id, $d, (int)Session::get('user_id'));
                        AuditService::updated('Stock Transfers', 'Updated stock transfer', $id, 'stock_transfer', [], $d);
                    } else {
                        $id = $m->create($d, (int)Session::get('user_id'));
                        AuditService::created('Stock Transfers', 'Created stock transfer', $id, 'stock_transfer', $d);
                    }
                    Session::flash('flash_success', 'Stock transfer saved. Use the view page to Approve → Send → Receive.');
                    $this->redirect('stock_transfer_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }

        $this->render('stock_transfers/form', [
            'pageTitle' => $id ? 'Edit Stock Transfer' : 'New Stock Transfer',
            'd' => $d,
            'errors' => $errors,
            'batches' => $m->batches(),
            'users' => $m->users(),
            'siteProfiles' => $sites,
            'id' => $id,
        ]);
    }
}
