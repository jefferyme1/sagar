<?php
namespace App\Controllers\Concerns;

use App\Core\Session;
use App\Helpers\UploadHelper;
use App\Models\PartyContact;
use App\Models\PartyVerificationDocument;
use App\Services\AuditService;

/**
 * Shared Customer/Supplier verification pack actions.
 */
trait HandlesPartyVerification
{
    protected function handleVerificationPost(string $partyType, int $partyId, string $redirectRoute): bool
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return false;
        }

        $module = $partyType === 'supplier' ? 'suppliers' : 'customers';

        if (isset($_POST['upload_verification_doc'])) {
            $this->requireAccess($module, 'edit');
            $this->verifyCsrf();
            $this->uploadSignedVerification($partyType, $partyId, $module);
            $this->redirect($redirectRoute, ['id' => $partyId]);
            return true;
        }

        if (isset($_POST['void_verification_doc_id'])) {
            $this->requireAccess($module, 'void');
            $this->verifyCsrf();
            $docId = (int)$_POST['void_verification_doc_id'];
            $reason = trim((string)($_POST['void_reason'] ?? ''));
            $m = new PartyVerificationDocument();
            $result = $m->voidDoc($docId, $reason);
            Session::flash($result['ok'] ? 'flash_success' : 'flash_error', $result['message']);
            $this->redirect($redirectRoute, ['id' => $partyId]);
            return true;
        }

        if (isset($_POST['advance_verification_status'])) {
            $this->requireAccess($module, 'edit');
            $this->verifyCsrf();
            $to = trim((string)$_POST['advance_verification_status']);
            if ($to === 'approved') {
                $this->requireRp();
            }
            $m = new PartyVerificationDocument();
            $result = $m->setPartyVerificationStatus($partyType, $partyId, $to);
            if ($result['ok']) {
                AuditService::record('UPDATE', $partyType === 'supplier' ? 'Suppliers' : 'Customers',
                    'Verification status ' . ($result['from'] ?? '') . ' → ' . ($result['to'] ?? ''), [
                        'record_id' => $partyId,
                        'record_type' => $partyType,
                        'old_values' => ['verification_status' => $result['from']],
                        'new_values' => ['verification_status' => $result['to']],
                        'retention_flag' => 1,
                    ]);
                Session::flash('flash_success', $result['message']);
            } else {
                Session::flash('flash_error', $result['message']);
            }
            $this->redirect($redirectRoute, ['id' => $partyId]);
            return true;
        }

        return false;
    }

    protected function uploadSignedVerification(string $partyType, int $partyId, string $module): void
    {
        $title = trim((string)($_POST['verification_title'] ?? ''));
        if ($title === '') {
            $title = 'Signed verification pack';
        }
        $notes = trim((string)($_POST['verification_notes'] ?? ''));
        $upload = UploadHelper::store('verification_file', 'party_verification', [
            'prefix' => 'PVD',
            'required' => true,
            'allowed_extensions' => array_merge(UploadHelper::DOCUMENT_EXTENSIONS, UploadHelper::IMAGE_EXTENSIONS),
        ]);
        if ($upload['error']) {
            Session::flash('flash_error', $upload['error']);
            return;
        }
        $m = new PartyVerificationDocument();
        $docId = $m->create([
            'party_type' => $partyType,
            'party_id' => $partyId,
            'title' => $title,
            'file_path' => $upload['path'],
            'original_filename' => $upload['original_name'],
            'file_size' => $upload['size'],
            'file_extension' => $upload['extension'],
            'notes' => $notes,
        ], (int)Session::get('user_id'));

        $statusResult = $m->setPartyVerificationStatus($partyType, $partyId, 'signed_received');
        AuditService::created(
            $partyType === 'supplier' ? 'Suppliers' : 'Customers',
            'Uploaded signed verification pack',
            $docId,
            'party_verification_document',
            ['party_type' => $partyType, 'party_id' => $partyId, 'title' => $title]
        );
        Session::flash(
            'flash_success',
            'Signed copy uploaded.' . ($statusResult['ok'] ? ' Verification status: signed received.' : '')
        );
    }

    protected function verificationPackData(string $partyType, int $partyId, array $party): array
    {
        $contacts = [];
        try {
            $contacts = (new PartyContact())->forParty($partyType, $partyId);
        } catch (\Throwable $e) {
        }
        $licences = [];
        if ($partyType === 'supplier') {
            try {
                $licences = (new \App\Models\Supplier())->licences($partyId);
            } catch (\Throwable $e) {
            }
        }
        $docs = (new PartyVerificationDocument())->forParty($partyType, $partyId);
        return [
            'partyType' => $partyType,
            'partyId' => $partyId,
            'party' => $party,
            'partyContacts' => $contacts,
            'licences' => $licences,
            'verificationDocs' => $docs,
            'generatedAt' => date('Y-m-d H:i:s'),
        ];
    }

    protected function markPackGenerated(string $partyType, int $partyId): void
    {
        $m = new PartyVerificationDocument();
        $result = $m->markSentForVerification($partyType, $partyId);
        if ($result['ok'] && ($result['from'] ?? '') !== ($result['to'] ?? '')) {
            AuditService::record('UPDATE', $partyType === 'supplier' ? 'Suppliers' : 'Customers',
                'Verification pack generated — status → sent_for_verification', [
                    'record_id' => $partyId,
                    'record_type' => $partyType,
                    'old_values' => ['verification_status' => $result['from']],
                    'new_values' => ['verification_status' => $result['to']],
                    'retention_flag' => 1,
                ]);
        }
    }
}
