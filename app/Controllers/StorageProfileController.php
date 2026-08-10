<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\StorageProfile;
use App\Services\AuditService;
use App\Services\SoftLifecycle;

class StorageProfileController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('storage_profiles', 'view');
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('storage_profiles', 'delete');
            $id = (int)$_POST['void_id'];
            $reason = trim((string)($_POST['void_reason'] ?? ''));
            $m = new StorageProfile();
            $row = $m->find($id);
            if (!$row) {
                Session::flash('flash_error', 'Profile not found.');
            } else {
                $result = SoftLifecycle::void(
                    'storage_profiles',
                    $id,
                    $reason,
                    'Storage Profiles',
                    'storage_profile',
                    $row['code'] ?? ('#' . $id)
                );
                if ($result['ok']) {
                    Session::flash('flash_success', "Profile '{$row['label']}' voided. Products retaining the link keep historical reference.");
                } else {
                    Session::flash('flash_error', $result['message']);
                }
            }
            $this->redirect('storage_profiles');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled for GDP records. Use Void with a mandatory reason.');
            $this->redirect('storage_profiles');
        }

        $m = new StorageProfile();
        $this->render('storage_profiles/index', [
            'pageTitle' => 'Storage Profiles',
            'breadcrumb' => [['label' => 'Products'], ['label' => 'Storage Profiles']],
            'rows' => $m->allWithUsage(),
        ]);
    }

    public function addAction(): void
    {
        $this->form();
    }

    public function editAction(): void
    {
        $this->form((int)($_GET['id'] ?? 0));
    }

    public function viewAction(): void
    {
        $this->requireAccess('storage_profiles', 'view');
        $m = new StorageProfile();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->find($id);
        if (!$row) {
            Session::flash('flash_error', 'Profile not found.');
            $this->redirect('storage_profiles');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->requireAccess('storage_profiles', 'edit');
            $this->verifyCsrf();
            $to = trim((string)$_POST['advance_status']);
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Storage Profiles',
                    "Advanced storage profile {$row['code']} {$result['from']} → {$result['to']}",
                    $id,
                    'storage_profile',
                    ['status' => $result['from']],
                    ['status' => $result['to']]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('storage_profile_view', ['id' => $id]);
        }

        $this->render('storage_profiles/view', [
            'pageTitle' => $row['label'],
            'breadcrumb' => [
                ['label' => 'Storage Profiles', 'url' => \App\Core\Url::to('storage_profiles')],
                ['label' => $row['label']],
            ],
            'row' => $row,
            'usage' => $m->usageCount($id),
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$row['status'], $row),
        ]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('storage_profiles', $id ? 'edit' : 'create');
        $m = new StorageProfile();
        $errors = [];
        $defaults = [
            'code' => '',
            'label' => '',
            'icon' => 'thermometer-half',
            'colour' => '#0d6efd',
            'min_temp_celsius' => '',
            'max_temp_celsius' => '',
            'alarm_low_celsius' => '',
            'alarm_high_celsius' => '',
            'special_instructions' => '',
            'source_reference' => '',
            'sort_order' => '0',
            'status' => 'active',
        ];
        $d = $id ? ($m->find($id) ?: []) : $defaults;
        if (!$d) {
            Session::flash('flash_error', 'Profile not found.');
            $this->redirect('storage_profiles');
        }
        $d = array_merge($defaults, $d);
        $old = $id ? $d : null;
        if (($d['status'] ?? '') === 'void') {
            Session::flash('flash_error', 'Cannot edit a voided storage profile.');
            $this->redirect('storage_profile_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($defaults) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['code'] = strtolower(preg_replace('/[^a-z0-9_]+/i', '_', $d['code']));
            if ($d['code'] === '') {
                $errors['code'] = 'Code required (e.g. refrigerated).';
            } elseif ($m->codeExists($d['code'], $id)) {
                $errors['code'] = 'Code already in use.';
            }
            if ($d['label'] === '') {
                $errors['label'] = 'Label required.';
            }
            if ($id) {
                $newStatus = (string)($d['status'] ?? $old['status']);
                if (!$m->isAllowedStatusChange((string)$old['status'], $newStatus, $old)) {
                    $errors['status'] = 'Illegal status jump. Use Advance status on the view.';
                    $d['status'] = $old['status'];
                }
            } else {
                if (!isset(StorageProfile::CREATE_STATUSES[$d['status'] ?? ''])) {
                    $errors['status'] = 'New profiles must start as Active or Inactive.';
                    $d['status'] = 'active';
                }
            }
            if ($d['min_temp_celsius'] !== '' && $d['max_temp_celsius'] !== ''
                && (float)$d['min_temp_celsius'] > (float)$d['max_temp_celsius']) {
                $errors['max_temp_celsius'] = 'Max temp must be ≥ min temp.';
            }
            if (empty($errors)) {
                if ($id) {
                    $m->update($id, $d);
                    $this->logActivity('UPDATE', 'Storage Profiles', "Updated storage profile {$d['code']}", [
                        'record_id' => $id, 'record_type' => 'storage_profile', 'new_values' => $d, 'retention_flag' => 1,
                    ]);
                } else {
                    $id = $m->create($d);
                    $this->logActivity('CREATE', 'Storage Profiles', "Created storage profile {$d['code']}", [
                        'record_id' => $id, 'record_type' => 'storage_profile', 'new_values' => $d, 'retention_flag' => 1,
                    ]);
                }
                Session::flash('flash_success', 'Storage profile saved.');
                $this->redirect('storage_profile_view', ['id' => $id]);
            }
        }

        $allowedStatuses = $id
            ? array_unique(array_merge([(string)$old['status']], $m->allowedNextStatuses((string)$old['status'], $old)))
            : array_keys(StorageProfile::CREATE_STATUSES);

        $this->render('storage_profiles/form', [
            'pageTitle' => $id ? 'Edit Storage Profile' : 'New Storage Profile',
            'breadcrumb' => [
                ['label' => 'Storage Profiles', 'url' => \App\Core\Url::to('storage_profiles')],
                ['label' => $id ? 'Edit' : 'New'],
            ],
            'd' => $d,
            'errors' => $errors,
            'id' => $id,
            'allowedStatuses' => $allowedStatuses,
        ]);
    }
}
