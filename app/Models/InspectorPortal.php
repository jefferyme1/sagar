<?php
namespace App\Models;

use App\Core\Model;

/**
 * Inspector Portal — read-only inspection readiness summary.
 */
class InspectorPortal extends Model
{
    public function summary(): array
    {
        $qi = function (string $sql): int {
            try {
                return (int)$this->db->query($sql)->fetchColumn();
            } catch (\Throwable $e) {
                return 0;
            }
        };
        $wdaTotal = $qi("SELECT COUNT(*) FROM wda_licences WHERE COALESCE(status,'active')<>'void'");
        $wdaDue = $qi(
            "SELECT COUNT(*) FROM wda_licences
             WHERE COALESCE(status,'active')<>'void'
               AND review_date IS NOT NULL
               AND review_date <= DATE_ADD(CURDATE(), INTERVAL 90 DAY)"
        );

        $sopsEffective = $qi("SELECT COUNT(*) FROM sops WHERE status='effective'");
        $openRecalls = $qi("SELECT COUNT(*) FROM recalls WHERE status NOT IN ('closed','void')");
        $openComplaints = $qi("SELECT COUNT(*) FROM complaints WHERE status NOT IN ('closed','void')");
        $excursionsOpen = $qi(
            "SELECT COUNT(*) FROM temperature_excursions WHERE status IN ('open','investigating','pending_rp')"
        );
        $excursionsPendingRp = $qi("SELECT COUNT(*) FROM temperature_excursions WHERE status='pending_rp'");

        $tmTotal = $qi("SELECT COUNT(*) FROM training_matrix WHERE status NOT IN ('void','not_applicable')");
        $tmDone = $qi("SELECT COUNT(*) FROM training_matrix WHERE status='completed'");
        $compliancePct = $tmTotal > 0 ? round(($tmDone / $tmTotal) * 100, 1) : 0.0;

        $inspectionPacks = $qi(
            "SELECT COUNT(*) FROM inspection_report_packs WHERE COALESCE(status,'active')<>'void'"
        );

        $wdaRows = [];
        try {
            $wdaRows = $this->db->query(
                "SELECT w.id, w.licence_number, w.licence_type, w.review_date, w.status, c.company_name
                 FROM wda_licences w
                 LEFT JOIN company_profiles c ON c.id = w.company_id
                 WHERE COALESCE(w.status,'active')<>'void'
                 ORDER BY w.review_date ASC, w.id ASC
                 LIMIT 20"
            )->fetchAll();
        } catch (\Throwable $e) {
            $wdaRows = [];
        }

        return [
            'wda_total' => $wdaTotal,
            'wda_review_due_90' => $wdaDue,
            'wda_rows' => $wdaRows,
            'sops_effective' => $sopsEffective,
            'open_recalls' => $openRecalls,
            'open_complaints' => $openComplaints,
            'excursions_open' => $excursionsOpen,
            'excursions_pending_rp' => $excursionsPendingRp,
            'training_compliance_pct' => $compliancePct,
            'training_completed' => $tmDone,
            'training_total' => $tmTotal,
            'inspection_packs' => $inspectionPacks,
        ];
    }
}
