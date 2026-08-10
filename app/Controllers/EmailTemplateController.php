<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\EmailTemplate;
use App\Services\AuditService;

class EmailTemplateController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('email_templates', 'view');
        $m = new EmailTemplate();
        $this->render('email_templates/index', [
            'pageTitle' => 'Email Templates & SMTP Settings',
            'templates' => $m->templates(),
            'settings' => $m->settings(),
            'kpis' => $m->kpis(),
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
        $this->requireAccess('email_templates', 'view');
        $m = new EmailTemplate();
        $id = (int)($_GET['id'] ?? 0);
        $tpl = $m->find($id);
        if (!$tpl) {
            Session::flash('flash_error', 'Template not found.');
            $this->redirect('email_templates');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('email_templates', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Email Templates',
                    "Advanced {$tpl['template_name']} {$result['from']} → {$result['to']}",
                    $id,
                    'email_template',
                    ['status' => $result['from']],
                    ['status' => $result['to']]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('email_template_view', ['id' => $id]);
        }

        $tpl = $m->find($id);
        $this->render('email_templates/view', [
            'pageTitle' => $tpl['template_name'],
            'tpl' => $tpl,
            'preview' => $m->renderPreview($tpl),
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$tpl['status'], $tpl),
        ]);
    }

    public function settingsAction(): void
    {
        $this->requireAccess('email_templates', 'edit');
        $m = new EmailTemplate();
        $d = $m->settings() ?: [
            'id' => 0,
            'smtp_host' => '',
            'smtp_port' => '587',
            'smtp_username' => '',
            'from_email' => '',
            'from_name' => 'AARJAY GDP Portal',
            'encryption' => 'tls',
            'status' => 'not_configured',
            'notes' => '',
        ];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_smtp_status'])) {
            $this->verifyCsrf();
            $smtpId = (int)($d['id'] ?? 0);
            $to = trim((string)$_POST['advance_smtp_status']);
            if ($smtpId < 1) {
                Session::flash('flash_error', 'Save SMTP metadata before advancing status.');
            } else {
                $result = $m->advanceSmtpStatus($smtpId, $to, (int)Session::get('user_id'));
                if ($result['ok']) {
                    // Audit status only — never log passwords or secrets.
                    AuditService::updated(
                        'Email SMTP Settings',
                        "Advanced SMTP {$result['from']} → {$result['to']}",
                        $smtpId,
                        'email_smtp_settings',
                        ['status' => $result['from']],
                        ['status' => $result['to']]
                    );
                    Session::flash('flash_success', $result['message']);
                } else {
                    Session::flash('flash_error', $result['message']);
                }
            }
            $this->redirect('email_template_settings');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            $oldStatus = (string)($d['status'] ?? 'not_configured');
            foreach (['smtp_host', 'smtp_port', 'smtp_username', 'from_email', 'from_name', 'encryption', 'status', 'notes'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            // Never accept password fields from this form.
            unset($_POST['smtp_password'], $_POST['password'], $d['smtp_password'], $d['password']);

            $newStatus = (string)($d['status'] ?? 'not_configured');
            if (!empty($d['id'])) {
                if (!$m->isAllowedSmtpStatusChange($oldStatus, $newStatus, $d)) {
                    $errors['status'] = 'Illegal SMTP status jump — use Advance.';
                    $d['status'] = $oldStatus;
                }
            } elseif (!isset(EmailTemplate::SMTP_CREATE_STATUSES[$newStatus])) {
                $errors['status'] = 'Invalid create status.';
                $d['status'] = 'not_configured';
            }

            if (empty($errors)) {
                $m->saveSettings($d, (int)Session::get('user_id'));
                Session::flash('flash_success', 'SMTP metadata saved (password never stored here).');
                $this->redirect('email_templates');
            }
        }

        $allowedSmtpStatuses = !empty($d['id'])
            ? array_unique(array_merge([(string)$d['status']], $m->allowedNextSmtpStatuses((string)$d['status'], $d)))
            : array_keys(EmailTemplate::SMTP_CREATE_STATUSES);

        $this->render('email_templates/settings', [
            'pageTitle' => 'SMTP Settings',
            'd' => $d,
            'errors' => $errors,
            'allowedSmtpStatuses' => $allowedSmtpStatuses,
            'nextSmtpStatuses' => !empty($d['id']) ? $m->allowedNextSmtpStatuses((string)$d['status'], $d) : [],
        ]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('email_templates', $id ? 'edit' : 'create');
        $m = new EmailTemplate();
        $errors = [];
        $old = null;
        $d = $id
            ? ($m->find($id) ?: [])
            : [
                'template_name' => '',
                'template_type' => 'custom',
                'subject_template' => '',
                'body_template' => '',
                'available_tokens' => '{{name}}, {{due_date}}, {{module}}, {{record}}, {{link}}',
                'status' => 'draft',
            ];
        if (!$d) {
            Session::flash('flash_error', 'Template not found.');
            $this->redirect('email_templates');
        }
        if ($id) {
            $old = $d;
            if (($old['status'] ?? '') === 'superseded') {
                Session::flash('flash_error', 'Cannot edit a superseded template.');
                $this->redirect('email_template_view', ['id' => $id]);
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                if (!in_array($k, ['id', 'created_by', 'created_at', 'updated_at', 'status_changed_at'], true)) {
                    $d[$k] = trim($_POST[$k] ?? '');
                }
            }
            if (!$d['template_name']) {
                $errors['template_name'] = 'Template name required.';
            }
            if (!$d['subject_template']) {
                $errors['subject_template'] = 'Subject required.';
            }
            if (!$d['body_template']) {
                $errors['body_template'] = 'Body required.';
            }

            $newStatus = (string)($d['status'] ?? 'draft');
            if ($id && $old) {
                if (!$m->isAllowedStatusChange((string)$old['status'], $newStatus, $old)) {
                    $errors['status'] = 'Illegal status jump — use Advance on the view.';
                    $d['status'] = $old['status'];
                }
            } elseif (!isset(EmailTemplate::CREATE_STATUSES[$newStatus])) {
                $errors['status'] = 'Invalid create status.';
                $d['status'] = 'draft';
            }

            if (empty($errors)) {
                if ($id) {
                    $m->update($id, $d);
                    if ($old && $newStatus !== (string)$old['status']) {
                        try {
                            $db = \App\Core\Database::connection();
                            $col = $db->query(
                                "SELECT COUNT(*) FROM information_schema.COLUMNS
                                 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='email_templates' AND COLUMN_NAME='status_changed_at'"
                            )->fetchColumn();
                            if ((int)$col > 0) {
                                $db->prepare('UPDATE email_templates SET status_changed_at=NOW() WHERE id=?')->execute([$id]);
                            }
                        } catch (\Throwable $e) {
                        }
                    }
                } else {
                    $id = $m->create($d, (int)Session::get('user_id'));
                }
                Session::flash('flash_success', 'Email template saved.');
                $this->redirect('email_template_view', ['id' => $id]);
            }
        }

        $allowedStatuses = $id && $old
            ? array_unique(array_merge([(string)$old['status']], $m->allowedNextStatuses((string)$old['status'], $old)))
            : array_keys(EmailTemplate::CREATE_STATUSES);

        $this->render('email_templates/form', [
            'pageTitle' => $id ? 'Edit Email Template' : 'New Email Template',
            'd' => $d,
            'errors' => $errors,
            'id' => $id,
            'allowedStatuses' => $allowedStatuses,
        ]);
    }
}
