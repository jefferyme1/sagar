<?php
namespace App\Helpers;

use App\Core\Database;
use App\Core\Session;

/**
 * Auth - RBAC permission lookups (module_slug -> can_view/create/edit/delete + extended authority flags).
 *
 * Admin does NOT auto-pass regulated actions (approve/release/sign/override):
 * those require an explicit permission flag and/or active RP authority
 * (rp / deputy_rp / dated RP delegation) — Commercial Pilot directive §3.1.
 *
 * Extended actions never fall back to CRUD when extended columns exist.
 *
 * Site scope (Phase 1h): membership via user_site_assignments controls which
 * site-linked records non-admins can see. Admins are unscoped for site lists.
 */
class Auth
{
    private static array $permCache = [];
    private static ?array $siteIdCache = null;
    private static ?bool $extendedPermCols = null;

    /** @var list<string> */
    private const PERM_ACTIONS = [
        'view', 'create', 'edit', 'delete',
        'submit', 'approve', 'release', 'sign', 'void', 'export', 'override',
    ];

    /**
     * Actions where admin role alone is insufficient (Admin ≠ RP).
     * @var list<string>
     */
    private const REGULATED_ACTIONS = ['approve', 'release', 'sign', 'override'];

    /**
     * Extended flags that must never silently map to CRUD when schema supports them.
     * @var list<string>
     */
    private const EXTENDED_ACTIONS = [
        'submit', 'approve', 'release', 'sign', 'void', 'export', 'override',
    ];

    public static function hasAccess(string $moduleSlug, string $action = 'view'): bool
    {
        if (!Session::has('user_id')) {
            return false;
        }

        $action = strtolower(trim($action));
        // Synonyms used in controllers / directive language
        if ($action === 'download') {
            $action = 'export';
        }
        if ($action === 'witness') {
            $action = 'sign';
        }
        if ($action === 'review' || $action === 'reject') {
            $action = 'approve';
        }
        if ($action === 'reopen') {
            $action = 'edit';
        }
        if ($action === 'administer') {
            return Session::get('user_role') === 'admin';
        }

        $isAdmin = Session::get('user_role') === 'admin';
        $isRegulated = in_array($action, self::REGULATED_ACTIONS, true);

        // Admin soft-bypass only for non-regulated CRUD/ops actions
        if ($isAdmin && !$isRegulated) {
            return true;
        }

        // Explicit permission row (admins are evaluated here for regulated actions)
        $key = Session::get('user_id') . ':' . $moduleSlug;
        if (!isset(self::$permCache[$key])) {
            self::$permCache[$key] = self::loadPermissionRow(
                (int)Session::get('user_id'),
                $moduleSlug
            );
        }
        $row = self::$permCache[$key];
        $col = 'can_' . $action;

        if (array_key_exists($col, $row) && (bool)$row[$col]) {
            return true;
        }

        // RP / Deputy RP / active RP delegation may perform regulated actions
        // even if a seed row is incomplete (still prefer explicit flags).
        if ($isRegulated && self::hasRpAuthority(false)) {
            return true;
        }

        // Fail closed when extended columns exist — never map approve/release/sign
        // onto can_edit, etc.
        if (in_array($action, self::EXTENDED_ACTIONS, true)) {
            if (self::$extendedPermCols === true || array_key_exists($col, $row)) {
                return false;
            }
            // Pre-migration schema only: deny regulated; soft transitional map for milder flags
            if ($isRegulated) {
                return false;
            }
            $fallbackCol = match ($action) {
                'submit' => 'can_create',
                'void' => 'can_delete',
                'export' => 'can_view',
                default => null,
            };
            if ($fallbackCol !== null) {
                return (bool)($row[$fallbackCol] ?? false);
            }
            return false;
        }

        if (array_key_exists($col, $row)) {
            return (bool)$row[$col];
        }

        return false;
    }

    /** True when action is approve/release/sign/override (Admin ≠ automatic authority). */
    public static function isRegulatedAction(string $action): bool
    {
        $action = strtolower(trim($action));
        if ($action === 'witness') {
            $action = 'sign';
        }
        if ($action === 'review' || $action === 'reject') {
            $action = 'approve';
        }
        return in_array($action, self::REGULATED_ACTIONS, true);
    }

    /** @return array<string, int> */
    private static function defaultPermRow(): array
    {
        $row = [];
        foreach (self::PERM_ACTIONS as $action) {
            $row['can_' . $action] = 0;
        }
        return $row;
    }

    /** @return array<string, int> */
    private static function loadPermissionRow(int $userId, string $moduleSlug): array
    {
        $defaults = self::defaultPermRow();

        if (self::$extendedPermCols !== false) {
            try {
                $stmt = Database::connection()->prepare(
                    'SELECT can_view, can_create, can_edit, can_delete,
                            can_submit, can_approve, can_release, can_sign, can_void, can_export, can_override
                     FROM permissions WHERE user_id = ? AND module_slug = ?'
                );
                $stmt->execute([$userId, $moduleSlug]);
                self::$extendedPermCols = true;
                $row = $stmt->fetch();
                return $row ? array_merge($defaults, $row) : $defaults;
            } catch (\Throwable $e) {
                self::$extendedPermCols = false;
            }
        }

        $stmt = Database::connection()->prepare(
            'SELECT can_view, can_create, can_edit, can_delete FROM permissions WHERE user_id = ? AND module_slug = ?'
        );
        $stmt->execute([$userId, $moduleSlug]);
        $row = $stmt->fetch();
        if (!$row) {
            return ['can_view' => 0, 'can_create' => 0, 'can_edit' => 0, 'can_delete' => 0];
        }
        return $row;
    }

    /** Admins see all sites; others are limited to assigned sites. */
    public static function isSiteUnscoped(): bool
    {
        return Session::get('user_role') === 'admin';
    }

    /**
     * Active site IDs for the logged-in user (empty if none assigned).
     * Prefer session cache populated at login / switch / user edit.
     *
     * @return list<int>
     */
    public static function userSiteIds(): array
    {
        if (self::$siteIdCache !== null) {
            return self::$siteIdCache;
        }
        if (Session::has('user_site_ids') && is_array(Session::get('user_site_ids'))) {
            self::$siteIdCache = array_values(array_map('intval', Session::get('user_site_ids')));
            return self::$siteIdCache;
        }
        $userId = (int)Session::get('user_id', 0);
        if ($userId <= 0) {
            self::$siteIdCache = [];
            return [];
        }
        try {
            $stmt = Database::connection()->prepare(
                "SELECT site_id FROM user_site_assignments WHERE user_id=? AND status='active' ORDER BY is_primary DESC, id ASC"
            );
            $stmt->execute([$userId]);
            self::$siteIdCache = array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
        } catch (\Throwable $e) {
            self::$siteIdCache = [];
        }
        Session::set('user_site_ids', self::$siteIdCache);
        return self::$siteIdCache;
    }

    public static function primarySiteId(): ?int
    {
        if (Session::has('primary_site_id') && (int)Session::get('primary_site_id') > 0) {
            return (int)Session::get('primary_site_id');
        }
        $ids = self::userSiteIds();
        return $ids[0] ?? null;
    }

    /**
     * Site-scoped records require a positive site_id in the user's assignments.
     * Null/0 site_id is FAIL-CLOSED for non-admins (directive §3).
     * Only site-unscoped roles (admin) may access global / unassigned-site records.
     */
    public static function canAccessSite(?int $siteId): bool
    {
        if (!Session::has('user_id')) {
            return false;
        }
        if (self::isSiteUnscoped()) {
            return true;
        }
        if ($siteId === null || $siteId <= 0) {
            return false;
        }
        return in_array($siteId, self::userSiteIds(), true);
    }

    /** Explicit global / company-wide records (null site) — admins only unless later delegated. */
    public static function canAccessGlobalRecords(): bool
    {
        return self::isSiteUnscoped();
    }

    /**
     * RP operational authority: role rp/deputy_rp, or an active dated RP delegation.
     * Admins are included only when $includeAdmin is true (admin tooling / grant UI).
     * Trade Gate overrides must call with $includeAdmin=false.
     */
    public static function hasRpAuthority(bool $includeAdmin = false): bool
    {
        if (!Session::has('user_id')) {
            return false;
        }
        $role = (string)Session::get('user_role');
        if (in_array($role, ['rp', 'deputy_rp'], true)) {
            return true;
        }
        if ($includeAdmin && $role === 'admin') {
            return true;
        }
        return \App\Services\AuthorityDelegationService::hasActiveRpDelegation((int)Session::get('user_id'));
    }

    /**
     * SQL fragment + params for list filters.
     * Unscoped (admin): 1=1
     * No sites: deny all (0=1)
     * Otherwise: site_id IN (...) — null/0 rows are NOT included (fail-closed).
     *
     * @return array{sql:string,params:list<int>}
     */
    public static function siteScopeSql(string $columnSql): array
    {
        if (self::isSiteUnscoped()) {
            return ['sql' => '1=1', 'params' => []];
        }
        $ids = self::userSiteIds();
        if (!$ids) {
            return ['sql' => '0=1', 'params' => []];
        }
        $ph = implode(',', array_fill(0, count($ids), '?'));
        return ['sql' => "({$columnSql} IN ({$ph}))", 'params' => $ids];
    }

    /**
     * Whether the user may request the "All sites" list mode.
     * Admins: yes. Others: only if assigned to more than one site
     * (still scoped to their assignments via siteScopeSql).
     */
    public static function canListAllSites(): bool
    {
        if (self::isSiteUnscoped()) {
            return true;
        }
        return count(self::userSiteIds()) > 1;
    }

    /**
     * Resolve list page site filter from GET.
     * - Missing / blank → current sidebar (primary) site only.
     * - "all" → all sites the user is allowed to see (decline if not permitted).
     * - numeric id → that site only (decline if not permitted).
     *
     * @return array{site_id:?int,all_sites:bool,filter_value:string,denied:bool,message:?string}
     */
    public static function resolveListSiteFilter(?string $raw): array
    {
        $raw = $raw === null ? null : trim($raw);
        $primary = self::primarySiteId();

        // Default: focused sidebar site
        if ($raw === null || $raw === '') {
            return [
                'site_id' => $primary,
                'all_sites' => false,
                'filter_value' => $primary ? (string)$primary : '',
                'denied' => false,
                'message' => null,
            ];
        }

        if (strcasecmp($raw, 'all') === 0) {
            if (!self::canListAllSites()) {
                return [
                    'site_id' => $primary,
                    'all_sites' => false,
                    'filter_value' => $primary ? (string)$primary : '',
                    'denied' => true,
                    'message' => 'You do not have permission to view all sites. Showing your active site only.',
                ];
            }
            return [
                'site_id' => null,
                'all_sites' => true,
                'filter_value' => 'all',
                'denied' => false,
                'message' => null,
            ];
        }

        $sid = (int)$raw;
        if ($sid <= 0 || !self::canAccessSite($sid)) {
            return [
                'site_id' => $primary,
                'all_sites' => false,
                'filter_value' => $primary ? (string)$primary : '',
                'denied' => true,
                'message' => 'Site access denied. You are not assigned to that site.',
            ];
        }

        return [
            'site_id' => $sid,
            'all_sites' => false,
            'filter_value' => (string)$sid,
            'denied' => false,
            'message' => null,
        ];
    }

    /** Load / refresh site membership into session (call after login or assignment change). */
    public static function refreshSiteSession(int $userId): void
    {
        self::$siteIdCache = null;
        $ids = [];
        $primary = null;
        $names = [];
        try {
            $stmt = Database::connection()->prepare(
                "SELECT a.site_id, a.is_primary, sp.site_name, sp.site_code
                 FROM user_site_assignments a
                 JOIN site_profiles sp ON sp.id = a.site_id
                 WHERE a.user_id=? AND a.status='active'
                 ORDER BY a.is_primary DESC, sp.site_name"
            );
            $stmt->execute([$userId]);
            foreach ($stmt->fetchAll() as $r) {
                $sid = (int)$r['site_id'];
                $ids[] = $sid;
                $names[$sid] = trim(($r['site_code'] ? $r['site_code'] . ' — ' : '') . ($r['site_name'] ?? ''));
                if (!empty($r['is_primary']) && $primary === null) {
                    $primary = $sid;
                }
            }
        } catch (\Throwable $e) {
        }
        if ($primary === null && $ids) {
            $primary = $ids[0];
        }
        // Keep switcher selection if still valid
        $current = (int)Session::get('primary_site_id', 0);
        if ($current > 0 && in_array($current, $ids, true)) {
            $primary = $current;
        }
        Session::set('user_site_ids', $ids);
        Session::set('user_site_names', $names);
        Session::set('primary_site_id', $primary);
        self::$siteIdCache = $ids;
    }

    public static function switchPrimarySite(int $siteId): bool
    {
        if ($siteId <= 0) {
            return false;
        }
        if (self::isSiteUnscoped()) {
            // Admins may focus UI on a site without restricting queries
            Session::set('primary_site_id', $siteId);
            return true;
        }
        if (!in_array($siteId, self::userSiteIds(), true)) {
            return false;
        }
        Session::set('primary_site_id', $siteId);
        return true;
    }

    public static function clearCaches(): void
    {
        self::$permCache = [];
        self::$siteIdCache = null;
    }
}
