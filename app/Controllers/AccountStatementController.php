<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AccountStatement;
use App\Services\AuditService;

class AccountStatementController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('account_statements', 'view');
        $m = new AccountStatement();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('account_statements', 'account_statements', 'Account Statements', 'account_statement', 'statement_number', 'account_statements');
        }
        $this->render('account_statements/index', [
            'pageTitle' => 'Account Statements',
            'rows' => $m->rows(),
            'kpis' => $m->kpis(),
        ]);
    }

    public function addAction(): void
    {
        $this->requireAccess('account_statements', 'create');
        $m = new AccountStatement();
        $errors = [];
        $d = [
            'party_type' => 'customer',
            'party_id' => '',
            'period_start' => date('Y-m-01'),
            'period_end' => date('Y-m-d'),
            'statement_date' => date('Y-m-d'),
            'opening_balance' => '0',
            'status' => 'generated',
            'notes' => '',
        ];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach ($d as $k => $v) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if (!$d['party_id']) {
                $errors['party_id'] = 'Party required.';
            }
            if (!isset(AccountStatement::PARTY[$d['party_type'] ?? ''])) {
                $errors['party_type'] = 'Party type must be customer or supplier.';
                $d['party_type'] = 'customer';
            }
            if (empty($errors['party_id']) && empty($errors['party_type'])) {
                try {
                    $m->assertParty((string)$d['party_type'], (int)$d['party_id']);
                } catch (\InvalidArgumentException $e) {
                    $errors['party_id'] = $e->getMessage();
                }
            }
            if (($d['period_start'] ?? '') === '' || ($d['period_end'] ?? '') === '') {
                $errors['period_start'] = 'Period start and end are required.';
            } elseif (($d['period_start'] ?? '') > ($d['period_end'] ?? '')) {
                $errors['period_end'] = 'Period end must be on or after period start.';
            }
            $newStatus = (string)($d['status'] ?? 'generated');
            if (!isset(AccountStatement::CREATE_STATUSES[$newStatus])) {
                $errors['status'] = 'Invalid create status.';
                $d['status'] = 'generated';
            }
            if (empty($errors)) {
                try {
                    $id = $m->create($d, (int)Session::get('user_id'));
                    Session::flash('flash_success', 'Open-item statement generated (paid/void/draft excluded).');
                    $this->redirect('account_statement_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'Statement failed: ' . $e->getMessage();
                }
            }
        }
        $suggestedOpening = null;
        if ((int)($d['party_id'] ?? 0) > 0 && isset(AccountStatement::PARTY[$d['party_type'] ?? ''])) {
            $suggestedOpening = $m->priorClosingBalance((string)$d['party_type'], (int)$d['party_id']);
        }
        $this->render('account_statements/form', [
            'pageTitle' => 'New Account Statement',
            'd' => $d,
            'errors' => $errors,
            'customers' => $m->customers(),
            'suppliers' => $m->suppliers(),
            'allowedStatuses' => array_keys(AccountStatement::CREATE_STATUSES),
            'suggestedOpening' => $suggestedOpening,
        ]);
    }

    public function viewAction(): void
    {
        $this->requireAccess('account_statements', 'view');
        $m = new AccountStatement();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->find($id);
        if (!$row) {
            Session::flash('flash_error', 'Statement not found.');
            $this->redirect('account_statements');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('account_statements', 'delete');
            $result = $m->voidRecord($id, trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Statement voided. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('account_statement_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('account_statements', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Account Statements',
                    "Advanced {$row['statement_number']} {$result['from']} → {$result['to']}",
                    $id,
                    'account_statement',
                    ['status' => $result['from']],
                    ['status' => $result['to']]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('account_statement_view', ['id' => $id]);
        }

        $row = $m->find($id);
        $this->render('account_statements/view', [
            'pageTitle' => $row['statement_number'],
            'row' => $row,
            'lines' => $m->lines($id),
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$row['status'], $row),
        ]);
    }
}
