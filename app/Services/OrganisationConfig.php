<?php
namespace App\Services;

use App\Core\Database;
use App\Core\Config;

/**
 * Tenant/org/product identity for single-tenant commercial installs.
 */
class OrganisationConfig
{
    private static ?array $orgCache = null;
    private static ?string $installCache = null;

    public static function installationId(): ?string
    {
        if (self::$installCache !== null) {
            return self::$installCache !== '' ? self::$installCache : null;
        }
        try {
            $id = Database::connection()->query(
                'SELECT installation_id FROM installations ORDER BY id ASC LIMIT 1'
            )->fetchColumn();
            self::$installCache = $id ? (string)$id : '';
            return self::$installCache !== '' ? self::$installCache : null;
        } catch (\Throwable $e) {
            self::$installCache = '';
            return null;
        }
    }

    public static function ensureInstallation(string $orgName = '', string $env = 'local'): string
    {
        $existing = self::installationId();
        if ($existing) {
            return $existing;
        }
        $uuid = self::uuid4();
        try {
            Database::connection()->prepare(
                'INSERT INTO installations (installation_id, customer_org_name, product_version, release_status, schema_floor, environment, build_date)
                 VALUES (?,?,?,?,?,?,?)'
            )->execute([
                $uuid,
                $orgName !== '' ? $orgName : 'Unconfigured organisation',
                self::productVersion(),
                'controlled_validation_candidate',
                287,
                $env,
                date('Y-m-d'),
            ]);
            self::$installCache = $uuid;
        } catch (\Throwable $e) {
            // Table may not exist pre-migration
        }
        return $uuid;
    }

    /** @return array<string,mixed> */
    public static function organisation(): array
    {
        if (self::$orgCache !== null) {
            return self::$orgCache;
        }
        $defaults = [
            'legal_name' => '',
            'trading_name' => '',
            'portal_title' => (string)(Config::get('app.name') ?: 'GDP Portal'),
            'timezone' => 'Europe/London',
            'currency' => 'GBP',
            'date_format' => 'd/m/Y',
            'wda_number' => '',
            'support_email' => '',
            'logo_path' => null,
        ];
        try {
            $row = Database::connection()->query('SELECT * FROM organisation_settings WHERE id=1')->fetch(\PDO::FETCH_ASSOC);
            self::$orgCache = $row ? array_merge($defaults, $row) : $defaults;
        } catch (\Throwable $e) {
            self::$orgCache = $defaults;
        }
        return self::$orgCache;
    }

    public static function portalTitle(): string
    {
        $o = self::organisation();
        $title = trim((string)($o['portal_title'] ?? ''));
        if ($title !== '') {
            return $title;
        }
        $trade = trim((string)($o['trading_name'] ?? ''));
        return $trade !== '' ? $trade . ' GDP Portal' : 'GDP Portal';
    }

    public static function displayOrgName(): string
    {
        $o = self::organisation();
        foreach (['trading_name', 'legal_name'] as $k) {
            $v = trim((string)($o[$k] ?? ''));
            if ($v !== '') {
                return $v;
            }
        }
        return self::portalTitle();
    }

    public static function productVersion(): string
    {
        $file = dirname(__DIR__, 2) . '/VERSION.txt';
        if (is_file($file)) {
            $txt = (string)file_get_contents($file);
            if (preg_match('/Release:\s*(\S+)/', $txt, $m)) {
                return $m[1];
            }
        }
        return '1.0.0-pilot';
    }

    /** @return array<string,mixed> */
    public static function releaseIdentity(): array
    {
        $install = null;
        try {
            $install = Database::connection()->query(
                'SELECT * FROM installations ORDER BY id ASC LIMIT 1'
            )->fetch(\PDO::FETCH_ASSOC) ?: null;
        } catch (\Throwable $e) {
        }
        return [
            'product_version' => $install['product_version'] ?? self::productVersion(),
            'source_commit' => $install['source_commit'] ?? null,
            'build_date' => $install['build_date'] ?? null,
            'schema_floor' => (int)($install['schema_floor'] ?? 287),
            'manifest_fingerprint' => $install['manifest_fingerprint'] ?? null,
            'environment' => $install['environment'] ?? (string)Config::get('app.env', 'local'),
            'customer_organisation' => $install['customer_org_name'] ?? self::displayOrgName(),
            'installation_id' => $install['installation_id'] ?? self::installationId(),
            'release_status' => $install['release_status'] ?? 'controlled_validation_candidate',
        ];
    }

    public static function saveOrganisation(array $data, int $userId = 0): void
    {
        $fields = [
            'legal_name', 'trading_name', 'registered_address', 'company_number', 'vat_number',
            'wda_number', 'portal_title', 'logo_path', 'favicon_path', 'support_email',
            'support_phone', 'timezone', 'currency', 'date_format', 'email_domain',
        ];
        $sets = [];
        $params = [];
        foreach ($fields as $f) {
            if (array_key_exists($f, $data)) {
                $sets[] = "{$f}=?";
                $params[] = $data[$f];
            }
        }
        if ($sets === []) {
            return;
        }
        $db = Database::connection();
        $db->prepare(
            'INSERT IGNORE INTO organisation_settings (id, legal_name, trading_name, portal_title) VALUES (1, \'\', \'\', \'GDP Portal\')'
        )->execute();
        $sets[] = 'updated_by=?';
        $params[] = $userId ?: null;
        $params[] = 1;
        $db->prepare(
            'UPDATE organisation_settings SET ' . implode(',', $sets) . ' WHERE id=?'
        )->execute($params);
        self::$orgCache = null;
    }

    private static function uuid4(): string
    {
        $d = random_bytes(16);
        $d[6] = chr((ord($d[6]) & 0x0f) | 0x40);
        $d[8] = chr((ord($d[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4));
    }
}
