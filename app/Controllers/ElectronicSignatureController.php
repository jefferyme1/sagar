<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\ElectronicSignature;
use App\Services\AuditService;
use App\Services\EsignService;

class ElectronicSignatureController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('electronic_signatures', 'view');
        $m = new ElectronicSignature();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->requireAccess('electronic_signatures', 'edit');
            $this->verifyCsrf();
            $id = (int)($_POST['advance_id'] ?? 0);
            $to = trim((string)$_POST['advance_status']);
            $row = $m->findSignature($id);
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Electronic Signatures',
                    'Advanced signature ' . ($row['signature_label'] ?? '#' . $id) . " {$result['from']} → {$result['to']}",
                    $id,
                    'electronic_signature',
                    ['status' => $result['from']],
                    ['status' => $result['to']]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('electronic_signatures');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->requireAccess('electronic_signatures', 'delete');
            $this->verifyCsrf();
            $id = (int)$_POST['void_id'];
            $result = $m->voidRecord($id, trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Signature profile revoked. Phrase hash retained; cannot authenticate.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('electronic_signatures');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_approval_id'])) {
            $this->requireAccess('electronic_signatures', 'delete');
            $this->verifyCsrf();
            $id = (int)$_POST['void_approval_id'];
            $result = $m->voidApproval($id, trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Approval signature voided. Evidence retained with void status.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('electronic_signatures');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled. Use Revoke with a mandatory reason.');
            $this->redirect('electronic_signatures');
        }

        $this->render('electronic_signatures/index', [
            'pageTitle' => 'Electronic Signatures',
            'signatures' => $m->signatures(),
            'approvals' => $m->approvals(),
            'kpis' => $m->kpis(),
        ]);
    }

    public function addAction(): void
    {
        $this->signatureForm();
    }

    public function editAction(): void
    {
        $this->signatureForm((int)($_GET['id'] ?? 0));
    }

    public function approvalAddAction(): void
    {
        $this->requireAccess('electronic_signatures', 'create');
        $errors = [];
        $uid = (int)Session::get('user_id');

        $d = [
            'record_type' => $_GET['record_type'] ?? 'other',
            'record_id' => $_GET['record_id'] ?? '',
            'approval_context' => '',
            'user_id' => $uid,
            'signature_id' => '',
            'signature_phrase' => '',
            'meaning' => 'I approve this GDP record as an authorised signatory.',
            'notes' => '',
            'password' => '',
            'role_at_signing' => (string)Session::get('user_role'),
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['record_type', 'record_id', 'approval_context', 'signature_id', 'signature_phrase', 'meaning', 'notes'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['password'] = (string)($_POST['password'] ?? $_POST['esign_password'] ?? '');
            $d['user_id'] = $uid;
            $d['role_at_signing'] = (string)Session::get('user_role');

            $result = EsignService::authenticate([
                'signature_id' => $d['signature_id'],
                'signature_phrase' => $d['signature_phrase'],
                'password' => $d['password'],
                'record_type' => $d['record_type'],
                'record_id' => $d['record_id'],
                'approval_context' => $d['approval_context'],
                'meaning' => $d['meaning'],
                'notes' => $d['notes'],
            ], true);

            if (!$result['ok']) {
                $errors = $result['errors'];
            } else {
                Session::flash('flash_success', 'Authenticated electronic approval recorded (profile + phrase + password).');
                $returnRoute = trim($_POST['return_route'] ?? $_GET['return_route'] ?? '');
                $returnId = (int)($_POST['return_id'] ?? $_GET['return_id'] ?? 0);
                if ($returnRoute !== '' && preg_match('/^[a-z0-9_]+$/', $returnRoute)) {
                    $this->redirect($returnRoute, $returnId > 0 ? ['id' => $returnId] : []);
                }
                $this->redirect('electronic_signatures');
            }
        }

        $d['password'] = '';
        $d['signature_phrase'] = '';

        $this->render('electronic_signatures/approval_form', [
            'pageTitle' => 'New Approval Signature',
            'd' => $d,
            'errors' => $errors,
            'signatures' => EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    private function signatureForm(int $id = 0): void
    {
        $this->requireAccess('electronic_signatures', $id ? 'edit' : 'create');
        $m = new ElectronicSignature();
        $errors = [];
        $d = $id
            ? ($m->findSignature($id) ?: [])
            : ['user_id' => (string)Session::get('user_id'), 'signature_label' => '', 'signature_phrase' => '', 'purpose' => 'approval', 'status' => 'active'];

        if ($id && !$d) {
            Session::flash('flash_error', 'Signature not found.');
            $this->redirect('electronic_signatures');
        }
        if ($id && ($d['status'] ?? '') === 'revoked') {
            Session::flash('flash_error', 'Cannot edit a revoked signature profile.');
            $this->redirect('electronic_signatures');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['user_id', 'signature_label', 'signature_phrase', 'purpose'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            // Status locked on form — advance/revoke own transitions
            if (!$id) {
                $d['status'] = 'active';
            }
            if (!$d['user_id']) {
                $errors['user_id'] = 'User required.';
            }
            if (!$d['signature_label']) {
                $errors['signature_label'] = 'Label required.';
            }
            if (!$id && !$d['signature_phrase']) {
                $errors['signature_phrase'] = 'Signature phrase required.';
            }
            if (empty($errors)) {
                if ($id) {
                    $old = $m->findSignature($id);
                    $m->updateSignature($id, $d);
                    AuditService::updated('Electronic Signatures', 'Updated electronic signature profile', $id, 'electronic_signature', $old ?: [], [
                        'user_id' => $d['user_id'],
                        'signature_label' => $d['signature_label'],
                        'purpose' => $d['purpose'],
                        'status' => $old['status'] ?? null,
                    ]);
                } else {
                    $id = $m->createSignature($d, (int)Session::get('user_id'));
                    AuditService::created('Electronic Signatures', 'Created electronic signature profile', $id, 'electronic_signature', [
                        'user_id' => $d['user_id'],
                        'signature_label' => $d['signature_label'],
                        'purpose' => $d['purpose'],
                    ]);
                }
                Session::flash('flash_success', 'Electronic signature saved.');
                $this->redirect('electronic_signatures');
            }
        }

        $this->render('electronic_signatures/form', [
            'pageTitle' => $id ? 'Edit Electronic Signature' : 'New Electronic Signature',
            'd' => $d,
            'errors' => $errors,
            'users' => $m->users(),
            'id' => $id,
        ]);
    }
}
