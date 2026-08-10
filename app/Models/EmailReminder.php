<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Reminder queue / dry-run log. No SMTP send from this module.
 * SoftLifecycle cancel. queued→dry_run|sent|failed; failed→queued retry.
 */
class EmailReminder extends Model
{
    public const TYPES = [
        'licence_expiry' => 'Licence Expiry',
        'training_due' => 'Training Due',
        'sop_signoff_due' => 'SOP Signoff Due',
        'calibration_due' => 'Calibration Due',
        'capa_due' => 'CAPA Due',
        'technical_agreement_review' => 'Technical Agreement Review',
        'audit_due' => 'Audit Due',
        'custom' => 'Custom',
    ];

    public const STATUS = [
        'queued' => 'Queued',
        'dry_run' => 'Dry Run',
        'sent' => 'Sent',
        'failed' => 'Failed',
        'cancelled' => 'Cancelled',
    ];

    /** Forward / retry path. Cancel via SoftLifecycle (not listed here). */
    public const TRANSITIONS = [
        'queued' => ['dry_run', 'sent', 'failed'],
        'dry_run' => ['queued', 'sent', 'failed'],
        'sent' => [],
        'failed' => ['queued'],
    ];

    public const CREATE_STATUSES = [
        'queued' => 'Queued',
    ];

    public function rows(): array
    {
        return $this->db->query(
            'SELECT er.*,u.name created_by_name FROM email_reminders er LEFT JOIN users u ON u.id=er.created_by ORDER BY er.send_after ASC,er.id DESC LIMIT 200'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM email_reminders WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function create(array $d, int $by): int
    {
        $status = $d['status'] ?? 'queued';
        if (!isset(self::CREATE_STATUSES[$status])) {
            $status = 'queued';
        }
        if ($this->hasStatusChangedAt()) {
            $s = $this->db->prepare(
                'INSERT INTO email_reminders (reminder_number,reminder_type,target_module,target_id,recipient_email,subject,message,due_date,send_after,status,status_changed_at,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,NOW(),?)'
            );
            $s->execute([
                $this->nextNumber(), $d['reminder_type'], $d['target_module'] ?: null, $d['target_id'] ?: null,
                $d['recipient_email'], $d['subject'], $d['message'], $d['due_date'] ?: null,
                $d['send_after'] ?: date('Y-m-d H:i:s'), $status, $by,
            ]);
        } else {
            $s = $this->db->prepare(
                'INSERT INTO email_reminders (reminder_number,reminder_type,target_module,target_id,recipient_email,subject,message,due_date,send_after,status,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)'
            );
            $s->execute([
                $this->nextNumber(), $d['reminder_type'], $d['target_module'] ?: null, $d['target_id'] ?: null,
                $d['recipient_email'], $d['subject'], $d['message'], $d['due_date'] ?: null,
                $d['send_after'] ?: date('Y-m-d H:i:s'), $status, $by,
            ]);
        }
        return (int)$this->db->lastInsertId();
    }

    /**
     * Dry-run / outcome stamp. Preserves attempt_count semantics. Does not send mail.
     */
    public function updateStatus(int $id, string $status, string $note = ''): void
    {
        $row = $this->find($id);
        if (!$row) {
            throw new \RuntimeException('Reminder not found.');
        }
        $from = (string)$row['status'];
        if ($from === 'cancelled') {
            throw new \RuntimeException('Reminder is cancelled; status cannot change.');
        }
        if ($from !== $status && !in_array($status, $this->allowedNextStatuses($from, $row), true)) {
            throw new \RuntimeException("Cannot move from {$from} to {$status}.");
        }
        $sets = ['status=?', 'last_attempt_at=NOW()', 'attempt_count=attempt_count+1', 'error_message=?'];
        $params = [$status, $note ?: null];
        if ($this->hasStatusChangedAt() && $from !== $status) {
            $sets[] = 'status_changed_at=NOW()';
        }
        $params[] = $id;
        $this->db->prepare('UPDATE email_reminders SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);
    }

    public function generateDue(int $by): int
    {
        $count = 0;
        foreach ($this->suggestions() as $s) {
            $this->create($s, $by);
            $count++;
        }
        return $count;
    }

    public function suggestions(): array
    {
        $out = [];
        try {
            foreach ($this->db->query("SELECT tm.id,u.email,u.name,tm.training_title,tm.due_date FROM training_matrix tm JOIN users u ON u.id=tm.user_id WHERE tm.due_date<=DATE_ADD(CURDATE(),INTERVAL 14 DAY) AND tm.status NOT IN ('completed','not_applicable') LIMIT 20") as $r) {
                $out[] = [
                    'reminder_type' => 'training_due', 'target_module' => 'training_matrix', 'target_id' => $r['id'],
                    'recipient_email' => $r['email'], 'subject' => 'Training due: ' . $r['training_title'],
                    'message' => 'Training requirement for ' . $r['name'] . ' is due on ' . $r['due_date'] . '.',
                    'due_date' => $r['due_date'], 'send_after' => date('Y-m-d H:i:s'), 'status' => 'queued',
                ];
            }
        } catch (\Exception $e) {
        }
        try {
            foreach ($this->db->query("SELECT cc.id,e.asset_name,cc.next_due_date FROM calibration_certificates cc LEFT JOIN equipment_assets e ON e.id=cc.asset_id WHERE cc.next_due_date<=DATE_ADD(CURDATE(),INTERVAL 30 DAY) LIMIT 20") as $r) {
                $out[] = [
                    'reminder_type' => 'calibration_due', 'target_module' => 'calibration_certificates', 'target_id' => $r['id'],
                    'recipient_email' => 'qa@aarjay.example', 'subject' => 'Calibration due: ' . $r['asset_name'],
                    'message' => 'Calibration is due on ' . $r['next_due_date'] . ' for ' . $r['asset_name'] . '.',
                    'due_date' => $r['next_due_date'], 'send_after' => date('Y-m-d H:i:s'), 'status' => 'queued',
                ];
            }
        } catch (\Exception $e) {
        }
        try {
            foreach ($this->db->query("SELECT id,capa_number,title,due_date FROM capas WHERE due_date<=DATE_ADD(CURDATE(),INTERVAL 14 DAY) AND status NOT IN ('completed','closed','void') LIMIT 20") as $r) {
                $out[] = [
                    'reminder_type' => 'capa_due', 'target_module' => 'capas', 'target_id' => $r['id'],
                    'recipient_email' => 'qa@aarjay.example', 'subject' => 'CAPA due: ' . $r['capa_number'],
                    'message' => $r['title'] . ' is due on ' . $r['due_date'] . '.',
                    'due_date' => $r['due_date'], 'send_after' => date('Y-m-d H:i:s'), 'status' => 'queued',
                ];
            }
        } catch (\Exception $e) {
        }
        return $out;
    }

    public function kpis(): array
    {
        return [
            'queued' => (int)$this->db->query("SELECT COUNT(*) FROM email_reminders WHERE status='queued'")->fetchColumn(),
            'sent' => (int)$this->db->query("SELECT COUNT(*) FROM email_reminders WHERE status='sent'")->fetchColumn(),
            'failed' => (int)$this->db->query("SELECT COUNT(*) FROM email_reminders WHERE status='failed'")->fetchColumn(),
            'suggested' => count($this->suggestions()),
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
            return ['ok' => false, 'message' => 'Reminder not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (in_array($from, ['sent', 'cancelled'], true)) {
            return ['ok' => false, 'message' => "Reminder is {$from}; status cannot advance.", 'from' => $from, 'to' => null];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }
        try {
            $this->updateStatus($id, $to, (string)($extra['note'] ?? ''));
        } catch (\RuntimeException $e) {
            return ['ok' => false, 'message' => $e->getMessage(), 'from' => $from, 'to' => $to];
        }
        return [
            'ok' => true,
            'message' => 'Status advanced from ' . $from . ' to ' . $to . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    public function cancelRecord(int $id, string $reason): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Reminder not found.'];
        }
        $from = (string)($row['status'] ?? '');
        if ($from === 'cancelled') {
            return ['ok' => false, 'message' => 'Reminder is already cancelled.'];
        }
        if ($from === 'sent') {
            return ['ok' => false, 'message' => 'Cannot cancel a sent reminder.'];
        }
        return SoftLifecycle::cancel(
            'email_reminders',
            $id,
            $reason,
            'Email Reminders',
            'email_reminder',
            $row['reminder_number'] ?? ('#' . $id)
        );
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for email reminders. Use SoftLifecycle::cancel() with a mandatory reason.');
    }

    private function nextNumber(): string
    {
        $y = date('Y');
        $s = $this->db->prepare('SELECT reminder_number FROM email_reminders WHERE reminder_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["REM-$y-%"]);
        $last = $s->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('REM-%s-%04d', $y, $n);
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
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='email_reminders' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }
}
