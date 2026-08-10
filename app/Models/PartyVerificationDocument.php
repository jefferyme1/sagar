<?php
namespace App\Models;

use App\Core\Model;
use App\Services\SoftLifecycle;

/**
 * Signed verification pack attachments for customers and suppliers.
 * SoftLifecycle active/void — never hard delete.
 */
class PartyVerificationDocument extends Model
{
    public const VERIFICATION_STATUSES = [
        'draft' => 'Draft',
        'sent_for_verification' => 'Sent for verification',
        'signed_received' => 'Signed received',
        'approved' => 'Approved',
    ];

    public const VERIFICATION_TRANSITIONS = [
        'draft' => ['sent_for_verification'],
        'sent_for_verification' => ['signed_received', 'draft'],
        'signed_received' => ['approved', 'sent_for_verification'],
        'approved' => ['signed_received'],
    ];

    public function forParty(string $partyType, int $partyId, bool $includeVoid = false): array
    {
        if (!in_array($partyType, ['customer', 'supplier'], true)) {
            return [];
        }
        try {
            $sql = "SELECT d.*, u.name AS uploaded_by_name
                    FROM party_verification_documents d
                    LEFT JOIN users u ON u.id = d.uploaded_by
                    WHERE d.party_type = ? AND d.party_id = ?";
            if (!$includeVoid) {
                $sql .= " AND COALESCE(d.status,'active') <> 'void'";
            }
            $sql .= ' ORDER BY d.created_at DESC, d.id DESC';
            $s = $this->db->prepare($sql);
            $s->execute([$partyType, $partyId]);
            return $s->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function findDoc(int $id): ?array
    {
        try {
            $s = $this->db->prepare('SELECT * FROM party_verification_documents WHERE id=?');
            $s->execute([$id]);
            return $s->fetch() ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function create(array $d, int $by): int
    {
        $this->db->prepare(
            'INSERT INTO party_verification_documents
             (party_type,party_id,title,file_path,original_filename,file_size,file_extension,notes,status,uploaded_by)
             VALUES (?,?,?,?,?,?,?,?,?,?)'
        )->execute([
            $d['party_type'],
            (int)$d['party_id'],
            ($d['title'] ?? '') ?: 'Signed verification pack',
            $d['file_path'],
            ($d['original_filename'] ?? null) ?: null,
            (int)($d['file_size'] ?? 0),
            ($d['file_extension'] ?? null) ?: null,
            ($d['notes'] ?? null) ?: null,
            'active',
            $by ?: null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function voidDoc(int $id, string $reason): array
    {
        $row = $this->findDoc($id);
        if (!$row) {
            return ['ok' => false, 'message' => 'Verification document not found.'];
        }
        if (($row['status'] ?? '') === 'void') {
            return ['ok' => false, 'message' => 'Document is already void.'];
        }
        return SoftLifecycle::void(
            'party_verification_documents',
            $id,
            $reason,
            $row['party_type'] === 'supplier' ? 'Suppliers' : 'Customers',
            'party_verification_document',
            (string)($row['title'] ?? $id)
        );
    }

    public function delete(int $id): void
    {
        throw new \RuntimeException(
            'Hard delete disabled for party verification documents. Use SoftLifecycle void with a mandatory reason.'
        );
    }

    /** Set verification_status on customers or suppliers. */
    public function setPartyVerificationStatus(string $partyType, int $partyId, string $to): array
    {
        if (!in_array($partyType, ['customer', 'supplier'], true)) {
            return ['ok' => false, 'message' => 'Invalid party type.', 'from' => null, 'to' => null];
        }
        if (!isset(self::VERIFICATION_STATUSES[$to])) {
            return ['ok' => false, 'message' => 'Invalid verification status.', 'from' => null, 'to' => null];
        }

        $table = $partyType === 'supplier' ? 'suppliers' : 'customers';
        try {
            $s = $this->db->prepare("SELECT id, verification_status FROM `{$table}` WHERE id=?");
            $s->execute([$partyId]);
            $row = $s->fetch();
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'verification_status column missing — run migration 279.', 'from' => null, 'to' => null];
        }
        if (!$row) {
            return ['ok' => false, 'message' => ucfirst($partyType) . ' not found.', 'from' => null, 'to' => null];
        }

        $from = (string)($row['verification_status'] ?? 'draft');
        if ($from === $to) {
            return ['ok' => true, 'message' => 'Already ' . (self::VERIFICATION_STATUSES[$to] ?? $to) . '.', 'from' => $from, 'to' => $to];
        }

        $allowed = self::VERIFICATION_TRANSITIONS[$from] ?? [];
        // Allow direct jump to signed_received on upload, and RP approve from signed_received
        if ($to === 'signed_received' && in_array($from, ['draft', 'sent_for_verification', 'approved'], true)) {
            $allowed[] = 'signed_received';
        }
        if ($to === 'sent_for_verification' && $from === 'draft') {
            $allowed[] = 'sent_for_verification';
        }
        if ($to === 'approved' && $from === 'signed_received') {
            $allowed[] = 'approved';
        }
        $allowed = array_unique($allowed);
        if (!in_array($to, $allowed, true)) {
            return [
                'ok' => false,
                'message' => "Cannot move verification from {$from} to {$to}.",
                'from' => $from,
                'to' => null,
            ];
        }

        $this->db->prepare("UPDATE `{$table}` SET verification_status=? WHERE id=?")->execute([$to, $partyId]);
        return [
            'ok' => true,
            'message' => 'Verification status set to ' . (self::VERIFICATION_STATUSES[$to] ?? $to) . '.',
            'from' => $from,
            'to' => $to,
        ];
    }

    public function markSentForVerification(string $partyType, int $partyId): array
    {
        try {
            $s = $this->db->prepare(
                $partyType === 'supplier'
                    ? 'SELECT verification_status FROM suppliers WHERE id=?'
                    : 'SELECT verification_status FROM customers WHERE id=?'
            );
            $s->execute([$partyId]);
            $from = (string)($s->fetchColumn() ?: 'draft');
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'verification_status unavailable.', 'from' => null, 'to' => null];
        }
        if (in_array($from, ['signed_received', 'approved'], true)) {
            return ['ok' => true, 'message' => 'Pack generated (status unchanged).', 'from' => $from, 'to' => $from];
        }
        return $this->setPartyVerificationStatus($partyType, $partyId, 'sent_for_verification');
    }
}
