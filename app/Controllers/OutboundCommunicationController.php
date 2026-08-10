<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\OutboundCommunication;
use App\Services\AuditService;

final class OutboundCommunicationController extends Controller
{
    public function dispatchAction(): void {$this->compose('dispatch',(int)($_GET['id']??0));}
    public function customerInvoiceAction(): void {$this->compose('customer_invoice',(int)($_GET['id']??0));}
    public function creditNoteAction(): void {$this->compose('credit_note',(int)($_GET['id']??0));}

    private function compose(string $type,int $id): void
    {
        $module=$type==='dispatch'?'dispatches':($type==='credit_note'?'accounts_finance':'customer_invoices');$this->requireAccess($module,'view');
        $model=new OutboundCommunication();$context=$type==='dispatch'?$model->dispatchContext($id):($type==='credit_note'?$model->creditNoteContext($id):$model->customerInvoiceContext($id));
        if(!$context){Session::flash('flash_error','Linked document was not found.');$this->redirect($type==='dispatch'?'dispatches':($type==='credit_note'?'credit_notes':'customer_invoices'));}
        $d=['recipient_email'=>$context['recipient_email']??'','subject'=>$context['subject'],'body'=>$context['body']];$errors=[];
        if($_SERVER['REQUEST_METHOD']==='POST'){$this->verifyCsrf();foreach(array_keys($d) as $key)$d[$key]=trim($_POST[$key]??'');if(!filter_var($d['recipient_email'],FILTER_VALIDATE_EMAIL))$errors['recipient_email']='A valid recipient email is required.';if(!$d['subject'])$errors['subject']='Subject is required.';if(!$d['body'])$errors['body']='Message is required.';if(empty($errors)){try{$communicationId=$model->send($context,$d,(int)Session::get('user_id'));AuditService::created('Outbound Communication','Email sent',$communicationId,'outbound_communication',['type'=>$type,'record_id'=>$id,'recipient'=>$d['recipient_email']]);Session::flash('flash_success','Email sent and recorded.');$this->redirect($type==='dispatch'?'dispatch_view':($type==='credit_note'?'credit_notes':'customer_invoice_view'),['id'=>$id]);}catch(\Throwable $e){$errors['send']=$e->getMessage().' The failed attempt has been retained in the communication log.';}}}
        $this->render('communications/compose',['pageTitle'=>'Send '.($type==='dispatch'?'Consignment':($type==='credit_note'?'Credit Note':'Invoice')).' Email','context'=>$context,'d'=>$d,'errors'=>$errors,'type'=>$type,'id'=>$id]);
    }
}
