<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\ScheduledJob;
use App\Services\AuditService;

class ScheduledJobController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('scheduled_jobs', 'view');
        $m = new ScheduledJob();
        $this->render('scheduled_jobs/index', [
            'pageTitle' => 'Scheduled Jobs',
            'jobs' => $m->jobs(),
            'runs' => $m->runs(),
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
        $this->requireAccess('scheduled_jobs', 'view');
        $m = new ScheduledJob();
        $id = (int)($_GET['id'] ?? 0);
        $job = $m->find($id);
        if (!$job) {
            Session::flash('flash_error', 'Job not found.');
            $this->redirect('scheduled_jobs');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('scheduled_jobs', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Scheduled Jobs',
                    "Advanced {$job['job_number']} {$result['from']} → {$result['to']}",
                    $id,
                    'scheduled_job',
                    ['status' => $result['from']],
                    ['status' => $result['to']]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('scheduled_job_view', ['id' => $id]);
        }

        $job = $m->find($id);
        $this->render('scheduled_jobs/view', [
            'pageTitle' => $job['job_number'],
            'job' => $job,
            'runs' => $m->runs($id),
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$job['status'], $job),
        ]);
    }

    public function dryRunAction(): void
    {
        $this->requireAccess('scheduled_jobs', 'edit');
        $m = new ScheduledJob();
        $id = (int)($_GET['id'] ?? 0);
        $m->dryRun($id, (int)Session::get('user_id'));
        Session::flash('flash_success', 'Dry-run recorded.');
        $this->redirect('scheduled_job_view', ['id' => $id]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('scheduled_jobs', $id ? 'edit' : 'create');
        $m = new ScheduledJob();
        $errors = [];
        $d = $id
            ? ($m->find($id) ?: [])
            : [
                'job_name' => '',
                'job_type' => 'email_reminders',
                'frequency_cron' => '0 8 * * *',
                'next_run_at' => date('Y-m-d\T08:00'),
                'status' => 'active',
                'handler' => '',
                'config_json' => '{}',
                'notes' => '',
            ];
        if (!$d) {
            Session::flash('flash_error', 'Job not found.');
            $this->redirect('scheduled_jobs');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                if (!in_array($k, ['id', 'created_at', 'updated_at', 'created_by', 'job_number', 'status_changed_at'], true)) {
                    $d[$k] = trim($_POST[$k] ?? '');
                }
            }
            $d['next_run_at'] = str_replace('T', ' ', $d['next_run_at']);
            if (!$d['job_name']) {
                $errors['job_name'] = 'Job name required.';
            }
            if (!$id) {
                $newStatus = (string)($d['status'] ?? 'active');
                if (!isset(ScheduledJob::CREATE_STATUSES[$newStatus])) {
                    $d['status'] = 'active';
                }
            }
            if (empty($errors)) {
                $id ? $m->update($id, $d) : $id = $m->create($d, (int)Session::get('user_id'));
                Session::flash('flash_success', 'Scheduled job saved.');
                $this->redirect('scheduled_job_view', ['id' => $id]);
            }
        }
        $this->render('scheduled_jobs/form', [
            'pageTitle' => $id ? 'Edit Scheduled Job' : 'New Scheduled Job',
            'd' => $d,
            'errors' => $errors,
            'id' => $id,
            'allowedStatuses' => $id
                ? []
                : array_keys(ScheduledJob::CREATE_STATUSES),
        ]);
    }
}
