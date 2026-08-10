<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Helpers\Auth;
use App\Models\Capa;
use App\Services\AuditService;
use App\Services\WorkflowTaskEmitter;

/**
 * CapaController - GDP CAPA hub
 * Spec: 07-gdp-compliance.md §7.5
 * Links to: Deviation -> Audit -> Complaint -> Inspection -> Recall
 */
class CapaController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('capas', 'view');
        $db = Database::connection();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $pre = (new Capa())->find((int)$_POST['void_id']);
            if ($pre) {
                $this->requireSiteAccess(!empty($pre['site_id']) ? (int)$pre['site_id'] : null, 'capas');
            }
            $this->processVoidPost('capas', 'capas', 'CAPA', 'capa', 'capa_number', 'capas');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled for GDP records. Use Void with a mandatory reason.');
            $this->redirect('capas');
        }

        $model = new Capa();

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('capas', 'export');
            $rows = $model->exportRows([
                'q' => trim($_GET['q'] ?? ''),
                'source_type' => trim($_GET['source_type'] ?? ''),
                'status' => trim($_GET['status'] ?? ''),
                'priority' => trim($_GET['priority'] ?? ''),
                'date_from' => trim($_GET['date_from'] ?? ''),
                'date_to' => trim($_GET['date_to'] ?? ''),
            ]);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="capas_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['ID', 'CAPA Number', 'Title', 'Source Type', 'Site', 'Deviation', 'Complaint', 'Audit', 'Status', 'Priority', 'Due Date', 'Assigned To']);
            foreach ($rows as $r) {
                fputcsv($fh, [
                    $r['id'], $r['capa_number'], $r['title'], $r['source_type'],
                    $r['site_name'] ?? '', $r['deviation_number'] ?? '', $r['complaint_number'] ?? '', $r['audit_report_reference'] ?? '',
                    $r['status'], $r['priority'], $r['due_date'] ?? '', $r['assigned_to_name'] ?? '',
                ]);
            }
            fclose($fh);
            exit;
        }

        $q = trim($_GET['q'] ?? '');
        $sourceType = trim($_GET['source_type'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $priority = trim($_GET['priority'] ?? '');
        $dateFrom = trim($_GET['date_from'] ?? '');
        $dateTo = trim($_GET['date_to'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;

        $result = $model->paginate([
            'q' => $q,
            'source_type' => $sourceType,
            'status' => $status,
            'priority' => $priority,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ], $page, $perPage);

        $pag = paginate($result['total'], $perPage, $page, '');
        $kpis = $model->kpis();

        $this->render('capas/index', [
            'pageTitle' => 'CAPA',
            'breadcrumb' => [['label' => 'CAPA']],
            'capas' => $result['rows'],
            'total' => $result['total'],
            'pag' => $pag,
            'q' => $q,
            'sourceType' => $sourceType,
            'status' => $status,
            'priority' => $priority,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'page' => $page,
            'perPage' => $perPage,
            'kpis' => $kpis,
        ]);
    }

    public function addAction(): void
    {
        $this->requireAccess('capas', 'create');
        $db = Database::connection();
        $errors = [];
        $model = new Capa();

        $d = [
            'title' => '',
            'description' => '',
            'source_type' => $_GET['source_type'] ?? 'other',
            'deviation_id' => (int)($_GET['deviation_id'] ?? 0),
            'supplier_audit_id' => (int)($_GET['audit_id'] ?? 0),
            'complaint_id' => (int)($_GET['complaint_id'] ?? 0),
            'mhra_inspection_id' => (int)($_GET['inspection_id'] ?? 0),
            'recall_id' => (int)($_GET['recall_id'] ?? 0),
            'root_cause' => '',
            'corrective_action' => '',
            'preventive_action' => '',
            'assigned_to' => '',
            'site_id' => Auth::primarySiteId() ?? '',
            'due_date' => date('Y-m-d', strtotime('+14 days')),
            'effectiveness_check' => '',
            'effectiveness_check_date' => date('Y-m-d', strtotime('+30 days')),
            'status' => 'open',
            'priority' => 'medium',
            'closure_date' => '',
            'closure_notes' => '',
        ];

        // Prefill title from complaint if raising CAPA
        if ($d['complaint_id'] && $d['source_type'] === 'complaint') {
            $c = $db->prepare('SELECT title, description FROM complaints WHERE id=?');
            $c->execute([$d['complaint_id']]);
            if ($row = $c->fetch()) {
                $d['title'] = 'CAPA: ' . $row['title'];
                $d['description'] = $row['description'] ?? '';
            }
        }
        // Inherit site from linked deviation when raising CAPA
        if (!empty($d['deviation_id'])) {
            $ds = $db->prepare('SELECT site_id FROM deviations WHERE id=?');
            $ds->execute([(int)$d['deviation_id']]);
            $sid = $ds->fetchColumn();
            if ($sid) {
                $d['site_id'] = (int)$sid;
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if (empty($d['title'])) {
                $errors['title'] = 'Title is required.';
            }
            if (!isset(Capa::SOURCE_TYPES[$d['source_type']])) {
                $errors['source_type'] = 'Invalid source type.';
            }
            if (!isset(Capa::CREATE_STATUSES[$d['status']])) {
                $errors['status'] = 'New CAPAs must start as Open or In Progress. Advance status from the CAPA view.';
                $d['status'] = 'open';
            }
            if (!isset(Capa::PRIORITIES[$d['priority']])) {
                $errors['priority'] = 'Invalid priority.';
            }
            if (!empty($d['site_id']) && !Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to the selected site.';
            }
            $errors = array_merge($errors, $model->validateSource($d));

            if (empty($errors)) {
                try {
                    $capaId = $model->create($d, (int)Session::get('user_id'));
                    $capaNumber = $db->query("SELECT capa_number FROM capas WHERE id = {$capaId}")->fetchColumn();
                    AuditService::created('CAPA', "Created CAPA {$capaNumber}: {$d['title']}", $capaId, 'capa', $d);
                    Session::flash('flash_success', "CAPA {$capaNumber} created.");

                    WorkflowTaskEmitter::ensureOpen('capa', $capaId, [
                        'ref' => $capaNumber,
                        'title' => "Follow up: CAPA {$capaNumber} — {$d['title']}",
                        'description' => $d['description'] ?: null,
                        'priority' => $d['priority'] ?? 'medium',
                        'assigned_to' => $d['assigned_to'] ?? null,
                        'due_date' => $d['due_date'] ?? null,
                        'site_id' => $d['site_id'] ?? null,
                    ], (int)Session::get('user_id'));
                    $this->redirect('capa_view', ['id' => $capaId]);
                } catch (\Exception $e) {
                    $errors['db'] = 'Database error: ' . $e->getMessage();
                }
            }
        }

        $this->render('capas/add', $this->formViewData($model, $db, $d, $errors, 'New CAPA'));
    }

    public function editAction(): void
    {
        $this->requireAccess('capas', 'edit');
        $db = Database::connection();
        $id = (int)($_GET['id'] ?? 0);
        $model = new Capa();
        $capa = $model->find($id);
        if (!$capa) {
            Session::flash('flash_error', 'CAPA not found.');
            $this->redirect('capas');
        }
        $this->requireSiteAccess(!empty($capa['site_id']) ? (int)$capa['site_id'] : null, 'capas');
        if (in_array($capa['status'], ['closed', 'void'], true)) {
            Session::flash('flash_error', "Cannot edit CAPA in status {$capa['status']}. Reopen first if needed.");
            $this->redirect('capa_view', ['id' => $id]);
        }

        $errors = [];
        $d = $capa;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach ([
                'title', 'description', 'source_type', 'deviation_id', 'supplier_audit_id', 'complaint_id',
                'mhra_inspection_id', 'recall_id', 'root_cause', 'corrective_action', 'preventive_action',
                'assigned_to', 'site_id', 'due_date', 'effectiveness_check', 'effectiveness_check_date', 'status',
                'priority', 'closure_date', 'closure_notes',
            ] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if (empty($d['title'])) {
                $errors['title'] = 'Title is required.';
            }
            if (!empty($d['site_id']) && !Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to the selected site.';
            }
            $errors = array_merge($errors, $model->validateSource($d));

            $newStatus = (string)($d['status'] ?? $capa['status']);
            if (!$model->isAllowedStatusChange((string)$capa['status'], $newStatus)) {
                $errors['status'] = 'Illegal status jump. Use Advance status on the CAPA view (one step at a time).';
                $d['status'] = $capa['status'];
            }

            $closing = in_array($newStatus, ['closed', 'completed'], true)
                && !in_array($capa['status'] ?? '', ['closed', 'completed'], true);

            if ($closing && empty($errors) && $newStatus === 'completed') {
                $eff = trim((string)($d['effectiveness_check'] ?? ''));
                $effDate = trim((string)($d['effectiveness_check_date'] ?? ''));
                if ($eff === '') {
                    $errors['effectiveness_check'] = 'Effectiveness check notes required before completing.';
                }
                if ($effDate === '') {
                    $errors['effectiveness_check_date'] = 'Effectiveness check date required before completing.';
                }
            }

            if ($closing && empty($errors)) {
                if (!$this->hasAccess('capas', 'approve') || !$this->hasAccess('capas', 'sign')) {
                    $errors['status'] = 'CAPA completion/closure requires approve and sign permissions (or RP authority).';
                } else {
                    // Persist field edits without closing, then advance with deferred e-sign (same content hash).
                    $fieldsOnly = $d;
                    $fieldsOnly['status'] = $capa['status'];
                    try {
                        $model->update($id, $fieldsOnly);
                        $fresh = $model->find($id) ?: array_merge($capa, $fieldsOnly);
                        if ($newStatus === 'closed') {
                            $fresh['closure_notes'] = $d['closure_notes'] ?? ($fresh['closure_notes'] ?? '');
                        }
                        $payload = Capa::closureCanonicalPayload($id, $fresh, $newStatus);
                        $auth = \App\Services\EsignService::authenticate([
                            'signature_id' => $_POST['signature_id'] ?? '',
                            'signature_phrase' => $_POST['signature_phrase'] ?? '',
                            'esign_password' => $_POST['esign_password'] ?? '',
                            'mfa_code' => $_POST['mfa_code'] ?? null,
                            'record_type' => 'capa',
                            'record_id' => $id,
                            'approval_context' => 'CAPA closure ' . $capa['capa_number'],
                            'meaning' => 'closed',
                            'canonical_payload' => $payload,
                            'notes' => $d['closure_notes'] ?? '',
                            'defer_write' => true,
                        ], true);
                        if (!$auth['ok']) {
                            $errors = array_merge($errors, $auth['errors']);
                        } else {
                            $result = $model->advanceStatus($id, $newStatus, (int)Session::get('user_id'), [
                                'bound_esign' => $auth,
                                'closure_notes' => $d['closure_notes'] ?? '',
                                'closure_date' => $d['closure_date'] ?: date('Y-m-d'),
                            ]);
                            if (!$result['ok']) {
                                $errors['status'] = $result['message'];
                            } else {
                                AuditService::updated('CAPA', "Updated CAPA {$capa['capa_number']} (e-signed close)", $id, 'capa', $capa, $d);
                                WorkflowTaskEmitter::completeOpenForRecord('capa', $id, 'CAPA ' . $capa['capa_number'] . ' marked ' . $newStatus . '.', (int)Session::get('user_id'));
                                Session::flash('flash_success', "CAPA {$capa['capa_number']} updated.");
                                $this->redirect('capa_view', ['id' => $id]);
                            }
                        }
                    } catch (\Exception $e) {
                        $errors['db'] = 'DB error: ' . $e->getMessage();
                    }
                }
            }

            if (empty($errors) && !$closing) {
                try {
                    $model->update($id, $d);
                    AuditService::updated('CAPA', "Updated CAPA {$capa['capa_number']}", $id, 'capa', $capa, $d);
                    WorkflowTaskEmitter::ensureOpen('capa', $id, [
                        'ref' => $capa['capa_number'],
                        'title' => "Follow up: CAPA {$capa['capa_number']} — {$d['title']}",
                        'description' => $d['description'] ?: null,
                        'priority' => $d['priority'] ?? 'medium',
                        'assigned_to' => $d['assigned_to'] ?? null,
                        'due_date' => $d['due_date'] ?? null,
                        'site_id' => $d['site_id'] ?? null,
                    ], (int)Session::get('user_id'));
                    Session::flash('flash_success', "CAPA {$capa['capa_number']} updated.");
                    $this->redirect('capa_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }

        $data = $this->formViewData($model, $db, $d, $errors, 'Edit ' . $capa['capa_number']);
        $data['id'] = $id;
        $data['capa'] = $capa;
        $data['allowedStatuses'] = array_unique(array_merge([(string)$capa['status']], $model->allowedNextStatuses((string)$capa['status'])));
        $data['breadcrumb'] = [
            ['label' => 'CAPA', 'url' => \App\Core\Url::to('capas')],
            ['label' => $capa['capa_number'], 'url' => \App\Core\Url::to('capa_view', ['id' => $id])],
            ['label' => 'Edit'],
        ];
        $this->render('capas/edit', $data);
    }

    public function viewAction(): void
    {
        $this->requireAccess('capas', 'view');
        $id = (int)($_GET['id'] ?? 0);
        $model = new Capa();
        $capa = $model->findForView($id);
        if (!$capa) {
            Session::flash('flash_error', 'CAPA not found.');
            $this->redirect('capas');
        }
        $this->requireSiteAccess(!empty($capa['site_id']) ? (int)$capa['site_id'] : null, 'capas');

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $to = trim((string)$_POST['advance_status']);
            if (in_array($to, ['completed', 'closed'], true)) {
                $this->requireAccessAll('capas', ['approve', 'sign']);
            } else {
                $this->requireAccess('capas', 'edit');
            }
            $auth = null;
            $extra = [];
            if ($to === 'closed') {
                $extra['closure_notes'] = trim((string)($_POST['closure_notes'] ?? ''));
                $extra['closure_date'] = date('Y-m-d');
            }
            if (in_array($to, ['completed', 'closed'], true)) {
                $capaForBind = $capa;
                if ($to === 'closed' && $extra['closure_notes'] !== '') {
                    $capaForBind['closure_notes'] = $extra['closure_notes'];
                }
                $payload = Capa::closureCanonicalPayload($id, $capaForBind, $to);
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'mfa_code' => $_POST['mfa_code'] ?? null,
                    'record_type' => 'capa',
                    'record_id' => $id,
                    'approval_context' => 'CAPA advance ' . $capa['capa_number'] . ' → ' . $to,
                    'meaning' => 'closed',
                    'canonical_payload' => $payload,
                    'notes' => $extra['closure_notes'] ?? '',
                    'defer_write' => true,
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('capa_view', ['id' => $id]);
                }
                $extra['bound_esign'] = $auth;
            }
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'), $extra);
            if ($result['ok']) {
                AuditService::updated(
                    'CAPA',
                    "Advanced CAPA {$capa['capa_number']} {$result['from']} → {$result['to']}" . (in_array($to, ['completed', 'closed'], true) ? ' (e-signed)' : ''),
                    $id,
                    'capa',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => $result['approval_id'] ?? null]
                );
                if (in_array($to, ['closed', 'completed'], true)) {
                    WorkflowTaskEmitter::completeOpenForRecord('capa', $id, 'CAPA ' . $capa['capa_number'] . ' marked ' . $to . '.', (int)Session::get('user_id'));
                }
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('capa_view', ['id' => $id]);
        }

        if ($this->handleEvidenceAttach('capa', $id, 'capa_view', $capa['capa_number'] ?? '')) {
            return;
        }

        $this->render('capas/view', array_merge([
            'pageTitle' => $capa['capa_number'],
            'breadcrumb' => [['label' => 'CAPA', 'url' => \App\Core\Url::to('capas')], ['label' => $capa['capa_number']]],
            'id' => $id,
            'capa' => $capa,
            'nextStatuses' => $model->allowedNextStatuses((string)$capa['status']),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ], $this->evidencePanelData('capa', $id), $this->workflowTasksPanelData('capa', $id)));
    }

    private function formViewData(Capa $model, $db, array $d, array $errors, string $pageTitle): array
    {
        $deviations = $model->activeDeviations();
        if (!empty($d['deviation_id'])) {
            $devStmt = $db->prepare('SELECT id, deviation_number, title, severity FROM deviations WHERE id = ?');
            $devStmt->execute([(int)$d['deviation_id']]);
            $linkedDev = $devStmt->fetch();
            if ($linkedDev && !in_array((int)$linkedDev['id'], array_map('intval', array_column($deviations, 'id')), true)) {
                $deviations[] = $linkedDev;
            }
        }

        return [
            'pageTitle' => $pageTitle,
            'breadcrumb' => [['label' => 'CAPA', 'url' => \App\Core\Url::to('capas')], ['label' => $pageTitle]],
            'errors' => $errors,
            'd' => $d,
            'deviations' => $deviations,
            'audits' => $model->recentAudits(),
            'complaints' => $model->openComplaints(),
            'inspections' => $model->recentInspections(),
            'recalls' => $model->recentRecalls(),
            'users' => $db->query('SELECT id, name FROM users ORDER BY name')->fetchAll(),
            'sites' => $model->sites(),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ];
    }
}
