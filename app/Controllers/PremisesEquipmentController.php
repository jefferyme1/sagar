<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Helpers\Auth;
use App\Models\PremisesEquipment;

class PremisesEquipmentController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('premises_equipment','view'); $m=new PremisesEquipment();
        $q=trim($_GET['q']??''); $type=trim($_GET['type']??''); $status=trim($_GET['status']??''); $siteId=trim($_GET['site_id']??'');
        $this->render('premises_equipment/index',[
            'pageTitle'=>'Premises & Equipment',
            'assets'=>$m->assets(['q'=>$q,'type'=>$type,'status'=>$status,'site_id'=>$siteId]),
            'contractors'=>$m->contractors(),
            'calibrations'=>$m->calibrations(),
            'kpis'=>$m->kpis(),
            'q'=>$q,'type'=>$type,'status'=>$status,'site_id'=>$siteId,
            'sites'=>$m->sites(),
        ]);
    }

    public function contractorsAction(): void
    {
        $this->requireAccess('premises_equipment', 'view');
        $m = new PremisesEquipment();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('premises_equipment', 'delete');
            $vid = (int)$_POST['void_id'];
            $result = $m->voidContractor($vid, trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Contractor voided. Record retained for audit. Site assignments and payment_status unchanged.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('contractors');
        }

        $q = trim($_GET['q'] ?? '');
        $rows = $m->contractors();
        if ($q !== '') {
            $ql = strtolower($q);
            $rows = array_values(array_filter($rows, static function ($c) use ($ql) {
                $hay = strtolower(($c['contractor_name'] ?? '') . ' ' . ($c['service_type'] ?? '') . ' ' . ($c['main_contact'] ?? '') . ' ' . ($c['email'] ?? ''));
                return str_contains($hay, $ql);
            }));
        }
        $this->render('premises_equipment/contractors', [
            'pageTitle' => 'Contractor Master',
            'contractors' => $rows,
            'q' => $q,
            'kpis' => $m->kpis(),
        ]);
    }

    public function addAction(): void { $this->assetForm(); }
    public function editAction(): void { $this->assetForm((int)($_GET['id']??0)); }
    public function viewAction(): void
    {
        $this->requireAccess('premises_equipment','view'); $id=(int)($_GET['id']??0); $m=new PremisesEquipment(); $asset=$m->findAsset($id); if(!$asset){Session::flash('flash_error','Asset not found.'); $this->redirect('premises_equipment');}
        $this->requireSiteAccess(!empty($asset['site_id']) ? (int)$asset['site_id'] : null, 'premises_equipment');

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->requireAccess('premises_equipment', 'edit');
            $this->verifyCsrf();
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            if (in_array($to, ['removed', 'sold'], true)) {
                $sigId = trim((string)($_POST['signature_id'] ?? ''));
                $phrase = trim((string)($_POST['signature_phrase'] ?? ''));
                $pass = trim((string)($_POST['esign_password'] ?? ''));
                if ($sigId !== '' || $phrase !== '' || $pass !== '') {
                    $auth = \App\Services\EsignService::authenticate([
                        'signature_id' => $sigId,
                        'signature_phrase' => $phrase,
                        'esign_password' => $pass,
                        'record_type' => 'equipment_asset',
                        'record_id' => $id,
                        'approval_context' => 'Asset ' . $asset['asset_tag'] . ' → ' . $to,
                        'meaning' => 'I confirm this equipment status change under e-signature.',
                    ], true);
                    if (!$auth['ok']) {
                        Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                        $this->redirect('premises_equipment_view', ['id' => $id]);
                    }
                }
            }
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                \App\Services\AuditService::updated(
                    'Premises & Equipment',
                    "Advanced asset {$asset['asset_tag']} {$result['from']} → {$result['to']}" . (is_array($auth) ? ' (e-signed)' : ''),
                    $id,
                    'equipment_asset',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('premises_equipment_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled. Advance to Removed, Sold, or Replaced.');
            $this->redirect('premises_equipment_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('premises_equipment', 'delete');
            $vid = (int)$_POST['void_id'];
            $result = $m->voidCalibration($vid, trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Calibration certificate voided. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('premises_equipment_view', ['id' => $id]);
        }

        $this->render('premises_equipment/view',[
            'pageTitle'=>$asset['asset_tag'],
            'asset'=>$asset,
            'calibrations'=>$m->calibrations($id),
            'id'=>$id,
            'nextStatuses'=>$m->allowedNextStatuses((string)$asset['status'], $asset),
            'esignSignatures'=>\App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }
    public function calibrationAddAction(): void
    {
        $this->requireAccess('premises_equipment', 'create');
        $m = new PremisesEquipment();
        $errors = [];
        $d = [
            'asset_id' => (int)($_GET['asset_id'] ?? 0),
            'calibration_date' => date('Y-m-d'),
            'certificate_file' => '',
            'next_due_date' => date('Y-m-d', strtotime('+1 year')),
            'contractor_id' => '',
            'result' => 'pass',
            'notes' => '',
        ];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                if ($k === 'certificate_file') {
                    continue;
                }
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if (empty($d['asset_id'])) {
                $errors['asset_id'] = 'Asset required.';
            }
            if (empty($d['calibration_date'])) {
                $errors['calibration_date'] = 'Calibration date required.';
            }
            if (empty($d['next_due_date'])) {
                $errors['next_due_date'] = 'Next due date required.';
            }
            $upload = \App\Helpers\UploadHelper::store('certificate_upload', 'calibration', [
                'prefix' => 'CAL',
                'allowed_extensions' => array_merge(
                    \App\Helpers\UploadHelper::DOCUMENT_EXTENSIONS,
                    \App\Helpers\UploadHelper::IMAGE_EXTENSIONS
                ),
            ]);
            if ($upload['error']) {
                $errors['certificate_file'] = $upload['error'];
            } elseif ($upload['path']) {
                $d['certificate_file'] = $upload['path'];
            } else {
                // Optional legacy path field if no file chosen
                $d['certificate_file'] = trim($_POST['certificate_file'] ?? '');
            }
            if (empty($errors)) {
                $m->createCalibration($d, (int)Session::get('user_id'));
                Session::flash('flash_success', 'Calibration certificate recorded.');
                $this->redirect('premises_equipment_view', ['id' => (int)$d['asset_id']]);
            }
        }
        $this->render('premises_equipment/calibration_form', [
            'pageTitle' => 'New Calibration',
            'd' => $d,
            'errors' => $errors,
            'assets' => $m->assets(),
            'contractors' => $m->contractors(),
        ]);
    }
    public function contractorAddAction(): void
    {
        $this->contractorForm();
    }

    public function contractorEditAction(): void
    {
        $this->contractorForm((int)($_GET['id'] ?? 0));
    }

    public function contractorViewAction(): void
    {
        $this->requireAccess('premises_equipment', 'view');
        $id = (int)($_GET['id'] ?? 0);
        $m = new PremisesEquipment();
        $c = $m->findContractor($id);
        if (!$c) {
            Session::flash('flash_error', 'Contractor not found.');
            $this->redirect('contractors');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('premises_equipment', 'delete');
            $result = $m->voidContractor($id, trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Contractor voided. Record retained for audit. Site assignments and payment_status unchanged.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('contractor_view', ['id' => $id]);
        }

        $assignments = [];
        try {
            $assignments = (new \App\Models\SiteContractorAssignment())->forContractor($id);
        } catch (\Throwable $e) {
        }
        $partyContacts = [];
        try {
            $partyContacts = (new \App\Models\PartyContact())->forParty('contractor', $id);
        } catch (\Throwable $e) {
        }
        $this->render('premises_equipment/contractor_view', [
            'pageTitle' => $c['contractor_name'],
            'c' => $c,
            'assignments' => $assignments,
            'id' => $id,
            'partyContacts' => $partyContacts,
            'partyType' => 'contractor',
            'partyId' => $id,
        ]);
    }

    private function contractorForm(int $id = 0): void
    {
        $this->requireAccess('premises_equipment', $id ? 'edit' : 'create');
        $m = new PremisesEquipment();
        $errors = [];
        $defaults = [
            'contractor_name' => '', 'service_type' => 'other', 'main_contact' => '', 'email' => '',
            'phone' => '', 'emergency_phone' => '', 'website' => '', 'portal_link' => '',
            'accounts_email' => '', 'insurance_file' => '', 'service_agreement_file' => '',
            'payment_status' => 'pending', 'notes' => '',
        ];
        if ($id) {
            $row = $m->findContractor($id);
            if (!$row) {
                Session::flash('flash_error', 'Contractor not found.');
                $this->redirect('contractors');
            }
            if (($row['status'] ?? 'active') === 'void') {
                Session::flash('flash_error', 'Cannot edit a void contractor.');
                $this->redirect('contractor_view', ['id' => $id]);
            }
            $d = array_merge($defaults, $row);
        } else {
            $d = $defaults;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($defaults) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if ($d['contractor_name'] === '') {
                $errors['contractor_name'] = 'Contractor name required.';
            }
            if (empty($errors)) {
                if ($id) {
                    $m->updateContractor($id, $d);
                    Session::flash('flash_success', 'Contractor updated.');
                } else {
                    $id = $m->createContractor($d, (int)Session::get('user_id'));
                    Session::flash('flash_success', 'Contractor recorded in Contractor Master.');
                }
                $this->redirect('contractor_view', ['id' => $id]);
            }
        }
        $this->render('premises_equipment/contractor_form', [
            'pageTitle' => $id ? 'Edit Contractor' : 'New Contractor',
            'd' => $d,
            'errors' => $errors,
            'id' => $id,
        ]);
    }

    private function assetForm(int $id=0): void
    {
        $this->requireAccess('premises_equipment',$id?'edit':'create');
        $m=new PremisesEquipment();
        $errors=[];
        $d=$id?($m->findAsset($id)?:[]):[
            'asset_name'=>'','asset_type'=>'fridge','serial_number'=>'','site'=>'','site_id'=>Auth::primarySiteId()??'',
            'location'=>'','make_model'=>'','purchase_date'=>'','purchase_invoice'=>'','warranty_expiry'=>'',
            'calibration_required'=>'1','qualification_status'=>'pending','mapping_status'=>'pending','logger_id'=>'',
            'emergency_plan'=>'','service_date'=>'','contractor_id'=>'','status'=>'qualification_pending','notes'=>''
        ];
        if(!$d){Session::flash('flash_error','Asset not found.'); $this->redirect('premises_equipment');}
        $old = $id ? $d : null;
        if($id){
            $this->requireSiteAccess(!empty($d['site_id']) ? (int)$d['site_id'] : null, 'premises_equipment');
            if (in_array((string)($d['status'] ?? ''), ['removed', 'sold', 'replaced'], true)) {
                Session::flash('flash_error', "Cannot edit asset in status {$d['status']}.");
                $this->redirect('premises_equipment_view', ['id' => $id]);
            }
        }
        if($_SERVER['REQUEST_METHOD']==='POST'){
            $this->verifyCsrf();
            foreach(['asset_name','asset_type','serial_number','site','site_id','location','make_model','purchase_date','purchase_invoice','warranty_expiry','calibration_required','qualification_status','mapping_status','logger_id','emergency_plan','service_date','contractor_id','status','notes'] as $k){
                if ($k === 'site') {
                    continue; // synced snapshot via applySiteId — no free-text write
                }
                $d[$k]=trim($_POST[$k]??'');
            }
            $d['site_id'] = (int)($_POST['site_id'] ?? $d['site_id'] ?? 0);
            $d['site'] = '';
            if(empty($d['asset_name'])) $errors['asset_name']='Asset name required.';
            if(!(int)$d['site_id']){
                $errors['site_id']='Site required.';
            } elseif(!Auth::canAccessSite((int)$d['site_id'])){
                $errors['site_id']='You do not have access to the selected site.';
            }
            if ($id) {
                $newStatus = (string)($d['status'] ?? $old['status']);
                if (!$m->isAllowedStatusChange((string)$old['status'], $newStatus, $old)) {
                    $errors['status'] = 'Illegal status jump. Use Advance status on the view (one step at a time).';
                    $d['status'] = $old['status'];
                    $newStatus = (string)$old['status'];
                }
                $needsOptionalEsign = in_array($newStatus, ['removed', 'sold'], true)
                    && (string)$old['status'] !== $newStatus;
                if ($needsOptionalEsign && empty($errors)) {
                    $sigId = trim((string)($_POST['signature_id'] ?? ''));
                    $phrase = trim((string)($_POST['signature_phrase'] ?? ''));
                    $pass = trim((string)($_POST['esign_password'] ?? ''));
                    if ($sigId !== '' || $phrase !== '' || $pass !== '') {
                        $auth = \App\Services\EsignService::authenticate([
                            'signature_id' => $sigId,
                            'signature_phrase' => $phrase,
                            'esign_password' => $pass,
                            'record_type' => 'equipment_asset',
                            'record_id' => $id,
                            'approval_context' => 'Asset ' . ($old['asset_tag'] ?? $id) . ' → ' . $newStatus,
                            'meaning' => 'I confirm this equipment status change under e-signature.',
                        ], true);
                        if (!$auth['ok']) {
                            $errors = array_merge($errors, $auth['errors']);
                        }
                    }
                }
            } else {
                if (!isset(PremisesEquipment::CREATE_STATUSES[$d['status'] ?? ''])) {
                    $errors['status'] = 'New assets must start as Qualification Pending or Active.';
                    $d['status'] = 'qualification_pending';
                }
            }
            if(empty($errors)){
                $id?$m->updateAsset($id,$d):$id=$m->createAsset($d,(int)Session::get('user_id'));
                Session::flash('flash_success','Asset saved.');
                $this->redirect('premises_equipment_view',['id'=>$id]);
            }
        }
        $allowedStatuses = $id
            ? array_unique(array_merge([(string)$old['status']], $m->allowedNextStatuses((string)$old['status'], $old)))
            : array_keys(PremisesEquipment::CREATE_STATUSES);
        $this->render('premises_equipment/asset_form',[
            'pageTitle'=>$id?'Edit Asset':'New Asset',
            'd'=>$d,'errors'=>$errors,
            'contractors'=>$m->contractors(),
            'sites'=>$m->sites(),
            'id'=>$id,
            'allowedStatuses'=>$allowedStatuses,
            'esignSignatures'=>\App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }
}
