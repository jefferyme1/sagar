<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * AI Report Writer drafts (`ai_report_drafts`). SoftLifecycle void.
 * draft→reviewed→approved. No external AI/API.
 */
class AdvancedTool extends Model
{
    public const REPORT_TYPES = [
        'gdp_gap_summary' => 'GDP Gap Analysis Summary',
        'audit_summary' => 'Audit Summary',
        'recall_summary' => 'Recall Summary',
        'capa_summary' => 'CAPA Summary',
        'deviation_summary' => 'Deviation Summary',
    ];

    public const STATUS = [
        'draft' => 'Draft',
        'reviewed' => 'Reviewed',
        'approved' => 'Approved',
        'void' => 'Void',
    ];

    /** Forward path. Void via SoftLifecycle. */
    public const TRANSITIONS = [
        'draft' => ['reviewed'],
        'reviewed' => ['approved'],
        'approved' => [],
    ];

    public const CREATE_STATUSES = [
        'draft' => 'Draft',
    ];

    public function drafts(): array
    {
        return $this->db->query(
            "SELECT r.*, u.name AS created_by_name FROM ai_report_drafts r LEFT JOIN users u ON u.id=r.created_by ORDER BY r.created_at DESC, r.id DESC"
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare(
            "SELECT r.*, u.name AS created_by_name FROM ai_report_drafts r LEFT JOIN users u ON u.id=r.created_by WHERE r.id=?"
        );
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function create(array $d, int $by): int
    {
        $title = $d['title'] ?: (self::REPORT_TYPES[$d['report_type']] ?? 'GDP Report Draft') . ' - ' . date('Y-m-d');
        $draft = $this->generateDraft($d['report_type'], (int)($d['source_id'] ?: 0), $d['prompt_notes'] ?: '');
        if ($this->hasStatusChangedAt()) {
            $s = $this->db->prepare(
                "INSERT INTO ai_report_drafts (draft_number,report_type,source_id,title,prompt_notes,draft_text,status,status_changed_at,created_by) VALUES (?,?,?,?,?,?,?,NOW(),?)"
            );
            $s->execute([$this->nextNumber(), $d['report_type'], $d['source_id'] ?: null, $title, $d['prompt_notes'] ?: null, $draft, 'draft', $by]);
        } else {
            $s = $this->db->prepare(
                "INSERT INTO ai_report_drafts (draft_number,report_type,source_id,title,prompt_notes,draft_text,status,created_by) VALUES (?,?,?,?,?,?,?,?)"
            );
            $s->execute([$this->nextNumber(), $d['report_type'], $d['source_id'] ?: null, $title, $d['prompt_notes'] ?: null, $draft, 'draft', $by]);
        }
        return (int)$this->db->lastInsertId();
    }

    private function generateDraft(string $type, int $sourceId, string $notes): string
    {
        $lines = [];
        $lines[] = 'AI-assisted GDP report draft';
        $lines[] = 'Generated: ' . date('d/m/Y H:i');
        $lines[] = 'Report type: ' . (self::REPORT_TYPES[$type] ?? $type);
        $lines[] = '';
        if ($notes) {
            $lines[] = 'User notes / focus:';
            $lines[] = $notes;
            $lines[] = '';
        }
        try {
            if ($type === 'gdp_gap_summary') {
                $row = $sourceId ? $this->one('SELECT * FROM gdp_gap_analyses WHERE id=?', [$sourceId]) : $this->one('SELECT * FROM gdp_gap_analyses ORDER BY assessment_date DESC,id DESC LIMIT 1');
                if ($row) {
                    $lines[] = "Assessment {$row['analysis_number']} dated {$row['assessment_date']} shows overall status {$row['overall_status']} with {$row['green_count']} green, {$row['amber_count']} amber and {$row['red_count']} red items.";
                    $items = $this->many(
                        "SELECT * FROM gdp_gap_analysis_items
                         WHERE analysis_id=? AND status<>? AND COALESCE(row_status,'active')<>'void'
                         ORDER BY sort_order",
                        [$row['id'], 'green']
                    );
                    foreach ($items as $it) {
                        $lines[] = "- {$it['item_label']}: " . strtoupper($it['status']) . ". Evidence: {$it['evidence_summary']}. Action: {$it['action_required']}";
                    }
                }
            } elseif ($type === 'audit_summary') {
                $row = $sourceId ? $this->one('SELECT * FROM audits WHERE id=?', [$sourceId]) : $this->one('SELECT * FROM audits ORDER BY audit_date DESC,id DESC LIMIT 1');
                if ($row) {
                    $lines[] = "Audit {$row['audit_number']} ({$row['title']}) was performed on {$row['audit_date']} with rating {$row['overall_rating']}.";
                    $lines[] = "Scope: {$row['scope']}";
                    $lines[] = "Findings: {$row['findings_summary']}";
                    $lines[] = "Critical: " . ($row['critical_findings'] ?: 'None recorded');
                    $lines[] = "Major: " . ($row['major_findings'] ?: 'None recorded');
                    $lines[] = "Minor: " . ($row['minor_findings'] ?: 'None recorded');
                }
            } elseif ($type === 'recall_summary') {
                $row = $sourceId ? $this->one('SELECT * FROM recalls WHERE id=?', [$sourceId]) : $this->one('SELECT * FROM recalls ORDER BY date_received DESC,id DESC LIMIT 1');
                if ($row) {
                    $lines[] = "Recall {$row['recall_number']} for batch {$row['batch_number']} received {$row['date_received']} is currently {$row['status']}.";
                    $lines[] = "Source/reason: {$row['source_of_recall']}";
                    $lines[] = "Quantity purchased {$row['quantity_purchased']}, in stock {$row['quantity_in_stock']}, returned {$row['returned_quantity']}, remaining {$row['remaining_quantity']}.";
                }
            } elseif ($type === 'capa_summary') {
                $row = $sourceId ? $this->one('SELECT * FROM capas WHERE id=?', [$sourceId]) : $this->one('SELECT * FROM capas ORDER BY id DESC LIMIT 1');
                if ($row) {
                    $lines[] = "CAPA {$row['capa_number']} - {$row['title']} is {$row['status']} with priority {$row['priority']} and due date {$row['due_date']}.";
                    $lines[] = "Root cause: {$row['root_cause']}";
                    $lines[] = "Corrective action: {$row['corrective_action']}";
                    $lines[] = "Preventive action: {$row['preventive_action']}";
                }
            } elseif ($type === 'deviation_summary') {
                $row = $sourceId ? $this->one('SELECT * FROM deviations WHERE id=?', [$sourceId]) : $this->one('SELECT * FROM deviations ORDER BY deviation_date DESC,id DESC LIMIT 1');
                if ($row) {
                    $lines[] = "Deviation {$row['deviation_number']} - {$row['title']} occurred on {$row['deviation_date']} and is {$row['status']}.";
                    $lines[] = "Immediate action: {$row['immediate_action']}";
                    $lines[] = "Root cause: {$row['root_cause']}";
                    $lines[] = "Impact: {$row['impact_assessment']}";
                }
            }
        } catch (\Exception $e) {
            $lines[] = 'Source data could not be loaded: ' . $e->getMessage();
        }
        $lines[] = '';
        $lines[] = 'Recommended closing statement:';
        $lines[] = 'Based on the evidence above, actions should be tracked to completion in the relevant GDP module, with retained audit-trail evidence and RP/QA review where required.';
        return implode("\n", $lines);
    }

    private function one(string $sql, array $p = []): ?array
    {
        $s = $this->db->prepare($sql);
        $s->execute($p);
        return $s->fetch() ?: null;
    }

    private function many(string $sql, array $p = []): array
    {
        $s = $this->db->prepare($sql);
        $s->execute($p);
        return $s->fetchAll();
    }

    private function nextNumber(): string
    {
        $year = date('Y');
        $s = $this->db->prepare('SELECT draft_number FROM ai_report_drafts WHERE draft_number LIKE ? ORDER BY id DESC LIMIT 1');
        $s->execute(["AIR-{$year}-%"]);
        $last = $s->fetchColumn();
        $next = ($last && preg_match('/AIR-\d{4}-(\d+)/', $last, $m)) ? ((int)$m[1] + 1) : ((int)$this->db->query('SELECT COUNT(*) FROM ai_report_drafts')->fetchColumn() + 1);
        return sprintf('AIR-%s-%04d', $year, $next);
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
     * draft→reviewed→approved. Void via SoftLifecycle.
     * @return array{ok:bool,message:string,from:?string,to:?string}
     */
    public function advanceStatus(int $id, string $to, int $by = 0, array $extra = []): array
    {
        $row = $this->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Draft not found.', 'from' => null, 'to' => null];
        }
        $from = (string)$row['status'];
        if ($from === 'void') {
            return ['ok' => false, 'message' => 'Draft is void; status cannot advance.', 'from' => $from, 'to' => null];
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
        $this->db->prepare('UPDATE ai_report_drafts SET ' . implode(', ', $sets) . ' WHERE id=?')->execute($params);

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
            return ['ok' => false, 'message' => 'Draft not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Draft is already void.'];
        }
        return SoftLifecycle::void(
            'ai_report_drafts',
            $id,
            $reason,
            'AI Report Writer',
            'ai_report_draft',
            $row['draft_number'] ?? ('#' . $id)
        );
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException('Hard delete disabled for AI report drafts. Use SoftLifecycle::void() with a mandatory reason.');
    }

    public function qrLabelRows(string $type = 'batch'): array
    {
        if ($type === 'asset') {
            try {
                return $this->db->query("SELECT 'asset' label_type, id, asset_tag code, asset_name title, serial_number subtitle, site, location, CONCAT('asset:', asset_tag, '|id:', id, '|serial:', COALESCE(serial_number,'')) payload FROM equipment_assets ORDER BY asset_tag LIMIT 200")->fetchAll();
            } catch (\Exception $e) {
                return [];
            }
        }
        try {
            return $this->db->query("SELECT 'batch' label_type, sb.id, sb.batch_number code, p.name title, CONCAT('Exp ', sb.expiry_date, ' / ', sb.status) subtitle, sp.site_name AS site, sb.storage_location location, CONCAT('batch:', sb.batch_number, '|product:', p.name, '|exp:', sb.expiry_date, '|id:', sb.id) payload FROM stock_batches sb LEFT JOIN products p ON p.id=sb.product_id LEFT JOIN site_profiles sp ON sp.id=sb.site_id ORDER BY sb.expiry_date ASC, sb.batch_number LIMIT 200")->fetchAll();
        } catch (\Exception $e) {
            return [];
        }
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
                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='ai_report_drafts' AND COLUMN_NAME='status_changed_at'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }
}
