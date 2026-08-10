<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AccountReopening;
use App\Services\AuditService;

class AccountReopeningController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('account_reopenings', 'view');
        $m = new AccountReopening();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('account_reopenings', 'account_reopenings', 'Account Reopenings', 'account_reopening', 'reopening_number', 'account_reopenings');
        }
        $this->render('account_reopenings/index', [
            'pageTitle' => 'Account Reopening',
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
        $this->requireAccess('account_reopenings', 'view');
        $m = new AccountReopening();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->findForView($id);
        if (!$row) {
            Session::flash('flash_error', 'Reopening not found.');
            $this->redirect('account_reopenings');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('account_reopenings', 'delete');
            $result = $m->voidRecord($id, trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Reopening voided. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('account_reopening_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('account_reopenings', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            if ($m->requiresEsign($to)) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => trim((string)($_POST['signature_id'] ?? '')),
                    'signature_phrase' => trim((string)($_POST['signature_phrase'] ?? '')),
                    'esign_password' => trim((string)($_POST['esign_password'] ?? '')),
                    'record_type' => 'account_reopening',
                    'record_id' => $id,
                    'approval_context' => ($to === 'approved' ? 'Approve' : 'Close') . ' account reopening ' . ($row['reopening_number'] ?? $id),
                    'meaning' => $to === 'approved'
                        ? 'I confirm RP approval of this account reopening under GDP e-signature.'
                        : 'I confirm closure of this account reopening under GDP e-signature.',
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('account_reopening_view', ['id' => $id]);
                }
            }
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Account Reopenings',
                    "Advanced {$row['reopening_number']} {$result['from']} → {$result['to']}" . (is_array($auth) && ($auth['ok'] ?? false) ? ' (e-signed)' : ''),
                    $id,
                    'account_reopening',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('account_reopening_view', ['id' => $id]);
        }

        $row = $m->findForView($id);
        $this->render('account_reopenings/view', [
            'pageTitle' => $row['reopening_number'],
            'row' => $row,
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$row['status'], $row),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('account_reopenings', $id ? 'edit' : 'create');
        $m = new AccountReopening();
        $errors = [];
        $old = null;
        $d = $id
            ? ($m->find($id) ?: [])
            : [
                'customer_id' => '',
                'request_date' => date('Y-m-d'),
                'inactive_reason' => '',
                'new_licence_check' => '',
                'updated_questionnaire' => '',
                'complaint_issue_review' => '',
                'risk_rating_update' => 'medium',
                'rp_approved_by' => '',
                'rp_approval_date' => '',
                'decision' => 'pending',
                'conditions' => '',
                'evidence_file' => '',
                'status' => 'open',
            ];
        if (!$d) {
            Session::flash('flash_error', 'Reopening not found.');
            $this->redirect('account_reopenings');
        }
        if ($id) {
            $old = $d;
            if (($old['status'] ?? '') === 'void') {
                Session::flash('flash_error', 'Cannot edit a voided reopening.');
                $this->redirect('account_reopening_view', ['id' => $id]);
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                if (!in_array($k, ['id', 'created_at', 'updated_at', 'created_by', 'reopening_number', 'status_changed_at', 'void_reason'], true)) {
                    $d[$k] = trim($_POST[$k] ?? '');
                }
            }
            if (!$d['customer_id']) {
                $errors['customer_id'] = 'Customer required.';
            }
            if (!$d['inactive_reason']) {
                $errors['inactive_reason'] = 'Inactive/suspended reason required.';
            }
            if (!$d['new_licence_check']) {
                $errors['new_licence_check'] = 'New licence check required.';
            }

            $newStatus = (string)($d['status'] ?? 'open');
            if ($id && $old) {
                if (!$m->isAllowedStatusChange((string)$old['status'], $newStatus, $old)) {
                    $errors['status'] = 'Illegal status jump — use Advance on the view.';
                    $d['status'] = $old['status'];
                }
            } elseif (!isset(AccountReopening::CREATE_STATUSES[$newStatus])) {
                $errors['status'] = 'Invalid create status.';
                $d['status'] = 'open';
            }

            if (empty($errors)) {
                if ($id) {
                    $m->update($id, $d);
                    if ($old && $newStatus !== (string)$old['status']) {
                        try {
                            $db = \App\Core\Database::connection();
                            $col = $db->query(
                                "SELECT COUNT(*) FROM information_schema.COLUMNS
                                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='account_reopenings' AND COLUMN_NAME='status_changed_at'"
                            )->fetchColumn();
                            if ((int)$col > 0) {
                                $db->prepare('UPDATE account_reopenings SET status_changed_at=NOW() WHERE id=?')->execute([$id]);
                            }
                        } catch (\Throwable $e) {
                        }
                    }
                } else {
                    $id = $m->create($d, (int)Session::get('user_id'));
                }
                Session::flash('flash_success', 'Account reopening saved.');
                $this->redirect('account_reopening_view', ['id' => $id]);
            }
        }

        $allowedStatuses = $id && $old
            ? array_unique(array_merge([(string)$old['status']], $m->allowedNextStatuses((string)$old['status'], $old)))
            : array_keys(AccountReopening::CREATE_STATUSES);

        $this->render('account_reopenings/form', [
            'pageTitle' => $id ? 'Edit Account Reopening' : 'New Account Reopening',
            'd' => $d,
            'errors' => $errors,
            'customers' => $m->customers(),
            'users' => $m->users(),
            'id' => $id,
            'allowedStatuses' => $allowedStatuses,
        ]);
    }
}
