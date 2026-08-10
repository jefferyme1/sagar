<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Deviation;
use App\Models\TemperatureExcursion;
use App\Services\AuditService;

class TemperatureExcursionController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('temperature_excursions', 'view');
        $m = new TemperatureExcursion();
        $filters = [
            'q' => trim($_GET['q'] ?? ''),
            'status' => trim($_GET['status'] ?? ''),
        ];
        $this->render('temperature_excursions/index', [
            'pageTitle' => 'Temperature Excursions',
            'rows' => $m->rows($filters),
            'kpis' => $m->kpis(),
            'filters' => $filters,
            'statuses' => TemperatureExcursion::STATUSES,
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
        $this->requireAccess('temperature_excursions', 'view');
        $m = new TemperatureExcursion();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->findForView($id);
        if (!$row) {
            Session::flash('flash_error', 'Temperature excursion not found.');
            $this->redirect('temperature_excursions');
        }
        $this->requireSiteAccess(
            isset($row['site_id']) && $row['site_id'] !== null && $row['site_id'] !== '' ? (int)$row['site_id'] : null,
            'temperature_excursions'
        );

        // POST actions on view page
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();

            if (isset($_POST['advance_status'])) {
                $this->requireAccess('temperature_excursions', 'edit');
                $to = trim((string)$_POST['advance_status']);
                $auth = null;
                if ($to === 'closed') {
                    Session::flash('flash_error', 'Close via RP disposition panel (e-sign + disposition).');
                    $this->redirect('temperature_excursion_view', ['id' => $id]);
                }
                $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
                if ($result['ok']) {
                    AuditService::updated(
                        'Temperature Excursions',
                        "Advanced TE {$row['excursion_number']} {$result['from']} → {$result['to']}",
                        $id,
                        'temperature_excursion',
                        ['status' => $result['from']],
                        ['status' => $result['to']]
                    );
                    Session::flash('flash_success', $result['message']);
                } else {
                    Session::flash('flash_error', $result['message']);
                }
                $this->redirect('temperature_excursion_view', ['id' => $id]);
            }

            $action = trim($_POST['te_action'] ?? '');

            if ($action === 'quarantine') {
                $this->requireAccess('temperature_excursions', 'edit');
                try {
                    $n = $m->applyQuarantine($id, (int)Session::get('user_id'), trim($_POST['quarantine_location'] ?? 'Quarantine'));
                    AuditService::updated('Temperature Excursions', "Applied quarantine to {$n} batch(es)", $id, 'temperature_excursion', [], [
                        'quarantine_applied' => 1,
                        'batches' => $n,
                    ]);
                    Session::flash('flash_success', "Quarantine applied to {$n} batch(es). Stock is not saleable until RP disposition.");
                } catch (\Throwable $e) {
                    Session::flash('flash_error', $e->getMessage());
                }
                $this->redirect('temperature_excursion_view', ['id' => $id]);
            }

            if ($action === 'create_deviation') {
                $this->requireAccess('temperature_excursions', 'edit');
                $this->requireAccess('deviations', 'create');
                $row = $m->find($id);
                if (!$row) {
                    Session::flash('flash_error', 'Excursion not found.');
                    $this->redirect('temperature_excursions');
                }
                $this->requireSiteAccess(
                    isset($row['site_id']) && $row['site_id'] !== null && $row['site_id'] !== '' ? (int)$row['site_id'] : null,
                    'temperature_excursions'
                );
                if (empty($row['deviation_id'])) {
                    $dev = new Deviation();
                    $batches = $m->batches($id);
                    $first = $batches[0] ?? null;
                    $devId = $dev->create([
                        'title' => 'Temperature Excursion ' . $row['excursion_number'] . ' — ' . $row['area_equipment'],
                        'description' => sprintf(
                            "Temperature excursion %s at %s / %s.\nDetected: %s\nStart: %s End: %s\nMin/Max: %s / %s °C (requirement %s).\nImmediate action: %s",
                            $row['excursion_number'],
                            ($row['site_name'] ?? $row['site_profile_name'] ?? ''),
                            $row['area_equipment'],
                            $row['detected_at'],
                            $row['excursion_start'],
                            $row['excursion_end'] ?: 'ongoing',
                            $row['min_temp'],
                            $row['max_temp'],
                            $row['storage_requirement'],
                            $row['immediate_action'] ?: 'See excursion record'
                        ),
                        'deviation_date' => substr($row['excursion_start'], 0, 10),
                        'reported_by' => Session::get('user_id'),
                        'assigned_to' => Session::get('user_id'),
                        'deviation_type' => 'temperature_excursion',
                        'severity' => 'major',
                        'immediate_action' => $row['immediate_action'],
                        'root_cause' => $row['root_cause'] ?? '',
                        'impact_assessment' => 'Product disposition pending RP approval — not automatically saleable.',
                        'product_id' => $first['product_id'] ?? null,
                        'batch_id' => $first['batch_id'] ?? null,
                        'dispatch_id' => null,
                        'status' => 'open',
                        'closure_date' => null,
                        'closure_notes' => null,
                    ], (int)Session::get('user_id'));
                    $m->linkDeviation($id, $devId);
                    AuditService::created('Deviations', 'Created from temperature excursion ' . $row['excursion_number'], $devId, 'deviation', [
                        'temperature_excursion_id' => $id,
                    ]);
                    Session::flash('flash_success', 'Deviation created and linked.');
                } else {
                    Session::flash('flash_error', 'Deviation already linked or excursion missing.');
                }
                $this->redirect('temperature_excursion_view', ['id' => $id]);
            }

            if ($action === 'dispose') {
                $this->requireRp();
                $this->requireAccess('temperature_excursions', 'edit');
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'temperature_excursion',
                    'record_id' => $id,
                    'approval_context' => 'RP disposition ' . ($row['excursion_number'] ?? ('#' . $id)),
                    'meaning' => 'I authorise the product disposition for this temperature excursion as Responsible Person / Admin.',
                    'notes' => trim($_POST['disposition_rationale'] ?? ''),
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('temperature_excursion_view', ['id' => $id]);
                }
                try {
                    $m->dispose($id, [
                        'disposition' => trim($_POST['disposition'] ?? ''),
                        'disposition_rationale' => trim($_POST['disposition_rationale'] ?? ''),
                        'stability_evidence' => trim($_POST['stability_evidence'] ?? ''),
                        'quality_impact' => trim($_POST['quality_impact'] ?? ''),
                        'patient_safety_impact' => trim($_POST['patient_safety_impact'] ?? ''),
                        'capa_id' => (int)($_POST['capa_id'] ?? 0),
                    ], (int)Session::get('user_id'));
                    AuditService::approved('Temperature Excursions', 'RP disposition recorded (profile+phrase+password)', $id, 'temperature_excursion', [
                        'disposition' => $_POST['disposition'] ?? '',
                        'role' => Session::get('user_role'),
                        'approval_id' => $auth['approval_id'] ?? null,
                        'authenticated' => true,
                    ]);
                    Session::flash('flash_success', 'RP disposition recorded with electronic signature. Excursion closed.');
                } catch (\Throwable $e) {
                    Session::flash('flash_error', $e->getMessage());
                }
                $this->redirect('temperature_excursion_view', ['id' => $id]);
            }
        }

        $capas = [];
        try {
            $capas = \App\Core\Database::connection()->query(
                "SELECT id, capa_number, title FROM capas WHERE status NOT IN ('closed','cancelled','void') ORDER BY id DESC LIMIT 100"
            )->fetchAll();
        } catch (\Throwable $e) {
            try {
                $capas = \App\Core\Database::connection()->query('SELECT id, capa_number, title FROM capas ORDER BY id DESC LIMIT 100')->fetchAll();
            } catch (\Throwable $e2) {
                $capas = [];
            }
        }

        $this->render('temperature_excursions/view', [
            'pageTitle' => $row['excursion_number'],
            'row' => $row,
            'batches' => $m->batches($id),
            'id' => $id,
            'dispositions' => TemperatureExcursion::DISPOSITIONS,
            'canDispose' => in_array(Session::get('user_role'), ['rp', 'admin'], true),
            'capas' => $capas,
            'nextStatuses' => array_values(array_filter(
                $m->allowedNextStatuses((string)$row['status'], $row),
                static fn ($s) => $s !== 'closed'
            )),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
            'breadcrumb' => [
                ['label' => 'Temperature Excursions', 'url' => \App\Core\Url::to('temperature_excursions')],
                ['label' => $row['excursion_number']],
            ],
        ]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('temperature_excursions', $id ? 'edit' : 'create');
        $m = new TemperatureExcursion();
        $errors = [];
        $old = null;

        $defaults = [
            'site' => '',
            'site_id' => '',
            'area_equipment' => '',
            'asset_id' => '',
            'logger_id' => '',
            'logger_serial' => '',
            'logger_calibrated' => '0',
            'storage_requirement' => '2-8C',
            'alarm_threshold_low' => '2',
            'alarm_threshold_high' => '8',
            'detected_at' => date('Y-m-d\TH:i'),
            'excursion_start' => date('Y-m-d\TH:i'),
            'excursion_end' => '',
            'min_temp' => '',
            'max_temp' => '',
            'affected_readings' => '0',
            'detection_method' => 'manual',
            'recorded_by' => (string)Session::get('user_id'),
            'immediate_action' => '',
            'suspected_cause' => '',
            'root_cause' => '',
            'manufacturer_contacted' => '0',
            'supplier_contacted' => '0',
            'stability_evidence' => '',
            'quality_impact' => '',
            'patient_safety_impact' => '',
            'status' => 'open',
            'notes' => '',
        ];

        if ($id) {
            $old = $m->find($id);
            if (!$old) {
                Session::flash('flash_error', 'Excursion not found.');
                $this->redirect('temperature_excursions');
            }
            $this->requireSiteAccess(
                isset($old['site_id']) && $old['site_id'] !== null && $old['site_id'] !== '' ? (int)$old['site_id'] : null,
                'temperature_excursions'
            );
            if (in_array($old['status'], ['closed', 'void'], true)) {
                Session::flash('flash_error', "Cannot edit excursion in status {$old['status']}.");
                $this->redirect('temperature_excursion_view', ['id' => $id]);
            }
            $d = $old;
            foreach (['detected_at', 'excursion_start', 'excursion_end'] as $k) {
                if (!empty($d[$k])) {
                    $d[$k] = date('Y-m-d\TH:i', strtotime($d[$k]));
                }
            }
        } else {
            $d = $defaults;
        }

        $selectedBatches = $id ? $m->batches($id) : [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($defaults) as $k) {
                if (isset($_POST[$k])) {
                    $d[$k] = trim((string)$_POST[$k]);
                }
            }
            $d['site_id'] = (int)($_POST['site_id'] ?? $d['site_id'] ?? 0);
            // Prefer site picker — do not accept free-text site writes
            $d['site'] = '';
            // Normalise datetime-local to SQL datetime
            foreach (['detected_at', 'excursion_start', 'excursion_end'] as $k) {
                if ($d[$k] !== '') {
                    $raw = str_replace('T', ' ', $d[$k]);
                    if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $raw)) {
                        $raw .= ':00';
                    }
                    $d[$k] = $raw;
                }
            }

            $batchIds = $_POST['batch_id'] ?? [];
            $qtys = $_POST['quantity_affected'] ?? [];
            $locs = $_POST['batch_storage_location'] ?? [];
            $batchRows = [];
            foreach ($batchIds as $i => $bid) {
                $bid = (int)$bid;
                if ($bid <= 0) {
                    continue;
                }
                $batchRows[] = [
                    'batch_id' => $bid,
                    'product_id' => null,
                    'quantity_affected' => (float)($qtys[$i] ?? 0),
                    'storage_location' => trim($locs[$i] ?? ''),
                    'quarantine_location' => '',
                    'quarantine_status' => 'pending',
                    'notes' => '',
                ];
            }

            if (!(int)$d['site_id']) {
                $errors['site_id'] = 'Site required.';
            }
            if ($d['area_equipment'] === '') {
                $errors['area_equipment'] = 'Area / equipment required.';
            }
            if ($d['excursion_start'] === '') {
                $errors['excursion_start'] = 'Excursion start required.';
            }
            if ($d['min_temp'] === '' || $d['max_temp'] === '') {
                $errors['min_temp'] = 'Min and max temperature required.';
            }
            if (empty($batchRows)) {
                $errors['batches'] = 'Select at least one potentially affected batch.';
            }
            if ($id) {
                $newStatus = (string)($d['status'] ?? $old['status']);
                if (!$m->isAllowedStatusChange((string)$old['status'], $newStatus, $old)) {
                    $errors['status'] = 'Illegal status jump. Use Advance status on the view (one step at a time).';
                    $d['status'] = $old['status'];
                }
            } else {
                if (!isset(TemperatureExcursion::CREATE_STATUSES[$d['status'] ?? ''])) {
                    $errors['status'] = 'New excursions must start as Open or Investigating.';
                    $d['status'] = 'open';
                }
            }

            if (empty($errors)) {
                if ($id) {
                    $m->update($id, $d, $batchRows);
                    AuditService::updated('Temperature Excursions', 'Updated temperature excursion', $id, 'temperature_excursion', $old ?: [], $d);
                } else {
                    $id = $m->create($d, $batchRows, (int)Session::get('user_id'));
                    AuditService::created('Temperature Excursions', 'Created temperature excursion', $id, 'temperature_excursion', $d);
                }
                Session::flash('flash_success', 'Temperature excursion saved. Apply quarantine promptly — returning to range does not make stock saleable.');
                $this->redirect('temperature_excursion_view', ['id' => $id]);
            }
            $selectedBatches = $batchRows;
        }

        $allowedStatuses = $id
            ? array_unique(array_merge([(string)$old['status']], $m->allowedNextStatuses((string)$old['status'], $old)))
            : array_keys(TemperatureExcursion::CREATE_STATUSES);
        $allowedStatuses = array_values(array_filter($allowedStatuses, static fn ($s) => $s !== 'closed' && $s !== 'void'));

        $this->render('temperature_excursions/form', [
            'pageTitle' => $id ? 'Edit Temperature Excursion' : 'New Temperature Excursion',
            'd' => $d,
            'errors' => $errors,
            'id' => $id,
            'assets' => $m->assets(),
            'sites' => $m->siteProfiles(),
            'availableBatches' => $m->availableBatches(),
            'selectedBatches' => $selectedBatches,
            'detectionMethods' => TemperatureExcursion::DETECTION,
            'statuses' => TemperatureExcursion::STATUSES,
            'allowedStatuses' => $allowedStatuses,
        ]);
    }
}
