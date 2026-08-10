<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\SecureCredential;
use App\Services\AuditService;

class SecureCredentialController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('secure_credentials', 'view');
        $m = new SecureCredential();
        $this->render('secure_credentials/index', [
            'pageTitle' => 'Secure Credentials',
            'rows' => $m->rows(),
            'logs' => $m->accessLogs(),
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
        $this->requireAccess('secure_credentials', 'view');
        $m = new SecureCredential();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->find($id);
        if (!$row) {
            Session::flash('flash_error', 'Credential not found.');
            $this->redirect('secure_credentials');
        }
        $m->logAccess($id, (int)Session::get('user_id'), 'view_metadata', 'Viewed credential metadata; secret not exposed.');

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('secure_credentials', 'delete');
            $result = $m->voidRecord($id, trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Credential revoked. Encrypted secret retained; never logged.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('secure_credential_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('secure_credentials', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Secure Credentials',
                    "Advanced {$row['credential_name']} {$result['from']} → {$result['to']} (metadata only)",
                    $id,
                    'secure_credential',
                    ['status' => $result['from']],
                    ['status' => $result['to']]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('secure_credential_view', ['id' => $id]);
        }

        $row = $m->find($id);
        $this->render('secure_credentials/view', [
            'pageTitle' => $row['credential_name'],
            'row' => $row,
            'logs' => $m->accessLogs($id),
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$row['status'], $row),
        ]);
    }

    public function revealAction(): void
    {
        $this->requireAccess('secure_credentials', 'edit');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('secure_credentials');
        }
        $this->verifyCsrf();
        $m = new SecureCredential();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->find($id);
        if (!$row) {
            Session::flash('flash_error', 'Credential not found.');
            $this->redirect('secure_credentials');
        }
        $secret = $m->reveal($id, (int)Session::get('user_id'));
        $this->render('secure_credentials/reveal', [
            'pageTitle' => 'Reveal Secure Credential',
            'row' => $row,
            'secret' => $secret,
            'id' => $id,
        ]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('secure_credentials', $id ? 'edit' : 'create');
        $m = new SecureCredential();
        $errors = [];
        $old = null;
        $d = $id
            ? ($m->find($id) ?: [])
            : [
                'credential_name' => '',
                'service_type' => 'xero',
                'environment' => 'sandbox',
                'public_identifier' => '',
                'secret_placeholder' => '',
                'encryption_hint' => '',
                'status' => 'placeholder',
                'last_rotated_at' => '',
                'rotation_due_date' => '',
                'access_notes' => '',
            ];
        if (!$d) {
            Session::flash('flash_error', 'Credential not found.');
            $this->redirect('secure_credentials');
        }
        if ($id) {
            $old = $d;
            if (($old['status'] ?? '') === 'revoked') {
                Session::flash('flash_error', 'Cannot edit a revoked credential.');
                $this->redirect('secure_credential_view', ['id' => $id]);
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['credential_name', 'service_type', 'environment', 'public_identifier', 'secret_placeholder', 'encryption_hint', 'status', 'last_rotated_at', 'rotation_due_date', 'access_notes'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if (!$d['credential_name']) {
                $errors['credential_name'] = 'Credential name required.';
            }

            $newStatus = (string)($d['status'] ?? 'placeholder');
            if ($id && $old) {
                if (!$m->isAllowedStatusChange((string)$old['status'], $newStatus, $old)) {
                    $errors['status'] = 'Illegal status jump — use Advance on the view.';
                    $d['status'] = $old['status'];
                }
            } elseif (!isset(SecureCredential::CREATE_STATUSES[$newStatus])) {
                $errors['status'] = 'Invalid create status.';
                $d['status'] = 'placeholder';
            }

            if (empty($errors)) {
                try {
                    if ($id) {
                        $m->update($id, $d, (int)Session::get('user_id'));
                        if ($old && $newStatus !== (string)$old['status'] && $m->isAllowedStatusChange((string)$old['status'], $newStatus, $old)) {
                            try {
                                $db = \App\Core\Database::connection();
                                $col = $db->query(
                                    "SELECT COUNT(*) FROM information_schema.COLUMNS
                                     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='secure_credentials' AND COLUMN_NAME='status_changed_at'"
                                )->fetchColumn();
                                if ((int)$col > 0) {
                                    $db->prepare('UPDATE secure_credentials SET status_changed_at=NOW() WHERE id=?')->execute([$id]);
                                }
                            } catch (\Throwable $e) {
                            }
                        }
                    } else {
                        $id = $m->create($d, (int)Session::get('user_id'));
                    }
                    $m->logAccess($id, (int)Session::get('user_id'), $old ? 'update' : 'create', 'Credential metadata and encrypted secret saved; secret value not logged.');
                    Session::flash('flash_success', 'Credential saved in the encrypted vault.');
                    $this->redirect('secure_credential_view', ['id' => $id]);
                } catch (\Throwable $e) {
                    $errors['secret_placeholder'] = $e->getMessage();
                }
            }
        }

        $allowedStatuses = $id && $old
            ? array_unique(array_merge([(string)$old['status']], $m->allowedNextStatuses((string)$old['status'], $old)))
            : array_keys(SecureCredential::CREATE_STATUSES);

        $this->render('secure_credentials/form', [
            'pageTitle' => $id ? 'Edit Secure Credential' : 'New Secure Credential',
            'd' => $d,
            'errors' => $errors,
            'id' => $id,
            'allowedStatuses' => $allowedStatuses,
        ]);
    }
}
