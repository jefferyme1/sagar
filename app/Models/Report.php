<?php
namespace App\Models;

use App\Core\Model;

/**
 * Report - aggregate queries backing the 5 Reports pages. Kept as one
 * Model since every "table" here is a report-specific aggregate rather
 * than a straightforward CRUD entity.
 */
class Report extends Model
{
    // ---- Stock Levels ----------------------------------------------

    public function stockLevelsRows(string $filter): array
    {
        $aq = Product::AVAILABLE_QTY_SQL;
        $where = ['p.status = "active"'];
        if ($filter === 'low')     { $where[] = "{$aq} > 0 AND {$aq} <= p.reorder_level"; }
        if ($filter === 'out')     { $where[] = "{$aq} = 0"; }
        if ($filter === 'reorder') { $where[] = "{$aq} <= p.reorder_level"; }
        $wsql = 'WHERE ' . implode(' AND ', $where);

        $stmt = $this->db->prepare(
            "SELECT p.*, s.company_name AS supplier_name, {$aq} AS available_qty, {$aq} AS current_stock
             FROM products p
             LEFT JOIN suppliers s ON s.id=p.supplier_id {$wsql} ORDER BY p.name ASC"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function stockLevelsAllForExport(): array
    {
        $aq = Product::AVAILABLE_QTY_SQL;
        return $this->db->query(
            "SELECT p.name, p.generic_name, p.category, p.sku, {$aq} AS current_stock, p.reorder_level, p.reorder_quantity, p.max_stock, p.unit, p.status, s.company_name AS supplier
             FROM products p LEFT JOIN suppliers s ON s.id=p.supplier_id ORDER BY p.name ASC"
        )->fetchAll();
    }

    public function stockLevelsKpi(): array
    {
        $aq = Product::AVAILABLE_QTY_SQL;
        return $this->db->query(
            "SELECT COUNT(*) total,
                    SUM(CASE WHEN {$aq}=0 THEN 1 ELSE 0 END) out_of_stock,
                    SUM(CASE WHEN {$aq}>0 AND {$aq}<=p.reorder_level THEN 1 ELSE 0 END) low_stock
             FROM products p WHERE p.status='active'"
        )->fetch();
    }

    // ---- Financial Summary ------------------------------------------

    public function financialMonthly(string $dateFrom, string $dateTo): array
    {
        $stmt = $this->db->prepare(
            "SELECT ym,COUNT(*) cnt,SUM(total) total FROM (
               SELECT DATE_FORMAT(invoice_date,'%Y-%m') ym,gross_amount total FROM customer_invoices WHERE invoice_type='final' AND payment_status NOT IN ('cancelled','void') AND invoice_date BETWEEN ? AND ?
               UNION ALL
               SELECT DATE_FORMAT(invoice_date,'%Y-%m'),gross_amount FROM supplier_invoices WHERE payment_status NOT IN ('cancelled','void') AND invoice_date BETWEEN ? AND ?
             ) x GROUP BY ym ORDER BY ym ASC"
        );
        $stmt->execute([$dateFrom, $dateTo, $dateFrom, $dateTo]);
        return $stmt->fetchAll();
    }

    public function financialTopSuppliers(string $dateFrom, string $dateTo): array
    {
        $stmt = $this->db->prepare(
            "SELECT s.company_name, COUNT(*) cnt, SUM(i.gross_amount) total
             FROM supplier_invoices i LEFT JOIN suppliers s ON s.id=i.supplier_id
             WHERE i.payment_status NOT IN ('cancelled','void') AND i.invoice_date BETWEEN ? AND ? GROUP BY i.supplier_id ORDER BY total DESC LIMIT 10"
        );
        $stmt->execute([$dateFrom, $dateTo]);
        return $stmt->fetchAll();
    }

    public function financialStatusBreakdown(string $dateFrom, string $dateTo): array
    {
        $stmt = $this->db->prepare(
            "SELECT status,COUNT(*) cnt,COALESCE(SUM(total),0) total FROM (
               SELECT payment_status status,gross_amount total FROM customer_invoices WHERE invoice_type='final' AND payment_status NOT IN ('cancelled','void') AND invoice_date BETWEEN ? AND ?
               UNION ALL SELECT payment_status,gross_amount FROM supplier_invoices WHERE payment_status NOT IN ('cancelled','void') AND invoice_date BETWEEN ? AND ?
             ) x GROUP BY status"
        );
        $stmt->execute([$dateFrom, $dateTo, $dateFrom, $dateTo]);
        return $stmt->fetchAll();
    }

    public function financialTotals(string $dateFrom, string $dateTo): array
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) cnt,COALESCE(SUM(total),0) total,COALESCE(SUM(vat),0) vat FROM (
               SELECT gross_amount total,vat_amount vat FROM customer_invoices WHERE invoice_type='final' AND payment_status NOT IN ('cancelled','void') AND invoice_date BETWEEN ? AND ?
               UNION ALL SELECT gross_amount,vat_amount FROM supplier_invoices WHERE payment_status NOT IN ('cancelled','void') AND invoice_date BETWEEN ? AND ?
             ) x"
        );
        $stmt->execute([$dateFrom, $dateTo, $dateFrom, $dateTo]);
        return $stmt->fetch();
    }

    public function financialForExport(string $dateFrom, string $dateTo): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM (
               SELECT ci.invoice_number,c.customer_name company_name,ci.invoice_date,ci.payment_status status,ci.net_amount subtotal,ci.vat_amount,ci.gross_amount total_amount
               FROM customer_invoices ci LEFT JOIN customers c ON c.id=ci.customer_id WHERE ci.invoice_type='final' AND ci.payment_status NOT IN ('cancelled','void') AND ci.invoice_date BETWEEN ? AND ?
               UNION ALL
               SELECT COALESCE(si.supplier_invoice_number,si.invoice_number),s.company_name,si.invoice_date,si.payment_status,si.net_amount,si.vat_amount,si.gross_amount
               FROM supplier_invoices si LEFT JOIN suppliers s ON s.id=si.supplier_id WHERE si.payment_status NOT IN ('cancelled','void') AND si.invoice_date BETWEEN ? AND ?
             ) x ORDER BY invoice_date DESC"
        );
        $stmt->execute([$dateFrom, $dateTo, $dateFrom, $dateTo]);
        return $stmt->fetchAll();
    }

    // ---- Supplier Performance ----------------------------------------

    private const SUPPLIER_PERFORMANCE_SQL = "
        SELECT s.id, s.company_name, s.approved_status, s.risk_level,
               COUNT(DISTINCT i.id) AS invoice_count,
               COALESCE(SUM(i.gross_amount),0) AS total_spend,
               COALESCE(SUM(CASE WHEN i.payment_status='overdue' THEN 1 ELSE 0 END),0) AS overdue_count,
               COUNT(DISTINCT sa.id) AS audit_count,
               MAX(sa.audit_date) AS last_audit_date,
               MAX(sa.capa_status) AS latest_capa_status
        FROM suppliers s
        LEFT JOIN supplier_invoices i ON i.supplier_id = s.id AND i.payment_status NOT IN ('cancelled','void')
        LEFT JOIN supplier_audits sa ON sa.supplier_id = s.id
        WHERE s.status = 'active'
        GROUP BY s.id
        ORDER BY total_spend DESC
    ";

    public function supplierPerformanceRows(): array
    {
        return $this->db->query(self::SUPPLIER_PERFORMANCE_SQL)->fetchAll();
    }

    public function supplierPerformanceForExport(): array
    {
        return $this->db->query(self::SUPPLIER_PERFORMANCE_SQL)->fetchAll();
    }

    // ---- Compliance ----------------------------------------------------

    private const COMPLIANCE_SQL = "
        SELECT s.id, s.company_name, s.approved_status, s.wda_licence_number, s.wda_expiry_date,
               s.gdp_certificate_number, s.gdp_expiry_date,
               s.gmp_certificate_number, s.gmp_expiry_date,
               MAX(sa.audit_date) AS last_audit_date,
               MAX(sa.capa_status) AS latest_capa,
               COUNT(CASE WHEN sa.capa_status IN ('open','overdue') AND sa.capa_due_date < CURDATE() THEN 1 END) AS capa_overdue_count
        FROM suppliers s
        LEFT JOIN supplier_audits sa ON sa.supplier_id = s.id
        WHERE s.status = 'active'
        GROUP BY s.id
        ORDER BY s.company_name
    ";

    public function complianceRows(): array
    {
        return $this->db->query(self::COMPLIANCE_SQL)->fetchAll();
    }

    public function complianceForExport(): array
    {
        return $this->db->query(self::COMPLIANCE_SQL)->fetchAll();
    }

    // ---- GDP operational reports (266–270 pack) ----------------------

    private function safeAll(string $sql, array $params = []): array
    {
        try {
            if ($params === []) {
                return $this->db->query($sql)->fetchAll();
            }
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function safeRow(string $sql, array $params = []): array
    {
        try {
            if ($params === []) {
                $row = $this->db->query($sql)->fetch();
            } else {
                $stmt = $this->db->prepare($sql);
                $stmt->execute($params);
                $row = $stmt->fetch();
            }
            return is_array($row) ? $row : [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** Open QMS summary — deviations / CAPAs / complaints / recalls still open. */
    public function openQmsSummary(): array
    {
        $counts = [
            'deviations' => (int)($this->safeRow("SELECT COUNT(*) c FROM deviations WHERE status NOT IN ('closed','void')")['c'] ?? 0),
            'capas' => (int)($this->safeRow("SELECT COUNT(*) c FROM capas WHERE status NOT IN ('completed','closed','void')")['c'] ?? 0),
            'complaints' => (int)($this->safeRow("SELECT COUNT(*) c FROM complaints WHERE status NOT IN ('closed','void')")['c'] ?? 0),
            'recalls' => (int)($this->safeRow("SELECT COUNT(*) c FROM recalls WHERE status NOT IN ('closed','void')")['c'] ?? 0),
        ];
        $rows = [];
        foreach ($this->safeAll("SELECT 'deviation' AS kind, id, deviation_number AS ref, title, status, deviation_date AS event_date, site_id FROM deviations WHERE status NOT IN ('closed','void')") as $r) {
            $rows[] = $r;
        }
        foreach ($this->safeAll("SELECT 'capa' AS kind, id, capa_number AS ref, title, status, created_at AS event_date, site_id FROM capas WHERE status NOT IN ('completed','closed','void')") as $r) {
            $rows[] = $r;
        }
        foreach ($this->safeAll("SELECT 'complaint' AS kind, id, complaint_number AS ref, title, status, received_date AS event_date, site_id FROM complaints WHERE status NOT IN ('closed','void')") as $r) {
            $rows[] = $r;
        }
        foreach ($this->safeAll("SELECT 'recall' AS kind, id, recall_number AS ref, CONCAT('Batch ', batch_number) AS title, status, date_received AS event_date, site_id FROM recalls WHERE status NOT IN ('closed','void')") as $r) {
            $rows[] = $r;
        }
        return ['counts' => $counts, 'rows' => $rows];
    }

    public function trainingOverdueRows(): array
    {
        return $this->safeAll(
            "SELECT tm.id, tm.training_title, tm.due_date, tm.status, tm.role_snapshot, u.name AS user_name, sp.site_name
             FROM training_matrix tm
             LEFT JOIN users u ON u.id = tm.user_id
             LEFT JOIN site_profiles sp ON sp.id = tm.site_id
             WHERE tm.status NOT IN ('completed','not_applicable','void')
               AND (tm.status = 'overdue' OR (tm.due_date IS NOT NULL AND tm.due_date < CURDATE()))
             ORDER BY tm.due_date ASC, tm.id ASC"
        );
    }

    public function calibrationDueRows(int $days = 60): array
    {
        return $this->safeAll(
            "SELECT cc.id, cc.calibration_date, cc.next_due_date, cc.result, cc.status, ea.asset_tag, ea.asset_name, sp.site_name, c.company_name AS contractor_name
             FROM calibration_certificates cc
             LEFT JOIN equipment_assets ea ON ea.id = cc.asset_id
             LEFT JOIN site_profiles sp ON sp.id = cc.site_id
             LEFT JOIN contractors c ON c.id = cc.contractor_id
             WHERE cc.status <> 'void'
               AND cc.next_due_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
             ORDER BY cc.next_due_date ASC",
            [$days]
        );
    }

    public function temperatureExcursionsOpenRows(): array
    {
        return $this->safeAll(
            "SELECT te.id, te.excursion_number, te.area_equipment, te.status, te.detected_at, te.min_temp, te.max_temp, te.disposition, sp.site_name
             FROM temperature_excursions te
             LEFT JOIN site_profiles sp ON sp.id = te.site_id
             WHERE te.status NOT IN ('closed','void')
             ORDER BY te.detected_at DESC"
        );
    }

    public function stockExpiryRiskRows(int $days = 90): array
    {
        return $this->safeAll(
            "SELECT sb.id, sb.batch_number, sb.expiry_date, sb.quantity_available, sb.status, p.name AS product_name, p.sku, sp.site_name
             FROM stock_batches sb
             LEFT JOIN products p ON p.id = sb.product_id
             LEFT JOIN site_profiles sp ON sp.id = sb.site_id
             WHERE sb.status <> 'void'
               AND sb.quantity_available > 0
               AND sb.expiry_date IS NOT NULL
               AND sb.expiry_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
             ORDER BY sb.expiry_date ASC",
            [$days]
        );
    }

    public function approvalPendingRows(): array
    {
        $rows = [];
        foreach ($this->safeAll(
            "SELECT 'supplier' AS party_type, id, company_name AS name, approved_status AS approval_status, risk_level, status
             FROM suppliers WHERE status <> 'void' AND approved_status IN ('pending')
             ORDER BY company_name"
        ) as $r) {
            $rows[] = $r;
        }
        foreach ($this->safeAll(
            "SELECT 'customer' AS party_type, id, customer_name AS name, approval_status, risk_rating AS risk_level, account_status AS status
             FROM customers WHERE COALESCE(account_status,'active') = 'active' AND approval_status IN ('pending')
             ORDER BY customer_name"
        ) as $r) {
            $rows[] = $r;
        }
        return $rows;
    }

    public function temperatureComplianceRows(int $days = 30): array
    {
        return $this->safeAll(
            "SELECT tl.id, tl.log_date, tl.log_time, tl.location, tl.location_label, tl.temp_celsius, tl.out_of_range, tl.deviation_notes, sp.site_name, u.name AS recorded_by_name
             FROM temperature_logs tl
             LEFT JOIN site_profiles sp ON sp.id = tl.site_id
             LEFT JOIN users u ON u.id = tl.recorded_by
             WHERE tl.status <> 'void'
               AND tl.out_of_range = 1
               AND tl.log_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
             ORDER BY tl.log_date DESC, tl.log_time DESC",
            [$days]
        );
    }

    public function temperatureComplianceSummary(int $days = 30): array
    {
        $row = $this->safeRow(
            "SELECT COUNT(*) total_logs,
                    SUM(CASE WHEN out_of_range=1 THEN 1 ELSE 0 END) oor_logs
             FROM temperature_logs
             WHERE status <> 'void' AND log_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)",
            [$days]
        );
        $total = (int)($row['total_logs'] ?? 0);
        $oor = (int)($row['oor_logs'] ?? 0);
        return [
            'total_logs' => $total,
            'oor_logs' => $oor,
            'in_range' => max(0, $total - $oor),
            'compliance_pct' => $total > 0 ? round(100 * ($total - $oor) / $total, 1) : null,
        ];
    }

    /** Inspection readiness snapshot — gap analyses + inspection packs. */
    public function inspectionReadinessSnapshot(): array
    {
        $gapCounts = $this->safeRow(
            "SELECT COUNT(*) total,
                    SUM(CASE WHEN overall_status='inspection_ready' THEN 1 ELSE 0 END) ready,
                    SUM(CASE WHEN overall_status='minor_actions' THEN 1 ELSE 0 END) minor_actions,
                    SUM(CASE WHEN overall_status='major_actions' THEN 1 ELSE 0 END) major_actions,
                    SUM(CASE WHEN overall_status='not_ready' THEN 1 ELSE 0 END) not_ready
             FROM gdp_gap_analyses WHERE status <> 'void'"
        );
        $packCounts = $this->safeRow(
            "SELECT COUNT(*) total,
                    SUM(CASE WHEN status='draft' THEN 1 ELSE 0 END) draft,
                    SUM(CASE WHEN status='prepared' THEN 1 ELSE 0 END) prepared,
                    SUM(CASE WHEN status='reviewed' THEN 1 ELSE 0 END) reviewed,
                    SUM(CASE WHEN status='issued' THEN 1 ELSE 0 END) issued
             FROM inspection_report_packs WHERE status <> 'void'"
        );
        $gapRows = $this->safeAll(
            "SELECT id, analysis_number, assessment_date, overall_status, status, green_count, amber_count, red_count
             FROM gdp_gap_analyses WHERE status <> 'void' ORDER BY assessment_date DESC LIMIT 50"
        );
        $packRows = $this->safeAll(
            "SELECT id, pack_number, title, status, period_start, period_end, inspection_context
             FROM inspection_report_packs WHERE status <> 'void' ORDER BY created_at DESC LIMIT 50"
        );
        return [
            'gap_counts' => $gapCounts,
            'pack_counts' => $packCounts,
            'gap_rows' => $gapRows,
            'pack_rows' => $packRows,
        ];
    }
}
