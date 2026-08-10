<?php
namespace App\Services;

use App\Core\Session;
use App\Models\ElectronicSignature;
use App\Models\User;

/**
 * GDP electronic signature authentication.
 * Requires: active owner signature profile + phrase + account password.
 * PIN alone is never sufficient. Free-text name alone is never sufficient.
 * Signatures are bound to a content hash + controlled meaning (directive §5).
 */
class EsignService
{
    /** Controlled signature meanings — free text is not accepted. */
    public const MEANINGS = [
        'authored' => 'Authored',
        'reviewed' => 'Reviewed',
        'verified' => 'Verified',
        'witnessed' => 'Witnessed',
        'approved' => 'Approved',
        'released' => 'Released',
        'rejected' => 'Rejected',
        'acknowledged' => 'Acknowledged',
        'closed' => 'Closed',
    ];

    /** Meanings that always require an explicit content/payload hash. */
    public const HIGH_RISK_MEANINGS = ['released', 'approved', 'verified', 'closed', 'rejected'];

    /**
     * Validate credentials and optionally write approval_signatures.
     *
     * @return array{ok:bool,errors:array<string,string>,approval_id?:int,signature_id?:int}
     */
    public static function authenticate(array $input, bool $record = true): array
    {
        $errors = [];
        $uid = (int)Session::get('user_id');
        if ($uid <= 0) {
            return ['ok' => false, 'errors' => ['password' => 'You must be signed in to apply an electronic signature.']];
        }

        $deferWrite = !empty($input['defer_write']);
        $willPersist = $record && !$deferWrite;
        $needsBind = $record || $deferWrite;

        $throttle = LoginThrottleService::assertAllowed('esign:' . $uid, (string)($_SERVER['REMOTE_ADDR'] ?? ''));
        if ($throttle !== null) {
            return ['ok' => false, 'errors' => ['password' => 'Signing temporarily locked after failed attempts. Try again later.']];
        }

        $sigId = (int)($input['signature_id'] ?? 0);
        $phrase = trim((string)($input['signature_phrase'] ?? ''));
        $password = (string)($input['password'] ?? $input['esign_password'] ?? '');

        $sigModel = new ElectronicSignature();
        $userModel = new User();

        if ($sigId <= 0) {
            $errors['signature_id'] = 'Signature profile is required. Password alone is not a valid GDP electronic signature.';
        } else {
            $sig = $sigModel->findSignature($sigId);
            if (!$sig || (int)$sig['user_id'] !== $uid) {
                $errors['signature_id'] = 'Signature profile must belong to you.';
            } elseif (($sig['status'] ?? '') !== 'active') {
                $errors['signature_id'] = 'Signature profile is not active.';
            } elseif ($phrase === '' || !$sigModel->verifyPhrase($sigId, $phrase)) {
                $errors['signature_phrase'] = 'Signature phrase is incorrect.';
                LoginThrottleService::recordFailure('esign:' . $uid, (string)($_SERVER['REMOTE_ADDR'] ?? ''));
            }
        }

        if ($password === '' || !$userModel->verifyPassword($uid, $password)) {
            $errors['password'] = 'Your account password is required to authenticate this electronic signature.';
            if ($password !== '') {
                LoginThrottleService::recordFailure('esign:' . $uid, (string)($_SERVER['REMOTE_ADDR'] ?? ''));
                AuditService::record('APPROVE_FAILED', 'Electronic Signatures', 'Failed e-signature authentication attempt', [
                    'severity' => 'warning',
                    'new_values' => [
                        'record_type' => $input['record_type'] ?? null,
                        'record_id' => $input['record_id'] ?? null,
                        'user_id' => $uid,
                    ],
                ]);
            }
        }

        $meaningCode = self::normaliseMeaning((string)($input['meaning'] ?? ''));
        if ($needsBind && $meaningCode !== null && in_array($meaningCode, self::HIGH_RISK_MEANINGS, true)) {
            $step = MfaService::assertHighRiskStepUp(
                isset($input['mfa_code']) ? (string)$input['mfa_code'] : null
            );
            if (!$step['ok']) {
                $errors['mfa_code'] = $step['message'] ?? 'MFA step-up required.';
            }
        }

        if ($needsBind) {
            if (trim((string)($input['approval_context'] ?? '')) === '') {
                $errors['approval_context'] = 'Approval context is required.';
            }
            if ($meaningCode === null) {
                $errors['meaning'] = 'Meaning must be one of: ' . implode(', ', array_keys(self::MEANINGS)) . '.';
            }
            if (trim((string)($input['record_type'] ?? '')) === '') {
                $errors['record_type'] = 'Record type is required.';
            }
        }

        $hash = trim((string)($input['content_hash'] ?? ''));
        $recordVersion = trim((string)($input['record_version'] ?? $input['version'] ?? ''));
        if ($needsBind && $meaningCode !== null) {
            $isHighRisk = in_array($meaningCode, self::HIGH_RISK_MEANINGS, true);
            $hasExplicitPayload = !empty($input['canonical_payload']);
            $hasExplicitHash = $hash !== '' && preg_match('/^[a-f0-9]{64}$/i', $hash);

            if ($isHighRisk && !$hasExplicitPayload && !$hasExplicitHash) {
                $errors['content_hash'] = 'High-risk signatures require an explicit content hash or canonical payload bind (auto-bind is not allowed).';
            } elseif ($hash === '' && !$hasExplicitPayload) {
                // Low-risk only: server-side minimum binding.
                $hash = self::bindHash([
                    'record_type' => $input['record_type'] ?? '',
                    'record_id' => $input['record_id'] ?? null,
                    'approval_context' => $input['approval_context'] ?? '',
                    'meaning' => $meaningCode,
                    'record_version' => $recordVersion,
                    'user_id' => $uid,
                ]);
            } elseif ($hash !== '' && !preg_match('/^[a-f0-9]{64}$/i', $hash)) {
                $errors['content_hash'] = 'Content hash must be a SHA-256 hex digest.';
            }
            if (!empty($input['canonical_payload'])) {
                $hash = self::hashCanonicalPayload($input['canonical_payload']);
            }
        }

        if ($errors) {
            return ['ok' => false, 'errors' => $errors];
        }

        if (!$willPersist) {
            LoginThrottleService::clear('esign:' . $uid, (string)($_SERVER['REMOTE_ADDR'] ?? ''));
            return [
                'ok' => true,
                'errors' => [],
                'deferred' => $deferWrite || !$record,
                'signature_id' => $sigId,
                'content_hash' => $hash,
                'meaning_code' => $meaningCode,
                'record_version' => $recordVersion !== '' ? $recordVersion : null,
                'approval_context' => trim((string)($input['approval_context'] ?? '')),
                'record_type' => trim((string)($input['record_type'] ?? '')),
                'record_id' => (int)($input['record_id'] ?? 0) ?: null,
                'notes' => trim((string)($input['notes'] ?? '')),
            ];
        }

        LoginThrottleService::clear('esign:' . $uid, (string)($_SERVER['REMOTE_ADDR'] ?? ''));

        return self::persistApprovalRow([
            'record_type' => trim((string)$input['record_type']),
            'record_id' => (int)($input['record_id'] ?? 0) ?: null,
            'approval_context' => trim((string)$input['approval_context']),
            'signature_id' => $sigId,
            'meaning_code' => $meaningCode,
            'content_hash' => $hash,
            'record_version' => $recordVersion !== '' ? $recordVersion : null,
            'notes' => trim((string)($input['notes'] ?? '')),
        ]);
    }

    /**
     * Persist a previously credential-verified deferred signature (call inside the same DB transaction
     * as the operational status change). Re-hashes livePayload and rejects if it differs.
     *
     * @param array $deferred Result of authenticate(..., defer_write) / authenticate(..., false) with bind fields
     * @param array|string $livePayload Canonical payload rebuilt under row lock
     * @return array{ok:bool,errors:array,approval_id?:int,content_hash?:string}
     */
    public static function finalizeDeferred(array $deferred, array|string $livePayload): array
    {
        if (empty($deferred['ok']) || empty($deferred['signature_id']) || empty($deferred['meaning_code'])) {
            return ['ok' => false, 'errors' => ['signature' => 'Deferred signature is incomplete.']];
        }
        $expected = (string)($deferred['content_hash'] ?? '');
        if ($expected === '') {
            return ['ok' => false, 'errors' => ['content_hash' => 'Deferred signature missing content hash.']];
        }
        try {
            self::assertHashMatches($livePayload, $expected);
        } catch (\RuntimeException $e) {
            return ['ok' => false, 'errors' => ['content_hash' => $e->getMessage()]];
        }
        return self::persistApprovalRow([
            'record_type' => (string)($deferred['record_type'] ?? ''),
            'record_id' => $deferred['record_id'] ?? null,
            'approval_context' => (string)($deferred['approval_context'] ?? ''),
            'signature_id' => (int)$deferred['signature_id'],
            'meaning_code' => (string)$deferred['meaning_code'],
            'content_hash' => $expected,
            'record_version' => $deferred['record_version'] ?? null,
            'notes' => (string)($deferred['notes'] ?? ''),
        ]);
    }

    /**
     * @param array{
     *   record_type:string,record_id:?int,approval_context:string,signature_id:int,
     *   meaning_code:string,content_hash:string,record_version?:?string,notes?:string
     * } $d
     * @return array{ok:bool,errors:array,approval_id?:int,signature_id?:int,content_hash?:string}
     */
    public static function persistApprovalRow(array $d): array
    {
        $uid = (int)Session::get('user_id');
        $role = (string)(Session::get('user_role') ?? '');
        $meaningCode = (string)$d['meaning_code'];
        $hash = (string)$d['content_hash'];
        $sigId = (int)$d['signature_id'];

        $approvalId = (new ElectronicSignature())->createApproval([
            'record_type' => $d['record_type'],
            'record_id' => $d['record_id'] ?? null,
            'approval_context' => $d['approval_context'],
            'user_id' => $uid,
            'signature_id' => $sigId,
            'meaning' => self::MEANINGS[$meaningCode] ?? $meaningCode,
            'meaning_code' => $meaningCode,
            'content_hash' => $hash,
            'record_version' => $d['record_version'] ?? null,
            'notes' => $d['notes'] ?? '',
            'role_at_signing' => $role,
        ], $uid);

        AuditService::approved(
            'Electronic Signatures',
            'GDP electronic approval recorded for ' . $d['record_type'] . ' #' . ($d['record_id'] ?? ''),
            $approvalId,
            'approval_signature',
            [
                'record_type' => $d['record_type'],
                'record_id' => $d['record_id'] ?? null,
                'approval_context' => $d['approval_context'],
                'meaning' => $meaningCode,
                'signature_id' => $sigId,
                'content_hash' => $hash,
                'record_version' => $d['record_version'] ?? null,
                'role_at_signing' => $role,
                'authenticated' => true,
            ]
        );

        return [
            'ok' => true,
            'errors' => [],
            'approval_id' => $approvalId,
            'signature_id' => $sigId,
            'content_hash' => $hash,
        ];
    }

    public static function profilesForCurrentUser(?string $purpose = 'approval'): array
    {
        $uid = (int)Session::get('user_id');
        if ($uid <= 0) {
            return [];
        }
        return (new ElectronicSignature())->activeForUser($uid, $purpose);
    }

    /** SHA-256 of canonical JSON (same encoding as authenticate bind). */
    public static function hashCanonicalPayload(array|string $payload): string
    {
        if (is_string($payload)) {
            return hash('sha256', $payload);
        }
        return hash('sha256', (string)json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        ));
    }

    /** @throws \RuntimeException when live content no longer matches the signed hash */
    public static function assertHashMatches(array|string $livePayload, string $expectedHash): void
    {
        $actual = self::hashCanonicalPayload($livePayload);
        if (!hash_equals(strtolower($expectedHash), strtolower($actual))) {
            throw new \RuntimeException(
                'Record changed after you reviewed it. The signature was not applied. Re-review and sign the latest version.'
            );
        }
    }

    /** SHA-256 of a canonical JSON payload. */
    public static function bindHash(array $payload): string
    {
        ksort($payload);
        return hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION));
    }

    public static function normaliseMeaning(string $raw): ?string
    {
        $raw = strtolower(trim($raw));
        if ($raw === '') {
            return null;
        }
        if (isset(self::MEANINGS[$raw])) {
            return $raw;
        }
        $aliases = [
            'author' => 'authored',
            'authorised' => 'approved',
            'authorize' => 'approved',
            'authorization' => 'approved',
            'approve' => 'approved',
            'approval' => 'approved',
            'review' => 'reviewed',
            'verify' => 'verified',
            'verification' => 'verified',
            'witness' => 'witnessed',
            'release' => 'released',
            'rp release' => 'released',
            'dispatch release' => 'released',
            'reject' => 'rejected',
            'acknowledge' => 'acknowledged',
            'acknowledgement' => 'acknowledged',
            'close' => 'closed',
            'closure' => 'closed',
        ];
        if (isset($aliases[$raw])) {
            return $aliases[$raw];
        }
        // Legacy free-text signature phrases — map by keyword (still stores controlled code).
        foreach ([
            'released' => ['release', 'dispatch', 'released'],
            'approved' => ['approv', 'authoris', 'authoriz'],
            'rejected' => ['reject'],
            'closed' => ['clos'],
            'reviewed' => ['review'],
            'verified' => ['verif'],
            'witnessed' => ['witness'],
            'acknowledged' => ['acknowledg', 'confirm'],
            'authored' => ['author'],
        ] as $code => $needles) {
            foreach ($needles as $n) {
                if (str_contains($raw, $n)) {
                    return $code;
                }
            }
        }
        return null;
    }
}
