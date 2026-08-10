<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\ContactDirectory;
use App\Services\AuditService;

class ContactDirectoryController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('contact_directory', 'view');
        $m = new ContactDirectory();
        $q = trim($_GET['q'] ?? '');
        $this->render('contact_directory/index', [
            'pageTitle' => 'Contact Directory',
            'q' => $q,
            'results' => $m->search($q),
        ]);
    }

    public function communicationsAction(): void
    {
        $this->requireAccess('communication_logs', 'view');
        $m = new ContactDirectory();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost(
                'communication_logs',
                'communication_logs',
                'Communication Log',
                'communication_log',
                'subject',
                'communication_logs'
            );
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->requireAccess('communication_logs', 'edit');
            $this->verifyCsrf();
            $id = (int)($_POST['advance_id'] ?? 0);
            $to = trim((string)$_POST['advance_status']);
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Communication Log',
                    "Advanced communication {$result['from']} → {$result['to']}",
                    $id,
                    'communication_log',
                    ['status' => $result['from']],
                    ['status' => $result['to']]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('communication_logs');
        }

        $q = trim($_GET['q'] ?? '');
        $partyType = trim($_GET['party_type'] ?? '');
        $this->render('contact_directory/communications', [
            'pageTitle' => 'Communication Log',
            'q' => $q,
            'partyType' => $partyType,
            'rows' => $m->communications(['q' => $q, 'party_type' => $partyType]),
        ]);
    }

    public function communicationAddAction(): void
    {
        $this->requireAccess('communication_logs', 'create');
        $m = new ContactDirectory();
        $errors = [];
        $d = [
            'party_type' => trim($_GET['party_type'] ?? 'customer'),
            'party_id' => trim($_GET['party_id'] ?? ''),
            'party_name' => trim($_GET['party_name'] ?? ''),
            'contact_datetime' => date('Y-m-d\TH:i'),
            'method' => 'email',
            'person_contacted' => '',
            'contact_email' => trim($_GET['email'] ?? ''),
            'contact_phone' => trim($_GET['phone'] ?? ''),
            'reason' => 'other',
            'subject' => '',
            'summary' => '',
            'attachment_file' => '',
            'follow_up_required' => '0',
            'follow_up_due_date' => '',
            'follow_up_owner' => '',
            'status' => 'open',
        ];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if (!isset(ContactDirectory::CREATE_STATUSES[$d['status']])) {
                $d['status'] = 'open';
            }
            if (!isset(ContactDirectory::METHODS[$d['method']])) {
                $errors['method'] = 'Invalid method.';
            }
            if (!isset(ContactDirectory::REASONS[$d['reason']])) {
                $errors['reason'] = 'Invalid reason.';
            }
            if (empty($d['subject'])) {
                $errors['subject'] = 'Subject required.';
            }
            if (empty($d['summary'])) {
                $errors['summary'] = 'Summary required (including after mailto / WhatsApp compose).';
            }
            if (in_array($d['method'], ContactDirectory::LINK_METHODS, true) && empty($d['summary'])) {
                $errors['summary'] = 'Email/WhatsApp contacts require a logged summary.';
            }
            if (empty($errors)) {
                $d['contact_datetime'] = str_replace('T', ' ', $d['contact_datetime']);
                $m->createCommunication($d, (int)Session::get('user_id'));
                Session::flash('flash_success', 'Communication logged.');
                $this->redirect('communication_logs');
            }
        }
        $this->render('contact_directory/communication_form', [
            'pageTitle' => 'New Communication',
            'd' => $d,
            'errors' => $errors,
            'users' => $m->users(),
        ]);
    }
}
