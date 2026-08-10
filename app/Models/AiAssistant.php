<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

class AiAssistant extends Model
{
    public const ROLES = [
        'rp' => 'Responsible Person',
        'qa' => 'QA / RP Assistant',
        'warehouse' => 'Warehouse',
        'accounts' => 'Accounts',
        'auditor' => 'Auditor',
        'admin' => 'Admin',
    ];

    public const STATUSES = [
        'active' => 'Active',
        'void' => 'Void',
    ];

    /** No forward advances. Create=active only; void via SoftLifecycle. */
    public const TRANSITIONS = [];

    public const CREATE_STATUSES = [
        'active' => 'Active',
    ];

    public function threads(bool $includeVoid = false): array
    {
        $sql = 'SELECT t.*,u.name created_by_name FROM ai_assistant_threads t
                LEFT JOIN users u ON u.id=t.created_by';
        if (!$includeVoid) {
            $sql .= " WHERE COALESCE(t.status,'active') <> 'void'";
        }
        $sql .= ' ORDER BY t.updated_at DESC,t.id DESC LIMIT 100';
        return $this->db->query($sql)->fetchAll();
    }

    public function findThread(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM ai_assistant_threads WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function messages(int $threadId): array
    {
        $s = $this->db->prepare('SELECT * FROM ai_assistant_messages WHERE thread_id=? ORDER BY id ASC');
        $s->execute([$threadId]);
        return $s->fetchAll();
    }

    public function createThread(array $d, int $by): int
    {
        $s = $this->db->prepare(
            'INSERT INTO ai_assistant_threads (thread_number,title,assistant_role,status,created_by) VALUES (?,?,?,?,?)'
        );
        try {
            $s->execute([$this->nextNumber(), $d['title'] ?: 'AI Assistant Session', $d['assistant_role'], 'active', $by]);
        } catch (\Throwable $e) {
            // Pre-migration fallback (no status column)
            $s = $this->db->prepare(
                'INSERT INTO ai_assistant_threads (thread_number,title,assistant_role,created_by) VALUES (?,?,?,?)'
            );
            $s->execute([$this->nextNumber(), $d['title'] ?: 'AI Assistant Session', $d['assistant_role'], $by]);
        }
        $id = (int)$this->db->lastInsertId();
        if (!empty($d['message'])) {
            $this->addMessage($id, 'user', $d['message'], $by);
        }
        return $id;
    }

    public function addMessage(int $threadId, string $sender, string $message, int $by): int
    {
        $thread = $this->findThread($threadId);
        if ($thread && ($thread['status'] ?? 'active') === 'void') {
            return 0;
        }
        $s = $this->db->prepare('INSERT INTO ai_assistant_messages (thread_id,sender,message,created_by) VALUES (?,?,?,?)');
        $s->execute([$threadId, $sender, $message, $by]);
        $id = (int)$this->db->lastInsertId();
        $this->db->prepare('UPDATE ai_assistant_threads SET updated_at=NOW() WHERE id=?')->execute([$threadId]);
        if ($sender === 'user') {
            $this->addAssistantReply($threadId, $message, $by);
        }
        return $id;
    }

    private function addAssistantReply(int $threadId, string $prompt, int $by): void
    {
        $thread = $this->findThread($threadId);
        if (!$thread || ($thread['status'] ?? 'active') === 'void') {
            return;
        }
        $reply = $this->localReply($thread['assistant_role'] ?? 'admin', $prompt);
        $this->db->prepare('INSERT INTO ai_assistant_messages (thread_id,sender,message,created_by) VALUES (?,?,?,?)')
            ->execute([$threadId, 'assistant', $reply, $by]);
    }

    private function localReply(string $role, string $prompt): string
    {
        $p = strtolower($prompt);
        $lines = [];
        $lines[] = 'Local GDP Assistant response (no external AI/API call).';
        $lines[] = 'Role context: ' . (self::ROLES[$role] ?? $role) . '.';
        $lines[] = '';
        if (str_contains($p, 'recall')) {
            $lines[] = 'Recall workflow checklist:';
            $lines[] = '1. Confirm product, batch, expiry and recall class.';
            $lines[] = '2. Open Recall module and verify purchase source plus all dispatch/customer contact rows.';
            $lines[] = '3. Contact customers and update returned/remaining quantities.';
            $lines[] = '4. Raise CAPA if root cause or process failure exists.';
        } elseif (str_contains($p, 'capa')) {
            $lines[] = 'CAPA guidance:';
            $lines[] = 'Confirm root cause, corrective action, preventive action, owner, due date and effectiveness check. Overdue CAPA should appear on Dashboard and GDP Gap Analysis.';
        } elseif (str_contains($p, 'temperature') || str_contains($p, 'fridge')) {
            $lines[] = 'Temperature/cold-chain guidance:';
            $lines[] = 'Review Temperature Reviews and Cold-chain Imports. If alarm/out-of-range is confirmed, raise a Deviation, assess affected stock, quarantine if needed and link CAPA.';
        } elseif (str_contains($p, 'dispatch') || str_contains($p, 'consignment') || str_contains($p, 'delivery')) {
            $part = (int)$this->db->query("SELECT COUNT(*) FROM dispatches WHERE consignment_type='part' AND status NOT IN ('delivered','cancelled')")->fetchColumn();
            $unsigned = (int)$this->db->query("SELECT COUNT(*) FROM dispatches WHERE status IN ('collected','delivered') AND signed_consignment_file IS NULL")->fetchColumn();
            $failed = (int)$this->db->query("SELECT COUNT(*) FROM outbound_communications WHERE status='failed'")->fetchColumn();
            $lines[] = 'Dispatch and consignment live summary:';
            $lines[] = "Open part consignments: {$part}; collected/delivered records missing signed proof: {$unsigned}; failed email attempts: {$failed}.";
            $lines[] = 'Use the Sales Order journey for ordered, cumulative supplied and remaining quantities. Issue the controlled consignment PDF only when Ready or later, then upload the returned signed proof and temperature evidence.';
        } elseif (str_contains($p, 'audit') || str_contains($p, 'inspection')) {
            $lines[] = 'Inspection preparation guidance:';
            $lines[] = 'Open GDP Gap Analysis and Inspection Packs. Check SOPs, training, CAPA, recalls, technical agreements, calibration, premises checks and MHRA Inspection History.';
        } elseif (str_contains($p, 'invoice') || str_contains($p, 'vat') || str_contains($p, 'payment')) {
            $f = $this->financeSnapshot();
            $lines[] = 'Accounts guidance and live portal summary:';
            $lines[] = 'Customer receivables outstanding: £' . number_format($f['receivables'], 2) . ' (' . $f['customer_overdue'] . ' overdue).';
            $lines[] = 'Supplier payables outstanding: £' . number_format($f['payables'], 2) . ' (' . $f['supplier_overdue'] . ' overdue).';
            $lines[] = 'Use Accounts & Tax, Payment Tracker and VAT Report. Invoice values come from operational customer/supplier invoices; Accounts should not alter GDP-critical product, batch or expiry data.';
        } else {
            $lines[] = 'Suggested next steps:';
            $lines[] = '1. Identify the relevant module from the sidebar.';
            $lines[] = '2. Check linked records and audit trail.';
            $lines[] = '3. If GDP impact exists, link Deviation/CAPA and retain evidence.';
        }
        $lines[] = '';
        $lines[] = 'Reminder: This helper is template-based and should be reviewed by RP/QA before relying on its output.';
        return implode("\n", $lines);
    }

    private function financeSnapshot(): array
    {
        $q = function (string $sql): float {
            try {
                return (float)$this->db->query($sql)->fetchColumn();
            } catch (\Throwable $e) {
                return 0;
            }
        };
        return [
            'receivables' => $q("SELECT COALESCE(SUM(gross_amount),0) FROM customer_invoices WHERE invoice_type='final' AND payment_status IN ('sent','pending','part_paid','overdue')"),
            'payables' => $q("SELECT COALESCE(SUM(gross_amount),0) FROM supplier_invoices WHERE payment_status IN ('received','pending','part_paid','overdue')"),
            'customer_overdue' => (int)$q("SELECT COUNT(*) FROM customer_invoices WHERE invoice_type='final' AND due_date<CURDATE() AND payment_status NOT IN ('paid','cancelled')"),
            'supplier_overdue' => (int)$q("SELECT COUNT(*) FROM supplier_invoices WHERE due_date<CURDATE() AND payment_status NOT IN ('paid','cancelled')"),
        ];
    }

    public function kpis(): array
    {
        try {
            $threads = (int)$this->db->query("SELECT COUNT(*) FROM ai_assistant_threads WHERE COALESCE(status,'active') <> 'void'")->fetchColumn();
        } catch (\Throwable $e) {
            $threads = (int)$this->db->query('SELECT COUNT(*) FROM ai_assistant_threads')->fetchColumn();
        }
        return [
            'threads' => $threads,
            'messages' => (function () {
                try {
                    return (int)$this->db->query(
                        "SELECT COUNT(*) FROM ai_assistant_messages WHERE COALESCE(status,'active')<>'void'"
                    )->fetchColumn();
                } catch (\Throwable $e) {
                    return (int)$this->db->query('SELECT COUNT(*) FROM ai_assistant_messages')->fetchColumn();
                }
            })(),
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

    public function voidRecord(int $id, string $reason): array
    {
        $row = $this->findThread($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Thread not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Thread is already void.'];
        }
        $result = SoftLifecycle::void(
            'ai_assistant_threads',
            $id,
            $reason,
            'AI Assistant',
            'ai_assistant_thread',
            $row['thread_number'] ?? ('#' . $id)
        );
        if ($result['ok']) {
            $this->voidMessages($id, $reason);
        }
        return $result;
    }

    /** Soft-void messages with parent thread (never hard DELETE). */
    private function voidMessages(int $threadId, string $reason): void
    {
        try {
            $hasTs = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='ai_assistant_messages' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
            $ts = $hasTs ? ', status_changed_at=NOW()' : '';
            $this->db->prepare(
                "UPDATE ai_assistant_messages SET status='void', void_reason=?{$ts}
                 WHERE thread_id=? AND COALESCE(status,'active')<>'void'"
            )->execute([$reason ?: 'Parent AI assistant thread voided', $threadId]);
        } catch (\Throwable $e) {
        }
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for AI Assistant threads. Use SoftLifecycle::void() with a mandatory reason.');
    }

    private function nextNumber(): string
    {
        $y = date('Y');
        $s = $this->db->prepare('SELECT thread_number FROM ai_assistant_threads WHERE thread_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["AIA-$y-%"]);
        $last = $s->fetchColumn();
        $n = ($last && preg_match('/(\d+)$/', $last, $m)) ? ((int)$m[1] + 1) : 1;
        return sprintf('AIA-%s-%04d', $y, $n);
    }
}
