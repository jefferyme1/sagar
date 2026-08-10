<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Services\AuditService;
use App\Services\EvidenceService;

/**
 * Serves files from uploads/ / storage/private/ after login + module + evidence/site ACL.
 * Unknown folders fail closed. Evidence paths require a DB evidence row.
 */
class FileController extends Controller
{
    /** First path segment under uploads/ → permission module slug */
    private const FOLDER_MODULE = [
        'sops' => 'sops',
        'documents' => 'document_controls',
        'forms_templates' => 'forms_templates',
        'training' => 'training_records',
        'defective_stock' => 'defective_stock',
        'falsified_medicines' => 'falsified_medicines',
        'goods_receivings' => 'goods_receivings',
        'purchase_requests' => 'purchase_requests',
        'sales_orders' => 'sales_orders',
        'dispatches' => 'dispatches',
        'evidence' => 'evidence_attachments',
        'evidence_attachments' => 'evidence_attachments',
        'qualifications' => 'qualifications',
        'company_documents' => 'company_sites',
        'site_documents' => 'company_sites',
        'historic_documents' => 'historic_documents',
        'trade_packs' => 'trade_packs',
        'party_verification' => '__party_verification__',
        'technical_agreements' => 'technical_agreements',
        'cold_chain' => 'cold_chain_imports',
        'calibration' => 'premises_equipment',
        'supplier_invoices' => 'supplier_invoices',
        'customer_invoices' => 'customer_invoices',
        'generated' => 'reports',
        'returns' => 'returns',
        'capas' => 'capas',
        'deviations' => 'deviations',
        'recalls' => 'recalls',
        'audits' => 'audits',
        'complaints' => 'complaints',
        'premises' => 'premises_equipment',
    ];

    public function downloadAction(): void
    {
        $this->requireLogin();

        $rel = (string)($_GET['path'] ?? '');
        $rel = str_replace('\\', '/', $rel);
        $rel = ltrim($rel, '/');

        if ($rel === '' || str_contains($rel, '..')
            || (!str_starts_with($rel, 'uploads/') && !str_starts_with($rel, 'storage/private/'))) {
            http_response_code(404);
            echo 'File not found.';
            exit;
        }

        $parts = explode('/', $rel);
        $folder = str_starts_with($rel, 'storage/private/') ? ($parts[2] ?? '') : ($parts[1] ?? '');
        $module = self::FOLDER_MODULE[$folder] ?? null;
        if ($module === null) {
            AuditService::record('DOWNLOAD_DENIED', 'Files', 'Denied download for unmapped upload folder', [
                'severity' => 'critical',
                'new_values' => ['path' => $rel, 'folder' => $folder],
            ]);
            http_response_code(403);
            echo 'Access denied.';
            exit;
        }

        // Evidence storage: require DB evidence row + row-level ACL (fail closed).
        if (in_array($folder, ['evidence', 'evidence_attachments'], true)) {
            if (!$this->hasAccess('evidence_attachments', 'view') && !$this->hasAccess('evidence_attachments', 'export')) {
                http_response_code(403);
                echo 'Access denied.';
                exit;
            }
            $auth = EvidenceService::authorizePathDownload($rel);
            if (empty($auth['ok'])) {
                AuditService::record('DOWNLOAD_DENIED', 'Files', 'Denied evidence download without DB record/ACL', [
                    'severity' => 'critical',
                    'new_values' => ['path' => $rel, 'reason' => $auth['message'] ?? 'denied'],
                ]);
                http_response_code(403);
                echo 'Access denied.';
                exit;
            }
        } else {
            if ($module === '__party_verification__') {
                if (!$this->hasAccess('customers', 'view') && !$this->hasAccess('suppliers', 'view')) {
                    http_response_code(403);
                    echo 'Access denied.';
                    exit;
                }
            } elseif (!$this->hasAccess($module, 'view') && !$this->hasAccess($module, 'export')) {
                AuditService::record('DOWNLOAD_DENIED', 'Files', 'Denied download without module access', [
                    'severity' => 'warning',
                    'new_values' => ['path' => $rel, 'module' => $module],
                ]);
                http_response_code(403);
                echo 'Access denied.';
                exit;
            }
            if (!$this->assertUploadSiteAccess($rel, $folder)) {
                AuditService::record('DOWNLOAD_DENIED', 'Files', 'Denied download — site scope mismatch', [
                    'severity' => 'warning',
                    'new_values' => ['path' => $rel, 'folder' => $folder],
                ]);
                http_response_code(403);
                echo 'Access denied.';
                exit;
            }
        }

        $root = realpath(dirname(__DIR__, 2));
        if ($root === false) {
            http_response_code(500);
            echo 'Server error.';
            exit;
        }

        $full = realpath($root . DIRECTORY_SEPARATOR . $rel);
        $allowedRoots = array_values(array_filter([
            realpath($root . DIRECTORY_SEPARATOR . 'uploads'),
            realpath($root . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'private'),
        ]));

        $underRoot = false;
        if ($full !== false) {
            foreach ($allowedRoots as $ar) {
                if (str_starts_with($full, $ar . DIRECTORY_SEPARATOR)) {
                    $underRoot = true;
                    break;
                }
            }
        }
        if (!$underRoot || !is_file($full)) {
            http_response_code(404);
            echo 'File not found.';
            exit;
        }

        AuditService::record('DOWNLOAD', 'Files', 'Downloaded evidence file', [
            'new_values' => ['path' => $rel, 'module' => $module],
            'severity' => 'info',
        ]);

        $mime = mime_content_type($full) ?: 'application/octet-stream';
        $name = basename($full);
        $safeInline = in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp'], true)
            && !str_contains(strtolower($mime), 'html')
            && !str_contains(strtolower($mime), 'php');

        header('Content-Type: ' . ($safeInline ? $mime : 'application/octet-stream'));
        header('Content-Length: ' . (string)filesize($full));
        header('Content-Disposition: ' . ($safeInline ? 'inline' : 'attachment') . '; filename="' . rawurlencode($name) . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($full);
        exit;
    }

    private function assertUploadSiteAccess(string $rel, string $folder): bool
    {
        if (\App\Helpers\Auth::isSiteUnscoped()) {
            return true;
        }
        $map = [
            'sales_orders' => ['table' => 'sales_orders', 'file_col' => 'customer_po_file', 'site_col' => 'site_id'],
            'dispatches' => ['table' => 'dispatches', 'file_col' => 'collection_evidence_file', 'site_col' => 'site_id'],
            'goods_receivings' => ['table' => 'goods_receivings', 'file_col' => 'supplier_invoice_file', 'site_col' => 'site_id'],
            'purchase_requests' => ['table' => 'purchase_requests', 'file_col' => 'supplier_confirmation_file', 'site_col' => 'site_id'],
            'defective_stock' => ['table' => 'defective_stock', 'file_col' => 'photos_file', 'site_col' => 'site_id'],
            'falsified_medicines' => ['table' => 'falsified_medicines', 'file_col' => 'photos_file', 'site_col' => 'site_id'],
            'sops' => ['table' => 'sops', 'file_col' => 'file_path', 'site_col' => 'site_id'],
            'documents' => ['table' => 'document_controls', 'file_col' => 'file_path', 'site_col' => 'site_id'],
            'returns' => ['table' => 'returns', 'file_col' => 'evidence_file', 'site_col' => 'site_id'],
            'technical_agreements' => ['table' => 'technical_agreements', 'file_col' => 'signed_copy_file', 'site_col' => 'site_id'],
        ];
        $extraFileCols = [
            'dispatches' => ['signed_consignment_file', 'temperature_evidence_file'],
            'purchase_requests' => ['supplier_invoice_file'],
        ];
        // Fail closed for regulated folders not in map once user is site-scoped
        $failClosedFolders = array_merge(array_keys($map), ['capas', 'deviations', 'recalls', 'audits', 'complaints', 'qualifications']);
        if (!isset($map[$folder])) {
            return !in_array($folder, $failClosedFolders, true);
        }
        $m = $map[$folder];
        try {
            $db = \App\Core\Database::connection();
            $cols = array_merge([$m['file_col']], $extraFileCols[$folder] ?? []);
            $conds = [];
            $params = [];
            // Exact path only (plus uploads/ prefix twin). Never basename-only or LIKE —
            // those allow cross-site hits when filenames collide.
            $relNorm = ltrim(str_replace('\\', '/', $rel), '/');
            $candidates = array_values(array_unique(array_filter([
                $relNorm,
                str_starts_with($relNorm, 'uploads/') ? substr($relNorm, strlen('uploads/')) : ('uploads/' . $relNorm),
            ])));
            foreach ($cols as $col) {
                foreach ($candidates as $cand) {
                    $conds[] = "{$col} = ?";
                    $params[] = $cand;
                }
            }
            $sql = "SELECT {$m['site_col']} AS site_id FROM {$m['table']} WHERE " . implode(' OR ', $conds) . " ORDER BY id DESC LIMIT 5";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            if (!$rows) {
                return false;
            }
            foreach ($rows as $row) {
                $siteId = isset($row['site_id']) && $row['site_id'] !== '' && $row['site_id'] !== null
                    ? (int)$row['site_id'] : null;
                if (\App\Helpers\Auth::canAccessSite($siteId)) {
                    return true;
                }
            }
            return false;
        } catch (\Throwable $e) {
            error_log('[FileController] site ACL check failed: ' . $e->getMessage());
            return false;
        }
    }
}
