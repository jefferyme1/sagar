<?php
/**
 * Phase 1.5/1.6 — Evidence ACL fail-closed + retention (no unlink of regulated bytes).
 * Run: php scripts/tests/phase15_evidence_acl_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/app/bootstrap.php';

use App\Core\Database;
use App\Core\Session;
use App\Helpers\UploadHelper;
use App\Services\EvidenceService;
use App\Services\OrganisationConfig;

$db = Database::connection();
$failures = 0;
$pass = static function (string $n): void { echo "PASS  {$n}\n"; };
$fail = static function (string $n, string $why) use (&$failures): void {
    echo "FAIL  {$n}: {$why}\n";
    $failures++;
};

Session::start();
$userId = (int)$db->query('SELECT id FROM users ORDER BY id ASC LIMIT 1')->fetchColumn();
Session::set('user_id', $userId);
Session::set('user_role', 'admin');

// Bootstrap installation row when mig 287 present
try {
    OrganisationConfig::ensureInstallation('Evidence ACL Test Org', 'local');
    $pass('ensureInstallation');
} catch (Throwable $e) {
    $fail('ensureInstallation', $e->getMessage());
}

$deny = EvidenceService::authorizePathDownload('storage/private/evidence/does-not-exist.pdf');
if (empty($deny['ok'])) {
    $pass('authorizePathDownload denies missing row');
} else {
    $fail('authorizePathDownload denies missing row', 'expected deny');
}

$idDeny = EvidenceService::authorizeById(0);
if (empty($idDeny['ok'])) {
    $pass('authorizeById rejects zero id');
} else {
    $fail('authorizeById rejects zero id', 'expected deny');
}

// deleteIfLocal must retain (return false, file would remain)
$retain = UploadHelper::deleteIfLocal('storage/private/evidence/fake.pdf');
if ($retain === false) {
    $pass('deleteIfLocal retains (no unlink)');
} else {
    $fail('deleteIfLocal retains (no unlink)', 'expected false');
}

// Versioning metadata columns optional depending on migration
$colSha = false;
try {
    $colSha = (int)$db->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='evidence_attachments' AND COLUMN_NAME='sha256'"
    )->fetchColumn() > 0;
} catch (Throwable $e) {
}
if ($colSha) {
    $pass('evidence_attachments.sha256 column present');
} else {
    $fail('evidence_attachments.sha256 column present', 'run migration 287');
}

$ver = OrganisationConfig::productVersion();
if ($ver !== '' && stripos($ver, 'v15.') === false) {
    $pass('productVersion not legacy v15 (' . $ver . ')');
} else {
    $fail('productVersion not legacy v15', $ver);
}

echo $failures === 0 ? "\nALL PASSED\n" : "\n{$failures} FAILED\n";
exit($failures === 0 ? 0 : 1);
