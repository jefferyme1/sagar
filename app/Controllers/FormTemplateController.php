<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Helpers\UploadHelper;
use App\Models\FormTemplate;
use App\Services\AuditService;

class FormTemplateController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('forms_templates', 'view');
        $db = Database::connection();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('forms_templates', 'void');
            $result = (new FormTemplate())->void((int)$_POST['void_id'], trim((string)($_POST['void_reason'] ?? '')));
            Session::flash($result['ok'] ? 'flash_success' : 'flash_error', $result['ok'] ? 'Form/template voided (record retained).' : $result['message']);
            $this->redirect('forms_templates');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled for GDP records. Use Void with a mandatory reason.');
            $this->redirect('forms_templates');
        }

        $model = new FormTemplate();
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('forms_templates', 'export');
            $rows = $model->exportRows([
                'q' => trim($_GET['q'] ?? ''),
                'category' => trim($_GET['category'] ?? ''),
                'module' => trim($_GET['module'] ?? ''),
                'status' => trim($_GET['status'] ?? ''),
            ]);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="forms_templates_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['ID', 'Form Number', 'Name', 'Category', 'Version', 'Applicable Module', 'Status', 'Review Date', 'Linked Document']);
            foreach ($rows as $r) {
                fputcsv($fh, [$r['id'], $r['form_number'], $r['form_name'], $r['category'], $r['version'], $r['applicable_module'], $r['status'], $r['review_date'] ?? '', $r['linked_document_number'] ?? '']);
            }
            fclose($fh);
            exit;
        }

        $q = trim($_GET['q'] ?? '');
        $category = trim($_GET['category'] ?? '');
        $module = trim($_GET['module'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;
        $result = $model->paginate(['q' => $q, 'category' => $category, 'module' => $module, 'status' => $status], $page, $perPage);
        $pag = paginate($result['total'], $perPage, $page, '');

        $this->render('forms_templates/index', [
            'pageTitle' => 'Forms & Templates',
            'breadcrumb' => [['label' => 'Forms & Templates']],
            'forms' => $result['rows'],
            'total' => $result['total'],
            'pag' => $pag,
            'q' => $q,
            'category' => $category,
            'module' => $module,
            'status' => $status,
            'page' => $page,
            'perPage' => $perPage,
            'kpis' => $model->kpis(),
        ]);
    }

    public function addAction(): void
    {
        $this->requireAccess('forms_templates', 'create');
        $errors = [];
        $model = new FormTemplate();
        $documents = $model->linkedDocuments();
        $d = [
            'form_name' => '',
            'template_code' => '',
            'category' => 'other',
            'version' => '1.0',
            'applicable_module' => 'other',
            'file_path' => '',
            'linked_document_id' => (int)($_GET['document_id'] ?? 0),
            'review_date' => date('Y-m-d', strtotime('+1 year')),
            'status' => 'draft',
            'notes' => '',
            'template_fields_json' => '',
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
            $this->validate($d, $errors);
            if (!empty($d['site_id']) && !\App\Helpers\Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to that site.';
            }
            if (!isset(FormTemplate::CREATE_STATUSES[$d['status'] ?? ''])) {
                $errors['status'] = 'New forms must start as Draft or Under Review. Advance status from the view.';
                $d['status'] = 'draft';
            }
            if (empty($errors)) {
                try {
                    $id = $model->create($d, (int)Session::get('user_id'));
                    $num = Database::connection()->query("SELECT form_number FROM forms_templates WHERE id={$id}")->fetchColumn();
                    $this->logActivity('CREATE', 'Forms & Templates', "Created Form/Template {$num} (ID {$id}): {$d['form_name']}", [
                        'record_id' => $id, 'record_type' => 'form_template', 'new_values' => $d, 'retention_flag' => 1,
                    ]);
                    Session::flash('flash_success', "Form/template {$num} created.");
                    $this->redirect('form_template_view', ['id' => $id]);
                } catch (\InvalidArgumentException $e) {
                    $errors['template_fields_json'] = $e->getMessage();
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }

        $this->render('forms_templates/add', [
            'pageTitle' => 'New Form / Template',
            'breadcrumb' => [['label' => 'Forms & Templates', 'url' => \App\Core\Url::to('forms_templates')], ['label' => 'New Form / Template']],
            'errors' => $errors,
            'd' => $d,
            'documents' => $documents,
            'sites' => $model->siteProfiles(),
            'allowedStatuses' => array_keys(FormTemplate::CREATE_STATUSES),
        ]);
    }

    public function editAction(): void
    {
        $this->requireAccess('forms_templates', 'edit');
        $id = (int)($_GET['id'] ?? 0);
        $model = new FormTemplate();
        $form = $model->find($id);
        if (!$form) {
            Session::flash('flash_error', 'Form/template not found.');
            $this->redirect('forms_templates');
        }
        if (in_array($form['status'], ['superseded', 'void'], true)) {
            Session::flash('flash_error', "Cannot edit form/template in status {$form['status']}.");
            $this->redirect('form_template_view', ['id' => $id]);
        }
        $documents = $model->linkedDocuments();
        $errors = [];
        $d = $form;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['form_name', 'template_code', 'category', 'version', 'applicable_module', 'linked_document_id', 'review_date', 'status', 'notes', 'template_fields_json', 'site_id'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $uploaded = $this->handleUpload($errors);
            if ($uploaded) {
                if (!empty($form['file_path'])) {
                    $oldFull = dirname(__DIR__, 2) . '/' . $form['file_path'];
                    if (is_file($oldFull)) {
                    // Retain superseded file bytes (Commercial Pilot P1.6 — no unlink).
                    }
                }
                $d['file_path'] = $uploaded;
            } else {
                $d['file_path'] = $form['file_path'];
            }
            $this->validate($d, $errors);
            if (!empty($d['site_id']) && !\App\Helpers\Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to that site.';
            }

            $newStatus = (string)($d['status'] ?? $form['status']);
            if (!$model->isAllowedStatusChange((string)$form['status'], $newStatus, $form)) {
                $errors['status'] = 'Illegal status jump. Use Advance status on the view (one step at a time).';
                $d['status'] = $form['status'];
                $newStatus = (string)$form['status'];
            }

            $needsEsign = in_array($newStatus, ['approved', 'effective'], true)
                && !in_array((string)$form['status'], ['approved', 'effective'], true);
            if ($needsEsign && empty($errors)) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'form_template',
                    'record_id' => $id,
                    'approval_context' => 'Form approve/effective ' . $form['form_number'],
                    'meaning' => 'I approve or make effective this form/template under e-signature.',
                ], true);
                if (!$auth['ok']) {
                    $errors = array_merge($errors, $auth['errors']);
                }
            }

            if (empty($errors)) {
                try {
                    $model->update($id, $d);
                    $this->logActivity('UPDATE', 'Forms & Templates', "Updated Form/Template {$form['form_number']} (ID {$id})" . ($needsEsign ? ' (e-signed)' : ''), [
                        'record_id' => $id, 'record_type' => 'form_template', 'old_values' => $form, 'new_values' => $d, 'retention_flag' => 1,
                    ]);
                    Session::flash('flash_success', "Form/template {$form['form_number']} updated.");
                    $this->redirect('form_template_view', ['id' => $id]);
                } catch (\InvalidArgumentException $e) {
                    $errors['template_fields_json'] = $e->getMessage();
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }

        $this->render('forms_templates/edit', [
            'pageTitle' => 'Edit ' . $form['form_number'],
            'breadcrumb' => [['label' => 'Forms & Templates', 'url' => \App\Core\Url::to('forms_templates')], ['label' => $form['form_number'], 'url' => \App\Core\Url::to('form_template_view', ['id' => $id])], ['label' => 'Edit']],
            'id' => $id,
            'form' => $form,
            'errors' => $errors,
            'd' => $d,
            'documents' => $documents,
            'sites' => $model->siteProfiles(),
            'allowedStatuses' => array_unique(array_merge([(string)$form['status']], $model->allowedNextStatuses((string)$form['status'], $form))),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    public function viewAction(): void
    {
        $this->requireAccess('forms_templates', 'view');
        $id = (int)($_GET['id'] ?? 0);
        $model = new FormTemplate();
        $form = $model->findForView($id);
        if (!$form) {
            Session::flash('flash_error', 'Form/template not found.');
            $this->redirect('forms_templates');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('forms_templates', 'void');
            $result = $model->void((int)$_POST['void_id'], trim((string)($_POST['void_reason'] ?? '')));
            Session::flash($result['ok'] ? 'flash_success' : 'flash_error', $result['ok'] ? 'Form/template voided (record retained).' : $result['message']);
            $this->redirect($result['ok'] ? 'forms_templates' : 'form_template_view', $result['ok'] ? [] : ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['issue_blank'])) {
            $this->verifyCsrf();
            $this->requireAccess('forms_templates', 'view');
            $notes = trim((string)($_POST['issue_notes'] ?? ''));
            $result = $model->issueBlankCopy($id, (int)Session::get('user_id'), $notes);
            if (!$result['ok']) {
                Session::flash('flash_error', $result['message']);
                $this->redirect('form_template_view', ['id' => $id]);
            }
            AuditService::record('ISSUE', 'Forms & Templates', "Issued blank copy {$result['issued_code']} of {$form['form_number']}", [
                'record_id' => $id,
                'record_type' => 'form_template',
                'new_values' => [
                    'issued_code' => $result['issued_code'],
                    'filename' => $result['filename'],
                    'issue_id' => $result['issue_id'] ?? null,
                ],
                'retention_flag' => 1,
            ]);

            $filePath = $result['file_path'] ?? null;
            if ($filePath) {
                $root = dirname(__DIR__, 2);
                $full = realpath($root . '/' . $filePath);
                if ($full && is_file($full)) {
                    $mime = mime_content_type($full) ?: 'application/octet-stream';
                    header('Content-Type: ' . $mime);
                    header('Content-Disposition: attachment; filename="' . str_replace('"', '', (string)$result['filename']) . '"');
                    header('Content-Length: ' . filesize($full));
                    readfile($full);
                    exit;
                }
            }

            // No uploaded blank file — still log the issue and show confirmation
            Session::flash('flash_success', 'Blank copy logged as ' . $result['issued_code'] . ' (no PDF/DOCX file attached to template — upload a controlled blank to enable download).');
            $this->redirect('form_template_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('forms_templates', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            $gated = ['approved', 'effective'];
            if (in_array($to, $gated, true)) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'form_template',
                    'record_id' => $id,
                    'approval_context' => 'Form advance ' . $form['form_number'] . ' → ' . $to,
                    'meaning' => 'I approve or make effective this form/template under e-signature.',
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('form_template_view', ['id' => $id]);
                }
            }
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Forms & Templates',
                    "Advanced Form {$form['form_number']} {$result['from']} → {$result['to']}" . (in_array($to, $gated, true) ? ' (e-signed)' : ''),
                    $id,
                    'form_template',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('form_template_view', ['id' => $id]);
        }

        $this->render('forms_templates/view', [
            'pageTitle' => $form['form_number'],
            'breadcrumb' => [['label' => 'Forms & Templates', 'url' => \App\Core\Url::to('forms_templates')], ['label' => $form['form_number']]],
            'id' => $id,
            'form' => $form,
            'nextStatuses' => $model->allowedNextStatuses((string)$form['status'], $form),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
            'issuedCopies' => $model->issuedCopies($id),
        ]);
    }

    private function validate(array $d, array &$errors): void
    {
        if (empty($d['form_name'])) {
            $errors['form_name'] = 'Form/template name required.';
        }
        if (empty($d['version'])) {
            $errors['version'] = 'Version required.';
        }
        if (!isset(FormTemplate::CATEGORIES[$d['category'] ?? ''])) {
            $errors['category'] = 'Invalid category.';
        }
        if (!isset(FormTemplate::MODULES[$d['applicable_module'] ?? ''])) {
            $errors['applicable_module'] = 'Invalid applicable module.';
        }
        if (!isset(FormTemplate::STATUSES[$d['status'] ?? ''])) {
            $errors['status'] = 'Invalid status.';
        }
    }

    private function handleUpload(array &$errors): ?string
    {
        $upload = UploadHelper::store('template_file', 'forms_templates', [
            'prefix' => 'FRM',
            'max_bytes' => 20 * 1024 * 1024,
            'allowed_extensions' => ['pdf', 'docx'],
        ]);
        if ($upload['error']) {
            $errors['template_file'] = $upload['error'];
            return null;
        }
        return $upload['path'];
    }
}
