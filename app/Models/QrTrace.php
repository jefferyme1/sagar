<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

class QrTrace extends Model
{
    public const STATUSES = [
        'active' => 'Active',
        'void' => 'Void',
    ];

    /** No forward advances. Create=active only; void via SoftLifecycle. */
    public const TRANSITIONS = [];

    public const CREATE_STATUSES = [
        'active' => 'Active',
    ];

    /** Append-only scan log; new rows are active (column default / explicit). */
    public function log(string $type, int $id, ?int $userId): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);
        try {
            $this->db->prepare(
                'INSERT INTO qr_scan_logs (target_type,target_id,user_id,ip_address,user_agent,status) VALUES (?,?,?,?,?,?)'
            )->execute([$type, $id, $userId, $ip, $ua, 'active']);
        } catch (\Throwable $e) {
            // Pre-migration fallback (no status column) — do not break scan recording
            try {
                $this->db->prepare(
                    'INSERT INTO qr_scan_logs (target_type,target_id,user_id,ip_address,user_agent) VALUES (?,?,?,?,?)'
                )->execute([$type, $id, $userId, $ip, $ua]);
            } catch (\Exception $e2) {
            }
        }
    }

    /** Active (non-void) scan logs for history list. */
    public function logs(bool $includeVoid = false): array
    {
        $sql = 'SELECT l.*,u.name user_name FROM qr_scan_logs l LEFT JOIN users u ON u.id=l.user_id';
        if (!$includeVoid) {
            $sql .= " WHERE COALESCE(l.status,'active') <> 'void'";
        }
        $sql .= ' ORDER BY l.created_at DESC LIMIT 200';
        try {
            return $this->db->query($sql)->fetchAll();
        } catch (\Throwable $e) {
            return $this->db->query(
                'SELECT l.*,u.name user_name FROM qr_scan_logs l LEFT JOIN users u ON u.id=l.user_id ORDER BY l.created_at DESC LIMIT 200'
            )->fetchAll();
        }
    }

    public function findLog(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM qr_scan_logs WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function batch(int $id): ?array
    {
        $s = $this->db->prepare(
            "SELECT sb.*,p.name product_name,p.sku,s.company_name supplier_name
             FROM stock_batches sb
             LEFT JOIN products p ON p.id=sb.product_id
             LEFT JOIN suppliers s ON s.id=sb.supplier_id
             WHERE sb.id=?"
        );
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function asset(int $id): ?array
    {
        $s = $this->db->prepare(
            "SELECT e.*,c.contractor_name
             FROM equipment_assets e
             LEFT JOIN contractors c ON c.id=e.contractor_id
             WHERE e.id=?"
        );
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function recall(int $id): ?array
    {
        $s = $this->db->prepare(
            "SELECT r.*,p.name product_name,sb.batch_number current_batch_number
             FROM recalls r
             LEFT JOIN products p ON p.id=r.product_id
             LEFT JOIN stock_batches sb ON sb.id=r.batch_id
             WHERE r.id=?"
        );
        $s->execute([$id]);
        return $s->fetch() ?: null;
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

    public function voidRecord(int $id, string $reason): array
    {
        $row = $this->findLog($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Scan log not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Scan log is already void.'];
        }
        $ref = ($row['target_type'] ?? 'scan') . '#' . ($row['target_id'] ?? $id);
        return SoftLifecycle::void(
            'qr_scan_logs',
            $id,
            $reason,
            'QR Trace',
            'qr_scan_log',
            $ref
        );
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for QR scan logs. Use SoftLifecycle::void() with a mandatory reason.');
    }
}
