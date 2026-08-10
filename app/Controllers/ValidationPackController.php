<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\ValidationPack;

class ValidationPackController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('validation_packs', 'view');
        $m = new ValidationPack();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('validation_packs', 'delete');
            $result = $m->void((int)$_POST['void_id'], trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Validation pack voided. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('validation_packs');
        }

        $this->render('validation_packs/index', [
            'pageTitle' => 'Validation Packs',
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
        $this->form((int)($_GET['id'] ?? 0));
    }

    public function viewAction(): void
    {
        $this->requireAccess('validation_packs', 'view');
        $m = new ValidationPack();
        $id = (int)($_GET['id'] ?? 0);

        if (isset($_GET['export']) && $_GET['export'] === 'json') {
            header('Content-Type: application/json');
            header('Content-Disposition: attachment; filename="validation_pack_' . $id . '_' . date('Y-m-d') . '.json"');
            echo json_encode($m->exportData($id), JSON_PRETTY_PRINT);
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('validation_packs', 'delete');
            $result = $m->void((int)$_POST['void_id'], trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Validation pack voided. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('validation_packs');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('validation_packs', 'edit');
            $to = trim($_POST['advance_status']);
            $auth = null;
            if ($to === 'approved') {
                $this->requireRp();
                $packPre = $m->find($id);
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'validation_pack',
                    'record_id' => $id,
                    'approval_context' => 'Validation pack approve ' . ($packPre['pack_number'] ?? ('#' . $id)),
                    'meaning' => 'I approve this validation pack as RP/Admin. Evidence sections are complete for the declared scope.',
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('validation_pack_view', ['id' => $id]);
                }
            }
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                $this->logActivity('UPDATE', 'Validation Packs', 'Advanced validation pack status' . ($to === 'approved' ? ' (e-signed)' : ''), [
                    'record_id' => $id, 'record_type' => 'validation_pack', 'retention_flag' => 1,
                    'new_values' => ['status' => $to, 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null],
                ]);
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('validation_pack_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('validation_packs', 'edit');
            $pack = $m->find($id);
            if ($pack && in_array($pack['status'], ['approved', 'void'], true)) {
                Session::flash('flash_error', 'Approved or void packs cannot edit sections.');
                $this->redirect('validation_pack_view', ['id' => $id]);
            }
            $m->updateItem((int)$_POST['item_id'], $_POST);
            Session::flash('flash_success', 'Section updated.');
            $this->redirect('validation_pack_view', ['id' => $id]);
        }

        $pack = $m->find($id);
        if (!$pack) {
            Session::flash('flash_error', 'Pack not found.');
            $this->redirect('validation_packs');
        }
        $this->requireSiteAccess(!empty($pack['site_id']) ? (int)$pack['site_id'] : null, 'validation_packs');

        $this->render('validation_packs/view', [
            'pageTitle' => $pack['pack_number'],
            'pack' => $pack,
            'items' => $m->items($id),
            'completeness' => $m->completeness($id),
            'id' => $id,
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('validation_packs', $id ? 'edit' : 'create');
        $m = new ValidationPack();
        $errors = [];
        $d = $id
            ? ($m->find($id) ?: [])
            : [
                'title' => 'Validation Evidence Pack',
                'system_name' => 'AARJAY GDP Compliance Portal',
                'validation_type' => 'computerized_system',
                'scope' => '',
                'version_under_test' => '',
                'period_start' => date('Y-m-01'),
                'period_end' => date('Y-m-d'),
                'site_id' => \App\Helpers\Auth::primarySiteId() ?? '',
                'change_control_id' => (int)($_GET['change_control_id'] ?? 0) ?: '',
                'prepared_by' => (int)Session::get('user_id'),
                'status' => 'draft',
                'notes' => '',
            ];
        if (!$d) {
            Session::flash('flash_error', 'Pack not found.');
            $this->redirect('validation_packs');
        }
        if ($id && in_array($d['status'] ?? '', ['approved', 'void'], true) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
            Session::flash('flash_error', 'Approved or void packs cannot be edited.');
            $this->redirect('validation_pack_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['title', 'system_name', 'validation_type', 'scope', 'version_under_test', 'period_start', 'period_end', 'site_id', 'change_control_id', 'prepared_by', 'status', 'notes'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['site_id'] = (int)$d['site_id'];
            if ($d['title'] === '' || $d['system_name'] === '') {
                $errors['title'] = 'Title and system name are required.';
            }
            if (!$d['site_id']) {
                $errors['site_id'] = 'Site is required.';
            }
            if (!isset(ValidationPack::TYPES[$d['validation_type']])) {
                $errors['validation_type'] = 'Invalid type.';
            }
            if (!isset(ValidationPack::STATUS[$d['status']]) || $d['status'] === 'void') {
                $errors['status'] = 'Invalid status.';
            }
            if (empty($errors)) {
                if ($id) {
                    $m->update($id, $d);
                } else {
                    $id = $m->create($d, (int)Session::get('user_id'));
                }
                Session::flash('flash_success', 'Validation pack saved.');
                $this->redirect('validation_pack_view', ['id' => $id]);
            }
        }

        $this->render('validation_packs/form', [
            'pageTitle' => $id ? 'Edit Validation Pack' : 'New Validation Pack',
            'd' => $d,
            'errors' => $errors,
            'users' => $m->users(),
            'sites' => $m->sites(),
            'changeControls' => $m->changeControls(),
            'id' => $id,
        ]);
    }
}
