<?php
namespace App\Core;

/**
 * Base Controller
 * Provides auth/RBAC guards, CSRF helpers, flash messages, activity
 * logging and the view-rendering pipeline shared by every controller.
 */
abstract class Controller
{
    protected string $pageTitle = 'Dashboard';

    // ------------------------------------------------------------
    // Auth / RBAC
    // ------------------------------------------------------------

    protected function requireLogin(): void
    {
        if (!Session::has('user_id')) {
            $this->redirect('login');
        }

        // NOTE: Forced password-change and MFA-enrolment gates intentionally
        // disabled for this deployment (per client request). The session flags
        // below are still written/read for compatibility, but never redirect.
        // To restore: re-enable the two blocks that follow.
        if (false) {
            // Force password change after first login / seeded default credentials
            if ((int)Session::get('must_change_password', 0) === 1) {
                $route = (string)($_GET['route'] ?? '');
                $path  = trim((string)($_GET['_path'] ?? ''), '/');
                $allowed = in_array($route, ['profile', 'logout'], true)
                    || in_array($path, ['profile', 'logout'], true)
                    || $path === '' && $route === 'profile';
                if (!$allowed) {
                    Session::flash('flash_error', 'Please change your password before continuing.');
                    $this->redirect('profile');
                }
            }
            // MFA enroll gate — only when MFA is not optional and session still requires it.
            if ((int)Session::get('must_enroll_mfa', 0) === 1) {
                if (\App\Services\MfaService::frameworkOptional()) {
                    Session::set('must_enroll_mfa', 0);
                } else {
                    $route = (string)($_GET['route'] ?? '');
                    $path  = trim((string)($_GET['_path'] ?? ''), '/');
                    $allowed = in_array($route, ['profile', 'logout'], true)
                        || in_array($path, ['profile', 'logout'], true);
                    if (!$allowed) {
                        Session::flash('flash_error', 'Please enrol multi-factor authentication before continuing.');
                        $this->redirect('profile');
                    }
                }
            }
        }
    }

    protected function requireRp(): void
    {
        $this->requireLogin();
        // Admin role alone must not pass regulated RP gates; RP / deputy_rp /
        // active dated delegation may. Admin tooling uses requireRole('admin').
        if (!\App\Helpers\Auth::hasRpAuthority(false)) {
            Session::flash('flash_error', 'This action requires Responsible Person (RP) authority (role or active dated delegation).');
            $this->redirect('dashboard');
        }
    }

    /** @param string|array<int,string> $roles */
    protected function requireRole(string|array $roles): void
    {
        $this->requireLogin();
        $allowed = is_array($roles) ? $roles : [$roles];
        if (!in_array((string)Session::get('user_role'), $allowed, true)) {
            Session::flash('flash_error', 'You do not have permission to access that area.');
            $this->redirect('dashboard');
        }
    }

    protected function requireFeature(string $flag, string $label = 'This experimental feature'): void
    {
        $this->requireLogin();
        if (!\App\Services\FeatureFlags::enabled($flag)) {
            Session::flash('flash_error', $label . ' is disabled (feature flag OFF).');
            $this->redirect('dashboard');
        }
    }

    protected function hasAccess(string $moduleSlug, string $action = 'view'): bool
    {
        return \App\Helpers\Auth::hasAccess($moduleSlug, $action);
    }

    protected function requireAccess(string $moduleSlug, string $action = 'view'): void
    {
        $this->requireLogin();
        if (!$this->hasAccess($moduleSlug, $action)) {
            try {
                \App\Services\AuditService::record('PERMISSION_DENIED', 'Security', 'Module action denied', [
                    'severity' => 'warning',
                    'new_values' => ['module' => $moduleSlug, 'action' => $action],
                ]);
            } catch (\Throwable $e) {
            }
            Session::flash(
                'flash_error',
                'You do not have permission to ' . $action . ' on module "' . $moduleSlug . '". '
                . 'Regulated actions (approve/release/sign/override) require explicit permission and/or RP authority — Admin role alone is not sufficient.'
            );
            $this->redirect('dashboard');
        }
    }

    /** Require every listed action (e.g. release + sign for Dispatch release). */
    protected function requireAccessAll(string $moduleSlug, array $actions): void
    {
        foreach ($actions as $action) {
            $this->requireAccess($moduleSlug, (string)$action);
        }
    }

    /** Deny access when record site_id is outside the user's assigned sites (fail-closed for null). */
    protected function requireSiteAccess(?int $siteId, string $redirectRoute = 'dashboard'): void
    {
        if (!\App\Helpers\Auth::canAccessSite($siteId)) {
            try {
                \App\Services\AuditService::record('PERMISSION_DENIED', 'Security', 'Site access denied on record action', [
                    'severity' => 'critical',
                    'new_values' => ['site_id' => $siteId, 'route' => $redirectRoute],
                ]);
            } catch (\Throwable $e) {
            }
            Session::flash('flash_error', 'That record belongs to a site you are not assigned to (or has no controlled site scope).');
            $this->redirect($redirectRoute);
        }
    }

    /**
     * Full record gate: module action + site (or dual-site for transfers).
     * @param array|null $record
     */
    protected function requireRecordAccess(string $moduleSlug, string $action, ?array $record, string $redirectRoute = 'dashboard', array $opts = []): void
    {
        $this->requireLogin();
        try {
            \App\Services\RecordAuthorisationService::assert(array_merge([
                'module' => $moduleSlug,
                'action' => $action,
            ], $opts), $record);
        } catch (\RuntimeException $e) {
            Session::flash('flash_error', $e->getMessage());
            $this->redirect($redirectRoute);
        }
    }

    /** True if user may access any of the given site IDs. */
    protected function requireAnySiteAccess(array $siteIds, string $redirectRoute = 'dashboard'): void
    {
        $ok = false;
        foreach ($siteIds as $sid) {
            $sid = (int)$sid;
            if ($sid > 0 && \App\Helpers\Auth::canAccessSite($sid)) {
                $ok = true;
                break;
            }
        }
        if (!$ok && \App\Helpers\Auth::isSiteUnscoped()) {
            $ok = true;
        }
        if (!$ok) {
            Session::flash('flash_error', 'You are not assigned to any site linked to this record.');
            $this->redirect($redirectRoute);
        }
    }

    // ------------------------------------------------------------
    // CSRF
    // ------------------------------------------------------------

    protected function csrfToken(): string
    {
        if (!Session::has('csrf_token')) {
            Session::set('csrf_token', bin2hex(random_bytes(32)));
        }
        return Session::get('csrf_token');
    }

    protected function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . $this->csrfToken() . '">';
    }

    protected function verifyCsrf(): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!hash_equals($this->csrfToken(), $token)) {
            Session::flash('flash_error', 'Invalid request token. Please try again.');
            $ref = $_SERVER['HTTP_REFERER'] ?? Url::to('dashboard');
            header('Location: ' . $ref);
            exit;
        }
    }

    // ------------------------------------------------------------
    // Redirect / routing helpers
    // ------------------------------------------------------------

    protected function redirect(string $route, array $query = []): void
    {
        header('Location: ' . Url::to($route, $query));
        exit;
    }

    // ------------------------------------------------------------
    // Activity logging (delegates to Helpers\ActivityLog)
    // ------------------------------------------------------------

    protected function logActivity(string $action, string $module, string $description, array $options = []): void
    {
        \App\Helpers\ActivityLog::log($action, $module, $description, $options);
    }

    /**
     * Handle POST evidence_action=attach on a GDP record view.
     * Returns true if the request was an evidence attach (and redirected).
     */
    protected function handleEvidenceAttach(string $recordType, int $recordId, string $redirectRoute, string $recordLabel = ''): bool
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['evidence_action'] ?? '') !== 'attach') {
            return false;
        }
        $this->verifyCsrf();
        $this->requireAccess('evidence_attachments', 'create');
        $result = \App\Services\EvidenceService::attachFromUpload(
            $recordType,
            $recordId,
            trim($_POST['evidence_title'] ?? ''),
            trim($_POST['evidence_category'] ?? 'evidence'),
            trim($_POST['evidence_notes'] ?? ''),
            (int)Session::get('user_id')
        );
        if ($result['ok']) {
            $this->logActivity('CREATE', 'Evidence Attachments', 'Attached evidence to ' . ($recordLabel ?: "{$recordType} #{$recordId}"), [
                'record_id' => $result['id'],
                'record_type' => 'evidence_attachment',
                'retention_flag' => 1,
            ]);
            Session::flash('flash_success', 'Evidence attached.');
        } else {
            Session::flash('flash_error', $result['error'] ?? 'Attach failed.');
        }
        $this->redirect($redirectRoute, ['id' => $recordId]);
        return true;
    }

    /** View-data keys for the shared evidence_panel partial. */
    protected function evidencePanelData(string $recordType, int $recordId): array
    {
        return [
            'evidenceItems' => \App\Services\EvidenceService::forRecord($recordType, $recordId),
            'evidenceRecordType' => $recordType,
            'evidenceRecordId' => $recordId,
            'evidenceCanUpload' => $this->hasAccess('evidence_attachments', 'create'),
        ];
    }

    /** View-data keys for the shared workflow_tasks_panel partial. */
    protected function workflowTasksPanelData(string $recordType, int $recordId): array
    {
        try {
            $items = (new \App\Models\WorkflowTask())->forRecord($recordType, $recordId);
        } catch (\Throwable $e) {
            $items = [];
        }
        return [
            'workflowTaskItems' => $items,
            'workflowTaskRecordType' => $recordType,
            'workflowTaskRecordId' => $recordId,
            'workflowTaskCanCreate' => $this->hasAccess('workflow_tasks', 'create'),
        ];
    }

    // ------------------------------------------------------------
    // View rendering
    // ------------------------------------------------------------

    /**
     * Render a view file with layout (header/footer) wrapped around it.
     * $view is a path relative to app/Views, without extension,
     * e.g. "suppliers/index".
     */
    protected function render(string $view, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        $pageTitle  = $data['pageTitle']  ?? $this->pageTitle;
        $breadcrumb = $data['breadcrumb'] ?? null;

        $viewFile = dirname(__DIR__) . '/Views/' . $view . '.php';
        if (!file_exists($viewFile)) {
            throw new \RuntimeException("View not found: {$view}");
        }

        require dirname(__DIR__) . '/Views/layout/header.php';
        require $viewFile;
        require dirname(__DIR__) . '/Views/layout/footer.php';
    }

    /**
     * Render a "bare" view with no layout (printable pages, etc).
     */
    protected function renderBare(string $view, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        $viewFile = dirname(__DIR__) . '/Views/' . $view . '.php';
        if (!file_exists($viewFile)) {
            throw new \RuntimeException("View not found: {$view}");
        }
        require $viewFile;
    }

    protected function json(array $data): void
    {
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    /**
     * Handle POST void_id + void_reason for GDP-critical records (Master Spec §2).
     * Returns true if a void POST was processed (caller should redirect).
     */
    protected function processVoidPost(
        string $moduleSlug,
        string $table,
        string $moduleLabel,
        string $recordType,
        string $refColumn,
        string $redirectRoute,
        string $statusColumn = 'status'
    ): bool {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['void_id'])) {
            return false;
        }
        $this->verifyCsrf();
        $this->requireAccess($moduleSlug, 'void');
        $id = (int)$_POST['void_id'];
        $reason = trim((string)($_POST['void_reason'] ?? ''));
        $db = Database::connection();
        $stmt = $db->prepare("SELECT * FROM `{$table}` WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$row) {
            Session::flash('flash_error', 'Record not found.');
            $this->redirect($redirectRoute);
        }
        try {
            \App\Services\RecordAuthorisationService::assert([
                'module' => $moduleSlug,
                'action' => 'void',
                'dual_site' => isset($row['from_site_id']) || isset($row['to_site_id']),
            ], $row);
        } catch (\RuntimeException $e) {
            Session::flash('flash_error', $e->getMessage());
            $this->redirect($redirectRoute);
        }
        $ref = (string)($row[$refColumn] ?? ('#' . $id));
        $result = \App\Services\SoftLifecycle::void($table, $id, $reason, $moduleLabel, $recordType, $ref, null, $statusColumn);
        if ($result['ok']) {
            Session::flash('flash_success', "{$moduleLabel} {$ref} voided. Record retained for audit.");
        } else {
            Session::flash('flash_error', $result['message']);
        }
        $this->redirect($redirectRoute);
        return true;
    }
}
