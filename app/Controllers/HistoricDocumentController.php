<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Helpers\UploadHelper;
use App\Models\HistoricDocument;
use App\Services\AuditService;

/**
 * Historic Document Register — load past invoices/POs/SOPs/temps etc with PDF
 * and optional batch/expiry lines so recall/traceability can include paper-era stock.
 */
class HistoricDocumentController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('historic_documents', 'view');
        $m = new HistoricDocument();
        $q = trim((string)($_GET['q'] ?? ''));
        $type = trim((string)($_GET['document_type'] ?? ''));
        $batch = trim((string)($_GET['batch'] ?? ''));
        $this->render('historic_documents/index', [
            'pageTitle' => 'Historic Documents',
            'breadcrumb' => [['label' => 'Historic Documents']],
            'rows' => $m->rows([
                'q' => $q,
                'document_type' => $type,
                'batch' => $batch,
                'site_id' => ($_GET['site_id'] ?? '') !== '' ? (int)$_GET['site_id'] : null,
            ]),
            'q' => $q,
            'documentType' => $type,
            'batch' => $batch,
            'types' => HistoricDocument::DOCUMENT_TYPES,
            'sites' => $this->sites(),
        ]);
    }

    public function addAction(): void
    {
        $this->form();
    }

    public function viewAction(): void
    {
        $this->requireAccess('historic_documents', 'view');
        $m = new HistoricDocument();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->find($id);
        if (!$row) {
            Session::flash('flash_error', 'Historic document not found.');
            $this->redirect('historic_documents');
        }
        $this->assertSite($row);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->requireAccess('historic_documents', 'void');
            $this->verifyCsrf();
            $res = $m->void($id, trim((string)($_POST['void_reason'] ?? '')), (int)Session::get('user_id'));
            Session::flash($res['ok'] ? 'flash_success' : 'flash_error', $res['ok'] ? 'Document voided (record retained).' : ($res['message'] ?? 'Void failed'));
            $this->redirect('historic_document_view', ['id' => $id]);
        }

        $this->render('historic_documents/view', [
            'pageTitle' => $row['document_number'],
            'breadcrumb' => [
                ['label' => 'Historic Documents', 'url' => \App\Core\Url::to('historic_documents')],
                ['label' => $row['document_number']],
            ],
            'row' => $row,
            'lines' => $m->lines($id),
            'types' => HistoricDocument::DOCUMENT_TYPES,
            'retention' => HistoricDocument::RETENTION_CLASSES,
        ]);
    }

    public function batchLookupAction(): void
    {
        $this->requireAccess('historic_documents', 'view');
        $batch = trim((string)($_GET['batch'] ?? ''));
        $hits = $batch !== '' ? (new HistoricDocument())->findByBatch($batch) : [];
        $this->render('historic_documents/batch_lookup', [
            'pageTitle' => 'Historic batch lookup',
            'breadcrumb' => [
                ['label' => 'Historic Documents', 'url' => \App\Core\Url::to('historic_documents')],
                ['label' => 'Batch lookup'],
            ],
            'batch' => $batch,
            'hits' => $hits,
        ]);
    }

    private function form(): void
    {
        $this->requireAccess('historic_documents', 'create');
        $m = new HistoricDocument();
        $errors = [];
        $d = [
            'document_type' => 'supplier_invoice',
            'title' => '',
            'reference_number' => '',
            'document_date' => date('Y-m-d'),
            'party_type' => 'supplier',
            'party_id' => '',
            'party_name' => '',
            'site_id' => '',
            'retention_class' => '5y',
            'summary' => '',
            'source_note' => 'Loaded from paper / offline archive into Historic Document Register.',
        ];
        $lines = [['product_id' => '', 'product_name' => '', 'batch_number' => '', 'expiry_date' => '', 'quantity' => '', 'unit' => '', 'notes' => '']];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                if (array_key_exists($k, $_POST)) {
                    $d[$k] = is_string($_POST[$k]) ? trim($_POST[$k]) : $_POST[$k];
                }
            }
            $lines = $this->parseLinesPost();

            if ($d['title'] === '') {
                $errors['title'] = 'Title is required.';
            }
            if ($d['document_date'] === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['document_date'])) {
                $errors['document_date'] = 'Document date (YYYY-MM-DD) is required — use the real-world date.';
            }
            if (!isset(HistoricDocument::DOCUMENT_TYPES[$d['document_type']])) {
                $errors['document_type'] = 'Invalid document type.';
            }
            if (!isset(HistoricDocument::RETENTION_CLASSES[$d['retention_class']])) {
                $errors['retention_class'] = 'Invalid retention class.';
            }
            if (HistoricDocument::supportsBatchLines($d['document_type'])) {
                $validLines = array_filter($lines, static function ($ln) {
                    return trim((string)($ln['batch_number'] ?? '')) !== ''
                        || trim((string)($ln['product_name'] ?? '')) !== ''
                        || (int)($ln['product_id'] ?? 0) > 0;
                });
                if ($validLines === []) {
                    $errors['lines'] = 'This document type should include at least one product/batch line for tracking (or choose “Other meta + PDF only”).';
                }
            }

            $uploadMeta = [
                'file_path' => null,
                'original_filename' => null,
                'mime_type' => null,
                'sha256' => null,
                'file_size' => null,
            ];
            if (!empty($_FILES['document_file']['name'])) {
                $up = UploadHelper::store('document_file', 'historic_documents', [
                    'allowed_extensions' => array_merge(UploadHelper::DOCUMENT_EXTENSIONS, UploadHelper::IMAGE_EXTENSIONS),
                    'prefix' => 'HIST',
                    'required' => true,
                ]);
                if ($up['error']) {
                    $errors['document_file'] = $up['error'];
                } else {
                    $uploadMeta = [
                        'file_path' => $up['path'],
                        'original_filename' => $up['original_name'],
                        'mime_type' => $up['mime'] ?? null,
                        'sha256' => $up['checksum'] ?? null,
                        'file_size' => $up['size'] ?? null,
                    ];
                }
            } else {
                $errors['document_file'] = 'Attach the PDF/scan of the original document.';
            }

            if ($errors === []) {
                $id = $m->create(array_merge($d, $uploadMeta), $lines, (int)Session::get('user_id'));
                try {
                    $ext = strtolower(pathinfo((string)$uploadMeta['original_filename'], PATHINFO_EXTENSION));
                    (new \App\Models\EvidenceAttachment())->create([
                        'title' => $d['title'],
                        'record_type' => 'historic_document',
                        'record_id' => $id,
                        'site_id' => $d['site_id'] !== '' ? (int)$d['site_id'] : null,
                        'category' => 'evidence',
                        'file_path' => $uploadMeta['file_path'],
                        'original_filename' => $uploadMeta['original_filename'],
                        'file_size' => $uploadMeta['file_size'] ?? 0,
                        'file_extension' => $ext,
                        'mime_type' => $uploadMeta['mime_type'],
                        'sha256' => $uploadMeta['sha256'],
                        'notes' => 'Historic register — business date ' . $d['document_date'],
                        'status' => 'active',
                    ], (int)Session::get('user_id'));
                } catch (\Throwable $e) {
                    error_log('[historic_documents] evidence row: ' . $e->getMessage());
                }
                AuditService::record('CREATE', 'Historic Documents', 'Loaded historic document ' . ($m->find($id)['document_number'] ?? $id), [
                    'severity' => 'info',
                    'record_type' => 'historic_document',
                    'record_id' => $id,
                    'retention_flag' => 1,
                    'new_values' => [
                        'document_type' => $d['document_type'],
                        'document_date' => $d['document_date'],
                        'retention_class' => $d['retention_class'],
                        'lines' => count($lines),
                    ],
                ]);
                Session::flash('flash_success', 'Historic document saved. System load date is today; business date is ' . $d['document_date'] . '.');
                $this->redirect('historic_document_view', ['id' => $id]);
            }
        }

        $this->render('historic_documents/form', [
            'pageTitle' => 'Add historic document',
            'breadcrumb' => [
                ['label' => 'Historic Documents', 'url' => \App\Core\Url::to('historic_documents')],
                ['label' => 'Add'],
            ],
            'd' => $d,
            'lines' => $lines,
            'errors' => $errors,
            'types' => HistoricDocument::DOCUMENT_TYPES,
            'batchTypes' => HistoricDocument::BATCH_TYPES,
            'retention' => HistoricDocument::RETENTION_CLASSES,
            'partyTypes' => HistoricDocument::PARTY_TYPES,
            'sites' => $this->sites(),
            'products' => $this->products(),
            'suppliers' => $this->parties('suppliers'),
            'customers' => $this->parties('customers'),
        ]);
    }

    /** @return list<array<string,mixed>> */
    private function parseLinesPost(): array
    {
        $out = [];
        $names = $_POST['line_product_name'] ?? [];
        if (!is_array($names)) {
            return $out;
        }
        $n = count($names);
        for ($i = 0; $i < $n; $i++) {
            $out[] = [
                'product_id' => (int)($_POST['line_product_id'][$i] ?? 0),
                'product_name' => trim((string)($_POST['line_product_name'][$i] ?? '')),
                'batch_number' => trim((string)($_POST['line_batch_number'][$i] ?? '')),
                'expiry_date' => trim((string)($_POST['line_expiry_date'][$i] ?? '')),
                'quantity' => trim((string)($_POST['line_quantity'][$i] ?? '')),
                'unit' => trim((string)($_POST['line_unit'][$i] ?? '')),
                'notes' => trim((string)($_POST['line_notes'][$i] ?? '')),
            ];
        }
        return $out !== [] ? $out : [['product_id' => '', 'product_name' => '', 'batch_number' => '', 'expiry_date' => '', 'quantity' => '', 'unit' => '', 'notes' => '']];
    }

    private function assertSite(array $row): void
    {
        $siteId = isset($row['site_id']) && $row['site_id'] !== '' && $row['site_id'] !== null
            ? (int)$row['site_id'] : null;
        if ($siteId && !\App\Helpers\Auth::canAccessSite($siteId)) {
            Session::flash('flash_error', 'Site access denied for this historic document.');
            $this->redirect('historic_documents');
        }
    }

    private function sites(): array
    {
        try {
            return Database::connection()->query(
                "SELECT id, site_name FROM site_profiles WHERE COALESCE(status,'active')='active' ORDER BY site_name"
            )->fetchAll(\PDO::FETCH_ASSOC) ?: [];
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

    private function parties(string $table): array
    {
        try {
            if ($table === 'customers') {
                return Database::connection()->query(
                    "SELECT id, customer_name AS name FROM customers ORDER BY customer_name LIMIT 400"
                )->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            }
            return Database::connection()->query(
                "SELECT id, company_name AS name FROM suppliers ORDER BY company_name LIMIT 400"
            )->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }
}
