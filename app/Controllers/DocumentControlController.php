<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Helpers\UploadHelper;
use App\Models\DocumentControl;
use App\Services\AuditService;

class DocumentControlController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('document_controls', 'view');
        $db = Database::connection();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('document_controls', 'document_controls', 'Document Controls', 'document_control', 'document_number', 'document_controls');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled for GDP records. Use Void with a mandatory reason.');
            $this->redirect('document_controls');
        }
        $model = new DocumentControl();
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('document_controls', 'export');
            $rows = $model->exportRows(['q' => trim($_GET['q'] ?? ''), 'type' => trim($_GET['type'] ?? ''), 'status' => trim($_GET['status'] ?? '')]);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="document_controls_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['ID', 'Document Number', 'Title', 'Type', 'Version', 'Status', 'Effective Date']);
            foreach ($rows as $r) {
                fputcsv($fh, [$r['id'], $r['document_number'], $r['title'], $r['document_type'], $r['version'], $r['status'], $r['effective_date'] ?? '']);
            }
            fclose($fh);
            exit;
        }
        $q = trim($_GET['q'] ?? '');
        $type = trim($_GET['type'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;
        $result = $model->paginate(['q' => $q, 'type' => $type, 'status' => $status], $page, $perPage);
        $pag = paginate($result['total'], $perPage, $page, '');
        $kpis = $model->kpis();
        $this->render('document_controls/index', [
            'pageTitle' => 'Document Control',
            'breadcrumb' => [['label' => 'Document Control']],
            'documents' => $result['rows'],
            'total' => $result['total'],
            'pag' => $pag,
            'q' => $q,
            'type' => $type,
            'status' => $status,
            'page' => $page,
            'perPage' => $perPage,
            'kpis' => $kpis,
        ]);
    }

    public function addAction(): void
    {
        $this->requireAccess('document_controls', 'create');
        $db = Database::connection();
        $errors = [];
        $model = new DocumentControl();
        $allDocs = $model->allDocsForSupersede();
        $users = $db->query('SELECT id, name FROM users ORDER BY name')->fetchAll();
        $d = [
            'document_type' => 'other', 'title' => '', 'version' => '1.0',
            'effective_date' => date('Y-m-d'), 'review_date' => date('Y-m-d', strtotime('+1 year')),
            'owner' => '', 'approval_status' => 'draft', 'file_path' => '', 'superseded_by_id' => '',
            'change_history' => '', 'status' => 'draft',
            'site_id' => \App\Helpers\Auth::primarySiteId() ?? '',
        ];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $uploaded = $this->handleUpload($errors);
            if ($uploaded) {
                $d['file_path'] = $uploaded;
            }
            if (empty($d['title'])) {
                $errors['title'] = 'Title required.';
            }
            if (!empty($d['site_id']) && !\App\Helpers\Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to that site.';
            }
            if (!isset(DocumentControl::CREATE_STATUSES[$d['status'] ?? ''])) {
                $errors['status'] = 'New documents must start as Draft or Under Review. Advance status from the view.';
                $d['status'] = 'draft';
            }
            $d['approval_status'] = $d['status'];
            if (empty($errors)) {
                try {
                    $id = $model->create($d, (int)Session::get('user_id'));
                    $num = $db->query("SELECT document_number FROM document_controls WHERE id={$id}")->fetchColumn();
                    $this->logActivity('CREATE', 'Document Controls', "Created Doc {$num} (ID {$id}): {$d['title']}", [
                        'record_id' => $id, 'record_type' => 'document_control', 'new_values' => $d, 'retention_flag' => 1,
                    ]);
                    Session::flash('flash_success', "Document {$num} created.");
                    $this->redirect('document_control_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }
        $this->render('document_controls/add', [
            'pageTitle' => 'New Document',
            'breadcrumb' => [['label' => 'Document Control', 'url' => \App\Core\Url::to('document_controls')], ['label' => 'New Document']],
            'errors' => $errors,
            'd' => $d,
            'allDocs' => $allDocs,
            'users' => $users,
            'sites' => $model->siteProfiles(),
            'allowedStatuses' => array_keys(DocumentControl::CREATE_STATUSES),
        ]);
    }

    public function editAction(): void
    {
        $this->requireAccess('document_controls', 'edit');
        $db = Database::connection();
        $id = (int)($_GET['id'] ?? 0);
        $model = new DocumentControl();
        $doc = $model->find($id);
        if (!$doc) {
            Session::flash('flash_error', 'Document not found.');
            $this->redirect('document_controls');
        }
        $this->requireSiteAccess(
            isset($doc['site_id']) && $doc['site_id'] !== null && $doc['site_id'] !== '' ? (int)$doc['site_id'] : null,
            'document_controls'
        );
        if (in_array($doc['status'], ['superseded', 'void'], true)) {
            Session::flash('flash_error', "Cannot edit document in status {$doc['status']}.");
            $this->redirect('document_control_view', ['id' => $id]);
        }
        $allDocs = $model->allDocsForSupersede($id);
        $users = $db->query('SELECT id, name FROM users ORDER BY name')->fetchAll();
        $errors = [];
        $d = $doc;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['document_type', 'title', 'version', 'effective_date', 'review_date', 'owner', 'approval_status', 'superseded_by_id', 'change_history', 'status', 'site_id'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $uploaded = $this->handleUpload($errors);
            if ($uploaded) {
                if (!empty($doc['file_path'])) {
                    $oldFull = dirname(__DIR__, 2) . '/' . $doc['file_path'];
                    if (is_file($oldFull)) {
                    // Retain superseded file bytes (Commercial Pilot P1.6 — no unlink).
                    }
                }
                $d['file_path'] = $uploaded;
            } else {
                $d['file_path'] = $doc['file_path'];
            }
            if (empty($d['title'])) {
                $errors['title'] = 'Title required.';
            }
            if (!empty($d['site_id']) && !\App\Helpers\Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to that site.';
            }

            $newStatus = (string)($d['status'] ?? $doc['status']);
            if (!$model->isAllowedStatusChange((string)$doc['status'], $newStatus, $doc)) {
                $errors['status'] = 'Illegal status jump. Use Advance status on the document view (one step at a time).';
                $d['status'] = $doc['status'];
                $newStatus = (string)$doc['status'];
            }
            $d['approval_status'] = $newStatus;

            $needsEsign = in_array($newStatus, ['approved', 'effective'], true)
                && !in_array((string)$doc['status'], ['approved', 'effective'], true);
            if ($needsEsign && empty($errors)) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'document_control',
                    'record_id' => $id,
                    'approval_context' => 'Document approve/effective ' . $doc['document_number'],
                    'meaning' => 'I approve or make effective this controlled document under e-signature.',
                ], true);
                if (!$auth['ok']) {
                    $errors = array_merge($errors, $auth['errors']);
                }
            }
            if (empty($errors)) {
                try {
                    $model->update($id, $d);
                    $this->logActivity('UPDATE', 'Document Controls', "Updated Doc {$doc['document_number']} (ID {$id})" . ($needsEsign ? ' (e-signed)' : ''), [
                        'record_id' => $id, 'record_type' => 'document_control', 'old_values' => $doc, 'new_values' => $d, 'retention_flag' => 1,
                    ]);
                    Session::flash('flash_success', "Document {$doc['document_number']} updated.");
                    $this->redirect('document_control_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }
        $this->render('document_controls/edit', [
            'pageTitle' => 'Edit ' . $doc['document_number'],
            'breadcrumb' => [
                ['label' => 'Document Control', 'url' => \App\Core\Url::to('document_controls')],
                ['label' => $doc['document_number'], 'url' => \App\Core\Url::to('document_control_view', ['id' => $id])],
                ['label' => 'Edit'],
            ],
            'id' => $id,
            'doc' => $doc,
            'errors' => $errors,
            'd' => $d,
            'allDocs' => $allDocs,
            'users' => $users,
            'sites' => $model->siteProfiles(),
            'allowedStatuses' => array_unique(array_merge([(string)$doc['status']], $model->allowedNextStatuses((string)$doc['status'], $doc))),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    public function viewAction(): void
    {
        $this->requireAccess('document_controls', 'view');
        $id = (int)($_GET['id'] ?? 0);
        $model = new DocumentControl();
        $doc = $model->findForView($id);
        if (!$doc) {
            Session::flash('flash_error', 'Document not found.');
            $this->redirect('document_controls');
        }
        $this->requireSiteAccess(
            isset($doc['site_id']) && $doc['site_id'] !== null && $doc['site_id'] !== '' ? (int)$doc['site_id'] : null,
            'document_controls'
        );

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('document_controls', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            $extra = [];
            if (!empty($_POST['superseded_by_id'])) {
                $extra['superseded_by_id'] = (int)$_POST['superseded_by_id'];
            }
            if (!empty($_POST['effective_date'])) {
                $extra['effective_date'] = trim((string)$_POST['effective_date']);
            }
            $gated = ['approved', 'effective'];
            if (in_array($to, $gated, true)) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'document_control',
                    'record_id' => $id,
                    'approval_context' => 'Document advance ' . $doc['document_number'] . ' → ' . $to,
                    'meaning' => 'I approve or make effective this controlled document under e-signature.',
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('document_control_view', ['id' => $id]);
                }
            }
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'), $extra);
            if ($result['ok']) {
                AuditService::updated(
                    'Document Controls',
                    "Advanced Doc {$doc['document_number']} {$result['from']} → {$result['to']}" . (in_array($to, $gated, true) ? ' (e-signed)' : ''),
                    $id,
                    'document_control',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('document_control_view', ['id' => $id]);
        }

        $this->render('document_controls/view', [
            'pageTitle' => $doc['document_number'],
            'breadcrumb' => [['label' => 'Document Control', 'url' => \App\Core\Url::to('document_controls')], ['label' => $doc['document_number']]],
            'id' => $id,
            'doc' => $doc,
            'nextStatuses' => $model->allowedNextStatuses((string)$doc['status'], $doc),
            'allDocs' => $model->allDocsForSupersede($id),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    private function handleUpload(array &$errors): ?string
    {
        $upload = UploadHelper::store('doc_file', 'documents', [
            'prefix' => 'DOC',
            'max_bytes' => 20 * 1024 * 1024,
            'allowed_extensions' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'png'],
        ]);
        if ($upload['error']) {
            $errors['doc_file'] = $upload['error'];
            return null;
        }
        return $upload['path'];
    }
}
