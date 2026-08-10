<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Models\Permission;
use App\Models\User;

class UserController extends Controller
{
    /** @return list<string> */
    private function allowedRoles(): array
    {
        return array_keys(User::ROLES);
    }

    private function savePostedPermissions(int $userId): void
    {
        if (($userId <= 0) || empty($_POST['perms']) || !is_array($_POST['perms'])) {
            return;
        }
        try {
            $pm = new Permission();
            $pm->ensureExpectedModules();
            $pm->saveForUser($userId, $pm->editableModuleSlugs(), $_POST['perms']);
        } catch (\Throwable $e) {
        }
    }

    private function modulesForForm(): array
    {
        try {
            $pm = new Permission();
            $pm->ensureExpectedModules();
            return $pm->allModules();
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function permsForUser(int $userId): array
    {
        try {
            return (new Permission())->forUser($userId);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function indexAction(): void
    {
        $this->requireRole('admin');
        $db = Database::connection();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled. Use Void with a mandatory reason.');
            $this->redirect('users');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $voidId = (int)$_POST['void_id'];
            $reason = trim((string)($_POST['void_reason'] ?? ''));

            if ($voidId === (int)Session::get('user_id')) {
                Session::flash('flash_error', 'You cannot void your own account.');
            } else {
                $nameStmt = $db->prepare('SELECT name, email, status FROM users WHERE id = ?');
                $nameStmt->execute([$voidId]);
                $u = $nameStmt->fetch();
                if (!$u) {
                    Session::flash('flash_error', 'User not found.');
                } elseif (($u['status'] ?? '') === 'void') {
                    Session::flash('flash_error', 'User is already void.');
                } else {
                    $result = \App\Services\SoftLifecycle::void(
                        'users',
                        $voidId,
                        $reason,
                        'Users',
                        'user',
                        $u['email'] ?: $u['name']
                    );
                    if ($result['ok']) {
                        Session::flash('flash_success', "User '{$u['name']}' voided. Account retained for audit.");
                    } else {
                        Session::flash('flash_error', $result['message']);
                    }
                }
            }
            $this->redirect('users');
        }

        $page    = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;

        $model  = new User();
        $result = $model->paginate($page, $perPage);
        $pag    = paginate($result['total'], $perPage, $page, '');

        $this->render('users/index', [
            'pageTitle'  => 'User Management',
            'breadcrumb' => [['label' => 'Admin'], ['label' => 'Users']],
            'users'      => $result['rows'],
            'total'      => $result['total'],
            'pag'        => $pag,
            'page'       => $page,
            'perPage'    => $perPage,
        ]);
    }

    public function addAction(): void
    {
        $this->requireRole('admin');
        $errors = [];

        $d = [
            'name'     => '',
            'email'    => '',
            'password' => '',
            'role'     => 'staff',
            'status'   => 'active',
            'inspector_access_until' => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();

            foreach (array_keys($d) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }

            if (empty($d['name']))     $errors['name']     = 'Full name is required.';
            if (empty($d['email']))    $errors['email']    = 'Email address is required.';
            elseif (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Please enter a valid email address.';
            if (empty($d['password'])) $errors['password'] = 'Password is required.';
            elseif (strlen($d['password']) < 8) $errors['password'] = 'Password must be at least 8 characters.';
            elseif (!preg_match('/[A-Z]/', $d['password'])) $errors['password'] = 'Password must contain at least one uppercase letter.';
            elseif (!preg_match('/[0-9]/', $d['password'])) $errors['password'] = 'Password must contain at least one number.';

            if (!in_array($d['role'], $this->allowedRoles(), true)) {
                $d['role'] = 'staff';
            }
            if (!isset(User::CREATE_STATUSES[$d['status'] ?? ''])) {
                $errors['status'] = 'New users must start as Active or Inactive.';
                $d['status'] = 'active';
            }
            if ($d['inspector_access_until'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['inspector_access_until'])) {
                $errors['inspector_access_until'] = 'Use a valid date (YYYY-MM-DD).';
            }
            if ($d['role'] !== 'inspector') {
                $d['inspector_access_until'] = '';
            }

            $model = new User();

            if (empty($errors['email']) && $model->emailExists($d['email'])) {
                $errors['email'] = 'This email address is already registered.';
            }

            if (empty($errors)) {
                $hashed = password_hash($d['password'], PASSWORD_BCRYPT, ['cost' => 12]);
                $newId  = $model->create([
                    'name'     => $d['name'],
                    'email'    => $d['email'],
                    'password' => $hashed,
                    'role'     => $d['role'],
                    'status'   => $d['status'],
                    'inspector_access_until' => $d['inspector_access_until'] ?: null,
                ]);
                try {
                    \App\Services\PermissionSeeder::seedForUser($newId, $d['role']);
                } catch (\Throwable $e) {
                }
                $this->savePostedPermissions($newId);
                $siteRows = [];
                $postedSites = $_POST['site_id'] ?? [];
                $postedRoles = $_POST['role_at_site'] ?? [];
                $postedPrimary = (int)($_POST['primary_site_id'] ?? 0);
                if (is_array($postedSites)) {
                    foreach ($postedSites as $i => $sid) {
                        $sid = (int)$sid;
                        if ($sid <= 0) {
                            continue;
                        }
                        $siteRows[] = [
                            'site_id' => $sid,
                            'role_at_site' => $postedRoles[$i] ?? $d['role'],
                            'is_primary' => $postedPrimary === $sid ? 1 : 0,
                        ];
                    }
                }
                try {
                    (new \App\Models\UserSiteAssignment())->syncForUser($newId, $siteRows, (int)Session::get('user_id'));
                } catch (\Throwable $e) {
                }
                $this->logActivity('CREATE', 'Users', "Created user: {$d['name']} ({$d['email']}) role={$d['role']} (ID {$newId})");
                Session::flash('flash_success', "User '{$d['name']}' has been created successfully.");
                $this->redirect('users');
            }
        }

        $sites = [];
        try {
            $sites = (new \App\Models\UserSiteAssignment())->siteProfiles();
        } catch (\Throwable $e) {
        }

        $this->render('users/add', [
            'pageTitle'  => 'Add User',
            'breadcrumb' => [['label' => 'Users', 'url' => \App\Core\Url::to('users')], ['label' => 'Add User']],
            'errors'     => $errors,
            'd'          => $d,
            'sites'      => $sites,
            'allowedStatuses' => array_keys(User::CREATE_STATUSES),
            'modules'    => $this->modulesForForm(),
            'currentPerms' => [],
        ]);
    }

    public function editAction(): void
    {
        $this->requireRole('admin');
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) {
            $this->redirect('users');
        }

        $model = new User();
        $user  = $model->find($id);
        if (!$user) {
            Session::flash('flash_error', 'User not found.');
            $this->redirect('users');
        }
        if (($user['status'] ?? '') === 'void') {
            Session::flash('flash_error', 'Cannot edit a voided user. Record retained for audit.');
            $this->redirect('users');
        }

        $isSelf = ((int)$id === (int)Session::get('user_id'));
        $errors = [];

        $d = [
            'name'     => $user['name'],
            'email'    => $user['email'],
            'password' => '',
            'role'     => $user['role'],
            'status'   => $user['status'],
            'inspector_access_until' => substr((string)($user['inspector_access_until'] ?? ''), 0, 10),
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            if ($isSelf) {
                Session::flash('flash_error', 'You cannot change your own account status.');
                $this->redirect('user_edit', ['id' => $id]);
            }
            $to = trim((string)$_POST['advance_status']);
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                $this->logActivity('UPDATE', 'Users', "Advanced user {$user['name']} {$result['from']} → {$result['to']}", [
                    'record_id' => $id,
                    'record_type' => 'user',
                    'old_values' => ['status' => $result['from']],
                    'new_values' => ['status' => $result['to']],
                    'retention_flag' => 1,
                ]);
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('user_edit', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['advance_status'])) {
            $this->verifyCsrf();

            $d['name']     = trim($_POST['name']     ?? '');
            $d['email']    = trim($_POST['email']    ?? '');
            $d['password'] = trim($_POST['password'] ?? '');
            $d['role']     = trim($_POST['role']     ?? '');
            $d['status']   = trim($_POST['status']   ?? '');
            $d['inspector_access_until'] = trim($_POST['inspector_access_until'] ?? '');

            if (empty($d['name']))  $errors['name']  = 'Full name is required.';
            if (empty($d['email'])) $errors['email'] = 'Email address is required.';
            elseif (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Please enter a valid email address.';

            if ($d['password'] !== '') {
                if (strlen($d['password']) < 8) $errors['password'] = 'Password must be at least 8 characters.';
                elseif (!preg_match('/[A-Z]/', $d['password'])) $errors['password'] = 'Password must contain at least one uppercase letter.';
                elseif (!preg_match('/[0-9]/', $d['password'])) $errors['password'] = 'Password must contain at least one number.';
            }

            if (!in_array($d['role'], $this->allowedRoles(), true)) {
                $d['role'] = $user['role'];
            }

            $newStatus = (string)($d['status'] ?? $user['status']);
            if ($isSelf) {
                $d['status'] = $user['status'];
            } elseif (!$model->isAllowedStatusChange((string)$user['status'], $newStatus, $user)) {
                $errors['status'] = 'Illegal status jump. Use Advance status.';
                $d['status'] = $user['status'];
            }

            if ($isSelf && $d['role'] !== $user['role']) {
                $errors['role'] = 'You cannot change your own role.';
                $d['role'] = $user['role'];
            }

            if ($d['inspector_access_until'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['inspector_access_until'])) {
                $errors['inspector_access_until'] = 'Use a valid date (YYYY-MM-DD).';
            }
            if ($d['role'] !== 'inspector') {
                $d['inspector_access_until'] = '';
            }

            if (empty($errors['email']) && $model->emailExists($d['email'], $id)) {
                $errors['email'] = 'This email address is already in use by another account.';
            }

            if (empty($errors)) {
                $update = [
                    'name'   => $d['name'],
                    'email'  => $d['email'],
                    'role'   => $d['role'],
                    'status' => $d['status'],
                ];
                try {
                    $col = Database::connection()->query(
                        "SELECT COUNT(*) FROM information_schema.COLUMNS
                         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'inspector_access_until'"
                    )->fetchColumn();
                    if ((int)$col > 0) {
                        $update['inspector_access_until'] = $d['inspector_access_until'] ?: null;
                    }
                } catch (\Throwable $e) {
                }
                if (($d['status'] ?? '') !== ($user['status'] ?? '')) {
                    try {
                        $col = Database::connection()->query(
                            "SELECT COUNT(*) FROM information_schema.COLUMNS
                             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'status_changed_at'"
                        )->fetchColumn();
                        if ((int)$col > 0) {
                            $update['status_changed_at'] = date('Y-m-d H:i:s');
                        }
                    } catch (\Throwable $e) {
                    }
                }
                if ($d['password'] !== '') {
                    $update['password'] = password_hash($d['password'], PASSWORD_BCRYPT, ['cost' => 12]);
                    $update['must_change_password'] = 1;
                }
                $model->update($id, $update);

                if ($d['role'] !== $user['role'] && $d['role'] !== 'admin') {
                    try {
                        \App\Services\PermissionSeeder::seedForUser($id, $d['role']);
                    } catch (\Throwable $e) {
                    }
                }
                if ($d['role'] !== 'admin') {
                    $this->savePostedPermissions($id);
                }

                $siteRows = [];
                $postedSites = $_POST['site_id'] ?? [];
                $postedRoles = $_POST['role_at_site'] ?? [];
                $postedPrimary = (int)($_POST['primary_site_id'] ?? 0);
                if (is_array($postedSites)) {
                    foreach ($postedSites as $i => $sid) {
                        $sid = (int)$sid;
                        if ($sid <= 0) {
                            continue;
                        }
                        $siteRows[] = [
                            'site_id' => $sid,
                            'role_at_site' => $postedRoles[$i] ?? $d['role'],
                            'is_primary' => $postedPrimary === $sid ? 1 : 0,
                        ];
                    }
                }
                try {
                    (new \App\Models\UserSiteAssignment())->syncForUser($id, $siteRows, (int)Session::get('user_id'));
                } catch (\Throwable $e) {
                }

                $pwdNote = $d['password'] !== '' ? ', password changed' : '';
                $this->logActivity('UPDATE', 'Users', "Updated user: {$d['name']} ({$d['email']}) ID {$id}{$pwdNote}");
                Session::flash('flash_success', "User '{$d['name']}' has been updated.");

                if ($isSelf) {
                    Session::set('user_name', $d['name']);
                    Session::set('user_email', $d['email']);
                    \App\Helpers\Auth::refreshSiteSession($id);
                }

                $this->redirect('users');
            }
        }

        $assignments = [];
        $sites = [];
        try {
            $usa = new \App\Models\UserSiteAssignment();
            $assignments = $usa->forUser($id);
            $sites = $usa->siteProfiles();
        } catch (\Throwable $e) {
        }

        $allowedStatuses = array_unique(array_merge(
            [(string)$user['status']],
            $model->allowedNextStatuses((string)$user['status'], $user)
        ));

        $this->render('users/edit', [
            'pageTitle'  => 'Edit User — ' . $user['name'],
            'breadcrumb' => [['label' => 'Users', 'url' => \App\Core\Url::to('users')], ['label' => 'Edit User']],
            'id'         => $id,
            'user'       => $user,
            'isSelf'     => $isSelf,
            'errors'     => $errors,
            'd'          => $d,
            'assignments'=> $assignments,
            'sites'      => $sites,
            'allowedStatuses' => $allowedStatuses,
            'nextStatuses' => $model->allowedNextStatuses((string)$user['status'], $user),
            'modules'    => $this->modulesForForm(),
            'currentPerms' => $this->permsForUser($id),
        ]);
    }
}
