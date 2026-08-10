<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * SoftLifecycle attachments for Technical Agreements (draft PDF, signed copy, emails…).
 */
class TechnicalAgreementAttachment extends Model
{
    public const TYPES = [
        'draft_pdf' => 'Draft PDF',
        'signed_copy' => 'Signed copy',
        'email' => 'Email evidence',
        'amendment' => 'Amendment',
        'inbound_ta' => 'Inbound TA PDF',
        'other' => 'Other',
    ];

    public function forAgreement(int $taId): array
    {
        $s = $this->db->prepare(
            "SELECT a.*, u.name uploaded_by_name
             FROM technical_agreement_attachments a
             LEFT JOIN users u ON u.id=a.uploaded_by
             WHERE a.ta_id=? AND COALESCE(a.status,'active')<>'void'
             ORDER BY a.id DESC"
        );
        $s->execute([$taId]);
        return $s->fetchAll();
    }

    public function add(int $taId, string $type, string $path, ?string $original, int $by, string $notes = ''): int
    {
        if (!isset(self::TYPES[$type])) {
            $type = 'other';
        }
        $s = $this->db->prepare(
            'INSERT INTO technical_agreement_attachments
                (ta_id, attachment_type, file_path, original_name, notes, status, status_changed_at, uploaded_by)
             VALUES (?,?,?,?,?,\'active\',NOW(),?)'
        );
        $s->execute([$taId, $type, $path, $original, $notes ?: null, $by ?: null]);
        return (int)$this->db->lastInsertId();
    }

    public function voidAttachment(int $id, string $reason): array
    {
        $row = $this->db->prepare('SELECT * FROM technical_agreement_attachments WHERE id=?');
        $row->execute([$id]);
        $r = $row->fetch();
        if (!$r) {
            return ['ok' => false, 'message' => 'Attachment not found.'];
        }
        return SoftLifecycle::void(
            'technical_agreement_attachments',
            $id,
            $reason,
            'Technical Agreements',
            'technical_agreement_attachment',
            (string)($r['original_name'] ?: $r['file_path'])
        );
    }
}
