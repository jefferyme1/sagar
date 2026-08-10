<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Models\InspectorPortal;

class InspectorPortalController extends Controller
{
    public function indexAction(): void
    {
        $this->requireLogin();
        $role = (string)Session::get('user_role');

        if ($role !== 'admin' && $role !== 'inspector' && !$this->hasAccess('inspector_portal', 'view')) {
            Session::flash('flash_error', 'You do not have permission to access the Inspector Portal.');
            $this->redirect('dashboard');
        }

        // Time-box: inspector role blocked when access_until is set and expired
        if ($role === 'inspector') {
            $until = null;
            try {
                $stmt = Database::connection()->prepare(
                    'SELECT inspector_access_until FROM users WHERE id = ?'
                );
                $stmt->execute([(int)Session::get('user_id')]);
                $until = $stmt->fetchColumn();
            } catch (\Throwable $e) {
                $until = null;
            }
            if ($until !== null && $until !== '' && $until !== false) {
                $untilDate = substr((string)$until, 0, 10);
                if ($untilDate !== '' && $untilDate < date('Y-m-d')) {
                    Session::flash('flash_error', 'Inspector portal access expired on ' . $untilDate . '. Contact an administrator.');
                    $this->redirect('dashboard');
                }
            }
        }

        $m = new InspectorPortal();
        $this->render('inspector_portal/index', [
            'pageTitle' => 'Inspector Portal',
            'breadcrumb' => [['label' => 'Inspector Portal']],
            'summary' => $m->summary(),
        ]);
    }
}
