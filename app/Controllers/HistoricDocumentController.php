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
        // Default to sidebar site; explicit site_id=all for multi-site (permission checked).
        $siteFilter = \App\Helpers\Auth::resolveListSiteFilter(
            array_key_exists('site_id', $_GET) ? (string)$_GET['site_id'] : null
        );
        if ($siteFilter['denied'] && $siteFilter['message']) {
            Session::flash('flash_error', $siteFilter['message']);
        }
        $this->render('historic_documents/index', [
            'pageTitle' => 'Historic Documents',
            'breadcrumb' => [['label' => 'Historic Documents']],
            'rows' => $m->rows([
                'q' => $q,
                'document_type' => $type,
                'batch' => $batch,
                'site_id' => $siteFilter['site_id'],
                'all_sites' => $siteFilter['all_sites'],
            ]),
            'q' => $q,
            'documentType' => $type,
            'batch' => $batch,
            'siteId' => $siteFilter['filter_value'],
            'canListAllSites' => \App\Helpers\Auth::canListAllSites(),
            'types' => HistoricDocument::DOCUMENT_TYPES,
            'sites' => $this->sites(),
        ]);
    }

    public function addAction(): void
    {
        $this->form(null);
    }

    public function editAction(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $this->form($id);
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

    private function form(?int $editId): void
    {
        $isEdit = $editId !== null && $editId > 0;
        $this->requireAccess('historic_documents', $isEdit ? 'edit' : 'create');
        $m = new HistoricDocument();
        $errors = [];
        $primarySite = \App\Helpers\Auth::primarySiteId();
        $existing = null;
        $existingFileUrl = '';

        $d = [
            'document_type' => '',
            'title' => '',
            'reference_number' => '',
            'gross_amount' => '',
            'document_date' => date('Y-m-d'),
            'party_type' => 'none',
            'party_id' => '',
            'party_name' => '',
            'site_id' => $primarySite ? (string)$primarySite : '',
            'retention_class' => '5y',
            'summary' => '',
            'source_note' => 'Loaded from paper / offline archive into Historic Document Register.',
        ];
        $lines = [['product_id' => '', 'product_name' => '', 'batch_number' => '', 'expiry_date' => '', 'quantity' => '', 'unit' => 'pack', 'notes' => '']];

        if ($isEdit) {
            $existing = $m->find($editId);
            if (!$existing || ($existing['status'] ?? '') !== 'active') {
                Session::flash('flash_error', 'Document not found or cannot be edited (voided).');
                $this->redirect('historic_documents');
            }
            $this->assertSite($existing);
            $d = [
                'document_type' => (string)($existing['document_type'] ?? ''),
                'title' => (string)($existing['title'] ?? ''),
                'reference_number' => (string)($existing['reference_number'] ?? ''),
                'gross_amount' => isset($existing['gross_amount']) && $existing['gross_amount'] !== null
                    ? (string)$existing['gross_amount'] : '',
                'document_date' => (string)($existing['document_date'] ?? date('Y-m-d')),
                'party_type' => (string)($existing['party_type'] ?? 'none'),
                'party_id' => $existing['party_id'] !== null && $existing['party_id'] !== ''
                    ? (string)(int)$existing['party_id'] : '',
                'party_name' => (string)($existing['party_name'] ?? ''),
                'site_id' => $existing['site_id'] !== null && $existing['site_id'] !== ''
                    ? (string)(int)$existing['site_id'] : ($primarySite ? (string)$primarySite : ''),
                'retention_class' => (string)($existing['retention_class'] ?? '5y'),
                'summary' => (string)($existing['summary'] ?? ''),
                'source_note' => (string)($existing['source_note'] ?? ''),
            ];
            $loadedLines = $m->lines($editId);
            if ($loadedLines !== []) {
                $lines = array_map(static function ($ln) {
                    return [
                        'product_id' => $ln['product_id'] ?? '',
                        'product_name' => $ln['product_name'] ?? '',
                        'batch_number' => $ln['batch_number'] ?? '',
                        'expiry_date' => $ln['expiry_date'] ?? '',
                        'quantity' => $ln['quantity'] ?? '',
                        'unit' => $ln['unit'] ?? 'pack',
                        'notes' => $ln['notes'] ?? '',
                    ];
                }, $loadedLines);
            }
            $existingFileUrl = !empty($existing['file_path']) ? fileUrl($existing['file_path']) : '';
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                if (array_key_exists($k, $_POST)) {
                    $d[$k] = is_string($_POST[$k]) ? trim($_POST[$k]) : $_POST[$k];
                }
            }
            $lines = $this->parseLinesPost();

            $partyType = (string)($d['party_type'] ?? 'none');
            if ($partyType === 'supplier' && !empty($_POST['party_id_supplier'])) {
                $d['party_id'] = (string)(int)$_POST['party_id_supplier'];
            } elseif ($partyType === 'customer' && !empty($_POST['party_id_customer'])) {
                $d['party_id'] = (string)(int)$_POST['party_id_customer'];
            }
            if (($d['party_name'] ?? '') === '' && !empty($d['party_id'])) {
                $pid = (int)$d['party_id'];
                if ($partyType === 'supplier') {
                    foreach ($this->parties('suppliers') as $s) {
                        if ((int)$s['id'] === $pid) {
                            $d['party_name'] = $s['name'];
                            break;
                        }
                    }
                } elseif ($partyType === 'customer') {
                    foreach ($this->parties('customers') as $c) {
                        if ((int)$c['id'] === $pid) {
                            $d['party_name'] = $c['name'];
                            break;
                        }
                    }
                }
            }

            if ($d['title'] === '') {
                $typeLabel = HistoricDocument::DOCUMENT_TYPES[$d['document_type']] ?? $d['document_type'];
                $partyBit = $d['party_name'] !== '' ? $d['party_name'] : 'No party';
                $refBit = $d['reference_number'] !== '' ? $d['reference_number'] : ($d['document_date'] ?: date('Y-m-d'));
                $d['title'] = trim($typeLabel . ' — ' . $partyBit . ' — ' . $refBit);
            }
            if ($d['document_date'] === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['document_date'])) {
                $errors['document_date'] = 'Document date (YYYY-MM-DD) is required — use the real-world date.';
            }
            if ($d['document_type'] === '' || !isset(HistoricDocument::DOCUMENT_TYPES[$d['document_type']])) {
                $errors['document_type'] = 'Please choose a document type.';
            }
            if (!isset(HistoricDocument::RETENTION_CLASSES[$d['retention_class']])) {
                $errors['retention_class'] = 'Invalid retention class.';
            }
            if (in_array($d['document_type'], ['supplier_invoice', 'customer_invoice'], true)
                && ($d['party_type'] === 'none' || ($d['party_name'] === '' && empty($d['party_id'])))) {
                $errors['party_type'] = 'For invoices, choose Supplier or Customer and select (or type) the name.';
            }
            if (!$d['site_id'] && $primarySite) {
                $d['site_id'] = (string)$primarySite;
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

            $uploadMeta = [];
            $hasNewFile = !empty($_FILES['document_file']['name']);
            if ($hasNewFile) {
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
            } elseif (!$isEdit) {
                $errors['document_file'] = 'Attach the PDF/scan of the original document.';
            }

            if ($errors === []) {
                $userId = (int)Session::get('user_id');
                if ($isEdit) {
                    $ok = $m->update($editId, array_merge($d, $uploadMeta), $lines, $userId);
                    if (!$ok) {
                        Session::flash('flash_error', 'Could not update (document may be voided).');
                        $this->redirect('historic_document_view', ['id' => $editId]);
                    }
                    if ($uploadMeta !== []) {
                        try {
                            $ext = strtolower(pathinfo((string)$uploadMeta['original_filename'], PATHINFO_EXTENSION));
                            (new \App\Models\EvidenceAttachment())->create([
                                'title' => $d['title'] . ' (replaced file)',
                                'record_type' => 'historic_document',
                                'record_id' => $editId,
                                'site_id' => $d['site_id'] !== '' ? (int)$d['site_id'] : null,
                                'category' => 'evidence',
                                'file_path' => $uploadMeta['file_path'],
                                'original_filename' => $uploadMeta['original_filename'],
                                'file_size' => $uploadMeta['file_size'] ?? 0,
                                'file_extension' => $ext,
                                'mime_type' => $uploadMeta['mime_type'],
                                'sha256' => $uploadMeta['sha256'],
                                'notes' => 'Historic register — file replaced on edit',
                                'status' => 'active',
                            ], $userId);
                        } catch (\Throwable $e) {
                            error_log('[historic_documents] evidence row on edit: ' . $e->getMessage());
                        }
                    }
                    AuditService::record('UPDATE', 'Historic Documents', 'Corrected historic document ' . ($existing['document_number'] ?? $editId), [
                        'severity' => 'info',
                        'record_type' => 'historic_document',
                        'record_id' => $editId,
                        'retention_flag' => 1,
                        'new_values' => [
                            'document_type' => $d['document_type'],
                            'document_date' => $d['document_date'],
                            'party_name' => $d['party_name'],
                            'gross_amount' => $d['gross_amount'],
                            'file_replaced' => $uploadMeta !== [],
                            'lines' => count($lines),
                        ],
                    ]);
                    Session::flash('flash_success', 'Historic document updated.');
                    $this->redirect('historic_document_view', ['id' => $editId]);
                }

                $id = $m->create(array_merge($d, $uploadMeta), $lines, $userId);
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
                    ], $userId);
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

        $docLabel = $isEdit
            ? ('Edit ' . ($existing['document_number'] ?? 'document'))
            : 'Add historic document';
        $this->render('historic_documents/form', [
            'pageTitle' => $docLabel,
            'breadcrumb' => [
                ['label' => 'Historic Documents', 'url' => \App\Core\Url::to('historic_documents')],
                ['label' => $isEdit ? 'Edit' : 'Add'],
            ],
            'd' => $d,
            'lines' => $lines,
            'errors' => $errors,
            'isEdit' => $isEdit,
            'editId' => $editId,
            'existingFileUrl' => $existingFileUrl,
            'existingFilename' => $existing['original_filename'] ?? '',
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
        if (!\App\Helpers\Auth::canAccessSite($siteId)) {
            Session::flash('flash_error', 'Site access denied for this historic document.');
            $this->redirect('historic_documents');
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
