<?php
namespace App\Services;

use App\Core\Session;
use App\Helpers\Auth;
use RuntimeException;

/**
 * Record-level authorisation for GDP modules (directive §3).
 * Module ACL alone is not enough — site, action and status must also match.
 */
class RecordAuthorisationService
{
    public const GLOBAL_SCOPE = 'global';
    public const SITE_SCOPE = 'site';

    /**
     * @param array|null $record Must include site_id when site-scoped; optional from_site_id/to_site_id for transfers
     * @param array{
     *   module:string,
     *   action?:string,
     *   allow_global?:bool,
     *   dual_site?:bool,
     *   site_keys?:list<string>
     * } $opts
     * @throws RuntimeException when denied
     */
    public static function assert(array $opts, ?array $record = null): void
    {
        $module = (string)($opts['module'] ?? '');
        $action = (string)($opts['action'] ?? 'view');
        if ($module === '') {
            throw new RuntimeException('Authorisation module is required.');
        }
        if (!Session::has('user_id')) {
            throw new RuntimeException('Authentication required.');
        }
        if (!Auth::hasAccess($module, $action)) {
            self::auditDenied($module, $action, $record, 'module_permission');
            throw new RuntimeException('You do not have permission for this action.');
        }
        if ($record === null) {
            return;
        }

        $dual = !empty($opts['dual_site']);
        $keys = $opts['site_keys'] ?? ($dual ? ['from_site_id', 'to_site_id', 'site_id'] : ['site_id']);
        $siteIds = [];
        foreach ($keys as $k) {
            if (array_key_exists($k, $record) && $record[$k] !== null && $record[$k] !== '') {
                $siteIds[] = (int)$record[$k];
            }
        }
        $siteIds = array_values(array_unique(array_filter($siteIds, static fn($v) => $v > 0)));

        $allowGlobal = (bool)($opts['allow_global'] ?? false);
        if ($siteIds === []) {
            // Explicit global only when allowed and user may see global records.
            if ($allowGlobal && Auth::canAccessGlobalRecords()) {
                return;
            }
            self::auditDenied($module, $action, $record, 'null_site_fail_closed');
            throw new RuntimeException('This record has no assigned site and is not in global scope.');
        }

        if ($dual) {
            foreach ($siteIds as $sid) {
                if (Auth::canAccessSite($sid)) {
                    return;
                }
            }
            self::auditDenied($module, $action, $record, 'dual_site_denied');
            throw new RuntimeException('That transfer involves a site you are not assigned to.');
        }

        $siteId = $siteIds[0];
        if (!Auth::canAccessSite($siteId)) {
            self::auditDenied($module, $action, $record, 'site_denied');
            throw new RuntimeException('That record belongs to a site you are not assigned to.');
        }
    }

    public static function allowed(array $opts, ?array $record = null): bool
    {
        try {
            self::assert($opts, $record);
            return true;
        } catch (RuntimeException $e) {
            return false;
        }
    }

    private static function auditDenied(string $module, string $action, ?array $record, string $reason): void
    {
        try {
            AuditService::record('PERMISSION_DENIED', $module, "Record authorisation denied ({$reason})", [
                'severity' => 'critical',
                'record_id' => isset($record['id']) ? (int)$record['id'] : null,
                'record_type' => $module,
                'new_values' => [
                    'action' => $action,
                    'reason' => $reason,
                    'site_id' => $record['site_id'] ?? null,
                    'from_site_id' => $record['from_site_id'] ?? null,
                    'to_site_id' => $record['to_site_id'] ?? null,
                ],
            ]);
        } catch (\Throwable $e) {
            // Never mask the denial because audit failed — still throw at caller.
        }
    }
}
