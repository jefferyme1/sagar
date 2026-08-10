<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Helpers\Auth;
use App\Models\RiskAssessment;

class RiskAssessmentController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('risk_assessments', 'view');
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $pre = (new RiskAssessment())->find((int)$_POST['void_id']);
            if ($pre) {
                $this->requireSiteAccess(!empty($pre['site_id']) ? (int)$pre['site_id'] : null, 'risk_assessments');
            }
            $this->processVoidPost('risk_assessments', 'risk_assessments', 'Risk Assessments', 'risk_assessment', 'risk_number', 'risk_assessments');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled for GDP records. Use Void with a mandatory reason.');
            $this->redirect('risk_assessments');
        }
        $model = new RiskAssessment();
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $rows = $model->exportRows([
                'q' => trim($_GET['q'] ?? ''),
                'area' => trim($_GET['area'] ?? ''),
                'rating' => trim($_GET['rating'] ?? ''),
                'status' => trim($_GET['status'] ?? ''),
            ]);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="risk_assessments_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['ID', 'Risk Number', 'Title', 'Area', 'Site', 'Rating', 'Status', 'Review Date']);
            foreach ($rows as $r) {
                fputcsv($fh, [$r['id'], $r['risk_number'], $r['title'], $r['risk_area'], $r['site_name'] ?? '', $r['risk_rating'], $r['status'], $r['review_date'] ?? '']);
            }
            fclose($fh);
            exit;
        }
        $q = trim($_GET['q'] ?? '');
        $area = trim($_GET['area'] ?? '');
        $rating = trim($_GET['rating'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;
        $result = $model->paginate(['q' => $q, 'area' => $area, 'rating' => $rating, 'status' => $status], $page, $perPage);
        $pag = paginate($result['total'], $perPage, $page, '');
        $this->render('risk_assessments/index', [
            'pageTitle' => 'Risk Assessments',
            'breadcrumb' => [['label' => 'Risk Assessments']],
            'risks' => $result['rows'],
            'total' => $result['total'],
            'pag' => $pag,
            'q' => $q,
            'area' => $area,
            'rating' => $rating,
            'status' => $status,
            'page' => $page,
            'perPage' => $perPage,
            'kpis' => $model->kpis(),
        ]);
    }

    public function addAction(): void
    {
        $this->requireAccess('risk_assessments', 'create');
        $errors = [];
        $model = new RiskAssessment();
        $d = [
            'risk_area' => 'other',
            'title' => '',
            'risk_description' => '',
            'likelihood' => 'possible',
            'impact' => 'moderate',
            'risk_rating' => 'medium',
            'mitigation' => '',
            'owner' => '',
            'site_id' => Auth::primarySiteId() ?? '',
            'review_date' => date('Y-m-d', strtotime('+6 months')),
            'status' => 'active',
        ];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if (empty($d['title'])) {
                $errors['title'] = 'Title required.';
            }
            if (empty($d['risk_description'])) {
                $errors['risk_description'] = 'Description required.';
            }
            if (!empty($d['site_id']) && !Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to the selected site.';
            }
            if (!isset(RiskAssessment::CREATE_STATUSES[$d['status']])) {
                $errors['status'] = 'New risks must start as Draft, Active, or Under Review. Advance from the view to close.';
                $d['status'] = 'active';
            }
            if (in_array($d['risk_rating'], ['high', 'critical'], true) && trim($d['mitigation']) === '' && $d['status'] !== 'draft') {
                $errors['mitigation'] = 'High/critical risks require mitigation before leaving draft.';
            }
            if (empty($errors)) {
                try {
                    $id = $model->create($d, (int)Session::get('user_id'));
                    $num = Database::connection()->query("SELECT risk_number FROM risk_assessments WHERE id={$id}")->fetchColumn();
                    $this->logActivity('CREATE', 'Risk Assessments', "Created Risk {$num} (ID {$id}): {$d['title']}", [
                        'record_id' => $id, 'record_type' => 'risk_assessment', 'new_values' => $d, 'retention_flag' => 1,
                    ]);
                    Session::flash('flash_success', "Risk {$num} created.");
                    $this->redirect('risk_assessment_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }
        $this->render('risk_assessments/add', [
            'pageTitle' => 'New Risk Assessment',
            'breadcrumb' => [['label' => 'Risk Assessments', 'url' => \App\Core\Url::to('risk_assessments')], ['label' => 'New Risk']],
            'errors' => $errors,
            'd' => $d,
            'sites' => $model->sites(),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    public function editAction(): void
    {
        $this->requireAccess('risk_assessments', 'edit');
        $id = (int)($_GET['id'] ?? 0);
        $model = new RiskAssessment();
        $risk = $model->find($id);
        if (!$risk) {
            Session::flash('flash_error', 'Risk not found.');
            $this->redirect('risk_assessments');
        }
        $this->requireSiteAccess(!empty($risk['site_id']) ? (int)$risk['site_id'] : null, 'risk_assessments');
        if (in_array($risk['status'], ['closed', 'void'], true)) {
            Session::flash('flash_error', "Cannot edit risk in status {$risk['status']}.");
            $this->redirect('risk_assessment_view', ['id' => $id]);
        }
        $errors = [];
        $d = $risk;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['risk_area', 'title', 'risk_description', 'likelihood', 'impact', 'risk_rating', 'mitigation', 'owner', 'site_id', 'review_date', 'status'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if (empty($d['title'])) {
                $errors['title'] = 'Title required.';
            }
            if (!empty($d['site_id']) && !Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to the selected site.';
            }
            $newStatus = (string)($d['status'] ?? $risk['status']);
            if (!$model->isAllowedStatusChange((string)$risk['status'], $newStatus)) {
                $errors['status'] = 'Illegal status jump. Use Advance status on the risk view (one step at a time).';
                $d['status'] = $risk['status'];
                $newStatus = (string)$risk['status'];
            }
            if ($newStatus === 'closed' && trim((string)($d['mitigation'] ?? '')) === '') {
                $errors['mitigation'] = 'Mitigation is required before closing.';
            }
            $closing = ($newStatus === 'closed' && ($risk['status'] ?? '') !== 'closed');
            if ($closing && empty($errors)) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'risk_assessment',
                    'record_id' => $id,
                    'approval_context' => 'Risk closure ' . $risk['risk_number'],
                    'meaning' => 'I close this risk assessment. Mitigation and residual risk are adequate for the declared scope.',
                ], true);
                if (!$auth['ok']) {
                    $errors = array_merge($errors, $auth['errors']);
                }
            }
            if (empty($errors)) {
                try {
                    $model->update($id, $d);
                    $this->logActivity('UPDATE', 'Risk Assessments', "Updated Risk {$risk['risk_number']} (ID {$id})" . ($closing ? ' (e-signed close)' : ''), [
                        'record_id' => $id, 'record_type' => 'risk_assessment', 'old_values' => $risk, 'new_values' => $d, 'retention_flag' => 1,
                    ]);
                    Session::flash('flash_success', "Risk {$risk['risk_number']} updated.");
                    $this->redirect('risk_assessment_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }
        $this->render('risk_assessments/edit', [
            'pageTitle' => 'Edit ' . $risk['risk_number'],
            'breadcrumb' => [
                ['label' => 'Risk Assessments', 'url' => \App\Core\Url::to('risk_assessments')],
                ['label' => $risk['risk_number'], 'url' => \App\Core\Url::to('risk_assessment_view', ['id' => $id])],
                ['label' => 'Edit'],
            ],
            'id' => $id,
            'risk' => $risk,
            'errors' => $errors,
            'd' => $d,
            'sites' => $model->sites(),
            'allowedStatuses' => array_unique(array_merge([(string)$risk['status']], $model->allowedNextStatuses((string)$risk['status']))),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    public function viewAction(): void
    {
        $this->requireAccess('risk_assessments', 'view');
        $id = (int)($_GET['id'] ?? 0);
        $model = new RiskAssessment();
        $risk = $model->findForView($id);
        if (!$risk) {
            Session::flash('flash_error', 'Risk not found.');
            $this->redirect('risk_assessments');
        }
        $this->requireSiteAccess(!empty($risk['site_id']) ? (int)$risk['site_id'] : null, 'risk_assessments');

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('risk_assessments', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            if ($to === 'closed') {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'risk_assessment',
                    'record_id' => $id,
                    'approval_context' => 'Risk advance ' . $risk['risk_number'] . ' → closed',
                    'meaning' => 'I close this risk assessment. Mitigation and residual risk are adequate for the declared scope.',
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('risk_assessment_view', ['id' => $id]);
                }
            }
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                $this->logActivity('UPDATE', 'Risk Assessments', "Advanced Risk {$risk['risk_number']} {$result['from']} → {$result['to']}" . ($to === 'closed' ? ' (e-signed)' : ''), [
                    'record_id' => $id,
                    'record_type' => 'risk_assessment',
                    'old_values' => ['status' => $result['from']],
                    'new_values' => ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null],
                    'retention_flag' => 1,
                ]);
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('risk_assessment_view', ['id' => $id]);
        }

        $this->render('risk_assessments/view', [
            'pageTitle' => $risk['risk_number'],
            'breadcrumb' => [['label' => 'Risk Assessments', 'url' => \App\Core\Url::to('risk_assessments')], ['label' => $risk['risk_number']]],
            'id' => $id,
            'risk' => $risk,
            'nextStatuses' => $model->allowedNextStatuses((string)$risk['status']),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }
}
