<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Models\TemperatureLog;

class TemperatureLogController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('temperature_logs', 'view');
        $db = Database::connection();
        $model = new TemperatureLog();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('temperature_logs', 'void');
            $vid = (int)$_POST['void_id'];
            $result = $model->voidRecord($vid, trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', "Temperature log #{$vid} voided. Record retained for audit.");
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('temperature_logs', $_GET);
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $this->verifyCsrf();
            Session::flash('flash_error', 'Hard delete is disabled for temperature records. Use Void with a mandatory reason.');
            $this->redirect('temperature_logs', $_GET);
        }

        $locFilter = trim($_GET['location'] ?? '');
        $dateFrom  = trim($_GET['date_from'] ?? date('Y-m-d', strtotime('-7 days')));
        $dateTo    = trim($_GET['date_to'] ?? date('Y-m-d'));
        $oorOnly   = (bool)($_GET['oor'] ?? 0);
        $siteFilter = (int)($_GET['site_id'] ?? 0);
        $page      = max(1, (int)($_GET['page'] ?? 1));
        $perPage   = 30;

        $filters = [
            'location'  => $locFilter,
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
            'oor'       => $oorOnly,
            'site_id'   => $siteFilter ?: '',
        ];

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requireAccess('temperature_logs', 'export');
            $rows = $model->forExport($filters);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="temperature_logs_' . date('Y-m-d') . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['Date', 'Time', 'Site', 'Location', 'Location Label', 'Temp °C', 'Humidity %', 'Equipment ID', 'Recorded By', 'Out of Range', 'Deviation Notes']);
            foreach ($rows as $r) {
                fputcsv($fh, [
                    date('d/m/Y', strtotime($r['log_date'])), $r['log_time'], $r['site_name'] ?? '', $r['location'], $r['location_label'] ?? '',
                    $r['temp_celsius'], $r['humidity_percent'] ?? '', $r['equipment_id'] ?? '', $r['recorded_by_name'] ?? '',
                    $r['out_of_range'] ? 'YES' : 'No', $r['deviation_notes'] ?? '',
                ]);
            }
            fclose($fh);
            exit;
        }

        $result = $model->paginate($filters, $page, $perPage);
        $pag = paginate($result['total'], $perPage, $page, '');

        $todayKpi = $model->todayKpi();

        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $yesterdayCount = $model->countOn($yesterday);

        $this->render('temperature_logs/index', [
            'pageTitle'      => 'Temperature Logs',
            'breadcrumb'     => [['label' => 'Temperature Logs']],
            'logs'           => $result['rows'],
            'total'          => $result['total'],
            'pag'            => $pag,
            'locFilter'      => $locFilter,
            'dateFrom'       => $dateFrom,
            'dateTo'         => $dateTo,
            'oorOnly'        => $oorOnly,
            'siteFilter'     => $siteFilter,
            'sites'          => $model->siteProfiles(),
            'page'           => $page,
            'perPage'        => $perPage,
            'validLocs'      => TemperatureLog::VALID_LOCATIONS,
            'todayKpi'       => $todayKpi,
            'yesterday'      => $yesterday,
            'yesterdayCount' => $yesterdayCount,
        ]);
    }

    public function addAction(): void
    {
        $this->requireAccess('temperature_logs', 'create');
        $db = Database::connection();
        $model = new TemperatureLog();
        $errors = [];
        $users = $db->query("SELECT id, name FROM users ORDER BY name")->fetchAll();

        $d = [
            'log_date'         => date('Y-m-d'),
            'log_time'         => date('H:i'),
            'location'         => 'warehouse',
            'location_label'   => '',
            'temp_celsius'     => '',
            'humidity_percent' => '',
            'recorded_by'      => Session::get('user_id') ?? '',
            'equipment_id'     => '',
            'deviation_notes'  => '',
            'site_id'          => \App\Helpers\Auth::primarySiteId() ?? 0,
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) { $d[$k] = trim($_POST[$k] ?? ''); }
            $d['site_id'] = (int)$d['site_id'];

            if (!$d['log_date'])          $errors['log_date']     = 'Date required.';
            if (!$d['log_time'])          $errors['log_time']     = 'Time required.';
            if (!$d['location'])          $errors['location']     = 'Location required.';
            if (!$d['site_id'])           $errors['site_id']      = 'Site is required.';
            if ($d['temp_celsius'] === '') $errors['temp_celsius'] = 'Temperature required.';

            if (empty($errors)) {
                $temp  = (float)$d['temp_celsius'];
                $isOOR = TemperatureLog::checkOutOfRangeAdd($d['location'], $temp);

                $newId = $model->create($d, $isOOR);

                $severity = $isOOR ? 'warning' : 'info';
                $desc = "Recorded temperature {$temp}°C at " . ucwords(str_replace('_', ' ', $d['location'])) . ($isOOR ? ' — OUT OF RANGE' : '');
                $this->logActivity('CREATE', 'Temperature', $desc, [
                    'record_id' => $newId, 'record_type' => 'temperature_log', 'severity' => $severity, 'retention_flag' => 1,
                ]);

                if ($isOOR) {
                    Session::flash('flash_error', "⚠️ Temperature reading ({$temp}°C) is OUT OF RANGE for " . ucwords(str_replace('_', ' ', $d['location'])) . '. UK GDP action required.');
                } else {
                    Session::flash('flash_success', 'Temperature reading logged successfully.');
                }
                $this->redirect('temperature_logs');
            }
        }

        $this->render('temperature_logs/add', [
            'pageTitle'  => 'Log Temperature Reading',
            'breadcrumb' => [['label' => 'Temperature Logs', 'url' => \App\Core\Url::to('temperature_logs')], ['label' => 'New Reading']],
            'errors'     => $errors,
            'd'          => $d,
            'users'      => $users,
            'sites'      => $model->siteProfiles(),
        ]);
    }

    public function editAction(): void
    {
        $this->requireAccess('temperature_logs', 'edit');
        $db = Database::connection();
        $model = new TemperatureLog();
        $id = (int)($_GET['id'] ?? 0);

        $log = $model->find($id);
        if (!$log) {
            Session::flash('flash_error', 'Temperature log not found.');
            $this->redirect('temperature_logs');
        }
        if (($log['status'] ?? 'active') === 'void') {
            Session::flash('flash_error', 'Cannot edit a voided temperature log.');
            $this->redirect('temperature_logs');
        }

        $users = $db->query("SELECT id, name FROM users ORDER BY name")->fetchAll();
        $errors = [];
        $d = $log;
        $d['log_time'] = substr($log['log_time'], 0, 5);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['log_date', 'log_time', 'location', 'location_label', 'temp_celsius', 'humidity_percent', 'recorded_by', 'equipment_id', 'deviation_notes', 'site_id'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['site_id'] = (int)$d['site_id'];

            if (!$d['log_date'])           $errors['log_date']     = 'Date required.';
            if (!$d['log_time'])           $errors['log_time']     = 'Time required.';
            if (!$d['site_id'])            $errors['site_id']      = 'Site is required.';
            if ($d['temp_celsius'] === '') $errors['temp_celsius'] = 'Temperature required.';

            if (empty($errors)) {
                $temp  = (float)$d['temp_celsius'];
                $isOOR = TemperatureLog::checkOutOfRangeEdit($d['location'], $temp);
                $model->update($id, $d, $isOOR);
                $this->logActivity('UPDATE', 'Temperature', "Updated temperature log ID {$id}", [
                    'record_id' => $id, 'record_type' => 'temperature_log', 'severity' => $isOOR ? 'warning' : 'info', 'retention_flag' => 1,
                ]);
                Session::flash('flash_success', 'Temperature reading updated.');
                $this->redirect('temperature_logs');
            }
        }

        $this->render('temperature_logs/edit', [
            'pageTitle'  => 'Edit Temperature Reading',
            'breadcrumb' => [['label' => 'Temperature Logs', 'url' => \App\Core\Url::to('temperature_logs')], ['label' => 'Edit Reading']],
            'id'         => $id,
            'log'        => $log,
            'errors'     => $errors,
            'd'          => $d,
            'users'      => $users,
            'sites'      => $model->siteProfiles(),
        ]);
    }
}
