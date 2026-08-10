<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Models\SupplierLicence;
use App\Services\AuditService;

class SupplierLicenceController extends Controller
{
    public function advanceAction(): void
    {
        $this->requireAccess('suppliers', 'edit');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('suppliers');
        }
        $this->verifyCsrf();
        $model = new SupplierLicence();
        $licId = (int)($_POST['licence_id'] ?? $_GET['id'] ?? 0);
        $to = trim((string)($_POST['advance_status'] ?? ''));
        $licence = $model->find($licId);
        if (!$licence) {
            Session::flash('flash_error', 'Licence not found.');
            $this->redirect('suppliers');
        }
        $supplierId = (int)$licence['supplier_id'];
        $result = $model->advanceStatus($licId, $to, (int)Session::get('user_id'));
        if ($result['ok']) {
            AuditService::updated(
                'Suppliers',
                "Licence {$licence['licence_number']} {$result['from']} → {$result['to']}",
                $licId,
                'supplier_licence',
                ['status' => $result['from']],
                ['status' => $result['to']]
            );
            Session::flash('flash_success', $result['message']);
        } else {
            Session::flash('flash_error', $result['message']);
        }
        $this->redirect('supplier_view', ['id' => $supplierId, 'tab' => 'licences']);
    }

    public function voidAction(): void
    {
        $this->requireAccess('suppliers', 'void');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('suppliers');
        }
        $this->verifyCsrf();
        $model = new SupplierLicence();
        $licId = (int)($_POST['void_id'] ?? $_GET['id'] ?? 0);
        $licence = $model->find($licId);
        if (!$licence) {
            Session::flash('flash_error', 'Licence not found.');
            $this->redirect('suppliers');
        }
        $supplierId = (int)$licence['supplier_id'];
        $result = $model->voidRecord($licId, trim((string)($_POST['void_reason'] ?? '')));
        if ($result['ok']) {
            Session::flash('flash_success', 'Licence voided. Record retained for audit.');
        } else {
            Session::flash('flash_error', $result['message']);
        }
        $this->redirect('supplier_view', ['id' => $supplierId, 'tab' => 'licences']);
    }

    public function addAction(): void
    {
        $this->requireAccess('suppliers', 'edit');
        $db = Database::connection();
        $model = new SupplierLicence();

        // Fix: prioritize POST over GET so hidden field works even if pretty URL has 0
        $supplierId = (int)($_POST['supplier_id'] ?? $_GET['supplier_id'] ?? 0);
        if (!$supplierId) {
            $this->redirect('suppliers');
        }

        $supStmt = $db->prepare("SELECT id, company_name FROM suppliers WHERE id = ?");
        $supStmt->execute([$supplierId]);
        $supplier = $supStmt->fetch();

        if (!$supplier) {
            Session::flash('flash_error', 'Supplier not found.');
            $this->redirect('suppliers');
        }

        $errors = [];
        $licenceTypes = SupplierLicence::LICENCE_TYPES;

        $d = [
            'licence_type_select' => '',
            'licence_type_other'  => '',
            'licence_number'      => '',
            'issuing_authority'   => '',
            'issue_date'          => '',
            'expiry_date'         => '',
            'is_active'           => '1',
            'document_ref'        => '',
            'notes'               => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();

            foreach (array_keys($d) as $k) { $d[$k] = trim($_POST[$k] ?? ''); }
            $d['is_active'] = (!empty($_POST['is_active']) && $_POST['is_active'] !== '0') ? '1' : '0';

            $licenceType = $d['licence_type_select'] === 'Other' ? $d['licence_type_other'] : $d['licence_type_select'];

            if (empty($licenceType))            $errors['licence_type']      = 'Licence type is required.';
            if (empty($d['licence_number']))    $errors['licence_number']    = 'Licence number is required.';
            if (empty($d['issuing_authority'])) $errors['issuing_authority'] = 'Issuing authority is required.';
            if (empty($d['expiry_date']))       $errors['expiry_date']       = 'Expiry date is required.';

            if (empty($errors)) {
                $newId = $model->create($supplierId, $d, $licenceType);

                $this->logActivity('CREATE', 'supplier_licences',
                    "Added licence '{$licenceType}' (#{$d['licence_number']}) to supplier {$supplier['company_name']}", [
                    'record_id'      => $supplierId,
                    'record_type'    => 'supplier',
                    'new_values'     => ['licence_id' => $newId, 'licence_type' => $licenceType,
                                         'licence_number' => $d['licence_number'],
                                         'expiry_date' => $d['expiry_date']],
                    'severity'       => 'info',
                    'retention_flag' => 1,
                ]);

                Session::flash('flash_success', "Licence '{$licenceType}' added successfully.");
                $this->redirect('supplier_view', ['id' => $supplierId, 'tab' => 'licences']);
            }
        }

        $this->render('supplier_licences/add', [
            'pageTitle'  => 'Add Licence — ' . $supplier['company_name'],
            'breadcrumb' => [
                ['label' => 'Suppliers', 'url' => \App\Core\Url::to('suppliers')],
                ['label' => $supplier['company_name'], 'url' => \App\Core\Url::to('supplier_view', ['id' => $supplier['id']])],
                ['label' => 'Add Licence'],
            ],
            'supplierId'   => $supplierId,
            'supplier'     => $supplier,
            'errors'       => $errors,
            'd'            => $d,
            'licenceTypes' => $licenceTypes,
        ]);
    }

    public function editAction(): void
    {
        $this->requireAccess('suppliers', 'edit');
        $db = Database::connection();
        $model = new SupplierLicence();

        $licId      = (int)($_GET['id'] ?? 0);
        $supplierId = (int)($_GET['supplier_id'] ?? 0);
        if (!$licId) {
            $this->redirect('suppliers');
        }

        $licence = $model->find($licId);
        if (!$licence) {
            Session::flash('flash_error', 'Licence record not found.');
            $this->redirect('suppliers');
        }
        if (($licence['status'] ?? '') === 'void') {
            Session::flash('flash_error', 'Cannot edit a voided licence.');
            $this->redirect('supplier_view', ['id' => (int)$licence['supplier_id'], 'tab' => 'licences']);
        }

        $supplierId = $supplierId ?: $licence['supplier_id'];
        $supStmt = $db->prepare("SELECT id, company_name FROM suppliers WHERE id = ?");
        $supStmt->execute([$supplierId]);
        $supplier = $supStmt->fetch();

        if (!$supplier) {
            Session::flash('flash_error', 'Supplier not found.');
            $this->redirect('suppliers');
        }

        $errors = [];
        $licenceTypes = SupplierLicence::LICENCE_TYPES;

        $standardTypes = array_filter($licenceTypes, fn($t) => $t !== 'Other');
        $isOtherType   = !in_array($licence['licence_type'], $standardTypes);

        $d = [
            'licence_type_select' => $isOtherType ? 'Other' : ($licence['licence_type'] ?? ''),
            'licence_type_other'  => $isOtherType ? ($licence['licence_type'] ?? '') : '',
            'licence_number'      => $licence['licence_number']    ?? '',
            'issuing_authority'   => $licence['issuing_authority'] ?? '',
            'issue_date'          => $licence['issue_date']        ?? '',
            'expiry_date'         => $licence['expiry_date']       ?? '',
            'is_active'           => (string)($licence['is_active'] ?? '1'),
            'document_ref'        => $licence['document_ref']      ?? '',
            'notes'               => $licence['notes']              ?? '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();

            $oldValues = $licence;

            foreach (array_keys($d) as $k) { $d[$k] = trim($_POST[$k] ?? ''); }
            $d['is_active'] = (!empty($_POST['is_active']) && $_POST['is_active'] !== '0') ? '1' : '0';

            $licenceType = $d['licence_type_select'] === 'Other' ? $d['licence_type_other'] : $d['licence_type_select'];

            if (empty($licenceType))            $errors['licence_type']      = 'Licence type is required.';
            if (empty($d['licence_number']))    $errors['licence_number']    = 'Licence number is required.';
            if (empty($d['issuing_authority'])) $errors['issuing_authority'] = 'Issuing authority is required.';
            if (empty($d['expiry_date']))       $errors['expiry_date']       = 'Expiry date is required.';

            if (empty($errors)) {
                $model->update($licId, $d, $licenceType);

                $this->logActivity('UPDATE', 'supplier_licences',
                    "Updated licence '{$licenceType}' for supplier {$supplier['company_name']}", [
                    'record_id'      => $supplierId,
                    'record_type'    => 'supplier',
                    'old_values'     => $oldValues,
                    'new_values'     => array_merge($d, ['licence_type' => $licenceType]),
                    'severity'       => 'info',
                    'retention_flag' => 1,
                ]);

                Session::flash('flash_success', "Licence '{$licenceType}' has been updated.");
                $this->redirect('supplier_view', ['id' => $supplierId, 'tab' => 'licences']);
            }
        }

        $this->render('supplier_licences/edit', [
            'pageTitle'  => 'Edit Licence — ' . $supplier['company_name'],
            'breadcrumb' => [
                ['label' => 'Suppliers', 'url' => \App\Core\Url::to('suppliers')],
                ['label' => $supplier['company_name'], 'url' => \App\Core\Url::to('supplier_view', ['id' => $supplier['id']])],
                ['label' => 'Edit Licence'],
            ],
            'licId'        => $licId,
            'supplierId'   => $supplierId,
            'supplier'     => $supplier,
            'licence'      => $licence,
            'errors'       => $errors,
            'd'            => $d,
            'licenceTypes' => $licenceTypes,
        ]);
    }
}
