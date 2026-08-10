<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

class WorkflowTask extends Model
{
    public const PRIORITIES = [
        'low' => 'Low',
        'medium' => 'Medium',
        'high' => 'High',
        'critical' => 'Critical',
    ];

    public const STATUSES = [
        'open' => 'Open',
        'in_progress' => 'In Progress',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        'void' => 'Void',
    ];

    /** Forward path open→in_progress→completed; cancel branches. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'open' => ['in_progress', 'cancelled'],
        'in_progress' => ['completed', 'cancelled'],
    ];

    public const CREATE_STATUSES = [
        'open' => 'Open',
    ];

    /** Same linked-record vocabulary as Evidence where practical. */
    public const RECORD_TYPES = [
        'deviation' => 'Deviation',
        'capa' => 'CAPA',
        'complaint' => 'Complaint',
        'recall' => 'Recall',
        'audit' => 'Audit',
        'change_control' => 'Change Control',
        'sop' => 'SOP',
        'training' => 'Training',
        'inspection' => 'MHRA Inspection',
        'qualification' => 'Qualification',
        'other' => 'Other',
    ];

    public function rows(array $f = []): array
    {
        $sql = "SELECT wt.*,
                       a.name AS assigned_to_name,
                       c.name AS created_by_name,
                       cb.name AS completed_by_name
                FROM workflow_tasks wt
                LEFT JOIN users a ON a.id = wt.assigned_to
                LEFT JOIN users c ON c.id = wt.created_by
                LEFT JOIN users cb ON cb.id = wt.completed_by
                WHERE 1=1";
        $params = [];
        $scope = \App\Helpers\Auth::siteScopeSql('wt.site_id');
        $sql .= ' AND ' . $scope['sql'];
        $params = array_merge($params, $scope['params']);
        if (!empty($f['site_id'])) {
            $sql .= ' AND wt.site_id = ?';
            $params[] = (int)$f['site_id'];
        }
        if (!empty($f['q'])) {
            $sql .= " AND (wt.task_number LIKE ? OR wt.title LIKE ? OR wt.description LIKE ?)";
            $q = '%' . $f['q'] . '%';
            $params[] = $q;
            $params[] = $q;
            $params[] = $q;
        }
        if (!empty($f['status']) && isset(self::STATUSES[$f['status']])) {
            $sql .= ' AND wt.status = ?';
            $params[] = $f['status'];
        } elseif (empty($f['include_void'])) {
            $sql .= " AND wt.status <> 'void'";
        }
        if (!empty($f['assigned_to'])) {
            $sql .= ' AND wt.assigned_to = ?';
            $params[] = (int)$f['assigned_to'];
        }
        if (!empty($f['priority']) && isset(self::PRIORITIES[$f['priority']])) {
            $sql .= ' AND wt.priority = ?';
            $params[] = $f['priority'];
        }
        $sql .= ' ORDER BY FIELD(wt.priority,\'critical\',\'high\',\'medium\',\'low\'), wt.due_date IS NULL, wt.due_date ASC, wt.id DESC';
        $s = $this->db->prepare($sql);
        $s->execute($params);
        return $s->fetchAll();
    }

    public function forAssignee(int $userId): array
    {
        $s = $this->db->prepare(
            "SELECT wt.* FROM workflow_tasks wt
             WHERE wt.assigned_to=? AND wt.status IN ('open','in_progress')
             ORDER BY FIELD(wt.priority,'critical','high','medium','low'), wt.due_date IS NULL, wt.due_date ASC
             LIMIT 50"
        );
        $s->execute([$userId]);
        return $s->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare(
            "SELECT wt.*,
                    a.name AS assigned_to_name,
                    c.name AS created_by_name,
                    cb.name AS completed_by_name,
                    sp.site_name
             FROM workflow_tasks wt
             LEFT JOIN users a ON a.id = wt.assigned_to
             LEFT JOIN users c ON c.id = wt.created_by
             LEFT JOIN users cb ON cb.id = wt.completed_by
             LEFT JOIN site_profiles sp ON sp.id = wt.site_id
             WHERE wt.id=?"
        );
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function users(): array
    {
        try {
            return $this->db->query("SELECT id, name, role FROM users WHERE COALESCE(status,'active') NOT IN ('inactive','suspended','void') ORDER BY name")->fetchAll();
        } catch (\Throwable $e) {
            return $this->db->query('SELECT id, name, role FROM users ORDER BY name')->fetchAll();
        }
    }

    public function sites(): array
    {
        try {
            return $this->db->query('SELECT id, site_name FROM site_profiles ORDER BY site_name')->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function kpis(): array
    {
        $scope = \App\Helpers\Auth::siteScopeSql('site_id');
        $open = $this->db->prepare("SELECT COUNT(*) FROM workflow_tasks WHERE status IN ('open','in_progress') AND " . $scope['sql']);
        $open->execute($scope['params']);
        $overdue = $this->db->prepare("SELECT COUNT(*) FROM workflow_tasks WHERE status IN ('open','in_progress') AND due_date IS NOT NULL AND due_date < CURDATE() AND " . $scope['sql']);
        $overdue->execute($scope['params']);
        $completed = $this->db->prepare("SELECT COUNT(*) FROM workflow_tasks WHERE status='completed' AND " . $scope['sql']);
        $completed->execute($scope['params']);
        $critical = $this->db->prepare("SELECT COUNT(*) FROM workflow_tasks WHERE status IN ('open','in_progress') AND priority='critical' AND " . $scope['sql']);
        $critical->execute($scope['params']);
        return [
            'open' => (int)$open->fetchColumn(),
            'overdue' => (int)$overdue->fetchColumn(),
            'completed' => (int)$completed->fetchColumn(),
            'critical' => (int)$critical->fetchColumn(),
        ];
    }

    public function forRecord(string $recordType, int $recordId): array
    {
        $s = $this->db->prepare(
            "SELECT wt.*, a.name AS assigned_to_name
             FROM workflow_tasks wt
             LEFT JOIN users a ON a.id = wt.assigned_to
             WHERE wt.record_type=? AND wt.record_id=? AND wt.status<>'void'
             ORDER BY FIELD(wt.status,'open','in_progress','completed','cancelled'), wt.id DESC"
        );
        $s->execute([$recordType, $recordId]);
        return $s->fetchAll();
    }

    public function openForRecord(string $recordType, int $recordId): array
    {
        $s = $this->db->prepare(
            "SELECT * FROM workflow_tasks
             WHERE record_type=? AND record_id=? AND status IN ('open','in_progress')
             ORDER BY id ASC"
        );
        $s->execute([$recordType, $recordId]);
        return $s->fetchAll();
    }

    public function findOpenForRecord(string $recordType, int $recordId): ?array
    {
        $rows = $this->openForRecord($recordType, $recordId);
        return $rows[0] ?? null;
    }

    /** Open/in-progress task for a specific assignee + linked record. */
    public function findOpenForRecordAssignee(string $recordType, int $recordId, int $assigneeId): ?array
    {
        if ($assigneeId <= 0) {
            return null;
        }
        $s = $this->db->prepare(
            "SELECT * FROM workflow_tasks
             WHERE record_type=? AND record_id=? AND assigned_to=?
               AND status IN ('open','in_progress')
             ORDER BY id ASC LIMIT 1"
        );
        $s->execute([$recordType, $recordId, $assigneeId]);
        $row = $s->fetch();
        return $row ?: null;
    }

    /** Sync assignee / due / priority / site on an existing open task (auto-emit updates). */
    public function syncOpenTask(int $id, array $meta): void
    {
        $priority = (string)($meta['priority'] ?? '');
        if ($priority !== '' && !isset(self::PRIORITIES[$priority])) {
            $priority = '';
        }
        $this->db->prepare(
            "UPDATE workflow_tasks SET
                assigned_to = COALESCE(?, assigned_to),
                due_date = COALESCE(?, due_date),
                priority = IF(?='', priority, ?),
                site_id = COALESCE(?, site_id),
                title = IF(?='', title, ?),
                description = COALESCE(?, description)
             WHERE id=? AND status IN ('open','in_progress')"
        )->execute([
            !empty($meta['assigned_to']) ? (int)$meta['assigned_to'] : null,
            !empty($meta['due_date']) ? $meta['due_date'] : null,
            $priority,
            $priority !== '' ? $priority : 'medium',
            !empty($meta['site_id']) ? (int)$meta['site_id'] : null,
            trim((string)($meta['title'] ?? '')),
            trim((string)($meta['title'] ?? '')),
            isset($meta['description']) && $meta['description'] !== '' ? $meta['description'] : null,
            $id,
        ]);
    }

    public function create(array $d, int $by): int
    {
        $num = $this->nextNumber();
        $status = (string)($d['status'] ?? 'open');
        if (!isset(self::CREATE_STATUSES[$status])) {
            $status = 'open';
        }
        $s = $this->db->prepare(
            'INSERT INTO workflow_tasks
             (task_number, title, description, priority, status, assigned_to, due_date,
              record_type, record_id, site_id, notes, auto_emitted, created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $s->execute([
            $num,
            $d['title'],
            $d['description'] ?: null,
            $d['priority'] ?? 'medium',
            $status,
            !empty($d['assigned_to']) ? (int)$d['assigned_to'] : null,
            $d['due_date'] ?: null,
            $d['record_type'] ?: null,
            !empty($d['record_id']) ? (int)$d['record_id'] : null,
            !empty($d['site_id']) ? (int)$d['site_id'] : null,
            $d['notes'] ?: null,
            !empty($d['auto_emitted']) ? 1 : 0,
            $by,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $row = $this->find($id);
        if (!$row) {
            throw new \RuntimeException('Task not found.');
        }
        $status = (string)($d['status'] ?? $row['status']);
        if (!$this->isAllowedStatusChange((string)$row['status'], $status, $row)) {
            $status = (string)$row['status'];
        }
        $this->db->prepare(
            'UPDATE workflow_tasks SET title=?, description=?, priority=?, status=?, assigned_to=?, due_date=?,
             record_type=?, record_id=?, site_id=?, notes=? WHERE id=?'
        )->execute([
            $d['title'],
            $d['description'] ?: null,
            $d['priority'] ?? 'medium',
            $status,
            !empty($d['assigned_to']) ? (int)$d['assigned_to'] : null,
            $d['due_date'] ?: null,
            $d['record_type'] ?: null,
            !empty($d['record_id']) ? (int)$d['record_id'] : null,
            !empty($d['site_id']) ? (int)$d['site_id'] : null,
            $d['notes'] ?: null,
            $id,
        ]);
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
     * open→in_progress→completed; cancel from open/in_progress. No e-sign on complete.
     * @return array{ok:bool,message:string,from:?string,to:?string,requires_esign:bool}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Task not found.', 'from' => null, 'to' => null, 'requires_esign' => false];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['completed', 'cancelled', 'void'], true)) {
            return ['ok' => false, 'message' => "Task is {$from}; status cannot advance.", 'from' => $from, 'to' => null, 'requires_esign' => false];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to, 'requires_esign' => false];
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($to === 'completed') {
            $sets[] = 'completion_notes=?';
            $sets[] = 'completed_at=NOW()';
            $sets[] = 'completed_by=?';
            $params[] = isset($extra['completion_notes']) ? (trim((string)$extra['completion_notes']) ?: null) : null;
            $params[] = $by ?: null;
        }
        try {
            $col = $this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'workflow_tasks' AND COLUMN_NAME = 'status_changed_at'"
            )->fetchColumn();
            if ((int)$col > 0) {
                $sets[] = 'status_changed_at=NOW()';
            }
        } catch (\Throwable $e) {
        }
        $params[] = $id;
        $this->db->prepare('UPDATE workflow_tasks SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status advanced from ' . $from . ' to ' . $to . '.',
            'from' => $from,
            'to' => $to,
            'requires_esign' => false,
        ];
    }

    public function start(int $id): array
    {
        return $this->advanceStatus($id, 'in_progress');
    }

    public function complete(int $id, string $notes, int $by): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Task not found.'];
        }
        // Auto-emit / linked-record close may complete from open — step through in_progress.
        if (($row['status'] ?? '') === 'open') {
            $start = $this->advanceStatus($id, 'in_progress', $by);
            if (!$start['ok']) {
                return ['ok' => false, 'message' => $start['message']];
            }
        }
        $result = $this->advanceStatus($id, 'completed', $by, ['completion_notes' => $notes]);
        return ['ok' => $result['ok'], 'message' => $result['ok'] ? 'Task completed.' : $result['message']];
    }

    public function void(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Task not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Task is already void.'];
        }
        return SoftLifecycle::void(
            'workflow_tasks',
            $id,
            $reason,
            'Workflow Tasks',
            'workflow_task',
            $row['task_number'] ?? (string)$id
        );
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for workflow tasks. Use SoftLifecycle::void() with a mandatory reason.');
    }

    private function nextNumber(): string
    {
        $y = date('Y');
        $s = $this->db->prepare('SELECT task_number FROM workflow_tasks WHERE task_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["TASK-{$y}-%"]);
        $last = $s->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('TASK-%s-%04d', $y, $n);
    }
}
