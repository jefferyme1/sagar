<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\ReturnRecord;
use App\Services\AuditService;

class ReturnController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('returns', 'view');
        if ($this->processVoidPost('returns', 'returns', 'Returns', 'return', 'return_number', 'returns')) {
            return;
        }
        $m = new ReturnRecord();
        $this->render('returns/index', [
            'pageTitle' => 'Returns',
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
        $this->requireAccess('returns', 'view');
        $m = new ReturnRecord();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->findForView($id);
        if (!$row) {
            Session::flash('flash_error', 'Return not found.');
            $this->redirect('returns');
        }
        $this->requireSiteAccess(
            isset($row['site_id']) && $row['site_id'] !== null && $row['site_id'] !== '' ? (int)$row['site_id'] : null,
            'returns'
        );

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('returns', 'delete');
            $result = $m->void((int)$_POST['void_id'], trim((string)($_POST['void_reason'] ?? '')));
            Session::flash($result['ok'] ? 'flash_success' : 'flash_error', $result['ok'] ? 'Return voided (record retained).' : $result['message']);
            $this->redirect($result['ok'] ? 'returns' : 'return_view', $result['ok'] ? [] : ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('returns', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            if ($to === 'closed') {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'return',
                    'record_id' => $id,
                    'approval_context' => 'Return advance ' . $row['return_number'] . ' → closed',
                    'meaning' => 'I close this return. Quarantine decision and disposition are adequate for the declared scope.',
                    'notes' => $row['quarantine_decision'] ?? '',
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('return_view', ['id' => $id]);
                }
            }
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Returns',
                    "Advanced return {$row['return_number']} {$result['from']} → {$result['to']}" . ($to === 'closed' ? ' (e-signed)' : ''),
                    $id,
                    'return',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('return_view', ['id' => $id]);
        }

        $this->render('returns/view', [
            'pageTitle' => $row['return_number'],
            'row' => $row,
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$row['status']),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('returns', $id ? 'edit' : 'create');
        $m = new ReturnRecord();
        $errors = [];
        $old = null;

        $defaults = [
            'return_type' => 'customer',
            'customer_id' => '',
            'supplier_id' => '',
            'contractor_id' => '',
            'product_id' => '',
            'batch_id' => '',
            'batch_number' => '',
            'return_date' => date('Y-m-d'),
            'return_reason' => '',
            'quantity' => '1',
            'condition_on_return' => '',
            'quarantine_decision' => 'quarantine',
            'credit_note_id' => '',
            'deviation_id' => '',
            'capa_id' => '',
            'status' => 'open',
            'site_id' => \App\Helpers\Auth::primarySiteId() ?? 0,
        ];

        if ($id) {
            $old = $m->find($id);
            $d = $old ?: [];
            if (!$d) {
                Session::flash('flash_error', 'Return not found.');
                $this->redirect('returns');
            }
            $this->requireSiteAccess(
                isset($d['site_id']) && $d['site_id'] !== null && $d['site_id'] !== '' ? (int)$d['site_id'] : null,
                'returns'
            );
            if (in_array($d['status'] ?? '', ['closed', 'void'], true)) {
                Session::flash('flash_error', "Cannot edit return in status {$d['status']}.");
                $this->redirect('return_view', ['id' => $id]);
            }
        } else {
            $d = $defaults;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($defaults) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $changeReason = trim($_POST['change_reason'] ?? '');

            if ($d['return_type'] === 'customer') {
                $d['supplier_id'] = '';
                $d['contractor_id'] = '';
            } elseif ($d['return_type'] === 'supplier') {
                $d['customer_id'] = '';
                $d['contractor_id'] = '';
            } elseif ($d['return_type'] === 'contractor') {
                $d['customer_id'] = '';
                $d['supplier_id'] = '';
            } else {
                $d['customer_id'] = '';
                $d['supplier_id'] = '';
                $d['contractor_id'] = '';
            }

            if ($d['return_reason'] === '') {
                $errors['return_reason'] = 'Reason required.';
            }
            if ((float)$d['quantity'] <= 0) {
                $errors['quantity'] = 'Quantity must be greater than zero.';
            }
            if ($d['return_type'] === 'customer' && !(int)$d['customer_id']) {
                $errors['customer_id'] = 'Customer required for customer returns.';
            }
            if ($d['return_type'] === 'supplier' && !(int)$d['supplier_id']) {
                $errors['supplier_id'] = 'Supplier required for supplier returns.';
            }
            if ($d['return_type'] === 'contractor' && !(int)$d['contractor_id']) {
                $errors['contractor_id'] = 'Contractor required for contractor/3PL returns.';
            }
            if (!(int)$d['product_id']) {
                $errors['product_id'] = 'Product required.';
            }
            if (!(int)($d['site_id'] ?? 0)) {
                $errors['site_id'] = 'Site is required.';
            }
            if (in_array($d['quarantine_decision'], ['quarantine', 'dispose', 'return_to_supplier'], true) && !(int)$d['batch_id']) {
                $errors['batch_id'] = 'Batch required when quarantine, dispose, or return-to-supplier is selected.';
            }
            if ((int)$d['batch_id'] && (int)$d['product_id']) {
                $batchOk = false;
                foreach ($m->batches() as $b) {
                    if ((int)$b['id'] === (int)$d['batch_id']) {
                        $batchOk = true;
                        if (!empty($b['product_id']) && (int)$b['product_id'] !== (int)$d['product_id']) {
                            $errors['batch_id'] = 'Selected batch does not match the product.';
                        }
                        if ($d['batch_number'] === '' && !empty($b['batch_number'])) {
                            $d['batch_number'] = $b['batch_number'];
                        }
                        break;
                    }
                }
                if (!$batchOk) {
                    $errors['batch_id'] = 'Selected batch not found.';
                }
            }
            if ($id && $changeReason === '') {
                $errors['change_reason'] = 'Change reason is required when editing a GDP return record.';
            }

            if ($id) {
                $prior = (string)($old['status'] ?? 'open');
                if (!$m->isAllowedStatusChange($prior, (string)$d['status'])) {
                    $errors['status'] = 'Illegal status jump. Use Advance status on the return view (one step at a time).';
                    $d['status'] = $prior;
                }
            } else {
                if (!isset(ReturnRecord::CREATE_STATUSES[$d['status']])) {
                    $errors['status'] = 'New returns must start as Open, Received, or Quarantined.';
                    $d['status'] = 'open';
                }
                if ($d['status'] === 'quarantined' && !in_array($d['quarantine_decision'], ['quarantine', 'dispose', 'return_to_supplier'], true)) {
                    $errors['status'] = 'Quarantined status requires a quarantine-type decision.';
                }
            }

            $priorStatus = $id ? (string)(($old['status'] ?? '')) : '';
            $closing = (($d['status'] ?? '') === 'closed') && $priorStatus !== 'closed';
            if ($closing && empty($errors)) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'return',
                    'record_id' => $id ?: 0,
                    'approval_context' => 'Return closure' . ($id ? (' #' . $id) : ' (create)'),
                    'meaning' => 'I close this return. Quarantine decision and disposition are adequate for the declared scope.',
                    'notes' => $changeReason ?: ($d['quarantine_decision'] ?? ''),
                ], true);
                if (!$auth['ok']) {
                    $errors = array_merge($errors, $auth['errors']);
                }
            }

            if (empty($errors)) {
                $by = (int)Session::get('user_id');
                if ($id) {
                    $m->update($id, $d, $by);
                    AuditService::updated(
                        'Returns',
                        'Updated return record' . ($closing ? ' (e-signed close)' : ''),
                        $id,
                        'return',
                        $old ?: [],
                        $d,
                        $changeReason
                    );
                } else {
                    $id = $m->create($d, $by);
                    $row = $m->find($id);
                    AuditService::created(
                        'Returns',
                        'Created return ' . ($row['return_number'] ?? $id) . ($closing ? ' (e-signed)' : ''),
                        $id,
                        'return',
                        $d
                    );
                }
                Session::flash('flash_success', 'Return saved.');
                $this->redirect('return_view', ['id' => $id]);
            }
        }

        $allowedStatuses = $id
            ? array_unique(array_merge([(string)($old['status'] ?? 'open')], $m->allowedNextStatuses((string)($old['status'] ?? 'open'))))
            : array_keys(ReturnRecord::CREATE_STATUSES);

        $this->render('returns/form', [
            'pageTitle' => $id ? 'Edit Return' : 'New Return',
            'd' => $d,
            'errors' => $errors,
            'customers' => $m->customers(),
            'suppliers' => $m->suppliers(),
            'contractors' => $m->contractors(),
            'products' => $m->products(),
            'batches' => $m->batches(),
            'creditNotes' => $m->creditNotes(),
            'deviations' => $m->deviations(),
            'capas' => $m->capas(),
            'id' => $id,
            'changeReason' => $_POST['change_reason'] ?? '',
            'allowedStatuses' => $allowedStatuses,
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
            'sites' => $m->siteProfiles(),
        ]);
    }
}
