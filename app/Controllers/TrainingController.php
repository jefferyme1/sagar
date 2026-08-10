<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Helpers\Auth;
use App\Models\Sop;
use App\Models\Training;
use App\Services\AuditService;

class TrainingController extends Controller
{
    public function matrixAction(): void
    {
        $this->requireAccess('training_matrix', 'view');
        $m = new Training();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_record_matrix_id'])) {
            $this->requireAccess('training_records', 'create');
            $this->verifyCsrf();
            $mid = (int)$_POST['create_record_matrix_id'];
            $rid = $m->createRecordFromMatrix($mid, (int)Session::get('user_id'));
            if ($rid) {
                AuditService::created('Training Records', 'Created training record from matrix', $rid, 'training_record', ['matrix_id' => $mid]);
                Session::flash('flash_success', 'Training record created from matrix requirement #' . $mid . '.');
                $this->redirect('training_record_edit', ['id' => $rid]);
            }
            Session::flash('flash_error', 'Could not create record from matrix.');
            $this->redirect('training_matrix');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_rules'])) {
            $this->requireAccess('training_matrix', 'create');
            $this->verifyCsrf();
            $result = $m->expandRulesForUsers((int)Session::get('user_id'));
            AuditService::created(
                'Training Matrix',
                'Applied role×site training rules',
                0,
                'training_matrix',
                $result
            );
            Session::flash(
                'flash_success',
                'Rules applied: ' . (int)$result['created'] . ' matrix row(s) created, ' . (int)$result['skipped'] . ' already present (skipped).'
            );
            $this->redirect('training_matrix');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->requireAccess('training_matrix', 'void');
            $this->verifyCsrf();
            $pre = $m->find('training_matrix', (int)$_POST['void_id']);
            if ($pre) {
                $this->requireSiteAccess(!empty($pre['site_id']) ? (int)$pre['site_id'] : null, 'training_matrix');
            }
            $res = $m->voidRecord('training_matrix', (int)$_POST['void_id'], trim($_POST['void_reason'] ?? ''));
            Session::flash($res['ok'] ? 'flash_success' : 'flash_error', $res['message']);
            $this->redirect('training_matrix');
        }
        $this->render('training/matrix', [
            'pageTitle' => 'Training Matrix',
            'rows' => $m->matrixRows(),
            'kpis' => $m->kpis(),
            'sites' => $m->sites(),
        ]);
    }

    public function signoffsAction(): void
    {
        $this->requireAccess('sop_signoffs', 'view');
        $m = new Training();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->requireAccess('sop_signoffs', 'void');
            $this->verifyCsrf();
            $res = $m->voidRecord('sop_signoffs', (int)$_POST['void_id'], trim($_POST['void_reason'] ?? ''));
            Session::flash($res['ok'] ? 'flash_success' : 'flash_error', $res['message']);
            $this->redirect('sop_signoffs');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->requireAccess('sop_signoffs', 'edit');
            $this->verifyCsrf();
            $id = (int)($_POST['advance_id'] ?? 0);
            $to = trim((string)$_POST['advance_status']);
            // Completing requires the signoff form (signature profile + phrase + password).
            if ($to === 'completed') {
                Session::flash('flash_error', 'Complete SOP signoff via Edit with Signature Profile + e-sign.');
                $this->redirect('sop_signoff_edit', ['id' => $id]);
            }
            $result = $m->advanceSignoffStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'SOP Read & Sign',
                    "Advanced signoff {$result['from']} → {$result['to']}",
                    $id,
                    'sop_signoff',
                    ['status' => $result['from']],
                    ['status' => $result['to']]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('sop_signoffs');
        }
        $this->render('training/signoffs', [
            'pageTitle' => 'SOP Read & Sign',
            'rows' => $m->signoffRows(),
            'kpis' => $m->kpis(),
        ]);
    }

    public function recordsAction(): void
    {
        $this->requireAccess('training_records', 'view');
        $m = new Training();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->requireAccess('training_records', 'void');
            $this->verifyCsrf();
            $pre = $m->find('training_records', (int)$_POST['void_id']);
            if ($pre) {
                $this->requireSiteAccess(!empty($pre['site_id']) ? (int)$pre['site_id'] : null, 'training_records');
            }
            $res = $m->voidRecord('training_records', (int)$_POST['void_id'], trim($_POST['void_reason'] ?? ''));
            Session::flash($res['ok'] ? 'flash_success' : 'flash_error', $res['message']);
            $this->redirect('training_records');
        }
        $this->render('training/records', [
            'pageTitle' => 'Training Records',
            'rows' => $m->recordRows(),
            'kpis' => $m->kpis(),
            'sites' => $m->sites(),
        ]);
    }

    public function matrixAddAction(): void
    {
        $this->matrixForm();
    }

    public function matrixEditAction(): void
    {
        $this->matrixForm((int)($_GET['id'] ?? 0));
    }

    public function signoffAddAction(): void
    {
        $this->signoffForm();
    }

    public function signoffEditAction(): void
    {
        $this->signoffForm((int)($_GET['id'] ?? 0));
    }

    public function recordAddAction(): void
    {
        $this->recordForm();
    }

    public function recordEditAction(): void
    {
        $this->recordForm((int)($_GET['id'] ?? 0));
    }

    public function requirementsAction(): void
    {
        $this->requireAccess('training_matrix', 'view');
        $m = new Training();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->requireAccess('training_matrix', 'void');
            $this->verifyCsrf();
            $res = $m->voidRecord('training_requirements', (int)$_POST['void_id'], trim($_POST['void_reason'] ?? ''));
            Session::flash($res['ok'] ? 'flash_success' : 'flash_error', $res['message']);
            $this->redirect('training_requirements');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->requireAccess('training_matrix', 'edit');
            $this->verifyCsrf();
            $id = (int)($_POST['advance_id'] ?? 0);
            $to = trim((string)$_POST['advance_status']);
            $result = $m->advanceRequirementStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Training Requirements',
                    "Advanced requirement catalog {$result['from']} → {$result['to']}",
                    $id,
                    'training_requirement',
                    ['status' => $result['from']],
                    ['status' => $result['to']]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('training_requirements');
        }
        $this->render('training/requirements', [
            'pageTitle' => 'Training Requirements Catalog',
            'rows' => $m->requirementRows(),
        ]);
    }

    public function requirementAddAction(): void
    {
        $this->requirementForm();
    }

    public function requirementEditAction(): void
    {
        $this->requirementForm((int)($_GET['id'] ?? 0));
    }

    public function rulesAction(): void
    {
        $this->requireAccess('training_matrix', 'view');
        $m = new Training();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->requireAccess('training_matrix', 'void');
            $this->verifyCsrf();
            $res = $m->voidRecord('training_role_site_rules', (int)$_POST['void_id'], trim($_POST['void_reason'] ?? ''));
            Session::flash($res['ok'] ? 'flash_success' : 'flash_error', $res['message']);
            $this->redirect('training_role_rules');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->requireAccess('training_matrix', 'edit');
            $this->verifyCsrf();
            $id = (int)($_POST['advance_id'] ?? 0);
            $to = trim((string)$_POST['advance_status']);
            $result = $m->advanceRuleStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Training Role×Site Rules',
                    "Advanced rule {$result['from']} → {$result['to']}",
                    $id,
                    'training_role_site_rule',
                    ['status' => $result['from']],
                    ['status' => $result['to']]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('training_role_rules');
        }
        $this->render('training/rules', [
            'pageTitle' => 'Role × Site Training Rules',
            'rows' => $m->ruleRows(),
        ]);
    }

    public function ruleAddAction(): void
    {
        $this->ruleForm();
    }

    public function ruleEditAction(): void
    {
        $this->ruleForm((int)($_GET['id'] ?? 0));
    }

    private function requirementForm(int $id = 0): void
    {
        $this->requireAccess('training_matrix', $id ? 'edit' : 'create');
        $m = new Training();
        $errors = [];
        $d = $id
            ? ($m->find('training_requirements', $id) ?: [])
            : [
                'code' => '', 'title' => '', 'requirement_type' => 'training', 'sop_id' => '',
                'default_due_days' => '30', 'refresher_days' => '365', 'status' => 'active', 'notes' => '',
            ];
        if (!$d) {
            Session::flash('flash_error', 'Requirement not found.');
            $this->redirect('training_requirements');
        }
        if (($d['status'] ?? '') === 'void') {
            Session::flash('flash_error', 'Cannot edit a voided training requirement.');
            $this->redirect('training_requirements');
        }
        $old = $id ? $d : null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['code', 'title', 'requirement_type', 'sop_id', 'default_due_days', 'refresher_days', 'status', 'notes'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if ($d['code'] === '') {
                $errors['code'] = 'Code required.';
            }
            if ($d['title'] === '') {
                $errors['title'] = 'Title required.';
            }
            if (($d['requirement_type'] ?? '') === 'sop' && $d['sop_id'] === '') {
                $errors['sop_id'] = 'SOP required for SOP-type catalog items.';
            }
            if ($id) {
                $newStatus = (string)($d['status'] ?? $old['status']);
                if (!$m->isAllowedRequirementStatusChange((string)$old['status'], $newStatus, $old)) {
                    $errors['status'] = 'Illegal status jump. Use Advance on the catalog list.';
                    $d['status'] = $old['status'];
                }
            } else {
                if (!isset(Training::REQUIREMENT_CREATE_STATUSES[$d['status'] ?? ''])) {
                    $errors['status'] = 'New requirements must start as Active or Inactive.';
                    $d['status'] = 'active';
                }
            }
            if (empty($errors)) {
                try {
                    if ($id) {
                        $m->updateRequirement($id, $d);
                        AuditService::updated('Training Requirements', 'Updated training requirement catalog', $id, 'training_requirement', [], $d);
                    } else {
                        $id = $m->createRequirement($d, (int)Session::get('user_id'));
                        AuditService::created('Training Requirements', 'Created training requirement catalog', $id, 'training_requirement', $d);
                    }
                    Session::flash('flash_success', 'Requirement catalog item saved.');
                    $this->redirect('training_requirements');
                } catch (\Throwable $e) {
                    $errors['code'] = 'Could not save (code may already exist).';
                }
            }
        }
        $allowedStatuses = $id
            ? array_unique(array_merge([(string)$old['status']], $m->allowedNextRequirementStatuses((string)$old['status'], $old)))
            : array_keys(Training::REQUIREMENT_CREATE_STATUSES);
        $this->render('training/requirement_form', [
            'pageTitle' => $id ? 'Edit Requirement' : 'New Requirement',
            'd' => $d,
            'errors' => $errors,
            'sops' => $m->sops(),
            'id' => $id,
            'allowedStatuses' => $allowedStatuses,
        ]);
    }

    private function ruleForm(int $id = 0): void
    {
        $this->requireAccess('training_matrix', $id ? 'edit' : 'create');
        $m = new Training();
        $errors = [];
        $d = $id
            ? ($m->find('training_role_site_rules', $id) ?: [])
            : [
                'role_key' => 'staff', 'site_id' => '', 'requirement_id' => '', 'status' => 'active',
            ];
        if (!$d) {
            Session::flash('flash_error', 'Rule not found.');
            $this->redirect('training_role_rules');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['role_key', 'site_id', 'requirement_id', 'status'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if ($d['role_key'] === '' || !isset(Training::ROLE_KEYS[$d['role_key']])) {
                $errors['role_key'] = 'Valid role required.';
            }
            if ($d['requirement_id'] === '') {
                $errors['requirement_id'] = 'Requirement required.';
            }
            if (!empty($d['site_id']) && !Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to the selected site.';
            }
            if (empty($errors)) {
                try {
                    if ($id) {
                        $m->updateRule($id, $d);
                        AuditService::updated('Training Role×Site Rules', 'Updated training rule', $id, 'training_role_site_rule', [], $d);
                    } else {
                        $id = $m->createRule($d, (int)Session::get('user_id'));
                        AuditService::created('Training Role×Site Rules', 'Created training rule', $id, 'training_role_site_rule', $d);
                    }
                    Session::flash('flash_success', 'Role×site rule saved. Use Apply Rules on the Training Matrix to expand into staff requirements.');
                    $this->redirect('training_role_rules');
                } catch (\Throwable $e) {
                    $errors['requirement_id'] = 'Could not save (duplicate role/site/requirement combination?).';
                }
            }
        }
        $this->render('training/rule_form', [
            'pageTitle' => $id ? 'Edit Role×Site Rule' : 'New Role×Site Rule',
            'd' => $d,
            'errors' => $errors,
            'requirements' => $m->requirementOptions(),
            'sites' => $m->sites(),
            'id' => $id,
        ]);
    }

    private function matrixForm(int $id = 0): void
    {
        $this->requireAccess('training_matrix', $id ? 'edit' : 'create');
        $m = new Training();
        $errors = [];
        $d = $id
            ? ($m->find('training_matrix', $id) ?: [])
            : [
                'user_id' => '', 'role_snapshot' => '', 'site' => '', 'site_id' => Auth::primarySiteId() ?? '',
                'requirement_type' => 'sop', 'sop_id' => '',
                'training_title' => '', 'due_date' => date('Y-m-d', strtotime('+30 days')), 'completed_date' => '',
                'refresher_due_date' => '', 'training_provider' => '', 'certificate_file' => '',
                'certificate_expiry' => '', 'status' => 'required',
            ];
        if (!$d) {
            Session::flash('flash_error', 'Requirement not found.');
            $this->redirect('training_matrix');
        }
        if ($id) {
            $this->requireSiteAccess(!empty($d['site_id']) ? (int)$d['site_id'] : null, 'training_matrix');
            if (in_array($d['status'] ?? '', ['void'], true)) {
                Session::flash('flash_error', 'Cannot edit a voided matrix requirement.');
                $this->redirect('training_matrix');
            }
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            if ($to === 'completed') {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'training_matrix',
                    'record_id' => $id,
                    'approval_context' => 'Training matrix advance #' . $id . ' → completed',
                    'meaning' => 'I complete this training matrix requirement. Evidence and (where SOP-type) Read & Sign are adequate.',
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('training_matrix_edit', ['id' => $id]);
                }
            }
            $result = $m->advanceMatrixStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Training Matrix',
                    "Advanced matrix #{$id} {$result['from']} → {$result['to']}" . ($to === 'completed' ? ' (e-signed)' : ''),
                    $id,
                    'training_matrix',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('training_matrix_edit', ['id' => $id]);
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            $oldStatus = (string)($d['status'] ?? 'required');
            foreach (array_keys($d) as $k) {
                if (!in_array($k, ['id', 'created_at', 'updated_at', 'created_by', 'status_changed_at'], true)) {
                    $d[$k] = trim($_POST[$k] ?? '');
                }
            }
            // site snapshot synced via applySiteId — never accept free-text site
            unset($d['site']);
            if (empty($d['user_id'])) {
                $errors['user_id'] = 'Staff required.';
            }
            if (empty($d['training_title'])) {
                $errors['training_title'] = 'Training title required.';
            }
            if (($d['requirement_type'] ?? '') === 'sop' && empty($d['sop_id'])) {
                $errors['sop_id'] = 'SOP required for SOP-type requirements.';
            }
            if ($id) {
                if (!$m->isAllowedMatrixStatusChange($oldStatus, (string)$d['status'], array_merge($d, ['id' => $id]))) {
                    $errors['status'] = 'Illegal status jump. Use Advance status (one step at a time).';
                    $d['status'] = $oldStatus;
                }
            } elseif (!isset(Training::MATRIX_CREATE_STATUSES[$d['status'] ?? ''])) {
                $errors['status'] = 'Invalid create status.';
                $d['status'] = 'required';
            }
            if (($d['status'] ?? '') === 'completed' && ($d['requirement_type'] ?? '') === 'sop' && $id
                && $m->hasPendingSignoffForMatrix($id)) {
                $errors['status'] = 'Cannot mark SOP requirement completed while SOP Read & Sign is still pending. Complete the e-signed signoff first.';
            }
            if (!empty($d['site_id']) && !Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to the selected site.';
            }
            if (empty($errors)) {
                if ($id) {
                    $m->updateMatrix($id, $d);
                    AuditService::updated('Training Matrix', 'Updated training requirement', $id, 'training_matrix', [], $d);
                } else {
                    $id = $m->createMatrix($d, (int)Session::get('user_id'));
                    AuditService::created('Training Matrix', 'Created training requirement', $id, 'training_matrix', $d);
                }
                Session::flash('flash_success', 'Training matrix saved. SOP requirements auto-create a Read & Sign task.');
                $this->redirect('training_matrix');
            }
        }
        $statusOptions = $id
            ? array_intersect_key(
                Training::MATRIX_STATUSES,
                array_flip(array_unique(array_merge([(string)($d['status'] ?? '')], $m->allowedNextMatrixStatuses((string)($d['status'] ?? ''), $d))))
            )
            : Training::MATRIX_CREATE_STATUSES;
        $this->render('training/matrix_form', [
            'pageTitle' => $id ? 'Edit Training Requirement' : 'New Training Requirement',
            'd' => $d,
            'errors' => $errors,
            'users' => $m->users(),
            'sops' => $m->sops(),
            'sites' => $m->sites(),
            'id' => $id,
            'statusOptions' => $statusOptions,
            'nextStatuses' => $id ? $m->allowedNextMatrixStatuses((string)($d['status'] ?? ''), $d) : [],
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    private function signoffForm(int $id = 0): void
    {
        $this->requireAccess('sop_signoffs', $id ? 'edit' : 'create');
        $m = new Training();
        $sigModel = new \App\Models\ElectronicSignature();
        $userModel = new \App\Models\User();
        $errors = [];
        $d = $id
            ? ($m->find('sop_signoffs', $id) ?: [])
            : [
                'user_id' => (string)Session::get('user_id'), 'sop_id' => '', 'matrix_id' => '',
                'due_date' => date('Y-m-d', strtotime('+14 days')),
                'read_date' => '', 'electronic_signature' => '', 'signature_id' => '',
                'quiz_score' => '', 'status' => 'pending',
                'ack_mode' => 'acknowledge', 'acknowledge_confirmed' => '0', 'name_stamp' => '',
            ];
        if (!$d) {
            Session::flash('flash_error', 'Signoff not found.');
            $this->redirect('sop_signoffs');
        }
        if (($d['status'] ?? '') === 'void') {
            Session::flash('flash_error', 'Cannot edit a voided SOP signoff.');
            $this->redirect('sop_signoffs');
        }
        $old = $id ? $d : null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['user_id', 'sop_id', 'matrix_id', 'due_date', 'read_date', 'electronic_signature', 'signature_id', 'quiz_score', 'status', 'name_stamp'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['acknowledge_confirmed'] = !empty($_POST['acknowledge_confirmed']) ? '1' : '0';
            $phrase = trim($_POST['signature_phrase'] ?? '');
            $password = (string)($_POST['esign_password'] ?? '');

            if (empty($d['user_id'])) {
                $errors['user_id'] = 'Staff required.';
            }
            if (empty($d['sop_id'])) {
                $errors['sop_id'] = 'SOP required.';
            }
            $sopRow = !empty($d['sop_id']) ? (new Sop())->find((int)$d['sop_id']) : null;
            $requiresFull = !empty($sopRow['requires_full_esign']);
            $d['ack_mode'] = $requiresFull ? 'full_esign' : 'acknowledge';

            if ($id && $old) {
                $newStatus = (string)($d['status'] ?? $old['status']);
                if (!$m->isAllowedSignoffStatusChange((string)$old['status'], $newStatus, $old)) {
                    $errors['status'] = 'Illegal status jump. Use list Advance for overdue↔pending, or keep pending→completed with acknowledge/e-sign.';
                    $d['status'] = $old['status'];
                }
            }
            if (($d['status'] ?? '') === 'completed') {
                if (empty($d['acknowledge_confirmed'])) {
                    $errors['acknowledge_confirmed'] = 'You must confirm “I have read and understood” this SOP.';
                }
                if (empty($d['name_stamp'])) {
                    $errors['name_stamp'] = 'Name stamp is required.';
                }
                if ($password === '' || !$userModel->verifyPassword((int)Session::get('user_id'), $password)) {
                    $errors['esign_password'] = 'Your account password is required to confirm this acknowledgement.';
                }
                if ($requiresFull) {
                    if (empty($d['signature_id'])) {
                        $errors['signature_id'] = 'This critical SOP requires a Signature Profile + e-sign.';
                    } else {
                        $sig = $sigModel->findSignature((int)$d['signature_id']);
                        if (!$sig || (int)$sig['user_id'] !== (int)$d['user_id']) {
                            $errors['signature_id'] = 'Signature profile must belong to the selected staff member.';
                        } elseif (($sig['status'] ?? '') !== 'active') {
                            $errors['signature_id'] = 'Signature profile is not active.';
                        } elseif ($phrase === '' || !$sigModel->verifyPhrase((int)$d['signature_id'], $phrase)) {
                            $errors['signature_phrase'] = 'Signature phrase is incorrect.';
                        }
                    }
                    if (empty($d['electronic_signature'])) {
                        $d['electronic_signature'] = 'Signed via signature profile #' . (int)$d['signature_id'];
                    }
                } else {
                    if (empty($d['electronic_signature'])) {
                        $d['electronic_signature'] = 'Acknowledged: I have read and understood — ' . $d['name_stamp'];
                    }
                }
                if (empty($d['read_date'])) {
                    $d['read_date'] = date('Y-m-d');
                }
            }
            if (empty($errors)) {
                if ($id) {
                    $m->updateSignoff($id, $d);
                    AuditService::updated('SOP Read & Sign', 'Updated SOP signoff', $id, 'sop_signoff', [], $d);
                } else {
                    $id = $m->createSignoff($d, (int)Session::get('user_id'));
                    AuditService::created('SOP Read & Sign', 'Created SOP signoff', $id, 'sop_signoff', $d);
                }
                Session::flash('flash_success', 'SOP signoff saved (bound to SOP version content hash' . ($requiresFull ? ' + full e-sign' : ' + acknowledge') . ').');
                $this->redirect('sop_signoffs');
            }
        }
        $statusOptions = $id
            ? array_intersect_key(
                Training::SIGNOFF_STATUSES,
                array_flip(array_unique(array_merge(
                    [(string)($d['status'] ?? '')],
                    $m->allowedNextSignoffStatuses((string)($d['status'] ?? ''), $d)
                )))
            )
            : Training::SIGNOFF_CREATE_STATUSES;
        $sigUserId = (int)($d['user_id'] ?? Session::get('user_id'));
        $sopForFlag = !empty($d['sop_id']) ? (new Sop())->find((int)$d['sop_id']) : null;
        $this->render('training/signoff_form', [
            'pageTitle' => $id ? 'Edit SOP Signoff' : 'New SOP Signoff',
            'd' => $d,
            'errors' => $errors,
            'users' => $m->users(),
            'sops' => $m->sops(),
            'matrix' => $m->matrixOptions(),
            'signatures' => $sigUserId ? $sigModel->activeForUser($sigUserId, 'sop_signoff') : [],
            'id' => $id,
            'statusOptions' => $statusOptions,
            'requiresFullEsign' => !empty($sopForFlag['requires_full_esign']),
        ]);
    }

    private function recordForm(int $id = 0): void
    {
        $this->requireAccess('training_records', $id ? 'edit' : 'create');
        $m = new Training();
        $errors = [];
        $prefillMatrix = (int)($_GET['matrix_id'] ?? 0);
        $d = $id
            ? ($m->find('training_records', $id) ?: [])
            : [
                'user_id' => '', 'matrix_id' => $prefillMatrix ?: '', 'site_id' => Auth::primarySiteId() ?? '',
                'training_title' => '',
                'training_date' => date('Y-m-d'), 'trainer_name' => '', 'training_type' => 'internal',
                'certificate_file' => '', 'signature' => '', 'next_review_date' => date('Y-m-d', strtotime('+1 year')),
                'status' => 'completed',
            ];
        if (!$d) {
            Session::flash('flash_error', 'Record not found.');
            $this->redirect('training_records');
        }
        if ($id) {
            $this->requireSiteAccess(!empty($d['site_id']) ? (int)$d['site_id'] : null, 'training_records');
            if (in_array($d['status'] ?? '', ['void'], true)) {
                Session::flash('flash_error', 'Cannot edit a voided training record.');
                $this->redirect('training_records');
            }
        }
        if (!$id && $prefillMatrix) {
            $mx = $m->find('training_matrix', $prefillMatrix);
            if ($mx) {
                $d['user_id'] = $mx['user_id'];
                $d['training_title'] = $mx['training_title'];
                $d['matrix_id'] = $prefillMatrix;
                $d['site_id'] = $mx['site_id'] ?? ($d['site_id'] ?? '');
            }
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            if ($to === 'completed') {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'training_record',
                    'record_id' => $id,
                    'approval_context' => 'Training record advance #' . $id . ' → completed',
                    'meaning' => 'I complete this training record. Training evidence for the declared scope is accurate.',
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('training_record_edit', ['id' => $id]);
                }
            }
            $result = $m->advanceRecordStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Training Records',
                    "Advanced record #{$id} {$result['from']} → {$result['to']}" . ($to === 'completed' ? ' (e-signed)' : ''),
                    $id,
                    'training_record',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('training_record_edit', ['id' => $id]);
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            $oldStatus = (string)($d['status'] ?? 'pending');
            foreach (['user_id', 'matrix_id', 'site_id', 'training_title', 'training_date', 'trainer_name', 'training_type', 'certificate_file', 'signature', 'next_review_date', 'status'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if (empty($d['user_id'])) {
                $errors['user_id'] = 'Staff required.';
            }
            if (empty($d['training_title'])) {
                $errors['training_title'] = 'Title required.';
            }
            if (empty($d['training_date'])) {
                $errors['training_date'] = 'Date required.';
            }
            if ($id) {
                if (!$m->isAllowedRecordStatusChange($oldStatus, (string)$d['status'], $d)) {
                    $errors['status'] = 'Illegal status jump. Use Advance status (one step at a time).';
                    $d['status'] = $oldStatus;
                }
            } elseif (!isset(Training::RECORD_CREATE_STATUSES[$d['status'] ?? ''])) {
                $errors['status'] = 'Invalid create status.';
                $d['status'] = 'completed';
            }
            if (!empty($d['site_id']) && !Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to the selected site.';
            }
            if (empty($errors)) {
                if ($id) {
                    $m->updateRecord($id, $d);
                    AuditService::updated('Training Records', 'Updated training record', $id, 'training_record', [], $d);
                } else {
                    $id = $m->createRecord($d, (int)Session::get('user_id'));
                    AuditService::created('Training Records', 'Created training record', $id, 'training_record', $d);
                }
                Session::flash('flash_success', 'Training record saved' . (!empty($d['matrix_id']) ? ' and linked matrix updated.' : '.'));
                $this->redirect('training_records');
            }
        }
        $statusOptions = $id
            ? array_intersect_key(
                Training::RECORD_STATUSES,
                array_flip(array_unique(array_merge([(string)($d['status'] ?? '')], $m->allowedNextRecordStatuses((string)($d['status'] ?? ''), $d))))
            )
            : Training::RECORD_CREATE_STATUSES;
        $this->render('training/record_form', [
            'pageTitle' => $id ? 'Edit Training Record' : 'New Training Record',
            'd' => $d,
            'errors' => $errors,
            'users' => $m->users(),
            'matrix' => $m->matrixOptions(),
            'sites' => $m->sites(),
            'id' => $id,
            'statusOptions' => $statusOptions,
            'nextStatuses' => $id ? $m->allowedNextRecordStatuses((string)($d['status'] ?? ''), $d) : [],
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }
}
