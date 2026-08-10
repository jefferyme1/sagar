<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Models\GdpGapAnalysis;

class GdpGapAnalysisController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('gdp_gap_analysis', 'view');
        $model = new GdpGapAnalysis();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('gdp_gap_analysis', 'delete');
            $result = $model->void((int)$_POST['void_id'], trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Gap analysis voided. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('gdp_gap_analysis');
        }

        if (isset($_GET['create']) && $_GET['create'] === 'snapshot') {
            $this->requireAccess('gdp_gap_analysis', 'create');
            $siteId = (int)($_GET['site_id'] ?? 0) ?: (\App\Helpers\Auth::primarySiteId() ?? 0);
            if (!$siteId || !\App\Helpers\Auth::canAccessSite($siteId)) {
                Session::flash('flash_error', 'Site is required to create a gap analysis snapshot.');
                $this->redirect('gdp_gap_analysis');
            }
            $items = $model->generateLiveChecklist();
            $id = $model->createFromChecklist([
                'assessment_date' => date('Y-m-d'),
                'assessed_by' => (int)Session::get('user_id'),
                'site_id' => $siteId,
                'mhra_inspection_id' => (int)($_GET['mhra_inspection_id'] ?? 0) ?: '',
                'summary' => 'Auto-generated GDP readiness snapshot from current module data. Internal use only — not MHRA approval.',
            ], $items, (int)Session::get('user_id'));
            $num = Database::connection()->query("SELECT analysis_number FROM gdp_gap_analyses WHERE id={$id}")->fetchColumn();
            $this->logActivity('CREATE', 'GDP Gap Analysis', "Created GDP Gap Analysis {$num} (ID {$id})", [
                'record_id' => $id, 'record_type' => 'gdp_gap_analysis', 'retention_flag' => 1,
            ]);
            Session::flash('flash_success', "GDP Gap Analysis {$num} created.");
            $this->redirect('gdp_gap_analysis_view', ['id' => $id]);
        }

        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;
        $result = $model->paginate($page, $perPage);
        $live = $model->generateLiveChecklist();
        $counts = ['green' => 0, 'amber' => 0, 'red' => 0];
        foreach ($live as $it) {
            $counts[$it['status']] = ($counts[$it['status']] ?? 0) + 1;
        }

        $this->render('gdp_gap_analysis/index', [
            'pageTitle' => 'GDP Gap Analysis',
            'breadcrumb' => [['label' => 'GDP Gap Analysis']],
            'analyses' => $result['rows'],
            'total' => $result['total'],
            'liveItems' => $live,
            'liveCounts' => $counts,
        ]);
    }

    public function addAction(): void
    {
        $this->requireAccess('gdp_gap_analysis', 'create');
        $model = new GdpGapAnalysis();
        $errors = [];
        $d = [
            'assessment_date' => date('Y-m-d'),
            'assessed_by' => (int)Session::get('user_id'),
            'site_id' => (int)($_GET['site_id'] ?? 0) ?: (\App\Helpers\Auth::primarySiteId() ?? ''),
            'mhra_inspection_id' => (int)($_GET['mhra_inspection_id'] ?? 0) ?: '',
            'summary' => '',
        ];
        $items = $model->generateLiveChecklist();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if (empty($d['assessment_date'])) {
                $errors['assessment_date'] = 'Assessment date required.';
            }
            if (!(int)($d['site_id'] ?? 0)) {
                $errors['site_id'] = 'Site is required.';
            } elseif (!\App\Helpers\Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to that site.';
            }
            if (empty($errors)) {
                try {
                    $id = $model->createFromChecklist($d, $items, (int)Session::get('user_id'));
                    $num = Database::connection()->query("SELECT analysis_number FROM gdp_gap_analyses WHERE id={$id}")->fetchColumn();
                    Session::flash('flash_success', "GDP Gap Analysis {$num} created.");
                    $this->redirect('gdp_gap_analysis_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }

        $this->render('gdp_gap_analysis/add', [
            'pageTitle' => 'New GDP Gap Analysis',
            'breadcrumb' => [
                ['label' => 'GDP Gap Analysis', 'url' => \App\Core\Url::to('gdp_gap_analysis')],
                ['label' => 'New'],
            ],
            'errors' => $errors,
            'd' => $d,
            'items' => $items,
            'users' => $model->users(),
            'sites' => $model->sites(),
            'inspections' => $model->mhraInspections(),
        ]);
    }

    public function viewAction(): void
    {
        $this->requireAccess('gdp_gap_analysis', 'view');
        $id = (int)($_GET['id'] ?? 0);
        $model = new GdpGapAnalysis();

        if (isset($_GET['export']) && $_GET['export'] === 'json') {
            header('Content-Type: application/json');
            header('Content-Disposition: attachment; filename="gdp_gap_' . $id . '_' . date('Y-m-d') . '.json"');
            echo json_encode($model->exportData($id), JSON_PRETTY_PRINT);
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('gdp_gap_analysis', 'delete');
            $result = $model->void((int)$_POST['void_id'], trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Gap analysis voided. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('gdp_gap_analysis');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && (
            ($_POST['gap_action'] ?? '') === 'finalize' || isset($_POST['advance_status'])
        )) {
            $this->verifyCsrf();
            $this->requireAccess('gdp_gap_analysis', 'edit');
            $to = isset($_POST['advance_status'])
                ? trim((string)$_POST['advance_status'])
                : 'final';
            $auth = null;
            if ($to === 'final') {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'gdp_gap_analysis',
                    'record_id' => $id,
                    'approval_context' => 'GDP Gap Analysis finalize',
                    'meaning' => 'I finalize this GDP gap analysis as an internal readiness snapshot only — not MHRA approval.',
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('gdp_gap_analysis_view', ['id' => $id]);
                }
            }
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                $this->logActivity('UPDATE', 'GDP Gap Analysis', 'Advanced gap analysis ' . ($result['from'] ?? '') . ' → ' . ($result['to'] ?? '') . ($to === 'final' ? ' (e-signed)' : ''), [
                    'record_id' => $id,
                    'record_type' => 'gdp_gap_analysis',
                    'retention_flag' => 1,
                    'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null,
                ]);
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('gdp_gap_analysis_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('gdp_gap_analysis', 'edit');
            $analysis = $model->find($id);
            if ($analysis && in_array($analysis['status'] ?? '', ['final', 'void'], true)) {
                Session::flash('flash_error', 'Final or void analyses cannot be edited.');
                $this->redirect('gdp_gap_analysis_view', ['id' => $id]);
            }
            $d = [
                'status' => trim($_POST['status'] ?? ''),
                'evidence_summary' => trim($_POST['evidence_summary'] ?? ''),
                'action_required' => trim($_POST['action_required'] ?? ''),
            ];
            if (!isset(GdpGapAnalysis::STATUSES[$d['status']])) {
                Session::flash('flash_error', 'Invalid status.');
            } else {
                $model->updateItem((int)$_POST['item_id'], $d);
                Session::flash('flash_success', 'Checklist item updated.');
            }
            $this->redirect('gdp_gap_analysis_view', ['id' => $id]);
        }

        $analysis = $model->findForView($id);
        if (!$analysis) {
            Session::flash('flash_error', 'Gap analysis not found.');
            $this->redirect('gdp_gap_analysis');
        }
        $items = $model->items($id);

        $this->render('gdp_gap_analysis/view', [
            'pageTitle' => $analysis['analysis_number'],
            'breadcrumb' => [
                ['label' => 'GDP Gap Analysis', 'url' => \App\Core\Url::to('gdp_gap_analysis')],
                ['label' => $analysis['analysis_number']],
            ],
            'id' => $id,
            'analysis' => $analysis,
            'items' => $items,
            'nextStatuses' => $model->allowedNextStatuses((string)$analysis['status'], $analysis),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }
}
