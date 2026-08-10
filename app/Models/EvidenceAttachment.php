<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

class EvidenceAttachment extends Model
{
    public const RECORD_TYPES = [
        'supplier' => 'Supplier',
        'customer' => 'Customer',
        'contractor' => 'Contractor',
        'product' => 'Product',
        'batch' => 'Batch/Stock',
        'dispatch' => 'Dispatch',
        'recall' => 'Recall',
        'deviation' => 'Deviation',
        'capa' => 'CAPA',
        'complaint' => 'Complaint',
        'audit' => 'Audit',
        'training' => 'Training',
        'premises' => 'Premises/Equipment',
        'accounts' => 'Accounts',
        'other' => 'Other',
    ];

    public const CATEGORIES = [
        'email' => 'Email / Correspondence',
        'photo' => 'Photo',
        'certificate' => 'Certificate',
        'agreement' => 'Agreement',
        'invoice' => 'Invoice',
        'report' => 'Report',
        'form' => 'Form',
        'evidence' => 'Evidence',
        'other' => 'Other',
    ];

    public const STATUS = [
        'active' => 'Active',
        'superseded' => 'Superseded',
        'void' => 'Void',
    ];

    /** Forward path only. Void via SoftLifecycle / EvidenceService::void. */
    public const TRANSITIONS = [
        'active' => ['superseded'],
    ];

    public const CREATE_STATUSES = [
        'active' => 'Active',
    ];

    private const BASE = "SELECT ea.*, u.name uploaded_by_name FROM evidence_attachments ea LEFT JOIN users u ON u.id=ea.uploaded_by";

    public function rows(array $f = []): array
    {
        $w = ['1=1'];
        $p = [];
        if (!empty($f['q'])) {
            $like = '%' . $f['q'] . '%';
            $w[] = '(ea.title LIKE ? OR ea.original_filename LIKE ? OR ea.notes LIKE ?)';
            array_push($p, $like, $like, $like);
        }
        if (!empty($f['record_type']) && isset(self::RECORD_TYPES[$f['record_type']])) {
            $w[] = 'ea.record_type=?';
            $p[] = $f['record_type'];
        }
        if (!empty($f['category']) && isset(self::CATEGORIES[$f['category']])) {
            $w[] = 'ea.category=?';
            $p[] = $f['category'];
        }
        $s = $this->db->prepare(self::BASE . ' WHERE ' . implode(' AND ', $w) . ' ORDER BY ea.created_at DESC, ea.id DESC LIMIT 300');
        $s->execute($p);
        return $s->fetchAll();
    }

    public function forRecord(string $recordType, int $recordId, bool $includeVoid = false): array
    {
        $sql = self::BASE . ' WHERE ea.record_type=? AND ea.record_id=?';
        if (!$includeVoid) {
            $sql .= " AND ea.status<>'void'";
        }
        $sql .= ' ORDER BY ea.created_at DESC, ea.id DESC';
        $s = $this->db->prepare($sql);
        $s->execute([$recordType, $recordId]);
        return $s->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare(self::BASE . ' WHERE ea.id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function create(array $d, int $by): int
    {
        try {
            $s = $this->db->prepare(
                'INSERT INTO evidence_attachments
                 (attachment_number,title,record_type,record_id,site_id,category,file_path,storage_filename,original_filename,
                  file_size,file_extension,mime_type,sha256,version_no,predecessor_id,installation_id,notes,status,uploaded_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $this->nextNumber(), $d['title'], $d['record_type'], $d['record_id'] ?: null, $d['site_id'] ?? null,
                $d['category'], $d['file_path'], $d['storage_filename'] ?? basename((string)($d['file_path'] ?? '')),
                $d['original_filename'] ?: null, (int)($d['file_size'] ?: 0), $d['file_extension'] ?: null,
                $d['mime_type'] ?? null, $d['sha256'] ?? null, (int)($d['version_no'] ?? 1),
                $d['predecessor_id'] ?? null, $d['installation_id'] ?? null,
                $d['notes'] ?: null, $d['status'], $by,
            ]);
        } catch (\Throwable $e) {
            $s = $this->db->prepare(
                'INSERT INTO evidence_attachments
                 (attachment_number,title,record_type,record_id,category,file_path,original_filename,file_size,file_extension,notes,status,uploaded_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $this->nextNumber(), $d['title'], $d['record_type'], $d['record_id'] ?: null, $d['category'],
                $d['file_path'], $d['original_filename'] ?: null, (int)($d['file_size'] ?: 0), $d['file_extension'] ?: null,
                $d['notes'] ?: null, $d['status'], $by,
            ]);
        }
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $this->db->prepare(
            'UPDATE evidence_attachments SET title=?,record_type=?,record_id=?,category=?,notes=?,status=? WHERE id=?'
        )->execute([
            $d['title'], $d['record_type'], $d['record_id'] ?: null, $d['category'], $d['notes'] ?: null, $d['status'], $id,
        ]);
    }

    public function kpis(): array
    {
        return [
            'total' => (int)$this->db->query('SELECT COUNT(*) FROM evidence_attachments')->fetchColumn(),
            'active' => (int)$this->db->query("SELECT COUNT(*) FROM evidence_attachments WHERE status='active'")->fetchColumn(),
            'void' => (int)$this->db->query("SELECT COUNT(*) FROM evidence_attachments WHERE status='void'")->fetchColumn(),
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
     * active→superseded. Void via SoftLifecycle / EvidenceService::void.
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Evidence not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['superseded', 'void'], true)) {
            return ['ok' => false, 'message' => "Evidence is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $sets = ['status=?'];
        $params = [$to];
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'evidence_attachments' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE evidence_attachments SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status updated to ' . (self::STATUS[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    public function voidRecord(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Evidence not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Evidence is already void.'];
        }
        return SoftLifecycle::void(
            'evidence_attachments',
            $id,
            $reason,
            'Evidence Attachments',
            'evidence_attachment',
            $row['attachment_number'] ?? ('#' . $id)
        );
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for evidence attachments. Use SoftLifecycle::void() with a mandatory reason.');
    }

    private function nextNumber(): string
    {
        $y = date('Y');
        $s = $this->db->prepare('SELECT attachment_number FROM evidence_attachments WHERE attachment_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["ATT-{$y}-%"]);
        $last = $s->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('ATT-%s-%04d', $y, $n);
    }
}
