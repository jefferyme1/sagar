<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Helpers\Auth;
use App\Models\Audit;
use App\Services\AuditService;

class AuditController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('audits', 'view');
        $model = new Audit();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $pre = $model->find((int)$_POST['void_id']);
            if ($pre) {
                $this->requireSiteAccess(!empty($pre['site_id']) ? (int)$pre['site_id'] : null, 'audits');
            }
            $this->processVoidPost('audits', 'audits', 'Audits', 'audit', 'audit_number', 'audits');
        }
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('audits', 'export');
            $rows = $model->exportRows([
                'q' => trim($_GET['q'] ?? ''),
                'type' => trim($_GET['type'] ?? ''),
                'rating' => trim($_GET['rating'] ?? ''),
                'status' => trim($_GET['status'] ?? ''),
            ]);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="audits_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['ID', 'Audit Number', 'Title', 'Type', 'Site', 'Date', 'Rating', 'Status']);
            foreach ($rows as $r) {
                fputcsv($fh, [$r['id'], $r['audit_number'], $r['title'], $r['audit_type'], $r['site_name'] ?? '', $r['audit_date'], $r['overall_rating'], $r['status']]);
            }
            fclose($fh);
            exit;
        }
        $q = trim($_GET['q'] ?? '');
        $type = trim($_GET['type'] ?? '');
        $rating = trim($_GET['rating'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $result = $model->paginate(['q' => $q, 'type' => $type, 'rating' => $rating, 'status' => $status], 1, 100);
        $this->render('audits/index', [
            'pageTitle' => 'Audits',
            'breadcrumb' => [['label' => 'Audits']],
            'audits' => $result['rows'],
            'total' => $result['total'],
            'q' => $q,
            'type' => $type,
            'rating' => $rating,
            'status' => $status,
            'kpis' => $model->kpis(),
        ]);
    }

    public function addAction(): void
    {
        $this->requireAccess('audits', 'create');
        $model = new Audit();
        $errors = [];
        $d = [
            'audit_type' => 'internal',
            'title' => '',
            'audit_date' => date('Y-m-d'),
            'auditor_name' => '',
            'auditor_user_id' => (int)Session::get('user_id'),
            'site_id' => Auth::primarySiteId() ?? '',
            'scope' => '',
            'findings_summary' => '',
            'critical_findings' => '',
            'major_findings' => '',
            'minor_findings' => '',
            'overall_rating' => 'not_rated',
            'capa_required' => '0',
            'capa_id' => '',
            'next_audit_due' => date('Y-m-d', strtotime('+1 year')),
            'closure_notes' => '',
            'status' => 'planned',
        ];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $this->validate($d, $errors);
            if (!isset(Audit::CREATE_STATUSES[$d['status'] ?? ''])) {
                $errors['status'] = 'New audits must start as Planned or In Progress. Advance status from the view.';
                $d['status'] = 'planned';
            }
            if (!empty($d['site_id']) && !Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to the selected site.';
            }
            if (empty($errors)) {
                try {
                    $id = $model->create($d, (int)Session::get('user_id'));
                    $num = Database::connection()->query("SELECT audit_number FROM audits WHERE id={$id}")->fetchColumn();
                    $this->logActivity('CREATE', 'Audits', "Created Audit {$num} (ID {$id})", [
                        'record_id' => $id, 'record_type' => 'audit', 'new_values' => $d, 'retention_flag' => 1,
                    ]);
                    Session::flash('flash_success', "Audit {$num} created.");
                    $this->redirect('audit_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }
        $this->render('audits/add', [
            'pageTitle' => 'New Audit',
            'breadcrumb' => [['label' => 'Audits', 'url' => \App\Core\Url::to('audits')], ['label' => 'New Audit']],
            'errors' => $errors,
            'd' => $d,
            'users' => $model->users(),
            'sites' => $model->sites(),
            'capas' => $model->capas(),
            'allowedStatuses' => array_keys(Audit::CREATE_STATUSES),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    public function editAction(): void
    {
        $this->requireAccess('audits', 'edit');
        $id = (int)($_GET['id'] ?? 0);
        $model = new Audit();
        $audit = $model->find($id);
        if (!$audit) {
            Session::flash('flash_error', 'Audit not found.');
            $this->redirect('audits');
        }
        $this->requireSiteAccess(!empty($audit['site_id']) ? (int)$audit['site_id'] : null, 'audits');
        if (in_array($audit['status'], ['closed', 'void'], true)) {
            Session::flash('flash_error', "Cannot edit audit in status {$audit['status']}.");
            $this->redirect('audit_view', ['id' => $id]);
        }
        $errors = [];
        $d = $audit;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach ([
                'audit_type', 'title', 'audit_date', 'auditor_name', 'auditor_user_id', 'site_id', 'scope',
                'findings_summary', 'critical_findings', 'major_findings', 'minor_findings', 'overall_rating',
                'capa_required', 'capa_id', 'next_audit_due', 'closure_notes', 'status',
            ] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $this->validate($d, $errors);
            if (!empty($d['site_id']) && !Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to the selected site.';
            }

            $newStatus = (string)($d['status'] ?? $audit['status']);
            if (!$model->isAllowedStatusChange((string)$audit['status'], $newStatus, $audit)) {
                $errors['status'] = 'Illegal status jump. Use Advance status on the audit view (one step at a time).';
                $d['status'] = $audit['status'];
                $newStatus = (string)$audit['status'];
            }

            $closing = ($newStatus === 'closed' && ($audit['status'] ?? '') !== 'closed');
            if ($closing && empty($errors)) {
                if (trim((string)($d['closure_notes'] ?? '')) === '') {
                    $errors['closure_notes'] = 'Closure notes are required before closing.';
                }
            }
            if ($closing && empty($errors)) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'audit',
                    'record_id' => $id,
                    'approval_context' => 'Audit closure ' . $audit['audit_number'],
                    'meaning' => 'I close this audit. Findings and CAPA linkage are adequate for the declared scope.',
                    'notes' => $d['closure_notes'] ?? '',
                ], true);
                if (!$auth['ok']) {
                    $errors = array_merge($errors, $auth['errors']);
                }
            }
            if (empty($errors)) {
                try {
                    $model->update($id, $d);
                    $this->logActivity('UPDATE', 'Audits', "Updated Audit {$audit['audit_number']} (ID {$id})" . ($closing ? ' (e-signed close)' : ''), [
                        'record_id' => $id, 'record_type' => 'audit', 'old_values' => $audit, 'new_values' => $d, 'retention_flag' => 1,
                    ]);
                    Session::flash('flash_success', "Audit {$audit['audit_number']} updated.");
                    $this->redirect('audit_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }
        $this->render('audits/edit', [
            'pageTitle' => 'Edit ' . $audit['audit_number'],
            'breadcrumb' => [
                ['label' => 'Audits', 'url' => \App\Core\Url::to('audits')],
                ['label' => $audit['audit_number'], 'url' => \App\Core\Url::to('audit_view', ['id' => $id])],
                ['label' => 'Edit'],
            ],
            'id' => $id,
            'audit' => $audit,
            'errors' => $errors,
            'd' => $d,
            'users' => $model->users(),
            'sites' => $model->sites(),
            'capas' => $model->capas(),
            'allowedStatuses' => array_unique(array_merge([(string)$audit['status']], $model->allowedNextStatuses((string)$audit['status'], $audit))),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    public function viewAction(): void
    {
        $this->requireAccess('audits', 'view');
        $id = (int)($_GET['id'] ?? 0);
        $model = new Audit();
        $audit = $model->findForView($id);
        if (!$audit) {
            Session::flash('flash_error', 'Audit not found.');
            $this->redirect('audits');
        }
        $this->requireSiteAccess(!empty($audit['site_id']) ? (int)$audit['site_id'] : null, 'audits');

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('audits', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            $extra = [];
            if ($to === 'closed') {
                $extra['closure_notes'] = trim((string)($_POST['closure_notes'] ?? $audit['closure_notes'] ?? ''));
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'audit',
                    'record_id' => $id,
                    'approval_context' => 'Audit advance ' . $audit['audit_number'] . ' → closed',
                    'meaning' => 'I close this audit. Findings and CAPA linkage are adequate for the declared scope.',
                    'notes' => $extra['closure_notes'],
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('audit_view', ['id' => $id]);
                }
            }
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'), $extra);
            if ($result['ok']) {
                AuditService::updated(
                    'Audits',
                    "Advanced Audit {$audit['audit_number']} {$result['from']} → {$result['to']}" . ($to === 'closed' ? ' (e-signed)' : ''),
                    $id,
                    'audit',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('audit_view', ['id' => $id]);
        }

        $this->render('audits/view', [
            'pageTitle' => $audit['audit_number'],
            'breadcrumb' => [['label' => 'Audits', 'url' => \App\Core\Url::to('audits')], ['label' => $audit['audit_number']]],
            'id' => $id,
            'audit' => $audit,
            'nextStatuses' => $model->allowedNextStatuses((string)$audit['status'], $audit),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    private function validate(array $d, array &$errors): void
    {
        if (empty($d['title'])) {
            $errors['title'] = 'Title required.';
        }
        if (empty($d['scope'])) {
            $errors['scope'] = 'Scope required.';
        }
        if (!isset(Audit::TYPES[$d['audit_type'] ?? ''])) {
            $errors['audit_type'] = 'Invalid type.';
        }
        if (!isset(Audit::STATUSES[$d['status'] ?? ''])) {
            $errors['status'] = 'Invalid status.';
        }
        if (!empty($d['capa_required']) && empty($d['capa_id'])) {
            $errors['capa_id'] = 'Link a CAPA when CAPA is required.';
        }
    }
}
