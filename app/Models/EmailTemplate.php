<?php
namespace App\Models;

use App\Core\Model;

/**
 * Email template catalog + SMTP metadata foundation.
 * No void in status enum — SoftLifecycle void skipped.
 */
class EmailTemplate extends Model
{
    public const TYPES = [
        'licence_expiry' => 'Licence Expiry',
        'training_due' => 'Training Due',
        'sop_signoff_due' => 'SOP Signoff Due',
        'calibration_due' => 'Calibration Due',
        'capa_due' => 'CAPA Due',
        'recall_notice' => 'Recall Notice',
        'custom' => 'Custom',
    ];

    public const STATUS = [
        'draft' => 'Draft',
        'active' => 'Active',
        'inactive' => 'Inactive',
        'superseded' => 'Superseded',
    ];

    /** draft→active↔inactive→superseded. No void. */
    public const TRANSITIONS = [
        'draft' => ['active'],
        'active' => ['inactive', 'superseded'],
        'inactive' => ['active', 'superseded'],
    ];

    public const CREATE_STATUSES = [
        'draft' => 'Draft',
    ];

    /** SMTP metadata row — not_configured→configured↔disabled. No SoftLifecycle void. */
    public const SMTP_STATUS = [
        'not_configured' => 'Not Configured',
        'configured' => 'Configured',
        'disabled' => 'Disabled',
    ];

    public const SMTP_TRANSITIONS = [
        'not_configured' => ['configured', 'disabled'],
        'configured' => ['disabled'],
        'disabled' => ['configured', 'not_configured'],
    ];

    public const SMTP_CREATE_STATUSES = [
        'not_configured' => 'Not Configured',
        'configured' => 'Configured',
    ];

    public function templates(): array
    {
        return $this->db->query(
            'SELECT et.*,u.name created_by_name FROM email_templates et LEFT JOIN users u ON u.id=et.created_by ORDER BY et.template_type,et.template_name'
        )->fetchAll();
    }

    public function settings(): array
    {
        return $this->db->query('SELECT * FROM email_smtp_settings ORDER BY id LIMIT 1')->fetch() ?: [];
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM email_templates WHERE id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function create(array $d, int $by): int
    {
        $status = $d['status'] ?? 'draft';
        if (!isset(self::CREATE_STATUSES[$status])) {
            $status = 'draft';
        }
        if ($this->hasStatusChangedAt()) {
            $s = $this->db->prepare(
                'INSERT INTO email_templates (template_name,template_type,subject_template,body_template,available_tokens,status,status_changed_at,created_by) VALUES (?,?,?,?,?,?,NOW(),?)'
            );
            $s->execute([
                $d['template_name'], $d['template_type'], $d['subject_template'], $d['body_template'],
                $d['available_tokens'] ?: null, $status, $by,
            ]);
        } else {
            $s = $this->db->prepare(
                'INSERT INTO email_templates (template_name,template_type,subject_template,body_template,available_tokens,status,created_by) VALUES (?,?,?,?,?,?,?)'
            );
            $s->execute([
                $d['template_name'], $d['template_type'], $d['subject_template'], $d['body_template'],
                $d['available_tokens'] ?: null, $status, $by,
            ]);
        }
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $this->db->prepare(
            'UPDATE email_templates SET template_name=?,template_type=?,subject_template=?,body_template=?,available_tokens=?,status=? WHERE id=?'
        )->execute([
            $d['template_name'], $d['template_type'], $d['subject_template'], $d['body_template'],
            $d['available_tokens'] ?: null, $d['status'], $id,
        ]);
    }

    /**
     * Save SMTP metadata only — never accepts/stores/logs a password.
     * Status must be legal vs SMTP_TRANSITIONS (form lock); advanceSmtpStatus owns jumps.
     */
    public function saveSettings(array $d, int $by): void
    {
        $exists = $this->settings();
        $status = (string)($d['status'] ?? 'not_configured');
        if ($exists) {
            $from = (string)($exists['status'] ?? 'not_configured');
            if (!$this->isAllowedSmtpStatusChange($from, $status, $exists)) {
                $status = $from;
            }
            $statusChanged = $status !== $from;
            if ($statusChanged && $this->hasSmtpStatusChangedAt()) {
                $this->db->prepare(
                    'UPDATE email_smtp_settings SET smtp_host=?,smtp_port=?,smtp_username=?,from_email=?,from_name=?,encryption=?,status=?,status_changed_at=NOW(),notes=?,updated_by=? WHERE id=?'
                )->execute([
                    $d['smtp_host'] ?: null, $d['smtp_port'] ?: null, $d['smtp_username'] ?: null,
                    $d['from_email'] ?: null, $d['from_name'] ?: null, $d['encryption'] ?: null,
                    $status, $d['notes'] ?: null, $by, $exists['id'],
                ]);
            } else {
                $this->db->prepare(
                    'UPDATE email_smtp_settings SET smtp_host=?,smtp_port=?,smtp_username=?,from_email=?,from_name=?,encryption=?,status=?,notes=?,updated_by=? WHERE id=?'
                )->execute([
                    $d['smtp_host'] ?: null, $d['smtp_port'] ?: null, $d['smtp_username'] ?: null,
                    $d['from_email'] ?: null, $d['from_name'] ?: null, $d['encryption'] ?: null,
                    $status, $d['notes'] ?: null, $by, $exists['id'],
                ]);
            }
        } else {
            if (!isset(self::SMTP_CREATE_STATUSES[$status])) {
                $status = 'not_configured';
            }
            if ($this->hasSmtpStatusChangedAt()) {
                $this->db->prepare(
                    'INSERT INTO email_smtp_settings (smtp_host,smtp_port,smtp_username,from_email,from_name,encryption,status,status_changed_at,notes,updated_by) VALUES (?,?,?,?,?,?,?,NOW(),?,?)'
                )->execute([
                    $d['smtp_host'] ?: null, $d['smtp_port'] ?: null, $d['smtp_username'] ?: null,
                    $d['from_email'] ?: null, $d['from_name'] ?: null, $d['encryption'] ?: null,
                    $status, $d['notes'] ?: null, $by,
                ]);
            } else {
                $this->db->prepare(
                    'INSERT INTO email_smtp_settings (smtp_host,smtp_port,smtp_username,from_email,from_name,encryption,status,notes,updated_by) VALUES (?,?,?,?,?,?,?,?,?)'
                )->execute([
                    $d['smtp_host'] ?: null, $d['smtp_port'] ?: null, $d['smtp_username'] ?: null,
                    $d['from_email'] ?: null, $d['from_name'] ?: null, $d['encryption'] ?: null,
                    $status, $d['notes'] ?: null, $by,
                ]);
            }
        }
    }

    /** @return list<string> */
    public function allowedNextSmtpStatuses(string $from, ?array $row = null): array
    {
        return self::SMTP_TRANSITIONS[$from] ?? [];
    }

    public function isAllowedSmtpStatusChange(string $from, string $to, ?array $row = null): bool
    {
        if ($from === $to) {
            return true;
        }
        return in_array($to, $this->allowedNextSmtpStatuses($from, $row), true);
    }

    /**
     * not_configured→configured↔disabled. Never logs passwords.
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceSmtpStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->settings();
        if (!$row || (int)($row['id'] ?? 0) !== $id) {
            return ['ok' => false, 'message' => 'SMTP settings not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if (!in_array($to, $this->allowedNextSmtpStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move SMTP from {$from} to {$to}.", 'from' => $from, 'to' => $to];
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($this->hasSmtpStatusChangedAt()) {
            $sets[] = 'status_changed_at=NOW()';
        }
        if ($by > 0) {
            $sets[] = 'updated_by=?';
            $params[] = $by;
        }
        $params[] = $id;
        $this->db->prepare('UPDATE email_smtp_settings SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'SMTP status advanced from ' . $from . ' to ' . $to . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    private function hasSmtpStatusChangedAt(): bool
    {
        static $has = null;
        if ($has !== null) {
            return $has;
        }
        try {
            $has = (int)$this->db->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='email_smtp_settings' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }

    public function renderPreview(array $tpl, array $data = []): array
    {
        $data += ['name' => 'Test User', 'due_date' => date('Y-m-d'), 'module' => 'CAPA', 'record' => 'CAPA-2026-0001', 'link' => 'https://example.com'];
        $sub = $tpl['subject_template'];
        $body = $tpl['body_template'];
        foreach ($data as $k => $v) {
            $sub = str_replace('{{' . $k . '}}', $v, $sub);
            $body = str_replace('{{' . $k . '}}', $v, $body);
        }
        return ['subject' => $sub, 'body' => $body];
    }

    public function kpis(): array
    {
        return [
            'active' => (int)$this->db->query("SELECT COUNT(*) FROM email_templates WHERE status='active'")->fetchColumn(),
            'draft' => (int)$this->db->query("SELECT COUNT(*) FROM email_templates WHERE status='draft'")->fetchColumn(),
            'smtp_configured' => $this->settings() ? 1 : 0,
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

    public function requiresEsign(string $to): bool
    {
        return false;
    }

    /**
     * @return array{ok:bool,message:string,from:?string,to:?string,requires_esign:bool}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Template not found.', 'from' => null, 'to' => null, 'requires_esign' => false];
        }
        $from = (string)$row['status'];
        if ($from === 'superseded') {
            return ['ok' => false, 'message' => 'Template is superseded; status cannot advance.', 'from' => $from, 'to' => null, 'requires_esign' => false];
        }
        if (!in_array($to, $this->allowedNextStatuses($from, $row), true)) {
            return ['ok' => false, 'message' => "Cannot move from {$from} to {$to}.", 'from' => $from, 'to' => $to, 'requires_esign' => false];
        }

        $sets = ['status=?'];
        $params = [$to];
        if ($this->hasStatusChangedAt()) {
            $sets[] = 'status_changed_at=NOW()';
        }
        $params[] = $id;
        $this->db->prepare('UPDATE email_templates SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

        return [
            'ok' => true,
            'message' => 'Status advanced from ' . $from . ' to ' . $to . '.',
            'from' => $from,
            'to' => $to,
            'requires_esign' => false,
        ];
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
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='email_templates' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }
}
