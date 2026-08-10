<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Core\Session;
use App\Models\ContractorInvoice;
use App\Services\AuditService;

class ContractorInvoiceController extends Controller
{
 public function indexAction(): void
 {
  $this->requireAccess('contractor_invoices','view');
  $m=new ContractorInvoice();
  $this->render('contractor_invoices/index',['pageTitle'=>'Contractor Invoices','rows'=>$m->rows(),'kpis'=>$m->kpis()]);
 }

 public function addAction(): void { $this->form(); }

 public function editAction(): void
 {
  $id=(int)($_GET['id']??0);
  $row=(new ContractorInvoice())->find($id);
  if($row && ($row['status']??'')==='void'){
   Session::flash('flash_error','Void invoices cannot be edited.');
   $this->redirect('contractor_invoice_view',['id'=>$id]);
  }
  if($row && ($row['status']??'draft')!=='draft'){
   Session::flash('flash_error','Non-draft contractor invoices are locked. Use Advance status / Void; payment updates stay with Accounts & Tax.');
   $this->redirect('contractor_invoice_view',['id'=>$id]);
  }
  $this->form($id);
 }

 public function viewAction(): void
 {
  $this->requireAccess('contractor_invoices','view');
  $m=new ContractorInvoice();
  $id=(int)($_GET['id']??0);
  $row=$m->findForView($id);
  if(!$row){
   Session::flash('flash_error','Contractor invoice not found.');
   $this->redirect('contractor_invoices');
  }

  if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['advance_status'])){
   $this->verifyCsrf();
   $this->requireAccess('contractor_invoices','edit');
   $to=trim((string)$_POST['advance_status']);
   $result=$m->advanceStatus($id,$to,(int)Session::get('user_id'));
   if($result['ok']){
    AuditService::updated(
     'Contractor Invoices',
     "Advanced invoice {$row['invoice_number']} {$result['from']} → {$result['to']}",
     $id,
     'contractor_invoice',
     ['status'=>$result['from']],
     ['status'=>$result['to']]
    );
    Session::flash('flash_success',$result['message']);
   } else {
    Session::flash('flash_error',$result['message']);
   }
   $this->redirect('contractor_invoice_view',['id'=>$id]);
  }

  if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['void_id'])){
   $this->verifyCsrf();
   $this->requireAccess('contractor_invoices','edit');
   $reason=trim((string)($_POST['void_reason']??''));
   $result=$m->void($id,$reason);
   if($result['ok']){
    Session::flash('flash_success',$result['message']);
   } else {
    Session::flash('flash_error',$result['message']);
   }
   $this->redirect('contractor_invoice_view',['id'=>$id]);
  }

  $this->render('contractor_invoices/view',[
   'pageTitle'=>$row['invoice_number'],
   'row'=>$row,
   'id'=>$id,
   'nextStatuses'=>$m->allowedNextStatuses((string)$row['status'],$row),
  ]);
 }

 private function form(int $id=0): void
 {
  $this->requireAccess('contractor_invoices',$id?'edit':'create');
  $m=new ContractorInvoice();
  $errors=[];
  $d=$id?($m->find($id)?:[]):[
   'contractor_id'=>'','invoice_number'=>'','invoice_date'=>date('Y-m-d'),
   'due_date'=>date('Y-m-d',strtotime('+30 days')),'net_amount'=>'0','vat_rate'=>'20',
   'vat_amount'=>'0','gross_amount'=>'0','tax_category_id'=>'','bank_reference'=>'',
   'status'=>'draft','paid_date'=>'','attachment_file'=>'','notes'=>'',
  ];
  if(!$d){
   Session::flash('flash_error','Contractor invoice not found.');
   $this->redirect('contractor_invoices');
  }
  $old=$id?$d:null;

  if($_SERVER['REQUEST_METHOD']==='POST'){
   $this->verifyCsrf();
   foreach(array_keys($d) as $k){
    if(!in_array($k,['id','created_at','updated_at','created_by','status_changed_at','void_reason'],true)){
     $d[$k]=trim($_POST[$k]??'');
    }
   }
   if(!$d['contractor_id'])$errors['contractor_id']='Contractor required.';
   if(!$d['invoice_number'])$errors['invoice_number']='Invoice number required.';
   if($id){
    $newStatus=(string)($d['status']??$old['status']);
    if(!$m->isAllowedStatusChange((string)$old['status'],$newStatus,$old)){
     $errors['status']='Illegal status jump. Use Advance status on the view.';
     $d['status']=$old['status'];
    }
   } else {
    if(!isset(ContractorInvoice::CREATE_STATUSES[$d['status']??''])){
     $errors['status']='New invoices must start as Draft, Sent, or Pending.';
     $d['status']='draft';
    }
   }
   if(empty($errors)){
    $id?$m->update($id,$d):$id=$m->create($d,(int)Session::get('user_id'));
    Session::flash('flash_success','Contractor invoice saved.');
    $this->redirect('contractor_invoice_view',['id'=>$id]);
   }
  }

  $allowedStatuses=$id
   ? array_unique(array_merge([(string)$old['status']],$m->allowedNextStatuses((string)$old['status'],$old)))
   : array_keys(ContractorInvoice::CREATE_STATUSES);

  $this->render('contractor_invoices/form',[
   'pageTitle'=>$id?'Edit Contractor Invoice':'New Contractor Invoice',
   'd'=>$d,
   'errors'=>$errors,
   'contractors'=>$m->contractors(),
   'taxCategories'=>$m->taxCategories(),
   'id'=>$id,
   'allowedStatuses'=>$allowedStatuses,
  ]);
 }
}
