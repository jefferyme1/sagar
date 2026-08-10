<?php
namespace App\Services;

use App\Core\Database;
use App\Core\Session;
use App\Helpers\Auth;
use App\Helpers\UploadHelper;
use App\Models\EvidenceAttachment;

/**
 * Shared evidence attach/list/void/replace with checksum + version retention.
 */
class EvidenceService
{
    public static function forRecord(string $recordType, int $recordId, bool $includeVoid = false): array
    {
        return (new EvidenceAttachment())->forRecord($recordType, $recordId, $includeVoid);
    }

    /**
     * Authorise download of a relative storage path via evidence_attachments row (fail-closed).
     * @return array{ok:bool,row?:array,message?:string}
     */
    public static function authorizePathDownload(string $relPath): array
    {
        $relPath = str_replace('\\', '/', ltrim($relPath, '/'));
        try {
            $db = Database::connection();
            $candidates = array_values(array_unique(array_filter([
                $relPath,
                str_starts_with($relPath, 'uploads/') ? substr($relPath, strlen('uploads/')) : ('uploads/' . $relPath),
                str_starts_with($relPath, 'storage/private/') ? substr($relPath, strlen('storage/private/')) : null,
            ])));
            $conds = [];
            $params = [];
            foreach ($candidates as $cand) {
                $conds[] = 'file_path = ?';
                $params[] = $cand;
            }
            // Exact file_path only — never basename-alone or LIKE (cross-site collision risk).
            $stmt = $db->prepare(
                'SELECT * FROM evidence_attachments
                 WHERE (' . implode(' OR ', $conds) . ")
                   AND COALESCE(status,'active') NOT IN ('void')
                 ORDER BY id DESC LIMIT 5"
            );
            $stmt->execute($params);
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Evidence lookup failed.'];
        }
        if ($rows === []) {
            return ['ok' => false, 'message' => 'No evidence record for this file.'];
        }
        foreach ($rows as $row) {
            if (self::userMayAccessEvidenceRow($row)) {
                return ['ok' => true, 'row' => $row];
            }
        }
        return ['ok' => false, 'message' => 'Site or module access denied for this evidence.'];
    }

    /**
     * Authorise download by evidence_attachments.id (fail-closed).
     * @return array{ok:bool,row?:array,message?:string}
     */
    public static function authorizeById(int $evidenceId): array
    {
        if ($evidenceId <= 0) {
            return ['ok' => false, 'message' => 'Invalid evidence id.'];
        }
        try {
            $stmt = Database::connection()->prepare('SELECT * FROM evidence_attachments WHERE id=? LIMIT 1');
            $stmt->execute([$evidenceId]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Evidence lookup failed.'];
        }
        if (!$row) {
            return ['ok' => false, 'message' => 'Evidence record not found.'];
        }
        if (!self::userMayAccessEvidenceRow($row)) {
            return ['ok' => false, 'message' => 'Access denied for this evidence.'];
        }
        return ['ok' => true, 'row' => $row];
    }

    /** @param array<string,mixed> $row */
    public static function userMayAccessEvidenceRow(array $row): bool
    {
        if (!Session::has('user_id')) {
            return false;
        }
        if (!Auth::hasAccess('evidence_attachments', 'view') && !Auth::hasAccess('evidence_attachments', 'export')) {
            // Parent module view may also allow (record-linked)
            $mod = self::moduleForRecordType((string)($row['record_type'] ?? ''));
            if ($mod === '' || !Auth::hasAccess($mod, 'view')) {
                return false;
            }
        }
        $siteId = isset($row['site_id']) && $row['site_id'] !== '' && $row['site_id'] !== null
            ? (int)$row['site_id'] : null;
        if ($siteId !== null && $siteId > 0 && !Auth::canAccessSite($siteId)) {
            return false;
        }
        // Inspector expiry: if role inspector and access_until set
        $role = (string)Session::get('user_role');
        if ($role === 'inspector') {
            $until = Session::get('inspector_access_until');
            if ($until && (string)$until < date('Y-m-d')) {
                return false;
            }
        }
        if (($row['status'] ?? '') === 'void') {
            return Auth::hasAccess('evidence_attachments', 'administer') || Auth::hasRpAuthority(true);
        }
        return true;
    }

    public static function moduleForRecordType(string $recordType): string
    {
        return match ($recordType) {
            'dispatch' => 'dispatches',
            'goods_receiving' => 'goods_receivings',
            'purchase_request' => 'purchase_requests',
            'sales_order' => 'sales_orders',
            'capa' => 'capas',
            'deviation' => 'deviations',
            'sop' => 'sops',
            'document_control' => 'document_controls',
            'historic_document' => 'historic_documents',
            'recall' => 'recalls',
            default => 'evidence_attachments',
        };
    }

    /**
     * @return array{ok:bool,id?:int,error?:string}
     */
    public static function attachFromUpload(
        string $recordType,
        int $recordId,
        string $title,
        string $category,
        string $notes,
        int $userId,
        string $fileField = 'evidence_file',
        ?int $siteId = null,
        ?int $replaceId = null
    ): array {
        if (!isset(EvidenceAttachment::RECORD_TYPES[$recordType])) {
            return ['ok' => false, 'error' => 'Invalid record type.'];
        }
        $title = trim($title);
        if ($title === '') {
            return ['ok' => false, 'error' => 'Title is required.'];
        }
        if ($recordId <= 0) {
            return ['ok' => false, 'error' => 'Record id is required.'];
        }
        $upload = UploadHelper::store($fileField, 'evidence_attachments', [
            'prefix' => 'ATT',
            'required' => true,
            'allowed_extensions' => array_merge(UploadHelper::DOCUMENT_EXTENSIONS, UploadHelper::IMAGE_EXTENSIONS),
        ]);
        if ($upload['error']) {
            return ['ok' => false, 'error' => $upload['error']];
        }

        $model = new EvidenceAttachment();
        $versionNo = 1;
        $predecessorId = null;
        if ($replaceId && $replaceId > 0) {
            $prev = $model->find($replaceId);
            if (!$prev || (int)($prev['record_id'] ?? 0) !== $recordId || ($prev['record_type'] ?? '') !== $recordType) {
                return ['ok' => false, 'error' => 'Replacement target does not match this record.'];
            }
            $predecessorId = $replaceId;
            $versionNo = (int)($prev['version_no'] ?? 1) + 1;
            // Supersede previous — retain bytes (no unlink)
            try {
                Database::connection()->prepare(
                    "UPDATE evidence_attachments SET status='superseded' WHERE id=? AND COALESCE(status,'active')='active'"
                )->execute([$replaceId]);
            } catch (\Throwable $e) {
            }
            AuditService::record('UPDATE', 'Evidence Attachments', 'Evidence version superseded on replace', [
                'record_id' => $replaceId,
                'record_type' => 'evidence_attachment',
                'new_values' => ['status' => 'superseded', 'successor_pending' => true, 'reason' => $notes],
                'severity' => 'warning',
            ]);
        }

        $installId = OrganisationConfig::installationId();
        $id = $model->create([
            'title' => $title,
            'record_type' => $recordType,
            'record_id' => $recordId,
            'site_id' => $siteId,
            'category' => isset(EvidenceAttachment::CATEGORIES[$category]) ? $category : 'evidence',
            'file_path' => $upload['path'],
            'storage_filename' => basename((string)$upload['path']),
            'original_filename' => $upload['original_name'],
            'file_size' => $upload['size'],
            'file_extension' => $upload['extension'],
            'mime_type' => $upload['mime'] ?? null,
            'sha256' => $upload['checksum'] ?? null,
            'version_no' => $versionNo,
            'predecessor_id' => $predecessorId,
            'installation_id' => $installId,
            'notes' => $notes,
            'status' => 'active',
        ], $userId);
        return ['ok' => true, 'id' => $id];
    }

    /**
     * @return array{ok:bool,message:string}
     */
    public static function void(int $id, string $reason): array
    {
        $m = new EvidenceAttachment();
        $row = $m->find($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Evidence not found.'];
        }
        $ref = (string)($row['attachment_number'] ?? ('#' . $id));
        return SoftLifecycle::void('evidence_attachments', $id, $reason, 'Evidence Attachments', 'evidence_attachment', $ref);
    }
}
