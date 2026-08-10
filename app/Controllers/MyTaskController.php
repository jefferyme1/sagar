<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\MyTask;

class MyTaskController extends Controller
{
    public function indexAction(): void
    {
        $this->requireLogin();
        $userId = (int)Session::get('user_id');
        $m = new MyTask();
        $tasks = $m->forUser($userId);
        $this->render('my_tasks/index', [
            'pageTitle' => 'My Tasks',
            'tasks' => $tasks,
            'counts' => $m->counts($userId),
            'breadcrumb' => [['label' => 'My Tasks']],
        ]);
    }
}
