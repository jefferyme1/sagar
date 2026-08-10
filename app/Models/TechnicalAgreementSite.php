<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Multi-site coverage for Technical Agreements (One/Two/Both/All → site_profiles).
 */
class TechnicalAgreementSite extends Model
{
    public function forAgreement(int $taId): array
    {
        $s = $this->db->prepare(
            "SELECT tas.*, sp.site_name, sp.site_code
             FROM technical_agreement_sites tas
             JOIN site_profiles sp ON sp.id = tas.site_id
             WHERE tas.ta_id=? AND COALESCE(tas.status,'active')<>'void'
             ORDER BY sp.site_name"
        );
        $s->execute([$taId]);
        return $s->fetchAll();
    }

    /** @return list<int> */
    public function siteIds(int $taId): array
    {
        return array_map('intval', array_column($this->forAgreement($taId), 'site_id'));
    }

    /**
     * Replace active site set (soft-void removed; reactivate or insert).
     * @param list<int> $siteIds
     */
    public function syncSites(int $taId, array $siteIds): void
    {
        $wanted = [];
        foreach ($siteIds as $sid) {
            $sid = (int)$sid;
            if ($sid > 0) {
                $wanted[$sid] = true;
            }
        }
        $existing = $this->db->prepare('SELECT id, site_id, status FROM technical_agreement_sites WHERE ta_id=?');
        $existing->execute([$taId]);
        $bySite = [];
        foreach ($existing->fetchAll() as $row) {
            $bySite[(int)$row['site_id']] = $row;
        }

        foreach ($bySite as $siteId => $row) {
            if (!isset($wanted[$siteId]) && ($row['status'] ?? '') !== 'void') {
                SoftLifecycle::void(
                    'technical_agreement_sites',
                    (int)$row['id'],
                    'Removed from TA site coverage',
                    'Technical Agreements',
                    'technical_agreement_site',
                    'TA#' . $taId . '/site#' . $siteId
                );
            }
        }

        foreach (array_keys($wanted) as $siteId) {
            if (isset($bySite[$siteId])) {
                if (($bySite[$siteId]['status'] ?? '') === 'void') {
                    $this->db->prepare(
                        "UPDATE technical_agreement_sites SET status='active', void_reason=NULL, status_changed_at=NOW() WHERE id=?"
                    )->execute([(int)$bySite[$siteId]['id']]);
                }
            } else {
                $this->db->prepare(
                    'INSERT INTO technical_agreement_sites (ta_id, site_id, status, status_changed_at) VALUES (?,?,\'active\',NOW())'
                )->execute([$taId, $siteId]);
            }
        }
    }
}
