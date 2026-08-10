<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Helpers\Auth;
use App\Models\Qualification;
use App\Services\AuthorityDelegationService;

class DashboardController extends Controller
{
    public function indexAction(): void
    {
        $this->requireLogin();
        $db = Database::connection();

        generateSystemNotifications();

        $can = static fn(string $module, string $action = 'view'): bool => Auth::hasAccess($module, $action);
        $canAny = static function (array $modules, string $action = 'view') use ($can): bool {
            foreach ($modules as $m) {
                if ($can($m, $action)) {
                    return true;
                }
            }
            return false;
        };

        $totalActiveSuppliers = 0;
        $pendingApprovals = 0;
        $pendingCustomerApprovals = 0;
        $pendingSupplierApprovals = 0;
        $partnerApprovalsHref = '';
        $licenceExpiryWarnings = [];
        $expiringCount = 0;
        $overdueCapaCount = 0;
        $pendingPartners = [];
        $recentAudits = [];
        $expiredLicences = [];
        $soonLicences = [];

        $canViewCustomers = $can('customers', 'view');
        $canViewSuppliers = $can('suppliers', 'view');
        $partnerApprovals = self::loadPendingPartnerApprovals(
            $db,
            $canViewCustomers,
            $canViewSuppliers,
            $can('reports', 'view')
        );
        $pendingApprovals = $partnerApprovals['total'];
        $pendingCustomerApprovals = $partnerApprovals['customer_count'];
        $pendingSupplierApprovals = $partnerApprovals['supplier_count'];
        $partnerApprovalsHref = $partnerApprovals['href'];
        $pendingPartners = $partnerApprovals['rows'];

        if ($canViewSuppliers) {
            $totalActiveSuppliers = (int)$db->query("SELECT COUNT(*) FROM suppliers WHERE status='active'")->fetchColumn();
            $licenceExpiryWarnings = getLicenceExpiryWarnings();
            $expiringCount = count($licenceExpiryWarnings);
            $overdueCapaCount = (int)$db->query(
                "SELECT COUNT(*) FROM supplier_audits
                 WHERE capa_required=1 AND capa_status IN ('open','overdue')
                   AND (capa_due_date < CURDATE() OR capa_status='overdue')"
            )->fetchColumn();
            $recentAudits = $db->query(
                "SELECT sa.id, sa.supplier_id, sa.audit_date, sa.overall_rating, sa.report_reference,
                        sa.capa_status, s.company_name
                 FROM supplier_audits sa
                 JOIN suppliers s ON s.id = sa.supplier_id
                 ORDER BY sa.audit_date DESC
                 LIMIT 5"
            )->fetchAll();
            $expiredLicences = array_filter($licenceExpiryWarnings, fn($w) => $w['status'] === 'expired');
            $soonLicences    = array_filter($licenceExpiryWarnings, fn($w) => $w['status'] === 'expiring_soon');
        }

        $totalInvoices = 0;
        $outstandingValue = 0.0;
        $recentInvoices = [];
        $statusMap = [];
        if ($canAny(['customer_invoices', 'supplier_invoices', 'accounts_finance'])) {
            $partsCount = [];
            $partsOutstanding = [];
            if ($can('customer_invoices') || $can('accounts_finance')) {
                $partsCount[] = "(SELECT COUNT(*) FROM customer_invoices WHERE invoice_type='final')";
                $partsOutstanding[] = "(SELECT COALESCE(SUM(gross_amount),0) FROM customer_invoices WHERE invoice_type='final' AND payment_status IN ('sent','pending','part_paid','overdue'))";
            } else {
                $partsCount[] = '0';
                $partsOutstanding[] = '0';
            }
            if ($can('supplier_invoices') || $can('accounts_finance')) {
                $partsCount[] = '(SELECT COUNT(*) FROM supplier_invoices)';
                $partsOutstanding[] = "(SELECT COALESCE(SUM(gross_amount),0) FROM supplier_invoices WHERE payment_status IN ('received','pending','part_paid','overdue'))";
            } else {
                $partsCount[] = '0';
                $partsOutstanding[] = '0';
            }
            $totalInvoices = (int)$db->query('SELECT ' . implode(' + ', $partsCount))->fetchColumn();
            $outstandingValue = (float)$db->query('SELECT ' . implode(' + ', $partsOutstanding))->fetchColumn();

            $union = [];
            if ($can('customer_invoices') || $can('accounts_finance')) {
                $union[] = "SELECT ci.id,ci.invoice_number,c.customer_name company_name,ci.invoice_date,ci.gross_amount total_amount,ci.payment_status status,CONCAT('/customer-invoice/',ci.id) url,ci.created_at FROM customer_invoices ci LEFT JOIN customers c ON c.id=ci.customer_id";
            }
            if ($can('supplier_invoices') || $can('accounts_finance')) {
                $union[] = "SELECT si.id,COALESCE(si.supplier_invoice_number,si.invoice_number),s.company_name,si.invoice_date,si.gross_amount,si.payment_status,CONCAT('/supplier-invoice/',si.id),si.created_at FROM supplier_invoices si LEFT JOIN suppliers s ON s.id=si.supplier_id";
            }
            if ($union !== []) {
                $recentInvoices = $db->query(
                    'SELECT * FROM (' . implode(' UNION ALL ', $union) . ') x ORDER BY created_at DESC LIMIT 5'
                )->fetchAll();
                $statusParts = [];
                if ($can('customer_invoices') || $can('accounts_finance')) {
                    $statusParts[] = "SELECT payment_status status,gross_amount total FROM customer_invoices WHERE invoice_type='final'";
                }
                if ($can('supplier_invoices') || $can('accounts_finance')) {
                    $statusParts[] = 'SELECT payment_status,gross_amount FROM supplier_invoices';
                }
                $vbs = $db->query(
                    'SELECT status,COUNT(*) cnt,COALESCE(SUM(total),0) total FROM (' . implode(' UNION ALL ', $statusParts) . ') x GROUP BY status'
                )->fetchAll();
                foreach ($vbs as $r) {
                    $statusMap[$r['status']] = $r;
                }
            }
        }

        $lowStockCount = 0;
        $outOfStockCount = 0;
        $lowStockProducts = [];
        if ($can('products')) {
            try {
                $aq = \App\Models\Product::AVAILABLE_QTY_SQL;
                $lowStockCount   = (int)$db->query("SELECT COUNT(*) FROM products p WHERE p.status='active' AND {$aq} > 0 AND {$aq} <= p.reorder_level")->fetchColumn();
                $outOfStockCount = (int)$db->query("SELECT COUNT(*) FROM products p WHERE p.status='active' AND {$aq} = 0")->fetchColumn();
                $lowStockProducts = $db->query(
                    "SELECT p.id, p.name, {$aq} AS current_stock, p.reorder_level, p.unit
                     FROM products p
                     WHERE p.status='active' AND {$aq} <= p.reorder_level
                     ORDER BY current_stock ASC LIMIT 5"
                )->fetchAll();
            } catch (\Exception $e) {
                error_log('[dashboard products] ' . $e->getMessage());
            }
        }

        $unreadNotifCount = $can('notifications') ? getUnreadNotificationCount() : 0;

        $todayTempReadings = 0;
        $todayOorCount = 0;
        $recentOorTemps = [];
        if ($can('temperature_logs')) {
            try {
                $tempKpi = $db->query("SELECT COUNT(*) cnt, COALESCE(SUM(out_of_range),0) oor FROM temperature_logs WHERE log_date = CURDATE()")->fetch();
                $todayTempReadings = (int)$tempKpi['cnt'];
                $todayOorCount     = (int)$tempKpi['oor'];
                $recentOorTemps = $db->query(
                    "SELECT tl.*, u.name AS recorded_by_name
                     FROM temperature_logs tl
                     LEFT JOIN users u ON u.id=tl.recorded_by
                     WHERE tl.out_of_range=1
                     ORDER BY tl.log_date DESC, tl.log_time DESC
                     LIMIT 5"
                )->fetchAll();
            } catch (\Exception $e) {
                error_log('[dashboard temperature_logs] ' . $e->getMessage());
            }
        }

        $openPoCount = 0;
        if ($can('purchase_orders')) {
            try {
                $openPoCount = (int)$db->query(
                    "SELECT COUNT(*) FROM purchase_orders WHERE status IN ('submitted','acknowledged','partially_received')"
                )->fetchColumn();
            } catch (\Exception $e) {
                error_log('[dashboard purchase_orders] ' . $e->getMessage());
            }
        }

        $activeContractsCount = 0;
        $expiringContractCount = 0;
        if ($can('contracts')) {
            try {
                $activeContractsCount  = (int)$db->query("SELECT COUNT(*) FROM contracts WHERE status='active'")->fetchColumn();
                $expiringContractCount = (int)$db->query(
                    "SELECT COUNT(*) FROM contracts WHERE status='active' AND end_date IS NOT NULL AND end_date <= DATE_ADD(CURDATE(), INTERVAL 60 DAY)"
                )->fetchColumn();
            } catch (\Exception $e) {
                error_log('[dashboard contracts] ' . $e->getMessage());
            }
        }

        $recentActivity = [];
        if ($can('activity_log')) {
            $recentActivity = $db->query(
                "SELECT al.*, u.name AS user_name
                 FROM activity_log al LEFT JOIN users u ON u.id = al.user_id
                 ORDER BY al.created_at DESC LIMIT 10"
            )->fetchAll();
        }

        $qmsKpis = [
            'open_deviations' => 0,
            'open_capas' => 0,
            'open_recalls' => 0,
            'falsified_open' => 0,
            'defective_open' => 0,
            'audit_actions' => 0,
            'training_overdue' => 0,
            'premises_actions' => 0,
            'calibration_due' => 0,
            'gap_red' => 0,
            'gap_amber' => 0,
        ];

        if ($can('deviations')) {
            try {
                $qmsKpis['open_deviations'] = (int)$db->query("SELECT COUNT(*) FROM deviations WHERE status NOT IN ('closed','void')")->fetchColumn();
            } catch (\Exception $e) {
                error_log('[dashboard deviations] ' . $e->getMessage());
            }
        }
        if ($can('capas')) {
            try {
                $qmsKpis['open_capas'] = (int)$db->query("SELECT COUNT(*) FROM capas WHERE status NOT IN ('completed','closed','void')")->fetchColumn();
            } catch (\Exception $e) {
                error_log('[dashboard capas] ' . $e->getMessage());
            }
        }
        if ($can('recalls')) {
            try {
                $qmsKpis['open_recalls'] = (int)$db->query("SELECT COUNT(*) FROM recalls WHERE status NOT IN ('closed','void')")->fetchColumn();
            } catch (\Exception $e) {
                error_log('[dashboard recalls] ' . $e->getMessage());
            }
        }
        if ($can('falsified_medicines')) {
            try {
                $qmsKpis['falsified_open'] = (int)$db->query("SELECT COUNT(*) FROM falsified_medicines WHERE status NOT IN ('closed','void')")->fetchColumn();
            } catch (\Exception $e) {
                error_log('[dashboard falsified] ' . $e->getMessage());
            }
        }
        if ($can('defective_stock')) {
            try {
                $qmsKpis['defective_open'] = (int)$db->query("SELECT COUNT(*) FROM defective_stock WHERE status NOT IN ('closed','void','disposed','released')")->fetchColumn();
            } catch (\Exception $e) {
                error_log('[dashboard defective] ' . $e->getMessage());
            }
        }
        if ($can('audits')) {
            try {
                $qmsKpis['audit_actions'] = (int)$db->query("SELECT COUNT(*) FROM audits WHERE status NOT IN ('closed','void') OR (capa_required=1 AND capa_id IS NULL)")->fetchColumn();
            } catch (\Exception $e) {
                error_log('[dashboard audits] ' . $e->getMessage());
            }
        }
        if ($can('training_matrix') || $can('sop_signoffs')) {
            try {
                $parts = [];
                if ($can('training_matrix')) {
                    $parts[] = "(SELECT COUNT(*) FROM training_matrix WHERE due_date<CURDATE() AND status NOT IN ('completed','not_applicable'))";
                } else {
                    $parts[] = '0';
                }
                if ($can('sop_signoffs')) {
                    $parts[] = "(SELECT COUNT(*) FROM sop_signoffs WHERE due_date<CURDATE() AND status='pending')";
                } else {
                    $parts[] = '0';
                }
                $qmsKpis['training_overdue'] = (int)$db->query('SELECT ' . implode(' + ', $parts))->fetchColumn();
            } catch (\Exception $e) {
                error_log('[dashboard training] ' . $e->getMessage());
            }
        }
        if ($can('premises_checks')) {
            try {
                $qmsKpis['premises_actions'] = (int)$db->query(
                    "SELECT (SELECT COUNT(*) FROM premises_checks WHERE status IN ('issue_found','follow_up_required'))
                          + (SELECT COUNT(*) FROM cleaning_logs WHERE status IN ('issue_found','follow_up_required'))
                          + (SELECT COUNT(*) FROM pest_control_logs WHERE status IN ('issue_found','follow_up_required'))
                          + (SELECT COUNT(*) FROM fire_safety_records WHERE status IN ('issue_found','follow_up_required'))"
                )->fetchColumn();
            } catch (\Exception $e) {
                error_log('[dashboard premises_checks] ' . $e->getMessage());
            }
        }
        if ($can('premises_equipment')) {
            try {
                $qmsKpis['calibration_due'] = (int)$db->query(
                    "SELECT COUNT(*) FROM calibration_certificates WHERE next_due_date <= DATE_ADD(CURDATE(), INTERVAL 60 DAY)"
                )->fetchColumn();
            } catch (\Exception $e) {
                error_log('[dashboard calibration] ' . $e->getMessage());
            }
        }
        if ($can('gdp_gap_analysis')) {
            try {
                $gap = $db->query("SELECT red_count, amber_count FROM gdp_gap_analyses ORDER BY assessment_date DESC, id DESC LIMIT 1")->fetch();
                if ($gap) {
                    $qmsKpis['gap_red'] = (int)$gap['red_count'];
                    $qmsKpis['gap_amber'] = (int)$gap['amber_count'];
                }
            } catch (\Exception $e) {
                error_log('[dashboard gdp_gap] ' . $e->getMessage());
            }
        }

        $role = (string)(Session::get('user_role') ?? '');
        $roleFocus = match ($role) {
            'rp', 'deputy_rp' => [
                'title' => 'Your priority queue',
                'subtitle' => 'RP / Deputy RP — items that usually need attention first',
                'items' => [
                    ['label' => 'QMS CAPAs Open', 'value' => $qmsKpis['open_capas'], 'href' => 'capa', 'icon' => 'bi-wrench', 'tone' => 'danger', 'module' => 'capas', 'kpi' => 'open_capas'],
                    ['label' => 'Open deviations', 'value' => $qmsKpis['open_deviations'], 'href' => 'deviation', 'icon' => 'bi-exclamation-triangle', 'tone' => 'warning', 'module' => 'deviations', 'kpi' => 'open_deviations'],
                    ['label' => 'Open recalls', 'value' => $qmsKpis['open_recalls'], 'href' => 'recall', 'icon' => 'bi-megaphone', 'tone' => 'danger', 'module' => 'recalls', 'kpi' => 'open_recalls'],
                    ['label' => 'Training overdue', 'value' => $qmsKpis['training_overdue'], 'href' => 'training-matrix', 'icon' => 'bi-mortarboard', 'tone' => 'warning', 'module' => 'training_matrix', 'kpi' => 'training_overdue'],
                ],
            ],
            'warehouse', 'manager' => [
                'title' => 'Your priority queue',
                'subtitle' => 'Operations — stock, orders and cold-chain signals',
                'items' => [
                    ['label' => 'Low stock SKUs', 'value' => $lowStockCount, 'href' => $can('reports') ? 'report/stock-levels?filter=low' : '', 'icon' => 'bi-box-seam', 'tone' => 'warning', 'module' => 'products', 'kpi' => 'low_stock'],
                    ['label' => 'Out of stock', 'value' => $outOfStockCount, 'href' => $can('reports') ? 'report/stock-levels?filter=out' : '', 'icon' => 'bi-x-octagon', 'tone' => 'danger', 'module' => 'products', 'kpi' => 'out_of_stock'],
                    ['label' => 'Open POs', 'value' => $openPoCount, 'href' => 'purchase-order?status=submitted', 'icon' => 'bi-cart-check', 'tone' => 'primary', 'module' => 'purchase_orders', 'kpi' => 'open_pos'],
                    ['label' => 'Temp OOR today', 'value' => $todayOorCount, 'href' => 'temperature-log?oor=1', 'icon' => 'bi-thermometer-high', 'tone' => 'danger', 'module' => 'temperature_logs', 'kpi' => 'temp_oor'],
                ],
            ],
            'inspector' => [
                'title' => 'Your priority queue',
                'subtitle' => 'Inspection readiness snapshot',
                'items' => [
                    ['label' => 'Open audits', 'value' => $qmsKpis['audit_actions'], 'href' => 'audit', 'icon' => 'bi-clipboard-check', 'tone' => 'primary', 'module' => 'audits', 'kpi' => 'audit_actions'],
                    ['label' => 'Gap red', 'value' => $qmsKpis['gap_red'], 'href' => 'gdp-gap-analysis', 'icon' => 'bi-clipboard-data', 'tone' => 'danger', 'module' => 'gdp_gap_analysis', 'kpi' => 'gap_red'],
                    ['label' => 'Gap amber', 'value' => $qmsKpis['gap_amber'], 'href' => 'gdp-gap-analysis', 'icon' => 'bi-clipboard-data', 'tone' => 'warning', 'module' => 'gdp_gap_analysis', 'kpi' => 'gap_amber'],
                    ['label' => 'Open recalls', 'value' => $qmsKpis['open_recalls'], 'href' => 'recall', 'icon' => 'bi-megaphone', 'tone' => 'danger', 'module' => 'recalls', 'kpi' => 'open_recalls'],
                ],
            ],
            default => [
                'title' => 'Start here',
                'subtitle' => 'Trading and quality pulse for your role',
                'items' => [
                    ['label' => 'Active suppliers', 'value' => $totalActiveSuppliers, 'href' => 'supplier', 'icon' => 'bi-buildings', 'tone' => 'primary', 'module' => 'suppliers', 'kpi' => 'active_suppliers'],
                    ['label' => 'Partner approvals pending', 'value' => $pendingApprovals, 'href' => $partnerApprovalsHref, 'icon' => 'bi-hourglass-split', 'tone' => 'warning', 'module' => $canViewSuppliers ? 'suppliers' : 'customers', 'kpi' => 'pending_approvals'],
                    ['label' => 'QMS CAPAs Open', 'value' => $qmsKpis['open_capas'], 'href' => 'capa', 'icon' => 'bi-wrench', 'tone' => 'danger', 'module' => 'capas', 'kpi' => 'open_capas'],
                    ['label' => 'Low stock SKUs', 'value' => $lowStockCount, 'href' => $can('reports') ? 'report/stock-levels?filter=low' : '', 'icon' => 'bi-box-seam', 'tone' => 'warning', 'module' => 'products', 'kpi' => 'low_stock'],
                ],
            ],
        };

        $roleFocus['items'] = array_values(array_filter(
            $roleFocus['items'],
            static function (array $item) use ($can): bool {
                $mod = (string)($item['module'] ?? '');
                return $mod === '' || $can($mod, 'view');
            }
        ));

        // Phase 1B.1 — one Start-here / role-priority item (not a second main KPI).
        // Eligible: qualifications view + (role rp OR active dated RP delegation). Do not use the global RP helper.
        $uid = (int)(Session::get('user_id') ?? 0);
        $pendingRpPartnerCount = 0;
        $showPendingRpItem = false;
        if ($uid > 0 && $can('qualifications', 'view')
            && ($role === 'rp' || AuthorityDelegationService::hasActiveRpDelegation($uid))
        ) {
            $pendingRpPartnerCount = (new Qualification())->countPendingRpDossiers();
            $showPendingRpItem = true;
        }
        if ($showPendingRpItem) {
            $already = false;
            foreach ($roleFocus['items'] as $it) {
                if (($it['kpi'] ?? '') === 'pending_rp_partner_dossiers') {
                    $already = true;
                    break;
                }
            }
            if (!$already) {
                array_unshift($roleFocus['items'], [
                    'label' => 'Partner dossiers awaiting RP approval',
                    'value' => $pendingRpPartnerCount,
                    'href' => 'qualification?dossier_status=pending_rp',
                    'icon' => 'bi-person-check',
                    'tone' => 'warning',
                    'module' => 'qualifications',
                    'kpi' => 'pending_rp_partner_dossiers',
                ]);
            }
        }

        // Same-variable duplicate suppression for main KPI cards already shown in Start here.
        // Exact key match only — separate Start-here Gap metrics must not suppress the combined main card.
        $suppressMainKpis = [];
        foreach ($roleFocus['items'] as $item) {
            $kpi = (string)($item['kpi'] ?? '');
            if ($kpi !== '') {
                $suppressMainKpis[$kpi] = true;
            }
        }

        $this->render('dashboard/index', [
            'pageTitle'              => 'Dashboard',
            'totalActiveSuppliers'   => $totalActiveSuppliers,
            'pendingApprovals'       => $pendingApprovals,
            'pendingCustomerApprovals' => $pendingCustomerApprovals,
            'pendingSupplierApprovals' => $pendingSupplierApprovals,
            'partnerApprovalsHref'   => $partnerApprovalsHref,
            'totalInvoices'          => $totalInvoices,
            'outstandingValue'       => $outstandingValue,
            'expiringCount'          => $expiringCount,
            'overdueCapaCount'       => $overdueCapaCount,
            'lowStockCount'          => $lowStockCount,
            'outOfStockCount'        => $outOfStockCount,
            'unreadNotifCount'       => $unreadNotifCount,
            'todayTempReadings'      => $todayTempReadings,
            'todayOorCount'          => $todayOorCount,
            'openPoCount'            => $openPoCount,
            'activeContractsCount'   => $activeContractsCount,
            'expiringContractCount'  => $expiringContractCount,
            'expiredLicences'        => $expiredLicences,
            'soonLicences'           => $soonLicences,
            'pendingPartners'        => $pendingPartners,
            'recentAudits'           => $recentAudits,
            'recentInvoices'         => $recentInvoices,
            'recentActivity'         => $recentActivity,
            'statusMap'              => $statusMap,
            'lowStockProducts'       => $lowStockProducts,
            'recentOorTemps'         => $recentOorTemps,
            'qmsKpis'                => $qmsKpis,
            'roleFocus'              => $roleFocus,
            'suppressMainKpis'       => $suppressMainKpis,
        ]);
    }

    /**
     * @return array{
     *   total:int,
     *   customer_count:int,
     *   supplier_count:int,
     *   href:string,
     *   rows:list<array<string,mixed>>
     * }
     */
    private static function loadPendingPartnerApprovals(
        \PDO $db,
        bool $canViewCustomers,
        bool $canViewSuppliers,
        bool $canViewReports
    ): array {
        $customerCount = 0;
        $supplierCount = 0;
        $union = [];

        if ($canViewCustomers) {
            $customerWhere = "c.approval_status='pending'
                AND COALESCE(c.account_status,'active')='active'";
            $customerCount = (int)$db->query(
                "SELECT COUNT(*) FROM customers c WHERE {$customerWhere}"
            )->fetchColumn();
            $union[] = "SELECT c.id, 'customer' AS party_type, c.customer_name AS partner_name,
                    c.main_contact_name AS contact_name, c.risk_rating AS risk_level,
                    c.onboarding_date, c.created_at
                FROM customers c
                WHERE {$customerWhere}";
        }

        if ($canViewSuppliers) {
            $supplierWhere = "s.approved_status='pending'
                AND COALESCE(s.status,'active')='active'";
            $supplierCount = (int)$db->query(
                "SELECT COUNT(*) FROM suppliers s WHERE {$supplierWhere}"
            )->fetchColumn();
            $union[] = "SELECT s.id, 'supplier' AS party_type, s.company_name AS partner_name,
                    s.contact_name, s.risk_level, s.onboarding_date, s.created_at
                FROM suppliers s
                WHERE {$supplierWhere}";
        }

        $rows = [];
        if ($union !== []) {
            $rows = $db->query(
                'SELECT * FROM (' . implode(' UNION ALL ', $union) . ') pending_partners
                 ORDER BY created_at ASC, party_type ASC, id ASC
                 LIMIT 5'
            )->fetchAll();
        }

        if ($canViewCustomers && $canViewSuppliers) {
            $href = $canViewReports ? 'report/approval-pending' : '#partner-approval-queue';
        } elseif ($canViewCustomers) {
            $href = 'customer?approval_status=pending';
        } elseif ($canViewSuppliers) {
            $href = 'supplier?approved_status=pending';
        } else {
            $href = '';
        }

        return [
            'total' => $customerCount + $supplierCount,
            'customer_count' => $customerCount,
            'supplier_count' => $supplierCount,
            'href' => $href,
            'rows' => $rows,
        ];
    }
}
