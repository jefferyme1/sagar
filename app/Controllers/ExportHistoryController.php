<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\ExportHistory;
use App\Services\AuditService;

class ExportHistoryController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('export_history', 'view');
        $m = new ExportHistory();
        $this->render('export_history/index', [
            'pageTitle' => 'Export History',
            'rows' => $m->rows(),
            'kpis' => $m->kpis(),
        ]);
    }

    public function addAction(): void
    {
        $this->form(0);
    }

    public function editAction(): void
    {
        $this->form((int)($_GET['id'] ?? 0));
    }

    public function viewAction(): void
    {
        $this->requireAccess('export_history', 'view');
        $m = new ExportHistory();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->find($id);
        if (!$row) {
            Session::flash('flash_error', 'Export record not found.');
            $this->redirect('export_history');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('export_history', 'delete');
            $result = $m->voidRecord($id, trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Export voided. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('export_history_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('export_history', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Export History',
                    "Advanced {$row['export_number']} {$result['from']} → {$result['to']}",
                    $id,
                    'export_history',
                    ['status' => $result['from']],
                    ['status' => $result['to']]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('export_history_view', ['id' => $id]);
        }

        $row = $m->find($id);
        $this->render('export_history/view', [
            'pageTitle' => $row['export_number'],
            'row' => $row,
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$row['status'], $row),
        ]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('export_history', $id ? 'edit' : 'create');
        $m = new ExportHistory();
        $errors = [];
        $d = $id
            ? ($m->find($id) ?: [])
            : [
                'export_type' => 'custom',
                'module_slug' => '',
                'export_format' => 'csv',
                'file_path' => '',
                'filters_json' => '{}',
                'row_count' => '0',
                'status' => 'generated',
                'notes' => '',
            ];
        if (!$d) {
            Session::flash('flash_error', 'Export record not found.');
            $this->redirect('export_history');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                if (!in_array($k, ['id', 'created_at', 'updated_at', 'generated_by', 'export_number', 'generated_by_name', 'status_changed_at', 'void_reason'], true)) {
                    $d[$k] = trim($_POST[$k] ?? '');
                }
            }
            if (!$d['export_type']) {
                $errors['export_type'] = 'Export type required.';
            }
            if (!$id) {
                $newStatus = (string)($d['status'] ?? 'generated');
                if (!isset(ExportHistory::CREATE_STATUSES[$newStatus])) {
                    $d['status'] = 'generated';
                }
            }
            if (empty($errors)) {
                $id ? $m->update($id, $d) : $id = $m->create($d, (int)Session::get('user_id'));
                Session::flash('flash_success', 'Export history saved.');
                $this->redirect('export_history_view', ['id' => $id]);
            }
        }
        $this->render('export_history/form', [
            'pageTitle' => $id ? 'Edit Export Record' : 'New Export Record',
            'd' => $d,
            'errors' => $errors,
            'id' => $id,
            'allowedStatuses' => $id
                ? []
                : array_keys(ExportHistory::CREATE_STATUSES),
        ]);
    }
}
