<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Models\Product;
use App\Services\Gs1Parser;

class ProductController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('products', 'view');
        $db = Database::connection();

        // ── Soft void / hard-delete guard ────────────────────────────────
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('products', 'products', 'Product', 'product', 'name', 'products');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled for products. Use Void with a mandatory reason.');
            $this->redirect('products');
        }

        $model = new Product();

        // ── CSV Export ───────────────────────────────────────────────────
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('products', 'export');
            $rows = $model->exportRows([
                'q'           => trim($_GET['q'] ?? ''),
                'category'    => trim($_GET['category'] ?? ''),
                'supplier_id' => (int)($_GET['supplier_id'] ?? 0),
            ]);

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="products_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['ID', 'Name', 'Generic Name', 'Brand', 'Manufacturer', 'Category', 'SKU', 'Supplier',
                'Available (batches)', 'Reorder Level', 'Cost Price', 'Selling Price', 'VAT %', 'Status',
                'Controlled Schedule', 'Cold Chain', 'Licence Number']);
            foreach ($rows as $r) {
                fputcsv($fh, [
                    $r['id'], $r['name'], $r['generic_name'] ?? '', $r['brand'] ?? '', $r['manufacturer'] ?? '',
                    $r['category'], $r['sku'] ?? '', $r['supplier_name'] ?? '',
                    $r['available_qty'] ?? 0, $r['reorder_level'], $r['cost_price'], $r['selling_price'], $r['vat_rate'],
                    $r['status'], $r['controlled_drug_schedule'], $r['cold_chain_required'] ? 'Yes' : 'No',
                    $r['licence_number'] ?? '',
                ]);
            }
            fclose($fh);
            exit;
        }

        // ── Filters & Pagination ─────────────────────────────────────────
        $q            = trim($_GET['q'] ?? '');
        $catFilter    = trim($_GET['category'] ?? '');
        $supFilter    = (int)($_GET['supplier_id'] ?? 0);
        $statusFilter = trim($_GET['status'] ?? '');
        $page         = max(1, (int)($_GET['page'] ?? 1));
        $perPage      = 20;

        $result = $model->paginate([
            'q'           => $q,
            'category'    => $catFilter,
            'supplier_id' => $supFilter,
            'status'      => $statusFilter,
        ], $page, $perPage);

        $pag    = paginate($result['total'], $perPage, $page, '');
        $offset = $pag['offset'];

        $suppliers = $model->activeSuppliers();

        $this->render('products/index', [
            'pageTitle'    => 'Products',
            'breadcrumb'   => [['label' => 'Products']],
            'products'     => $result['rows'],
            'total'        => $result['total'],
            'suppliers'    => $suppliers,
            'q'            => $q,
            'catFilter'    => $catFilter,
            'supFilter'    => $supFilter,
            'statusFilter' => $statusFilter,
            'page'         => $page,
            'perPage'      => $perPage,
            'pag'          => $pag,
            'offset'       => $offset,
        ]);
    }

    public function addAction(): void
    {
        $this->requireAccess('products', 'create');
        $model = new Product();
        $errors = [];
        $suppliers = $model->activeSuppliers();

        $d = [
            'name' => '', 'generic_name' => '', 'brand' => '', 'manufacturer' => '', 'category' => 'tablet',
            'form' => '', 'strength' => '', 'unit' => 'each', 'pack_size' => '', 'sku' => '', 'barcode' => '', 'supplier_id' => '',
            'reorder_level' => 0, 'reorder_quantity' => 0, 'max_stock' => '',
            'cost_price' => 0, 'selling_price' => 0, 'vat_rate' => 20,
            'licence_number' => '', 'controlled_drug_schedule' => 'none',
            'refrigeration_required' => 0, 'cold_chain_required' => 0,
            'storage_profile_id' => '',
            'min_temp_celsius' => '', 'max_temp_celsius' => '',
            'status' => 'active', 'last_batch_number' => '', 'last_expiry_date' => '',
        ];
        // Prefill barcode/GTIN when arriving from pack-scan “create/link product” link.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $preBarcode = trim((string)($_GET['barcode'] ?? ''));
            if ($preBarcode !== '') {
                $d['barcode'] = $preBarcode;
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();

            foreach (array_keys($d) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['refrigeration_required'] = isset($_POST['refrigeration_required']) ? 1 : 0;
            $d['cold_chain_required']    = isset($_POST['cold_chain_required']) ? 1 : 0;

            if (!$d['name'])     $errors['name']     = 'Product name is required.';
            if (!$d['category']) $errors['category'] = 'Category is required.';
            if ($d['sku'] !== '' && $model->skuExists($d['sku'])) {
                $errors['sku'] = 'SKU already exists.';
            }
            $d['barcode'] = $this->normalizeProductBarcode((string)($d['barcode'] ?? ''));
            if ($d['barcode'] !== '' && $model->barcodeExists($d['barcode'])) {
                $errors['barcode'] = 'Barcode already exists on another product.';
            }
            if (!isset(Product::CREATE_STATUSES[$d['status'] ?? ''])) {
                $errors['status'] = 'New products must start as Active or Inactive.';
                $d['status'] = 'active';
            }
            $packErr = Product::validatePackSize($d['pack_size'] ?? '');
            if ($packErr !== null) {
                $errors['pack_size'] = $packErr;
            }
            $d['pack_size'] = Product::nullablePackSize($d['pack_size'] ?? '') ?? '';
            $this->validateStorageProfile($d, $errors);

            if (empty($errors)) {
                $newId = $model->create($d, (int)Session::get('user_id'));

                $this->logActivity('CREATE', 'Products', "Created product: {$d['name']} (ID {$newId})", [
                    'record_id'      => $newId,
                    'record_type'    => 'product',
                    'new_values'     => $d,
                    'retention_flag' => 1,
                ]);
                Session::flash('flash_success', "Product '{$d['name']}' created successfully.");
                $this->redirect('product_view', ['id' => $newId]);
            }
        }

        $storageProfiles = (new \App\Models\StorageProfile())->all();
        $this->render('products/add', [
            'pageTitle'  => 'Add Product',
            'breadcrumb' => [['label' => 'Products', 'url' => \App\Core\Url::to('products')], ['label' => 'Add Product']],
            'errors'     => $errors,
            'd'          => $d,
            'suppliers'  => $suppliers,
            'storageProfiles' => $storageProfiles,
            'allowedStatuses' => array_keys(Product::CREATE_STATUSES),
        ]);
    }

    public function editAction(): void
    {
        $this->requireAccess('products', 'edit');
        $model = new Product();

        $id = (int)($_GET['id'] ?? 0);
        $prod = $model->find($id);
        if (!$prod) {
            Session::flash('flash_error', 'Product not found.');
            $this->redirect('products');
        }
        if (($prod['status'] ?? '') === 'void') {
            Session::flash('flash_error', 'Cannot edit a voided product.');
            $this->redirect('product_view', ['id' => $id]);
        }

        $suppliers = $model->activeSuppliers();
        $errors = [];
        $d = $prod;
        $old = $prod;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();

            foreach (['name', 'generic_name', 'brand', 'manufacturer', 'category', 'form', 'strength', 'unit', 'pack_size',
                'sku', 'barcode', 'supplier_id', 'reorder_level', 'reorder_quantity', 'max_stock',
                'cost_price', 'selling_price', 'vat_rate', 'licence_number', 'controlled_drug_schedule',
                'storage_profile_id', 'min_temp_celsius', 'max_temp_celsius', 'status', 'last_batch_number', 'last_expiry_date'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['refrigeration_required'] = isset($_POST['refrigeration_required']) ? 1 : 0;
            $d['cold_chain_required']    = isset($_POST['cold_chain_required']) ? 1 : 0;

            if (!$d['name']) $errors['name'] = 'Product name required.';
            if ($d['sku'] !== '' && $d['sku'] !== $prod['sku'] && $model->skuExists($d['sku'], $id)) {
                $errors['sku'] = 'SKU already in use.';
            }
            $d['barcode'] = $this->normalizeProductBarcode((string)($d['barcode'] ?? ''));
            if ($d['barcode'] !== '' && $model->barcodeExists($d['barcode'], $id)) {
                $errors['barcode'] = 'Barcode already exists on another product.';
            }
            $packErr = Product::validatePackSize($d['pack_size'] ?? '');
            if ($packErr !== null) {
                $errors['pack_size'] = $packErr;
            }
            $d['pack_size'] = Product::nullablePackSize($d['pack_size'] ?? '') ?? '';
            $newStatus = (string)($d['status'] ?? $old['status']);
            if (!$model->isAllowedStatusChange((string)$old['status'], $newStatus, $old)) {
                $errors['status'] = 'Illegal status jump. Use Advance status on the view.';
                $d['status'] = $old['status'];
            }
            $this->validateStorageProfile($d, $errors);

            if (empty($errors)) {
                $model->update($id, $d);

                $this->logActivity('UPDATE', 'Products', "Updated product: {$d['name']} (ID {$id})", [
                    'record_id'      => $id,
                    'record_type'    => 'product',
                    'old_values'     => $prod,
                    'new_values'     => $d,
                    'retention_flag' => 1,
                ]);
                Session::flash('flash_success', "Product '{$d['name']}' updated.");
                $this->redirect('product_view', ['id' => $id]);
            }
        }

        $allowedStatuses = array_unique(array_merge(
            [(string)$old['status']],
            $model->allowedNextStatuses((string)$old['status'], $old)
        ));

        $storageProfiles = (new \App\Models\StorageProfile())->all();
        $this->render('products/edit', [
            'pageTitle'  => 'Edit Product',
            'breadcrumb' => [
                ['label' => 'Products', 'url' => \App\Core\Url::to('products')],
                ['label' => $prod['name'], 'url' => \App\Core\Url::to('product_view', ['id' => $id])],
                ['label' => 'Edit'],
            ],
            'id'         => $id,
            'prod'       => $prod,
            'errors'     => $errors,
            'd'          => $d,
            'suppliers'  => $suppliers,
            'storageProfiles' => $storageProfiles,
            'allowedStatuses' => $allowedStatuses,
        ]);
    }

    public function viewAction(): void
    {
        $this->requireAccess('products', 'view');
        $model = new Product();

        $id = (int)($_GET['id'] ?? 0);
        $prod = $model->findWithSupplier($id);
        if (!$prod) {
            Session::flash('flash_error', 'Product not found.');
            $this->redirect('products');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->requireAccess('products', 'edit');
            $this->verifyCsrf();
            $to = trim((string)$_POST['advance_status']);
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                $this->logActivity('UPDATE', 'Products', "Advanced product {$prod['name']} {$result['from']} → {$result['to']}", [
                    'record_id' => $id,
                    'record_type' => 'product',
                    'old_values' => ['status' => $result['from']],
                    'new_values' => ['status' => $result['to']],
                    'retention_flag' => 1,
                ]);
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('product_view', ['id' => $id]);
        }

        $isLow = ($prod['available_qty'] > 0 && $prod['available_qty'] <= $prod['reorder_level']);
        $isOut = ((float)$prod['available_qty'] == 0.0);

        $this->render('products/view', [
            'pageTitle'  => $prod['name'],
            'breadcrumb' => [['label' => 'Products', 'url' => \App\Core\Url::to('products')], ['label' => $prod['name']]],
            'id'         => $id,
            'prod'       => $prod,
            'isLow'      => $isLow,
            'isOut'      => $isOut,
            'nextStatuses' => $model->allowedNextStatuses((string)$prod['status'], $prod),
        ]);
    }

    public function suggestAction(): void
    {
        $this->requireLogin();
        $q = trim($_GET['q'] ?? '');
        $model = new Product();
        $rows = $model->suggest($q, 15);
        $out = [];
        foreach ($rows as $r) {
            $label = $r['name'];
            if (!empty($r['sku'])) {
                $label .= ' [' . $r['sku'] . ']';
            }
            $avail = (float)($r['available_qty'] ?? 0);
            $out[] = [
                'id' => (int)$r['id'],
                'name' => $r['name'],
                'sku' => $r['sku'] ?? '',
                'form' => $r['form'] ?? '',
                'strength' => $r['strength'] ?? '',
                'pack_size' => $r['pack_size'] ?? '',
                'label' => $label,
                'cost_price' => (float)($r['cost_price'] ?? 0),
                'selling_price' => (float)($r['selling_price'] ?? 0),
                'vat_rate' => (float)($r['vat_rate'] ?? 20),
                'available_qty' => $avail,
                // Compat for older JS labels — value is batch-derived, not products.current_stock
                'current_stock' => $avail,
            ];
        }
        $this->json($out);
    }

    /** Storage Profile is required for Product Master (Phase 1r). */
    private function validateStorageProfile(array $d, array &$errors): void
    {
        $pid = (int)($d['storage_profile_id'] ?? 0);
        if ($pid <= 0) {
            $errors['storage_profile_id'] = 'Storage profile is required.';
            return;
        }
        $sp = (new \App\Models\StorageProfile())->find($pid);
        if (!$sp || ($sp['status'] ?? '') !== 'active') {
            $errors['storage_profile_id'] = 'Select an active storage profile.';
        }
    }

    /** Normalise EAN/GTIN barcodes; leave non-numeric codes unchanged. */
    private function normalizeProductBarcode(string $barcode): string
    {
        $barcode = trim($barcode);
        if ($barcode === '') {
            return '';
        }
        $digits = preg_replace('/\D+/', '', $barcode) ?? '';
        if ($digits !== '' && strlen($digits) >= 8 && strlen($digits) <= 14) {
            return Gs1Parser::normalizeGtin($digits);
        }
        return $barcode;
    }
}
