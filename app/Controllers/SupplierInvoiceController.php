<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Helpers\UploadHelper;
use App\Helpers\PaymentTermHelper;
use App\Models\GoodsReceiving;
use App\Models\PurchaseRequest;
use App\Models\SupplierInvoice;
use App\Models\Supplier;

class SupplierInvoiceController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('supplier_invoices', 'view');
        $m = new SupplierInvoice();
        $this->render('supplier_invoices/index', ['pageTitle'=>'Supplier Invoices','rows'=>$m->rows(),'kpis'=>$m->kpis()]);
    }

    public function addAction(): void { $this->form(); }
    public function editAction(): void
    {
        $id=(int)($_GET['id']??0);
        $row=(new SupplierInvoice())->find($id);
        if($row && ($row['payment_status']??'draft')!=='draft'){
            Session::flash('flash_error','Received supplier invoices are locked. Use Accounts & Tax for payment updates; record discrepancies through the matching workflow.');
            $this->redirect('supplier_invoice_view',['id'=>$id]);
        }
        if($row && ($row['payment_status']??'')==='void'){
            Session::flash('flash_error','Void invoices cannot be edited.');
            $this->redirect('supplier_invoice_view',['id'=>$id]);
        }
        $this->form($id);
    }

    public function viewAction(): void
    {
        $this->requireAccess('supplier_invoices', 'view');
        $m = new SupplierInvoice();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->findForView($id);
        if (!$row) {
            Session::flash('flash_error', 'Supplier invoice not found.');
            $this->redirect('supplier_invoices');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('supplier_invoices', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                \App\Services\AuditService::updated(
                    'Supplier Invoices',
                    "Advanced invoice {$row['invoice_number']} {$result['from']} → {$result['to']}",
                    $id,
                    'supplier_invoice',
                    ['payment_status' => $result['from']],
                    ['payment_status' => $result['to']]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('supplier_invoice_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('supplier_invoices', 'void');
            $reason = trim((string)($_POST['void_reason'] ?? ''));
            $result = $m->void($id, $reason);
            if ($result['ok']) {
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('supplier_invoice_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_line_purposes'])) {
            $this->verifyCsrf();
            $this->requireAccess('supplier_invoices', 'edit');
            $phQty = $_POST['pharmacy_use_qty'] ?? [];
            if (!is_array($phQty)) {
                $phQty = [];
            }
            // Backward compat: enum-only posts
            if ($phQty === [] && isset($_POST['line_purpose']) && is_array($_POST['line_purpose'])) {
                $result = $m->updateLinePurposes($id, $_POST['line_purpose']);
            } else {
                $result = $m->updateLinePurposeSplit($id, $phQty);
            }
            // Optional receipt qty + shortfall on same form
            if (isset($_POST['quantity_received']) && is_array($_POST['quantity_received'])) {
                $recvResult = $m->updateLineReceipts(
                    $id,
                    $_POST['quantity_received'],
                    is_array($_POST['shortfall_reason'] ?? null) ? $_POST['shortfall_reason'] : []
                );
                if ($recvResult['ok']) {
                    $result['message'] .= ' ' . $recvResult['message'];
                }
            }
            Session::flash($result['ok'] ? 'flash_success' : 'flash_error', $result['message']);
            $this->redirect('supplier_invoice_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post_receipt_to_grn'])) {
            $this->verifyCsrf();
            $this->requireAccess('goods_receivings', 'create');
            if (isset($_POST['quantity_received']) && is_array($_POST['quantity_received'])) {
                $m->updateLineReceipts(
                    $id,
                    $_POST['quantity_received'],
                    is_array($_POST['shortfall_reason'] ?? null) ? $_POST['shortfall_reason'] : []
                );
            }
            if (isset($_POST['pharmacy_use_qty']) && is_array($_POST['pharmacy_use_qty'])) {
                $m->updateLinePurposeSplit($id, $_POST['pharmacy_use_qty']);
            }
            $post = \App\Services\SupplierInvoiceReceiptPoster::postFromInvoice($id, (int)Session::get('user_id'));
            Session::flash($post['ok'] ? 'flash_success' : 'flash_error', $post['message']);
            if ($post['ok'] && !empty($post['grn_id'])) {
                \App\Services\AuditService::created(
                    'Goods Receiving',
                    $post['message'],
                    (int)$post['grn_id'],
                    'goods_receiving',
                    ['supplier_invoice_id' => $id]
                );
            }
            $this->redirect('supplier_invoice_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_pharmacy_transfer'])) {
            $this->verifyCsrf();
            $this->requireAccess('stock_transfers', 'create');
            $toSiteId = (int)($_POST['to_site_id'] ?? 0);
            $itemIdsRaw = $_POST['item_ids'] ?? [];
            $itemIds = null;
            if (is_array($itemIdsRaw) && $itemIdsRaw !== []) {
                $itemIds = array_values(array_filter(array_map('intval', $itemIdsRaw)));
            }
            $st = new \App\Models\StockTransfer();
            $result = $st->createPharmacyTransfersFromInvoice(
                $id,
                $toSiteId,
                (int)Session::get('user_id'),
                $itemIds
            );
            if ($result['ok']) {
                \App\Services\AuditService::created(
                    'Stock Transfers',
                    $result['message'],
                    $result['created_ids'][0] ?? $id,
                    'stock_transfer',
                    ['supplier_invoice_id' => $id, 'created_ids' => $result['created_ids']]
                );
                Session::flash('flash_success', $result['message']);
                if (count($result['created_ids']) === 1) {
                    $this->redirect('stock_transfer_view', ['id' => $result['created_ids'][0]]);
                }
                $this->redirect('stock_transfers');
            }
            Session::flash('flash_error', $result['message'] . (!empty($result['errors']) ? ' ' . implode(' ', $result['errors']) : ''));
            $this->redirect('supplier_invoice_view', ['id' => $id]);
        }

        $stSites = (new \App\Models\StockTransfer())->siteProfiles();
        $this->render('supplier_invoices/view', [
            'pageTitle' => $row['invoice_number'],
            'row' => $row,
            'items' => $m->items($id),
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$row['payment_status'], $row),
            'transferSites' => $stSites,
        ]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('supplier_invoices', $id ? 'edit' : 'create');
        $m = new SupplierInvoice();
        $errors = [];
        $grId = (int)($_GET['goods_receiving_id'] ?? 0);
        $grHeader = $grId ? (new GoodsReceiving())->find($grId) : null;
        $prId = (int)($_GET['purchase_request_id'] ?? ($grHeader['purchase_request_id'] ?? 0));
        $soIdGet = (int)($_GET['sales_order_id'] ?? 0);
        $d = $id ? ($m->find($id) ?: []) : [
            'supplier_id'=>$grHeader['supplier_id'] ?? (int)($_GET['supplier_id']??0),'purchase_request_id'=>$prId ?: '','goods_receiving_id'=>$grId ?: '','supplier_invoice_number'=>$grHeader['supplier_invoice_reference'] ?? '',
            'sales_order_id'=>$soIdGet ?: '',
            'invoice_date'=>date('Y-m-d'),'delivery_date'=>'','due_date'=>date('Y-m-d',strtotime('+30 days')),
            'payment_terms_code'=>'net_30','payment_terms_days'=>30,'payment_terms_label'=>'30 days',
            'net_amount'=>'0','vat_amount'=>'0','gross_amount'=>'0','payment_status'=>'draft',
            'match_status'=>'unmatched','expected_net_amount'=>'0','variance_amount'=>'0',
            'paid_date'=>'','bank_reference'=>'','tax_category_id'=>'','attachment_file'=>'','notes'=>'',
            'site_id'=>\App\Helpers\Auth::primarySiteId() ?? 0,
        ];
        if (!$id && $grHeader && !empty($grHeader['site_id'])) {
            $d['site_id'] = (int)$grHeader['site_id'];
        }
        if (!$id && $prId && empty($d['site_id'])) {
            try {
                $prHeader = (new PurchaseRequest())->find($prId);
                if ($prHeader && !empty($prHeader['site_id'])) {
                    $d['site_id'] = (int)$prHeader['site_id'];
                }
                if ($prHeader && empty($d['sales_order_id']) && !empty($prHeader['sales_order_id'])) {
                    $d['sales_order_id'] = (int)$prHeader['sales_order_id'];
                }
            } catch (\Throwable $e) {
            }
        }
        if (!$d) {
            Session::flash('flash_error', 'Supplier invoice not found.');
            $this->redirect('supplier_invoices');
        }

        $displayItems = $id ? $m->items($id) : [];
        if (!$id && $prId) {
            try {
                $pr = new PurchaseRequest();
                $header = $pr->find($prId);
                if ($header) {
                    $d['supplier_id'] = $header['supplier_id'];
                    $d['expected_net_amount'] = $header['subtotal'] ?? 0;
                    $d['payment_terms_code'] = $header['payment_terms_code'] ?? 'net_30';
                }
                $prItems = $pr->items($prId);
                if ($grHeader) {
                    $d['delivery_date'] = $grHeader['received_date'] ?? '';
                    $priceByProduct = [];
                    foreach ($prItems as $pi) $priceByProduct[(int)$pi['product_id']] = $pi;
                    $displayItems = array_map(static function (array $i) use ($priceByProduct): array {
                        $pi = $priceByProduct[(int)$i['product_id']] ?? [];
                        return [
                            'product_id'=>$i['product_id'],'product_name'=>$i['product_name'],
                            'batch_mode'=>'manual','batch_number'=>$i['batch_number'],'expiry_date'=>$i['expiry_date'],
                            'quantity'=>$i['quantity_received'],'rate'=>$pi['unit_price']??0,
                            'discount_percent'=>$pi['discount_percent']??0,
                            'discount_rebate_per_unit'=>$pi['rebate_per_unit']??0,
                            'vat_rate'=>$pi['vat_rate']??20,'notes'=>$i['notes']??'',
                        ];
                    }, (new GoodsReceiving())->itemsRaw($grId));
                } else {
                    $displayItems = array_map(static fn(array $i): array => [
                        'product_id'=>$i['product_id'],'product_name'=>$i['product_name'],
                        'batch_mode'=>'pending','quantity'=>$i['quantity_ordered'],
                        'rate'=>$i['unit_price'],'discount_percent'=>$i['discount_percent']??0,
                        'discount_rebate_per_unit'=>$i['rebate_per_unit']??0,
                        'vat_rate'=>$i['vat_rate'],'line_total'=>$i['line_total'],'notes'=>$i['notes']??'',
                    ], $prItems);
                }
            } catch (\Throwable $e) {
            }
        }
        if (!$displayItems) {
            $displayItems = [['product_id'=>0,'product_name'=>'','batch_mode'=>'pending','quantity'=>1,'rate'=>0,'discount_percent'=>0,'discount_rebate_per_unit'=>0,'vat_rate'=>20,'vat_amount'=>0,'line_total'=>0]];
        }
        if (!$id) {
            $party = [];
            if (!$prId && !empty($d['supplier_id'])) {
                $supplier=(new Supplier())->find((int)$d['supplier_id']);
                $d['payment_terms_code']=$supplier['default_payment_terms_code']??'net_30';
                $party = $supplier ?: [];
            }
            PaymentTermHelper::apply($d, 'invoice_date', 'due_date', 'net_30', $party);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                if (!in_array($k, ['id','created_at','updated_at','created_by','invoice_number','attachment_file'], true)) {
                    $d[$k] = trim($_POST[$k] ?? '');
                }
            }
            $upload = UploadHelper::store('invoice_document', 'supplier_invoices', [
                'allowed_extensions'=>array_merge(UploadHelper::DOCUMENT_EXTENSIONS, UploadHelper::IMAGE_EXTENSIONS),
                'prefix'=>'SUPPLIER_INVOICE',
            ]);
            if ($upload['error']) {
                $errors['invoice_document'] = $upload['error'];
            } elseif ($upload['path']) {
                $d['attachment_file'] = $upload['path'];
            }
            $displayItems = \App\Helpers\LineItemHelper::parseInvoiceLines($_POST);
            $d['net_amount'] = array_sum(array_column($displayItems, 'line_total'));
            $d['vat_amount'] = array_sum(array_column($displayItems, 'vat_amount'));
            $d['gross_amount'] = $d['net_amount'] + $d['vat_amount'];
            $party = [];
            if (!empty($d['supplier_id'])) {
                $party = (new Supplier())->find((int)$d['supplier_id']) ?: [];
            }
            PaymentTermHelper::apply($d, 'invoice_date', 'due_date', 'net_30', $party);
            if (!empty($d['purchase_request_id'])) {
                try {
                    $linkedPr = (new PurchaseRequest())->find((int)$d['purchase_request_id']);
                    $d['expected_net_amount'] = (float)($linkedPr['subtotal'] ?? 0);
                    $d['variance_amount'] = round($d['net_amount'] - $d['expected_net_amount'], 2);
                    $d['match_status'] = abs($d['variance_amount']) <= 0.01 ? 'matched' : 'variance';
                    if (!empty($d['goods_receiving_id'])) {
                        $received = [];
                        foreach ((new GoodsReceiving())->itemsRaw((int)$d['goods_receiving_id']) as $grItem) {
                            $pid = (int)$grItem['product_id'];
                            $received[$pid] = ($received[$pid] ?? 0) + (float)$grItem['quantity_received'];
                        }
                        $invoiced = [];
                        foreach ($displayItems as $invoiceItem) {
                            $pid = (int)$invoiceItem['product_id'];
                            $invoiced[$pid] = ($invoiced[$pid] ?? 0) + (float)$invoiceItem['quantity'];
                        }
                        if ($received !== $invoiced) $d['match_status'] = 'variance';
                    }
                } catch (\Throwable $e) {
                    $d['match_status'] = 'unmatched';
                }
            } else {
                $d['match_status'] = 'unmatched';
                $d['expected_net_amount'] = 0;
                $d['variance_amount'] = 0;
            }
            if (!$d['supplier_id']) $errors['supplier_id'] = 'Supplier required.';
            if (!$d['supplier_invoice_number']) $errors['supplier_invoice_number'] = 'Supplier invoice number required.';
            $d['site_id'] = (int)($d['site_id'] ?? 0);
            if (!$d['site_id']) $errors['site_id'] = 'Site is required.';
            if (!$displayItems) $errors['items'] = 'At least one product line is required.';
            foreach ($displayItems as $item) {
                if ($item['batch_mode'] === 'stock' && !$item['stock_batch_id']) {
                    $errors['items'] = 'Select a stock batch, or choose Pending / Enter manually.';
                    break;
                }
                if ($item['batch_mode'] === 'manual' && (!$item['batch_number'] || !$item['expiry_date'])) {
                    $errors['items'] = 'Manual batch entry requires both batch number and expiry date.';
                    break;
                }
            }
            if (!$errors) {
                $wasNew=!$id;
                // Capture SO from POST when present (TC1 spine).
                if (isset($_POST['sales_order_id'])) {
                    $d['sales_order_id'] = (int)$_POST['sales_order_id'] ?: null;
                }
                $id ? $m->update($id, $d) : $id = $m->create($d, (int)Session::get('user_id'));
                $m->saveItems($id, $displayItems);
                $uid = (int)Session::get('user_id');
                \App\Services\TradeCaseLinker::linkDocument(
                    'supplier_invoices',
                    (int)$id,
                    'supplier_invoice',
                    (int)($d['sales_order_id'] ?? 0) ?: null,
                    (int)($d['purchase_request_id'] ?? 0) ?: null,
                    'supporting',
                    $uid
                );
                $extraMsg = '';
                if (!empty($_POST['post_to_grn'])) {
                    $post = \App\Services\SupplierInvoiceReceiptPoster::postFromInvoice((int)$id, $uid);
                    if ($post['ok']) {
                        $extraMsg = ' ' . $post['message'];
                        \App\Services\AuditService::created(
                            'Goods Receiving',
                            $post['message'],
                            (int)($post['grn_id'] ?? 0),
                            'goods_receiving',
                            ['supplier_invoice_id' => $id]
                        );
                    } else {
                        $extraMsg = ' (GRN not posted: ' . $post['message'] . ')';
                    }
                }
                $this->logActivity($wasNew?'CREATE':'UPDATE','Supplier Invoices',($wasNew?'Created ':'Updated ').'supplier invoice '.$d['supplier_invoice_number'],['record_id'=>$id,'record_type'=>'supplier_invoice','new_values'=>array_merge($d,['line_count'=>count($displayItems)]),'retention_flag'=>1]);
                Session::flash('flash_success', 'Supplier invoice saved.' . $extraMsg);
                $this->redirect('supplier_invoice_view', ['id'=>$id]);
            }
        }

        $this->render('supplier_invoices/form', [
            'pageTitle'=>$id?'Edit Supplier Invoice':'New Supplier Invoice',
            'd'=>$d,'errors'=>$errors,'suppliers'=>$m->suppliers(),
            'purchaseRequests'=>$m->purchaseRequests(),'taxCategories'=>$m->taxCategories(),
            'goodsReceivings'=>$m->goodsReceivings(),
            'sites'=>$m->siteProfiles(),
            'displayItems'=>$displayItems,'id'=>$id,
        ]);
    }
}
