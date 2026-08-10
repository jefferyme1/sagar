<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

class ExternalCertificate extends Model
{
    public const TYPES = [
        'gdp_training' => 'GDP Training',
        'fire_safety' => 'Fire Safety',
        'manual_handling' => 'Manual Handling',
        'cold_chain' => 'Cold-chain Training',
        'data_protection' => 'Data Protection',
        'first_aid' => 'First Aid',
        'other' => 'Other',
    ];

    public const STATUS = [
        'valid' => 'Valid',
        'expiring' => 'Expiring Soon',
        'expired' => 'Expired',
        'superseded' => 'Superseded',
        'void' => 'Void',
    ];

    /** Forward path valid→expiring→expired; superseded branch. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'valid' => ['expiring', 'superseded'],
        'expiring' => ['expired', 'superseded'],
        'expired' => ['superseded'],
    ];

    public const CREATE_STATUSES = [
        'valid' => 'Valid',
    ];

    private const BASE = "SELECT ec.*,u.name user_name,tm.training_title matrix_title,tr.training_title record_title,cu.name created_by_name
        FROM external_certificates ec
        LEFT JOIN users u ON u.id=ec.user_id
        LEFT JOIN training_matrix tm ON tm.id=ec.training_matrix_id
        LEFT JOIN training_records tr ON tr.id=ec.training_record_id
        LEFT JOIN users cu ON cu.id=ec.created_by";

    public function rows(array $f = []): array
    {
        $w = ['1=1'];
        $p = [];
        if (!empty($f['q'])) {
            $like = '%' . $f['q'] . '%';
            $w[] = '(ec.certificate_number LIKE ? OR u.name LIKE ? OR ec.issuing_body LIKE ?)';
            array_push($p, $like, $like, $like);
        }
        if (!empty($f['type']) && isset(self::TYPES[$f['type']])) {
            $w[] = 'ec.certificate_type=?';
            $p[] = $f['type'];
        }
        if (!empty($f['status']) && isset(self::STATUS[$f['status']])) {
            $w[] = 'ec.status=?';
            $p[] = $f['status'];
        } elseif (empty($f['include_void'])) {
            $w[] = "ec.status <> 'void'";
        }
        $s = $this->db->prepare(self::BASE . ' WHERE ' . implode(' AND ', $w) . ' ORDER BY ec.expiry_date ASC, ec.id DESC');
        $s->execute($p);
        return $s->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM external_certificates WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findForView(int $id): ?array
    {
        $s = $this->db->prepare(self::BASE . ' WHERE ec.id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function users(): array
    {
        return $this->db->query('SELECT id,name FROM users ORDER BY name')->fetchAll();
    }

    public function matrix(): array
    {
        return $this->db->query('SELECT id,training_title FROM training_matrix ORDER BY training_title')->fetchAll();
    }

    public function records(): array
    {
        return $this->db->query('SELECT id,training_title FROM training_records ORDER BY training_date DESC')->fetchAll();
    }

    public function create(array $d, int $by): int
    {
        $num = $this->nextNumber();
        $s = $this->db->prepare(
            'INSERT INTO external_certificates
             (certificate_number,user_id,certificate_type,issuing_body,issue_date,expiry_date,certificate_file,reminder_days,status,training_matrix_id,training_record_id,notes,created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $s->execute([
            $num, $d['user_id'], $d['certificate_type'], $d['issuing_body'],
            $d['issue_date'] ?: null, $d['expiry_date'] ?: null, $d['certificate_file'] ?: null,
            (int)$d['reminder_days'], $d['status'], $d['training_matrix_id'] ?: null,
            $d['training_record_id'] ?: null, $d['notes'] ?: null, $by,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $this->db->prepare(
            'UPDATE external_certificates SET user_id=?,certificate_type=?,issuing_body=?,issue_date=?,expiry_date=?,certificate_file=?,reminder_days=?,status=?,training_matrix_id=?,training_record_id=?,notes=? WHERE id=?'
        )->execute([
            $d['user_id'], $d['certificate_type'], $d['issuing_body'],
            $d['issue_date'] ?: null, $d['expiry_date'] ?: null, $d['certificate_file'] ?: null,
            (int)$d['reminder_days'], $d['status'], $d['training_matrix_id'] ?: null,
            $d['training_record_id'] ?: null, $d['notes'] ?: null, $id,
        ]);
    }

    public function kpis(): array
    {
        return [
            'total' => (int)$this->db->query("SELECT COUNT(*) FROM external_certificates WHERE status<>'void'")->fetchColumn(),
            'expiring' => (int)$this->db->query("SELECT COUNT(*) FROM external_certificates WHERE expiry_date<=DATE_ADD(CURDATE(),INTERVAL reminder_days DAY) AND status='valid'")->fetchColumn(),
            'expired' => (int)$this->db->query("SELECT COUNT(*) FROM external_certificates WHERE expiry_date<CURDATE() AND status IN ('valid','expiring')")->fetchColumn(),
        ];
    }

    /** @return list<string> */
    public function allowedNextStatuses(string $from, ?array $row = null): array
    {
        return self::TRANSITIONS[$from] ?? [];
    }

    public function isAllowedStatusChange(string $from, string $to, ?array $row = null): bool
    {
        if ($from === $to) {
            return true;
        }
        return in_array($to, $this->allowedNextStatuses($from, $row), true);
    }

    /**
     * valid→expiring→expired; →superseded. Void via SoftLifecycle.
     * E-sign on supersede is optional (controller).
     * @return array{ok:bool,message:string,from:?string,to:?string,requires_esign:bool}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Certificate not found.', 'from' => null, 'to' => null, 'requires_esign' => false];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['superseded', 'void'], true)) {
            return ['ok' => false, 'message' => "Certificate is {$from}; status cannot advance.", 'from' => $from, 'to' => null, 'requires_esign' => false];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to, 'requires_esign' => false];
        }

        $sets = ['status=?'];
        $params = [$to];
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'external_certificates' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE external_certificates SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUS[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
            'requires_esign' => $to === 'superseded',
        ];
    }

    public function voidRecord(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Certificate not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Certificate is already void.'];
        }
        return SoftLifecycle::void(
            'external_certificates',
            $id,
            $reason,
            'External Certificates',
            'external_certificate',
            $row['certificate_number'] ?? ('#' . $id)
        );
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for external certificates. Use SoftLifecycle::void() with a mandatory reason.');
    }

    private function nextNumber(): string
    {
        $y = date('Y');
        $s = $this->db->prepare('SELECT certificate_number FROM external_certificates WHERE certificate_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["CERT-{$y}-%"]);
        $last = $s->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('CERT-%s-%04d', $y, $n);
    }
}
