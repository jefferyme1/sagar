<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\SiteCompliance;
use App\Services\AuditService;

class SiteComplianceController extends Controller
{
    public function premisesChecksAction(): void { $this->index('premises_checks'); }
    public function cleaningLogsAction(): void { $this->index('cleaning_logs'); }
    public function pestControlLogsAction(): void { $this->index('pest_control_logs'); }
    public function fireSafetyRecordsAction(): void { $this->index('fire_safety_records'); }
    public function premisesCheckAddAction(): void { $this->form('premises_checks'); }
    public function cleaningLogAddAction(): void { $this->form('cleaning_logs'); }
    public function pestControlLogAddAction(): void { $this->form('pest_control_logs'); }
    public function fireSafetyRecordAddAction(): void { $this->form('fire_safety_records'); }
    public function premisesCheckEditAction(): void { $this->form('premises_checks', (int)($_GET['id'] ?? 0)); }
    public function cleaningLogEditAction(): void { $this->form('cleaning_logs', (int)($_GET['id'] ?? 0)); }
    public function pestControlLogEditAction(): void { $this->form('pest_control_logs', (int)($_GET['id'] ?? 0)); }
    public function fireSafetyRecordEditAction(): void { $this->form('fire_safety_records', (int)($_GET['id'] ?? 0)); }
    public function premisesCheckViewAction(): void { $this->view('premises_checks'); }
    public function cleaningLogViewAction(): void { $this->view('cleaning_logs'); }
    public function pestControlLogViewAction(): void { $this->view('pest_control_logs'); }
    public function fireSafetyRecordViewAction(): void { $this->view('fire_safety_records'); }

    private function index(string $module): void
    {
        $this->requireAccess($module, 'view');
        $m = new SiteCompliance();
        $cfg = SiteCompliance::MODULES[$module];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess($module, 'delete');
            $voidId = (int)$_POST['void_id'];
            $reason = trim((string)($_POST['void_reason'] ?? ''));
            $refCol = $cfg['ref'];
            $row = $m->find($module, $voidId);
            if (!$row) {
                Session::flash('flash_error', 'Record not found.');
                $this->redirect($module);
            }
            $this->requireSiteAccess(!empty($row['site_id']) ? (int)$row['site_id'] : null, $module);
            $ref = (string)($row[$refCol] ?? ('#' . $voidId));
            $result = \App\Services\SoftLifecycle::void(
                $cfg['table'],
                $voidId,
                $reason,
                $cfg['title'],
                $module,
                $ref
            );
            if ($result['ok']) {
                $m->storeVoidReason($module, $voidId, $reason);
                Session::flash('flash_success', "{$cfg['title']} {$ref} voided. Record retained for audit.");
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect($module);
        }

        $this->render('site_compliance/index', [
            'pageTitle' => $cfg['title'],
            'module' => $module,
            'cfg' => $cfg,
            'rows' => $m->rows($module),
            'kpis' => $m->kpis(),
        ]);
    }

    private function view(string $module): void
    {
        $this->requireAccess($module, 'view');
        $id = (int)($_GET['id'] ?? 0);
        $m = new SiteCompliance();
        $row = $m->findForView($module, $id);
        if (!$row) {
            Session::flash('flash_error', 'Record not found.');
            $this->redirect($module);
        }
        $this->requireSiteAccess(!empty($row['site_id']) ? (int)$row['site_id'] : null, $module);
        $cfg = SiteCompliance::MODULES[$module];
        $ref = (string)($row[$cfg['ref']] ?? ('#' . $id));

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess($module, 'edit');
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            $extra = [];
            if (!empty($_POST['follow_up_action'])) {
                $extra['follow_up_action'] = trim((string)$_POST['follow_up_action']);
            }
            if ($to === 'closed') {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => $module,
                    'record_id' => $id,
                    'approval_context' => $cfg['title'] . ' advance ' . $ref . ' → closed',
                    'meaning' => 'I close this ' . $cfg['title'] . ' record under e-signature.',
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect($this->viewRoute($module), ['id' => $id]);
                }
            }
            $result = $m->advanceStatus($module, $id, $to, (int)Session::get('user_id'), $extra);
            if ($result['ok']) {
                AuditService::updated(
                    $cfg['title'],
                    "Advanced {$ref} {$result['from']} → {$result['to']}" . ($to === 'closed' ? ' (e-signed)' : ''),
                    $id,
                    $module,
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect($this->viewRoute($module), ['id' => $id]);
        }

        $this->render('site_compliance/view', [
            'pageTitle' => $cfg['title'],
            'module' => $module,
            'cfg' => $cfg,
            'row' => $row,
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$row['status'], $row),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    private function form(string $module, int $id = 0): void
    {
        $this->requireAccess($module, $id ? 'edit' : 'create');
        $m = new SiteCompliance();
        $cfg = SiteCompliance::MODULES[$module];
        $errors = [];
        $sites = $m->siteProfiles();
        $defaultSite = $sites[0]['id'] ?? 0;
        $oldStatus = 'pass';

        if ($id) {
            $raw = $m->find($module, $id);
            if (!$raw) {
                Session::flash('flash_error', 'Record not found.');
                $this->redirect($module);
            }
            $this->requireSiteAccess(!empty($raw['site_id']) ? (int)$raw['site_id'] : null, $module);
            if (in_array($raw['status'] ?? '', ['closed', 'void'], true)) {
                Session::flash('flash_error', "Cannot edit record in status {$raw['status']}.");
                $this->redirect($this->viewRoute($module), ['id' => $id]);
            }
            $d = $m->toForm($module, $raw);
            $oldStatus = (string)$raw['status'];
        } else {
            $d = $this->defaults($module, (int)$defaultSite);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($this->defaults($module, (int)$defaultSite)) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            // site snapshot synced via applySiteId — never accept free-text site
            unset($d['site']);
            $errors = $m->validate($module, $d);
            if ($id) {
                $newStatus = (string)($d['status'] ?? $oldStatus);
                if (!$m->isAllowedStatusChange($oldStatus, $newStatus, $d + ['status' => $oldStatus])) {
                    $errors['status'] = 'Illegal status jump. Use Advance status on the view (one step at a time).';
                    $d['status'] = $oldStatus;
                    $newStatus = $oldStatus;
                }
            } else {
                if (!isset(SiteCompliance::CREATE_STATUSES[$d['status'] ?? ''])) {
                    $errors['status'] = 'New records cannot start as Closed. Advance status from the view.';
                    $d['status'] = 'pass';
                }
                $newStatus = (string)$d['status'];
            }
            $priorStatus = $id ? $oldStatus : '';
            $closing = ($newStatus === 'closed') && $priorStatus !== 'closed';
            if ($closing && empty($errors)) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => $module,
                    'record_id' => $id ?: 0,
                    'approval_context' => $cfg['title'] . ' closure' . ($id ? (' #' . $id) : ' (create)'),
                    'meaning' => 'I close this ' . $cfg['title'] . ' record under e-signature.',
                ], true);
                if (!$auth['ok']) {
                    $errors = array_merge($errors, $auth['errors']);
                }
            }
            if (empty($errors)) {
                $this->requireSiteAccess(!empty($d['site_id']) ? (int)$d['site_id'] : null, $module);
                if ($id) {
                    $m->update($module, $id, $d);
                    AuditService::updated($cfg['title'], 'Updated ' . $cfg['title'] . ($closing ? ' (e-signed close)' : ''), $id, $module, [], $d);
                } else {
                    $id = $m->create($module, $d, (int)Session::get('user_id'));
                    AuditService::created($cfg['title'], 'Created ' . $cfg['title'], $id, $module, $d);
                }
                Session::flash('flash_success', $cfg['title'] . ' saved.');
                $this->redirect($this->viewRoute($module), ['id' => $id]);
            }
        }

        $siteId = (int)($d['site_id'] ?? 0);
        $contractors = $m->contractorsForSite($siteId, $cfg['service_type']);
        $allowedStatuses = $id
            ? array_unique(array_merge([$oldStatus], $m->allowedNextStatuses($oldStatus, $d)))
            : array_keys(SiteCompliance::CREATE_STATUSES);

        $this->render('site_compliance/form', [
            'pageTitle' => ($id ? 'Edit ' : 'New ') . $cfg['title'],
            'module' => $module,
            'cfg' => $cfg,
            'd' => $d,
            'errors' => $errors,
            'users' => $m->users(),
            'contractors' => $contractors,
            'sites' => $sites,
            'id' => $id,
            'allowedStatuses' => $allowedStatuses,
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    private function defaults(string $module, int $defaultSiteId = 0): array
    {
        $base = [
            'site_id' => (string)$defaultSiteId,
            'record_date' => date('Y-m-d'),
            'status' => 'pass',
            'follow_up_action' => '',
        ];
        if ($module === 'premises_checks') {
            return $base + [
                'area' => 'Main Warehouse',
                'staff_id' => '',
                'storage_condition' => 'Pass',
                'cleanliness' => 'Pass',
                'security' => 'Pass',
                'pest_signs' => 'None',
                'fire_exits' => 'Clear',
                'lighting' => 'Pass',
                'damage' => 'None',
            ];
        }
        if ($module === 'cleaning_logs') {
            return $base + [
                'area' => 'Main Warehouse',
                'staff_id' => '',
                'checklist' => 'Floors swept, surfaces wiped, waste removed, area visually clean.',
                'issue_notes' => '',
            ];
        }
        if ($module === 'pest_control_logs') {
            return $base + [
                'contractor_id' => '',
                'report_reference' => '',
                'findings' => 'No pest activity observed.',
                'actions' => '',
                'next_due_date' => date('Y-m-d', strtotime('+3 months')),
                'trends' => '',
            ];
        }
        return $base + [
            'record_type' => 'alarm_test',
            'contractor_id' => '',
            'details' => '',
            'actions' => '',
            'next_due_date' => date('Y-m-d', strtotime('+1 month')),
            'emergency_contacts' => '',
        ];
    }

    private function viewRoute(string $m): string
    {
        return [
            'premises_checks' => 'premises_check_view',
            'cleaning_logs' => 'cleaning_log_view',
            'pest_control_logs' => 'pest_control_log_view',
            'fire_safety_records' => 'fire_safety_record_view',
        ][$m];
    }
}
