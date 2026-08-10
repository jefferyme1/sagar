<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\DataImport;
use App\Services\AuditService;

class DataImportController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('data_imports', 'view');
        $m = new DataImport();
        $this->render('data_imports/index', [
            'pageTitle' => 'Data Import Jobs',
            'jobs' => $m->jobs(),
            'kpis' => $m->kpis(),
        ]);
    }

    public function addAction(): void
    {
        $this->requireAccess('data_imports', 'create');
        $m = new DataImport();
        $errors = [];
        $target = $_GET['target'] ?? 'suppliers';
        $d = [
            'target_entity' => $target,
            'source_filename' => '',
            'raw_payload' => $m->template($target),
        ];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach ($d as $k => $v) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if (!$d['raw_payload']) {
                $errors['raw_payload'] = 'CSV payload required.';
            }
            if (empty($errors)) {
                try {
                    $id = $m->create($d, (int)Session::get('user_id'));
                    Session::flash('flash_success', 'Import job validated. No live data was imported.');
                    $this->redirect('data_import_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'Import validation failed: ' . $e->getMessage();
                }
            }
        }
        $this->render('data_imports/form', [
            'pageTitle' => 'New Data Import Job',
            'd' => $d,
            'errors' => $errors,
        ]);
    }

    public function viewAction(): void
    {
        $this->requireAccess('data_imports', 'view');
        $m = new DataImport();
        $id = (int)($_GET['id'] ?? 0);
        $job = $m->find($id);
        if (!$job) {
            Session::flash('flash_error', 'Import job not found.');
            $this->redirect('data_imports');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('data_imports', 'delete');
            $result = $m->voidRecord($id, trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Import job voided. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('data_import_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('data_imports', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Data Imports',
                    "Advanced {$job['job_number']} {$result['from']} → {$result['to']}",
                    $id,
                    'data_import',
                    ['status' => $result['from']],
                    ['status' => $result['to']]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('data_import_view', ['id' => $id]);
        }

        $job = $m->find($id);
        $this->render('data_imports/view', [
            'pageTitle' => $job['job_number'],
            'job' => $job,
            'rows' => $m->rows($id),
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$job['status'], $job),
        ]);
    }

    public function templateAction(): void
    {
        $this->requireAccess('data_imports', 'view');
        $m = new DataImport();
        $target = $_GET['target'] ?? 'suppliers';
        header('Content-Type:text/csv');
        header('Content-Disposition: attachment; filename="template_' . $target . '.csv"');
        echo $m->template($target);
        exit;
    }
}
