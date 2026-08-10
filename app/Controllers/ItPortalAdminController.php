<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\ItPortalAdmin;
use App\Services\AuditService;

class ItPortalAdminController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('it_portal_admin', 'view');
        $m = new ItPortalAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_backup_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('it_portal_admin', 'edit');
            $id = (int)($_POST['backup_id'] ?? 0);
            $to = trim((string)$_POST['advance_backup_status']);
            $row = $m->findBackup($id);
            if (!$row) {
                Session::flash('flash_error', 'Backup record not found.');
            } else {
                $result = $m->advanceBackupStatus($id, $to, (int)Session::get('user_id'));
                if ($result['ok']) {
                    AuditService::updated(
                        'IT / Portal Admin',
                        "Advanced backup {$row['backup_number']} {$result['from']} → {$result['to']}",
                        $id,
                        'backup_register',
                        ['status' => $result['from']],
                        ['status' => $result['to']]
                    );
                    Session::flash('flash_success', $result['message']);
                } else {
                    Session::flash('flash_error', $result['message']);
                }
            }
            $this->redirect('it_portal_admin');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_access_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('it_portal_admin', 'edit');
            $id = (int)($_POST['access_id'] ?? 0);
            $to = trim((string)$_POST['advance_access_status']);
            $row = $m->findDeveloperAccess($id);
            if (!$row) {
                Session::flash('flash_error', 'Developer access record not found.');
            } else {
                $result = $m->advanceAccessStatus($id, $to, (int)Session::get('user_id'));
                if ($result['ok']) {
                    AuditService::updated(
                        'IT / Portal Admin',
                        "Advanced developer access {$row['developer_name']} {$result['from']} → {$result['to']}",
                        $id,
                        'developer_access',
                        ['status' => $result['from']],
                        ['status' => $result['to']]
                    );
                    Session::flash('flash_success', $result['message']);
                } else {
                    Session::flash('flash_error', $result['message']);
                }
            }
            $this->redirect('it_portal_admin');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['revoke_access'])) {
            $this->verifyCsrf();
            $this->requireAccess('it_portal_admin', 'edit');
            $id = (int)($_POST['access_id'] ?? 0);
            $reason = trim((string)($_POST['void_reason'] ?? ''));
            $result = $m->revokeDeveloperAccess($id, $reason);
            if ($result['ok']) {
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('it_portal_admin');
        }

        $this->render('it_portal_admin/index', [
            'pageTitle' => 'IT / Portal Admin',
            'settings' => $m->settings(),
            'changes' => $m->changes(),
            'developerAccess' => $m->developerAccess(),
            'backups' => $m->backups(),
            'kpis' => $m->kpis(),
        ]);
    }

    public function changeAddAction(): void
    {
        $this->requireAccess('it_portal_admin', 'create');
        $m = new ItPortalAdmin();
        $errors = [];
        $d = [
            'change_date' => date('Y-m-d'),
            'change_type' => 'feature',
            'title' => '',
            'description' => '',
            'modules_affected' => '',
            'risk_level' => 'low',
            'test_evidence' => '',
            'approved_by' => '',
            'approval_date' => '',
            'status' => 'planned',
        ];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach ($d as $k => $v) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if (!$d['title']) {
                $errors['title'] = 'Title required.';
            }
            if (empty($errors)) {
                $m->createChange($d, (int)Session::get('user_id'));
                Session::flash('flash_success', 'System change logged.');
                $this->redirect('it_portal_admin');
            }
        }
        $this->render('it_portal_admin/change_form', [
            'pageTitle' => 'New System Change',
            'd' => $d,
            'errors' => $errors,
            'users' => $m->users(),
        ]);
    }

    public function developerAddAction(): void
    {
        $this->requireAccess('it_portal_admin', 'create');
        $m = new ItPortalAdmin();
        $errors = [];
        $d = [
            'developer_name' => '',
            'company' => '',
            'access_reason' => '',
            'access_start' => date('Y-m-d\TH:i'),
            'access_end' => '',
            'approved_by' => '',
            'approval_notes' => '',
            'access_scope' => '',
            'status' => 'pending',
        ];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach ($d as $k => $v) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['access_start'] = str_replace('T', ' ', $d['access_start']);
            $d['access_end'] = str_replace('T', ' ', $d['access_end']);
            if (!$d['developer_name']) {
                $errors['developer_name'] = 'Developer name required.';
            }
            if (!$d['access_reason']) {
                $errors['access_reason'] = 'Reason required.';
            }
            if (!isset(ItPortalAdmin::ACCESS_CREATE_STATUSES[$d['status']])) {
                $d['status'] = 'pending';
            }
            if (empty($errors)) {
                $m->createDeveloperAccess($d, (int)Session::get('user_id'));
                Session::flash('flash_success', 'Developer access logged.');
                $this->redirect('it_portal_admin');
            }
        }
        $this->render('it_portal_admin/developer_form', [
            'pageTitle' => 'New Developer Access Log',
            'd' => $d,
            'errors' => $errors,
            'users' => $m->users(),
        ]);
    }

    public function backupAddAction(): void
    {
        $this->requireAccess('it_portal_admin', 'create');
        $m = new ItPortalAdmin();
        $errors = [];
        $d = [
            'backup_date' => date('Y-m-d'),
            'backup_type' => 'database',
            'storage_location' => '',
            'file_reference' => '',
            'status' => 'scheduled',
            'verified_by' => '',
            'verified_date' => '',
            'restore_tested' => '0',
            'notes' => '',
        ];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach ($d as $k => $v) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if (!$d['storage_location']) {
                $errors['storage_location'] = 'Storage location required.';
            }
            if (!isset(ItPortalAdmin::BACKUP_CREATE_STATUSES[$d['status']])) {
                $d['status'] = 'scheduled';
            }
            if (empty($errors)) {
                $m->createBackup($d, (int)Session::get('user_id'));
                Session::flash('flash_success', 'Backup record logged.');
                $this->redirect('it_portal_admin');
            }
        }
        $this->render('it_portal_admin/backup_form', [
            'pageTitle' => 'New Backup Record',
            'd' => $d,
            'errors' => $errors,
            'users' => $m->users(),
        ]);
    }
}
