<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Url;
use App\Models\Notification;

/**
 * NotificationController - list/mark-read/dismiss UI + settings form.
 * getUnreadNotificationCount() and generateSystemNotifications() are
 * already ported into app/Helpers/functions.php - this module builds
 * the UI on top of those existing helpers.
 *
 * Legacy source: notifications.php, notification_settings.php
 */
class NotificationController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('notifications', 'view');
        $model = new Notification();

        $viewerId = (int)Session::get('user_id');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();

            if (isset($_POST['mark_read'])) {
                $result = $model->markRead((int)$_POST['mark_read'], $viewerId);
                Session::flash(
                    $result['ok'] ? 'flash_success' : 'flash_error',
                    $result['ok'] ? 'Notification marked as read.' : $result['message']
                );
                header('Location: ' . Url::to('notifications', $_GET));
                exit;
            }

            if (isset($_POST['dismiss'])) {
                $result = $model->dismiss(
                    (int)$_POST['dismiss'],
                    trim((string)($_POST['dismiss_reason'] ?? '')),
                    $viewerId
                );
                Session::flash(
                    $result['ok'] ? 'flash_success' : 'flash_error',
                    $result['message']
                );
                header('Location: ' . Url::to('notifications', $_GET));
                exit;
            }

            if (isset($_POST['mark_all_read'])) {
                $model->markAllRead($viewerId);
                Session::flash('flash_success', 'All notifications marked as read.');
                $this->redirect('notifications');
            }
        }

        // Auto-generate notifications
        generateSystemNotifications();

        $typeFilter     = trim($_GET['type']     ?? '');
        $priorityFilter = trim($_GET['priority'] ?? '');
        $statusFilter   = trim($_GET['status']   ?? 'unread');
        $page           = max(1, (int)($_GET['page'] ?? 1));
        $perPage        = 25;

        $result = $model->paginate([
            'type'     => $typeFilter,
            'priority' => $priorityFilter,
            'status'   => $statusFilter,
        ], $page, $perPage, $viewerId);

        $pag = paginate($result['total'], $perPage, $page, '');

        $this->render('notifications/index', [
            'pageTitle'      => 'Notifications',
            'breadcrumb'     => [['label' => 'Notifications']],
            'notifs'         => $result['rows'],
            'total'          => $result['total'],
            'pag'            => $pag,
            'page'           => $page,
            'perPage'        => $perPage,
            'unreadCount'    => $model->unreadCount($viewerId),
            'typeFilter'     => $typeFilter,
            'priorityFilter' => $priorityFilter,
            'statusFilter'   => $statusFilter,
            'validTypes'     => Notification::VALID_TYPES,
        ]);
    }

    public function settingsAction(): void
    {
        $this->requireAccess('notifications', 'edit');
        $model = new Notification();
        $settings = $model->getSettings();
        $errors = [];
        $d = $settings;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            $d['licence_expiry_days']         = (int)($_POST['licence_expiry_days']  ?? 30);
            $d['contract_expiry_days']        = (int)($_POST['contract_expiry_days'] ?? 60);
            $d['audit_due_days']              = (int)($_POST['audit_due_days']       ?? 14);
            $d['low_stock_alerts_enabled']    = isset($_POST['low_stock_alerts_enabled']) ? 1 : 0;
            $d['email_notifications_enabled'] = isset($_POST['email_notifications_enabled']) ? 1 : 0;

            if ($d['licence_expiry_days'] < 1 || $d['licence_expiry_days'] > 365) {
                $errors['licence_expiry_days'] = 'Enter a value between 1 and 365.';
            }
            if ($d['contract_expiry_days'] < 1 || $d['contract_expiry_days'] > 365) {
                $errors['contract_expiry_days'] = 'Enter a value between 1 and 365.';
            }
            if ($d['audit_due_days'] < 1 || $d['audit_due_days'] > 365) {
                $errors['audit_due_days'] = 'Enter a value between 1 and 365.';
            }

            if (empty($errors)) {
                $model->saveSettings($d);
                $this->logActivity('UPDATE', 'Notifications', 'Updated notification settings', ['severity' => 'info']);
                Session::flash('flash_success', 'Notification settings saved.');
                $this->redirect('notification_settings');
            }
        }

        $this->render('notifications/settings', [
            'pageTitle'  => 'Notification Settings',
            'breadcrumb' => [['label' => 'Notifications', 'url' => \App\Core\Url::to('notifications')], ['label' => 'Settings']],
            'errors'     => $errors,
            'd'          => $d,
        ]);
    }
}
