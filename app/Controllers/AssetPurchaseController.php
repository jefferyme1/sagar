<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AssetPurchase;
use App\Services\AuditService;

class AssetPurchaseController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('asset_purchases', 'view');
        $m = new AssetPurchase();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('asset_purchases', 'asset_purchase_register', 'Asset Purchases', 'asset_purchase', 'purchase_number', 'asset_purchases');
        }
        $this->render('asset_purchases/index', [
            'pageTitle' => 'Asset Purchase Register',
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
        $this->requireAccess('asset_purchases', 'view');
        $m = new AssetPurchase();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->findForView($id);
        if (!$row) {
            Session::flash('flash_error', 'Asset purchase not found.');
            $this->redirect('asset_purchases');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('asset_purchases', 'delete');
            $result = $m->voidRecord($id, trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Asset purchase voided. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('asset_purchase_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('asset_purchases', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            if ($m->requiresEsign($to)) {
                $sigId = trim((string)($_POST['signature_id'] ?? ''));
                $phrase = trim((string)($_POST['signature_phrase'] ?? ''));
                $pass = trim((string)($_POST['esign_password'] ?? ''));
                if ($sigId !== '' || $phrase !== '' || $pass !== '') {
                    $auth = \App\Services\EsignService::authenticate([
                        'signature_id' => $sigId,
                        'signature_phrase' => $phrase,
                        'esign_password' => $pass,
                        'record_type' => 'asset_purchase',
                        'record_id' => $id,
                        'approval_context' => 'Dispose asset purchase ' . ($row['purchase_number'] ?? $id),
                        'meaning' => 'I confirm disposal of this asset purchase under optional e-signature.',
                    ], true);
                    if (!$auth['ok']) {
                        Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                        $this->redirect('asset_purchase_view', ['id' => $id]);
                    }
                }
            }
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Asset Purchases',
                    "Advanced {$row['purchase_number']} {$result['from']} → {$result['to']}" . (is_array($auth) ? ' (e-signed)' : ''),
                    $id,
                    'asset_purchase',
                    ['status' => $result['from']],
                    ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('asset_purchase_view', ['id' => $id]);
        }

        $row = $m->findForView($id);
        $this->render('asset_purchases/view', [
            'pageTitle' => $row['purchase_number'],
            'row' => $row,
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$row['status'], $row),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('asset_purchases', $id ? 'edit' : 'create');
        $m = new AssetPurchase();
        $errors = [];
        $old = null;
        $d = $id
            ? ($m->find($id) ?: [])
            : [
                'asset_id' => '',
                'purchase_date' => date('Y-m-d'),
                'supplier_name' => '',
                'invoice_reference' => '',
                'net_amount' => '0',
                'vat_amount' => '0',
                'gross_amount' => '0',
                'tax_category_id' => '',
                'depreciation_category' => 'Equipment',
                'warranty_expiry' => '',
                'status' => 'draft',
                'accountant_notes' => '',
            ];
        if (!$d) {
            Session::flash('flash_error', 'Asset purchase not found.');
            $this->redirect('asset_purchases');
        }
        if ($id) {
            $old = $d;
            if (($old['status'] ?? '') === 'void') {
                Session::flash('flash_error', 'Cannot edit a voided asset purchase.');
                $this->redirect('asset_purchase_view', ['id' => $id]);
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                if (!in_array($k, ['id', 'created_at', 'updated_at', 'created_by', 'purchase_number', 'status_changed_at', 'void_reason'], true)) {
                    $d[$k] = trim($_POST[$k] ?? '');
                }
            }
            if (!$d['asset_id']) {
                $errors['asset_id'] = 'Asset required.';
            }
            if (!$d['purchase_date']) {
                $errors['purchase_date'] = 'Purchase date required.';
            }

            $newStatus = (string)($d['status'] ?? 'draft');
            if ($id && $old) {
                if (!$m->isAllowedStatusChange((string)$old['status'], $newStatus, $old)) {
                    $errors['status'] = 'Illegal status jump — use Advance on the view.';
                    $d['status'] = $old['status'];
                }
            } elseif (!isset(AssetPurchase::CREATE_STATUSES[$newStatus])) {
                $errors['status'] = 'Invalid create status.';
                $d['status'] = 'draft';
            }

            if (empty($errors)) {
                if ($id) {
                    $m->update($id, $d);
                    if ($old && $newStatus !== (string)$old['status'] && $m->isAllowedStatusChange((string)$old['status'], $newStatus, $old) && $newStatus !== (string)$old['status']) {
                        // Status already written by update; bump timestamp via advance if needed
                        // Prefer explicit advance for side-effects consistency when changing via form
                        // Revert update status then advance? Simpler: bump status_changed_at only.
                        try {
                            $db = \App\Core\Database::connection();
                            $col = $db->query(
                                "SELECT COUNT(*) FROM information_schema.COLUMNS
                                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='asset_purchase_register' AND COLUMN_NAME='status_changed_at'"
                            )->fetchColumn();
                            if ((int)$col > 0) {
                                $db->prepare('UPDATE asset_purchase_register SET status_changed_at=NOW() WHERE id=?')->execute([$id]);
                            }
                        } catch (\Throwable $e) {
                        }
                    }
                } else {
                    $id = $m->create($d, (int)Session::get('user_id'));
                }
                Session::flash('flash_success', 'Asset purchase saved.');
                $this->redirect('asset_purchase_view', ['id' => $id]);
            }
        }

        $allowedStatuses = $id && $old
            ? array_unique(array_merge([(string)$old['status']], $m->allowedNextStatuses((string)$old['status'], $old)))
            : array_keys(AssetPurchase::CREATE_STATUSES);

        $this->render('asset_purchases/form', [
            'pageTitle' => $id ? 'Edit Asset Purchase' : 'New Asset Purchase',
            'd' => $d,
            'errors' => $errors,
            'assets' => $m->assets(),
            'taxCategories' => $m->taxCategories(),
            'id' => $id,
            'allowedStatuses' => $allowedStatuses,
        ]);
    }
}
