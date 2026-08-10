<?php
namespace App\Services;

use App\Core\Database;
use App\Core\Session;
use App\Helpers\Auth;

/**
 * Dated RP authority delegation (directive §4).
 */
class AuthorityDelegationService
{
    public static function hasActiveRpDelegation(int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }
        try {
            $stmt = Database::connection()->prepare(
                "SELECT id FROM authority_delegations
                 WHERE delegate_user_id=? AND authority='rp' AND status='active'
                   AND starts_on <= CURDATE() AND ends_on >= CURDATE()
                 LIMIT 1"
            );
            $stmt->execute([$userId]);
            return (bool)$stmt->fetchColumn();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Grant temporary RP authority. Requires RP authority + content-bound e-sign + MFA.
     * Admin alone cannot grant without RP authority / explicit signature.
     * @param array<string,mixed> $esignInput signature_id, phrase, password, mfa_code
     * @return array{ok:bool,message:string,id?:int}
     */
    public static function grant(int $delegateUserId, string $endsOn, string $reason, int $daysMax = 30, array $esignInput = []): array
    {
        $reason = trim($reason);
        if ($delegateUserId <= 0) {
            return ['ok' => false, 'message' => 'Delegate user is required.'];
        }
        if (strlen($reason) < 10) {
            return ['ok' => false, 'message' => 'Reason must be at least 10 characters.'];
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endsOn)) {
            return ['ok' => false, 'message' => 'End date must be YYYY-MM-DD.'];
        }
        $max = date('Y-m-d', strtotime('+' . max(1, $daysMax) . ' days'));
        if ($endsOn > $max) {
            return ['ok' => false, 'message' => 'Delegation cannot exceed ' . $daysMax . ' days from today.'];
        }
        if ($endsOn < date('Y-m-d')) {
            return ['ok' => false, 'message' => 'End date cannot be in the past.'];
        }
        $delegator = (int)Session::get('user_id');
        if ($delegator <= 0 || $delegator === $delegateUserId) {
            return ['ok' => false, 'message' => 'Invalid delegator.'];
        }
        // Admin alone is not sufficient — must be RP/Deputy RP or have active RP delegation
        if (!Auth::hasRpAuthority(false)) {
            return ['ok' => false, 'message' => 'Only RP / Deputy RP (or active RP delegate) may grant RP delegation. Admin role alone is not sufficient.'];
        }

        $payload = [
            'delegator_user_id' => $delegator,
            'delegate_user_id' => $delegateUserId,
            'authority' => 'rp',
            'starts_on' => date('Y-m-d'),
            'ends_on' => $endsOn,
            'reason' => $reason,
        ];
        $auth = EsignService::authenticate(array_merge($esignInput, [
            'record_type' => 'authority_delegation',
            'record_id' => $delegateUserId,
            'approval_context' => 'Grant temporary RP authority until ' . $endsOn,
            'meaning' => 'approved',
            'notes' => $reason,
            'canonical_payload' => $payload,
            'defer_write' => true,
        ]), true);
        if (!$auth['ok']) {
            return ['ok' => false, 'message' => implode(' ', array_values($auth['errors']))];
        }

        try {
            $db = Database::connection();
            $owned = !$db->inTransaction();
            if ($owned) {
                $db->beginTransaction();
            }
            $exists = $db->prepare('SELECT id FROM users WHERE id=?');
            $exists->execute([$delegateUserId]);
            if (!$exists->fetchColumn()) {
                if ($owned) {
                    $db->rollBack();
                }
                return ['ok' => false, 'message' => 'Delegate user not found.'];
            }
            $fin = EsignService::finalizeDeferred($auth, $payload);
            if (empty($fin['ok'])) {
                if ($owned) {
                    $db->rollBack();
                }
                return ['ok' => false, 'message' => implode(' ', array_values($fin['errors'] ?? ['Signature failed.']))];
            }
            $approvalId = (int)($fin['approval_id'] ?? 0);
            try {
                $stmt = $db->prepare(
                    "INSERT INTO authority_delegations
                      (delegator_user_id, delegate_user_id, authority, starts_on, ends_on, reason, status, approval_signature_id)
                     VALUES (?,?,?,?,?,?, 'active', ?)"
                );
                $stmt->execute([$delegator, $delegateUserId, 'rp', date('Y-m-d'), $endsOn, $reason, $approvalId ?: null]);
            } catch (\Throwable $e) {
                $stmt = $db->prepare(
                    "INSERT INTO authority_delegations
                      (delegator_user_id, delegate_user_id, authority, starts_on, ends_on, reason, status)
                     VALUES (?,?,?,?,?,?, 'active')"
                );
                $stmt->execute([$delegator, $delegateUserId, 'rp', date('Y-m-d'), $endsOn, $reason]);
            }
            $id = (int)$db->lastInsertId();
            if ($owned) {
                $db->commit();
            }
            AuditService::record('CREATE', 'Authority', 'Temporary RP delegation granted (e-signed)', [
                'record_id' => $id,
                'record_type' => 'authority_delegation',
                'new_values' => [
                    'delegate_user_id' => $delegateUserId,
                    'ends_on' => $endsOn,
                    'reason' => $reason,
                    'approval_signature_id' => $approvalId,
                ],
                'severity' => 'critical',
            ]);
            return ['ok' => true, 'message' => 'Delegation granted.', 'id' => $id];
        } catch (\Throwable $e) {
            try {
                if (Database::connection()->inTransaction()) {
                    Database::connection()->rollBack();
                }
            } catch (\Throwable $e2) {
            }
            return ['ok' => false, 'message' => 'Could not grant delegation: ' . $e->getMessage()];
        }
    }

    public static function revoke(int $id): array
    {
        if (!Auth::hasRpAuthority(true)) {
            return ['ok' => false, 'message' => 'Not authorised.'];
        }
        try {
            $db = Database::connection();
            $stmt = $db->prepare(
                "UPDATE authority_delegations SET status='revoked', revoked_at=NOW()
                 WHERE id=? AND status='active'"
            );
            $stmt->execute([$id]);
            if ($stmt->rowCount() < 1) {
                return ['ok' => false, 'message' => 'Delegation not found or already inactive.'];
            }
            AuditService::record('VOID', 'Authority', 'Temporary RP delegation revoked', [
                'record_id' => $id,
                'record_type' => 'authority_delegation',
                'severity' => 'warning',
            ]);
            return ['ok' => true, 'message' => 'Delegation revoked.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /** Expire stale rows (idempotent). */
    public static function expireStale(): int
    {
        try {
            $n = Database::connection()->exec(
                "UPDATE authority_delegations SET status='expired'
                 WHERE status='active' AND ends_on < CURDATE()"
            );
            return (int)$n;
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
