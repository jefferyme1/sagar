#!/usr/bin/env php
<?php
/**
 * Controlled migration runner (directive §7).
 * Usage: php scripts/run_migrations.php
 *
 * Rules:
 * - Never mark a migration applied if SQL failed
 * - Store checksum, start/finish, result, error, app_version when columns exist
 * - Idempotent for already-applied keys
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root . '/app/bootstrap.php';

use App\Core\Database;

$db = Database::connection();
$appVersion = '1.0.0-pilot';
$verFile = $root . '/VERSION.txt';
if (is_file($verFile) && preg_match('/Release:\s*(\S+)/', (string)file_get_contents($verFile), $vm)) {
    $appVersion = $vm[1];
}
$dir = $root . '/migrations';
$files = glob($dir . '/*.sql') ?: [];
natcasesort($files);

$hasLedgerCols = false;
try {
    $c = (int)$db->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='schema_migrations_applied' AND COLUMN_NAME='checksum'"
    )->fetchColumn();
    $hasLedgerCols = $c > 0;
} catch (Throwable $e) {
    $hasLedgerCols = false;
}

$applied = 0;
$skipped = 0;
$failed = 0;

foreach ($files as $path) {
    $base = basename($path);
    $key = preg_replace('/\.sql$/i', '', $base);
    $exists = $db->prepare('SELECT migration_key FROM schema_migrations_applied WHERE migration_key=? OR migration_key=? LIMIT 1');
    $exists->execute([$key, $base]);
    if ($exists->fetchColumn()) {
        $skipped++;
        continue;
    }

    $sql = file_get_contents($path);
    if ($sql === false) {
        echo "FAIL read {$base}\n";
        $failed++;
        continue;
    }
    // Strip accidental PHP open tags if present
    $sql = preg_replace('/^\s*<\?php\s*/', '', $sql) ?? $sql;
    $checksum = hash('sha256', $sql);
    $started = date('Y-m-d H:i:s');

    echo "APPLY {$base} ... ";
    try {
        $db->exec($sql);
        // Prefer explicit marker inside file; also ensure applied row exists
        $chk = $db->prepare('SELECT 1 FROM schema_migrations_applied WHERE migration_key=? OR migration_key=?');
        $chk->execute([$key, $base]);
        if (!$chk->fetchColumn()) {
            if ($hasLedgerCols) {
                $db->prepare(
                    'INSERT INTO schema_migrations_applied (migration_key, checksum, started_at, finished_at, result, app_version, applied_at)
                     VALUES (?,?,?,?,?,?,NOW())'
                )->execute([$key, $checksum, $started, date('Y-m-d H:i:s'), 'applied', $appVersion]);
            } else {
                $db->prepare('INSERT INTO schema_migrations_applied (migration_key) VALUES (?)')->execute([$key]);
            }
        } elseif ($hasLedgerCols) {
            try {
                $db->prepare(
                    'UPDATE schema_migrations_applied SET checksum=?, started_at=COALESCE(started_at,?), finished_at=?, result=?, app_version=? WHERE migration_key=? OR migration_key=?'
                )->execute([$checksum, $started, date('Y-m-d H:i:s'), 'applied', $appVersion, $key, $base]);
            } catch (Throwable $e) {
            }
        }
        echo "OK\n";
        $applied++;
    } catch (Throwable $e) {
        echo "FAILED\n  " . $e->getMessage() . "\n";
        if ($hasLedgerCols) {
            try {
                $db->prepare(
                    'INSERT INTO schema_migrations_applied (migration_key, checksum, started_at, finished_at, result, error_message, app_version, applied_at)
                     VALUES (?,?,?,?,?,?,?,NOW())'
                )->execute([$key . '_FAILED_' . time(), $checksum, $started, date('Y-m-d H:i:s'), 'failed', $e->getMessage(), $appVersion]);
            } catch (Throwable $e2) {
            }
        }
        // Do NOT insert the successful migration_key on failure.
        $failed++;
        break; // stop on first failure
    }
}

echo "\nApplied={$applied} Skipped={$skipped} Failed={$failed}\n";
exit($failed > 0 ? 1 : 0);
