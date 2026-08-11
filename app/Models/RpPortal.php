<?php
namespace App\Models;

use App\Core\Model;

/**
 * RP Portal — Responsible Person / Deputy RP operational dashboard KPIs.
 */
class RpPortal extends Model
{
    public function kpis(): array
    {
        $qi = function (string $sql): int {
            try {
                return (int)$this->db->query($sql)->fetchColumn();
            } catch (\Throwable $e) {
                return 0;
            }
        };

        return [
            'open_capas' => $qi("SELECT COUNT(*) FROM capas WHERE status NOT IN ('completed','closed','void')"),
            'open_deviations' => $qi("SELECT COUNT(*) FROM deviations WHERE status NOT IN ('closed','void')"),
            'open_recalls' => $qi("SELECT COUNT(*) FROM recalls WHERE status NOT IN ('closed','void')"),
            'excursions_pending_rp' => $qi("SELECT COUNT(*) FROM temperature_excursions WHERE status='pending_rp'"),
            'training_overdue' => $qi(
                "SELECT (SELECT COUNT(*) FROM training_matrix WHERE due_date<CURDATE() AND status NOT IN ('completed','not_applicable','void'))
                 + (SELECT COUNT(*) FROM sop_signoffs WHERE due_date<CURDATE() AND status='pending')"
            ),
            'licence_expiry' => $qi(
                "SELECT COUNT(*) FROM wda_licences
                 WHERE COALESCE(status,'active')<>'void'
                   AND review_date IS NOT NULL
                   AND review_date <= DATE_ADD(CURDATE(), INTERVAL 90 DAY)"
            ),
            'sop_signoffs_due' => $qi(
                "SELECT COUNT(*) FROM sop_signoffs WHERE status='pending' AND (due_date IS NULL OR due_date <= DATE_ADD(CURDATE(), INTERVAL 14 DAY))"
            ),
        ];
    }

    /** Active staff for message-to-staff form. */
    public function staffUsers(): array
    {
        try {
            return $this->db->query(
                "SELECT id, name, email, role FROM users
                 WHERE status='active' AND role NOT IN ('admin')
                 ORDER BY name"
            )->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }
}
