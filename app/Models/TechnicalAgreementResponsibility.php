<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Structured TA responsibility matrix rows.
 * Parties: AARJAY / Counterparty / Shared / N/A — never free-text only.
 */
class TechnicalAgreementResponsibility extends Model
{
    public const PARTIES = [
        'aarjay' => 'AARJAY',
        'counterparty' => 'Counterparty',
        'shared' => 'Shared',
        'not_applicable' => 'N/A',
    ];

    /** Default GDP responsibility catalogue (seeded into new/empty TAs). Grouped like paper TA matrices. */
    public const DEFAULTS = [
        ['r1_gdp_compliance', 'R1.1 GDP compliance', 'shared', 'Both parties operate in accordance with applicable GDP requirements for the activities covered.', 10],
        ['r1_licence_changes', 'R1.2 Licence / authorisation changes', 'shared', 'Notify the other party promptly of material licence suspensions, variations or withdrawals.', 20],
        ['r1_qms', 'R1.3 Quality management system', 'aarjay', 'Maintain a QMS covering wholesale distribution activities at AARJAY licensed sites.', 30],
        ['r1_documentation', 'R1.4 Documentation & records', 'shared', 'Retain attributable GDP records and provide copies on reasonable request for inspection.', 40],
        ['r2_storage', 'R2.1 Storage conditions', 'aarjay', 'Store products under labelled conditions in qualified facilities (ambient / cold chain as applicable).', 50],
        ['r2_transport', 'R2.2 Transport arrangement', 'counterparty', 'Provide GDP-compliant transport when arranging collection or delivery under this agreement.', 60],
        ['r2_temperature', 'R2.3 Temperature monitoring & excursions', 'shared', 'Monitor temperature as required; notify excursions within the agreed timescale.', 70],
        ['r2_handover', 'R2.4 Goods receipt / handover checks', 'shared', 'Perform identity, quantity, condition and temperature checks at handover.', 80],
        ['r2_packaging', 'R2.5 Packaging integrity', 'shared', 'Use packaging that protects product quality and security during transit.', 90],
        ['r3_damage', 'R3.1 Transit damage / loss', 'shared', 'Report suspected damage, theft or loss immediately and quarantine affected stock.', 100],
        ['r3_recall', 'R3.2 Recall coordination', 'shared', 'Support product recall / withdraw within agreed timescales.', 110],
        ['r3_returns', 'R3.3 Returns handling', 'aarjay', 'Control authorised returns and quarantine decisions at AARJAY.', 120],
        ['r3_complaints', 'R3.4 Complaint handling', 'shared', 'Investigate and communicate quality complaints with documented outcome.', 130],
        ['r3_falsified', 'R3.5 Falsified medicine suspicion', 'shared', 'Quarantine and escalate suspected falsified medicines immediately.', 140],
        ['r4_training', 'R4.1 Training & competency', 'aarjay', 'Ensure staff performing GDP activities are trained and assessed.', 150],
        ['r4_deviation', 'R4.2 Deviation / change notification', 'shared', 'Notify material deviations and changes affecting product quality.', 160],
        ['r4_audit', 'R4.3 Audit / inspection access', 'aarjay', 'Right to audit counterparty GDP activities relevant to this agreement.', 170],
        ['r4_atc', 'R4.4 Authorised transport companies', 'counterparty', 'Use only transport partners assessed as suitable for medicinal products where applicable.', 180],
    ];

    public function forAgreement(int $taId): array
    {
        $s = $this->db->prepare(
            "SELECT r.*, sp.site_name, sp.site_code
             FROM technical_agreement_responsibilities r
             LEFT JOIN site_profiles sp ON sp.id = r.applicable_site_id
             WHERE r.technical_agreement_id = ?
               AND COALESCE(r.status,'active')<>'void'
             ORDER BY r.sort_order, r.id"
        );
        $s->execute([$taId]);
        return $s->fetchAll();
    }

    public function seedDefaults(int $taId): int
    {
        $cnt = $this->db->prepare(
            "SELECT COUNT(*) FROM technical_agreement_responsibilities
             WHERE technical_agreement_id=? AND COALESCE(status,'active')<>'void'"
        );
        $cnt->execute([$taId]);
        if ((int)$cnt->fetchColumn() > 0) {
            return 0;
        }
        return $this->ensureCatalogue($taId);
    }

    /**
     * Sync catalogue: soft-void removed codes; reactivate or INSERT missing.
     * Never hard DELETE.
     */
    public function ensureCatalogue(int $taId): int
    {
        $wanted = [];
        foreach (self::DEFAULTS as $row) {
            $wanted[$row[0]] = $row;
        }
        $codes = array_keys($wanted);

        try {
            $hasTs = $this->hasStatusChangedAt();
            $ts = $hasTs ? ', status_changed_at=NOW()' : '';

            if ($codes) {
                $placeholders = implode(',', array_fill(0, count($codes), '?'));
                $this->db->prepare(
                    "UPDATE technical_agreement_responsibilities SET status='void', void_reason=?{$ts}
                     WHERE technical_agreement_id=? AND COALESCE(status,'active')<>'void'
                       AND responsibility_code NOT IN ({$placeholders})"
                )->execute(array_merge(
                    ['Responsibility removed from TA catalogue'],
                    [$taId],
                    $codes
                ));
            }

            $find = $this->db->prepare(
                'SELECT id FROM technical_agreement_responsibilities WHERE technical_agreement_id=? AND responsibility_code=? ORDER BY id DESC LIMIT 1'
            );
            $reactivate = $this->db->prepare(
                "UPDATE technical_agreement_responsibilities SET
                 responsibility_label=?, responsible_party=?, obligation_detail=?, sort_order=?,
                 status='active', void_reason=NULL{$ts}
                 WHERE id=?"
            );
            $ins = $this->db->prepare(
                'INSERT INTO technical_agreement_responsibilities
                 (technical_agreement_id, responsibility_code, responsibility_label, responsible_party, obligation_detail, sort_order, status)
                 VALUES (?,?,?,?,?,?,?)'
            );
            $n = 0;
            foreach ($wanted as $code => $row) {
                $find->execute([$taId, $code]);
                $existingId = $find->fetchColumn();
                if ($existingId) {
                    $reactivate->execute([$row[1], $row[2], $row[3], $row[4], $existingId]);
                } else {
                    try {
                        $ins->execute([$taId, $row[0], $row[1], $row[2], $row[3], $row[4], 'active']);
                    } catch (\Throwable $e) {
                        $this->db->prepare(
                            'INSERT INTO technical_agreement_responsibilities
                             (technical_agreement_id, responsibility_code, responsibility_label, responsible_party, obligation_detail, sort_order)
                             VALUES (?,?,?,?,?,?)'
                        )->execute([$taId, $row[0], $row[1], $row[2], $row[3], $row[4]]);
                    }
                    $n++;
                }
            }
            return $n;
        } catch (\Throwable $e) {
            throw new \RuntimeException(
                'Hard delete disabled for TA responsibilities. Soft-void requires status column (migration 201).'
            );
        }
    }

    /**
     * @param array<int,array<string,mixed>> $rows Posted matrix rows keyed by id
     */
    public function syncFromPost(int $taId, array $rows): void
    {
        $upd = $this->db->prepare(
            "UPDATE technical_agreement_responsibilities SET
             responsible_party=?, obligation_detail=?, applicable_site_id=?, applicable_activity=?,
             required_evidence=?, sla_timescale=?, escalation_contact=?, audit_right=?, acknowledged=?, comments=?
             WHERE id=? AND technical_agreement_id=? AND COALESCE(status,'active')<>'void'"
        );
        foreach ($rows as $id => $r) {
            $id = (int)$id;
            if ($id < 1) {
                continue;
            }
            $party = (string)($r['responsible_party'] ?? 'not_applicable');
            if (!isset(self::PARTIES[$party])) {
                $party = 'not_applicable';
            }
            $upd->execute([
                $party,
                trim((string)($r['obligation_detail'] ?? '')) ?: null,
                !empty($r['applicable_site_id']) ? (int)$r['applicable_site_id'] : null,
                trim((string)($r['applicable_activity'] ?? '')) ?: null,
                trim((string)($r['required_evidence'] ?? '')) ?: null,
                trim((string)($r['sla_timescale'] ?? '')) ?: null,
                trim((string)($r['escalation_contact'] ?? '')) ?: null,
                !empty($r['audit_right']) ? 1 : 0,
                !empty($r['acknowledged']) ? 1 : 0,
                trim((string)($r['comments'] ?? '')) ?: null,
                $id,
                $taId,
            ]);
        }
    }

    public function voidRow(int $id, string $reason): array
    {
        $s = $this->db->prepare('SELECT * FROM technical_agreement_responsibilities WHERE id=?');
        $s->execute([$id]);
        $row = $s->fetch() ?: null;
        if (!$row) {
            return ['ok' => false, 'message' => 'Responsibility row not found.'];
        }
        return SoftLifecycle::void(
            'technical_agreement_responsibilities',
            $id,
            $reason,
            'Technical Agreements',
            'ta_responsibility',
            (string)($row['responsibility_code'] ?? $id)
        );
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for TA responsibilities. Use SoftLifecycle::void() with a mandatory reason.');
    }

    public function sites(): array
    {
        try {
            return $this->db->query(
                "SELECT id, site_name, site_code FROM site_profiles WHERE status<>'inactive' ORDER BY site_name"
            )->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function summaryCounts(int $taId): array
    {
        $s = $this->db->prepare(
            "SELECT responsible_party, COUNT(*) c FROM technical_agreement_responsibilities
             WHERE technical_agreement_id=? AND COALESCE(status,'active')<>'void'
             GROUP BY responsible_party"
        );
        $s->execute([$taId]);
        $out = ['aarjay' => 0, 'counterparty' => 0, 'shared' => 0, 'not_applicable' => 0];
        foreach ($s->fetchAll() as $row) {
            $out[$row['responsible_party']] = (int)$row['c'];
        }
        return $out;
    }

    private function hasStatusChangedAt(): bool
    {
        try {
            return (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='technical_agreement_responsibilities'
                   AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
