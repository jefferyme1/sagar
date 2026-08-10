<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Report;

/**
 * ReportController - hub page + legacy commercial reports + GDP operational reports.
 * Each report page has aggregate SQL, optional KPI cards, and CSV export.
 */
class ReportController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('reports', 'view');
        $this->render('reports/index', [
            'pageTitle'  => 'Reports',
            'breadcrumb' => [['label' => 'Reports']],
        ]);
    }

    public function stockLevelsAction(): void
    {
        $this->requireAccess('reports', 'view');
        $model = new Report();
        $filter = trim($_GET['filter'] ?? '');

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('reports', 'export');
            $rows = $model->stockLevelsAllForExport();
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="stock_levels_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['Name','Generic Name','Category','SKU','Available (batches)','Reorder Level','Reorder Qty','Max Stock','Unit','Status','Supplier']);
            foreach ($rows as $r) {
                fputcsv($fh, [
                    $r['name'], $r['generic_name'] ?? '', $r['category'], $r['sku'] ?? '',
                    $r['current_stock'], $r['reorder_level'], $r['reorder_quantity'], $r['max_stock'] ?? '',
                    $r['unit'], $r['status'], $r['supplier'] ?? '',
                ]);
            }
            fclose($fh);
            exit;
        }

        $products = $model->stockLevelsRows($filter);
        $kpi      = $model->stockLevelsKpi();

        $this->render('reports/stock_levels', [
            'pageTitle'  => 'Stock Levels Report',
            'breadcrumb' => [['label' => 'Reports', 'url' => \App\Core\Url::to('reports')], ['label' => 'Stock Levels']],
            'filter'     => $filter,
            'products'   => $products,
            'kpi'        => $kpi,
        ]);
    }

    public function financialSummaryAction(): void
    {
        $this->requireAccess('reports', 'view');
        $model = new Report();
        $dateFrom = trim($_GET['date_from'] ?? date('Y-01-01'));
        $dateTo   = trim($_GET['date_to']   ?? date('Y-m-d'));

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('reports', 'export');
            $rows = $model->financialForExport($dateFrom, $dateTo);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="financial_summary_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['Invoice #','Customer / Supplier','Date','Status','Subtotal','VAT','Total']);
            foreach ($rows as $r) {
                fputcsv($fh, [
                    $r['invoice_number'], $r['company_name'], $r['invoice_date'], $r['status'],
                    number_format($r['subtotal'], 2), number_format($r['vat_amount'], 2), number_format($r['total_amount'], 2),
                ]);
            }
            fclose($fh);
            exit;
        }

        $this->render('reports/financial_summary', [
            'pageTitle'    => 'Financial Summary',
            'breadcrumb'   => [['label' => 'Reports', 'url' => \App\Core\Url::to('reports')], ['label' => 'Financial Summary']],
            'dateFrom'     => $dateFrom,
            'dateTo'       => $dateTo,
            'monthly'      => $model->financialMonthly($dateFrom, $dateTo),
            'topSup'       => $model->financialTopSuppliers($dateFrom, $dateTo),
            'statusBreak'  => $model->financialStatusBreakdown($dateFrom, $dateTo),
            'totRow'       => $model->financialTotals($dateFrom, $dateTo),
        ]);
    }

    public function supplierPerformanceAction(): void
    {
        $this->requireAccess('reports', 'view');
        $model = new Report();

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('reports', 'export');
            $rows = $model->supplierPerformanceForExport();
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="supplier_performance_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['Company','Approval Status','Risk Level','Invoice Count','Total Spend','Overdue Invoices','Audit Count','Last Audit','CAPA Status']);
            foreach ($rows as $r) {
                fputcsv($fh, [
                    $r['company_name'], $r['approved_status'], $r['risk_level'], $r['invoice_count'],
                    number_format($r['total_spend'], 2), $r['overdue_count'], $r['audit_count'],
                    $r['last_audit_date'] ?? '', $r['latest_capa_status'] ?? 'n/a',
                ]);
            }
            fclose($fh);
            exit;
        }

        $this->render('reports/supplier_performance', [
            'pageTitle'  => 'Supplier Performance',
            'breadcrumb' => [['label' => 'Reports', 'url' => \App\Core\Url::to('reports')], ['label' => 'Supplier Performance']],
            'rows'       => $model->supplierPerformanceRows(),
        ]);
    }

    public function complianceAction(): void
    {
        $this->requireAccess('reports', 'view');
        $model  = new Report();
        $today  = date('Y-m-d');
        $warn30 = date('Y-m-d', strtotime('+30 days'));
        $warn60 = date('Y-m-d', strtotime('+60 days'));

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('reports', 'export');
            $rows = $model->complianceForExport();
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="compliance_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['Company','Status','WDA Number','WDA Expiry','GDP Cert','GDP Expiry','GMP Cert','GMP Expiry','Last Audit','CAPA Status','Overdue CAPAs']);
            foreach ($rows as $r) {
                fputcsv($fh, [
                    $r['company_name'], $r['approved_status'], $r['wda_licence_number'] ?? '', $r['wda_expiry_date'] ?? '',
                    $r['gdp_certificate_number'] ?? '', $r['gdp_expiry_date'] ?? '',
                    $r['gmp_certificate_number'] ?? '', $r['gmp_expiry_date'] ?? '',
                    $r['last_audit_date'] ?? '', $r['latest_capa'] ?? '', $r['capa_overdue_count'],
                ]);
            }
            fclose($fh);
            exit;
        }

        $this->render('reports/compliance', [
            'pageTitle'  => 'Compliance Report',
            'breadcrumb' => [['label' => 'Reports', 'url' => \App\Core\Url::to('reports')], ['label' => 'Compliance']],
            'rows'       => $model->complianceRows(),
            'today'      => $today,
            'warn30'     => $warn30,
            'warn60'     => $warn60,
        ]);
    }

    public function openQmsAction(): void
    {
        $this->requireAccess('reports', 'view');
        $model = new Report();
        $data = $model->openQmsSummary();
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('reports', 'export');
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="open_qms_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['Kind', 'Ref', 'Title', 'Status', 'Event date', 'Site ID']);
            foreach ($data['rows'] as $r) {
                fputcsv($fh, [$r['kind'], $r['ref'], $r['title'] ?? '', $r['status'], $r['event_date'] ?? '', $r['site_id'] ?? '']);
            }
            fclose($fh);
            exit;
        }
        $this->render('reports/open_qms', [
            'pageTitle' => 'Open QMS Summary',
            'breadcrumb' => [['label' => 'Reports', 'url' => \App\Core\Url::to('reports')], ['label' => 'Open QMS']],
            'counts' => $data['counts'],
            'rows' => $data['rows'],
        ]);
    }

    public function trainingOverdueAction(): void
    {
        $this->requireAccess('reports', 'view');
        $model = new Report();
        $rows = $model->trainingOverdueRows();
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('reports', 'export');
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="training_overdue_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['User', 'Training', 'Due date', 'Status', 'Role', 'Site']);
            foreach ($rows as $r) {
                fputcsv($fh, [$r['user_name'] ?? '', $r['training_title'], $r['due_date'] ?? '', $r['status'], $r['role_snapshot'] ?? '', $r['site_name'] ?? '']);
            }
            fclose($fh);
            exit;
        }
        $this->render('reports/training_overdue', [
            'pageTitle' => 'Training Overdue',
            'breadcrumb' => [['label' => 'Reports', 'url' => \App\Core\Url::to('reports')], ['label' => 'Training Overdue']],
            'rows' => $rows,
        ]);
    }

    public function calibrationDueAction(): void
    {
        $this->requireAccess('reports', 'view');
        $model = new Report();
        $rows = $model->calibrationDueRows(60);
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('reports', 'export');
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="calibration_due_60_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['Asset tag', 'Asset name', 'Next due', 'Last calibration', 'Result', 'Site', 'Contractor']);
            foreach ($rows as $r) {
                fputcsv($fh, [$r['asset_tag'] ?? '', $r['asset_name'] ?? '', $r['next_due_date'], $r['calibration_date'], $r['result'], $r['site_name'] ?? '', $r['contractor_name'] ?? '']);
            }
            fclose($fh);
            exit;
        }
        $this->render('reports/calibration_due', [
            'pageTitle' => 'Calibration Due (60 days)',
            'breadcrumb' => [['label' => 'Reports', 'url' => \App\Core\Url::to('reports')], ['label' => 'Calibration Due']],
            'rows' => $rows,
        ]);
    }

    public function temperatureExcursionsOpenAction(): void
    {
        $this->requireAccess('reports', 'view');
        $model = new Report();
        $rows = $model->temperatureExcursionsOpenRows();
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('reports', 'export');
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="temperature_excursions_open_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['Excursion #', 'Area / equipment', 'Status', 'Detected', 'Min °C', 'Max °C', 'Disposition', 'Site']);
            foreach ($rows as $r) {
                fputcsv($fh, [$r['excursion_number'], $r['area_equipment'], $r['status'], $r['detected_at'], $r['min_temp'], $r['max_temp'], $r['disposition'], $r['site_name'] ?? '']);
            }
            fclose($fh);
            exit;
        }
        $this->render('reports/temperature_excursions_open', [
            'pageTitle' => 'Temperature Excursions Open',
            'breadcrumb' => [['label' => 'Reports', 'url' => \App\Core\Url::to('reports')], ['label' => 'TE Open']],
            'rows' => $rows,
        ]);
    }

    public function stockExpiryRiskAction(): void
    {
        $this->requireAccess('reports', 'view');
        $model = new Report();
        $rows = $model->stockExpiryRiskRows(90);
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('reports', 'export');
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="stock_expiry_risk_90_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['Product', 'SKU', 'Batch', 'Expiry', 'Qty available', 'Status', 'Site']);
            foreach ($rows as $r) {
                fputcsv($fh, [$r['product_name'] ?? '', $r['sku'] ?? '', $r['batch_number'], $r['expiry_date'], $r['quantity_available'], $r['status'], $r['site_name'] ?? '']);
            }
            fclose($fh);
            exit;
        }
        $this->render('reports/stock_expiry_risk', [
            'pageTitle' => 'Stock Expiry Risk (90 days)',
            'breadcrumb' => [['label' => 'Reports', 'url' => \App\Core\Url::to('reports')], ['label' => 'Stock Expiry Risk']],
            'rows' => $rows,
        ]);
    }

    public function approvalPendingAction(): void
    {
        $this->requireAccess('reports', 'view');
        $model = new Report();
        $rows = $model->approvalPendingRows();
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('reports', 'export');
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="approval_pending_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['Party type', 'Name', 'Approval status', 'Risk', 'Status']);
            foreach ($rows as $r) {
                fputcsv($fh, [$r['party_type'], $r['name'], $r['approval_status'], $r['risk_level'] ?? '', $r['status'] ?? '']);
            }
            fclose($fh);
            exit;
        }
        $this->render('reports/approval_pending', [
            'pageTitle' => 'Supplier / Customer Approval Pending',
            'breadcrumb' => [['label' => 'Reports', 'url' => \App\Core\Url::to('reports')], ['label' => 'Approval Pending']],
            'rows' => $rows,
        ]);
    }

    public function temperatureComplianceAction(): void
    {
        $this->requireAccess('reports', 'view');
        $model = new Report();
        $summary = $model->temperatureComplianceSummary(30);
        $rows = $model->temperatureComplianceRows(30);
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('reports', 'export');
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="temperature_compliance_30d_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['Date', 'Time', 'Location', 'Label', 'Temp °C', 'Out of range', 'Notes', 'Site', 'Recorded by']);
            foreach ($rows as $r) {
                fputcsv($fh, [$r['log_date'], $r['log_time'], $r['location'], $r['location_label'] ?? '', $r['temp_celsius'], $r['out_of_range'], $r['deviation_notes'] ?? '', $r['site_name'] ?? '', $r['recorded_by_name'] ?? '']);
            }
            fclose($fh);
            exit;
        }
        $this->render('reports/temperature_compliance', [
            'pageTitle' => 'Temperature Compliance Summary (30d)',
            'breadcrumb' => [['label' => 'Reports', 'url' => \App\Core\Url::to('reports')], ['label' => 'Temperature Compliance']],
            'summary' => $summary,
            'rows' => $rows,
        ]);
    }

    public function inspectionReadinessAction(): void
    {
        $this->requireAccess('reports', 'view');
        $model = new Report();
        $data = $model->inspectionReadinessSnapshot();
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('reports', 'export');
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="inspection_readiness_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['Source', 'Ref', 'Title / status', 'Detail', 'Status']);
            foreach ($data['gap_rows'] as $r) {
                fputcsv($fh, ['gap', $r['analysis_number'], $r['overall_status'], 'G' . $r['green_count'] . '/A' . $r['amber_count'] . '/R' . $r['red_count'], $r['status']]);
            }
            foreach ($data['pack_rows'] as $r) {
                fputcsv($fh, ['inspection_pack', $r['pack_number'], $r['title'], $r['inspection_context'] ?? '', $r['status']]);
            }
            fclose($fh);
            exit;
        }
        $this->render('reports/inspection_readiness', [
            'pageTitle' => 'Inspection Readiness Snapshot',
            'breadcrumb' => [['label' => 'Reports', 'url' => \App\Core\Url::to('reports')], ['label' => 'Inspection Readiness']],
            'gapCounts' => $data['gap_counts'],
            'packCounts' => $data['pack_counts'],
            'gapRows' => $data['gap_rows'],
            'packRows' => $data['pack_rows'],
        ]);
    }
}
