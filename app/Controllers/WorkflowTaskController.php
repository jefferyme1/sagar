<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\WorkflowTask;

class WorkflowTaskController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('workflow_tasks', 'view');
        $m = new WorkflowTask();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('workflow_tasks', 'workflow_tasks', 'Workflow Tasks', 'workflow_task', 'task_number', 'workflow_tasks');
        }

        $f = [
            'q' => trim($_GET['q'] ?? ''),
            'status' => trim($_GET['status'] ?? ''),
            'priority' => trim($_GET['priority'] ?? ''),
            'assigned_to' => (int)($_GET['assigned_to'] ?? 0),
            'include_void' => !empty($_GET['include_void']),
        ];
        $this->render('workflow_tasks/index', [
            'pageTitle' => 'Workflow Tasks',
            'rows' => $m->rows($f),
            'kpis' => $m->kpis(),
            'f' => $f,
            'users' => $m->users(),
            'breadcrumb' => [['label' => 'Workflow Tasks']],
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
        $this->requireAccess('workflow_tasks', 'view');
        $m = new WorkflowTask();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->find($id);
        if (!$row) {
            Session::flash('flash_error', 'Task not found.');
            $this->redirect('workflow_tasks');
        }
        $this->requireSiteAccess(!empty($row['site_id']) ? (int)$row['site_id'] : null, 'workflow_tasks');

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('workflow_tasks', 'delete');
            $result = $m->void((int)$_POST['void_id'], trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Task voided. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('workflow_tasks');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('workflow_tasks', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $extra = [];
            if ($to === 'completed') {
                $extra['completion_notes'] = trim($_POST['completion_notes'] ?? '');
            }
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'), $extra);
            if ($result['ok']) {
                $this->logActivity('UPDATE', 'Workflow Tasks', "Advanced {$row['task_number']} {$result['from']} → {$result['to']}", [
                    'record_id' => $id, 'record_type' => 'workflow_task', 'retention_flag' => 1,
                    'new_values' => ['status' => $result['to'], 'completion_notes' => $extra['completion_notes'] ?? null],
                ]);
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('workflow_task_view', ['id' => $id]);
        }

        // Legacy start/complete actions → advanceStatus
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            $action = $_POST['task_action'] ?? '';
            if ($action === 'start') {
                $this->requireAccess('workflow_tasks', 'edit');
                $result = $m->start($id);
                if ($result['ok']) {
                    $this->logActivity('UPDATE', 'Workflow Tasks', 'Started ' . $row['task_number'], [
                        'record_id' => $id, 'record_type' => 'workflow_task', 'retention_flag' => 1,
                    ]);
                    Session::flash('flash_success', 'Task marked in progress.');
                } else {
                    Session::flash('flash_error', $result['message']);
                }
            } elseif ($action === 'complete') {
                $this->requireAccess('workflow_tasks', 'edit');
                $notes = trim($_POST['completion_notes'] ?? '');
                $result = $m->complete($id, $notes, (int)Session::get('user_id'));
                if ($result['ok']) {
                    $this->logActivity('UPDATE', 'Workflow Tasks', 'Completed ' . $row['task_number'], [
                        'record_id' => $id, 'record_type' => 'workflow_task', 'retention_flag' => 1,
                        'new_values' => ['completion_notes' => $notes],
                    ]);
                    Session::flash('flash_success', 'Task completed.');
                } else {
                    Session::flash('flash_error', $result['message']);
                }
            }
            $this->redirect('workflow_task_view', ['id' => $id]);
        }

        $row = $m->find($id);
        $this->render('workflow_tasks/view', [
            'pageTitle' => $row['task_number'],
            'row' => $row,
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$row['status'], $row),
            'breadcrumb' => [
                ['label' => 'Workflow Tasks', 'url' => \App\Core\Url::to('workflow_tasks')],
                ['label' => $row['task_number']],
            ],
        ]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('workflow_tasks', $id ? 'edit' : 'create');
        $m = new WorkflowTask();
        $errors = [];
        $d = $id
            ? ($m->find($id) ?: [])
            : [
                'title' => trim($_GET['title'] ?? ''),
                'description' => '',
                'priority' => 'medium',
                'status' => 'open',
                'assigned_to' => (int)($_GET['assigned_to'] ?? Session::get('user_id') ?? 0),
                'due_date' => trim($_GET['due_date'] ?? ''),
                'record_type' => trim($_GET['record_type'] ?? ''),
                'record_id' => trim($_GET['record_id'] ?? ''),
                'site_id' => \App\Helpers\Auth::primarySiteId() ?? '',
                'notes' => '',
            ];
        if (!$d) {
            Session::flash('flash_error', 'Task not found.');
            $this->redirect('workflow_tasks');
        }
        if ($id && in_array($d['status'] ?? '', ['void', 'completed', 'cancelled'], true) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
            Session::flash('flash_error', 'Completed, cancelled, or void tasks cannot be edited. Open the view instead.');
            $this->redirect('workflow_task_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['title', 'description', 'priority', 'status', 'assigned_to', 'due_date', 'record_type', 'record_id', 'site_id', 'notes'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if ($d['title'] === '') {
                $errors['title'] = 'Title is required.';
            }
            if (!isset(WorkflowTask::PRIORITIES[$d['priority']])) {
                $errors['priority'] = 'Invalid priority.';
            }
            if ($id) {
                $current = (string)(($m->find($id)['status'] ?? 'open'));
                if (!$m->isAllowedStatusChange($current, $d['status'])) {
                    $errors['status'] = 'Illegal status change — use Advance on the view.';
                }
            } elseif (!isset(WorkflowTask::CREATE_STATUSES[$d['status'] ?? ''])) {
                $errors['status'] = 'New tasks must start as Open.';
            }
            if ($d['record_type'] !== '' && !isset(WorkflowTask::RECORD_TYPES[$d['record_type']])) {
                $errors['record_type'] = 'Invalid linked record type.';
            }
            if (!(int)($d['site_id'] ?? 0)) {
                $errors['site_id'] = 'Site is required.';
            } elseif (!\App\Helpers\Auth::canAccessSite((int)$d['site_id'])) {
                $errors['site_id'] = 'You do not have access to that site.';
            }
            if (empty($errors)) {
                if ($id) {
                    $m->update($id, $d);
                    $this->logActivity('UPDATE', 'Workflow Tasks', 'Updated workflow task', [
                        'record_id' => $id, 'record_type' => 'workflow_task', 'retention_flag' => 1,
                    ]);
                } else {
                    $id = $m->create($d, (int)Session::get('user_id'));
                    $this->logActivity('CREATE', 'Workflow Tasks', 'Created workflow task', [
                        'record_id' => $id, 'record_type' => 'workflow_task', 'retention_flag' => 1,
                    ]);
                }
                Session::flash('flash_success', 'Workflow task saved.');
                $this->redirect('workflow_task_view', ['id' => $id]);
            }
        }

        $allowedStatuses = $id
            ? array_unique(array_merge([(string)($d['status'] ?? 'open')], $m->allowedNextStatuses((string)($d['status'] ?? 'open'), $d)))
            : array_keys(WorkflowTask::CREATE_STATUSES);

        $this->render('workflow_tasks/form', [
            'pageTitle' => $id ? 'Edit Workflow Task' : 'New Workflow Task',
            'd' => $d,
            'errors' => $errors,
            'users' => $m->users(),
            'sites' => $m->sites(),
            'id' => $id,
            'allowedStatuses' => $allowedStatuses,
        ]);
    }
}
