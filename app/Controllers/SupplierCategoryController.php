<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\PartyCategory;

/** Shared Partner Categories for Customers AND Suppliers. */
class SupplierCategoryController extends Controller
{
    public function indexAction(): void
    {
        $this->requireRole('admin');
        $model = new PartyCategory();
        $errors = [];
        $editCat = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            $act = $_POST['_action'] ?? '';

            if ($act === 'add') {
                $name = trim($_POST['name'] ?? '');
                $slug = trim($_POST['slug'] ?? '');
                $descr = trim($_POST['description'] ?? '');
                $color = trim($_POST['color'] ?? '#0d6efd');
                $icon = trim($_POST['icon'] ?? 'tag');
                $reqLic = isset($_POST['requires_licence']) ? 1 : 0;
                $licType = trim($_POST['licence_type'] ?? '');
                $sortOrder = (int)($_POST['sort_order'] ?? 0);

                if ($name === '') {
                    $errors['add_name'] = 'Category name is required.';
                }
                if ($slug === '') {
                    $errors['add_slug'] = 'Slug is required.';
                }
                if (empty($errors['add_slug']) && $model->slugExists($slug)) {
                    $errors['add_slug'] = 'A category with this slug already exists.';
                }

                if (empty($errors)) {
                    $newId = $model->create([
                        'name' => $name, 'slug' => $slug, 'description' => $descr,
                        'color' => $color, 'icon' => $icon, 'reqLic' => $reqLic,
                        'licType' => $licType, 'sortOrder' => $sortOrder,
                    ]);
                    $this->logActivity('CREATE', 'PartnerCategories', "Added partner category: {$name}", [
                        'record_id' => $newId, 'record_type' => 'party_category',
                        'new_values' => compact('name', 'slug', 'color', 'icon', 'reqLic', 'licType'),
                        'severity' => 'info',
                    ]);
                    Session::flash('flash_success', "Category '{$name}' added (shared for Customers & Suppliers).");
                    $this->redirect('supplier_categories');
                }
            }

            if ($act === 'edit') {
                $editId = (int)($_POST['edit_id'] ?? 0);
                $name = trim($_POST['name'] ?? '');
                $slug = trim($_POST['slug'] ?? '');
                $descr = trim($_POST['description'] ?? '');
                $color = trim($_POST['color'] ?? '#0d6efd');
                $icon = trim($_POST['icon'] ?? 'tag');
                $reqLic = isset($_POST['requires_licence']) ? 1 : 0;
                $licType = trim($_POST['licence_type'] ?? '');
                $sortOrder = (int)($_POST['sort_order'] ?? 0);

                if (!$editId) {
                    $errors['edit_name'] = 'Invalid category.';
                }
                if ($name === '') {
                    $errors['edit_name'] = 'Category name is required.';
                }
                if ($slug === '') {
                    $errors['edit_slug'] = 'Slug is required.';
                }
                if (empty($errors['edit_slug']) && $model->slugExists($slug, $editId)) {
                    $errors['edit_slug'] = 'Another category already uses this slug.';
                }

                if (empty($errors)) {
                    $oldCat = $model->find($editId);
                    $model->update($editId, [
                        'name' => $name, 'slug' => $slug, 'description' => $descr,
                        'color' => $color, 'icon' => $icon, 'reqLic' => $reqLic,
                        'licType' => $licType, 'sortOrder' => $sortOrder,
                    ]);
                    $this->logActivity('UPDATE', 'PartnerCategories', "Updated partner category: {$name}", [
                        'record_id' => $editId, 'record_type' => 'party_category',
                        'old_values' => $oldCat,
                        'new_values' => compact('name', 'slug', 'color', 'icon', 'reqLic', 'licType'),
                        'severity' => 'info',
                    ]);
                    Session::flash('flash_success', "Category '{$name}' updated.");
                    $this->redirect('supplier_categories');
                }
                $editCat = [
                    'id' => $editId, 'name' => $name, 'slug' => $slug,
                    'description' => $descr, 'color' => $color, 'icon' => $icon,
                    'requires_licence' => $reqLic, 'licence_type' => $licType,
                    'sort_order' => $sortOrder,
                ];
            }

            if ($act === 'delete') {
                Session::flash('flash_error', 'Hard delete is disabled. Use Void with a mandatory reason.');
                $this->redirect('supplier_categories');
            }

            if ($act === 'void' || isset($_POST['void_id'])) {
                $voidId = (int)($_POST['void_id'] ?? $_POST['delete_id'] ?? 0);
                $reason = trim((string)($_POST['void_reason'] ?? ''));
                if ($voidId) {
                    $cat = $model->find($voidId);
                    if (!$cat) {
                        Session::flash('flash_error', 'Category not found.');
                    } elseif (($cat['status'] ?? '') === 'void') {
                        Session::flash('flash_error', 'Category is already void.');
                    } else {
                        $result = \App\Services\SoftLifecycle::void(
                            'party_categories',
                            $voidId,
                            $reason,
                            'PartnerCategories',
                            'party_category',
                            $cat['name'] ?? ('#' . $voidId)
                        );
                        if ($result['ok']) {
                            Session::flash('flash_success', "Category '{$cat['name']}' voided. Maps retained for audit.");
                        } else {
                            Session::flash('flash_error', $result['message']);
                        }
                    }
                }
                $this->redirect('supplier_categories');
            }

            if ($act === 'advance' || isset($_POST['advance_status'])) {
                $advId = (int)($_POST['advance_id'] ?? 0);
                $to = trim((string)($_POST['advance_status'] ?? ''));
                if ($advId && $to !== '') {
                    $cat = $model->find($advId);
                    $result = $model->advanceStatus($advId, $to, (int)Session::get('user_id'));
                    if ($result['ok']) {
                        $label = $cat['name'] ?? ('#' . $advId);
                        $this->logActivity('UPDATE', 'PartnerCategories', "Advanced category {$label} {$result['from']} → {$result['to']}", [
                            'record_id' => $advId, 'record_type' => 'party_category',
                            'old_values' => ['status' => $result['from']],
                            'new_values' => ['status' => $result['to']],
                            'severity' => 'info',
                        ]);
                        Session::flash('flash_success', $result['message']);
                    } else {
                        Session::flash('flash_error', $result['message']);
                    }
                }
                $this->redirect('supplier_categories');
            }
        }

        $getEditId = (int)($_GET['edit'] ?? 0);
        if ($getEditId && !$editCat) {
            $editCat = $model->find($getEditId);
        }

        $this->render('supplier_categories/index', [
            'pageTitle' => 'Partner Categories',
            'breadcrumb' => [['label' => 'Trading Partners'], ['label' => 'Categories']],
            'categories' => $model->allWithUsage(),
            'errors' => $errors,
            'editCat' => $editCat,
        ]);
    }
}
