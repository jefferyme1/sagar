<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AiAssistant;

class AiAssistantController extends Controller
{
    public function indexAction(): void
    {
        $this->requireFeature('experimental_ai', 'AI Assistant');
        $this->requireAccess('ai_assistant', 'view');
        $m = new AiAssistant();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('ai_assistant', 'delete');
            $vid = (int)$_POST['void_id'];
            $result = $m->voidRecord($vid, trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Assistant thread voided. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('ai_assistant');
        }

        $this->render('ai_assistant/index', [
            'pageTitle' => 'Role-based AI Assistant',
            'threads' => $m->threads(),
            'kpis' => $m->kpis(),
        ]);
    }

    public function addAction(): void
    {
        $this->requireFeature('experimental_ai', 'AI Assistant');
        $this->requireAccess('ai_assistant', 'create');
        $m = new AiAssistant();
        $errors = [];
        $d = ['title' => '', 'assistant_role' => 'qa', 'message' => ''];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach ($d as $k => $v) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            if (!$d['message']) {
                $errors['message'] = 'Message required.';
            }
            if (empty($errors)) {
                $id = $m->createThread($d, (int)Session::get('user_id'));
                Session::flash('flash_success', 'Assistant thread created.');
                $this->redirect('ai_assistant_view', ['id' => $id]);
            }
        }
        $this->render('ai_assistant/form', [
            'pageTitle' => 'New Assistant Thread',
            'd' => $d,
            'errors' => $errors,
        ]);
    }

    public function viewAction(): void
    {
        $this->requireFeature('experimental_ai', 'AI Assistant');
        $this->requireAccess('ai_assistant', 'view');
        $m = new AiAssistant();
        $id = (int)($_GET['id'] ?? 0);
        $thread = $m->findThread($id);
        if (!$thread) {
            Session::flash('flash_error', 'Thread not found.');
            $this->redirect('ai_assistant');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->verifyCsrf();
            $this->requireAccess('ai_assistant', 'delete');
            $result = $m->voidRecord($id, trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Assistant thread voided. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('ai_assistant_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            $this->requireAccess('ai_assistant', 'create');
            if (($thread['status'] ?? 'active') === 'void') {
                Session::flash('flash_error', 'This thread is void. Follow-up messages are disabled.');
                $this->redirect('ai_assistant_view', ['id' => $id]);
            }
            $msg = trim($_POST['message'] ?? '');
            if ($msg) {
                $m->addMessage($id, 'user', $msg, (int)Session::get('user_id'));
            }
            $this->redirect('ai_assistant_view', ['id' => $id]);
        }

        $this->render('ai_assistant/view', [
            'pageTitle' => $thread['thread_number'],
            'thread' => $thread,
            'messages' => $m->messages($id),
            'id' => $id,
        ]);
    }
}
