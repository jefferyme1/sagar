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

/**
 * CustomerController - GDP Compliance Portal Customer Master
 * (spec 04-customers-suppliers.md §4.1). Follows the same
 * index/add/edit/view + CSV export + soft delete-guard pattern
 * as ProductController/SupplierController.
 */
class CustomerController extends Controller
{
    use HandlesPartyVerification;

    public function indexAction(): void
    {
        $this->requireAccess('customers', 'view');
        $db = Database::connection();

        // ── Soft void / hard-delete guard ────────────────────────────────
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('customers', 'customers', 'Customer', 'customer', 'customer_name', 'customers', 'account_status');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled for customers. Use Void with a mandatory reason.');
            $this->redirect('customers');
        }

        $model = new Customer();

        // ── CSV Export ───────────────────────────────────────────────────
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('customers', 'export');
            $rows = $model->exportRows([
                'q'               => trim($_GET['q'] ?? ''),
                'approval_status' => trim($_GET['approval_status'] ?? ''),
                'account_status'  => trim($_GET['account_status'] ?? ''),
                'risk_rating'     => trim($_GET['risk_rating'] ?? ''),
            ]);

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="customers_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['ID', 'Customer Name', 'Type', 'Licence Number', 'Licence Expiry', 'Approval Status',
                'Risk Rating', 'City', 'Main Contact', 'Contact Phone', 'Order Email', 'Account Status',
                'Next Review Date']);
            foreach ($rows as $r) {
                fputcsv($fh, [
                    $r['id'], $r['customer_name'], $r['customer_type'] ?? '', $r['licence_number'] ?? '',
                    $r['licence_expiry_date'] ?? '', $r['approval_status'], $r['risk_rating'],
                    $r['city'] ?? '', $r['main_contact_name'] ?? '', $r['main_contact_phone'] ?? '',
                    $r['order_email'] ?? '', $r['account_status'], $r['next_review_date'] ?? '',
                ]);
            }
            fclose($fh);
            exit;
        }

        // ── Filters & Pagination ─────────────────────────────────────────
        $q               = trim($_GET['q'] ?? '');
        $approvalFilter  = trim($_GET['approval_status'] ?? '');
        $accountFilter   = trim($_GET['account_status'] ?? '');
        $riskFilter      = trim($_GET['risk_rating'] ?? '');
        $page            = max(1, (int)($_GET['page'] ?? 1));
        $perPage         = 20;

        $result = $model->paginate([
            'q'               => $q,
            'approval_status' => $approvalFilter,
            'account_status'  => $accountFilter,
            'risk_rating'     => $riskFilter,
        ], $page, $perPage);

        $pag    = paginate($result['total'], $perPage, $page, '');
        $offset = $pag['offset'];

        $this->render('customers/index', [
            'pageTitle'       => 'Customers',
            'breadcrumb'      => [['label' => 'Customers']],
            'customers'       => $result['rows'],
            'total'           => $result['total'],
            'q'               => $q,
            'approvalFilter'  => $approvalFilter,
            'accountFilter'   => $accountFilter,
            'riskFilter'      => $riskFilter,
            'page'            => $page,
            'perPage'         => $perPage,
            'pag'             => $pag,
            'offset'          => $offset,
        ]);
    }

        public function addAction(): void
    {
        $this->requireAccess('customers', 'create');
        $model = new Customer();
        $errors = [];
        $allCategories = $model->allCategories();
        $d = [
            'customer_name' => '', 'trading_name' => '', 'customer_type' => '',
            'company_reg_number' => '', 'vat_number' => '',
            'country' => 'United Kingdom', 'currency' => 'GBP',
            'registered_address' => '', 'trading_address' => '', 'address' => '',
            'city' => '', 'postcode' => '',
            'main_contact_name' => '', 'order_email' => '', 'main_contact_phone' => '',
            'accounts_email' => '', 'quality_recall_email' => '',
            'website' => '', 'customer_portal_link' => '', 'delivery_collection_contact' => '',
            'emergency_contact_name' => '', 'emergency_contact_phone' => '', 'emergency_contact_email' => '',
            'responsible_person_name' => '', 'responsible_person_email' => '', 'responsible_person_phone' => '',
            'qualified_person_name' => '', 'qualified_person_email' => '',
            'licence_details' => '', 'licence_number' => '', 'licence_expiry_date' => '',
            'wda_licence_number' => '', 'wda_expiry_date' => '', 'mhra_registration' => '',
            'gmp_certificate_number' => '', 'gmp_expiry_date' => '',
            'gdp_certificate_number' => '', 'gdp_expiry_date' => '',
            'specials_licence_number' => '', 'import_licence_number' => '', 'controlled_drugs_licence' => '',
            'eudragmdp_number' => '', 'iso_certifications' => '',
            'approval_status' => 'pending', 'risk_rating' => 'medium', 'risk_notes' => '',
            'nhs_customer' => '0', 'nhs_framework_ref' => '',
            'onboarding_date' => date('Y-m-d'),
            'bank_name' => '', 'bank_account_number' => '', 'bank_sort_code' => '',
            'payment_terms' => '30 days', 'default_payment_terms_code' => 'net_30',
            'payment_cycle' => 'invoice_plus_days', 'statement_day' => '1', 'credit_limit' => '',
            'account_status' => 'active', 'next_review_date' => '', 'notes' => '',
        ];
        $selectedCats = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['nhs_customer'] = isset($_POST['nhs_customer']) ? '1' : '0';
            $selectedCats = array_map('intval', $_POST['categories'] ?? []);

            if ($d['customer_name'] === '') $errors['customer_name'] = 'Customer / legal company name is required.';
            elseif ($model->nameExists($d['customer_name'])) $errors['customer_name'] = 'A customer with this name already exists.';
            if ($d['company_reg_number'] === '') $errors['company_reg_number'] = 'Companies House registration number is required.';
            if ($d['registered_address'] === '') $errors['registered_address'] = 'Registered address is required.';
            if ($d['city'] === '') $errors['city'] = 'City is required.';
            if ($d['postcode'] === '') $errors['postcode'] = 'Postcode is required.';
            if ($d['main_contact_name'] === '') $errors['main_contact_name'] = 'Contact name is required.';
            if ($d['order_email'] === '') $errors['order_email'] = 'Order email is required.';
            elseif (!filter_var($d['order_email'], FILTER_VALIDATE_EMAIL)) $errors['order_email'] = 'Please enter a valid email address.';
            if ($d['responsible_person_name'] === '') $errors['responsible_person_name'] = 'Responsible Person name is required under HMR 2012.';
            if (empty($selectedCats)) $errors['categories'] = 'Please select at least one partner category.';
            if (!in_array($d['approval_status'], ['pending','approved','suspended','rejected'], true)) $d['approval_status'] = 'pending';
            if (!in_array($d['risk_rating'], ['low','medium','high','critical'], true)) $d['risk_rating'] = 'medium';
            if (!isset(Customer::CREATE_STATUSES[$d['account_status'] ?? ''])) {
                $errors['account_status'] = 'New customers must start as Active or Inactive.';
                $d['account_status'] = 'active';
            }

            if (empty($errors)) {
                $term = PaymentTermHelper::details($d['default_payment_terms_code'] ?? $d['payment_terms']);
                $d['payment_terms'] = $term['label'];
                $d['default_payment_terms_code'] = $term['code'];
                $newId = $model->create($d, (int)Session::get('user_id'), $selectedCats);
                $model->saveDefaultPaymentTerms($newId, $term['code'], $term['label']);
                \App\Services\PartyCreditService::savePartyCycle('customers', $newId, $d);
                $model->saveTransportMeta($newId, [
                    'transport_arrangement' => $_POST['transport_arrangement'] ?? 'per_order',
                    'preferred_transport_provider_id' => $_POST['preferred_transport_provider_id'] ?? '',
                    'transport_ta_id' => $_POST['transport_ta_id'] ?? '',
                    'transport_notes' => $_POST['transport_notes'] ?? '',
                ]);
                $linkedSupplierId = (int)($_POST['linked_supplier_id'] ?? 0);
                if ($linkedSupplierId > 0) {
                    try { (new PartyCategory())->linkPartners($newId, $linkedSupplierId); } catch (\Throwable $e) {}
                }
                $this->logActivity('CREATE', 'Customers', "Created customer: {$d['customer_name']} (ID {$newId})", [
                    'record_id' => $newId, 'record_type' => 'customer',
                    'new_values' => array_merge($d, ['categories' => $selectedCats]),
                    'retention_flag' => 1,
                ]);
                Session::flash('flash_success', "Customer '{$d['customer_name']}' created successfully.");
                $this->redirect('customer_view', ['id' => $newId]);
            }
        }

        $this->render('customers/add', [
            'pageTitle' => 'Add Customer',
            'breadcrumb' => [['label' => 'Customers', 'url' => \App\Core\Url::to('customers')], ['label' => 'Add Customer']],
            'errors' => $errors,
            'd' => $d,
            'allCategories' => $allCategories,
            'selectedCats' => $selectedCats,
            'suppliers' => (new Supplier())->allForSelect(),
            'linkedSupplierId' => 0,
            'transportProviders' => $this->transportProviderOptions(),
            'technicalAgreements' => $this->technicalAgreementOptions(),
            'allowedStatuses' => array_keys(Customer::CREATE_STATUSES),
        ]);
    }

    public function editAction(): void
    {
        $this->requireAccess('customers', 'edit');
        $model = new Customer();
        $id = (int)($_GET['id'] ?? 0);
        $cust = $model->find($id);
        if (!$cust) {
            Session::flash('flash_error', 'Customer not found.');
            $this->redirect('customers');
        }
        if (($cust['account_status'] ?? '') === 'void') {
            Session::flash('flash_error', 'Cannot edit a voided customer.');
            $this->redirect('customer_view', ['id' => $id]);
        }

        $errors = [];
        $allCategories = $model->allCategories();
        $d = $cust;
        foreach ([
            'trading_name','company_reg_number','vat_number','currency','registered_address','trading_address',
            'emergency_contact_email','responsible_person_name','responsible_person_email','responsible_person_phone',
            'qualified_person_name','qualified_person_email','wda_licence_number','wda_expiry_date','mhra_registration',
            'gmp_certificate_number','gmp_expiry_date','gdp_certificate_number','gdp_expiry_date',
            'specials_licence_number','import_licence_number','controlled_drugs_licence','eudragmdp_number','iso_certifications',
            'bank_name','bank_account_number','bank_sort_code','payment_terms','credit_limit','risk_notes',
            'onboarding_date','nhs_customer','nhs_framework_ref','accounts_email','quality_recall_email',
            'customer_portal_link','delivery_collection_contact','customer_type','next_review_date'
        ] as $k) {
            if (!isset($d[$k])) $d[$k] = '';
        }
        $d['nhs_customer'] = (string)(int)($d['nhs_customer'] ?? 0);
        $d['payment_cycle'] = $cust['payment_cycle'] ?? 'invoice_plus_days';
        $d['statement_day'] = (string)($cust['statement_day'] ?? '1');
        $selectedCats = $model->currentCategoryIds($id);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                if (in_array($k, ['id','created_at','updated_at','created_by','linked_supplier_id'], true)) continue;
                $d[$k] = trim($_POST[$k] ?? ($d[$k] ?? ''));
            }
            $d['nhs_customer'] = isset($_POST['nhs_customer']) ? '1' : '0';
            $selectedCats = array_map('intval', $_POST['categories'] ?? []);

            if ($d['customer_name'] === '') $errors['customer_name'] = 'Customer / legal company name is required.';
            elseif ($d['customer_name'] !== $cust['customer_name'] && $model->nameExists($d['customer_name'], $id)) $errors['customer_name'] = 'A customer with this name already exists.';
            if ($d['company_reg_number'] === '') $errors['company_reg_number'] = 'Companies House registration number is required.';
            if ($d['registered_address'] === '') $errors['registered_address'] = 'Registered address is required.';
            if ($d['city'] === '') $errors['city'] = 'City is required.';
            if ($d['postcode'] === '') $errors['postcode'] = 'Postcode is required.';
            if ($d['main_contact_name'] === '') $errors['main_contact_name'] = 'Contact name is required.';
            if ($d['order_email'] === '') $errors['order_email'] = 'Order email is required.';
            elseif (!filter_var($d['order_email'], FILTER_VALIDATE_EMAIL)) $errors['order_email'] = 'Please enter a valid email address.';
            if ($d['responsible_person_name'] === '') $errors['responsible_person_name'] = 'Responsible Person name is required under HMR 2012.';
            if (empty($selectedCats)) $errors['categories'] = 'Please select at least one partner category.';

            $newStatus = (string)($d['account_status'] ?? $cust['account_status']);
            if (!$model->isAllowedStatusChange((string)$cust['account_status'], $newStatus, $cust)) {
                $errors['account_status'] = 'Illegal status jump. Use Advance status on the view.';
                $d['account_status'] = $cust['account_status'];
            }

            if (empty($errors)) {
                $term = PaymentTermHelper::details($d['default_payment_terms_code'] ?? $d['payment_terms']);
                $d['payment_terms'] = $term['label'];
                $d['default_payment_terms_code'] = $term['code'];
                $model->update($id, $d, $selectedCats);
                $model->saveDefaultPaymentTerms($id, $term['code'], $term['label']);
                \App\Services\PartyCreditService::savePartyCycle('customers', $id, $d);
                $model->saveTransportMeta($id, [
                    'transport_arrangement' => $_POST['transport_arrangement'] ?? 'per_order',
                    'preferred_transport_provider_id' => $_POST['preferred_transport_provider_id'] ?? '',
                    'transport_ta_id' => $_POST['transport_ta_id'] ?? '',
                    'transport_notes' => $_POST['transport_notes'] ?? '',
                ]);
                $linkedSupplierId = (int)($_POST['linked_supplier_id'] ?? 0) ?: null;
                try {
                    $pc = new PartyCategory();
                    if ($linkedSupplierId) $pc->linkPartners($id, $linkedSupplierId);
                    else $model->clearPartnerLink($id);
                } catch (\Throwable $e) {}

                $this->logActivity('UPDATE', 'Customers', "Updated customer: {$d['customer_name']} (ID {$id})", [
                    'record_id' => $id, 'record_type' => 'customer',
                    'old_values' => $cust, 'new_values' => array_merge($d, ['categories' => $selectedCats]),
                    'retention_flag' => 1,
                ]);
                Session::flash('flash_success', "Customer '{$d['customer_name']}' updated.");
                $this->redirect('customer_view', ['id' => $id]);
            }
        }

        $this->render('customers/edit', [
            'pageTitle' => 'Edit Customer',
            'breadcrumb' => [
                ['label' => 'Customers', 'url' => \App\Core\Url::to('customers')],
                ['label' => $cust['customer_name'], 'url' => \App\Core\Url::to('customer_view', ['id' => $id])],
                ['label' => 'Edit'],
            ],
            'id' => $id,
            'cust' => $cust,
            'errors' => $errors,
            'd' => $d,
            'allCategories' => $allCategories,
            'selectedCats' => $selectedCats,
            'suppliers' => (new Supplier())->allForSelect(),
            'linkedSupplierId' => (int)($cust['linked_supplier_id'] ?? 0),
            'transportProviders' => $this->transportProviderOptions(),
            'technicalAgreements' => $this->technicalAgreementOptions(),
            'allowedStatuses' => array_unique(array_merge(
                [(string)$cust['account_status']],
                $model->allowedNextStatuses((string)$cust['account_status'], $cust)
            )),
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
        $this->requireAccess('customers', 'view');
        $model = new Customer();

        $id = (int)($_GET['id'] ?? 0);
        $cust = $model->find($id);
        if (!$cust) {
            Session::flash('flash_error', 'Customer not found.');
            $this->redirect('customers');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->requireAccess('customers', 'edit');
            $this->verifyCsrf();
            $to = trim((string)$_POST['advance_status']);
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                $this->logActivity('UPDATE', 'Customers', "Advanced customer {$cust['customer_name']} {$result['from']} → {$result['to']}", [
                    'record_id' => $id,
                    'record_type' => 'customer',
                    'old_values' => ['account_status' => $result['from']],
                    'new_values' => ['account_status' => $result['to']],
                    'retention_flag' => 1,
                ]);
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('customer_view', ['id' => $id]);
        }

        if ($this->handleVerificationPost('customer', $id, 'customer_view')) {
            return;
        }

        $licenceExpiringSoon = false;
        $licenceExpired = false;
        if (!empty($cust['licence_expiry_date'])) {
            $daysToExpiry = (strtotime($cust['licence_expiry_date']) - time()) / 86400;
            $licenceExpired = $daysToExpiry < 0;
            $licenceExpiringSoon = !$licenceExpired && $daysToExpiry <= 60;
        }

        $dossier = null;
        $partyCategories = [];
        $linkedSupplier = null;
        try {
            $qm = new Qualification();
            $dossier = $qm->approvedForCustomer($id);
            if (!$dossier) {
                // Latest dossier of any status for this customer
                foreach ($qm->rows(['type' => 'customer']) as $r) {
                    if ((int)($r['customer_id'] ?? 0) === $id) {
                        $dossier = $r;
                        break;
                    }
                }
            }
            $pc = new PartyCategory();
            $ids = $pc->customerCategoryIds($id);
            foreach ($pc->all(false) as $c) {
                if (in_array((int)$c['id'], $ids, true)) {
                    $partyCategories[] = $c;
                }
            }
            if (!empty($cust['linked_supplier_id'])) {
                $linkedSupplier = (new Supplier())->find((int)$cust['linked_supplier_id']);
            }
        } catch (\Throwable $e) {
        }

        $partyContacts = [];
        try {
            $partyContacts = (new \App\Models\PartyContact())->forParty('customer', $id);
        } catch (\Throwable $e) {
        }

        $verificationDocs = [];
        try {
            $verificationDocs = (new PartyVerificationDocument())->forParty('customer', $id);
        } catch (\Throwable $e) {
        }

        $creditExposure = \App\Services\PartyCreditService::customerExposure($id);

        $this->render('customers/view', [
            'pageTitle'            => $cust['customer_name'],
            'breadcrumb'           => [['label' => 'Customers', 'url' => \App\Core\Url::to('customers')], ['label' => $cust['customer_name']]],
            'id'                   => $id,
            'cust'                 => $cust,
            'licenceExpiringSoon'  => $licenceExpiringSoon,
            'licenceExpired'       => $licenceExpired,
            'dossier'              => $dossier,
            'partyCategories'      => $partyCategories,
            'linkedSupplier'       => $linkedSupplier,
            'customerInvoices'     => $model->invoicesFor($id),
            'partyContacts'        => $partyContacts,
            'partyType'            => 'customer',
            'partyId'              => $id,
            'nextStatuses'          => $model->allowedNextStatuses((string)($cust['account_status'] ?? 'active'), $cust),
            'verificationDocs'     => $verificationDocs,
            'verificationStatus'   => (string)($cust['verification_status'] ?? 'draft'),
            'creditExposure'       => $creditExposure,
        ]);
    }

    public function verificationPackAction(): void
    {
        $this->requireAccess('customers', 'view');
        $id = (int)($_GET['id'] ?? 0);
        $model = new Customer();
        $cust = $model->find($id);
        if (!$cust) {
            Session::flash('flash_error', 'Customer not found.');
            $this->redirect('customers');
        }
        $this->markPackGenerated('customer', $id);
        $data = $this->verificationPackData('customer', $id, $cust);
        $this->renderBare('partials/party_verification_pack', $data);
    }
}
