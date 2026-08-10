<?php
namespace App\Models;

use App\Core\Model;

/**
 * In-app alert inbox. Soft dismiss via is_dismissed (retained for audit).
 *
 * Conceptual TRANSITIONS (flag columns, not a status enum):
 *   READ_STATES: unread → read   (is_read 0→1, stamps read_at)
 *   DISMISS:     active → dismissed (is_dismissed 0→1, stamps dismissed_at; optional reason)
 *
 * Visibility (Phase 1B.1):
 *   user_id = viewer  → private notification
 *   user_id IS NULL   → legacy/global notification
 */
class Notification extends Model
{
    public const VALID_TYPES = [
        'licence_expiry', 'capa_overdue', 'stock_low', 'stock_out',
        'po_overdue', 'delivery_overdue', 'contract_expiry', 'audit_due',
        'payment_overdue', 'qualification_pending_rp', 'qualification_returned',
    ];

    /** Conceptual read axis (is_read flag). */
    public const READ_STATES = [
        'unread' => 'Unread',
        'read' => 'Read',
    ];

    /** Conceptual dismiss axis (is_dismissed soft-delete flag). */
    public const DISMISS = [
        'active' => 'Active',
        'dismissed' => 'Dismissed',
    ];

    /**
     * Documented transitions (not enforced via a status enum column).
     * unread→read; active→dismissed. No restore path in UI.
     */
    public const TRANSITIONS = [
        'unread' => ['read'],
        'active' => ['dismissed'],
    ];

    private function viewerScopeSql(int $viewerUserId): array
    {
        return [
            'sql' => '(user_id = ? OR user_id IS NULL)',
            'params' => [$viewerUserId],
        ];
    }

    private function isVisibleTo(array $row, int $viewerUserId): bool
    {
        $owner = $row['user_id'] ?? null;
        if ($owner === null || $owner === '') {
            return true;
        }
        return (int)$owner === $viewerUserId;
    }

    public function paginate(array $filters, int $page, int $perPage, int $viewerUserId = 0): array
    {
        $where = ['is_dismissed = 0'];
        $params = [];
        if ($viewerUserId > 0) {
            $scope = $this->viewerScopeSql($viewerUserId);
            $where[] = $scope['sql'];
            $params = array_merge($params, $scope['params']);
        }
        if (!empty($filters['type']) && in_array($filters['type'], self::VALID_TYPES, true)) {
            $where[] = 'alert_type = ?';
            $params[] = $filters['type'];
        }
        if (!empty($filters['priority']) && in_array($filters['priority'], ['low','medium','high','critical'], true)) {
            $where[] = 'priority = ?';
            $params[] = $filters['priority'];
        }
        if (($filters['status'] ?? '') === 'unread') {
            $where[] = 'is_read = 0';
        }
        if (($filters['status'] ?? '') === 'read') {
            $where[] = 'is_read = 1';
        }
        $wsql = 'WHERE ' . implode(' AND ', $where);

        $cnt = $this->db->prepare("SELECT COUNT(*) FROM notifications {$wsql}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(
            "SELECT * FROM notifications {$wsql} ORDER BY priority DESC, created_at DESC LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function unreadCount(int $viewerUserId = 0): int
    {
        if ($viewerUserId <= 0) {
            return (int)$this->db->query(
                'SELECT COUNT(*) FROM notifications WHERE is_read=0 AND is_dismissed=0'
            )->fetchColumn();
        }
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM notifications
             WHERE is_read=0 AND is_dismissed=0 AND (user_id = ? OR user_id IS NULL)'
        );
        $stmt->execute([$viewerUserId]);
        return (int)$stmt->fetchColumn();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM notifications WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Create a recipient-private notification. Idempotent on dedupe_key.
     *
     * @param array{
     *   user_id:int,
     *   alert_type:string,
     *   title:string,
     *   message:string,
     *   link_url?:string|null,
     *   priority?:string,
     *   reference_id?:int|null,
     *   reference_type?:string|null,
     *   dedupe_key:string
     * } $data
     */
    public function createPrivate(array $data): int
    {
        $userId = (int)($data['user_id'] ?? 0);
        if ($userId <= 0) {
            throw new \InvalidArgumentException('Private notifications require a recipient user_id.');
        }
        $type = (string)($data['alert_type'] ?? '');
        if (!in_array($type, self::VALID_TYPES, true)) {
            throw new \InvalidArgumentException('Invalid notification alert_type.');
        }
        $dedupe = trim((string)($data['dedupe_key'] ?? ''));
        if ($dedupe === '' || strlen($dedupe) > 120) {
            throw new \InvalidArgumentException('Private notifications require a valid dedupe_key.');
        }
        $priority = (string)($data['priority'] ?? 'medium');
        if (!in_array($priority, ['low', 'medium', 'high', 'critical'], true)) {
            $priority = 'medium';
        }

        $stmt = $this->db->prepare(
            'INSERT INTO notifications
             (user_id, alert_type, title, message, link_url, priority, reference_id, reference_type, dedupe_key)
             VALUES (?,?,?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)'
        );
        $stmt->execute([
            $userId,
            $type,
            (string)$data['title'],
            (string)$data['message'],
            $data['link_url'] ?? null,
            $priority,
            isset($data['reference_id']) && $data['reference_id'] !== null && $data['reference_id'] !== ''
                ? (int)$data['reference_id'] : null,
            $data['reference_type'] ?? null,
            $dedupe,
        ]);
        return (int)$this->db->lastInsertId();
    }

    /** unread → read (own private or global only) */
    public function markRead(int $id, int $viewerUserId = 0): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Notification not found.'];
        }
        if ($viewerUserId > 0 && !$this->isVisibleTo($row, $viewerUserId)) {
            return ['ok' => false, 'message' => 'Notification not found.'];
        }
        $this->db->prepare(
            'UPDATE notifications SET is_read=1, read_at=NOW()
             WHERE id=? AND is_dismissed=0 AND (user_id IS NULL OR user_id = ?)'
        )->execute([$id, $viewerUserId > 0 ? $viewerUserId : null]);

        return ['ok' => true, 'message' => 'Notification marked as read.'];
    }

    /**
     * Soft dismiss (active → dismissed). Optional reason retained when provided.
     * SoftLifecycle-style: row kept; is_dismissed is the soft-delete flag.
     *
     * @return array{ok:bool,message:string}
     */
    public function dismiss(int $id, string $reason = '', int $viewerUserId = 0): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Notification not found.'];
        }
        if ($viewerUserId > 0 && !$this->isVisibleTo($row, $viewerUserId)) {
            return ['ok' => false, 'message' => 'Notification not found.'];
        }
        if ((int)($row['is_dismissed'] ?? 0) === 1) {
            return ['ok' => false, 'message' => 'Notification is already dismissed.'];
        }

        $reason = trim($reason);
        $this->db->prepare(
            'UPDATE notifications
             SET is_dismissed=1, dismissed_at=NOW(), dismiss_reason=?, is_read=1,
                 read_at=COALESCE(read_at, NOW())
             WHERE id=? AND (user_id IS NULL OR user_id = ?)'
        )->execute([$reason !== '' ? $reason : null, $id, $viewerUserId > 0 ? $viewerUserId : null]);

        return ['ok' => true, 'message' => 'Notification dismissed.'];
    }

    public function markAllRead(int $viewerUserId = 0): void
    {
        if ($viewerUserId <= 0) {
            $this->db->exec(
                'UPDATE notifications SET is_read=1, read_at=NOW() WHERE is_read=0 AND is_dismissed=0'
            );
            return;
        }
        $this->db->prepare(
            'UPDATE notifications SET is_read=1, read_at=NOW()
             WHERE is_read=0 AND is_dismissed=0 AND (user_id IS NULL OR user_id = ?)'
        )->execute([$viewerUserId]);
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException(
            'Hard delete disabled for notifications. Use soft dismiss (is_dismissed) with optional reason.'
        );
    }

    public function getSettings(): array
    {
        $settings = $this->db->query("SELECT * FROM notification_settings WHERE id = 1")->fetch();
        if (!$settings) {
            $this->db->exec("INSERT INTO notification_settings (id) VALUES (1)");
            $settings = $this->db->query("SELECT * FROM notification_settings WHERE id = 1")->fetch();
        }
        return $settings;
    }

    public function saveSettings(array $d): void
    {
        $this->db->prepare(
            "UPDATE notification_settings SET licence_expiry_days=?, contract_expiry_days=?, audit_due_days=?, low_stock_alerts_enabled=?, email_notifications_enabled=? WHERE id=1"
        )->execute([
            $d['licence_expiry_days'], $d['contract_expiry_days'], $d['audit_due_days'],
            $d['low_stock_alerts_enabled'], $d['email_notifications_enabled'],
        ]);
    }
}
