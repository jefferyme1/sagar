<?php
namespace App\Models;

use App\Core\Model;

class TechnicalAgreement extends Model
{
    public const TYPES = [
        'supplier' => 'Supplier',
        'customer' => 'Customer',
        'transport' => 'Transport / 3PL',
        'contractor' => 'Contractor',
        'other' => 'Other',
    ];

    public const DIRECTIONS = [
        'outbound_aarjay_template' => 'Outbound — AARJAY template',
        'inbound_counterparty' => 'Inbound — Counterparty TA',
    ];

    public const STATUSES = [
        'draft' => 'Draft',
        'under_review' => 'Under Review',
        'generated' => 'Generated',
        'issued' => 'Issued',
        'signed' => 'Signed',
        'active' => 'Active',
        'expired' => 'Expired',
        'superseded' => 'Superseded',
        'void' => 'Void',
    ];

    /**
     * Forward path only. Void via SoftLifecycle.
     * Outbound: draft→under_review→generated→issued→signed→active
     * Inbound: draft→under_review→active (optional signed after countersign)
     */
    public const TRANSITIONS = [
        'draft'        => ['under_review'],
        'under_review' => ['generated', 'active'],
        'generated'    => ['issued'],
        'issued'       => ['signed', 'active'],
        'signed'       => ['active'],
        'active'       => ['expired', 'superseded'],
        'expired'      => ['superseded'],
    ];

    public const CREATE_STATUSES = [
        'draft'        => 'Draft',
        'under_review' => 'Under Review',
    ];

    public function rows(array $filters = []): array
    {
        $where = ['1=1'];
        $p = [];
        if (!empty($filters['q'])) {
            $like = '%' . $filters['q'] . '%';
            $where[] = '(agreement_number LIKE ? OR party_name LIKE ? OR gdp_responsibility_summary LIKE ?)';
            array_push($p, $like, $like, $like);
        }
        if (!empty($filters['type']) && isset(self::TYPES[$filters['type']])) {
            $where[] = 'agreement_type=?';
            $p[] = $filters['type'];
        }
        if (!empty($filters['status']) && isset(self::STATUSES[$filters['status']])) {
            $where[] = 'status=?';
            $p[] = $filters['status'];
        }
        if (!empty($filters['site_id'])) {
            $where[] = 'ta.site_id=?';
            $p[] = (int)$filters['site_id'];
        }
        $scope = \App\Helpers\Auth::siteScopeSql('ta.site_id');
        $where[] = $scope['sql'];
        $p = array_merge($p, $scope['params']);
        $s = $this->db->prepare(
            'SELECT ta.*, u.name approved_by_name, c.contractor_name, cu.customer_name, s.company_name supplier_name, sp.site_name
             FROM technical_agreements ta
             LEFT JOIN users u ON u.id=ta.approved_by
             LEFT JOIN contractors c ON c.id=ta.contractor_id
             LEFT JOIN customers cu ON cu.id=ta.customer_id
             LEFT JOIN suppliers s ON s.id=ta.supplier_id
             LEFT JOIN site_profiles sp ON sp.id=ta.site_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY ta.review_date ASC, ta.id DESC'
        );
        $s->execute($p);
        return $s->fetchAll();
    }

    /** @return list<array{id:int,site_name:string}> */
    public function siteProfiles(): array
    {
        try {
            return $this->db->query("SELECT id, site_name FROM site_profiles WHERE status IN ('active','under_review') ORDER BY site_name")->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function applySiteId(array $d): array
    {
        $siteId = (int)($d['site_id'] ?? 0) ?: null;
        if ($siteId) {
            try {
                $s = $this->db->prepare('SELECT id FROM site_profiles WHERE id=?');
                $s->execute([$siteId]);
                if ($s->fetchColumn()) {
                    $d['site_id'] = $siteId;
                    return $d;
                }
            } catch (\Throwable $e) {
            }
        }
        $d['site_id'] = null;
        return $d;
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM technical_agreements WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $s = $this->db->prepare(
            'SELECT ta.*, u.name approved_by_name, c.contractor_name, cu.customer_name, s.company_name supplier_name, sp.site_name
             FROM technical_agreements ta
             LEFT JOIN users u ON u.id=ta.approved_by
             LEFT JOIN contractors c ON c.id=ta.contractor_id
             LEFT JOIN customers cu ON cu.id=ta.customer_id
             LEFT JOIN suppliers s ON s.id=ta.supplier_id
             LEFT JOIN site_profiles sp ON sp.id=ta.site_id
             WHERE ta.id=?'
        );
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function users(): array
    {
        return $this->db->query('SELECT id,name FROM users ORDER BY name')->fetchAll();
    }

    public function suppliers(): array
    {
        return $this->db->query('SELECT id,company_name FROM suppliers ORDER BY company_name')->fetchAll();
    }

    public function customers(): array
    {
        return $this->db->query('SELECT id,customer_name FROM customers ORDER BY customer_name')->fetchAll();
    }

    public function contractors(): array
    {
        try {
            return $this->db->query('SELECT id,contractor_name FROM contractors ORDER BY contractor_name')->fetchAll();
        } catch (\Exception $e) {
            return [];
        }
    }

    public function create(array $d, int $by): int
    {
        $d = $this->applySiteId($d);
        $direction = isset(self::DIRECTIONS[$d['direction'] ?? '']) ? $d['direction'] : 'outbound_aarjay_template';
        $num = $this->nextNumber();
        $s = $this->db->prepare(
            'INSERT INTO technical_agreements
                (agreement_number,agreement_type,direction,party_name,supplier_id,customer_id,contractor_id,start_date,review_date,expiry_date,signed_copy_file,inbound_source_file,rp_review_notes,countersign_optional,gdp_responsibility_summary,cold_chain_responsibility,third_party_collection_responsibility,recall_responsibility,returns_responsibility,complaint_responsibility,approved_by,approval_date,status,created_by,site_id)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $s->execute([
            $num, $d['agreement_type'], $direction, $d['party_name'], $d['supplier_id'] ?: null, $d['customer_id'] ?: null, $d['contractor_id'] ?: null,
            $d['start_date'] ?: null, $d['review_date'] ?: null, $d['expiry_date'] ?: null, $d['signed_copy_file'] ?: null,
            $d['inbound_source_file'] ?: null, $d['rp_review_notes'] ?: null, !empty($d['countersign_optional']) ? 1 : 0,
            $d['gdp_responsibility_summary'], $d['cold_chain_responsibility'] ?: null, $d['third_party_collection_responsibility'] ?: null,
            $d['recall_responsibility'] ?: null, $d['returns_responsibility'] ?: null, $d['complaint_responsibility'] ?: null,
            $d['approved_by'] ?: null, $d['approval_date'] ?: null, $d['status'], $by, $d['site_id'],
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $d = $this->applySiteId($d);
        $direction = isset(self::DIRECTIONS[$d['direction'] ?? '']) ? $d['direction'] : 'outbound_aarjay_template';
        $s = $this->db->prepare(
            'UPDATE technical_agreements SET
                agreement_type=?,direction=?,party_name=?,supplier_id=?,customer_id=?,contractor_id=?,start_date=?,review_date=?,expiry_date=?,signed_copy_file=?,inbound_source_file=?,rp_review_notes=?,countersign_optional=?,gdp_responsibility_summary=?,cold_chain_responsibility=?,third_party_collection_responsibility=?,recall_responsibility=?,returns_responsibility=?,complaint_responsibility=?,approved_by=?,approval_date=?,status=?,site_id=?
             WHERE id=?'
        );
        $s->execute([
            $d['agreement_type'], $direction, $d['party_name'], $d['supplier_id'] ?: null, $d['customer_id'] ?: null, $d['contractor_id'] ?: null,
            $d['start_date'] ?: null, $d['review_date'] ?: null, $d['expiry_date'] ?: null, $d['signed_copy_file'] ?: null,
            $d['inbound_source_file'] ?: null, $d['rp_review_notes'] ?: null, !empty($d['countersign_optional']) ? 1 : 0,
            $d['gdp_responsibility_summary'], $d['cold_chain_responsibility'] ?: null, $d['third_party_collection_responsibility'] ?: null,
            $d['recall_responsibility'] ?: null, $d['returns_responsibility'] ?: null, $d['complaint_responsibility'] ?: null,
            $d['approved_by'] ?: null, $d['approval_date'] ?: null, $d['status'], $d['site_id'], $id,
        ]);
    }

    public function recordCountersign(int $id, int $by): void
    {
        $this->db->prepare(
            'UPDATE technical_agreements SET countersigned_by=?, countersigned_at=NOW() WHERE id=?'
        )->execute([$by, $id]);
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for Technical Agreements. Use SoftLifecycle::void() with a mandatory reason.');
    }

    /** @return list<string> */
    public function allowedNextStatuses(string $from, ?array $row = null): array
    {
        $next = self::TRANSITIONS[$from] ?? [];
        $direction = (string)($row['direction'] ?? 'outbound_aarjay_template');
        if ($direction === 'inbound_counterparty') {
            // Inbound skips generate/issue; under_review → active (or signed after countersign)
            if ($from === 'under_review') {
                return ['active', 'signed'];
            }
            if ($from === 'generated' || $from === 'issued') {
                return ['active', 'signed'];
            }
        } else {
            // Outbound: under_review goes to generated (not straight to active)
            if ($from === 'under_review') {
                return ['generated'];
            }
        }
        return $next;
    }

    public function isAllowedStatusChange(string $from, string $to, ?array $row = null): bool
    {
        if ($from === $to) {
            return true;
        }
        return in_array($to, $this->allowedNextStatuses($from, $row), true);
    }

    /**
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Agreement not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['superseded', 'void'], true)) {
            return ['ok' => false, 'message' => "Agreement is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        $allowed = $this->allowedNextStatuses($from, $row);
        if (!in_array($to, $allowed, true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $direction = (string)($row['direction'] ?? 'outbound_aarjay_template');
        if ($to === 'active') {
            if (trim((string)($row['party_name'] ?? '')) === '') {
                return ['ok' => false, 'message' => 'Party name is required before activating.', 'from' => $from, 'to' => $to];
            }
            if ($direction === 'outbound_aarjay_template' && trim((string)($row['gdp_responsibility_summary'] ?? '')) === '') {
                return ['ok' => false, 'message' => 'GDP responsibility summary is required before activating outbound TA.', 'from' => $from, 'to' => $to];
            }
            if ($direction === 'inbound_counterparty' && trim((string)($row['inbound_source_file'] ?? $row['signed_copy_file'] ?? '')) === '') {
                return ['ok' => false, 'message' => 'Upload the counterparty TA PDF before activating.', 'from' => $from, 'to' => $to];
            }
        }
        if ($to === 'issued' && $direction === 'outbound_aarjay_template') {
            // Issue path: allow without signed copy; signed/active should prefer signed path
        }
        if (in_array($to, ['signed', 'active'], true) && trim((string)($row['signed_copy_file'] ?? '')) === '' && empty($extra['allow_without_signed'])) {
            // Soft warn path: signed_copy optional if attachment exists — still prefer path field
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($to === 'active') {
            if ($by > 0 && empty($row['approved_by'])) {
                $sets[] = 'approved_by=?';
                $params[] = $by;
            }
            $appr = trim((string)($extra['approval_date'] ?? $row['approval_date'] ?? ''));
            if ($appr === '') {
                $appr = date('Y-m-d');
            }
            $sets[] = 'approval_date=?';
            $params[] = $appr;
        }
        if ($to === 'signed' && $by > 0) {
            $sets[] = 'countersigned_by=?';
            $params[] = $by;
            $sets[] = 'countersigned_at=NOW()';
        }
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'technical_agreements' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE technical_agreements SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    public function kpis(): array
    {
        return [
            'active' => (int)$this->db->query("SELECT COUNT(*) FROM technical_agreements WHERE status='active'")->fetchColumn(),
            'due_review' => (int)$this->db->query("SELECT COUNT(*) FROM technical_agreements WHERE review_date<=DATE_ADD(CURDATE(),INTERVAL 60 DAY) AND status='active'")->fetchColumn(),
            'expired' => (int)$this->db->query("SELECT COUNT(*) FROM technical_agreements WHERE expiry_date<CURDATE() AND status='active'")->fetchColumn(),
        ];
    }

    private function nextNumber(): string
    {
        $year = date('Y');
        $s = $this->db->prepare('SELECT agreement_number FROM technical_agreements WHERE agreement_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["TA-{$year}-%"]);
        $last = $s->fetchColumn();
        $next = ($last && preg_match('/TA-\d{4}-(\d+)/', $last, $m))
            ? ((int)$m[1] + 1)
            : ((int)$this->db->query('SELECT COUNT(*) FROM technical_agreements')->fetchColumn() + 1);
        return sprintf('TA-%s-%04d', $year, $next);
    }
}
