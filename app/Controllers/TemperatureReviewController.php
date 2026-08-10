<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\TemperatureReview;
use App\Services\AuditService;

class TemperatureReviewController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('temperature_reviews', 'view');
        $m = new TemperatureReview();
        $this->render('temperature_reviews/index', [
            'pageTitle' => 'Temperature Reviews',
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
        $this->requireAccess('temperature_reviews', 'view');
        $m = new TemperatureReview();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->findForView($id);
        if (!$row) {
            Session::flash('flash_error', 'Review not found.');
            $this->redirect('temperature_reviews');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('temperature_reviews', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            if ($to === 'closed') {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'temperature_review',
                    'record_id' => $id,
                    'approval_context' => 'Temperature review advance ' . $row['review_number'] . ' → closed',
                    'meaning' => 'I close this temperature review. Alarms and deviation linkage have been considered.',
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('temperature_review_view', ['id' => $id]);
                }
            }
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Temperature Reviews',
                    "Advanced TRV {$row['review_number']} {$result['from']} → {$result['to']}" . ($to === 'closed' ? ' (e-signed)' : ''),
                    $id,
                    'temperature_review',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('temperature_review_view', ['id' => $id]);
        }

        $this->render('temperature_reviews/view', [
            'pageTitle' => $row['review_number'],
            'row' => $row,
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$row['status'], $row),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('temperature_reviews', $id ? 'edit' : 'create');
        $m = new TemperatureReview();
        $errors = [];
        $old = null;
        $d = $id
            ? ($m->find($id) ?: [])
            : [
                'site' => '',
                'site_id' => '',
                'asset_id' => $_GET['asset_id'] ?? '',
                'logger_id' => '',
                'review_date' => date('Y-m-d'),
                'period_start' => date('Y-m-d', strtotime('-1 day')),
                'period_end' => date('Y-m-d'),
                'min_temp' => '0',
                'max_temp' => '0',
                'alarm_count' => '0',
                'report_file' => '',
                'portal_source' => 'manual',
                'reviewed_by' => (int)Session::get('user_id'),
                'reviewed_date' => date('Y-m-d'),
                'deviation_required' => '0',
                'deviation_id' => '',
                'capa_id' => '',
                'status' => 'draft',
                'notes' => '',
            ];
        if (!$d) {
            Session::flash('flash_error', 'Review not found.');
            $this->redirect('temperature_reviews');
        }
        if ($id) {
            $old = $d;
            if (in_array($d['status'], ['closed', 'void'], true)) {
                Session::flash('flash_error', "Cannot edit review in status {$d['status']}.");
                $this->redirect('temperature_review_view', ['id' => $id]);
            }
        }
        if (!$id && isset($_GET['suggest'])) {
            $suggest = $m->suggestFromLogs($d['period_start'], $d['period_end'], $d['asset_id'] ? (int)$d['asset_id'] : null);
            $d['min_temp'] = $suggest['min_temp'];
            $d['max_temp'] = $suggest['max_temp'];
            $d['alarm_count'] = $suggest['alarms'];
            $d['deviation_required'] = $suggest['alarms'] > 0 ? 1 : 0;
            // Stay draft on create; advance via workflow after save
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                if (!in_array($k, ['id', 'created_at', 'updated_at', 'created_by', 'review_number', 'status_changed_at', 'site'], true)) {
                    $d[$k] = trim($_POST[$k] ?? '');
                }
            }
            $d['site_id'] = (int)($_POST['site_id'] ?? $d['site_id'] ?? 0);
            $d['site'] = ''; // synced snapshot via applySiteId — no free-text write
            $d['deviation_required'] = !empty($_POST['deviation_required']) ? '1' : '0';
            if (!(int)$d['site_id']) {
                $errors['site_id'] = 'Site required.';
            }
            if (!$d['review_date']) {
                $errors['review_date'] = 'Review date required.';
            }
            if ($id) {
                $newStatus = (string)($d['status'] ?? $old['status']);
                if (!$m->isAllowedStatusChange((string)$old['status'], $newStatus, $old)) {
                    $errors['status'] = 'Illegal status jump. Use Advance status on the view (one step at a time).';
                    $d['status'] = $old['status'];
                    $newStatus = (string)$old['status'];
                }
            } else {
                if (!isset(TemperatureReview::CREATE_STATUSES[$d['status'] ?? ''])) {
                    $errors['status'] = 'New reviews must start as Draft. Advance status from the view.';
                    $d['status'] = 'draft';
                }
                $newStatus = (string)$d['status'];
            }
            $priorStatus = $id ? (string)($old['status'] ?? '') : '';
            $closing = ($newStatus === 'closed') && $priorStatus !== 'closed';
            if ($closing && empty($errors)) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'temperature_review',
                    'record_id' => $id ?: 0,
                    'approval_context' => 'Temperature review closure' . ($id ? (' #' . $id) : ' (create)'),
                    'meaning' => 'I close this temperature review. Alarms and deviation linkage have been considered.',
                ], true);
                if (!$auth['ok']) {
                    $errors = array_merge($errors, $auth['errors']);
                }
            }
            if (empty($errors)) {
                if ($id) {
                    $m->update($id, $d);
                    AuditService::updated('Temperature Reviews', 'Updated temperature review' . ($closing ? ' (e-signed close)' : ''), $id, 'temperature_review', $old ?: [], $d);
                } else {
                    $id = $m->create($d, (int)Session::get('user_id'));
                    AuditService::created('Temperature Reviews', 'Created temperature review', $id, 'temperature_review', $d);
                }
                Session::flash('flash_success', 'Temperature review saved.');
                $this->redirect('temperature_review_view', ['id' => $id]);
            }
        }
        $allowedStatuses = $id
            ? array_unique(array_merge([(string)$old['status']], $m->allowedNextStatuses((string)$old['status'], $old)))
            : array_keys(TemperatureReview::CREATE_STATUSES);
        $this->render('temperature_reviews/form', [
            'pageTitle' => $id ? 'Edit Temperature Review' : 'New Temperature Review',
            'd' => $d,
            'errors' => $errors,
            'assets' => $m->assets(),
            'sites' => $m->siteProfiles(),
            'users' => $m->users(),
            'deviations' => $m->deviations(),
            'capas' => $m->capas(),
            'id' => $id,
            'allowedStatuses' => $allowedStatuses,
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }
}
