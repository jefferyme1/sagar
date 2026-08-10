<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\NonSaleableStock;
use App\Services\AuditService;

class NonSaleableStockController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('non_saleable_stock', 'view');
        $m = new NonSaleableStock();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('non_saleable_stock', 'non_saleable_stock', 'Expired / Dead Stock', 'non_saleable_stock', 'record_number', 'non_saleable_stock');
        }
        $this->render('non_saleable_stock/index', [
            'pageTitle' => 'Expired / Dead Stock',
            'rows' => $m->rows(),
            'kpis' => $m->kpis(),
            'suggested' => $m->suggestedExpired(),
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
        $this->requireAccess('non_saleable_stock', 'view');
        $m = new NonSaleableStock();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->findForView($id);
        if (!$row) {
            Session::flash('flash_error', 'Record not found.');
            $this->redirect('non_saleable_stock');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('non_saleable_stock', 'non_saleable_stock', 'Expired / Dead Stock', 'non_saleable_stock', 'record_number', 'non_saleable_stock');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('non_saleable_stock', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            $extra = [
                'disposal_reference' => trim((string)($_POST['disposal_reference'] ?? $row['disposal_reference'] ?? '')),
                'action_taken' => trim((string)($_POST['action_taken'] ?? $row['action_taken'] ?? '')),
            ];
            if ($m->requiresEsign($to)) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'non_saleable_stock',
                    'record_id' => $id,
                    'approval_context' => 'Non-saleable stock ' . $row['record_number'] . ' → ' . $to,
                    'meaning' => 'I confirm disposition of this non-saleable stock record under electronic signature (dispose / close).',
                    'notes' => $extra['action_taken'] ?: $extra['disposal_reference'],
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('non_saleable_stock_view', ['id' => $id]);
                }
            }
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'), $extra);
            if ($result['ok']) {
                AuditService::updated(
                    'Expired / Dead Stock',
                    "Advanced {$row['record_number']} {$result['from']} → {$result['to']}" . ($m->requiresEsign($to) ? ' (e-signed)' : ''),
                    $id,
                    'non_saleable_stock',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('non_saleable_stock_view', ['id' => $id]);
        }

        $row = $m->findForView($id);
        $this->render('non_saleable_stock/view', [
            'pageTitle' => $row['record_number'],
            'row' => $row,
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$row['status'], $row),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('non_saleable_stock', $id ? 'edit' : 'create');
        $m = new NonSaleableStock();
        $errors = [];
        $old = null;
        $d = $id
            ? ($m->find($id) ?: [])
            : [
                'record_type' => $_GET['type'] ?? 'expired',
                'batch_id' => $_GET['batch_id'] ?? '',
                'site_id' => '',
                'quantity' => '1',
                'last_sold_date' => '',
                'reason' => '',
                'suggested_action' => 'quarantine',
                'action_taken' => '',
                'disposal_reference' => '',
                'deviation_id' => '',
                'capa_id' => '',
                'status' => 'open',
            ];
        if (!$d) {
            Session::flash('flash_error', 'Record not found.');
            $this->redirect('non_saleable_stock');
        }
        if ($id) {
            $old = $d;
            if (in_array($d['status'], ['closed', 'void'], true)) {
                Session::flash('flash_error', "Cannot edit record in status {$d['status']}. Use Advance / Void on the view.");
                $this->redirect('non_saleable_stock_view', ['id' => $id]);
            }
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                if (!in_array($k, ['id', 'created_at', 'updated_at', 'created_by', 'record_number', 'product_id', 'batch_number', 'expiry_date', 'site', 'days_in_stock', 'status_changed_at', 'void_reason'], true)) {
                    $d[$k] = trim($_POST[$k] ?? '');
                }
            }
            $d['site_id'] = (int)($d['site_id'] ?? 0);
            if (!$d['batch_id']) {
                $errors['batch_id'] = 'Batch required.';
            }
            if (!$d['reason']) {
                $errors['reason'] = 'Reason required.';
            }
            if ($id) {
                $newStatus = (string)($d['status'] ?? $old['status']);
                if (!$m->isAllowedStatusChange((string)$old['status'], $newStatus, array_merge($old, $d))) {
                    $errors['status'] = 'Illegal status jump. Use Advance status on the view (one step at a time).';
                    $d['status'] = $old['status'];
                    $newStatus = (string)$old['status'];
                }
                if ($m->requiresEsign($newStatus) && $newStatus !== (string)$old['status'] && empty($errors)) {
                    $auth = \App\Services\EsignService::authenticate([
                        'signature_id' => $_POST['signature_id'] ?? '',
                        'signature_phrase' => $_POST['signature_phrase'] ?? '',
                        'esign_password' => $_POST['esign_password'] ?? '',
                        'record_type' => 'non_saleable_stock',
                        'record_id' => $id,
                        'approval_context' => 'Non-saleable stock ' . ($old['record_number'] ?? $id) . ' → ' . $newStatus,
                        'meaning' => 'I confirm disposition of this non-saleable stock record under electronic signature (dispose / close).',
                        'notes' => $d['action_taken'] ?? '',
                    ], true);
                    if (!$auth['ok']) {
                        $errors = array_merge($errors, $auth['errors']);
                    }
                }
            } else {
                if (!isset(NonSaleableStock::CREATE_STATUSES[$d['status'] ?? ''])) {
                    $errors['status'] = 'New records must start as Open or Quarantined. Advance from the view.';
                    $d['status'] = 'open';
                }
            }
            if (empty($errors)) {
                try {
                    if ($id) {
                        $m->update($id, $d, (int)Session::get('user_id'));
                        AuditService::updated('Expired / Dead Stock', 'Updated non-saleable stock', $id, 'non_saleable_stock', $old ?: [], $d);
                    } else {
                        $id = $m->create($d, (int)Session::get('user_id'));
                        AuditService::created('Expired / Dead Stock', 'Created non-saleable stock', $id, 'non_saleable_stock', $d);
                    }
                    Session::flash('flash_success', 'Non-saleable stock record saved.');
                    $this->redirect('non_saleable_stock_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'DB error: ' . $e->getMessage();
                }
            }
        }
        $allowedStatuses = $id
            ? array_unique(array_merge([(string)$old['status']], $m->allowedNextStatuses((string)$old['status'], $old)))
            : array_keys(NonSaleableStock::CREATE_STATUSES);
        $this->render('non_saleable_stock/form', [
            'pageTitle' => $id ? 'Edit Non-saleable Stock' : 'New Non-saleable Stock',
            'd' => $d,
            'errors' => $errors,
            'batches' => $m->batches(),
            'deviations' => $m->deviations(),
            'capas' => $m->capas(),
            'sites' => $m->siteProfiles(),
            'id' => $id,
            'allowedStatuses' => $allowedStatuses,
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }
}
