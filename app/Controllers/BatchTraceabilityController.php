<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Services\BatchTraceabilityReadModel;

/**
 * Read-only GET controller for Batch & Product Traceability.
 *
 * No stock-writing model or workflow service is called from this controller.
 */
final class BatchTraceabilityController extends Controller
{
    public function indexAction(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            http_response_code(405);
            header('Allow: GET');
            echo 'Method Not Allowed';
            return;
        }

        $this->requireAccess('stock_batches', 'view');

        $mode = trim((string)($_GET['mode'] ?? 'exact_batch'));
        if (!in_array($mode, BatchTraceabilityReadModel::SEARCH_MODES, true)) {
            $mode = 'exact_batch';
        }

        $filters = [
            'mode' => $mode,
            'q' => trim((string)($_GET['q'] ?? '')),
            'site_id' => max(0, (int)($_GET['site_id'] ?? 0)),
            'date_from' => trim((string)($_GET['date_from'] ?? '')),
            'date_to' => trim((string)($_GET['date_to'] ?? '')),
        ];
        $selectedProductId = max(0, (int)($_GET['product_id'] ?? 0));
        $selectedBatchNumber = trim((string)($_GET['batch_number'] ?? ''));
        $errors = [];

        foreach (['date_from', 'date_to'] as $dateKey) {
            if ($filters[$dateKey] !== '' && !$this->validIsoDate($filters[$dateKey])) {
                $errors[] = ($dateKey === 'date_from' ? 'From' : 'To') . ' date is invalid.';
                $filters[$dateKey] = '';
            }
        }
        if ($filters['date_from'] !== '' && $filters['date_to'] !== ''
            && $filters['date_from'] > $filters['date_to']) {
            $errors[] = 'From date must not be later than To date.';
        }
        if ($mode === 'partial_batch' && $filters['q'] !== '' && mb_strlen($filters['q']) < 3) {
            $errors[] = 'Partial batch search requires at least 3 characters.';
        }

        $hasSearchCriteria = $filters['q'] !== ''
            || $filters['site_id'] > 0
            || $filters['date_from'] !== ''
            || $filters['date_to'] !== '';

        $results = [];
        $trace = [];
        $sites = [];
        try {
            $readModel = new BatchTraceabilityReadModel();
            $sites = $readModel->accessibleSites();

            if (!$errors && $hasSearchCriteria) {
                $results = $readModel->search($filters);
            }
            if (!$errors && $selectedProductId > 0 && $selectedBatchNumber !== '') {
                $trace = $readModel->trace(
                    $selectedProductId,
                    $selectedBatchNumber,
                    $this->hasAccess('supplier_invoices', 'view'),
                    $this->hasAccess('customer_invoices', 'view')
                );
                if (!$trace) {
                    $errors[] = 'The selected product/batch is unavailable or outside your authorised site scope.';
                }
            }
        } catch (\Throwable $e) {
            error_log('[BatchTraceability] Read failed: ' . $e->getMessage());
            $errors[] = 'Traceability data could not be loaded safely. No records were changed.';
        }

        $this->render('batch_traceability/index', [
            'pageTitle' => 'Batch & Product Traceability',
            'filters' => $filters,
            'results' => $results,
            'trace' => $trace,
            'sites' => $sites,
            'errors' => array_values(array_unique($errors)),
            'selectedProductId' => $selectedProductId,
            'selectedBatchNumber' => $selectedBatchNumber,
            'canViewSupplierInvoices' => $this->hasAccess('supplier_invoices', 'view'),
            'canViewCustomerInvoices' => $this->hasAccess('customer_invoices', 'view'),
        ]);
    }

    private function validIsoDate(string $value): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return false;
        }
        [$year, $month, $day] = array_map('intval', explode('-', $value));
        return checkdate($month, $day, $year);
    }
}
