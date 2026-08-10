<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\AccountsFinance;

class AccountsFinanceController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('accounts_finance','view'); $m=new AccountsFinance();
        $credit = $m->supplierCreditSummary();
        $this->render('accounts_finance/index',[
            'pageTitle'=>'Accounts & Tax',
            'kpis'=>$m->kpis(),
            'payments'=>$m->paymentTracker(),
            'vatRows'=>$m->vatRows(),
            'contractorInvoices'=>$m->contractorInvoices(),
            'taxCategories'=>$m->taxCategories(),
            'assetPurchases'=>$m->assetPurchases(),
            'creditRows'=>array_slice($credit, 0, 6),
        ]);
    }
    public function paymentsAction(): void
    {
        $this->requireAccess('accounts_finance','view');
        $m = new AccountsFinance();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('accounts_finance', 'void');
            $result = $m->voidAccountPayment((int)$_POST['void_id'], trim((string)($_POST['void_reason'] ?? '')));
            \App\Core\Session::flash(
                $result['ok'] ? 'flash_success' : 'flash_error',
                $result['ok'] ? 'Payment ledger row voided (record retained).' : $result['message']
            );
            $this->redirect('payment_tracker');
        }

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('accounts_finance', 'export');
            $this->csv('payment_tracker', $m->paymentTracker());
        }
        $this->render('accounts_finance/payments', [
            'pageTitle' => 'Payment Tracker',
            'payments' => $m->paymentTracker(),
            'ledgerPayments' => $m->accountPayments(),
        ]);
    }

    /** Rule-based cash flow + supplier credit cockpit (no AI). */
    public function cashFlowAction(): void
    {
        $this->requireAccess('accounts_finance', 'view');
        $m = new AccountsFinance();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quick_credit_supplier_id'])) {
            $this->verifyCsrf();
            if (!hasAccess('suppliers', 'edit') && !hasAccess('accounts_finance', 'edit')) {
                \App\Core\Session::flash('flash_error', 'You do not have permission to set supplier credit limits.');
                $this->redirect('accounts_cash_flow');
            }
            $result = $m->updateSupplierCreditQuick((int)$_POST['quick_credit_supplier_id'], [
                'credit_limit' => trim((string)($_POST['credit_limit'] ?? '')),
                'direct_debit_day' => trim((string)($_POST['direct_debit_day'] ?? '')),
                'credit_warning_pct' => trim((string)($_POST['credit_warning_pct'] ?? '80')),
            ]);
            \App\Core\Session::flash($result['ok'] ? 'flash_success' : 'flash_error', $result['message']);
            $this->logActivity(
                'UPDATE',
                'Accounts & Tax',
                $result['message'],
                ['record_id' => (int)$_POST['quick_credit_supplier_id'], 'record_type' => 'supplier_credit', 'retention_flag' => 1]
            );
            $this->redirect('accounts_cash_flow');
        }

        $credit = $m->supplierCreditSummary();
        $buckets = $m->cashFlowBuckets();
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('accounts_finance', 'export');
            $this->csv('cash_flow_supplier_credit', $credit);
        }
        $tracked = array_values(array_filter($credit, static fn($r) => ($r['credit_limit'] ?? null) !== null && (float)$r['credit_limit'] > 0));
        $this->render('accounts_finance/cash_flow', [
            'pageTitle' => 'Cash Flow & Credit',
            'breadcrumb' => [
                ['label' => 'Accounts & Tax', 'url' => \App\Core\Url::to('accounts_finance')],
                ['label' => 'Cash Flow & Credit'],
            ],
            'creditRows' => $credit,
            'creditTracked' => $tracked,
            'creditRemainingTotal' => array_sum(array_map(static fn($r) => (float)($r['credit_remaining'] ?? 0), $tracked)),
            'creditUsedTotal' => array_sum(array_map(static fn($r) => (float)($r['credit_used'] ?? 0), $tracked)),
            'buckets' => $buckets,
            'guidelines' => $m->cashFlowGuidelines($credit),
        ]);
    }
    public function invoicePaymentAction(): void
    {
        $this->requireAccess('accounts_finance','edit');
        $m=new AccountsFinance();
        $type=(string)($_GET['type']??'');
        $id=(int)($_GET['id']??0);
        $row=$m->invoicePayment($type,$id);
        if(!$row){\App\Core\Session::flash('flash_error','Invoice payment record not found.');$this->redirect('payment_tracker');}
        $d=['payment_status'=>$row['payment_status'],'paid_date'=>$row['paid_date']??'','bank_reference'=>$row['bank_reference']??''];
        if($_SERVER['REQUEST_METHOD']==='POST'){
            $this->verifyCsrf();
            foreach($d as $k=>$v)$d[$k]=trim($_POST[$k]??'');
            $m->updateInvoicePayment($type,$id,$d);
            $this->logActivity('UPDATE','Accounts & Tax',"Updated {$type} invoice payment: {$row['reference']}",['record_id'=>$id,'record_type'=>$type.'_invoice','old_values'=>$row,'new_values'=>$d,'retention_flag'=>1]);
            \App\Core\Session::flash('flash_success','Payment details updated. Commercial and GDP line data was not changed.');
            $this->redirect('payment_tracker');
        }
        $this->render('accounts_finance/payment_form',['pageTitle'=>'Update Invoice Payment','row'=>$row,'d'=>$d,'type'=>$type,'id'=>$id]);
    }
    public function vatAction(): void
    {
        $this->requireAccess('accounts_finance','view'); $m=new AccountsFinance();
        if(isset($_GET['export']) && $_GET['export']==='csv') {
            $this->requireAccess('accounts_finance', 'export');
            $this->csv('vat_report',$m->vatRows());
        }
        $this->render('accounts_finance/vat',['pageTitle'=>'VAT Report','rows'=>$m->vatRows()]);
    }
    public function exportPackAction(): void
    {
        $this->requireAccess('accounts_finance','view');
        $this->requireAccess('accounts_finance', 'export');
        $m=new AccountsFinance();
        $pack=[
            'vat_report'=>$m->vatRows(),
            'payment_tracker'=>$m->paymentTracker(),
            'contractor_invoices'=>$m->contractorInvoices(),
            'asset_purchases'=>$m->assetPurchases(),
            'accounts_communications'=>$m->communicationLog(),
            'credit_notes'=>$m->creditNotes(),
        ];
        $format = strtolower($_GET['format'] ?? 'json');
        $stamp = date('Y-m-d');

        if ($format === 'zip' && class_exists('ZipArchive')) {
            $tmp = tempnam(sys_get_temp_dir(), 'acct_pack_');
            $zip = new \ZipArchive();
            if ($zip->open($tmp, \ZipArchive::OVERWRITE) === true) {
                foreach ($pack as $name => $rows) {
                    $zip->addFromString($name . '_' . $stamp . '.csv', $this->csvString($rows));
                }
                $zip->addFromString('README.txt', "AARJAY GDP Portal accountant export pack\nGenerated: {$stamp}\nFiles: VAT report, payment tracker, contractor invoices, asset purchases, accounts communications, credit notes.\n");
                $zip->close();
                header('Content-Type: application/zip');
                header('Content-Disposition: attachment; filename="accountant_export_pack_' . $stamp . '.zip"');
                header('Content-Length: ' . filesize($tmp));
                readfile($tmp); @unlink($tmp); exit;
            }
        }

        if ($format === 'csv') {
            // Single combined CSV with a section column, useful where ZipArchive is unavailable.
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="accountant_export_pack_' . $stamp . '.csv"');
            $fh=fopen('php://output','w');
            foreach ($pack as $section => $rows) {
                fputcsv($fh, []); fputcsv($fh, [strtoupper(str_replace('_',' ', $section))]);
                if ($rows) { fputcsv($fh, array_keys($rows[0])); foreach($rows as $r){ fputcsv($fh, $r); } }
                else { fputcsv($fh, ['No rows']); }
            }
            fclose($fh); exit;
        }

        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="accountant_export_pack_'.$stamp.'.json"');
        echo json_encode($pack, JSON_PRETTY_PRINT); exit;
    }

    private function csvString(array $rows): string
    {
        $fh = fopen('php://temp', 'r+');
        if ($rows) { fputcsv($fh, array_keys($rows[0])); foreach ($rows as $r) { fputcsv($fh, $r); } }
        else { fputcsv($fh, ['No rows']); }
        rewind($fh); return stream_get_contents($fh) ?: '';
    }

    public function creditNotesAction(): void
    {
        $this->requireAccess('credit_notes','view');
        $m = new \App\Models\CreditNote();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('credit_notes', 'void');
            $result = $m->void((int)$_POST['void_id'], trim((string)($_POST['void_reason'] ?? '')));
            \App\Core\Session::flash($result['ok'] ? 'flash_success' : 'flash_error', $result['ok'] ? 'Credit note voided (record retained).' : $result['message']);
            $this->redirect('credit_notes');
        }

        $this->render('accounts_finance/credit_notes', ['pageTitle' => 'Credit Notes', 'rows' => $m->rows()]);
    }

    public function creditNoteViewAction(): void
    {
        $this->requireAccess('credit_notes', 'view');
        $m = new \App\Models\CreditNote();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->findForView($id);
        if (!$row) {
            \App\Core\Session::flash('flash_error', 'Credit note not found.');
            $this->redirect('credit_notes');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('credit_notes', 'void');
            $result = $m->void((int)$_POST['void_id'], trim((string)($_POST['void_reason'] ?? '')));
            \App\Core\Session::flash($result['ok'] ? 'flash_success' : 'flash_error', $result['ok'] ? 'Credit note voided (record retained).' : $result['message']);
            $this->redirect($result['ok'] ? 'credit_notes' : 'credit_note_view', $result['ok'] ? [] : ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('credit_notes', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            if ($to === 'issued' && $m->issueRequiresEsign($id)) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'credit_note',
                    'record_id' => $id,
                    'approval_context' => 'Credit note issue ' . $row['credit_number'] . ' → issued (GDP-linked return)',
                    'meaning' => 'I issue this credit note linked to a GDP return. Commercial amounts and reason are accurate for the declared scope.',
                ], true);
                if (!$auth['ok']) {
                    \App\Core\Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('credit_note_view', ['id' => $id]);
                }
            }
            $result = $m->advanceStatus($id, $to, (int)\App\Core\Session::get('user_id'));
            if ($result['ok']) {
                \App\Services\AuditService::updated(
                    'Credit Notes',
                    "Advanced credit note {$row['credit_number']} {$result['from']} → {$result['to']}" . ($to === 'issued' && is_array($auth) ? ' (e-signed)' : ''),
                    $id,
                    'credit_note',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                \App\Core\Session::flash('flash_success', $result['message']);
            } else {
                \App\Core\Session::flash('flash_error', $result['message']);
            }
            $this->redirect('credit_note_view', ['id' => $id]);
        }

        $this->render('accounts_finance/credit_note_view', [
            'pageTitle' => $row['credit_number'],
            'row' => $row,
            'id' => $id,
            'linkedReturns' => $m->linkedReturns($id),
            'gdpLinked' => $m->isGdpLinked($id),
            'nextStatuses' => $m->allowedNextStatuses((string)$row['status'], $row),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    public function creditNoteAddAction(): void
    {
        $this->requireAccess('credit_notes','create'); $m=new AccountsFinance(); $errors=[]; $d=['linked_invoice_reference'=>'','customer_invoice_id'=>(int)($_GET['customer_invoice_id']??0),'sales_order_id'=>'','dispatch_id'=>'','party_type'=>'customer','party_name'=>'','reason'=>'','net_amount'=>'0','vat_amount'=>'0','gross_amount'=>'0','credit_date'=>date('Y-m-d'),'status'=>'draft','tax_category_id'=>'','site_id'=>\App\Helpers\Auth::primarySiteId() ?? 0];
        if ($d['customer_invoice_id']) {
            $invoice=(new \App\Models\CustomerInvoice())->findForView((int)$d['customer_invoice_id']);
            if ($invoice) {
                $d['linked_invoice_reference']=$invoice['invoice_number'];
                $d['sales_order_id']=$invoice['sales_order_id']??'';
                $d['party_name']=$invoice['customer_name']??'';
                if (!empty($invoice['site_id'])) {
                    $d['site_id']=(int)$invoice['site_id'];
                }
            }
        }
        if($_SERVER['REQUEST_METHOD']==='POST'){
            $this->verifyCsrf();
            foreach(array_keys($d) as $k){$d[$k]=trim($_POST[$k]??'');}
            $d['status']='draft';
            $d['site_id']=(int)($d['site_id']??0);
            if(empty($d['reason']))$errors['reason']='Reason required.';
            if(!$d['site_id'])$errors['site_id']='Site is required.';
            if(empty($errors)){
                $newId=$m->createCreditNote($d,(int)\App\Core\Session::get('user_id'));
                \App\Core\Session::flash('flash_success','Credit note created as draft. Advance status on the view to issue.');
                $this->redirect('credit_note_view',['id'=>$newId]);
            }
        }
        $this->render('accounts_finance/credit_note_form',['pageTitle'=>'New Credit Note','d'=>$d,'errors'=>$errors,'taxCategories'=>$m->taxCategories(),'sites'=>(new \App\Models\CreditNote())->siteProfiles()]);
    }
    public function communicationsAction(): void
    {
        $this->requireAccess('accounts_finance', 'view');
        $m = new AccountsFinance();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost(
                'accounts_finance',
                'accounts_communication_log',
                'Accounts Communication Log',
                'accounts_communication_log',
                'subject',
                'accounts_communications'
            );
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->requireAccess('accounts_finance', 'edit');
            $this->verifyCsrf();
            $id = (int)($_POST['advance_id'] ?? 0);
            $to = trim((string)$_POST['advance_status']);
            $result = $m->advanceCommunicationStatus($id, $to, (int)\App\Core\Session::get('user_id'));
            if ($result['ok']) {
                \App\Services\AuditService::updated(
                    'Accounts Communication Log',
                    "Advanced communication {$result['from']} → {$result['to']}",
                    $id,
                    'accounts_communication_log',
                    ['status' => $result['from']],
                    ['status' => $result['to']]
                );
                \App\Core\Session::flash('flash_success', $result['message']);
            } else {
                \App\Core\Session::flash('flash_error', $result['message']);
            }
            $this->redirect('accounts_communications');
        }

        $this->render('accounts_finance/communications', [
            'pageTitle' => 'Accounts Communication Log',
            'rows' => $m->communicationLog(),
        ]);
    }

    public function communicationAddAction(): void
    {
        $this->requireAccess('accounts_finance', 'create');
        $m = new AccountsFinance();
        $errors = [];
        $d = [
            'communication_date' => date('Y-m-d'),
            'party_type' => 'accountant',
            'party_name' => '',
            'subject' => '',
            'notes' => '',
            'status' => 'open',
        ];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if (!isset(AccountsFinance::COMM_CREATE_STATUSES[$d['status']])) {
                $d['status'] = 'open';
            }
            if (empty($d['subject'])) {
                $errors['subject'] = 'Subject required.';
            }
            if (empty($errors)) {
                $m->createCommunication($d, (int)\App\Core\Session::get('user_id'));
                \App\Core\Session::flash('flash_success', 'Communication logged.');
                $this->redirect('accounts_communications');
            }
        }
        $this->render('accounts_finance/communication_form', [
            'pageTitle' => 'New Accounts Communication',
            'd' => $d,
            'errors' => $errors,
        ]);
    }

    private function csv(string $name,array $rows): void
    {
        header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="'.$name.'_'.date('Y-m-d').'.csv"');
        $fh=fopen('php://output','w'); if($rows){ fputcsv($fh,array_keys($rows[0])); foreach($rows as $r) fputcsv($fh,$r); } fclose($fh); exit;
    }
}
