<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Helpers\UploadHelper;
use App\Models\EvidenceAttachment;
use App\Services\AuditService;
use App\Services\EvidenceService;

class EvidenceAttachmentController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('evidence_attachments', 'view');
        $m = new EvidenceAttachment();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('evidence_attachments', 'delete');
            $result = EvidenceService::void((int)$_POST['void_id'], trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Evidence voided. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('evidence_attachments');
        }

        $q = trim($_GET['q'] ?? '');
        $recordType = trim($_GET['record_type'] ?? '');
        $category = trim($_GET['category'] ?? '');
        $this->render('evidence_attachments/index', [
            'pageTitle' => 'Evidence Attachments',
            'rows' => $m->rows(['q' => $q, 'record_type' => $recordType, 'category' => $category]),
            'kpis' => $m->kpis(),
            'q' => $q,
            'recordType' => $recordType,
            'category' => $category,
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
        $this->requireAccess('evidence_attachments', 'view');
        $m = new EvidenceAttachment();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->find($id);
        if (!$row) {
            Session::flash('flash_error', 'Attachment not found.');
            $this->redirect('evidence_attachments');
        }
        $this->requireEvidenceSiteAccess($row);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->requireAccess('evidence_attachments', 'edit');
            $this->verifyCsrf();
            $to = trim((string)$_POST['advance_status']);
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Evidence Attachments',
                    "Advanced evidence {$row['attachment_number']} {$result['from']} → {$result['to']}",
                    $id,
                    'evidence_attachment',
                    ['status' => $result['from']],
                    ['status' => $result['to']]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('evidence_attachment_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('evidence_attachments', 'delete');
            $result = EvidenceService::void($id, trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Evidence voided. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('evidence_attachment_view', ['id' => $id]);
        }

        $this->render('evidence_attachments/view', [
            'pageTitle' => $row['attachment_number'],
            'row' => $row,
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$row['status'], $row),
        ]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('evidence_attachments', $id ? 'edit' : 'create');
        $m = new EvidenceAttachment();
        $errors = [];
        $defaults = [
            'title' => '',
            'record_type' => $_GET['record_type'] ?? 'other',
            'record_id' => $_GET['record_id'] ?? '',
            'category' => 'evidence',
            'file_path' => '',
            'original_filename' => '',
            'file_size' => '0',
            'file_extension' => '',
            'notes' => '',
            'status' => 'active',
        ];
        $d = $id ? ($m->find($id) ?: []) : $defaults;
        if (!$d) {
            Session::flash('flash_error', 'Attachment not found.');
            $this->redirect('evidence_attachments');
        }
        $this->requireEvidenceSiteAccess($d);
        $d = array_merge($defaults, $d);
        $old = $id ? $d : null;
        if ($id && ($d['status'] ?? '') === 'void') {
            Session::flash('flash_error', 'Cannot edit a voided evidence attachment.');
            $this->redirect('evidence_attachment_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['title', 'record_type', 'record_id', 'category', 'notes', 'status'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if (!$d['title']) {
                $errors['title'] = 'Title required.';
            }
            if ($id) {
                $newStatus = (string)($d['status'] ?? $old['status']);
                if (!$m->isAllowedStatusChange((string)$old['status'], $newStatus, $old)) {
                    $errors['status'] = 'Illegal status jump. Use Advance status on the view.';
                    $d['status'] = $old['status'];
                }
            } else {
                if (!isset(EvidenceAttachment::CREATE_STATUSES[$d['status'] ?? ''])) {
                    $errors['status'] = 'New evidence must start as Active.';
                    $d['status'] = 'active';
                }
            }
            if (!$id) {
                $upload = UploadHelper::store('attachment_file', 'evidence_attachments', ['prefix' => 'ATT', 'required' => true]);
                if ($upload['error']) {
                    $errors['attachment_file'] = $upload['error'];
                } else {
                    $d['file_path'] = $upload['path'];
                    $d['original_filename'] = $upload['original_name'];
                    $d['file_size'] = $upload['size'];
                    $d['file_extension'] = $upload['extension'];
                }
            }
            if (empty($errors)) {
                if ($id) {
                    $m->update($id, $d);
                } else {
                    $id = $m->create($d, (int)Session::get('user_id'));
                }
                Session::flash('flash_success', 'Evidence attachment saved.');
                $this->redirect('evidence_attachment_view', ['id' => $id]);
            }
        }

        $allowedStatuses = $id
            ? array_unique(array_merge([(string)$old['status']], $m->allowedNextStatuses((string)$old['status'], $old)))
            : array_keys(EvidenceAttachment::CREATE_STATUSES);

        $this->render('evidence_attachments/form', [
            'pageTitle' => $id ? 'Edit Evidence Attachment' : 'New Evidence Attachment',
            'd' => $d,
            'errors' => $errors,
            'id' => $id,
            'allowedStatuses' => $allowedStatuses,
        ]);
    }

    /**
     * Resolve site scope from linked parent record when evidence has no site_id column.
     */
    private function resolveParentSiteId(array $row): ?int
    {
        $recordType = (string)($row['record_type'] ?? '');
        $recordId = (int)($row['record_id'] ?? 0);
        if ($recordId <= 0) {
            return null;
        }
        $map = [
            'batch' => ['stock_batches', 'site_id'],
            'dispatch' => ['dispatches', 'site_id'],
            'recall' => ['recalls', 'site_id'],
            'deviation' => ['deviations', 'site_id'],
            'capa' => ['capas', 'site_id'],
            'complaint' => ['complaints', 'site_id'],
            'audit' => ['audits', 'site_id'],
            'training' => ['training_records', 'site_id'],
            'premises' => ['premises_equipment', 'site_id'],
        ];
        if (!isset($map[$recordType])) {
            return null;
        }
        [$table, $col] = $map[$recordType];
        try {
            $db = \App\Core\Database::connection();
            $s = $db->prepare("SELECT {$col} FROM {$table} WHERE id=? LIMIT 1");
            $s->execute([$recordId]);
            $v = $s->fetchColumn();
            return ($v !== false && $v !== null && $v !== '') ? (int)$v : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Site gate via parent record; skipped when parent has no site (supplier/customer/product/other). */
    private function requireEvidenceSiteAccess(array $row): void
    {
        $siteId = $this->resolveParentSiteId($row);
        if ($siteId === null) {
            // evidence_attachments has no site_id; supplier/customer/product/other parents are not site-scoped
            return;
        }
        $this->requireSiteAccess($siteId, 'evidence_attachments');
    }
}
