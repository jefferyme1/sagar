<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Permission;
use App\Models\User;

class PermissionController extends Controller
{
    protected string $pageTitle = 'User Permissions';

    public function indexAction(): void
    {
        $this->requireRole('admin');

        $userModel       = new User();
        $permissionModel = new Permission();
        $permissionModel->ensureExpectedModules();

        $users   = $userModel->allNonAdminActive();
        $modules = $permissionModel->allModules();

        $selectedUserId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : ($users[0]['id'] ?? null);

        $currentPerms = [];
        $selectedUser = null;
        if ($selectedUserId) {
            $currentPerms = $permissionModel->forUser($selectedUserId);
            foreach ($users as $u) {
                if ((int)$u['id'] === (int)$selectedUserId) {
                    $selectedUser = $u;
                    break;
                }
            }
        }

        $this->render('permissions/index', [
            'pageTitle'      => $this->pageTitle,
            'breadcrumb'     => [['label' => 'Admin'], ['label' => 'Permissions']],
            'users'          => $users,
            'modules'        => $modules,
            'selectedUserId' => $selectedUserId,
            'selectedUser'   => $selectedUser,
            'currentPerms'   => $currentPerms,
        ]);
    }

    public function saveAction(): void
    {
        $this->requireRole('admin');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('permissions');
        }

        $this->verifyCsrf();

        $userId = (int)($_POST['user_id'] ?? 0);
        if (!$userId) {
            Session::flash('flash_error', 'Invalid user.');
            $this->redirect('permissions');
        }

        $userModel = new User();
        $user      = $userModel->find($userId);
        if (!$user || $user['role'] === 'admin') {
            Session::flash('flash_error', 'User not found or cannot edit admin permissions.');
            $this->redirect('permissions');
        }

        $permissionModel = new Permission();
        $permissionModel->ensureExpectedModules();
        $editableSlugs   = $permissionModel->editableModuleSlugs();
        $submitted       = $_POST['perms'] ?? [];

        try {
            $permissionModel->saveForUser($userId, $editableSlugs, $submitted);

            $this->logActivity('update', 'permissions', "Updated permissions for user: {$user['name']} (ID: {$userId})", [
                'record_id'   => $userId,
                'record_type' => 'user',
            ]);
            Session::flash('flash_success', "Permissions updated for {$user['name']} successfully.");
        } catch (\Exception $e) {
            Session::flash('flash_error', 'Error saving permissions: ' . $e->getMessage());
        }

        $this->redirect('permissions', ['user_id' => $userId]);
    }
}
