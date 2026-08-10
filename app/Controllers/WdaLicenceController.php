<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\WdaLicence;
use App\Services\AuditService;
use App\Services\SoftLifecycle;

class WdaLicenceController extends Controller
{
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
        $this->requireAccess('company_sites', 'view');
        $m = new WdaLicence();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->find($id);
        if (!$row) {
            Session::flash('flash_error', 'WDA licence not found.');
            $this->redirect('company_sites');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->requireAccess('company_sites', 'edit');
            $this->verifyCsrf();
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            if (in_array($to, ['suspended', 'expired'], true)) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'wda_licence',
                    'record_id' => $id,
                    'approval_context' => 'WDA ' . $row['licence_number'] . ' → ' . $to,
                    'meaning' => 'I confirm this WDA licence status change under e-signature.',
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('wda_licence_view', ['id' => $id]);
                }
            }
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                $esigned = in_array($to, ['suspended', 'expired'], true);
                AuditService::updated(
                    'WDA Licences',
                    "Advanced WDA {$row['licence_number']} {$result['from']} → {$result['to']}" . ($esigned ? ' (e-signed)' : ''),
                    $id,
                    'wda_licence',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('wda_licence_view', ['id' => $id]);
        }

        $this->render('wda_licences/view', [
            'pageTitle' => $row['licence_number'],
            'row' => $row,
            'conditions' => $m->conditions($id),
            'siteIds' => $m->siteIds($id),
            'sites' => $m->sites(),
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$row['status'], $row),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('company_sites', $id ? 'edit' : 'create');
        $m = new WdaLicence();
        $errors = [];
        $defaults = [
            'company_id' => '',
            'licence_number' => '',
            'licence_holder' => '',
            'issuing_authority' => 'MHRA',
            'named_rp' => '',
            'issue_date' => '',
            'review_date' => '',
            'expiry_date' => '',
            'licence_document' => '',
            'scope' => '',
            'conditions_notes' => '',
            'status' => 'active',
        ];
        $d = $id ? ($m->find($id) ?: []) : $defaults;
        if (!$d) {
            Session::flash('flash_error', 'WDA licence not found.');
            $this->redirect('company_sites');
        }
        $d = array_merge($defaults, $d);
        $old = $id ? $d : null;
        if (in_array((string)($d['status'] ?? ''), ['void', 'expired'], true) && $id) {
            Session::flash('flash_error', "Cannot edit a {$d['status']} WDA licence.");
            $this->redirect('wda_licence_view', ['id' => $id]);
        }

        $conditions = $id ? $m->conditions($id) : [];
        if (!$id) {
            foreach (WdaLicence::CONDITION_CATALOGUE as $code => $label) {
                $conditions[] = [
                    'condition_code' => $code,
                    'condition_label' => $label,
                    'applies' => 0,
                    'notes' => '',
                ];
            }
        }
        $siteIds = $id ? $m->siteIds($id) : [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('company_sites', 'delete');
            $vid = (int)$_POST['void_id'];
            $reason = trim((string)($_POST['void_reason'] ?? ''));
            $row = $m->find($vid);
            if ($row) {
                $res = SoftLifecycle::void('wda_licences', $vid, $reason, 'WDA Licences', 'wda_licence', $row['licence_number']);
                Session::flash($res['ok'] ? 'flash_success' : 'flash_error', $res['ok'] ? 'Licence voided.' : $res['message']);
            }
            $this->redirect('company_sites');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled for GDP records. Use Void with a mandatory reason.');
            $this->redirect('company_sites');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['void_id']) && !isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            foreach (array_keys($defaults) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if ($d['licence_number'] === '') {
                $errors['licence_number'] = 'Licence number required.';
            }
            if ($d['licence_holder'] === '') {
                $errors['licence_holder'] = 'Licence holder required.';
            }

            if ($id) {
                $newStatus = (string)($d['status'] ?? $old['status']);
                if (!$m->isAllowedStatusChange((string)$old['status'], $newStatus, $old)) {
                    $errors['status'] = 'Illegal status jump. Use Advance status on the view (one step at a time).';
                    $d['status'] = $old['status'];
                    $newStatus = (string)$old['status'];
                }
                $needsEsign = in_array($newStatus, ['suspended', 'expired'], true)
                    && (string)$old['status'] !== $newStatus;
                if ($needsEsign && empty($errors)) {
                    $auth = \App\Services\EsignService::authenticate([
                        'signature_id' => $_POST['signature_id'] ?? '',
                        'signature_phrase' => $_POST['signature_phrase'] ?? '',
                        'esign_password' => $_POST['esign_password'] ?? '',
                        'record_type' => 'wda_licence',
                        'record_id' => $id,
                        'approval_context' => 'WDA ' . ($old['licence_number'] ?? $id) . ' → ' . $newStatus,
                        'meaning' => 'I confirm this WDA licence status change under e-signature.',
                    ], true);
                    if (!$auth['ok']) {
                        $errors = array_merge($errors, $auth['errors']);
                    }
                }
            } else {
                if (!isset(WdaLicence::CREATE_STATUSES[$d['status'] ?? ''])) {
                    $errors['status'] = 'New licences must start as Active or Under Variation. Advance status from the view.';
                    $d['status'] = 'active';
                }
            }

            $applies = $_POST['condition_applies'] ?? [];
            $notes = $_POST['condition_notes'] ?? [];
            $siteIds = array_map('intval', $_POST['site_ids'] ?? []);
            if (empty($errors)) {
                if ($id) {
                    $m->update($id, $d, $applies, $siteIds, $notes);
                    $this->logActivity('UPDATE', 'WDA Licences', "Updated WDA {$d['licence_number']}", [
                        'record_id' => $id, 'record_type' => 'wda_licence', 'new_values' => $d, 'retention_flag' => 1,
                    ]);
                } else {
                    $id = $m->create($d, $applies, $siteIds);
                    $m->syncConditions($id, $applies, $notes);
                    $this->logActivity('CREATE', 'WDA Licences', "Created WDA {$d['licence_number']}", [
                        'record_id' => $id, 'record_type' => 'wda_licence', 'new_values' => $d, 'retention_flag' => 1,
                    ]);
                }
                Session::flash('flash_success', 'WDA licence saved.');
                $this->redirect('wda_licence_view', ['id' => $id]);
            }
            $conditions = [];
            foreach (WdaLicence::CONDITION_CATALOGUE as $code => $label) {
                $conditions[] = [
                    'condition_code' => $code,
                    'condition_label' => $label,
                    'applies' => !empty($applies[$code]) ? 1 : 0,
                    'notes' => $notes[$code] ?? '',
                ];
            }
        }

        $allowedStatuses = $id
            ? array_unique(array_merge([(string)$old['status']], $m->allowedNextStatuses((string)$old['status'], $old)))
            : array_keys(WdaLicence::CREATE_STATUSES);

        $this->render('wda_licences/form', [
            'pageTitle' => $id ? 'Edit WDA Licence' : 'New WDA Licence',
            'd' => $d,
            'errors' => $errors,
            'conditions' => $conditions,
            'siteIds' => $siteIds,
            'companies' => $m->companies(),
            'sites' => $m->sites(),
            'id' => $id,
            'allowedStatuses' => $allowedStatuses,
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }
}
