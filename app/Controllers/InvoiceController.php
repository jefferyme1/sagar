<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Models\Invoice;

/**
 * Legacy invoices — primary path redirects to supplier_invoices.
 * SoftLifecycle void + status advance remain for residual CRUD / 7-row register.
 */
class InvoiceController extends Controller
{
    public function indexAction(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('invoices', 'invoices', 'Invoice', 'invoice', 'invoice_number', 'supplier_invoices');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            Session::flash('flash_error', 'Hard delete is disabled for invoices. Use Void with a mandatory reason, or manage Customer/Supplier Invoices under Accounts.');
            $this->redirect('supplier_invoices');
        }

        Session::flash('flash_success', 'Legacy supplier invoices were migrated into the linked Purchasing / Payables workflow.');
        $this->redirect('supplier_invoices');
        $this->requireAccess('invoices', 'view');
        $db = Database::connection();

        // Soft void available if legacy list is ever re-enabled; primary path redirects to supplier_invoices
        // (handlers above run before redirect)

        // ── Filters ──────────────────────────────────────────────────────
        $status     = $_GET['status']    ?? '';
        $dateFrom   = $_GET['date_from']  ?? '';
        $dateTo     = $_GET['date_to']    ?? '';
        $supplierId = (int)($_GET['supplier_id'] ?? 0);
        $page       = max(1, (int)($_GET['page'] ?? 1));
        $perPage    = 20;

        $validStatuses = array_keys(array_diff_key(Invoice::STATUSES, ['void' => true]));
        $filters = [
            'status'      => in_array($status, $validStatuses, true) ? $status : '',
            'date_from'   => $dateFrom,
            'date_to'     => $dateTo,
            'supplier_id' => $supplierId,
        ];

        $model  = new Invoice();
        $result = $model->paginate($filters, $page, $perPage);
        $total  = $result['total'];

        $pag    = paginate($total, $perPage, $page, '');
        $offset = $pag['offset'];

        $filteredTotal = $model->sumFilteredTotal($filters);

        $suppliers = $db->query("SELECT id, company_name FROM suppliers ORDER BY company_name")->fetchAll();

        $this->render('invoices/index', [
            'pageTitle'      => 'Invoices',
            'breadcrumb'     => [['label' => 'Invoices']],
            'invoices'       => $result['rows'],
            'total'          => $total,
            'pag'            => $pag,
            'offset'         => $offset,
            'perPage'        => $perPage,
            'suppliers'      => $suppliers,
            'status'         => $status,
            'dateFrom'       => $dateFrom,
            'dateTo'         => $dateTo,
            'supplierId'     => $supplierId,
            'page'           => $page,
            'filteredTotal'  => $filteredTotal,
        ]);
    }

    public function addAction(): void
    {
        Session::flash('flash_success', 'Create supplier invoices from Purchasing so PO/GRN matching and payment terms are retained.');
        $this->redirect('supplier_invoice_add');
        $this->requireAccess('invoices', 'create');
        $db        = Database::connection();
        $errors    = [];
        $suppliers = $db->query("SELECT id, company_name FROM suppliers WHERE status='active' ORDER BY company_name")->fetchAll();

        $d = [
            'supplier_id'  => (int)($_GET['supplier_id'] ?? 0),
            'invoice_date' => date('Y-m-d'),
            'due_date'     => date('Y-m-d', strtotime('+30 days')),
            'status'       => 'draft',
            'notes'        => '',
            'site_id'      => \App\Helpers\Auth::primarySiteId() ?? 0,
        ];
        $postedItems = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();

            foreach (['supplier_id','invoice_date','due_date','status','notes','site_id'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['supplier_id'] = (int)$d['supplier_id'];
            $d['site_id'] = (int)$d['site_id'];

            // Line items
            $productNames = $_POST['product_name'] ?? [];
            $quantities   = $_POST['quantity']     ?? [];
            $unitPrices   = $_POST['unit_price']   ?? [];
            $vatRates     = $_POST['vat_rate']     ?? [];

            $postedItems = [];
            for ($i = 0; $i < count($productNames); $i++) {
                $pn  = trim($productNames[$i] ?? '');
                $qty = (float)($quantities[$i]  ?? 0);
                $up  = (float)($unitPrices[$i]  ?? 0);
                $vr  = (float)($vatRates[$i]    ?? 20);
                if ($pn === '' && $qty == 0) continue;
                $lt = round($qty * $up, 2);
                $postedItems[] = compact('pn','qty','up','vr','lt');
            }

            // Validate
            if (!$d['supplier_id'])  $errors['supplier_id']  = 'Please select a supplier.';
            if (!$d['invoice_date']) $errors['invoice_date'] = 'Invoice date is required.';
            if (!$d['due_date'])     $errors['due_date']     = 'Due date is required.';
            if (!$d['site_id'])      $errors['site_id']      = 'Site is required.';
            if (empty($postedItems)) $errors['items']        = 'Please add at least one line item.';
            foreach ($postedItems as $idx => $item) {
                if ($item['pn'] === '') $errors["item_{$idx}_name"] = 'Row ' . ($idx + 1) . ': product name required.';
                if ($item['qty'] <= 0)  $errors["item_{$idx}_qty"]  = 'Row ' . ($idx + 1) . ': quantity must be > 0.';
            }
            $d['status'] = isset(Invoice::CREATE_STATUSES[$d['status']]) ? $d['status'] : 'draft';

            if (empty($errors)) {
                try {
                    $model     = new Invoice();
                    $invoiceId = $model->create($d, $postedItems, (int)Session::get('user_id'));

                    $invNumStmt = $db->prepare("SELECT invoice_number FROM invoices WHERE id = ?");
                    $invNumStmt->execute([$invoiceId]);
                    $invoiceNumber = $invNumStmt->fetchColumn();

                    $this->logActivity('CREATE', 'Invoices', "Created invoice {$invoiceNumber} (ID {$invoiceId})");
                    Session::flash('flash_success', "Invoice {$invoiceNumber} has been created successfully.");
                    $this->redirect('invoice_view', ['id' => $invoiceId]);
                } catch (\Exception $e) {
                    $errors['db'] = 'Database error: ' . $e->getMessage();
                }
            }
        }

        $this->render('invoices/add', [
            'pageTitle'   => 'New Invoice',
            'breadcrumb'  => [['label' => 'Invoices', 'url' => \App\Core\Url::to('invoices')], ['label' => 'New Invoice']],
            'errors'      => $errors,
            'd'           => $d,
            'suppliers'   => $suppliers,
            'sites'       => (new Invoice())->siteProfiles(),
            'postedItems' => $postedItems,
            'allowedStatuses' => array_keys(Invoice::CREATE_STATUSES),
        ]);
    }

    public function editAction(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $mapped=Database::connection()->prepare('SELECT id FROM supplier_invoices WHERE legacy_invoice_id=?');
        $mapped->execute([$id]);
        $newId=(int)$mapped->fetchColumn();
        Session::flash('flash_success', 'This legacy record is now a controlled supplier invoice.');
        $this->redirect($newId?'supplier_invoice_view':'supplier_invoices',$newId?['id'=>$newId]:[]);
        $this->requireAccess('invoices', 'edit');
        $db = Database::connection();
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) {
            $this->redirect('invoices');
        }

        $model = new Invoice();
        $invoice = $model->find($id);

        if (!$invoice) {
            Session::flash('flash_error', 'Invoice not found.');
            $this->redirect('invoices');
        }
        if (($invoice['status'] ?? '') === 'void') {
            Session::flash('flash_error', 'Cannot edit a void invoice.');
            $this->redirect('invoice_view', ['id' => $id]);
        }

        $errors    = [];
        $suppliers = $db->query("SELECT id, company_name FROM suppliers ORDER BY company_name")->fetchAll();

        $existingItems = $model->getItems($id);

        $d = $invoice;
        $itemsToRender = $existingItems;
        $oldStatus = (string)($invoice['status'] ?? 'draft');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();

            foreach (['supplier_id','invoice_date','due_date','status','notes'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['supplier_id'] = (int)$d['supplier_id'];

            // Line items
            $productNames = $_POST['product_name'] ?? [];
            $quantities   = $_POST['quantity']     ?? [];
            $unitPrices   = $_POST['unit_price']   ?? [];
            $vatRates     = $_POST['vat_rate']     ?? [];

            $postedItems = [];
            for ($i = 0; $i < count($productNames); $i++) {
                $pn  = trim($productNames[$i] ?? '');
                $qty = (float)($quantities[$i]  ?? 0);
                $up  = (float)($unitPrices[$i]  ?? 0);
                $vr  = (float)($vatRates[$i]    ?? 20);
                if ($pn === '' && $qty == 0) continue;
                $lt  = round($qty * $up, 2);
                $postedItems[] = compact('pn','qty','up','vr','lt');
            }
            $itemsToRender = array_map(fn($x) => [
                'product_name' => $x['pn'], 'quantity' => $x['qty'],
                'unit_price'   => $x['up'], 'vat_rate'  => $x['vr'], 'line_total' => $x['lt'],
            ], $postedItems);

            // Validate
            if (!$d['supplier_id'])  $errors['supplier_id']  = 'Please select a supplier.';
            if (!$d['invoice_date']) $errors['invoice_date'] = 'Invoice date is required.';
            if (!$d['due_date'])     $errors['due_date']     = 'Due date is required.';
            if (empty($postedItems)) $errors['items']        = 'Please add at least one line item.';
            $postedStatus = (string)($d['status'] ?? '');
            if ($postedStatus !== '' && !$model->isAllowedStatusChange($oldStatus, $postedStatus, $invoice)) {
                $errors['status'] = "Cannot move from {$oldStatus} to {$postedStatus}. Use Advance on the view.";
            } else {
                $d['status'] = $postedStatus !== '' ? $postedStatus : $oldStatus;
            }

            if (empty($errors)) {
                try {
                    $model->update($id, $d, $postedItems);
                    $this->logActivity('UPDATE', 'Invoices', "Updated invoice {$invoice['invoice_number']} (ID {$id})");
                    Session::flash('flash_success', "Invoice {$invoice['invoice_number']} has been updated.");
                    $this->redirect('invoice_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'Database error: ' . $e->getMessage();
                }
            }

            if (empty($itemsToRender)) {
                $itemsToRender = $existingItems;
            }
        }

        $allowedStatuses = array_unique(array_merge([$oldStatus], $model->allowedNextStatuses($oldStatus, $invoice)));

        $this->render('invoices/edit', [
            'pageTitle'      => 'Edit Invoice — ' . $invoice['invoice_number'],
            'breadcrumb'     => [['label' => 'Invoices', 'url' => \App\Core\Url::to('invoices')], ['label' => 'Edit Invoice']],
            'id'             => $id,
            'invoice'        => $invoice,
            'errors'         => $errors,
            'd'              => $d,
            'suppliers'      => $suppliers,
            'itemsToRender'  => $itemsToRender,
            'allowedStatuses' => $allowedStatuses,
        ]);
    }

    public function viewAction(): void
    {
        $legacyId = (int)($_GET['id'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status']) && $legacyId) {
            $this->verifyCsrf();
            $this->requireAccess('invoices', 'edit');
            $model = new Invoice();
            $inv = $model->find($legacyId);
            if (!$inv) {
                Session::flash('flash_error', 'Invoice not found.');
                $this->redirect('supplier_invoices');
            }
            $to = trim((string)$_POST['advance_status']);
            $result = $model->advanceStatus($legacyId, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                $this->logActivity('UPDATE', 'Invoices', "Advanced invoice {$inv['invoice_number']} {$result['from']} → {$result['to']}", [
                    'record_id' => $legacyId,
                    'record_type' => 'invoice',
                    'old_values' => ['status' => $result['from']],
                    'new_values' => ['status' => $result['to']],
                    'retention_flag' => 1,
                ]);
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $mapped = Database::connection()->prepare('SELECT id FROM supplier_invoices WHERE legacy_invoice_id=?');
            $mapped->execute([$legacyId]);
            $newId = (int)$mapped->fetchColumn();
            $this->redirect($newId ? 'supplier_invoice_view' : 'supplier_invoices', $newId ? ['id' => $newId] : []);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('invoices', 'invoices', 'Invoice', 'invoice', 'invoice_number', 'supplier_invoices');
        }

        $mapped=Database::connection()->prepare('SELECT id FROM supplier_invoices WHERE legacy_invoice_id=?');
        $mapped->execute([$legacyId]);
        $newId=(int)$mapped->fetchColumn();
        $this->redirect($newId?'supplier_invoice_view':'supplier_invoices',$newId?['id'=>$newId]:[]);
        $this->requireAccess('invoices', 'view');
        $db = Database::connection();
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) {
            $this->redirect('invoices');
        }

        $model = new Invoice();
        $invStmt = $db->prepare(
            "SELECT i.*, s.company_name, s.contact_name, s.email AS sup_email,
                    s.phone AS sup_phone, s.address AS sup_address, s.city AS sup_city,
                    s.postcode AS sup_postcode, s.country AS sup_country,
                    s.vat_number AS sup_vat,
                    u.name AS created_by_name
             FROM invoices i
             LEFT JOIN suppliers s ON s.id = i.supplier_id
             LEFT JOIN users u ON u.id = i.created_by
             WHERE i.id = ?"
        );
        $invStmt->execute([$id]);
        $invoice = $invStmt->fetch();

        if (!$invoice) {
            Session::flash('flash_error', 'Invoice not found.');
            $this->redirect('invoices');
        }

        $items = $model->getItems($id);

        // VAT breakdown grouped by rate
        $vatBreakdown = [];
        foreach ($items as $item) {
            $rate = (float)$item['vat_rate'];
            if (!isset($vatBreakdown[$rate])) $vatBreakdown[$rate] = 0;
            $vatBreakdown[$rate] += round((float)$item['line_total'] * ($rate / 100), 2);
        }

        $this->render('invoices/view', [
            'pageTitle'    => $invoice['invoice_number'],
            'breadcrumb'   => [['label' => 'Invoices', 'url' => \App\Core\Url::to('invoices')], ['label' => $invoice['invoice_number']]],
            'id'           => $id,
            'invoice'      => $invoice,
            'items'        => $items,
            'vatBreakdown' => $vatBreakdown,
            'nextStatuses'  => $model->allowedNextStatuses((string)$invoice['status'], $invoice),
        ]);
    }
}
