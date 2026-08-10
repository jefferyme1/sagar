<?php
namespace App\Helpers;

final class SecretVault
{
    public static function available(): bool
    {
        return function_exists('sodium_crypto_secretbox') && self::key() !== null;
    }

    public static function encrypt(string $secret): array
    {
        $key = self::key();
        if ($key === null || !function_exists('sodium_crypto_secretbox')) {
            throw new \RuntimeException('Encrypted secret storage is unavailable. Start the portal once to initialise its protected key.');
        }
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return [
            'ciphertext' => base64_encode(sodium_crypto_secretbox($secret, $nonce, $key)),
            'nonce' => base64_encode($nonce),
            'fingerprint' => hash('sha256', $secret),
        ];
    }

    public static function decrypt(?string $ciphertext, ?string $nonce): ?string
    {
        if (!$ciphertext || !$nonce) return null;
        $key = self::key();
        if ($key === null || !function_exists('sodium_crypto_secretbox_open')) return null;
        $plain = sodium_crypto_secretbox_open(base64_decode($ciphertext, true), base64_decode($nonce, true), $key);
        return $plain === false ? null : $plain;
    }

    private static function key(): ?string
    {
        $encoded = trim((string)getenv('GDP_SECRET_KEY'));
        if ($encoded === '') {
            $path = (string)getenv('GDP_SECRET_KEY_FILE');
            if ($path === '') {
                $home = getenv('HOME') ?: dirname(__DIR__, 3);
                $path = rtrim($home, '/') . '/gdp-portal-runtime/secret.key';
            }
            if (is_file($path) && is_readable($path)) $encoded = trim((string)file_get_contents($path));
        }
        if ($encoded === '') return null;
        $key = base64_decode($encoded, true);
        return is_string($key) && strlen($key) === SODIUM_CRYPTO_SECRETBOX_KEYBYTES ? $key : null;
    }
}
