<?php
namespace App\Services;

/**
 * TOTP (RFC 6238) MFA — no external composer dependency.
 * Secrets stored base32 in users.mfa_secret when mfa_enabled=1.
 */
class MfaService
{
    public const STEPUP_SECONDS = 300;

    public static function frameworkOptional(): bool
    {
        $app = \App\Core\Config::get('app') ?? [];
        return !empty($app['mfa_optional_framework']);
    }

    public static function forceForRoles(): array
    {
        $app = \App\Core\Config::get('app') ?? [];
        $roles = $app['mfa_force_roles'] ?? ['rp', 'deputy_rp', 'admin'];
        return is_array($roles) ? $roles : ['rp', 'deputy_rp', 'admin'];
    }

    public static function generateSecret(int $bytes = 20): string
    {
        return self::base32Encode(random_bytes($bytes));
    }

    public static function defaultIssuer(): string
    {
        try {
            return OrganisationConfig::portalTitle();
        } catch (\Throwable $e) {
            return 'GDP Portal';
        }
    }

    public static function provisioningUri(string $secret, string $accountEmail, ?string $issuer = null): string
    {
        if ($issuer === null || $issuer === '') {
            $issuer = self::defaultIssuer();
        }
        $label = rawurlencode($issuer . ':' . $accountEmail);
        $q = http_build_query([
            'secret' => $secret,
            'issuer' => $issuer,
            'algorithm' => 'SHA1',
            'digits' => 6,
            'period' => 30,
        ]);
        return 'otpauth://totp/' . $label . '?' . $q;
    }

    public static function verifyCode(string $secret, string $code, int $window = 1): bool
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';
        if (!preg_match('/^\d{6}$/', $code)) {
            return false;
        }
        $secretBin = self::base32Decode($secret);
        if ($secretBin === '') {
            return false;
        }
        $timeSlice = (int)floor(time() / 30);
        for ($i = -$window; $i <= $window; $i++) {
            if (hash_equals(self::hotp($secretBin, $timeSlice + $i), $code)) {
                return true;
            }
        }
        return false;
    }

    public static function userHasMfa(array $user): bool
    {
        return !empty($user['mfa_enabled']) && !empty($user['mfa_secret']);
    }

    public static function userRequiresMfa(array $user): bool
    {
        if (self::userHasMfa($user)) {
            return true;
        }
        if (self::frameworkOptional()) {
            return false;
        }
        return in_array((string)($user['role'] ?? ''), self::forceForRoles(), true);
    }

    public static function markStepUp(): void
    {
        \App\Core\Session::set('_mfa_stepup_at', time());
    }

    public static function hasRecentStepUp(int $maxAge = self::STEPUP_SECONDS): bool
    {
        $at = (int)\App\Core\Session::get('_mfa_stepup_at', 0);
        return $at > 0 && (time() - $at) <= $maxAge;
    }

    /**
     * High-risk e-sign / override: when user has MFA enrolled, require TOTP
     * (or a step-up completed within STEPUP_SECONDS).
     *
     * @return array{ok:bool,message?:string}
     */
    public static function assertHighRiskStepUp(?string $codeFromPost = null): array
    {
        $uid = (int)\App\Core\Session::get('user_id', 0);
        if ($uid <= 0) {
            return ['ok' => false, 'message' => 'Not authenticated.'];
        }
        if (self::hasRecentStepUp()) {
            return ['ok' => true];
        }

        try {
            $stmt = \App\Core\Database::connection()->prepare(
                'SELECT mfa_enabled, mfa_secret FROM users WHERE id=? LIMIT 1'
            );
            $stmt->execute([$uid]);
            $row = $stmt->fetch() ?: [];
        } catch (\Throwable $e) {
            // Columns not migrated yet — do not block unrelated installs mid-upgrade.
            return ['ok' => true];
        }

        if (empty($row['mfa_enabled']) || empty($row['mfa_secret'])) {
            return [
                'ok' => false,
                'message' => 'MFA must be enrolled (Profile → Multi-factor authentication) before high-risk electronic approvals.',
            ];
        }

        $code = $codeFromPost ?? (string)($_POST['mfa_code'] ?? $_POST['totp_code'] ?? '');
        if ($code === '') {
            return ['ok' => false, 'message' => 'MFA code required for high-risk approval. Enter your authenticator code.'];
        }
        $throttleKey = 'mfa:' . $uid;
        $blocked = LoginThrottleService::assertAllowed($throttleKey, (string)($_SERVER['REMOTE_ADDR'] ?? ''));
        if ($blocked !== null) {
            return ['ok' => false, 'message' => $blocked];
        }
        if (!self::verifyCode((string)$row['mfa_secret'], $code)) {
            LoginThrottleService::recordFailure($throttleKey, (string)($_SERVER['REMOTE_ADDR'] ?? ''));
            return ['ok' => false, 'message' => 'Invalid MFA code.'];
        }
        LoginThrottleService::clear($throttleKey, (string)($_SERVER['REMOTE_ADDR'] ?? ''));
        self::markStepUp();
        return ['ok' => true];
    }

    private static function hotp(string $secretBin, int $counter): string
    {
        $binCounter = pack('N*', 0, $counter);
        $hash = hash_hmac('sha1', $binCounter, $secretBin, true);
        $offset = ord($hash[19]) & 0x0f;
        $truncated = (
            ((ord($hash[$offset]) & 0x7f) << 24)
            | ((ord($hash[$offset + 1]) & 0xff) << 16)
            | ((ord($hash[$offset + 2]) & 0xff) << 8)
            | (ord($hash[$offset + 3]) & 0xff)
        ) % 1000000;
        return str_pad((string)$truncated, 6, '0', STR_PAD_LEFT);
    }

    private static function base32Encode(string $data): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $binary = '';
        foreach (str_split($data) as $c) {
            $binary .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($binary, 5) as $chunk) {
            if (strlen($chunk) < 5) {
                $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            }
            $out .= $alphabet[bindec($chunk)];
        }
        return $out;
    }

    private static function base32Decode(string $b32): string
    {
        $b32 = strtoupper(preg_replace('/[^A-Z2-7]/', '', $b32) ?? '');
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $binary = '';
        for ($i = 0, $n = strlen($b32); $i < $n; $i++) {
            $val = strpos($alphabet, $b32[$i]);
            if ($val === false) {
                continue;
            }
            $binary .= str_pad(decbin($val), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($binary, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }
        return $out;
    }
}
