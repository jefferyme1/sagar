<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\ProductionRelease;

class ProductionReleaseController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('production_releases', 'view');
        $m = new ProductionRelease();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('production_releases', 'delete');
            $result = $m->void((int)$_POST['void_id'], trim((string)($_POST['void_reason'] ?? '')));
            Session::flash($result['ok'] ? 'flash_success' : 'flash_error', $result['ok'] ? 'Release voided. Record retained.' : $result['message']);
            $this->redirect('production_releases');
        }

        $this->render('production_releases/index', [
            'pageTitle' => 'Production Releases',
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
        $this->requireAccess('production_releases', 'view');
        $m = new ProductionRelease();
        $id = (int)($_GET['id'] ?? 0);

        if (isset($_GET['export']) && $_GET['export'] === 'json') {
            header('Content-Type: application/json');
            header('Content-Disposition: attachment; filename="production_release_' . $id . '_' . date('Y-m-d') . '.json"');
            echo json_encode($m->exportData($id), JSON_PRETTY_PRINT);
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('production_releases', 'delete');
            $result = $m->void((int)$_POST['void_id'], trim((string)($_POST['void_reason'] ?? '')));
            Session::flash($result['ok'] ? 'flash_success' : 'flash_error', $result['ok'] ? 'Release voided. Record retained.' : $result['message']);
            $this->redirect('production_releases');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            $action = $_POST['release_action'] ?? '';
            if ($action === 'submit_rp') {
                $this->requireAccess('production_releases', 'edit');
                $result = $m->submitForRp($id);
                Session::flash($result['ok'] ? 'flash_success' : 'flash_error', $result['message']);
            } elseif ($action === 'rp_decide') {
                $this->requireRp();
                $this->requireAccess('production_releases', 'edit');
                $decision = trim($_POST['rp_decision'] ?? '');
                $comments = trim($_POST['rp_comments'] ?? '');
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'production_release',
                    'record_id' => $id,
                    'approval_context' => 'Production release RP decision #' . $id . ' (' . $decision . ')',
                    'meaning' => 'I record the RP production release decision.',
                    'notes' => $comments,
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('production_release_view', ['id' => $id]);
                }
                $result = $m->rpDecide($id, $decision, $comments, (int)Session::get('user_id'));
                if ($result['ok']) {
                    $this->logActivity('UPDATE', 'Production Releases', 'RP decision on release (e-signed)', [
                        'record_id' => $id, 'record_type' => 'production_release', 'retention_flag' => 1,
                        'new_values' => ['rp_decision' => $decision, 'approval_id' => $auth['approval_id'] ?? null],
                    ]);
                }
                Session::flash($result['ok'] ? 'flash_success' : 'flash_error', $result['message']);
            } elseif ($action === 'mark_released') {
                $this->requireRp();
                $this->requireAccess('production_releases', 'edit');
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'production_release',
                    'record_id' => $id,
                    'approval_context' => 'Production release confirm released #' . $id,
                    'meaning' => 'I confirm this production release is released under RP authority.',
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('production_release_view', ['id' => $id]);
                }
                $result = $m->markReleased($id);
                Session::flash($result['ok'] ? 'flash_success' : 'flash_error', $result['message']);
            }
            $this->redirect('production_release_view', ['id' => $id]);
        }

        $row = $m->find($id);
        if (!$row) {
            Session::flash('flash_error', 'Release not found.');
            $this->redirect('production_releases');
        }

        $this->render('production_releases/view', [
            'pageTitle' => $row['release_number'],
            'row' => $row,
            'gates' => $m->evaluateGates($row),
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$row['status'], $row),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('production_releases', $id ? 'edit' : 'create');
        $m = new ProductionRelease();
        $errors = [];
        $d = $id
            ? ($m->find($id) ?: [])
            : [
                'title' => 'Controlled production release request',
                'system_name' => 'AARJAY GDP Compliance Portal',
                'target_environment' => 'staging',
                'version_label' => '',
                'validation_pack_id' => (int)($_GET['validation_pack_id'] ?? 0) ?: '',
                'gap_analysis_id' => '',
                'change_control_id' => '',
                'site_id' => \App\Helpers\Auth::primarySiteId() ?? '',
                'release_notes' => '',
                'known_limitations' => '',
                'requested_by' => (int)Session::get('user_id'),
                'checklist' => array_fill_keys(array_keys(ProductionRelease::CHECKLIST_KEYS), false),
            ];
        if (!$d) {
            Session::flash('flash_error', 'Release not found.');
            $this->redirect('production_releases');
        }
        if ($id && !in_array($d['status'] ?? '', ['draft', 'rejected'], true)) {
            Session::flash('flash_error', 'Only draft/rejected releases can be edited.');
            $this->redirect('production_release_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['title', 'system_name', 'target_environment', 'version_label', 'validation_pack_id', 'gap_analysis_id', 'change_control_id', 'site_id', 'release_notes', 'known_limitations', 'requested_by'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['checklist'] = $_POST['checklist'] ?? [];
            if ($d['title'] === '') {
                $errors['title'] = 'Title required.';
            }
            if (!isset(ProductionRelease::ENVIRONMENTS[$d['target_environment']])) {
                $errors['target_environment'] = 'Invalid environment.';
            }
            if (!(int)($d['site_id'] ?? 0)) {
                $errors['site_id'] = 'Site is required.';
            } elseif (!\App\Helpers\Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to that site.';
            }
            if (empty($errors)) {
                try {
                    if ($id) {
                        $m->update($id, $d);
                    } else {
                        $id = $m->create($d, (int)Session::get('user_id'));
                    }
                    Session::flash('flash_success', 'Production release saved.');
                    $this->redirect('production_release_view', ['id' => $id]);
                } catch (\Throwable $e) {
                    $errors['db'] = $e->getMessage();
                }
            }
        }

        $this->render('production_releases/form', [
            'pageTitle' => $id ? 'Edit Production Release' : 'New Production Release',
            'd' => $d,
            'errors' => $errors,
            'users' => $m->users(),
            'sites' => $m->sites(),
            'validationPacks' => $m->validationPacks(),
            'gapAnalyses' => $m->gapAnalyses(),
            'changeControls' => $m->changeControls(),
            'id' => $id,
        ]);
    }
}
