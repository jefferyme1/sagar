<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\ContactDirectory;
use App\Models\RpPortal;
use App\Models\User;

class RpPortalController extends Controller
{
    public function indexAction(): void
    {
        $this->requireLogin();
        $role = (string)Session::get('user_role');
        $elevated = in_array($role, ['admin', 'rp', 'deputy_rp'], true);
        if (!$elevated && !$this->hasAccess('rp_portal', 'view')) {
            Session::flash('flash_error', 'You do not have permission to access the RP Portal.');
            $this->redirect('dashboard');
        }

        $m = new RpPortal();
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message_staff'])) {
            $this->verifyCsrf();
            if (!$elevated && !$this->hasAccess('rp_portal', 'create') && !$this->hasAccess('communication_logs', 'create')) {
                Session::flash('flash_error', 'You cannot send staff messages.');
                $this->redirect('rp_portal');
            }

            $staffId = (int)($_POST['staff_user_id'] ?? 0);
            $subject = trim((string)($_POST['subject'] ?? ''));
            $summary = trim((string)($_POST['summary'] ?? ''));

            if ($staffId <= 0) {
                $errors['staff_user_id'] = 'Select a staff member.';
            }
            if ($subject === '') {
                $errors['subject'] = 'Subject is required.';
            }
            if ($summary === '') {
                $errors['summary'] = 'Message is required.';
            }

            $staff = $staffId > 0 ? (new User())->find($staffId) : null;
            if ($staffId > 0 && (!$staff || ($staff['status'] ?? '') !== 'active')) {
                $errors['staff_user_id'] = 'Staff member not found or inactive.';
            }

            if (empty($errors) && $staff) {
                try {
                    (new ContactDirectory())->createCommunication([
                        'party_type' => 'staff',
                        'party_id' => (int)$staff['id'],
                        'party_name' => $staff['name'],
                        'contact_datetime' => date('Y-m-d H:i:s'),
                        'method' => 'portal',
                        'person_contacted' => $staff['name'],
                        'contact_email' => $staff['email'] ?? null,
                        'contact_phone' => null,
                        'reason' => 'reminder',
                        'subject' => $subject,
                        'summary' => $summary,
                        'attachment_file' => null,
                        'follow_up_required' => 0,
                        'follow_up_due_date' => null,
                        'follow_up_owner' => null,
                        'status' => 'open',
                    ], (int)Session::get('user_id'));

                    // Best-effort inbox alert (global notifications table)
                    try {
                        \App\Core\Database::connection()->prepare(
                            "INSERT INTO notifications (alert_type, title, message, link_url, priority, reference_id, reference_type)
                             VALUES ('audit_due', ?, ?, ?, 'medium', ?, 'rp_staff_message')"
                        )->execute([
                            'RP message: ' . $subject,
                            'To ' . $staff['name'] . ': ' . mb_substr($summary, 0, 400),
                            \App\Core\Url::to('communication_logs'),
                            (int)$staff['id'],
                        ]);
                    } catch (\Throwable $e) {
                    }

                    $this->logActivity('CREATE', 'RP Portal', "Message to staff {$staff['name']}: {$subject}");
                    Session::flash('flash_success', "Message logged to {$staff['name']}.");
                    $this->redirect('rp_portal');
                } catch (\Throwable $e) {
                    $errors['summary'] = 'Could not save message: ' . $e->getMessage();
                }
            }
        }

        $kpis = $m->kpis();
        // Partner dossier KPI/queue: RP / Deputy RP / active RP delegation always see it.
        // Also show when the viewer has qualifications view (e.g. staff preparing packs).
        // Opening a dossier does not grant decide authority
        // (approve/return stay gated on the qualification view).
        $showPartnerPending = \App\Helpers\Auth::hasRpAuthority(false)
            || $this->hasAccess('qualifications', 'view');
        $partnerPendingQueue = [];
        if ($showPartnerPending) {
            $kpis = array_merge(
                ['partner_dossiers_pending_rp' => $m->countPartnerDossiersPendingRp()],
                $kpis
            );
            $partnerPendingQueue = $m->partnerDossiersAwaitingRp(10);
        }

        $this->render('rp_portal/index', [
            'pageTitle' => 'RP Portal',
            'breadcrumb' => [['label' => 'RP Portal']],
            'kpis' => $kpis,
            'showPartnerPending' => $showPartnerPending,
            'partnerPendingQueue' => $partnerPendingQueue,
            'staffUsers' => $m->staffUsers(),
            'errors' => $errors,
            'd' => [
                'staff_user_id' => (int)($_POST['staff_user_id'] ?? 0),
                'subject' => trim((string)($_POST['subject'] ?? '')),
                'summary' => trim((string)($_POST['summary'] ?? '')),
            ],
        ]);
    }
}
