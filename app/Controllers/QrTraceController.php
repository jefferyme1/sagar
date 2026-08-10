<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\QrTrace;

class QrTraceController extends Controller
{
    public function indexAction(): void
    {
        $this->requireFeature('experimental_qr_labels');
        $this->requireAccess('qr_trace', 'view');
        $m = new QrTrace();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('qr_trace', 'delete');
            $vid = (int)$_POST['void_id'];
            $result = $m->voidRecord($vid, trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Scan log voided. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('qr_trace');
        }

        $this->render('qr_trace/index', [
            'pageTitle' => 'QR Trace Logs',
            'logs' => $m->logs(),
        ]);
    }

    public function batchAction(): void
    {
        $this->requireFeature('experimental_qr_labels');
        $this->requireAccess('qr_trace', 'view');
        $m = new QrTrace();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->batch($id);
        if (!$row) {
            Session::flash('flash_error', 'Batch not found.');
            $this->redirect('qr_trace');
        }
        $m->log('batch', $id, (int)Session::get('user_id'));
        $this->render('qr_trace/batch', ['pageTitle' => 'QR Batch Trace', 'row' => $row]);
    }

    public function assetAction(): void
    {
        $this->requireFeature('experimental_qr_labels');
        $this->requireAccess('qr_trace', 'view');
        $m = new QrTrace();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->asset($id);
        if (!$row) {
            Session::flash('flash_error', 'Asset not found.');
            $this->redirect('qr_trace');
        }
        $m->log('asset', $id, (int)Session::get('user_id'));
        $this->render('qr_trace/asset', ['pageTitle' => 'QR Asset Trace', 'row' => $row]);
    }

    public function recallAction(): void
    {
        $this->requireFeature('experimental_qr_labels');
        $this->requireAccess('qr_trace', 'view');
        $m = new QrTrace();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->recall($id);
        if (!$row) {
            Session::flash('flash_error', 'Recall not found.');
            $this->redirect('qr_trace');
        }
        $m->log('recall', $id, (int)Session::get('user_id'));
        $this->render('qr_trace/recall', ['pageTitle' => 'QR Recall Trace', 'row' => $row]);
    }
}
