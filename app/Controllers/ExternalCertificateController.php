<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\ExternalCertificate;
use App\Services\AuditService;
use App\Services\SoftLifecycle;

class ExternalCertificateController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('external_certificates', 'view');
        $m = new ExternalCertificate();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('external_certificates', 'void');
            $id = (int)$_POST['void_id'];
            $reason = trim((string)($_POST['void_reason'] ?? ''));
            $result = $m->voidRecord($id, $reason);
            if ($result['ok']) {
                Session::flash('flash_success', 'Certificate voided. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('external_certificates');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled. Use Void with a mandatory reason.');
            $this->redirect('external_certificates');
        }

        $q = trim($_GET['q'] ?? '');
        $type = trim($_GET['type'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $this->render('external_certificates/index', [
            'pageTitle' => 'External Certificates',
            'rows' => $m->rows(['q' => $q, 'type' => $type, 'status' => $status]),
            'kpis' => $m->kpis(),
            'q' => $q,
            'type' => $type,
            'status' => $status,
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
        $this->requireAccess('external_certificates', 'view');
        $m = new ExternalCertificate();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->findForView($id);
        if (!$row) {
            Session::flash('flash_error', 'Certificate not found.');
            $this->redirect('external_certificates');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->requireAccess('external_certificates', 'edit');
            $this->verifyCsrf();
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            if ($to === 'superseded') {
                $sigId = trim((string)($_POST['signature_id'] ?? ''));
                $phrase = trim((string)($_POST['signature_phrase'] ?? ''));
                $pass = trim((string)($_POST['esign_password'] ?? ''));
                if ($sigId !== '' || $phrase !== '' || $pass !== '') {
                    $auth = \App\Services\EsignService::authenticate([
                        'signature_id' => $sigId,
                        'signature_phrase' => $phrase,
                        'esign_password' => $pass,
                        'record_type' => 'external_certificate',
                        'record_id' => $id,
                        'approval_context' => 'Supersede certificate ' . ($row['certificate_number'] ?? $id),
                        'meaning' => 'I supersede this external certificate under optional e-signature.',
                    ], true);
                    if (!$auth['ok']) {
                        Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                        $this->redirect('external_certificate_view', ['id' => $id]);
                    }
                }
            }
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'External Certificates',
                    "Advanced certificate {$row['certificate_number']} {$result['from']} → {$result['to']}" . (is_array($auth) ? ' (e-signed)' : ''),
                    $id,
                    'external_certificate',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('external_certificate_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('external_certificates', 'void');
            $result = SoftLifecycle::void(
                'external_certificates',
                $id,
                trim((string)($_POST['void_reason'] ?? '')),
                'External Certificates',
                'external_certificate',
                $row['certificate_number'] ?? ('#' . $id)
            );
            if ($result['ok']) {
                Session::flash('flash_success', 'Certificate voided. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('external_certificate_view', ['id' => $id]);
        }

        $this->render('external_certificates/view', [
            'pageTitle' => $row['certificate_number'],
            'row' => $row,
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$row['status'], $row),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('external_certificates', $id ? 'edit' : 'create');
        $m = new ExternalCertificate();
        $errors = [];
        $defaults = [
            'user_id' => '',
            'certificate_type' => 'gdp_training',
            'issuing_body' => '',
            'issue_date' => date('Y-m-d'),
            'expiry_date' => date('Y-m-d', strtotime('+1 year')),
            'certificate_file' => '',
            'reminder_days' => '60',
            'status' => 'valid',
            'training_matrix_id' => '',
            'training_record_id' => '',
            'notes' => '',
        ];
        $d = $id ? ($m->find($id) ?: []) : $defaults;
        if (!$d) {
            Session::flash('flash_error', 'Certificate not found.');
            $this->redirect('external_certificates');
        }
        $d = array_merge($defaults, $d);
        $old = $id ? $d : null;
        if ($id && ($d['status'] ?? '') === 'void') {
            Session::flash('flash_error', 'Cannot edit a voided certificate.');
            $this->redirect('external_certificate_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($defaults) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if (!$d['user_id']) {
                $errors['user_id'] = 'Staff required.';
            }
            if (!$d['issuing_body']) {
                $errors['issuing_body'] = 'Issuing body required.';
            }
            if ($id) {
                $newStatus = (string)($d['status'] ?? $old['status']);
                if (!$m->isAllowedStatusChange((string)$old['status'], $newStatus, $old)) {
                    $errors['status'] = 'Illegal status jump. Use Advance status on the view.';
                    $d['status'] = $old['status'];
                }
            } else {
                if (!isset(ExternalCertificate::CREATE_STATUSES[$d['status'] ?? ''])) {
                    $errors['status'] = 'New certificates must start as Valid.';
                    $d['status'] = 'valid';
                }
            }
            if (empty($errors)) {
                if ($id) {
                    $m->update($id, $d);
                } else {
                    $id = $m->create($d, (int)Session::get('user_id'));
                }
                Session::flash('flash_success', 'Certificate saved.');
                $this->redirect('external_certificate_view', ['id' => $id]);
            }
        }

        $allowedStatuses = $id
            ? array_unique(array_merge([(string)$old['status']], $m->allowedNextStatuses((string)$old['status'], $old)))
            : array_keys(ExternalCertificate::CREATE_STATUSES);

        $this->render('external_certificates/form', [
            'pageTitle' => $id ? 'Edit Certificate' : 'New Certificate',
            'd' => $d,
            'errors' => $errors,
            'users' => $m->users(),
            'matrix' => $m->matrix(),
            'records' => $m->records(),
            'id' => $id,
            'allowedStatuses' => $allowedStatuses,
        ]);
    }
}
