<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\SystemHealth;

class SystemHealthController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('system_health','view');
        $m = new SystemHealth();
        $checks = $m->checks();
        $this->render('system_health/index', [
            'pageTitle' => 'System Health & Release Readiness',
            'checks' => $checks,
            'summary' => $m->summary($checks),
            'regression' => $m->regressionChecklist(),
        ]);
    }
}
