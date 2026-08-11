<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Url;
use App\Models\DataImport;
use App\Services\AuditService;

class DataImportController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('data_imports', 'view');
        $m = new DataImport();
        $this->render('data_imports/index', [
            'pageTitle' => 'Data Import Jobs',
            'jobs' => $m->jobs(),
            'kpis' => $m->kpis(),
        ]);
    }

    public function addAction(): void
    {
        $this->requireAccess('data_imports', 'create');
        $m = new DataImport();
        $errors = [];
        $target = $_GET['target'] ?? 'suppliers';
        $d = [
            'target_entity' => $target,
            'source_filename' => '',
            'raw_payload' => $m->template($target),
        ];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach ($d as $k => $v) {
                $d[$k] = trim($_POST[$k] ?? '');
            }

            $uploadPath = '';
            $uploadName = '';
            $extractedTmp = '';
            if (!empty($_FILES['csv_file']['tmp_name']) && is_uploaded_file($_FILES['csv_file']['tmp_name'])) {
                if ((int)($_FILES['csv_file']['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                    $errors['csv_file'] = 'CSV upload failed (error ' . (int)$_FILES['csv_file']['error'] . '). File may exceed server upload_max_filesize — try the .csv.zip (≈2.5MB) or files in dmd_upload_parts/.';
                } else {
                    $uploadPath = (string)$_FILES['csv_file']['tmp_name'];
                    $uploadName = (string)($_FILES['csv_file']['name'] ?? 'upload.csv');
                    if ($d['source_filename'] === '') {
                        $d['source_filename'] = $uploadName;
                    }

                    $lower = strtolower($uploadName);
                    if (str_ends_with($lower, '.zip')) {
                        if (!class_exists(\ZipArchive::class)) {
                            $errors['csv_file'] = 'ZIP upload needs PHP ZipArchive on the server. Upload a .csv instead (or use dmd_upload_parts/).';
                        } else {
                            $zip = new \ZipArchive();
                            if ($zip->open($uploadPath) !== true) {
                                $errors['csv_file'] = 'Could not open ZIP upload.';
                            } else {
                                $csvMember = '';
                                for ($i = 0; $i < $zip->numFiles; $i++) {
                                    $name = (string)$zip->getNameIndex($i);
                                    if ($name !== '' && !str_ends_with($name, '/') && str_ends_with(strtolower($name), '.csv')) {
                                        $csvMember = $name;
                                        break;
                                    }
                                }
                                if ($csvMember === '') {
                                    $errors['csv_file'] = 'ZIP must contain a .csv file.';
                                    $zip->close();
                                } else {
                                    $extractedTmp = tempnam(sys_get_temp_dir(), 'dmdcsv_') ?: '';
                                    $raw = $zip->getFromName($csvMember);
                                    $zip->close();
                                    if ($raw === false || $extractedTmp === '') {
                                        $errors['csv_file'] = 'Could not extract CSV from ZIP.';
                                        $extractedTmp = '';
                                    } else {
                                        file_put_contents($extractedTmp, $raw);
                                        $uploadPath = $extractedTmp;
                                        if ($d['source_filename'] === $uploadName) {
                                            $d['source_filename'] = basename($csvMember);
                                        }
                                    }
                                }
                            }
                        }
                    }

                    if (empty($errors['csv_file']) && $uploadPath !== '') {
                        $size = (int)@filesize($uploadPath);
                        if ($size > 0 && $size <= 8 * 1024 * 1024) {
                            $d['raw_payload'] = (string)file_get_contents($uploadPath);
                        } else {
                            $d['raw_payload'] = '';
                        }
                    }
                }
            }

            if ($d['raw_payload'] === '' && $uploadPath === '') {
                $errors['raw_payload'] = 'Upload a CSV / CSV.ZIP file or paste CSV payload.';
            }

            $lineEstimate = 0;
            if ($d['raw_payload'] !== '') {
                $lineEstimate = substr_count($d['raw_payload'], "\n");
            } elseif ($uploadPath !== '' && is_readable($uploadPath)) {
                $lineEstimate = (int)max(0, floor(((int)@filesize($uploadPath)) / 280));
            }

            // Large Product CSV: store file then import in small auto-continue batches (avoids host timeout).
            if (
                empty($errors)
                && $d['target_entity'] === 'products'
                && $lineEstimate >= 400
                && $this->hasAccess('products', 'create')
            ) {
                try {
                    @set_time_limit(90);
                    if ($uploadPath !== '' && is_readable($uploadPath)) {
                        $result = $m->beginProductStreamImport($uploadPath, $d['source_filename'] ?: $uploadName, (int)Session::get('user_id'));
                    } else {
                        $result = $m->streamImportProducts($d['raw_payload'], $d['source_filename'] ?: $uploadName, (int)Session::get('user_id'));
                    }
                    if ($extractedTmp !== '' && is_file($extractedTmp)) {
                        @unlink($extractedTmp);
                    }
                    if (!$result['ok']) {
                        $errors['db'] = $result['message'];
                    } else {
                        // First batch immediately, then browser auto-continues.
                        $m->continueProductStreamImport((int)$result['job_id'], 120);
                        $this->redirect('data_import_continue', ['id' => $result['job_id']]);
                    }
                } catch (\Exception $e) {
                    if ($extractedTmp !== '' && is_file($extractedTmp)) {
                        @unlink($extractedTmp);
                    }
                    $errors['db'] = 'Stream import failed: ' . $e->getMessage();
                }
            } elseif (empty($errors)) {
                try {
                    if ($d['raw_payload'] === '' && $uploadPath !== '') {
                        $d['raw_payload'] = (string)file_get_contents($uploadPath);
                    }
                    @set_time_limit(300);
                    $id = $m->create($d, (int)Session::get('user_id'));
                    if ($extractedTmp !== '' && is_file($extractedTmp)) {
                        @unlink($extractedTmp);
                    }
                    $live = in_array($d['target_entity'], DataImport::LIVE_TARGETS, true);
                    Session::flash(
                        'flash_success',
                        $live
                            ? 'Import job validated. Advance status to Imported to write live Product / Batch records.'
                            : 'Import job validated. No live data was imported for this target.'
                    );
                    $this->redirect('data_import_view', ['id' => $id]);
                } catch (\Exception $e) {
                    if ($extractedTmp !== '' && is_file($extractedTmp)) {
                        @unlink($extractedTmp);
                    }
                    $errors['db'] = 'Import validation failed: ' . $e->getMessage();
                }
            } elseif ($extractedTmp !== '' && is_file($extractedTmp)) {
                @unlink($extractedTmp);
            }
        }
        $this->render('data_imports/form', [
            'pageTitle' => 'New Data Import Job',
            'd' => $d,
            'errors' => $errors,
        ]);
    }

    /**
     * Auto-continue batched product import (one small batch per request).
     */
    public function continueAction(): void
    {
        $this->requireAccess('data_imports', 'create');
        $this->requireAccess('products', 'create');
        $m = new DataImport();
        $id = (int)($_GET['id'] ?? 0);
        $job = $m->find($id);
        if (!$job) {
            Session::flash('flash_error', 'Import job not found.');
            $this->redirect('data_imports');
        }

        if (!$m->isProductStreamPending($job) && (string)$job['status'] !== 'imported') {
            // Not a stream job — show normal view
            $this->redirect('data_import_view', ['id' => $id]);
        }

        $result = $m->continueProductStreamImport($id, 120);
        if (!empty($result['done'])) {
            Session::flash(
                $result['ok'] ? 'flash_success' : 'flash_error',
                $result['message']
            );
            $this->redirect('data_import_view', ['id' => $id]);
        }

        $this->render('data_imports/continue', [
            'pageTitle' => 'Importing products…',
            'job' => $m->find($id),
            'progress' => $result,
            'continueUrl' => Url::to('data_import_continue', ['id' => $id]),
            'id' => $id,
        ]);
    }

    public function viewAction(): void
    {
        $this->requireAccess('data_imports', 'view');
        $m = new DataImport();
        $id = (int)($_GET['id'] ?? 0);
        $job = $m->find($id);
        if (!$job) {
            Session::flash('flash_error', 'Import job not found.');
            $this->redirect('data_imports');
        }

        // Resume unfinished batched product import
        if ($m->isProductStreamPending($job) && $this->hasAccess('products', 'create')) {
            $this->redirect('data_import_continue', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('data_imports', 'delete');
            $result = $m->voidRecord($id, trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Import job voided. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('data_import_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('data_imports', 'edit');
            $to = trim((string)$_POST['advance_status']);
            if ($to === 'imported') {
                $target = (string)($job['target_entity'] ?? '');
                if ($target === 'products') {
                    $this->requireAccess('products', 'create');
                } elseif ($target === 'stock_batches') {
                    $this->requireAccess('stock_batches', 'create');
                }
            }
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Data Imports',
                    "Advanced {$job['job_number']} {$result['from']} → {$result['to']}",
                    $id,
                    'data_import',
                    ['status' => $result['from']],
                    ['status' => $result['to']]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('data_import_view', ['id' => $id]);
        }

        $job = $m->find($id);
        $this->render('data_imports/view', [
            'pageTitle' => $job['job_number'],
            'job' => $job,
            'rows' => $m->rows($id),
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$job['status'], $job),
        ]);
    }

    public function templateAction(): void
    {
        $this->requireAccess('data_imports', 'view');
        $m = new DataImport();
        $target = $_GET['target'] ?? 'suppliers';
        header('Content-Type:text/csv');
        header('Content-Disposition: attachment; filename="template_' . $target . '.csv"');
        echo $m->template($target);
        exit;
    }
}
