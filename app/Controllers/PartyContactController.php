<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\PartyContact;
use App\Services\AuditService;

class PartyContactController extends Controller
{
    private const MODULE_MAP = [
        'customer' => 'customers',
        'supplier' => 'suppliers',
        'contractor' => 'premises_equipment',
    ];

    private const REDIRECT_MAP = [
        'customer' => 'customer_view',
        'supplier' => 'supplier_view',
        'contractor' => 'contractor_view',
    ];

    public function saveAction(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('contact_directory');
        }
        $this->verifyCsrf();
        $m = new PartyContact();
        $partyType = (string)($_POST['party_type'] ?? '');
        $partyId = (int)($_POST['party_id'] ?? 0);
        $id = (int)($_POST['id'] ?? 0);

        if (!isset(self::MODULE_MAP[$partyType])) {
            Session::flash('flash_error', 'Invalid party type.');
            $this->redirect('contact_directory');
        }
        $module = self::MODULE_MAP[$partyType];
        if (!hasAccess($module, 'edit') && !hasAccess('party_contacts', 'edit')) {
            $this->requireAccess($module, 'edit');
        }

        if (!$m->partyExists($partyType, $partyId)) {
            Session::flash('flash_error', 'Party not found.');
            $this->redirect('contact_directory');
        }

        $dept = (string)($_POST['department'] ?? 'main');
        if (!isset(PartyContact::DEPARTMENTS[$dept])) {
            $dept = 'other';
        }

        $data = [
            'party_type' => $partyType,
            'party_id' => $partyId,
            'department' => $dept,
            'contact_name' => trim((string)($_POST['contact_name'] ?? '')),
            'job_title' => trim((string)($_POST['job_title'] ?? '')),
            'email' => trim((string)($_POST['email'] ?? '')),
            'phone' => trim((string)($_POST['phone'] ?? '')),
            'mobile' => trim((string)($_POST['mobile'] ?? '')),
            'is_primary' => !empty($_POST['is_primary']),
            'notes' => trim((string)($_POST['notes'] ?? '')),
        ];

        if ($data['contact_name'] === '' && $data['email'] === '' && $data['phone'] === '' && $data['mobile'] === '') {
            Session::flash('flash_error', 'Provide at least a name, email, or phone.');
            $this->redirectParty($partyType, $partyId);
        }

        $by = (int)Session::get('user_id', 0);
        try {
            if ($id > 0) {
                $row = $m->find($id);
                if (!$row || $row['status'] === 'void' || $row['party_type'] !== $partyType || (int)$row['party_id'] !== $partyId) {
                    Session::flash('flash_error', 'Contact not found or already void.');
                    $this->redirectParty($partyType, $partyId);
                }
                $m->update($id, $data);
                AuditService::updated('Party Contacts', 'Updated department contact', $id, 'party_contact', $row, $data);
                Session::flash('flash_success', 'Department contact updated.');
            } else {
                $newId = $m->create($data, $by);
                AuditService::created('Party Contacts', 'Added department contact', $newId, 'party_contact', $data);
                Session::flash('flash_success', 'Department contact added.');
            }
        } catch (\Throwable $e) {
            Session::flash('flash_error', 'Could not save contact.');
        }
        $this->redirectParty($partyType, $partyId);
    }

    public function voidAction(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('contact_directory');
        }
        $this->verifyCsrf();
        $m = new PartyContact();
        $id = (int)($_POST['void_id'] ?? 0);
        $reason = trim((string)($_POST['void_reason'] ?? ''));
        $row = $m->find($id);
        if (!$row) {
            Session::flash('flash_error', 'Contact not found.');
            $this->redirect('contact_directory');
        }
        $partyType = $row['party_type'];
        $partyId = (int)$row['party_id'];
        $module = self::MODULE_MAP[$partyType] ?? 'party_contacts';
        if (!hasAccess($module, 'delete') && !hasAccess('party_contacts', 'delete') && !hasAccess('party_contacts', 'edit') && !hasAccess($module, 'edit')) {
            $this->requireAccess($module, 'delete');
        }

        $result = $m->void($id, $reason);
        Session::flash(
            $result['ok'] ? 'flash_success' : 'flash_error',
            $result['ok'] ? 'Contact voided (record retained).' : $result['message']
        );
        $this->redirectParty($partyType, $partyId);
    }

    private function redirectParty(string $partyType, int $partyId): void
    {
        $route = self::REDIRECT_MAP[$partyType] ?? 'contact_directory';
        if ($partyId > 0 && isset(self::REDIRECT_MAP[$partyType])) {
            $this->redirect($route, ['id' => $partyId]);
        }
        $this->redirect('contact_directory');
    }
}
