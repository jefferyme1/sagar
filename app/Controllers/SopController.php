<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Helpers\Auth;
use App\Helpers\UploadHelper;
use App\Models\Sop;
use App\Services\AuditService;

/**
 * SopController - GDP SOP Master
 * Spec: 07-gdp-compliance.md §7.1
 * Central controlled SOP library with version control
 */
class SopController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('sops', 'view');
        $db = Database::connection();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $pre = (new Sop())->find((int)$_POST['void_id']);
            if ($pre) {
                $this->requireSiteAccess(!empty($pre['site_id']) ? (int)$pre['site_id'] : null, 'sops');
            }
            $this->processVoidPost('sops', 'sops', 'SOPs', 'sop', 'sop_number', 'sops');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled for GDP records. Use Void with a mandatory reason.');
            $this->redirect('sops');
        }

        $model = new Sop();

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('sops', 'export');
            $rows = $model->exportRows([
                'q' => trim($_GET['q'] ?? ''),
                'status' => trim($_GET['status'] ?? ''),
                'site_id' => trim($_GET['site_id'] ?? ''),
            ]);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="sops_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['ID', 'SOP Number', 'Title', 'Version', 'Effective Date', 'Review Date', 'Status', 'Site', 'Applicable Site', 'Author']);
            foreach ($rows as $r) {
                fputcsv($fh, [$r['id'], $r['sop_number'], $r['title'], $r['version'], $r['effective_date'] ?? '', $r['review_date'] ?? '', $r['status'], $r['site_name'] ?? '', $r['applicable_site'] ?? '', $r['author'] ?? '']);
            }
            fclose($fh);
            exit;
        }

        $q = trim($_GET['q'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $siteId = trim($_GET['site_id'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;

        $result = $model->paginate([
            'q' => $q,
            'status' => $status,
            'site_id' => $siteId,
        ], $page, $perPage);

        $pag = paginate($result['total'], $perPage, $page, '');
        $kpis = $model->kpis();
        $kpis['review_due'] = $model->reviewDueCount();

        $this->render('sops/index', [
            'pageTitle' => 'SOPs',
            'breadcrumb' => [['label' => 'SOPs']],
            'sops' => $result['rows'],
            'total' => $result['total'],
            'pag' => $pag,
            'q' => $q,
            'status' => $status,
            'site_id' => $siteId,
            'sites' => $model->sites(),
            'page' => $page,
            'perPage' => $perPage,
            'kpis' => $kpis,
        ]);
    }

    public function addAction(): void
    {
        $this->requireAccess('sops', 'create');
        $db = Database::connection();
        $errors = [];

        $model = new Sop();
        $allSops = $model->allSopsForSupersede();
        $users = $db->query("SELECT id, name FROM users ORDER BY name")->fetchAll();

        $d = [
            'sop_number' => 'SOP-' . str_pad((string)(count($allSops)+1), 3, '0', STR_PAD_LEFT),
            'title' => '',
            'version' => '1.0',
            'effective_date' => date('Y-m-d'),
            'review_date' => date('Y-m-d', strtotime('+1 year')),
            'author' => '',
            'approved_by' => '',
            'applicable_site' => 'Both',
            'site_id' => Auth::primarySiteId() ?? '',
            'applicable_roles' => 'warehouse,qa,rp',
            'file_path' => '',
            'superseded_by_id' => '',
            'supersedes_id' => '',
            'change_history' => '',
            'why_change' => '',
            'what_changed' => '',
            'who_affected' => '',
            'change_scope' => '',
            'training_impact' => '',
            'linked_change_control_id' => '',
            'requires_full_esign' => '0',
            'status' => 'draft',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();

            foreach (array_keys($d) as $k) {
                if ($k === 'requires_full_esign') {
                    $d[$k] = !empty($_POST[$k]) ? '1' : '0';
                } else {
                    $d[$k] = trim($_POST[$k] ?? '');
                }
            }

            $uploadedPath = $this->handleSopUpload($errors);
            if ($uploadedPath) {
                $d['file_path'] = $uploadedPath;
            }

            if (empty($d['sop_number'])) $errors['sop_number'] = 'SOP number is required.';
            if (empty($d['title'])) $errors['title'] = 'Title is required.';
            if (empty($d['version'])) $errors['version'] = 'Version is required.';
            if (!isset(Sop::CREATE_STATUSES[$d['status'] ?? ''])) {
                $errors['status'] = 'New SOPs must start as Draft or Under Review. Advance status from the view.';
                $d['status'] = 'draft';
            }
            if (!empty($d['site_id']) && !Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to the selected site.';
            }

            if (empty($errors)) {
                try {
                    $sopId = $model->create($d, (int)Session::get('user_id'));
                    $sopNumber = $db->query("SELECT sop_number FROM sops WHERE id = {$sopId}")->fetchColumn();
                    $this->logActivity('CREATE', 'SOPs', "Created SOP {$sopNumber} v{$d['version']} (ID {$sopId}): {$d['title']}", [
                        'record_id' => $sopId, 'record_type' => 'sop', 'new_values' => $d, 'retention_flag' => 1,
                    ]);
                    Session::flash('flash_success', "SOP {$sopNumber} v{$d['version']} created.");
                    $this->redirect('sop_view', ['id' => $sopId]);
                } catch (\Exception $e) {
                    $errors['db'] = 'Database error: ' . $e->getMessage();
                }
            }
        }

        $this->render('sops/add', [
            'pageTitle' => 'New SOP',
            'breadcrumb' => [['label' => 'SOPs', 'url' => \App\Core\Url::to('sops')], ['label' => 'New SOP']],
            'errors' => $errors,
            'd' => $d,
            'allSops' => $allSops,
            'users' => $users,
            'sites' => $model->sites(),
            'allowedStatuses' => array_keys(Sop::CREATE_STATUSES),
        ]);
    }

    public function editAction(): void
    {
        $this->requireAccess('sops', 'edit');
        $db = Database::connection();
        $id = (int)($_GET['id'] ?? 0);

        $model = new Sop();
        $sop = $model->find($id);
        if (!$sop) {
            Session::flash('flash_error', 'SOP not found.');
            $this->redirect('sops');
        }
        $this->requireSiteAccess(!empty($sop['site_id']) ? (int)$sop['site_id'] : null, 'sops');
        if (in_array($sop['status'], ['superseded','void'], true)) {
            Session::flash('flash_error', "Cannot edit SOP in status {$sop['status']}. Create new version instead.");
            $this->redirect('sop_view', ['id' => $id]);
        }

        $allSops = $model->allSopsForSupersede($id);
        $users = $db->query("SELECT id, name FROM users ORDER BY name")->fetchAll();
        $errors = [];
        $d = $sop;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();

            foreach (['sop_number','title','version','effective_date','review_date','author','approved_by','applicable_site','site_id','applicable_roles','superseded_by_id','supersedes_id','change_history','why_change','what_changed','who_affected','change_scope','training_impact','linked_change_control_id','status'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['requires_full_esign'] = !empty($_POST['requires_full_esign']) ? '1' : '0';
            if (!isset($d['supersedes_id'])) {
                $d['supersedes_id'] = $sop['supersedes_id'] ?? '';
            }

            $uploadedPath = $this->handleSopUpload($errors);
            if ($uploadedPath) {
                if (!empty($sop['file_path'])) {
                    $oldFull = dirname(__DIR__,2) . '/' . $sop['file_path'];
                    // Retain superseded file bytes (Commercial Pilot P1.6 — no unlink).
                }
                $d['file_path'] = $uploadedPath;
            } else {
                $d['file_path'] = $sop['file_path'];
            }

            if (empty($d['sop_number'])) $errors['sop_number'] = 'SOP number required.';
            if (empty($d['title'])) $errors['title'] = 'Title required.';
            if (empty($d['version'])) $errors['version'] = 'Version required.';
            if (!empty($d['site_id']) && !Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to the selected site.';
            }

            $newStatus = (string)($d['status'] ?? $sop['status']);
            if (!$model->isAllowedStatusChange((string)$sop['status'], $newStatus, $sop)) {
                $errors['status'] = 'Illegal status jump. Use Advance status on the SOP view (one step at a time).';
                $d['status'] = $sop['status'];
                $newStatus = (string)$sop['status'];
            }

            $needsEsign = in_array($newStatus, ['approved', 'effective'], true)
                && !in_array((string)$sop['status'], ['approved', 'effective'], true);
            if ($needsEsign && empty($errors)) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'sop',
                    'record_id' => $id,
                    'approval_context' => 'SOP approve/effective ' . $sop['sop_number'] . ' v' . $sop['version'],
                    'meaning' => 'I approve or make effective this SOP under e-signature.',
                ], true);
                if (!$auth['ok']) {
                    $errors = array_merge($errors, $auth['errors']);
                }
            }

            if (empty($errors)) {
                try {
                    $model->update($id, $d);
                    $this->logActivity('UPDATE', 'SOPs', "Updated SOP {$sop['sop_number']} v{$d['version']} (ID {$id})" . ($needsEsign ? ' (e-signed)' : ''), [
                        'record_id' => $id, 'record_type' => 'sop', 'old_values' => $sop, 'new_values' => $d, 'retention_flag' => 1,
                    ]);
                    Session::flash('flash_success', "SOP {$sop['sop_number']} v{$d['version']} updated.");
                    $this->redirect('sop_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }

        $this->render('sops/edit', [
            'pageTitle' => 'Edit ' . $sop['sop_number'] . ' v' . $sop['version'],
            'breadcrumb' => [
                ['label' => 'SOPs', 'url' => \App\Core\Url::to('sops')],
                ['label' => $sop['sop_number'] . ' v' . $sop['version'], 'url' => \App\Core\Url::to('sop_view', ['id' => $id])],
                ['label' => 'Edit'],
            ],
            'id' => $id,
            'sop' => $sop,
            'errors' => $errors,
            'd' => $d,
            'allSops' => $allSops,
            'users' => $users,
            'sites' => $model->sites(),
            'allowedStatuses' => array_unique(array_merge([(string)$sop['status']], $model->allowedNextStatuses((string)$sop['status'], $sop))),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    public function viewAction(): void
    {
        $this->requireAccess('sops', 'view');
        $id = (int)($_GET['id'] ?? 0);

        $model = new Sop();
        $sop = $model->findForView($id);
        if (!$sop) {
            Session::flash('flash_error', 'SOP not found.');
            $this->redirect('sops');
        }
        $this->requireSiteAccess(!empty($sop['site_id']) ? (int)$sop['site_id'] : null, 'sops');

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('sops', 'edit');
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
                    'record_type' => 'sop',
                    'record_id' => $id,
                    'approval_context' => 'SOP advance ' . $sop['sop_number'] . ' v' . $sop['version'] . ' → ' . $to,
                    'meaning' => 'I approve or make effective this SOP under e-signature.',
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('sop_view', ['id' => $id]);
                }
            }
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'), $extra);
            if ($result['ok']) {
                AuditService::updated(
                    'SOPs',
                    "Advanced SOP {$sop['sop_number']} v{$sop['version']} {$result['from']} → {$result['to']}" . (in_array($to, $gated, true) ? ' (e-signed)' : ''),
                    $id,
                    'sop',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('sop_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['issue_new_version'])) {
            $this->requireAccess('sops', 'create');
            $this->verifyCsrf();
            $newVer = trim($_POST['new_version'] ?? '');
            $note = trim($_POST['change_note'] ?? '');
            $res = $model->issueNewVersion($id, $newVer, $note, (int)Session::get('user_id'));
            if ($res['ok']) {
                $this->logActivity('CREATE', 'SOPs', "Issued new SOP version {$newVer} from ID {$id} → {$res['id']}", [
                    'record_id' => $res['id'], 'record_type' => 'sop', 'retention_flag' => 1,
                ]);
                Session::flash('flash_success', $res['message']);
                $this->redirect('sop_view', ['id' => $res['id']]);
            }
            Session::flash('flash_error', $res['message']);
            $this->redirect('sop_view', ['id' => $id]);
        }

        $db = Database::connection();
        $historyStmt = $db->prepare(
            "SELECT id, sop_number, title, version, effective_date, status, content_hash, supersedes_id, superseded_by_id
             FROM sops WHERE sop_number = ? AND id != ? ORDER BY effective_date DESC, version DESC"
        );
        $historyStmt->execute([$sop['sop_number'], $id]);
        $history = $historyStmt->fetchAll();

        $parts = explode('.', (string)$sop['version']);
        if (count($parts) >= 2 && ctype_digit($parts[count($parts) - 1])) {
            $parts[count($parts) - 1] = (string)((int)$parts[count($parts) - 1] + 1);
            $suggestedVersion = implode('.', $parts);
        } else {
            $suggestedVersion = $sop['version'] . '.1';
        }

        $attModel = new \App\Models\SopAttachment();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_sop_attachment'])) {
            $this->verifyCsrf();
            $this->requireAccess('sops', 'edit');
            $up = \App\Helpers\UploadHelper::store('sop_attachment_file', 'sops', [
                'prefix' => 'SOPATT',
                'allowed_extensions' => \App\Helpers\UploadHelper::DOCUMENT_EXTENSIONS,
                'required' => true,
            ]);
            if ($up['error']) {
                Session::flash('flash_error', $up['error']);
            } else {
                $attModel->add($id, trim((string)($_POST['attachment_type'] ?? 'other')), (string)$up['path'], $up['original_name'], (int)Session::get('user_id'), trim((string)($_POST['attachment_notes'] ?? '')));
                Session::flash('flash_success', 'SOP attachment uploaded.');
            }
            $this->redirect('sop_view', ['id' => $id]);
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_sop_attachment_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('sops', 'void');
            $res = $attModel->voidAttachment((int)$_POST['void_sop_attachment_id'], trim((string)($_POST['void_reason'] ?? 'Voided from SOP view')));
            Session::flash($res['ok'] ? 'flash_success' : 'flash_error', $res['message'] ?? 'Done');
            $this->redirect('sop_view', ['id' => $id]);
        }

        $this->render('sops/view', [
            'pageTitle' => $sop['sop_number'] . ' v' . $sop['version'],
            'breadcrumb' => [['label' => 'SOPs', 'url' => \App\Core\Url::to('sops')], ['label' => $sop['sop_number'] . ' v' . $sop['version']]],
            'id' => $id,
            'sop' => $sop,
            'history' => $history,
            'suggestedVersion' => $suggestedVersion,
            'nextStatuses' => $model->allowedNextStatuses((string)$sop['status'], $sop),
            'allSops' => $model->allSopsForSupersede($id),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
            'attachments' => $attModel->forSop($id),
            'attachmentTypes' => \App\Models\SopAttachment::TYPES,
        ]);
    }

    public function importAction(): void
    {
        $this->requireAccess('sops', 'create');
        $model = new Sop();

        if (isset($_GET['template']) && $_GET['template'] === '1') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="sop_historic_import_template.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, [
                'sop_number', 'title', 'version', 'effective_date', 'review_date', 'author',
                'status', 'supersedes_version', 'change_history', 'site_id', 'applicable_site', 'applicable_roles',
            ]);
            fputcsv($fh, [
                'SOP-001', 'Cold Chain Handling', '1.0', '2022-01-15', '2023-01-15', 'QA',
                'superseded', '', 'Initial historic version', '', 'Woodhall', 'warehouse,rp',
            ]);
            fputcsv($fh, [
                'SOP-001', 'Cold Chain Handling', '2.0', '2023-02-01', '2024-02-01', 'QA',
                'superseded', '1.0', 'Supersedes v1.0 — historic', '', 'Woodhall', 'warehouse,rp',
            ]);
            fclose($fh);
            exit;
        }

        $preview = null;
        $errors = [];
        $resultMsg = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            $dryRun = isset($_POST['dry_run']);
            $allowLive = isset($_POST['allow_live_current']);
            $rows = $this->parseSopImportCsv($errors);

            if (empty($errors) && $rows !== null) {
                $result = $model->importHistoric(
                    $rows,
                    (int)Session::get('user_id'),
                    $dryRun,
                    $allowLive
                );
                if (!$result['ok']) {
                    $errors = $result['errors'];
                } elseif ($dryRun) {
                    $preview = $result['preview'] ?? [];
                    Session::flash('flash_success', 'Dry-run OK — ' . count($preview) . ' row(s) validated. Review preview, then import without Dry-run.');
                } else {
                    $this->logActivity('CREATE', 'SOPs', 'Historic SOP CSV import', [
                        'record_type' => 'sop_historic_import',
                        'retention_flag' => 1,
                        'new_values' => [
                            'created' => $result['created'],
                            'skipped' => $result['skipped'],
                            'linked' => $result['linked'],
                            'allow_live_current' => $allowLive,
                        ],
                    ]);
                    Session::flash(
                        'flash_success',
                        "Historic import complete: {$result['created']} created, {$result['skipped']} skipped (already exist), {$result['linked']} chain link(s). No re-sign tasks queued."
                    );
                    $this->redirect('sops');
                }
            }
        }

        $this->render('sops/import', [
            'pageTitle' => 'Historic SOP Import',
            'breadcrumb' => [
                ['label' => 'SOPs', 'url' => \App\Core\Url::to('sops')],
                ['label' => 'Historic Import'],
            ],
            'errors' => $errors,
            'preview' => $preview,
        ]);
    }

    /**
     * @param array<string,string> $errors
     * @return list<array<string,string>>|null
     */
    private function parseSopImportCsv(array &$errors): ?array
    {
        $raw = '';
        if (!empty($_FILES['csv_file']['tmp_name']) && is_uploaded_file($_FILES['csv_file']['tmp_name'])) {
            $name = (string)($_FILES['csv_file']['name'] ?? '');
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if ($ext !== 'csv') {
                $errors['csv_file'] = 'Upload a .csv file.';
                return null;
            }
            $raw = (string)file_get_contents($_FILES['csv_file']['tmp_name']);
        } else {
            $raw = trim((string)($_POST['csv_paste'] ?? ''));
        }
        if ($raw === '') {
            $errors['csv_file'] = 'Upload a CSV file or paste CSV content.';
            return null;
        }
        // Strip UTF-8 BOM
        if (strncmp($raw, "\xEF\xBB\xBF", 3) === 0) {
            $raw = substr($raw, 3);
        }

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $raw);
        rewind($fh);
        $header = fgetcsv($fh);
        if (!$header) {
            $errors['csv_file'] = 'CSV appears empty.';
            fclose($fh);
            return null;
        }
        $header = array_map(static function ($h) {
            return strtolower(trim((string)$h));
        }, $header);
        $required = ['sop_number', 'title', 'version'];
        foreach ($required as $col) {
            if (!in_array($col, $header, true)) {
                $errors['csv_file'] = "Missing required column: {$col}";
                fclose($fh);
                return null;
            }
        }

        $rows = [];
        while (($data = fgetcsv($fh)) !== false) {
            if (count($data) === 1 && trim((string)$data[0]) === '') {
                continue;
            }
            $row = [];
            foreach ($header as $i => $col) {
                $row[$col] = isset($data[$i]) ? trim((string)$data[$i]) : '';
            }
            if (($row['sop_number'] ?? '') === '' && ($row['title'] ?? '') === '') {
                continue;
            }
            $rows[] = $row;
        }
        fclose($fh);

        if (!$rows) {
            $errors['csv_file'] = 'No data rows found.';
            return null;
        }
        return $rows;
    }

    private function handleSopUpload(array &$errors): ?string
    {
        $upload = UploadHelper::store('sop_file', 'sops', [
            'prefix' => 'SOP',
            'max_bytes' => 20 * 1024 * 1024,
            'allowed_extensions' => ['pdf', 'doc', 'docx'],
        ]);
        if ($upload['error']) {
            $errors['sop_file'] = $upload['error'];
            return null;
        }
        return $upload['path'];
    }
}
