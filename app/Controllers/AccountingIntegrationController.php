<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Models\AccountingIntegration;
use App\Services\AuditService;

class AccountingIntegrationController extends Controller
{
    public function indexAction(): void
    {
        $this->requireFeature('experimental_accounting', 'Accounting Integrations');
        $this->requireAccess('accounting_integrations', 'view');
        $m = new AccountingIntegration();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dry_run_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('accounting_integrations', 'edit');
            $syncType = trim($_POST['sync_type'] ?? 'sales_invoices');
            if (!isset(AccountingIntegration::SYNC_TYPES[$syncType])) {
                $syncType = 'sales_invoices';
            }
            $m->createDryRunLog((int)$_POST['dry_run_id'], $syncType, (int)Session::get('user_id'));
            Session::flash('flash_success', 'Dry-run sync log created. No external API call was made.');
            $this->redirect('accounting_integrations');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('accounting_integrations', 'edit');
            $id = (int)($_POST['integration_id'] ?? 0);
            $to = trim((string)$_POST['advance_status']);
            $row = $m->find($id);
            if (!$row) {
                Session::flash('flash_error', 'Integration not found.');
            } else {
                $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
                if ($result['ok']) {
                    AuditService::updated(
                        'Accounting Integrations',
                        "Advanced {$row['display_name']} {$result['from']} → {$result['to']}",
                        $id,
                        'accounting_integration',
                        ['status' => $result['from']],
                        ['status' => $result['to']]
                    );
                    Session::flash('flash_success', $result['message']);
                } else {
                    Session::flash('flash_error', $result['message']);
                }
            }
            $this->redirect('accounting_integrations');
        }

        $this->render('accounting_integrations/index', [
            'pageTitle' => 'Accounting Integrations',
            'settings' => $m->settings(),
            'logs' => $m->logs(),
            'counts' => $m->recordCounts(),
        ]);
    }

    public function editAction(): void
    {
        $this->requireFeature('experimental_accounting', 'Accounting Integrations');
        $this->requireAccess('accounting_integrations', 'edit');
        $m = new AccountingIntegration();
        $id = (int)($_GET['id'] ?? 0);
        $errors = [];
        $old = null;
        $d = $id
            ? ($m->find($id) ?: [])
            : [
                'id' => '',
                'provider' => 'xero',
                'display_name' => 'Xero Sandbox',
                'status' => 'test_mode',
                'client_id' => '',
                'tenant_id' => '',
                'api_base_url' => '',
                'sync_sales_invoices' => '1',
                'sync_purchase_invoices' => '1',
                'sync_contractor_invoices' => '1',
                'sync_payments' => '1',
                'sync_vat_report' => '1',
                'notes' => '',
            ];
        if (!$d) {
            Session::flash('flash_error', 'Integration not found.');
            $this->redirect('accounting_integrations');
        }
        if ($id) {
            $old = $d;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                if (!in_array($k, ['created_at', 'updated_at', 'created_by', 'updated_by', 'status_changed_at', 'last_tested_at'], true)) {
                    $d[$k] = trim($_POST[$k] ?? '');
                }
            }
            $d['id'] = $id;
            if (empty($d['display_name'])) {
                $errors['display_name'] = 'Display name required.';
            }

            $newStatus = (string)($d['status'] ?? '');
            if ($id && $old) {
                if (!$m->isAllowedStatusChange((string)$old['status'], $newStatus, $old)) {
                    $errors['status'] = 'Illegal status jump — use Advance on the list.';
                    $d['status'] = $old['status'];
                }
            } elseif (!isset(AccountingIntegration::CREATE_STATUSES[$newStatus])) {
                $errors['status'] = 'Invalid create status.';
                $d['status'] = 'not_configured';
            }

            if (empty($errors)) {
                $savedId = $m->upsert($d, (int)Session::get('user_id'));
                if ($id && $old && $newStatus !== (string)$old['status']) {
                    try {
                        $db = Database::connection();
                        $col = $db->query(
                            "SELECT COUNT(*) FROM information_schema.COLUMNS
                             WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='accounting_integrations' AND COLUMN_NAME='status_changed_at'"
                        )->fetchColumn();
                        if ((int)$col > 0) {
                            $db->prepare('UPDATE accounting_integrations SET status_changed_at=NOW() WHERE id=?')->execute([$savedId]);
                        }
                    } catch (\Throwable $e) {
                    }
                }
                Session::flash('flash_success', 'Integration settings saved.');
                $this->redirect('accounting_integrations');
            }
        }

        $allowedStatuses = $id && $old
            ? array_unique(array_merge([(string)$old['status']], $m->allowedNextStatuses((string)$old['status'], $old)))
            : array_keys(AccountingIntegration::CREATE_STATUSES);

        $this->render('accounting_integrations/form', [
            'pageTitle' => $id ? 'Edit Integration' : 'New Integration',
            'd' => $d,
            'errors' => $errors,
            'id' => $id,
            'allowedStatuses' => $allowedStatuses,
        ]);
    }
}
