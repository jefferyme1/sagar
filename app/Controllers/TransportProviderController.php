<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\TransportProvider;

class TransportProviderController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('transport_providers', 'view');
        $m = new TransportProvider();
        $this->render('transport_providers/index', [
            'pageTitle' => 'Transport / 3PL',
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
        $this->requireAccess('transport_providers', 'view');
        $m = new TransportProvider();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->findForView($id);
        if (!$row) {
            Session::flash('flash_error', 'Transport provider not found.');
            $this->redirect('transport_providers');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->requireAccess('transport_providers', 'void');
            $this->verifyCsrf();
            $res = $m->voidRecord((int)$_POST['void_id'], trim($_POST['void_reason'] ?? ''));
            Session::flash($res['ok'] ? 'flash_success' : 'flash_error', $res['message']);
            $this->redirect('transport_providers');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->requireAccess('transport_providers', 'edit');
            $this->verifyCsrf();
            $to = trim((string)$_POST['advance_status']);
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                $this->logActivity('UPDATE', 'Transport / 3PL', "Advanced provider {$row['provider_number']} {$result['from']} → {$result['to']}", [
                    'record_id' => $id,
                    'record_type' => 'transport_provider',
                    'old_values' => ['approval_status' => $result['from']],
                    'new_values' => ['approval_status' => $result['to']],
                    'retention_flag' => 1,
                ]);
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('transport_provider_view', ['id' => $id]);
        }

        $this->render('transport_providers/view', [
            'pageTitle' => $row['provider_number'],
            'row' => $row,
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)($row['approval_status'] ?? 'pending'), $row),
        ]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('transport_providers', $id ? 'edit' : 'create');
        $m = new TransportProvider();
        $errors = [];
        $d = $id
            ? ($m->find($id) ?: [])
            : [
                'company_name' => '', 'contractor_id' => '', 'contact_name' => '', 'email' => '', 'phone' => '',
                'emergency_phone' => '', 'website' => '', 'portal_link' => '', 'approval_status' => 'pending',
                'gdp_declaration_file' => '', 'insurance_file' => '', 'licence_file' => '',
                'temperature_capability' => 'ambient', 'collection_responsibility' => '',
                'technical_agreement_id' => '', 'review_date' => date('Y-m-d', strtotime('+1 year')),
                'approved_by' => '', 'approval_date' => '', 'notes' => '',
            ];
        if (!$d) {
            Session::flash('flash_error', 'Provider not found.');
            $this->redirect('transport_providers');
        }
        if (($d['approval_status'] ?? '') === 'void') {
            Session::flash('flash_error', 'Cannot edit a voided transport provider.');
            $this->redirect('transport_providers');
        }
        $old = $id ? $d : null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                if (!in_array($k, ['id', 'created_at', 'updated_at', 'created_by', 'provider_number', 'status_changed_at', 'void_reason'], true)) {
                    $d[$k] = trim($_POST[$k] ?? '');
                }
            }
            if (!$d['company_name']) {
                $errors['company_name'] = 'Company name required.';
            }
            if ($id && $old) {
                $newStatus = (string)($d['approval_status'] ?? $old['approval_status']);
                if (!$m->isAllowedStatusChange((string)$old['approval_status'], $newStatus, $old)) {
                    $errors['approval_status'] = 'Illegal status jump. Use Advance on the provider view.';
                    $d['approval_status'] = $old['approval_status'];
                }
            }
            if (empty($errors)) {
                if ($id) {
                    $m->update($id, $d);
                } else {
                    $id = $m->create($d, (int)Session::get('user_id'));
                }
                Session::flash('flash_success', 'Transport provider saved.');
                $this->redirect('transport_provider_view', ['id' => $id]);
            }
        }
        $statusOptions = $id
            ? array_intersect_key(
                TransportProvider::STATUS,
                array_flip(array_unique(array_merge(
                    [(string)($d['approval_status'] ?? '')],
                    $m->allowedNextStatuses((string)($d['approval_status'] ?? ''), $d)
                )))
            )
            : TransportProvider::CREATE_STATUSES;
        $this->render('transport_providers/form', [
            'pageTitle' => $id ? 'Edit Transport Provider' : 'New Transport Provider',
            'd' => $d,
            'errors' => $errors,
            'contractors' => $m->contractors(),
            'agreements' => $m->agreements(),
            'users' => $m->users(),
            'id' => $id,
            'statusOptions' => $statusOptions,
        ]);
    }
}
