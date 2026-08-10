<?php
namespace App\Controllers;

use App\Controllers\Concerns\HandlesPartyVerification;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Helpers\PaymentTermHelper;
use App\Models\Customer;
use App\Models\PartyCategory;
use App\Models\PartyVerificationDocument;
use App\Models\Qualification;
use App\Models\Supplier;

class SupplierController extends Controller
{
    use HandlesPartyVerification;

    public function indexAction(): void
    {
        $this->requireAccess('suppliers', 'view');
        $db = Database::connection();

        // ── Soft void / hard-delete guard ────────────────────────────────
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('suppliers', 'suppliers', 'Supplier', 'supplier', 'company_name', 'suppliers');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled for suppliers. Use Void with a mandatory reason.');
            $this->redirect('suppliers');
        }

        // ── CSV Export ───────────────────────────────────────────────────
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('suppliers', 'export');
            $model = new Supplier();
            $rows = $model->exportRows([
                'q'               => trim($_GET['q'] ?? ''),
                'category'        => (int)($_GET['category'] ?? 0),
                'approved_status' => trim($_GET['approved_status'] ?? ''),
                'risk_level'      => trim($_GET['risk_level'] ?? ''),
            ]);

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="suppliers_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['ID','Company Name','Trading Name','Companies House','VAT Number',
                'Contact Name','Email','Phone','City','Postcode','Country',
                'WDA Licence','WDA Expiry','MHRA Reg','Approved Status','Risk Level',
                'Responsible Person','NHS Supplier','Onboarding Date','Payment Terms','Status']);
            foreach ($rows as $r) {
                fputcsv($fh, [
                    $r['id'],              $r['company_name'],      $r['trading_name'] ?? '',
                    $r['company_reg_number'] ?? '', $r['vat_number'] ?? '',
                    $r['contact_name'],    $r['email'],             $r['phone'] ?? '',
                    $r['city'],            $r['postcode'],          $r['country'],
                    $r['wda_licence_number'] ?? '', $r['wda_expiry_date'] ?? '',
                    $r['mhra_registration'] ?? '',
                    $r['approved_status'],  $r['risk_level'],
                    $r['responsible_person_name'] ?? '',
                    $r['nhs_supplier'] ? 'Yes' : 'No',
                    $r['onboarding_date'] ?? '', $r['payment_terms'] ?? '',
                    $r['status'],
                ]);
            }
            fclose($fh);
            exit;
        }

        // ── Load Categories for filter ───────────────────────────────────
        $model = new Supplier();
        $allCategories = $model->categoryFilterList();

        // ── Filters & Pagination ─────────────────────────────────────────
        $q             = trim($_GET['q'] ?? '');
        $catFilter     = (int)($_GET['category'] ?? 0);
        $statusFilter  = trim($_GET['approved_status'] ?? '');
        $riskFilter    = trim($_GET['risk_level'] ?? '');
        $page          = max(1, (int)($_GET['page'] ?? 1));
        $perPage       = 20;

        $result = $model->paginate([
            'q'               => $q,
            'category'        => $catFilter,
            'approved_status' => $statusFilter,
            'risk_level'       => $riskFilter,
        ], $page, $perPage);

        $pag    = paginate($result['total'], $perPage, $page, '');
        $offset = $pag['offset'];

        $qStrBase = array_filter([
            'q'               => $q,
            'category'        => $catFilter ?: '',
            'approved_status' => $statusFilter,
            'risk_level'      => $riskFilter,
        ]);

        $this->render('suppliers/index', [
            'pageTitle'     => 'Suppliers',
            'breadcrumb'    => [['label' => 'Suppliers']],
            'suppliers'     => $result['rows'],
            'total'         => $result['total'],
            'allCategories' => $allCategories,
            'q'             => $q,
            'catFilter'     => $catFilter,
            'statusFilter'  => $statusFilter,
            'riskFilter'    => $riskFilter,
            'page'          => $page,
            'perPage'       => $perPage,
            'pag'           => $pag,
            'offset'        => $offset,
            'qStrBase'      => $qStrBase,
        ]);
    }

    public function addAction(): void
    {
        $this->requireAccess('suppliers', 'create');
        $model = new Supplier();
        $errors = [];

        $allCategories = $model->allCategories();

        $d = [
            'company_name'              => '',
            'trading_name'              => '',
            'company_reg_number'        => '',
            'vat_number'                => '',
            'country'                   => 'United Kingdom',
            'currency'                  => 'GBP',
            'registered_address'        => '',
            'trading_address'           => '',
            'city'                      => '',
            'postcode'                  => '',
            'contact_name'              => '',
            'email'                     => '',
            'phone'                     => '',
            'website'                   => '',
            'portal_url'                => '',
            'portal_username'           => '',
            'portal_credential_id'      => '',
            'emergency_contact_name'    => '',
            'emergency_contact_phone'   => '',
            'emergency_contact_email'   => '',
            'responsible_person_name'   => '',
            'responsible_person_email'  => '',
            'responsible_person_phone'  => '',
            'qualified_person_name'     => '',
            'qualified_person_email'    => '',
            'wda_licence_number'        => '',
            'wda_expiry_date'           => '',
            'mhra_registration'         => '',
            'gmp_certificate_number'    => '',
            'gmp_expiry_date'           => '',
            'gdp_certificate_number'    => '',
            'gdp_expiry_date'           => '',
            'specials_licence_number'   => '',
            'import_licence_number'     => '',
            'controlled_drugs_licence'  => '',
            'eudragmdp_number'          => '',
            'iso_certifications'        => '',
            'approved_status'           => 'pending',
            'risk_level'                => 'medium',
            'risk_notes'                => '',
            'nhs_supplier'              => '0',
            'nhs_framework_ref'         => '',
            'onboarding_date'           => date('Y-m-d'),
            'bank_name'                 => '',
            'bank_account_number'       => '',
            'bank_sort_code'            => '',
            'payment_terms'             => '30 days',
            'default_payment_terms_code'=> 'net_30',
            'credit_limit'              => '',
            'direct_debit_day'          => '',
            'credit_warning_pct'        => '80',
            'notes'                     => '',
            'status'                    => 'active',
        ];
        $selectedCats = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();

            foreach (array_keys($d) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['nhs_supplier'] = isset($_POST['nhs_supplier']) ? '1' : '0';
            $selectedCats      = array_map('intval', $_POST['categories'] ?? []);

            if (empty($d['company_name']))            $errors['company_name']            = 'Legal company name is required.';
            if (empty($d['company_reg_number']))      $errors['company_reg_number']      = 'Companies House registration number is required.';
            if (empty($d['registered_address']))      $errors['registered_address']      = 'Registered address is required.';
            if (empty($d['city']))                     $errors['city']                    = 'City is required.';
            if (empty($d['postcode']))                 $errors['postcode']                = 'Postcode is required.';
            if (empty($d['contact_name']))             $errors['contact_name']            = 'Contact name is required.';
            if (empty($d['email']))                    $errors['email']                   = 'Email address is required.';
            elseif (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors['email']      = 'Please enter a valid email address.';
            if (empty($d['responsible_person_name']))  $errors['responsible_person_name'] = 'Responsible Person name is required under HMR 2012.';
            if (empty($selectedCats))                   $errors['categories']              = 'Please select at least one category.';

            if (!in_array($d['approved_status'], ['pending','approved','suspended','rejected'], true)) $d['approved_status'] = 'pending';
            if (!in_array($d['risk_level'],      ['low','medium','high','critical'], true))             $d['risk_level']      = 'medium';
            if (!isset(Supplier::CREATE_STATUSES[$d['status'] ?? ''])) {
                $errors['status'] = 'New suppliers must start as Active or Inactive.';
                $d['status'] = 'active';
            }

            if (empty($errors['email']) && $model->emailExists($d['email'])) {
                $errors['email'] = 'A supplier with this email already exists.';
            }

            if (empty($errors)) {
                $term = PaymentTermHelper::details($d['default_payment_terms_code'] ?? $d['payment_terms']);
                $d['payment_terms'] = $term['label'];
                $newId = $model->create($d, $selectedCats);
                $model->saveDefaultPaymentTerms($newId, $term['code'], $term['label']);
                $model->savePortalAccess($newId, $d);
                $model->saveTransportMeta($newId, [
                    'transport_arrangement' => $_POST['transport_arrangement'] ?? 'per_order',
                    'preferred_transport_provider_id' => $_POST['preferred_transport_provider_id'] ?? '',
                    'transport_ta_id' => $_POST['transport_ta_id'] ?? '',
                    'transport_notes' => $_POST['transport_notes'] ?? '',
                ]);

                $this->logActivity('CREATE', 'Suppliers', "Added supplier: {$d['company_name']} (ID {$newId})", [
                    'record_id'      => $newId,
                    'record_type'    => 'supplier',
                    'old_values'     => null,
                    'new_values'     => array_merge($d, ['categories' => $selectedCats]),
                    'severity'       => 'info',
                    'retention_flag' => 1,
                ]);

                Session::flash('flash_success', "Supplier '{$d['company_name']}' has been added successfully.");
                $this->redirect('supplier_view', ['id' => $newId]);
            }
        }

        $this->render('suppliers/add', [
            'pageTitle'     => 'Add Supplier',
            'breadcrumb'    => [['label' => 'Suppliers', 'url' => \App\Core\Url::to('suppliers')], ['label' => 'Add Supplier']],
            'errors'        => $errors,
            'd'             => $d,
            'allCategories' => $allCategories,
            'selectedCats'  => $selectedCats,
            'transportProviders' => $this->transportProviderOptions(),
            'technicalAgreements' => $this->technicalAgreementOptions(),
            'portalCredentials' => $model->portalCredentials(),
            'allowedStatuses' => array_keys(Supplier::CREATE_STATUSES),
        ]);
    }

    public function editAction(): void
    {
        $this->requireAccess('suppliers', 'edit');
        $model = new Supplier();

        $id = (int)($_GET['id'] ?? 0);
        if (!$id) {
            $this->redirect('suppliers');
        }

        $supplier = $model->find($id);
        if (!$supplier) {
            Session::flash('flash_error', 'Supplier not found.');
            $this->redirect('suppliers');
        }
        if (($supplier['status'] ?? '') === 'void') {
            Session::flash('flash_error', 'Cannot edit a voided supplier.');
            $this->redirect('supplier_view', ['id' => $id]);
        }

        $errors = [];
        $allCategories = $model->allCategories();
        $currentCats   = $model->currentCategoryIds($id);

        $d = [
            'company_name'              => $supplier['company_name']             ?? '',
            'trading_name'              => $supplier['trading_name']             ?? '',
            'company_reg_number'        => $supplier['company_reg_number']       ?? '',
            'vat_number'                => $supplier['vat_number']               ?? '',
            'country'                   => $supplier['country']                  ?? 'United Kingdom',
            'currency'                  => $supplier['currency']                 ?? 'GBP',
            'registered_address'        => $supplier['registered_address']       ?? '',
            'trading_address'           => $supplier['trading_address']          ?? '',
            'city'                      => $supplier['city']                     ?? '',
            'postcode'                  => $supplier['postcode']                 ?? '',
            'contact_name'              => $supplier['contact_name']             ?? '',
            'email'                     => $supplier['email']                    ?? '',
            'phone'                     => $supplier['phone']                    ?? '',
            'website'                   => $supplier['website']                  ?? '',
            'portal_url'                => $supplier['portal_url']               ?? '',
            'portal_username'           => $supplier['portal_username']          ?? '',
            'portal_credential_id'      => $supplier['portal_credential_id']     ?? '',
            'emergency_contact_name'    => $supplier['emergency_contact_name']   ?? '',
            'emergency_contact_phone'   => $supplier['emergency_contact_phone']  ?? '',
            'emergency_contact_email'   => $supplier['emergency_contact_email']  ?? '',
            'responsible_person_name'   => $supplier['responsible_person_name']  ?? '',
            'responsible_person_email'  => $supplier['responsible_person_email'] ?? '',
            'responsible_person_phone'  => $supplier['responsible_person_phone'] ?? '',
            'qualified_person_name'     => $supplier['qualified_person_name']    ?? '',
            'qualified_person_email'    => $supplier['qualified_person_email']   ?? '',
            'wda_licence_number'        => $supplier['wda_licence_number']       ?? '',
            'wda_expiry_date'           => $supplier['wda_expiry_date']          ?? '',
            'mhra_registration'         => $supplier['mhra_registration']        ?? '',
            'gmp_certificate_number'    => $supplier['gmp_certificate_number']   ?? '',
            'gmp_expiry_date'           => $supplier['gmp_expiry_date']          ?? '',
            'gdp_certificate_number'    => $supplier['gdp_certificate_number']   ?? '',
            'gdp_expiry_date'           => $supplier['gdp_expiry_date']          ?? '',
            'specials_licence_number'   => $supplier['specials_licence_number']  ?? '',
            'import_licence_number'     => $supplier['import_licence_number']    ?? '',
            'controlled_drugs_licence'  => $supplier['controlled_drugs_licence'] ?? '',
            'eudragmdp_number'          => $supplier['eudragmdp_number']         ?? '',
            'iso_certifications'        => $supplier['iso_certifications']       ?? '',
            'approved_status'           => $supplier['approved_status']          ?? 'pending',
            'risk_level'                => $supplier['risk_level']               ?? 'medium',
            'risk_notes'                => $supplier['risk_notes']               ?? '',
            'nhs_supplier'              => (string)($supplier['nhs_supplier']    ?? '0'),
            'nhs_framework_ref'         => $supplier['nhs_framework_ref']        ?? '',
            'onboarding_date'           => $supplier['onboarding_date']          ?? '',
            'bank_name'                 => $supplier['bank_name']                ?? '',
            'bank_account_number'       => $supplier['bank_account_number']      ?? '',
            'bank_sort_code'            => $supplier['bank_sort_code']           ?? '',
            'payment_terms'             => $supplier['payment_terms']            ?? '30 days',
            'default_payment_terms_code'=> $supplier['default_payment_terms_code'] ?? 'net_30',
            'credit_limit'              => $supplier['credit_limit']             ?? '',
            'direct_debit_day'          => $supplier['direct_debit_day']         ?? '',
            'credit_warning_pct'        => $supplier['credit_warning_pct']       ?? '80',
            'notes'                     => $supplier['notes']                    ?? '',
            'status'                    => $supplier['status']                   ?? 'active',
            'transport_arrangement'     => $supplier['transport_arrangement']    ?? 'per_order',
            'preferred_transport_provider_id' => $supplier['preferred_transport_provider_id'] ?? '',
            'transport_ta_id'           => $supplier['transport_ta_id']          ?? '',
            'transport_notes'           => $supplier['transport_notes']          ?? '',
        ];
        $selectedCats = $currentCats;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();

            $oldValues = $supplier;

            foreach (array_keys($d) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['nhs_supplier'] = isset($_POST['nhs_supplier']) ? '1' : '0';
            $selectedCats      = array_map('intval', $_POST['categories'] ?? []);

            if (empty($d['company_name']))            $errors['company_name']            = 'Legal company name is required.';
            if (empty($d['registered_address']))      $errors['registered_address']      = 'Registered address is required.';
            if (empty($d['city']))                     $errors['city']                    = 'City is required.';
            if (empty($d['postcode']))                 $errors['postcode']                = 'Postcode is required.';
            if (empty($d['contact_name']))             $errors['contact_name']            = 'Contact name is required.';
            if (empty($d['email']))                    $errors['email']                   = 'Email address is required.';
            elseif (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors['email']      = 'Please enter a valid email address.';
            if (empty($d['responsible_person_name']))  $errors['responsible_person_name'] = 'Responsible Person name is required under HMR 2012.';
            if (empty($selectedCats))                   $errors['categories']              = 'Please select at least one category.';

            if (!in_array($d['approved_status'], ['pending','approved','suspended','rejected'], true)) $d['approved_status'] = 'pending';
            if (!in_array($d['risk_level'],      ['low','medium','high','critical'], true))             $d['risk_level']      = 'medium';
            $newStatus = (string)($d['status'] ?? $supplier['status']);
            if (!$model->isAllowedStatusChange((string)$supplier['status'], $newStatus, $supplier)) {
                $errors['status'] = 'Illegal status jump. Use Advance status on the view.';
                $d['status'] = $supplier['status'];
            }

            if (empty($errors['email']) && $model->emailExists($d['email'], $id)) {
                $errors['email'] = 'Another supplier already uses this email address.';
            }

            if (empty($errors)) {
                $term = PaymentTermHelper::details($d['default_payment_terms_code'] ?? $d['payment_terms']);
                $d['payment_terms'] = $term['label'];
                $model->update($id, $d, $selectedCats);
                $model->saveDefaultPaymentTerms($id, $term['code'], $term['label']);
                $model->savePortalAccess($id, $d);
                $model->saveTransportMeta($id, [
                    'transport_arrangement' => $_POST['transport_arrangement'] ?? 'per_order',
                    'preferred_transport_provider_id' => $_POST['preferred_transport_provider_id'] ?? '',
                    'transport_ta_id' => $_POST['transport_ta_id'] ?? '',
                    'transport_notes' => $_POST['transport_notes'] ?? '',
                ]);
                // Categories are already saved via syncCategories($selectedCats) from categories[].
                // Do not re-read empty party_categories[] — that previously wiped/ignored Section 6.
                $linkedCustomerId = (int)($_POST['linked_customer_id'] ?? 0) ?: null;
                try {
                    $pc = new PartyCategory();
                    if ($linkedCustomerId) {
                        $pc->linkPartners($linkedCustomerId, $id);
                    } else {
                        $model->clearPartnerLink($id);
                    }
                } catch (\Throwable $e) {
                }

                $this->logActivity('UPDATE', 'Suppliers', "Updated supplier: {$d['company_name']} (ID {$id})", [
                    'record_id'      => $id,
                    'record_type'    => 'supplier',
                    'old_values'     => $oldValues,
                    'new_values'     => array_merge($d, ['categories' => $selectedCats]),
                    'severity'       => 'info',
                    'retention_flag' => 1,
                ]);

                Session::flash('flash_success', "Supplier '{$d['company_name']}' has been updated.");
                $this->redirect('supplier_view', ['id' => $id]);
            }
        }

        $partyCats = [];
        $selectedPartyCats = [];
        $customers = [];
        try {
            $pc = new PartyCategory();
            $partyCats = $pc->all();
            $selectedPartyCats = $pc->supplierCategoryIds($id);
            $customers = (new Customer())->allForSelect();
        } catch (\Throwable $e) {
        }

        $allowedStatuses = array_unique(array_merge(
            [(string)$supplier['status']],
            $model->allowedNextStatuses((string)$supplier['status'], $supplier)
        ));

        $this->render('suppliers/edit', [
            'pageTitle'     => 'Edit Supplier — ' . $supplier['company_name'],
            'breadcrumb'    => [['label' => 'Suppliers', 'url' => \App\Core\Url::to('suppliers')], ['label' => 'Edit Supplier']],
            'id'            => $id,
            'supplier'      => $supplier,
            'errors'        => $errors,
            'd'             => $d,
            'allCategories' => $allCategories,
            'selectedCats'  => $selectedCats,
            'partyCats'     => $partyCats,
            'selectedPartyCats' => $selectedPartyCats,
            'customers'     => $customers,
            'linkedCustomerId' => (int)($supplier['linked_customer_id'] ?? 0),
            'transportProviders' => $this->transportProviderOptions(),
            'technicalAgreements' => $this->technicalAgreementOptions(),
            'portalCredentials' => $model->portalCredentials(),
            'allowedStatuses' => $allowedStatuses,
        ]);
    }

    private function transportProviderOptions(): array
    {
        try {
            return Database::connection()->query('SELECT id, company_name FROM transport_providers ORDER BY company_name')->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function technicalAgreementOptions(): array
    {
        try {
            return Database::connection()->query('SELECT id, agreement_number, party_name FROM technical_agreements ORDER BY id DESC LIMIT 100')->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function viewAction(): void
    {
        $this->requireAccess('suppliers', 'view');
        $model = new Supplier();

        $id = (int)($_GET['id'] ?? 0);
        if (!$id) {
            $this->redirect('suppliers');
        }

        $supplier = $model->find($id);
        if (!$supplier) {
            Session::flash('flash_error', 'Supplier not found.');
            $this->redirect('suppliers');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->requireAccess('suppliers', 'edit');
            $this->verifyCsrf();
            $to = trim((string)$_POST['advance_status']);
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                $this->logActivity('UPDATE', 'Suppliers', "Advanced supplier {$supplier['company_name']} {$result['from']} → {$result['to']}", [
                    'record_id' => $id,
                    'record_type' => 'supplier',
                    'old_values' => ['status' => $result['from']],
                    'new_values' => ['status' => $result['to']],
                    'retention_flag' => 1,
                ]);
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('supplier_view', ['id' => $id]);
        }

        if ($this->handleVerificationPost('supplier', $id, 'supplier_view')) {
            return;
        }

        $activeTab = $_GET['tab'] ?? 'overview';

        $categories = $model->categoriesForSupplier($id);
        $licences   = $model->licences($id);
        $audits     = $model->audits($id);
        $invoices   = $model->invoicesFor($id);

        $invStatMap    = $model->invoiceStatusSummary($id);
        $invGrandTotal = array_sum(array_column($invStatMap, 'total'));
        $invGrandCount = array_sum(array_column($invStatMap, 'cnt'));

        $actLogs = $model->activityLog($id);

        $dossier = null;
        $partyCategories = [];
        $linkedCustomer = null;
        try {
            $qm = new Qualification();
            $dossier = $qm->approvedForSupplier($id);
            if (!$dossier) {
                foreach ($qm->rows(['type' => 'supplier']) as $r) {
                    if ((int)($r['supplier_id'] ?? 0) === $id) {
                        $dossier = $r;
                        break;
                    }
                }
            }
            $pc = new PartyCategory();
            $ids = $pc->supplierCategoryIds($id);
            foreach ($pc->all(false) as $c) {
                if (in_array((int)$c['id'], $ids, true)) {
                    $partyCategories[] = $c;
                }
            }
            if (!empty($supplier['linked_customer_id'])) {
                $linkedCustomer = (new Customer())->find((int)$supplier['linked_customer_id']);
            }
        } catch (\Throwable $e) {
        }

        $partyContacts = [];
        try {
            $partyContacts = (new \App\Models\PartyContact())->forParty('supplier', $id);
        } catch (\Throwable $e) {
        }

        $verificationDocs = [];
        try {
            $verificationDocs = (new PartyVerificationDocument())->forParty('supplier', $id);
        } catch (\Throwable $e) {
        }

        $this->render('suppliers/view', [
            'pageTitle'      => $supplier['company_name'],
            'breadcrumb'     => [['label' => 'Suppliers', 'url' => \App\Core\Url::to('suppliers')], ['label' => $supplier['company_name']]],
            'id'             => $id,
            'supplier'       => $supplier,
            'activeTab'      => $activeTab,
            'categories'     => $categories,
            'licences'       => $licences,
            'audits'         => $audits,
            'invoices'       => $invoices,
            'invStatMap'     => $invStatMap,
            'invGrandTotal'  => $invGrandTotal,
            'invGrandCount'  => $invGrandCount,
            'actLogs'        => $actLogs,
            'dossier'        => $dossier,
            'partyCategories'=> $partyCategories,
            'linkedCustomer' => $linkedCustomer,
            'partyContacts'  => $partyContacts,
            'partyType'      => 'supplier',
            'partyId'        => $id,
            'nextStatuses'   => $model->allowedNextStatuses((string)$supplier['status'], $supplier),
            'verificationDocs' => $verificationDocs,
            'verificationStatus' => (string)($supplier['verification_status'] ?? 'draft'),
        ]);
    }

    public function verificationPackAction(): void
    {
        $this->requireAccess('suppliers', 'view');
        $id = (int)($_GET['id'] ?? 0);
        $model = new Supplier();
        $supplier = $model->find($id);
        if (!$supplier) {
            Session::flash('flash_error', 'Supplier not found.');
            $this->redirect('suppliers');
        }
        $this->markPackGenerated('supplier', $id);
        $data = $this->verificationPackData('supplier', $id, $supplier);
        $this->renderBare('partials/party_verification_pack', $data);
    }
}
