<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Helpers\PaymentTermHelper;
use App\Models\CustomerInvoice;
use App\Models\SalesOrder;
use App\Models\Customer;

class CustomerInvoiceController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('customer_invoices', 'view');
        $m = new CustomerInvoice();
        $this->render('customer_invoices/index', [
            'pageTitle' => 'Customer Proforma / Invoices',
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
        $id=(int)($_GET['id']??0);
        $row=(new CustomerInvoice())->find($id);
        if($row && ($row['payment_status']??'draft')!=='draft'){
            Session::flash('flash_error','Issued invoices are locked. Use Accounts & Tax for payment updates or create a credit note for corrections.');
            $this->redirect('customer_invoice_view',['id'=>$id]);
        }
        if($row && ($row['payment_status']??'')==='void'){
            Session::flash('flash_error','Void invoices cannot be edited.');
            $this->redirect('customer_invoice_view',['id'=>$id]);
        }
        $this->form($id);
    }

    public function viewAction(): void
    {
        $this->requireAccess('customer_invoices', 'view');
        $m = new CustomerInvoice();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->findForView($id);
        if (!$row) {
            Session::flash('flash_error', 'Invoice not found.');
            $this->redirect('customer_invoices');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('customer_invoices', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                \App\Services\AuditService::updated(
                    'Customer Invoices',
                    "Advanced invoice {$row['invoice_number']} {$result['from']} → {$result['to']}",
                    $id,
                    'customer_invoice',
                    ['payment_status' => $result['from']],
                    ['payment_status' => $result['to']]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('customer_invoice_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('customer_invoices', 'void');
            $reason = trim((string)($_POST['void_reason'] ?? ''));
            $result = $m->void($id, $reason);
            if ($result['ok']) {
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('customer_invoice_view', ['id' => $id]);
        }

        $this->render('customer_invoices/view', [
            'pageTitle' => $row['invoice_number'],
            'row' => $row,
            'items' => $m->items($id),
            'linkedCreditNotes' => $m->creditNotesForInvoice($id),
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$row['payment_status'], $row),
        ]);
    }

    public function documentAction(): void
    {
        $this->requireAccess('customer_invoices', 'view');
        $m = new CustomerInvoice();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->findForView($id);
        if (!$row) {
            Session::flash('flash_error', 'Invoice not found.');
            $this->redirect('customer_invoices');
        }
        $this->render('customer_invoices/document', [
            'pageTitle' => $row['invoice_number'],
            'row' => $row,
            'items' => $m->items($id),
            'id' => $id,
        ]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('customer_invoices', $id ? 'edit' : 'create');
        $m = new CustomerInvoice();
        $errors = [];
        $sourceItems = [];

        if ($id) {
            $d = $m->find($id) ?: [];
            if (!$d) {
                Session::flash('flash_error', 'Invoice not found.');
                $this->redirect('customer_invoices');
            }
        } else {
            $sourceProformaId = (int)($_GET['proforma_id'] ?? 0);
            $type = $sourceProformaId ? 'final' : strtolower(trim((string)($_GET['type'] ?? 'proforma')));
            if ($type === 'invoice') {
                $type = 'final';
            }
            if (!in_array($type, ['proforma', 'final'], true)) {
                $type = 'proforma';
            }
            $soId = (int)($_GET['sales_order_id'] ?? 0);
            $d = [
                'invoice_type' => $type,
                'source_proforma_id' => $sourceProformaId ?: '',
                'customer_id' => (int)($_GET['customer_id']??0),
                'sales_order_id' => $soId ?: '',
                'customer_po_number' => '',
                'invoice_date' => date('Y-m-d'),
                'due_date' => date('Y-m-d'),
                'payment_terms_code' => 'upfront',
                'payment_terms_days' => 0,
                'payment_terms_label' => 'Upfront / Immediate',
                'net_amount' => '0',
                'vat_amount' => '0',
                'gross_amount' => '0',
                'payment_status' => 'draft',
                'paid_date' => '',
                'bank_reference' => '',
                'batch_details_added' => '0',
                'final_invoice_generated' => '0',
                'credit_note_id' => '',
                'notes' => '',
                'site_id' => \App\Helpers\Auth::primarySiteId() ?? 0,
            ];
            if ($soId) {
                try {
                    $so = (new SalesOrder())->find($soId);
                    if ($so) {
                        $d['customer_id'] = (string)(int)$so['customer_id'];
                        $d['customer_po_number'] = (string)($so['customer_po_number'] ?? '');
                        $d['net_amount'] = (string)($so['subtotal'] ?? '0');
                        $d['vat_amount'] = (string)($so['vat_amount'] ?? '0');
                        $d['gross_amount'] = (string)($so['total_amount'] ?? '0');
                        $d['payment_terms_code'] = (string)($so['payment_terms_code'] ?? 'upfront');
                        if (!empty($so['site_id'])) {
                            $d['site_id'] = (int)$so['site_id'];
                        }
                    }
                } catch (\Throwable $e) {
                }
            }
            if ($sourceProformaId) {
                $source = $m->find($sourceProformaId);
                if ($source && $source['invoice_type'] === 'proforma') {
                    foreach (['customer_id','sales_order_id','customer_po_number','net_amount','vat_amount','gross_amount','payment_terms_code','notes'] as $key) {
                        $d[$key] = $source[$key] ?? $d[$key];
                    }
                    $sourceItems = $m->items($sourceProformaId);
                } else {
                    $d['source_proforma_id'] = '';
                }
            }
            if (!$soId && !$sourceProformaId && !empty($d['customer_id'])) {
                $customer=(new Customer())->find((int)$d['customer_id']);
                $d['payment_terms_code']=$customer['default_payment_terms_code']??'upfront';
            }
        }

        $party = [];
        if (!$id && !empty($d['customer_id'])) {
            $party = (new Customer())->find((int)$d['customer_id']) ?: [];
        }
        if (!$id) PaymentTermHelper::apply($d, 'invoice_date', 'due_date', 'upfront', $party);
        $invoiceItems = $id ? $m->items($id) : $sourceItems;
        if (!$id && !empty($d['sales_order_id'])) {
            try {
                $invoiceItems = array_map(static function (array $it): array {
                    return [
                        'product_id' => $it['product_id'],
                        'stock_batch_id' => $it['batch_id'],
                        'batch_mode' => $it['batch_id'] ? 'stock' : 'pending',
                        'product_name' => $it['product_name'],
                        'quantity' => $it['quantity_requested'],
                        'rate' => $it['unit_price'],
                        'discount_percent' => $it['discount_percent'] ?? 0,
                        'discount_rebate_per_unit' => 0,
                        'vat_rate' => $it['vat_rate'],
                        'line_total' => $it['line_total'],
                        'notes' => $it['notes'] ?? '',
                    ];
                }, (new SalesOrder())->itemsRaw((int)$d['sales_order_id']));
            } catch (\Throwable $e) {
            }
        }
        if (!$invoiceItems) {
            $invoiceItems = [['product_id'=>0,'product_name'=>'','batch_mode'=>'pending','stock_batch_id'=>0,'batch_number'=>'','expiry_date'=>'','quantity'=>1,'rate'=>0,'discount_percent'=>0,'discount_rebate_per_unit'=>0,'vat_rate'=>20,'vat_amount'=>0,'line_total'=>0,'notes'=>'']];
        }

        // For new proforma from SO: prefer pending batch so GRN is not required yet.
        if (!$id && ($d['invoice_type'] ?? '') === 'proforma') {
            foreach ($invoiceItems as &$seedItem) {
                if (empty($seedItem['stock_batch_id'])) {
                    $seedItem['batch_mode'] = 'pending';
                    $seedItem['batch_number'] = $seedItem['batch_number'] ?? '';
                    $seedItem['expiry_date'] = $seedItem['expiry_date'] ?? '';
                }
            }
            unset($seedItem);
        }

        $linkedSoPoDate = null;
        $linkedSoPoAgeDays = null;
        $soIdForPo = (int)($d['sales_order_id'] ?? 0);
        if ($soIdForPo > 0) {
            try {
                $soPo = (new SalesOrder())->find($soIdForPo);
                $linkedSoPoDate = $soPo['customer_po_date'] ?? null;
                $linkedSoPoAgeDays = SalesOrder::customerPoAgeDays(
                    $linkedSoPoDate,
                    substr((string)($d['invoice_date'] ?? date('Y-m-d')), 0, 10)
                );
            } catch (\Throwable $e) {
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                if (!in_array($k, ['id', 'created_at', 'updated_at', 'created_by', 'invoice_number'], true)) {
                    $d[$k] = trim($_POST[$k] ?? '');
                }
            }
            $invoiceItems = \App\Helpers\LineItemHelper::parseInvoiceLines($_POST);
            $d['net_amount'] = array_sum(array_column($invoiceItems, 'line_total'));
            $d['vat_amount'] = array_sum(array_column($invoiceItems, 'vat_amount'));
            $d['gross_amount'] = $d['net_amount'] + $d['vat_amount'];
            $party = [];
            if (!empty($d['customer_id'])) {
                $party = (new Customer())->find((int)$d['customer_id']) ?: [];
            }
            PaymentTermHelper::apply($d, 'invoice_date', 'due_date', 'upfront', $party);
            $d['batch_details_added'] = $invoiceItems && !array_filter($invoiceItems, fn($i) => $i['batch_mode'] === 'pending');
            $d['final_invoice_generated'] = $d['invoice_type'] === 'final' ? 1 : 0;
            if (!$d['customer_id']) {
                $errors['customer_id'] = 'Customer required.';
            }
            $d['site_id'] = (int)($d['site_id'] ?? 0);
            if (!$d['site_id']) {
                $errors['site_id'] = 'Site is required.';
            }
            if (!$invoiceItems) {
                $errors['items'] = 'At least one product line is required.';
            }
            foreach ($invoiceItems as $item) {
                if ($item['batch_mode'] === 'stock' && !$item['stock_batch_id']) {
                    $errors['items'] = 'Select a stock batch, or choose Pending / Enter manually.';
                    break;
                }
                if ($item['batch_mode'] === 'manual' && (!$item['batch_number'] || !$item['expiry_date'])) {
                    $errors['items'] = 'Manual batch entry requires both batch number and expiry date.';
                    break;
                }
            }
            // Proforma: keep pending when staff left batch unknown (do not invent stock).
            if (($d['invoice_type'] ?? '') === 'proforma') {
                foreach ($invoiceItems as &$pi) {
                    if (($pi['batch_mode'] ?? '') === '') {
                        $pi['batch_mode'] = 'pending';
                    }
                }
                unset($pi);
                $d['batch_details_added'] = $invoiceItems && !array_filter($invoiceItems, fn($i) => $i['batch_mode'] === 'pending');
            }
            // Final tax invoice: customer PO must be dated and ≤ 30 days old (vs invoice date).
            if (($d['invoice_type'] ?? '') === 'final') {
                $soIdGate = (int)($d['sales_order_id'] ?? 0);
                $poDateGate = null;
                if ($soIdGate > 0) {
                    $soRow = (new \App\Models\SalesOrder())->find($soIdGate);
                    $poDateGate = $soRow['customer_po_date'] ?? null;
                }
                $block = \App\Models\SalesOrder::customerPoFinalInvoiceBlockReason(
                    $poDateGate,
                    substr((string)($d['invoice_date'] ?? date('Y-m-d')), 0, 10)
                );
                if ($block !== null) {
                    $errors['customer_po'] = $block;
                }
            }
            if (empty($errors)) {
                $wasNew=!$id;
                $id ? $m->update($id, $d) : $id = $m->create($d, (int)Session::get('user_id'));
                $m->saveItems($id, $invoiceItems);
                if (!empty($d['source_proforma_id'])) $m->markProformaConverted((int)$d['source_proforma_id']);
                $uid = (int)Session::get('user_id');
                \App\Services\TradeCaseLinker::linkDocument(
                    'customer_invoices',
                    (int)$id,
                    'customer_invoice',
                    (int)($d['sales_order_id'] ?? 0) ?: null,
                    null,
                    (($d['invoice_type'] ?? '') === 'proforma') ? 'proforma' : 'final',
                    $uid
                );
                $this->logActivity($wasNew?'CREATE':'UPDATE','Customer Invoices',($wasNew?'Created ':'Updated ').$d['invoice_type'].' invoice #'.$id,['record_id'=>$id,'record_type'=>'customer_invoice','new_values'=>array_merge($d,['line_count'=>count($invoiceItems)]),'retention_flag'=>1]);
                Session::flash('flash_success', 'Customer invoice saved.');
                $this->redirect('customer_invoice_view', ['id' => $id]);
            }
        }

        $this->render('customer_invoices/form', [
            'pageTitle' => $id ? 'Edit Invoice' : 'New Proforma / Invoice',
            'd' => $d,
            'errors' => $errors,
            'customers' => $m->customers(),
            'orders' => $m->orders(),
            'creditNotes' => $m->creditNotes(),
            'sites' => $m->siteProfiles(),
            'displayItems' => $invoiceItems,
            'id' => $id,
            'tradeInvoiceType' => (string)($d['invoice_type'] ?? 'proforma'),
            'linkedSoPoDate' => $linkedSoPoDate ?? null,
            'linkedSoPoAgeDays' => $linkedSoPoAgeDays ?? null,
        ]);
    }
}
