<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\RecallFinder;

class RecallFinderController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('recall_finder', 'view');
        $m = new RecallFinder();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('recall_finder', 'delete');
            $vid = (int)$_POST['void_id'];
            $result = $m->voidRecord($vid, trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Finder run voided. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('recall_finder', array_filter([
                'product_id' => (int)($_GET['product_id'] ?? 0) ?: null,
                'batch_number' => trim($_GET['batch_number'] ?? '') ?: null,
                'expiry_from' => trim($_GET['expiry_from'] ?? '') ?: null,
                'expiry_to' => trim($_GET['expiry_to'] ?? '') ?: null,
                'run_id' => (int)($_GET['run_id'] ?? 0) ?: null,
            ]));
        }

        $f = [
            'product_id' => (int)($_GET['product_id'] ?? 0),
            'batch_number' => trim($_GET['batch_number'] ?? ''),
            'expiry_from' => trim($_GET['expiry_from'] ?? ''),
            'expiry_to' => trim($_GET['expiry_to'] ?? ''),
        ];
        $results = [];
        $lastRunId = 0;

        if (array_filter($f)) {
            $results = $m->search($f);
            if (isset($_GET['save']) && $_GET['save'] === '1') {
                $this->requireAccess('recall_finder', 'create');
                $lastRunId = $m->saveRun($f, $results, (int)Session::get('user_id'));
                Session::flash('flash_success', 'Recall finder run saved.');
                $this->redirect('recall_finder', array_filter([
                    'product_id' => $f['product_id'] ?: null,
                    'batch_number' => $f['batch_number'] ?: null,
                    'expiry_from' => $f['expiry_from'] ?: null,
                    'expiry_to' => $f['expiry_to'] ?: null,
                    'run_id' => $lastRunId,
                ]));
            }
        }

        $runId = (int)($_GET['run_id'] ?? 0);
        if ($runId > 0) {
            $run = $m->findRun($runId);
            if (!$run || ($run['status'] ?? 'active') === 'void') {
                $runId = 0;
            }
        }
        $productLabel = '';
        if (!empty($f['product_id'])) {
            try {
                $p = (new \App\Models\Product())->find((int)$f['product_id']);
                if ($p) {
                    $productLabel = $p['name'] . (!empty($p['sku']) ? ' [' . $p['sku'] . ']' : '');
                }
            } catch (\Throwable $e) {
            }
        }
        $this->render('recall_finder/index', [
            'pageTitle' => 'Automated Recall Finder',
            'f' => $f,
            'productLabel' => $productLabel,
            'results' => $results,
            'runs' => $m->runs(),
            'runId' => $runId,
        ]);
    }
}
