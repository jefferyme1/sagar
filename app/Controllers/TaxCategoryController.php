<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\TaxCategory;
use App\Services\AuditService;

class TaxCategoryController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('tax_categories', 'view');
        $m = new TaxCategory();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->requireAccess('tax_categories', 'edit');
            $this->verifyCsrf();
            $id = (int)($_POST['advance_id'] ?? 0);
            $to = trim((string)$_POST['advance_status']);
            $row = $m->find($id);
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Tax Categories',
                    'Advanced ' . ($row['name'] ?? '#' . $id) . " {$result['from']} → {$result['to']}",
                    $id,
                    'tax_category',
                    ['status' => $result['from']],
                    ['status' => $result['to']]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('tax_categories');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->requireAccess('tax_categories', 'delete');
            $this->verifyCsrf();
            $id = (int)$_POST['void_id'];
            $result = $m->voidRecord($id, trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Tax category voided. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('tax_categories');
        }

        $this->render('tax_categories/index', [
            'pageTitle' => 'Tax Categories',
            'rows' => $m->rows(),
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
        $this->requireAccess('tax_categories', 'view');
        $m = new TaxCategory();
        $id = (int)($_GET['id'] ?? 0);
        $row = $m->find($id);
        if (!$row) {
            Session::flash('flash_error', 'Tax category not found.');
            $this->redirect('tax_categories');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->requireAccess('tax_categories', 'edit');
            $this->verifyCsrf();
            $to = trim((string)$_POST['advance_status']);
            $result = $m->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                AuditService::updated(
                    'Tax Categories',
                    "Advanced {$row['name']} {$result['from']} → {$result['to']}",
                    $id,
                    'tax_category',
                    ['status' => $result['from']],
                    ['status' => $result['to']]
                );
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('tax_category_view', ['id' => $id]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->requireAccess('tax_categories', 'delete');
            $this->verifyCsrf();
            $result = $m->voidRecord($id, trim((string)($_POST['void_reason'] ?? '')));
            if ($result['ok']) {
                Session::flash('flash_success', 'Tax category voided. Record retained for audit.');
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('tax_categories');
        }

        $this->render('tax_categories/view', [
            'pageTitle' => $row['name'],
            'row' => $row,
            'usage' => $m->usage($id),
            'id' => $id,
            'nextStatuses' => $m->allowedNextStatuses((string)($row['status'] ?? 'active'), $row),
        ]);
    }

    private function form(int $id = 0): void
    {
        $this->requireAccess('tax_categories', $id ? 'edit' : 'create');
        $m = new TaxCategory();
        $errors = [];
        $d = $id
            ? ($m->find($id) ?: [])
            : ['name' => '', 'description' => '', 'sort_order' => '0', 'status' => 'active'];
        if (!$d) {
            Session::flash('flash_error', 'Tax category not found.');
            $this->redirect('tax_categories');
        }
        if ($id && ($d['status'] ?? '') === 'void') {
            Session::flash('flash_error', 'Cannot edit a void tax category.');
            $this->redirect('tax_category_view', ['id' => $id]);
        }

        $oldStatus = (string)($d['status'] ?? 'active');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['name', 'description', 'sort_order'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $postedStatus = trim((string)($_POST['status'] ?? ''));
            if ($id) {
                if ($postedStatus !== '' && !$m->isAllowedStatusChange($oldStatus, $postedStatus, $d)) {
                    $errors['status'] = "Cannot move from {$oldStatus} to {$postedStatus}. Use Advance on the view.";
                } else {
                    $d['status'] = $postedStatus !== '' ? $postedStatus : $oldStatus;
                }
            } else {
                $d['status'] = isset(TaxCategory::CREATE_STATUSES[$postedStatus]) ? $postedStatus : 'active';
            }
            if (!$d['name']) {
                $errors['name'] = 'Name required.';
            }
            if (empty($errors)) {
                if ($id) {
                    $old = $m->find($id);
                    $m->update($id, $d);
                    AuditService::updated('Tax Categories', 'Updated tax category', $id, 'tax_category', $old ?: [], $d);
                } else {
                    $id = $m->create($d);
                    AuditService::created('Tax Categories', 'Created tax category', $id, 'tax_category', $d);
                }
                Session::flash('flash_success', 'Tax category saved.');
                $this->redirect('tax_category_view', ['id' => $id]);
            }
        }

        $allowedStatuses = $id
            ? array_unique(array_merge([$oldStatus], $m->allowedNextStatuses($oldStatus, $d)))
            : array_keys(TaxCategory::CREATE_STATUSES);

        $this->render('tax_categories/form', [
            'pageTitle' => $id ? 'Edit Tax Category' : 'New Tax Category',
            'd' => $d,
            'errors' => $errors,
            'id' => $id,
            'allowedStatuses' => $allowedStatuses,
        ]);
    }
}
