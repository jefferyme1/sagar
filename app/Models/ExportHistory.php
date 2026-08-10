<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Export audit history. SoftLifecycle void.
 * generated→downloaded|sent|failed; downloaded→sent|failed.
 */
class ExportHistory extends Model
{
    public const TYPES = [
        'accountant_pack' => 'Accountant Pack',
        'inspection_pack' => 'Inspection Pack',
        'vat_report' => 'VAT Report',
        'payment_tracker' => 'Payment Tracker',
        'module_csv' => 'Module CSV',
        'custom' => 'Custom',
    ];

    public const FORMATS = [
        'csv' => 'CSV',
        'xlsx' => 'Excel/XLSX',
        'pdf' => 'PDF',
        'zip' => 'ZIP',
        'json' => 'JSON',
    ];

    public const STATUS = [
        'generated' => 'Generated',
        'downloaded' => 'Downloaded',
        'sent' => 'Sent',
        'failed' => 'Failed',
        'void' => 'Void',
    ];

    /** Forward path. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'generated' => ['downloaded', 'sent', 'failed'],
        'downloaded' => ['sent', 'failed'],
        'sent' => [],
        'failed' => [],
    ];

    public const CREATE_STATUSES = [
        'generated' => 'Generated',
        'failed' => 'Failed',
    ];

    public function rows(): array
    {
        return $this->db->query(
            'SELECT eh.*,u.name generated_by_name FROM export_history eh LEFT JOIN users u ON u.id=eh.generated_by ORDER BY eh.created_at DESC,eh.id DESC LIMIT 200'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare(
            'SELECT eh.*,u.name generated_by_name FROM export_history eh LEFT JOIN users u ON u.id=eh.generated_by WHERE eh.id=?'
        );
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function create(array $d, int $by): int
    {
        $status = $d['status'] ?? 'generated';
        if (!isset(self::CREATE_STATUSES[$status])) {
            $status = 'generated';
        }
        if ($this->hasStatusChangedAt()) {
            $s = $this->db->prepare(
                'INSERT INTO export_history (export_number,export_type,module_slug,export_format,file_path,filters_json,row_count,status,status_changed_at,notes,generated_by) VALUES (?,?,?,?,?,?,?,?,NOW(),?,?)'
            );
            $s->execute([
                $this->nextNumber(), $d['export_type'], $d['module_slug'] ?: null, $d['export_format'],
                $d['file_path'] ?: null, $d['filters_json'] ?: null, (int)$d['row_count'], $status,
                $d['notes'] ?: null, $by,
            ]);
        } else {
            $s = $this->db->prepare(
                'INSERT INTO export_history (export_number,export_type,module_slug,export_format,file_path,filters_json,row_count,status,notes,generated_by) VALUES (?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $this->nextNumber(), $d['export_type'], $d['module_slug'] ?: null, $d['export_format'],
                $d['file_path'] ?: null, $d['filters_json'] ?: null, (int)$d['row_count'], $status,
                $d['notes'] ?: null, $by,
            ]);
        }
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $row = $this->find($id);
        $status = (string)($row['status'] ?? 'generated');
        // Preserve status on form edit; advanceStatus / SoftLifecycle own transitions.
        if (!empty($d['status']) && isset(self::STATUS[$d['status']]) && $d['status'] !== 'void') {
            if ($this->isAllowedStatusChange($status, (string)$d['status'], $row)) {
                $status = $d['status'];
            }
        }
        $this->db->prepare(
            'UPDATE export_history SET export_type=?,module_slug=?,export_format=?,file_path=?,filters_json=?,row_count=?,status=?,notes=? WHERE id=?'
        )->execute([
            $d['export_type'], $d['module_slug'] ?: null, $d['export_format'], $d['file_path'] ?: null,
            $d['filters_json'] ?: null, (int)$d['row_count'], $status, $d['notes'] ?: null, $id,
        ]);
    }

    public function kpis(): array
    {
        return [
            'total' => (int)$this->db->query("SELECT COUNT(*) FROM export_history WHERE status<>'void'")->fetchColumn(),
            'failed' => (int)$this->db->query("SELECT COUNT(*) FROM export_history WHERE status='failed'")->fetchColumn(),
            'zip' => (int)$this->db->query("SELECT COUNT(*) FROM export_history WHERE export_format='zip' AND status<>'void'")->fetchColumn(),
            'month' => (int)$this->db->query("SELECT COUNT(*) FROM export_history WHERE created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY) AND status<>'void'")->fetchColumn(),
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
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Export record not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['sent', 'void', 'failed'], true)) {
            return ['ok' => false, 'message' => "Export is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($this->hasStatusChangedAt()) {
            $sets[] = 'status_changed_at=NOW()';
        }
        $params[] = $id;
        $this->db->prepare('UPDATE export_history SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status advanced from ' . $from . ' to ' . $to . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    public function voidRecord(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Export record not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Export is already void.'];
        }
        return SoftLifecycle::void(
            'export_history',
            $id,
            $reason,
            'Export History',
            'export_history',
            $row['export_number'] ?? ('#' . $id)
        );
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for export history. Use SoftLifecycle::void() with a mandatory reason.');
    }

    private function nextNumber(): string
    {
        $y = date('Y');
        $s = $this->db->prepare('SELECT export_number FROM export_history WHERE export_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["EXP-$y-%"]);
        $last = $s->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('EXP-%s-%04d', $y, $n);
    }

    private function hasStatusChangedAt(): bool
    {
        static $has = null;
        if ($has !== null) {
            return $has;
        }
        try {
            $has = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='export_history' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }
}
