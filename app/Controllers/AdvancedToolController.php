<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AdvancedTool;
use App\Services\AuditService;

class AdvancedToolController extends Controller
{
    public function reportsAction(): void
    {
        $this->requireFeature('experimental_ai', 'AI Report Writer');
        $this->requireAccess('advanced_tools', 'view');
        $m = new AdvancedTool();
        $this->render('advanced_tools/reports', ['pageTitle' => 'AI Report Writer', 'drafts' => $m->drafts()]);
    }

    public function reportAddAction(): void
    {
        $this->requireFeature('experimental_ai', 'AI Report Writer');
        $this->requireAccess('advanced_tools', 'create');
        $m = new AdvancedTool();
        $errors = [];
        $d = ['report_type' => 'gdp_gap_summary', 'source_id' => '', 'title' => '', 'prompt_notes' => ''];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if (empty($d['report_type'])) {
                $errors['report_type'] = 'Report type required.';
            }
            if (empty($errors)) {
                $id = $m->create($d, (int)Session::get('user_id'));
                Session::flash('flash_success', 'AI-assisted report draft created.');
                $this->redirect('advanced_report_view', ['id' => $id]);
            }
        }
        $this->render('advanced_tools/report_form', ['pageTitle' => 'New AI Report Draft', 'd' => $d, 'errors' => $errors]);
    }

    public function qrLabelsAction(): void
    {
        $this->requireFeature('experimental_qr_labels', 'QR Labels');
        $this->requireAccess('advanced_tools', 'view');
        $m = new AdvancedTool();
        $type = ($_GET['type'] ?? 'batch') === 'asset' ? 'asset' : 'batch';
        $this->render('advanced_tools/qr_labels', [
            'pageTitle' => 'QR Labels',
            'type' => $type,
            'rows' => $m->qrLabelRows($type),
        ]);
    }

    public function reportViewAction(): void
    {
        $this->requireFeature('experimental_ai', 'AI Report Writer');
        $this->requireAccess('advanced_tools', 'view');
        $m = new AdvancedTool();
        $id = (int)($_GET['id'] ?? 0);
        $draft = $m->find($id);
        if (!$draft) {
            Session::flash('flash_error', 'Draft not found.');
            $this->redirect('advanced_reports');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('advanced_tools', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'AI Report Writer',
                    "Advanced {$draft['draft_number']} {$result['from']} → {$result['to']}",
                    $id,
                    'ai_report_draft',
                    ['status' => $result['from']],
                    ['status' => $result['to']]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('advanced_report_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_record'])) {
            $this->verifyCsrf();
            $this->requireAccess('advanced_tools', 'edit');
            $reason = trim((string)($_POST['void_reason'] ?? ''));
            $result = $m->voidRecord($id, $reason);
            if ($result['ok']) {
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('advanced_report_view', ['id' => $id]);
        }

        $draft = $m->find($id);
        $this->render('advanced_tools/report_view', [
            'pageTitle' => $draft['draft_number'],
            'draft' => $draft,
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)$draft['status'], $draft),
        ]);
    }
}
