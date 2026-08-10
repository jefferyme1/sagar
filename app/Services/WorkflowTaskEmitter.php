<?php
namespace App\Services;

use App\Models\WorkflowTask;

/**
 * Auto-emit / sync open workflow tasks linked to QMS records.
 * Dedupes on (record_type, record_id) while status is open|in_progress.
 */
class WorkflowTaskEmitter
{
    /**
     * Ensure one open follow-up task exists for the record.
     *
     * @param array{
     *   title?:string,
     *   description?:string,
     *   priority?:string,
     *   assigned_to?:int|string|null,
     *   due_date?:string|null,
     *   site_id?:int|string|null,
     *   notes?:string|null,
     *   ref?:string|null
     * } $meta
     * @return array{ok:bool,created:bool,task_id:int,message:string}
     */
    public static function ensureOpen(string $recordType, int $recordId, array $meta, int $by): array
    {
        if ($recordId <= 0 || !isset(WorkflowTask::RECORD_TYPES[$recordType])) {
            return ['ok' => false, 'created' => false, 'task_id' => 0, 'message' => 'Invalid record link.'];
        }
        $m = new WorkflowTask();
        $existing = $m->findOpenForRecord($recordType, $recordId);
        if ($existing) {
            $m->syncOpenTask((int)$existing['id'], $meta);
            return [
                'ok' => true,
                'created' => false,
                'task_id' => (int)$existing['id'],
                'message' => 'Existing workflow task synced.',
            ];
        }
        $label = WorkflowTask::RECORD_TYPES[$recordType];
        $ref = trim((string)($meta['ref'] ?? ''));
        $title = trim((string)($meta['title'] ?? ''));
        if ($title === '') {
            $title = 'Follow up: ' . $label . ($ref !== '' ? ' ' . $ref : ' #' . $recordId);
        }
        $priority = (string)($meta['priority'] ?? 'medium');
        if (!isset(WorkflowTask::PRIORITIES[$priority])) {
            $priority = 'medium';
        }
        $id = $m->create([
            'title' => $title,
            'description' => $meta['description'] ?? ('Auto-created follow-up for ' . $label . ($ref !== '' ? ' ' . $ref : '') . '.'),
            'priority' => $priority,
            'status' => 'open',
            'assigned_to' => $meta['assigned_to'] ?? null,
            'due_date' => $meta['due_date'] ?? null,
            'record_type' => $recordType,
            'record_id' => $recordId,
            'site_id' => $meta['site_id'] ?? null,
            'notes' => $meta['notes'] ?? 'Auto-emitted by WorkflowTaskEmitter.',
            'auto_emitted' => 1,
        ], $by);
        return ['ok' => true, 'created' => true, 'task_id' => $id, 'message' => 'Workflow task created.'];
    }

    /**
     * Ensure one open follow-up task exists for the record AND assignee.
     * Identity: (record_type, record_id, assigned_to) while status is open|in_progress.
     *
     * @param array{
     *   title?:string,
     *   description?:string,
     *   priority?:string,
     *   due_date?:string|null,
     *   site_id?:int|string|null,
     *   notes?:string|null,
     *   ref?:string|null
     * } $meta
     * @return array{ok:bool,created:bool,task_id:int,message:string}
     */
    public static function ensureOpenForAssignee(
        string $recordType,
        int $recordId,
        int $assigneeId,
        array $meta,
        int $createdBy
    ): array {
        if ($recordId <= 0 || $assigneeId <= 0 || !isset(WorkflowTask::RECORD_TYPES[$recordType])) {
            return ['ok' => false, 'created' => false, 'task_id' => 0, 'message' => 'Invalid record link or assignee.'];
        }
        $m = new WorkflowTask();
        $existing = $m->findOpenForRecordAssignee($recordType, $recordId, $assigneeId);
        if ($existing) {
            $sync = $meta;
            $sync['assigned_to'] = $assigneeId;
            $m->syncOpenTask((int)$existing['id'], $sync);
            return [
                'ok' => true,
                'created' => false,
                'task_id' => (int)$existing['id'],
                'message' => 'Existing assignee workflow task synced.',
            ];
        }
        $label = WorkflowTask::RECORD_TYPES[$recordType];
        $ref = trim((string)($meta['ref'] ?? ''));
        $title = trim((string)($meta['title'] ?? ''));
        if ($title === '') {
            $title = 'Follow up: ' . $label . ($ref !== '' ? ' ' . $ref : ' #' . $recordId);
        }
        $priority = (string)($meta['priority'] ?? 'medium');
        if (!isset(WorkflowTask::PRIORITIES[$priority])) {
            $priority = 'medium';
        }
        $id = $m->create([
            'title' => $title,
            'description' => $meta['description'] ?? ('Auto-created follow-up for ' . $label . ($ref !== '' ? ' ' . $ref : '') . '.'),
            'priority' => $priority,
            'status' => 'open',
            'assigned_to' => $assigneeId,
            'due_date' => $meta['due_date'] ?? null,
            'record_type' => $recordType,
            'record_id' => $recordId,
            'site_id' => $meta['site_id'] ?? null,
            'notes' => $meta['notes'] ?? 'Auto-emitted by WorkflowTaskEmitter::ensureOpenForAssignee.',
            'auto_emitted' => 1,
        ], $createdBy);
        return ['ok' => true, 'created' => true, 'task_id' => $id, 'message' => 'Assignee workflow task created.'];
    }

    /** Complete open auto (or linked) tasks when the source record is closed/voided. */
    public static function completeOpenForRecord(string $recordType, int $recordId, string $notes, int $by): int
    {
        if ($recordId <= 0) {
            return 0;
        }
        $m = new WorkflowTask();
        $n = 0;
        foreach ($m->openForRecord($recordType, $recordId) as $row) {
            $res = $m->complete((int)$row['id'], $notes ?: 'Auto-completed: linked record closed.', $by);
            if (!empty($res['ok'])) {
                $n++;
            }
        }
        return $n;
    }

    /**
     * Close all open/in-progress tasks for a record; throw if any remain open.
     *
     * @throws \RuntimeException
     */
    public static function completeOpenForRecordOrFail(string $recordType, int $recordId, string $notes, int $by): int
    {
        $m = new WorkflowTask();
        $open = $m->openForRecord($recordType, $recordId);
        $n = 0;
        foreach ($open as $row) {
            $res = $m->complete((int)$row['id'], $notes ?: 'Auto-completed: linked record closed.', $by);
            if (empty($res['ok'])) {
                throw new \RuntimeException(
                    'Failed to close workflow task #' . (int)$row['id'] . ': ' . ($res['message'] ?? 'unknown')
                );
            }
            $n++;
        }
        $still = $m->openForRecord($recordType, $recordId);
        if ($still !== []) {
            throw new \RuntimeException('Workflow tasks remain open after closure attempt.');
        }
        return $n;
    }

    public static function mapSeverityToPriority(?string $severity): string
    {
        $s = strtolower((string)$severity);
        return match ($s) {
            'critical' => 'critical',
            'major', 'high' => 'high',
            'minor', 'low' => 'low',
            default => 'medium',
        };
    }
}
