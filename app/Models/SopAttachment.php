<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * SoftLifecycle attachments for SOP versions (controlled copy, redline, approval, training).
 */
class SopAttachment extends Model
{
    public const TYPES = [
        'controlled_copy' => 'Controlled copy',
        'redline' => 'Redline / markup',
        'approval' => 'Approval evidence',
        'training_evidence' => 'Training evidence',
        'other' => 'Other',
    ];

    public function forSop(int $sopId): array
    {
        $s = $this->db->prepare(
            "SELECT a.*, u.name uploaded_by_name
             FROM sop_attachments a
             LEFT JOIN users u ON u.id=a.uploaded_by
             WHERE a.sop_id=? AND COALESCE(a.status,'active')<>'void'
             ORDER BY a.id DESC"
        );
        $s->execute([$sopId]);
        return $s->fetchAll();
    }

    public function add(int $sopId, string $type, string $path, ?string $original, int $by, string $notes = ''): int
    {
        if (!isset(self::TYPES[$type])) {
            $type = 'other';
        }
        $s = $this->db->prepare(
            'INSERT INTO sop_attachments
                (sop_id, attachment_type, file_path, original_name, notes, status, status_changed_at, uploaded_by)
             VALUES (?,?,?,?,?,\'active\',NOW(),?)'
        );
        $s->execute([$sopId, $type, $path, $original, $notes ?: null, $by ?: null]);
        return (int)$this->db->lastInsertId();
    }

    public function voidAttachment(int $id, string $reason): array
    {
        $row = $this->db->prepare('SELECT * FROM sop_attachments WHERE id=?');
        $row->execute([$id]);
        $r = $row->fetch();
        if (!$r) {
            return ['ok' => false, 'message' => 'Attachment not found.'];
        }
        return SoftLifecycle::void(
            'sop_attachments',
            $id,
            $reason,
            'SOPs',
            'sop_attachment',
            (string)($r['original_name'] ?: $r['file_path'])
        );
    }
}
