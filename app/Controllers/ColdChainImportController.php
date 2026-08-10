<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Helpers\UploadHelper;
use App\Models\ColdChainImport;

class ColdChainImportController extends Controller
{
    public function indexAction(): void
    {
        $this->requireFeature('experimental_cold_chain_imports', 'Cold-chain Imports');
        $this->requireAccess('cold_chain_imports', 'view');
        $m = new ColdChainImport();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('cold_chain_imports', 'delete');
            $voidId = (int)$_POST['void_id'];
            $reason = trim((string)($_POST['void_reason'] ?? ''));
            $row = $m->find($voidId);
            if (!$row) {
                Session::flash('flash_error', 'Import not found.');
                $this->redirect('cold_chain_imports');
            }
            $ref = (string)($row['import_number'] ?? ('#' . $voidId));
            $result = $m->voidRecord($voidId, $reason);
            if ($result['ok']) {
                Session::flash('flash_success', "Import {$ref} voided. Record retained for audit.");
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('cold_chain_imports');
        }

        $this->render('cold_chain_imports/index', [
            'pageTitle' => 'Cold-chain Imports',
            'imports' => $m->imports(),
            'kpis' => $m->kpis(),
            'apiCredentialCount' => $m->apiCredentialCount(),
        ]);
    }

    public function addAction(): void
    {
        $this->requireFeature('experimental_cold_chain_imports', 'Cold-chain Imports');
        $this->requireAccess('cold_chain_imports', 'create');
        $m = new ColdChainImport();
        $errors = [];
        $d = [
            'source' => 'portal_csv',
            'portal_name' => '',
            'logger_id' => '',
            'asset_id' => '',
            'import_date' => date('Y-m-d'),
            'raw_payload' => '',
            'notes' => '',
            'source_file_path' => '',
            'site_id' => \App\Helpers\Auth::primarySiteId() ?? 0,
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['source', 'portal_name', 'logger_id', 'asset_id', 'import_date', 'raw_payload', 'notes', 'site_id'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['site_id'] = (int)$d['site_id'];
            $d = $m->applySiteId($d);

            $upload = UploadHelper::store('csv_file', 'cold_chain', [
                'prefix' => 'CCI',
                'allowed_extensions' => ['csv', 'txt'],
                'max_bytes' => 5 * 1024 * 1024,
            ]);
            if ($upload['error']) {
                $errors['csv_file'] = $upload['error'];
            } elseif ($upload['path']) {
                $full = dirname(__DIR__, 2) . '/' . $upload['path'];
                $content = @file_get_contents($full);
                if ($content === false || trim($content) === '') {
                    $errors['csv_file'] = 'Uploaded file could not be read or is empty.';
                } else {
                    $d['raw_payload'] = $content;
                    $d['source_file_path'] = $upload['path'];
                    if ($d['source'] === 'manual_csv') {
                        $d['source'] = 'portal_csv';
                    }
                }
            }

            $errors = array_merge($errors, $m->validate($d));
            if (empty($errors)) {
                try {
                    $id = $m->create($d, (int)Session::get('user_id'));
                    $row = $m->find($id);
                    Session::flash(
                        'flash_success',
                        sprintf(
                            'Cold-chain import %s: %d row(s) imported, %d failed.',
                            $row['import_number'] ?? $id,
                            (int)($row['imported_count'] ?? 0),
                            (int)($row['failed_count'] ?? 0)
                        )
                    );
                    $this->redirect('cold_chain_import_view', ['id' => $id]);
                } catch (\Exception $e) {
                    $errors['db'] = 'Import failed: ' . $e->getMessage();
                }
            }
        }

        if ($d['raw_payload'] === '') {
            $d['raw_payload'] = "date,time,location,min,max,alarm,notes\n"
                . date('Y-m-d') . ",09:00,Fridge 1,2.8,5.1,no,Sample portal download";
        }

        $this->render('cold_chain_imports/add', [
            'pageTitle' => 'New Cold-chain Import',
            'd' => $d,
            'errors' => $errors,
            'assets' => $m->assets(),
            'sites' => $m->siteProfiles(),
            'apiCredentialCount' => $m->apiCredentialCount(),
        ]);
    }

    public function viewAction(): void
    {
        $this->requireFeature('experimental_cold_chain_imports', 'Cold-chain Imports');
        $this->requireAccess('cold_chain_imports', 'view');
        $m = new ColdChainImport();
        $id = (int)($_GET['id'] ?? 0);
        $import = $m->find($id);
        if (!$import) {
            Session::flash('flash_error', 'Import not found.');
            $this->redirect('cold_chain_imports');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('cold_chain_imports', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('cold_chain_import_view', ['id' => $id]);
        }

        $this->render('cold_chain_imports/view', [
            'pageTitle' => $import['import_number'],
            'import' => $import,
            'rows' => $m->rows($id),
            'nextStatuses' => $m->allowedNextStatuses((string)$import['status'], $import),
        ]);
    }
}
