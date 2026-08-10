<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\InspectionPack;

class InspectionPackController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('inspection_packs', 'view');
        $m = new InspectionPack();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('inspection_packs', 'delete');
            $result = $m->void((int)$_POST['void_id'], trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Inspection pack voided. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('inspection_packs');
        }

        $this->render('inspection_packs/index', [
            'pageTitle' => 'Inspection Report Packs',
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
        $this->requireAccess('inspection_packs', 'view');
        $m = new InspectionPack();
        $id = (int)($_GET['id'] ?? 0);

        if (isset($_GET['export']) && $_GET['export'] === 'json') {
            $pack = $m->find($id);
            if (!$pack) {
                Session::flash('flash_error', 'Pack not found.');
                $this->redirect('inspection_packs');
            }
            $this->requireSiteAccess(
                isset($pack['site_id']) && $pack['site_id'] !== null && $pack['site_id'] !== '' ? (int)$pack['site_id'] : null,
                'inspection_packs'
            );
            header('Content-Type: application/json');
            header('Content-Disposition: attachment; filename="inspection_pack_' . $id . '_' . date('Y-m-d') . '.json"');
            echo json_encode($m->exportData($id), JSON_PRETTY_PRINT);
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('inspection_packs', 'delete');
            $result = $m->void((int)$_POST['void_id'], trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Inspection pack voided. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('inspection_packs');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('inspection_packs', 'edit');
            $result = $m->advanceStatus($id, trim($_POST['advance_status']));
            if ($result['ok']) {
                $this->logActivity('UPDATE', 'Inspection Packs', 'Advanced pack status', [
                    'record_id' => $id, 'record_type' => 'inspection_pack', 'retention_flag' => 1,
                    'new_values' => ['status' => $_POST['advance_status']],
                ]);
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('inspection_pack_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('inspection_packs', 'edit');
            $m->updateItem((int)$_POST['item_id'], $_POST);
            Session::flash('flash_success', 'Pack item updated.');
            $this->redirect('inspection_pack_view', ['id' => $id]);
        }

        $pack = $m->find($id);
        if (!$pack) {
            Session::flash('flash_error', 'Pack not found.');
            $this->redirect('inspection_packs');
        }
        $this->requireSiteAccess(
            isset($pack['site_id']) && $pack['site_id'] !== null && $pack['site_id'] !== '' ? (int)$pack['site_id'] : null,
            'inspection_packs'
        );

        $this->render('inspection_packs/view', [
            'pageTitle' => $pack['pack_number'],
            'pack' => $pack,
            'items' => $m->items($id),
            'completeness' => $m->completeness($id),
            'id' => $id,
        ]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('inspection_packs', $id ? 'edit' : 'create');
        $m = new InspectionPack();
        $errors = [];
        $d = $id
            ? ($m->find($id) ?: [])
            : [
                'title' => 'GDP Inspection Evidence Pack',
                'inspection_context' => 'MHRA / internal inspection evidence pack',
                'period_start' => date('Y-m-01'),
                'period_end' => date('Y-m-d'),
                'prepared_by' => (int)Session::get('user_id'),
                'mhra_inspection_id' => (int)($_GET['mhra_inspection_id'] ?? 0) ?: '',
                'status' => 'draft',
                'notes' => '',
                'site_id' => \App\Helpers\Auth::primarySiteId() ?? 0,
            ];
        if (!$d) {
            Session::flash('flash_error', 'Pack not found.');
            $this->redirect('inspection_packs');
        }
        if ($id) {
            $this->requireSiteAccess(
                isset($d['site_id']) && $d['site_id'] !== null && $d['site_id'] !== '' ? (int)$d['site_id'] : null,
                'inspection_packs'
            );
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['title', 'inspection_context', 'period_start', 'period_end', 'prepared_by', 'mhra_inspection_id', 'status', 'notes', 'site_id'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['site_id'] = (int)$d['site_id'];
            if (!$d['title']) {
                $errors['title'] = 'Title required.';
            }
            if (!$d['site_id']) {
                $errors['site_id'] = 'Site is required.';
            }
            if (!isset(InspectionPack::STATUS[$d['status']]) || $d['status'] === 'void') {
                $errors['status'] = 'Invalid status.';
            }
            if (empty($errors)) {
                if ($id) {
                    $m->update($id, $d);
                } else {
                    $id = $m->create($d, (int)Session::get('user_id'));
                }
                Session::flash('flash_success', 'Inspection pack saved.');
                $this->redirect('inspection_pack_view', ['id' => $id]);
            }
        }
        $this->render('inspection_packs/form', [
            'pageTitle' => $id ? 'Edit Inspection Pack' : 'New Inspection Pack',
            'd' => $d,
            'errors' => $errors,
            'users' => $m->users(),
            'inspections' => $m->mhraInspections(),
            'sites' => $m->siteProfiles(),
            'id' => $id,
        ]);
    }
}
