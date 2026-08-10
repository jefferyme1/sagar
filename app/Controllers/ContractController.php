<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Models\Contract;

class ContractController extends Controller
{
    public function indexAction(): void
    {
        $this->requireAccess('contracts', 'view');
        $db = Database::connection();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('contracts', 'contracts', 'Contract', 'contract', 'contract_number', 'contracts');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            Session::flash('flash_error', 'Hard delete is disabled for contracts. Use Void with a mandatory reason.');
            $this->redirect('contracts');
        }

        $status     = trim($_GET['status'] ?? '');
        $suppFilter = (int)($_GET['supplier_id'] ?? 0);
        $typeFilter = trim($_GET['type'] ?? '');
        $page       = max(1, (int)($_GET['page'] ?? 1));
        $perPage    = 20;
        $today      = date('Y-m-d');
        $warn60     = date('Y-m-d', strtotime('+60 days'));

        $model  = new Contract();
        $result = $model->paginate([
            'status'      => isset(Contract::STATUSES[$status]) && $status !== 'void' ? $status : '',
            'supplier_id' => $suppFilter,
            'type'        => in_array($typeFilter, ['supply_agreement','framework','nda','quality_agreement','distribution','other'], true) ? $typeFilter : '',
        ], $page, $perPage);

        $pag = paginate($result['total'], $perPage, $page, '');

        $suppliers = $db->query("SELECT id, company_name FROM suppliers ORDER BY company_name")->fetchAll();

        $this->render('contracts/index', [
            'pageTitle'   => 'Contracts',
            'breadcrumb'  => [['label' => 'Contracts']],
            'contracts'   => $result['rows'],
            'total'       => $result['total'],
            'pag'         => $pag,
            'suppliers'   => $suppliers,
            'status'      => $status,
            'suppFilter'  => $suppFilter,
            'typeFilter'  => $typeFilter,
            'page'        => $page,
            'perPage'     => $perPage,
            'today'       => $today,
            'warn60'      => $warn60,
        ]);
    }

    public function addAction(): void
    {
        Session::flash('flash_error', 'Legacy Contracts module is read-only. Use Technical Agreements for GDP responsibility records.');
        $this->redirect('technical_agreements');
        $this->requireAccess('contracts', 'create');
        $db = Database::connection();
        $errors = [];
        $suppliers = $db->query("SELECT id, company_name FROM suppliers WHERE status='active' ORDER BY company_name")->fetchAll();
        $users     = $db->query("SELECT id, name FROM users ORDER BY name")->fetchAll();

        $d = [
            'supplier_id'             => (int)($_GET['supplier_id'] ?? 0),
            'contract_type'           => 'supply_agreement',
            'title'                   => '',
            'description'             => '',
            'start_date'              => date('Y-m-d'),
            'end_date'                => '',
            'renewal_date'            => '',
            'status'                  => 'draft',
            'contract_value'          => '',
            'currency'                => 'GBP',
            'signatory_name'          => '',
            'supplier_signatory_name' => '',
            'document_reference'      => '',
            'key_terms'               => '',
            'review_date'             => '',
            'reviewed_by'             => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (array_keys($d) as $k) { $d[$k] = trim($_POST[$k] ?? ''); }
            $d['supplier_id'] = (int)$d['supplier_id'];

            if (!$d['supplier_id'])   $errors['supplier_id']   = 'Supplier required.';
            if (!$d['title'])         $errors['title']         = 'Contract title required.';
            if (!$d['start_date'])    $errors['start_date']    = 'Start date required.';
            if (!$d['contract_type']) $errors['contract_type'] = 'Contract type required.';

            if (empty($errors)) {
                $model = new Contract();
                $newId = $model->create($d, Session::get('user_id'));
                $conNum = $db->query("SELECT contract_number FROM contracts WHERE id = {$newId}")->fetchColumn();
                $this->logActivity('CREATE', 'Contracts', "Created contract {$conNum}: {$d['title']} (ID {$newId})", [
                    'record_id' => $newId, 'record_type' => 'contract', 'new_values' => $d, 'retention_flag' => 1,
                ]);
                Session::flash('flash_success', "Contract {$conNum} created.");
                $this->redirect('contract_view', ['id' => $newId]);
            }
        }

        $this->render('contracts/add', [
            'pageTitle'  => 'New Contract',
            'breadcrumb' => [['label' => 'Contracts', 'url' => \App\Core\Url::to('contracts')], ['label' => 'New Contract']],
            'errors'     => $errors,
            'd'          => $d,
            'suppliers'  => $suppliers,
            'users'      => $users,
        ]);
    }

    public function editAction(): void
    {
        Session::flash('flash_error', 'Legacy Contracts module is read-only. Use Technical Agreements for GDP responsibility records.');
        $id = (int)($_GET['id'] ?? 0);
        if ($id) {
            $this->redirect('contract_view', ['id' => $id]);
        }
        $this->redirect('contracts');
        $this->requireAccess('contracts', 'edit');
        $db = Database::connection();
        $id = (int)($_GET['id'] ?? 0);

        $rowStmt = $db->prepare("SELECT * FROM contracts WHERE id = ?");
        $rowStmt->execute([$id]);
        $con = $rowStmt->fetch();
        if (!$con) {
            Session::flash('flash_error', 'Contract not found.');
            $this->redirect('contracts');
        }

        $suppliers = $db->query("SELECT id, company_name FROM suppliers WHERE status='active' ORDER BY company_name")->fetchAll();
        $users     = $db->query("SELECT id, name FROM users ORDER BY name")->fetchAll();
        $errors = [];
        $d = $con;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            foreach (['supplier_id','contract_type','title','description','start_date','end_date','renewal_date','status','contract_value','currency','signatory_name','supplier_signatory_name','document_reference','key_terms','review_date','reviewed_by'] as $k) {
                $d[$k] = trim($_POST[$k] ?? '');
            }
            $d['supplier_id'] = (int)$d['supplier_id'];

            if (!$d['supplier_id']) $errors['supplier_id'] = 'Supplier required.';
            if (!$d['title'])       $errors['title']       = 'Title required.';
            if (!$d['start_date'])  $errors['start_date']  = 'Start date required.';

            if (empty($errors)) {
                $d['currency'] = $d['currency'] ?: 'GBP';
                (new Contract())->update($id, $d);
                $this->logActivity('UPDATE', 'Contracts', "Updated contract {$con['contract_number']}: {$d['title']} (ID {$id})", [
                    'record_id' => $id, 'record_type' => 'contract', 'old_values' => $con, 'retention_flag' => 1,
                ]);
                Session::flash('flash_success', "Contract {$con['contract_number']} updated.");
                $this->redirect('contract_view', ['id' => $id]);
            }
        }

        $this->render('contracts/edit', [
            'pageTitle'  => 'Edit ' . $con['contract_number'],
            'breadcrumb' => [
                ['label' => 'Contracts', 'url' => \App\Core\Url::to('contracts')],
                ['label' => $con['contract_number'], 'url' => \App\Core\Url::to('contract_view', ['id' => $id])],
                ['label' => 'Edit'],
            ],
            'id'         => $id,
            'con'        => $con,
            'errors'     => $errors,
            'd'          => $d,
            'suppliers'  => $suppliers,
            'users'      => $users,
        ]);
    }

    public function viewAction(): void
    {
        $this->requireAccess('contracts', 'view');
        $id = (int)($_GET['id'] ?? 0);

        $model = new Contract();
        $con = $model->findForView($id);
        if (!$con) {
            Session::flash('flash_error', 'Contract not found.');
            $this->redirect('contracts');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
            $this->processVoidPost('contracts', 'contracts', 'Contract', 'contract', 'contract_number', 'contracts');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_status'])) {
            $this->verifyCsrf();
            $this->requireAccess('contracts', 'edit');
            $to = trim((string)$_POST['advance_status']);
            $auth = null;
            if (in_array($to, ['active', 'terminated'], true)) {
                $auth = \App\Services\EsignService::authenticate([
                    'signature_id' => $_POST['signature_id'] ?? '',
                    'signature_phrase' => $_POST['signature_phrase'] ?? '',
                    'esign_password' => $_POST['esign_password'] ?? '',
                    'record_type' => 'contract',
                    'record_id' => $id,
                    'approval_context' => 'Contract ' . $con['contract_number'] . ' → ' . $to,
                    'meaning' => $to === 'active'
                        ? 'I activate this contract under e-signature.'
                        : 'I terminate this contract under e-signature.',
                ], true);
                if (!$auth['ok']) {
                    Session::flash('flash_error', implode(' ', array_values($auth['errors'])));
                    $this->redirect('contract_view', ['id' => $id]);
                }
            }
            $result = $model->advanceStatus($id, $to, (int)Session::get('user_id'));
            if ($result['ok']) {
                $this->logActivity('UPDATE', 'Contracts', "Advanced contract {$con['contract_number']} {$result['from']} → {$result['to']}" . (is_array($auth) ? ' (e-signed)' : ''), [
                    'record_id' => $id, 'record_type' => 'contract',
                    'old_values' => ['status' => $result['from']],
                    'new_values' => ['status' => $result['to'], 'approval_id' => is_array($auth) ? ($auth['approval_id'] ?? null) : null],
                    'retention_flag' => 1,
                ]);
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect('contract_view', ['id' => $id]);
        }

        $today  = date('Y-m-d');
        $warn60 = date('Y-m-d', strtotime('+60 days'));
        $isExpiring = ($con['end_date'] && $con['end_date'] <= $warn60 && $con['end_date'] >= $today);
        $isExpired  = ($con['end_date'] && $con['end_date'] < $today && $con['status'] === 'active');

        $this->render('contracts/view', [
            'pageTitle'  => $con['contract_number'],
            'breadcrumb' => [['label' => 'Contracts', 'url' => \App\Core\Url::to('contracts')], ['label' => $con['contract_number']]],
            'id'         => $id,
            'con'        => $con,
            'isExpiring' => $isExpiring,
            'isExpired'  => $isExpired,
            'nextStatuses' => $model->allowedNextStatuses((string)$con['status'], $con),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }
}
