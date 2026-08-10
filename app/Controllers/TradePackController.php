<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Helpers\UploadHelper;
use App\Models\TradePack;
use App\Services\AuditService;

/**
 * Historic Trade Packs — one customer deal archive with 1..N supplier docs,
 * payment/collection, and batch lines with pharmacy/wholesale qty split.
 * Archive only: does not create live stock, SI, CI, or transfers.
 */
class TradePackController extends Controller
{
    public function indexAction(): void
    {
        $this->requirePackAccess('view');
        $m = new TradePack();
        $q = trim((string)($_GET['q'] ?? ''));
        $siteFilter = \App\Helpers\Auth::resolveListSiteFilter(
            array_key_exists('site_id', $_GET) ? (string)$_GET['site_id'] : null
        );
        if ($siteFilter['denied'] && $siteFilter['message']) {
            Session::flash('flash_error', $siteFilter['message']);
        }
        $rows = [];
        try {
            $rows = $m->rows([
                'q' => $q,
                'site_id' => $siteFilter['site_id'],
                'all_sites' => $siteFilter['all_sites'],
            ]);
        } catch (\PDOException $e) {
            // Missing migration (e.g. trade_packs table) — do not white-screen the portal.
            Session::flash(
                'flash_error',
                'Trade Packs is not installed on this database yet. Run migrations 296–298 (historic trade pack SQL), then refresh.'
            );
            $rows = [];
        }
        $this->render('trade_packs/index', [
            'pageTitle' => 'Trade Packs',
            'breadcrumb' => [['label' => 'Trade Packs']],
            'rows' => $rows,
            'q' => $q,
            'siteId' => $siteFilter['filter_value'],
            'canListAllSites' => \App\Helpers\Auth::canListAllSites(),
            'sites' => $this->sites(),
        ]);
    }

    public function addAction(): void
    {
        $this->form();
    }

    public function viewAction(): void
    {
        $this->requirePackAccess('view');
        $m = new TradePack();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->find($id);
        if (!$row) {
            Session::flash('flash_error', 'Trade pack not found.');
            $this->redirect('trade_packs');
        }
        $this->assertSite($row);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->requirePackAccess('void');
            $this->verifyCsrf();
            $res = $m->void($id, trim((string)($_POST['void_reason'] ?? '')), (int)Session::get('user_id'));
            Session::flash($res['ok'] ? 'flash_success' : 'flash_error', $res['ok'] ? 'Trade pack voided (record retained).' : ($res['message'] ?? 'Void failed'));
            $this->redirect('trade_pack_view', ['id' => $id]);
        }

        $this->render('trade_packs/view', [
            'pageTitle' => $row['pack_number'],
            'breadcrumb' => [
                ['label' => 'Trade Packs', 'url' => \App\Core\Url::to('trade_packs')],
                ['label' => $row['pack_number']],
            ],
            'row' => $row,
            'supplierDocs' => $m->supplierDocs($id),
            'lines' => $m->lines($id),
            'paymentStatuses' => TradePack::PAYMENT_STATUSES,
            'supplierDocTypes' => TradePack::SUPPLIER_DOC_TYPES,
        ]);
    }

    private function form(): void
    {
        $this->requirePackAccess('create');
        $m = new TradePack();
        $errors = [];
        $d = [
            'title' => '',
            'customer_id' => '',
            'customer_name' => '',
            'customer_invoice_number' => '',
            'customer_invoice_date' => date('Y-m-d'),
            'customer_invoice_amount' => '',
            'payment_status' => 'unknown',
            'payment_date' => '',
            'payment_note' => '',
            'collection_date' => '',
            'collected_by' => '',
            'collection_ref' => '',
            'collection_note' => '',
            'site_id' => \App\Helpers\Auth::primarySiteId() ? (string)\App\Helpers\Auth::primarySiteId() : '',
            'summary' => '',
            'source_note' => 'Historic trade pack — paper/offline archive (no live stock posting).',
        ];
        $supplierDocs = [[
            'doc_type' => 'supplier_invoice', 'supplier_id' => '', 'supplier_name' => '',
            'invoice_number' => '', 'invoice_date' => '', 'amount' => '',
            'payment_status' => 'unknown', 'payment_date' => '', 'notes' => '',
            'file_path' => '', 'original_filename' => '',
            'lines' => [[
                'product_id' => '', 'product_name' => '', 'batch_number' => '', 'expiry_date' => '',
                'quantity' => '', 'pharmacy_use_qty' => '0', 'unit' => 'pack', 'notes' => '',
            ]],
        ]];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                if (array_key_exists($k, $_POST)) {
                    $d[$k] = is_string($_POST[$k]) ? trim($_POST[$k]) : $_POST[$k];
                }
            }
            $supplierDocs = $this->parseSupplierDocsPost();
            // $lines built after supplier name fill / uploads

            if ($d['title'] === '') {
                $custLabel = $d['customer_name'] ?: 'Customer';
                $ref = $d['customer_invoice_number'] ?: date('Y-m-d');
                $d['title'] = 'Trade pack — ' . $custLabel . ' — ' . $ref;
            }
            if ($d['customer_id'] === '' && $d['customer_name'] === '') {
                $errors['customer_id'] = 'Select a customer or enter a customer name.';
            }
            if ($d['customer_invoice_number'] === '' && empty($_FILES['customer_invoice_file']['name'])) {
                $errors['customer_invoice_number'] = 'Enter the customer invoice number and/or upload the invoice PDF.';
            }
            if (!isset(TradePack::PAYMENT_STATUSES[$d['payment_status']])) {
                $d['payment_status'] = 'unknown';
            }

            $ciUpload = UploadHelper::store('customer_invoice_file', 'trade_packs', [
                'allowed_extensions' => array_merge(UploadHelper::DOCUMENT_EXTENSIONS, UploadHelper::IMAGE_EXTENSIONS),
                'prefix' => 'TRADE_PACK_CI',
            ]);
            if ($ciUpload['error']) {
                $errors['customer_invoice_file'] = $ciUpload['error'];
            } elseif ($ciUpload['path']) {
                $d['customer_invoice_file'] = $ciUpload['path'];
                $d['customer_invoice_filename'] = $ciUpload['original_name'];
            }

            $podUpload = UploadHelper::store('pod_file', 'trade_packs', [
                'allowed_extensions' => array_merge(UploadHelper::DOCUMENT_EXTENSIONS, UploadHelper::IMAGE_EXTENSIONS),
                'prefix' => 'TRADE_PACK_POD',
            ]);
            if ($podUpload['error']) {
                $errors['pod_file'] = $podUpload['error'];
            } elseif ($podUpload['path']) {
                $d['pod_file'] = $podUpload['path'];
                $d['pod_filename'] = $podUpload['original_name'];
            }

            foreach ($supplierDocs as $i => &$doc) {
                $up = $this->storeIndexedFile('supplier_file', $i, 'trade_packs', 'TRADE_PACK_SI');
                if ($up['error']) {
                    $errors['supplier_file_' . $i] = $up['error'];
                } elseif ($up['path']) {
                    $doc['file_path'] = $up['path'];
                    $doc['original_filename'] = $up['original_name'];
                }
                if (!isset(TradePack::SUPPLIER_DOC_TYPES[$doc['doc_type']])) {
                    $doc['doc_type'] = 'supplier_invoice';
                }
                if (!isset(TradePack::PAYMENT_STATUSES[$doc['payment_status']])) {
                    $doc['payment_status'] = 'unknown';
                }
            }
            unset($doc);

            if ($d['customer_id'] !== '' && $d['customer_name'] === '') {
                foreach ($this->customers() as $c) {
                    if ((int)$c['id'] === (int)$d['customer_id']) {
                        $d['customer_name'] = $c['name'];
                        break;
                    }
                }
            }
            foreach ($supplierDocs as &$doc) {
                if (!empty($doc['supplier_id']) && trim((string)$doc['supplier_name']) === '') {
                    foreach ($this->suppliers() as $s) {
                        if ((int)$s['id'] === (int)$doc['supplier_id']) {
                            $doc['supplier_name'] = $s['name'];
                            break;
                        }
                    }
                }
            }
            unset($doc);

            $keptDocs = [];
            $sort = 0;
            foreach ($supplierDocs as $doc) {
                $hasDoc = trim((string)($doc['supplier_name'] ?? '')) !== ''
                    || trim((string)($doc['invoice_number'] ?? '')) !== ''
                    || !empty($doc['supplier_id'])
                    || !empty($doc['file_path'])
                    || ($doc['amount'] ?? '') !== '';
                $hasAnyLine = false;
                foreach ($doc['lines'] ?? [] as $ln) {
                    if (trim((string)($ln['product_name'] ?? '')) !== ''
                        || trim((string)($ln['batch_number'] ?? '')) !== ''
                        || !empty($ln['product_id'])
                        || ($ln['quantity'] ?? '') !== '') {
                        $hasAnyLine = true;
                        break;
                    }
                }
                if (!$hasDoc && !$hasAnyLine) {
                    continue;
                }
                $sort++;
                $doc['_sort'] = $sort;
                $keptDocs[] = $doc;
            }
            $supplierDocs = $keptDocs !== [] ? $keptDocs : $supplierDocs;
            $lines = $this->flattenSupplierLines($supplierDocs);

            if (empty($errors)) {
                try {
                    $id = $m->create($d, $supplierDocs, $lines, (int)Session::get('user_id'));
                    AuditService::record('CREATE', 'Trade Packs', 'Created trade pack ' . ($m->find($id)['pack_number'] ?? $id), [
                        'record_id' => $id,
                        'record_type' => 'trade_pack',
                        'retention_flag' => 1,
                    ]);
                    Session::flash('flash_success', 'Trade pack saved. Archive only — no live stock was posted.');
                    $this->redirect('trade_pack_view', ['id' => $id]);
                } catch (\Throwable $e) {
                    $errors['db'] = 'Could not save trade pack. Ensure migration 296 has been run. ' . $e->getMessage();
                }
            }
        }

        $this->render('trade_packs/form', [
            'pageTitle' => 'Add trade pack',
            'breadcrumb' => [
                ['label' => 'Trade Packs', 'url' => \App\Core\Url::to('trade_packs')],
                ['label' => 'Add'],
            ],
            'd' => $d,
            'supplierDocs' => $supplierDocs,
            'errors' => $errors,
            'paymentStatuses' => TradePack::PAYMENT_STATUSES,
            'supplierDocTypes' => TradePack::SUPPLIER_DOC_TYPES,
            'sites' => $this->sites(),
            'customers' => $this->customers(),
            'suppliers' => $this->suppliers(),
            'products' => $this->products(),
        ]);
    }

    /** @return list<array<string,mixed>> */
    private function parseSupplierDocsPost(): array
    {
        $types = $_POST['sup_doc_type'] ?? [];
        if (!is_array($types)) {
            return [];
        }
        $out = [];
        $n = count($types);
        for ($i = 0; $i < $n; $i++) {
            $out[] = [
                'doc_type' => trim((string)($types[$i] ?? 'supplier_invoice')),
                'supplier_id' => trim((string)($_POST['sup_supplier_id'][$i] ?? '')),
                'supplier_name' => trim((string)($_POST['sup_supplier_name'][$i] ?? '')),
                'invoice_number' => trim((string)($_POST['sup_invoice_number'][$i] ?? '')),
                'invoice_date' => trim((string)($_POST['sup_invoice_date'][$i] ?? '')),
                'amount' => trim((string)($_POST['sup_amount'][$i] ?? '')),
                'payment_status' => trim((string)($_POST['sup_payment_status'][$i] ?? 'unknown')),
                'payment_date' => trim((string)($_POST['sup_payment_date'][$i] ?? '')),
                'notes' => trim((string)($_POST['sup_notes'][$i] ?? '')),
                'file_path' => '',
                'original_filename' => '',
                'lines' => $this->parseLinesForSupplier($i),
            ];
        }
        return $out !== [] ? $out : [[
            'doc_type' => 'supplier_invoice', 'supplier_id' => '', 'supplier_name' => '',
            'invoice_number' => '', 'invoice_date' => '', 'amount' => '',
            'payment_status' => 'unknown', 'payment_date' => '', 'notes' => '',
            'file_path' => '', 'original_filename' => '',
            'lines' => [[
                'product_id' => '', 'product_name' => '', 'batch_number' => '', 'expiry_date' => '',
                'quantity' => '', 'pharmacy_use_qty' => '0', 'unit' => 'pack', 'notes' => '',
            ]],
        ]];
    }

    /** @return list<array<string,mixed>> */
    private function parseLinesForSupplier(int $supIndex): array
    {
        $names = $_POST['sup_line_product_name'][$supIndex] ?? [];
        if (!is_array($names)) {
            return [[
                'product_id' => '', 'product_name' => '', 'batch_number' => '', 'expiry_date' => '',
                'quantity' => '', 'pharmacy_use_qty' => '0', 'unit' => 'pack', 'notes' => '',
            ]];
        }
        $out = [];
        $n = count($names);
        for ($i = 0; $i < $n; $i++) {
            $rawExpiry = trim((string)($_POST['sup_line_expiry_date'][$supIndex][$i] ?? ''));
            $out[] = [
                'product_id' => (int)($_POST['sup_line_product_id'][$supIndex][$i] ?? 0),
                'product_name' => trim((string)($_POST['sup_line_product_name'][$supIndex][$i] ?? '')),
                'batch_number' => trim((string)($_POST['sup_line_batch_number'][$supIndex][$i] ?? '')),
                'expiry_date' => $rawExpiry,
                'quantity' => trim((string)($_POST['sup_line_quantity'][$supIndex][$i] ?? '')),
                'pharmacy_use_qty' => trim((string)($_POST['sup_line_pharmacy_use_qty'][$supIndex][$i] ?? '0')),
                'unit' => trim((string)($_POST['sup_line_unit'][$supIndex][$i] ?? '')),
                'notes' => trim((string)($_POST['sup_line_notes'][$supIndex][$i] ?? '')),
            ];
        }
        return $out !== [] ? $out : [[
            'product_id' => '', 'product_name' => '', 'batch_number' => '', 'expiry_date' => '',
            'quantity' => '', 'pharmacy_use_qty' => '0', 'unit' => 'pack', 'notes' => '',
        ]];
    }

    /**
     * Flatten nested supplier lines and stamp supplier_sort_order (1-based).
     * Prefers doc['_sort'] when set by the controller keep-filter.
     * @param list<array<string,mixed>> $supplierDocs
     * @return list<array<string,mixed>>
     */
    private function flattenSupplierLines(array $supplierDocs): array
    {
        $flat = [];
        $sort = 0;
        foreach ($supplierDocs as $doc) {
            $sort = isset($doc['_sort']) ? (int)$doc['_sort'] : ($sort + 1);
            foreach ($doc['lines'] ?? [] as $ln) {
                $ln['supplier_sort_order'] = $sort;
                $flat[] = $ln;
            }
        }
        return $flat;
    }

    /** @return array{path:?string,error:?string,original_name:?string} */
    private function storeIndexedFile(string $inputName, int $index, string $folder, string $prefix): array
    {
        if (!isset($_FILES[$inputName]['name']) || !is_array($_FILES[$inputName]['name'])) {
            return ['path' => null, 'error' => null, 'original_name' => null];
        }
        if (empty($_FILES[$inputName]['name'][$index])) {
            return ['path' => null, 'error' => null, 'original_name' => null];
        }
        $tmpKey = '_trade_pack_idx_upload';
        $_FILES[$tmpKey] = [
            'name' => $_FILES[$inputName]['name'][$index],
            'type' => $_FILES[$inputName]['type'][$index] ?? '',
            'tmp_name' => $_FILES[$inputName]['tmp_name'][$index] ?? '',
            'error' => $_FILES[$inputName]['error'][$index] ?? UPLOAD_ERR_NO_FILE,
            'size' => $_FILES[$inputName]['size'][$index] ?? 0,
        ];
        $r = UploadHelper::store($tmpKey, $folder, [
            'allowed_extensions' => array_merge(UploadHelper::DOCUMENT_EXTENSIONS, UploadHelper::IMAGE_EXTENSIONS),
            'prefix' => $prefix,
        ]);
        unset($_FILES[$tmpKey]);
        return $r;
    }

    private function requirePackAccess(string $action): void
    {
        // Prefer dedicated module; fall back to historic_documents so existing roles can use packs today.
        if (\App\Helpers\Auth::hasAccess('trade_packs', $action) || \App\Helpers\Auth::hasAccess('historic_documents', $action)) {
            return;
        }
        $this->requireAccess('trade_packs', $action);
    }

    private function assertSite(array $row): void
    {
        $siteId = isset($row['site_id']) && $row['site_id'] !== '' && $row['site_id'] !== null
            ? (int)$row['site_id'] : null;
        if (!\App\Helpers\Auth::canAccessSite($siteId)) {
            Session::flash('flash_error', 'Site access denied for this trade pack.');
            $this->redirect('trade_packs');
        }
    }

    private function sites(): array
    {
        try {
            if (\App\Helpers\Auth::isSiteUnscoped()) {
                return Database::connection()->query(
                    "SELECT id, site_name FROM site_profiles WHERE COALESCE(status,'active')='active' ORDER BY site_name"
                )->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            }
            $ids = \App\Helpers\Auth::userSiteIds();
            if ($ids === []) {
                return [];
            }
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $stmt = Database::connection()->prepare(
                "SELECT id, site_name FROM site_profiles WHERE id IN ({$ph}) AND COALESCE(status,'active')='active' ORDER BY site_name"
            );
            $stmt->execute($ids);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function products(): array
    {
        try {
            return Database::connection()->query(
                "SELECT id, name, sku FROM products WHERE COALESCE(status,'active')='active' ORDER BY name LIMIT 500"
            )->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function customers(): array
    {
        try {
            return Database::connection()->query(
                "SELECT id, customer_name AS name FROM customers ORDER BY customer_name LIMIT 400"
            )->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function suppliers(): array
    {
        try {
            return Database::connection()->query(
                "SELECT id, company_name AS name FROM suppliers ORDER BY company_name LIMIT 400"
            )->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }
}
