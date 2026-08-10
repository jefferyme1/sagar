<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\EmailReminder;
use App\Services\AuditService;

class EmailReminderController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('email_reminders', 'view');
        $m = new EmailReminder();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('email_reminders', 'delete');
            $cid = (int)$_POST['cancel_id'];
            $result = $m->cancelRecord($cid, trim((string)($_POST['cancel_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Reminder cancelled. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('email_reminders');
        }

        if (isset($_GET['generate'])) {
            $this->requireAccess('email_reminders', 'create');
            $n = $m->generateDue((int)Session::get('user_id'));
            Session::flash('flash_success', "Generated {$n} reminder(s).");
            $this->redirect('email_reminders');
        }

        $this->render('email_reminders/index', [
            'pageTitle' => 'Email Reminders',
            'rows' => $m->rows(),
            'kpis' => $m->kpis(),
            'suggestions' => $m->suggestions(),
        ]);
    }

    public function addAction(): void
    {
        $this->requireAccess('email_reminders', 'create');
        $m = new EmailReminder();
        $errors = [];
        $d = [
            'reminder_type' => 'custom',
            'target_module' => '',
            'target_id' => '',
            'recipient_email' => '',
            'subject' => '',
            'message' => '',
            'due_date' => '',
            'send_after' => date('Y-m-d\TH:i'),
            'status' => 'queued',
        ];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach ($d as $k => $v) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['send_after'] = str_replace('T', ' ', $d['send_after']);
            if (!$d['recipient_email']) {
                $errors['recipient_email'] = 'Recipient email required.';
            }
            if (!$d['subject']) {
                $errors['subject'] = 'Subject required.';
            }
            if (!$d['message']) {
                $errors['message'] = 'Message required.';
            }
            $d['status'] = 'queued';
            if (empty($errors)) {
                $m->create($d, (int)Session::get('user_id'));
                Session::flash('flash_success', 'Reminder queued.');
                $this->redirect('email_reminders');
            }
        }
        $this->render('email_reminders/form', [
            'pageTitle' => 'New Email Reminder',
            'd' => $d,
            'errors' => $errors,
        ]);
    }

    public function dryRunAction(): void
    {
        $this->requireAccess('email_reminders', 'edit');
        $m = new EmailReminder();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->find($id);
        if (!$row) {
            Session::flash('flash_error', 'Reminder not found.');
            $this->redirect('email_reminders');
        }
        $result = $m->advanceStatus($id, 'dry_run', (int)Session::get('user_id'), [
            'note' => 'Dry run marked; no email sent.',
        ]);
        if ($result['ok']) {
            AuditService::updated(
                'Email Reminders',
                "Advanced {$row['reminder_number']} {$result['from']} → {$result['to']}",
                $id,
                'email_reminder',
                ['status' => $result['from']],
                ['status' => $result['to']]
            );
            Session::flash('flash_success', 'Reminder marked as dry run.');
        } else {
            Session::flash('flash_error', $result['message']);
        }
        $this->redirect('email_reminders');
    }
}
