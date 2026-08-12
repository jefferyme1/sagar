<?php
namespace App\Controllers;

use App\Core\Controller;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

/**
 * InstallController - self-contained multi-step web installer.
 *
 * SPECIAL CASE: this must work before app/config.php has real DB
 * credentials and before the DB/schema exist, so it cannot use the
 * normal Controller::render() pipeline (that pipeline's header.php
 * calls getUnreadNotificationCount() etc, which need a working DB
 * connection). Every step echoes raw HTML directly, mirroring how
 * Database::connection() already has a manual HTML fallback for
 * connection failures.
 *
 * Steps (mirrors legacy install.php exactly):
 *   1. Requirements check
 *   2. DB connection form
 *   3. Confirm + run install (create DB, import install.sql, write
 *      app/config.php in this app's array format)
 *   4. Done
 *
 * Legacy source: install.php. Locks via install.lock at the mvc root
 * and refuses to re-run unless ?force=reinstall is passed (session
 * flag), exactly like legacy.
 */
class InstallController extends Controller
{
    private string $appRoot;
    private string $lockFile;
    private string $configFile;
    private string $sqlFile;

    public function __construct()
    {
        // Do NOT call parent behaviour that touches the DB. This
        // controller intentionally skips Model/Session-DB coupling.
        $this->appRoot    = dirname(__DIR__);              // .../mvc/app
        $mvcRoot           = dirname($this->appRoot);        // .../mvc
        $this->lockFile   = $mvcRoot . '/install.lock';
        $this->configFile = $this->appRoot . '/config.php';
        $this->sqlFile     = $mvcRoot . '/install.sql';

        // The installer manages its own session usage identically to
        // every other controller (Session::start() already ran in
        // bootstrap.php before the Router dispatched here).
    }

    public function indexAction(): void
    {
        session_start_guard();

        $step = $_GET['step'] ?? ($_POST['step'] ?? '1');

        $forceParam = $_GET['force'] ?? ($_POST['force'] ?? null);
        if ($forceParam === 'reinstall') {
            if (!$this->forceReinstallAllowed()) {
                http_response_code(403);
                echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Reinstall blocked</title></head><body>';
                echo '<h1>Public reinstall is disabled</h1>';
                echo '<p>Production/locked installs cannot be forced via <code>?force=reinstall</code>.</p>';
                echo '<p>Use a server-side one-time reinstall secret (<code>GDP_REINSTALL_SECRET</code> matching <code>?reinstall_secret=</code>) or remove <code>install.lock</code> from the host CLI only.</p>';
                echo '</body></html>';
                return;
            }
            $_SESSION['force_reinstall'] = true;
        }
        $forceUnlock  = !empty($_SESSION['force_reinstall']);
        $justFinished = $step === '4' && !empty($_SESSION['install_done']);

        if (is_file($this->lockFile) && !$forceUnlock && !$justFinished) {
            $this->renderLocked();
            return;
        }

        switch ($step) {
            case '2':  $this->renderStep2(); break;
            case '3':  $this->renderStep3(); break;
            case '4':  $this->renderStep4(); break;
            default:   $this->renderStep1();
        }
    }

    // ------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------

    private function withForce(string $url): string
    {
        if (empty($_SESSION['force_reinstall'])) { return $url; }
        $sep = (strpos($url, '?') !== false) ? '&' : '?';
        return $url . $sep . 'force=reinstall';
    }

    /**
     * Public ?force=reinstall is disabled unless:
     * - app.allow_force_reinstall is true AND app.env is not production, OR
     * - GDP_REINSTALL_SECRET env matches ?reinstall_secret=
     */
    private function forceReinstallAllowed(): bool
    {
        $secret = (string)(getenv('GDP_REINSTALL_SECRET') ?: '');
        $provided = (string)($_GET['reinstall_secret'] ?? $_POST['reinstall_secret'] ?? '');
        if ($secret !== '' && $provided !== '' && hash_equals($secret, $provided)) {
            return true;
        }
        $cfgPath = $this->configFile;
        $env = 'production';
        $allow = false;
        if (is_file($cfgPath)) {
            try {
                $cfg = require $cfgPath;
                $env = (string)($cfg['app']['env'] ?? 'production');
                $allow = !empty($cfg['app']['allow_force_reinstall']);
            } catch (\Throwable $e) {
                $env = 'production';
                $allow = false;
            }
        }
        if (strtolower($env) === 'production') {
            return false;
        }
        return $allow;
    }

    private function detectBaseUrl(): array
    {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $scheme = $https ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? 'localhost');
        $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/install.php'));
        $dir = dirname($script);
        $basePath = ($dir === '/' || $dir === '\\' || $dir === '.') ? '' : rtrim($dir, '/');
        $baseUrl = $scheme . '://' . $host . $basePath;
        return ['baseUrl' => $baseUrl, 'basePath' => $basePath];
    }

    /** Absolute installer URL for redirects (works in cPanel subfolders). */
    private function installUrl(string $query = ''): string
    {
        $base = $this->detectBaseUrl();
        $url = ($base['basePath'] ?? '') . '/install.php';
        if ($query !== '') {
            $url .= '?' . ltrim($query, '?');
        }
        return $this->withForce($url);
    }

    /**
     * Apply initial schema from install.sql in small batches (avoids cPanel timeouts).
     * Returns [done(bool), log(lines), error(?string)].
     *
     * @return array{0:bool,1:list<string>,2:?string}
     */
    private function applyInitialSchemaBatch(PDO $pdo, int $batchSize = 50): array
    {
        @set_time_limit(120);
        $log = [];
        
        if (!is_file($this->sqlFile)) {
            return [false, [], 'Schema file not found: ' . $this->sqlFile];
        }
        
        $sql = file_get_contents($this->sqlFile);
        if ($sql === false) {
            return [false, [], 'Could not read schema file.'];
        }
        
        $allStatements = $this->splitSqlStatements($sql);
        $log[] = 'Parsed ' . count($allStatements) . ' SQL statements from schema dump.';
        
        // Initialize or resume batch progress
        $batchKey = 'install_schema_batch';
        if (!isset($_SESSION[$batchKey])) {
            $_SESSION[$batchKey] = [
                'statements' => $allStatements,
                'offset' => 0,
                'imported' => 0,
                'skipped' => 0,
            ];
        }
        
        $batch = $_SESSION[$batchKey];
        $statements = $batch['statements'];
        $offset = (int)$batch['offset'];
        $imported = (int)$batch['imported'];
        $skipped = (int)$batch['skipped'];
        
        $slice = array_slice($statements, $offset, $batchSize);
        $log[] = 'Importing batch: statements ' . ($offset + 1) . '–' . ($offset + count($slice)) . ' of ' . count($statements) . '.';
        
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        foreach ($slice as $stmt) {
            $upper = ltrim($stmt);
            if ($upper === '' || stripos($upper, 'START TRANSACTION') === 0 || stripos($upper, 'COMMIT') === 0
                || stripos($upper, 'SET SQL_MODE') === 0 || stripos($upper, 'SET time_zone') === 0
                || stripos($upper, '/*!') === 0) {
                $skipped++;
                continue;
            }
            try {
                $pdo->exec($stmt);
                $imported++;
            } catch (PDOException $e) {
                if ($this->isIdempotentMigrationError($e)) {
                    $skipped++;
                    continue;
                }
                $log[] = 'ERROR (statement failed): ' . $e->getMessage();
                $skipped++;
            }
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        
        $newOffset = $offset + count($slice);
        $_SESSION[$batchKey] = [
            'statements' => $statements,
            'offset' => $newOffset,
            'imported' => $imported,
            'skipped' => $skipped,
        ];
        
        $log[] = "Batch progress: {$imported} imported, {$skipped} skipped.";
        
        $done = $newOffset >= count($statements);
        if ($done) {
            unset($_SESSION[$batchKey]);
            $log[] = "Schema import complete: {$imported} statements imported ({$skipped} skipped).";
        }
        
        return [$done, $log, null];
    }

    private function applyPendingMigrationsBatch(PDO $pdo, int $batchSize = 8): array
    {
        @set_time_limit(120);
        $log = [];
        $migDir = dirname($this->sqlFile) . '/migrations';
        if (!is_dir($migDir)) {
            return [true, ['No migrations/ directory — skipped.'], null];
        }

        $applied = [];
        $maxApplied = 0;
        try {
            $rows = $pdo->query('SELECT migration_key FROM schema_migrations_applied')->fetchAll(PDO::FETCH_COLUMN) ?: [];
            foreach ($rows as $key) {
                $key = (string)$key;
                $applied[$key] = true;
                if (preg_match('/^(\d{3})_/', $key, $m)) {
                    $maxApplied = max($maxApplied, (int)$m[1]);
                }
            }
        } catch (Throwable $e) {
            $log[] = 'Warning: could not read schema_migrations_applied (' . $e->getMessage() . ').';
        }

        $files = glob($migDir . '/*.sql') ?: [];
        natsort($files);
        $pending = [];
        foreach ($files as $migFile) {
            $base = basename($migFile);
            $key = preg_replace('/\.sql$/i', '', $base) ?? $base;
            if (isset($applied[$key]) || isset($applied[$base])) {
                continue;
            }
            $num = preg_match('/^(\d{3})_/', $key, $m) ? (int)$m[1] : 0;
            // install.sql already embodies schema through the highest applied floor (typically 243).
            // Skip older untracked legacy files (001–011 etc.) that would fail on a modern dump.
            if ($maxApplied > 0 && $num > 0 && $num <= $maxApplied) {
                continue;
            }
            $pending[] = $migFile;
        }

        if (!$pending) {
            return [true, ['No pending migrations.'], null];
        }

        $slice = array_slice($pending, 0, max(1, $batchSize));
        $log[] = 'Pending migrations: ' . count($pending) . ' (applying next ' . count($slice) . ').';

        foreach ($slice as $migFile) {
            $base = basename($migFile);
            $key = preg_replace('/\.sql$/i', '', $base) ?? $base;
            $migSql = file_get_contents($migFile);
            if ($migSql === false) {
                return [false, $log, 'Could not read migration ' . $base];
            }
            $migSql = preg_replace('/^\s*<\?php\s*/', '', $migSql) ?? $migSql;
            $migStmts = $this->splitSqlStatements($migSql);
            $migOk = 0;
            try {
                foreach ($migStmts as $stmt) {
                    $upper = ltrim($stmt);
                    if ($upper === '' || stripos($upper, 'START TRANSACTION') === 0 || stripos($upper, 'COMMIT') === 0) {
                        continue;
                    }
                    try {
                        $this->execMigrationStatement($pdo, $stmt);
                        $migOk++;
                    } catch (PDOException $e) {
                        if ($this->isIdempotentMigrationError($e)) {
                            continue;
                        }
                        throw $e;
                    }
                }
                // Ensure ledger row exists (migration files often insert themselves; if not, record here).
                try {
                    $chk = $pdo->prepare('SELECT 1 FROM schema_migrations_applied WHERE migration_key=? OR migration_key=? LIMIT 1');
                    $chk->execute([$key, $base]);
                    $exists = (bool)$chk->fetchColumn();
                    $chk->closeCursor();
                    if (!$exists) {
                        $ins = $pdo->prepare('INSERT INTO schema_migrations_applied (migration_key) VALUES (?)');
                        $ins->execute([$key]);
                        $ins->closeCursor();
                    }
                } catch (Throwable $e) {
                    // non-fatal if ledger shape differs
                }
                $log[] = 'Applied migration ' . $base . " ({$migOk} statements).";
            } catch (PDOException $e) {
                return [false, $log, 'Migration failed in ' . $base . ': ' . $e->getMessage()];
            }
        }

        $remaining = count($pending) - count($slice);
        return [$remaining <= 0, $log, null];
    }

    private function h(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Split a multi-statement SQL dump into individual statements,
     * respecting quoted string literals so semicolons inside data
     * values don't break the split. Ported verbatim from legacy.
     */
    private function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $len = strlen($sql);
        $inString = false;
        $stringChar = '';
        $escaped = false;
        $inLineComment = false;
        $inBlockComment = false;

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            $next = $i + 1 < $len ? $sql[$i + 1] : '';

            if ($inLineComment) {
                $buffer .= $ch;
                if ($ch === "\n") { $inLineComment = false; }
                continue;
            }
            if ($inBlockComment) {
                $buffer .= $ch;
                if ($ch === '*' && $next === '/') { $buffer .= $next; $i++; $inBlockComment = false; }
                continue;
            }
            if (!$inString && $ch === '-' && $next === '-') {
                $inLineComment = true; $buffer .= $ch; continue;
            }
            if (!$inString && $ch === '/' && $next === '*') {
                $inBlockComment = true; $buffer .= $ch; continue;
            }

            if ($inString) {
                $buffer .= $ch;
                if ($escaped) {
                    $escaped = false;
                } elseif ($ch === '\\') {
                    $escaped = true;
                } elseif ($ch === $stringChar) {
                    if ($next === $stringChar) {
                        $buffer .= $next; $i++;
                    } else {
                        $inString = false;
                    }
                }
                continue;
            }

            if ($ch === "'" || $ch === '"' || $ch === '`') {
                $inString = true; $stringChar = $ch; $buffer .= $ch; continue;
            }

            if ($ch === ';') {
                $trimmed = trim($buffer);
                if ($trimmed !== '') { $statements[] = $trimmed; }
                $buffer = '';
                continue;
            }

            $buffer .= $ch;
        }
        $trimmed = trim($buffer);
        if ($trimmed !== '') { $statements[] = $trimmed; }

        return $statements;
    }

    /** Allow re-run of migrations when object already exists or shared-host limits. */
    private function isIdempotentMigrationError(PDOException $e): bool
    {
        $code = (int)($e->errorInfo[1] ?? 0);
        // 1060 dup column, 1061 dup key, 1050 table exists, 1062 dup entry,
        // 1419 trigger/binlog SUPER, 1215/1826 FK issues already present, 1005 FK errno
        if (in_array($code, [1060, 1061, 1050, 1062, 1419, 121, 1005, 1826], true)) {
            return true;
        }
        $msg = strtolower($e->getMessage());
        return str_contains($msg, 'duplicate column')
            || str_contains($msg, 'duplicate key')
            || str_contains($msg, 'already exists')
            || str_contains($msg, 'duplicate foreign key')
            || str_contains($msg, 'super privilege')
            || str_contains($msg, 'log_bin_trust_function_creators')
            || str_contains($msg, 'unbuffered queries are active');
    }

    private function testDbConnection(string $host, string $port, string $user, string $pass): array
    {
        try {
            $dsn = "mysql:host={$host};port={$port};charset=utf8mb4";
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 5,
                PDO::ATTR_EMULATE_PREPARES => true,
                PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
            ]);
            $version = (string)$pdo->query('SELECT VERSION()')->fetchColumn();
            return [true, $version, $pdo];
        } catch (Throwable $e) {
            return [false, $e->getMessage(), null];
        }
    }

    /** Run one migration statement safely (buffered; drain result sets). */
    private function execMigrationStatement(PDO $pdo, string $sql): void
    {
        $sql = trim($sql);
        if ($sql === '') {
            return;
        }
        // Prefer query()+closeCursor so SELECT / SHOW leftovers cannot block next statements.
        $stmt = $pdo->query($sql);
        if ($stmt instanceof \PDOStatement) {
            try {
                $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Throwable $e) {
                // non-SELECT statements may not be fetchable
            }
            $stmt->closeCursor();
        }
    }

    private function ensureDatabase(PDO $pdo, string $dbName): void
    {
        $safeName = str_replace('`', '', $dbName);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$safeName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }

    /**
     * Writes app/config.php for PHP 8.2 / MySQL 8 (no placeholder leftovers).
     */
    private function writeConfigFile(array $cfg): bool
    {
        $env = in_array(($cfg['app_env'] ?? ''), ['local', 'staging', 'demo', 'production'], true)
            ? (string)$cfg['app_env']
            : 'demo';

        $database = [
            'host' => (string)$cfg['db_host'],
            'port' => (string)($cfg['db_port'] ?: '3306'),
            'name' => (string)$cfg['db_name'],
            'user' => (string)$cfg['db_user'],
            'pass' => (string)$cfg['db_pass'],
        ];
        $app = [
            'name' => 'GDP Portal',
            'url' => (string)$cfg['app_url'],
            'timezone' => (string)($cfg['timezone'] ?: 'Europe/London'),
            'env' => $env,
            'allow_force_reinstall' => false,
            'trusted_proxies' => false,
            'mfa_optional_framework' => true,
            'malware_scan_required' => false,
            'malware_scan_cmd' => 'clamscan --no-summary --stdout',
            'mfa_force_roles' => ['rp', 'deputy_rp', 'admin'],
            'demo_mode' => ($env === 'demo'),
        ];
        $features = [
            'experimental_ai' => false,
            'experimental_accounting' => false,
            'experimental_qr_labels' => false,
            'experimental_cold_chain_imports' => false,
        ];

        $php = "<?php\n"
             . "/** Generated by installer " . date('c') . " — PHP 8.2 / MySQL 8 compatible */\n"
             . "return [\n"
             . "    'database' => " . var_export($database, true) . ",\n"
             . "    'app' => " . var_export($app, true) . ",\n"
             . "    'features' => " . var_export($features, true) . ",\n"
             . "];\n";

        // Atomic write
        $tmp = $this->configFile . '.tmp.' . bin2hex(random_bytes(4));
        if (file_put_contents($tmp, $php) === false) {
            return false;
        }
        if (!@rename($tmp, $this->configFile)) {
            @unlink($this->configFile);
            if (!@rename($tmp, $this->configFile)) {
                @unlink($tmp);
                return false;
            }
        }
        @chmod($this->configFile, 0640);
        clearstatcache(true, $this->configFile);
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($this->configFile, true);
        }
        if (class_exists(\App\Core\Config::class)) {
            \App\Core\Config::reload();
        }

        // Sanity: never leave placeholders
        $written = (string)@file_get_contents($this->configFile);
        if ($written === '' || str_contains($written, 'YOUR_DB_HOST') || str_contains($written, 'YOUR_DB_NAME')) {
            return false;
        }
        return true;
    }

    /**
     * Confirm written config connects (avoids PHP 8.2 opcache serving stale config.php).
     *
     * @param array<string,string> $cfg installer session values (source of truth)
     */
    private function verifyInstallThroughApp(array $cfg): array
    {
        clearstatcache(true, $this->configFile);
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($this->configFile, true);
        }

        $content = is_file($this->configFile) ? (string)file_get_contents($this->configFile) : '';
        if ($content === '' || str_contains($content, 'YOUR_DB_HOST') || str_contains($content, 'YOUR_DB_NAME')) {
            return ['ok' => false, 'message' => 'config.php still contains placeholders or is empty. Check app/ is writable.'];
        }

        // Prefer live installer credentials (not a possibly-opcached require)
        $host = (string)$cfg['db_host'];
        $port = (string)($cfg['db_port'] ?: '3306');
        $name = (string)$cfg['db_name'];
        $user = (string)$cfg['db_user'];
        $pass = (string)$cfg['db_pass'];

        // Parse written file via a unique temp include (avoids PHP 8.2 opcache stale require)
        try {
            $tmp = sys_get_temp_dir() . '/gdp_cfg_verify_' . bin2hex(random_bytes(8)) . '.php';
            if (file_put_contents($tmp, $content) === false) {
                return ['ok' => false, 'message' => 'Could not stage config for verification.'];
            }
            /** @var mixed $parsed */
            $parsed = include $tmp;
            @unlink($tmp);
            if (is_array($parsed) && !empty($parsed['database']['host'])) {
                $host = (string)$parsed['database']['host'];
                $port = (string)($parsed['database']['port'] ?? $port);
                $name = (string)$parsed['database']['name'];
                $user = (string)$parsed['database']['user'];
                $pass = (string)($parsed['database']['pass'] ?? '');
            }
        } catch (Throwable $e) {
            @unlink($tmp ?? '');
            return ['ok' => false, 'message' => 'config.php parse failed: ' . $e->getMessage()];
        }

        if ($host === '' || str_starts_with($host, 'YOUR_')) {
            return ['ok' => false, 'message' => 'config.php host invalid: ' . $host];
        }

        try {
            $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 5,
                PDO::ATTR_EMULATE_PREPARES => true,
                PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
            ]);
            $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
            return ['ok' => true, 'message' => 'OK'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    private function checkRequirements(): array
    {
        $checks = [];
        $mvcRoot = dirname($this->appRoot);

        $phpOk = version_compare(PHP_VERSION, '8.0.0', '>=');
        $checks[] = ['PHP version (' . PHP_VERSION . ', requires 8.0+)', $phpOk, $phpOk ? 'ok' : 'bad'];

        foreach (['pdo_mysql', 'mbstring', 'session', 'json'] as $ext) {
            $loaded = extension_loaded($ext);
            $checks[] = ["PHP extension: {$ext}", $loaded, $loaded ? 'ok' : 'bad'];
        }

        $sqlExists = is_file($this->sqlFile);
        $checks[] = ['Schema file present (install.sql)', $sqlExists, $sqlExists ? 'ok' : 'bad'];

        $example = $this->appRoot . '/config.example.php';
        $checks[] = [
            'app/config.example.php present',
            is_file($example),
            is_file($example) ? 'ok' : 'bad',
        ];

        // Fresh cPanel zips do not ship secrets — create config.php from example when missing.
        if (!is_file($this->configFile) && is_file($example) && is_writable($this->appRoot)) {
            @copy($example, $this->configFile);
            @chmod($this->configFile, 0640);
        }

        $configExists = is_file($this->configFile);
        $configWritable = $configExists && is_writable($this->configFile);
        $appWritable = is_writable($this->appRoot);
        if (!$configExists && $appWritable) {
            $checks[] = ['app/ writable (can create config.php)', true, 'ok'];
        } else {
            $checks[] = ['app/config.php exists (or can be created)', $configExists || $appWritable, ($configExists || $appWritable) ? 'ok' : 'bad'];
            $checks[] = ['app/config.php is writable', $configWritable || (!$configExists && $appWritable), ($configWritable || (!$configExists && $appWritable)) ? 'ok' : 'bad'];
        }

        foreach (['logs', 'uploads', 'storage', 'storage/private'] as $rel) {
            $dir = $mvcRoot . '/' . $rel;
            if (!is_dir($dir)) {
                @mkdir($dir, 0750, true);
            }
            $ok = is_dir($dir) && is_writable($dir);
            $checks[] = ["{$rel}/ writable", $ok, $ok ? 'ok' : 'warnc'];
        }

        $rootWritable = is_writable($mvcRoot);
        $checks[] = ['Project root writable (to create install.lock)', $rootWritable, $rootWritable ? 'ok' : 'warnc'];

        return $checks;
    }

    // ------------------------------------------------------------
    // Rendering (raw HTML, no layout/DB dependency)
    // ------------------------------------------------------------

    private function pageHeader(string $title): void
    {
        echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$title} — PharmaWholesale Installer</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
  :root {
    --primary: #1E3A5F; --primary-dark:#0F2340; --primary-light:#2E5FA0;
    --accent:#00C896; --accent-dark:#00A87E; --danger:#e74c3c; --warn:#f5a623;
    --surface:#F8FAFC; --border:#E8ECF0; --text:#1a2534; --muted:#6B7A8D;
  }
  * { box-sizing: border-box; }
  body {
    margin:0; min-height:100vh; background: linear-gradient(135deg,var(--primary-dark) 0%,var(--primary) 55%,var(--primary-light) 100%);
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Inter, Arial, sans-serif;
    display:flex; align-items:center; justify-content:center; padding:32px 16px;
  }
  .wrap { width:100%; max-width:720px; }
  .brand { text-align:center; color:#fff; margin-bottom:20px; }
  .brand .name { font-weight:800; font-size:1.3rem; letter-spacing:-0.3px; }
  .brand .sub { font-size:0.8rem; opacity:0.7; text-transform:uppercase; letter-spacing:1px; margin-top:2px; }
  .card {
    background:#fff; border-radius:16px; padding:36px 40px; box-shadow:0 20px 60px rgba(0,0,0,0.25);
  }
  .card-icon { font-size:2.4rem; text-align:center; margin-bottom:12px; }
  .card-icon.success { color:var(--accent); }
  .card-icon.error { color:var(--danger); }
  h1 { font-size:1.4rem; color:var(--primary); text-align:center; margin:0 0 6px; font-weight:800; }
  h2 { font-size:1.1rem; color:var(--primary); margin:24px 0 12px; font-weight:700; }
  p.muted, .muted { color:var(--muted); font-size:0.9rem; text-align:center; }
  p.muted.small, .small { font-size:0.8rem; }
  .steps { display:flex; justify-content:center; gap:6px; margin:0 0 28px; }
  .steps span {
    width:30px; height:30px; border-radius:50%; display:flex; align-items:center; justify-content:center;
    background:var(--border); color:var(--muted); font-size:0.82rem; font-weight:700;
  }
  .steps span.active { background:var(--primary); color:#fff; }
  .steps span.done { background:var(--accent); color:#fff; }
  table.checklist { width:100%; border-collapse:collapse; margin:8px 0 20px; }
  table.checklist td { padding:8px 6px; border-bottom:1px solid var(--border); font-size:0.88rem; }
  table.checklist td:last-child { text-align:right; font-weight:700; white-space:nowrap; }
  .ok { color:var(--accent-dark); } .bad { color:var(--danger); } .warnc { color:#b8860b; }
  .alert { border-radius:10px; padding:12px 16px; font-size:0.86rem; margin:14px 0; display:flex; gap:10px; align-items:flex-start; }
  .alert-info { background:#eaf3fb; color:#1c5a8a; border:1px solid #cfe6f6; }
  .alert-error { background:#fdecea; color:#8a1c1c; border:1px solid #f5c6cb; }
  .alert-success { background:#e9f9f2; color:#0a7a56; border:1px solid #c6f0dd; }
  .alert ul { margin:4px 0 0 18px; padding:0; }
  label { display:block; font-size:0.82rem; color:var(--muted); font-weight:600; margin:14px 0 4px; }
  input[type=text], input[type=password], input[type=number], select {
    width:100%; padding:11px 13px; border:1px solid var(--border); border-radius:8px; font-size:0.92rem;
    background:#fbfcfd;
  }
  input:focus, select:focus { outline:none; border-color:var(--accent); box-shadow:0 0 0 3px rgba(0,200,150,0.15); }
  .row2 { display:grid; grid-template-columns:1fr 1fr; gap:0 16px; }
  .actions { display:flex; justify-content:flex-end; gap:10px; margin-top:26px; }
  .btn {
    display:inline-flex; align-items:center; gap:8px; padding:11px 22px; border-radius:8px; border:none;
    font-size:0.9rem; font-weight:700; cursor:pointer; text-decoration:none;
  }
  .btn-primary { background:linear-gradient(135deg,var(--primary),var(--primary-light)); color:#fff; }
  .btn-primary:hover { filter:brightness(1.08); }
  .btn-secondary { background:var(--border); color:var(--text); }
  .btn-danger { background:var(--danger); color:#fff; }
  code { background:#f1f3f5; padding:2px 6px; border-radius:5px; font-size:0.85em; }
  .detected-box { background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:14px 16px; font-size:0.85rem; margin:14px 0; }
  .detected-box b { color:var(--primary); }
  .creds-box { background:#fffbea; border:1px solid #ffe9a8; border-radius:10px; padding:16px 18px; margin:16px 0; font-size:0.86rem; }
  .creds-box code { background:#fff; }
</style>
</head>
<body>
<div class="wrap">
  <div class="brand">
    <div class="name">PharmaWholesale UK</div>
    <div class="sub">Web Installer</div>
  </div>
HTML;
    }

    private function pageFooter(): void
    {
        echo '</div></body></html>';
    }

    private function stepIndicator(int $current): void
    {
        $labels = [1 => '1', 2 => '2', 3 => '3', 4 => '4'];
        echo '<div class="steps">';
        foreach ($labels as $n => $label) {
            $cls = $n === $current ? 'active' : ($n < $current ? 'done' : '');
            echo "<span class=\"{$cls}\">" . ($n < $current ? '&check;' : $label) . '</span>';
        }
        echo '</div>';
    }

    private function renderLocked(): void
    {
        $baseInfo = $this->detectBaseUrl();
        $this->pageHeader('Already Installed');
        ?>
        <div class="card">
          <div class="card-icon success"><i class="bi bi-check-circle-fill"></i></div>
          <h1>Installation Already Complete</h1>
          <p class="muted">
            This installer has already run and is now locked to prevent
            accidental re-installation (which could wipe your data).
          </p>
          <div class="alert alert-info">
            <i class="bi bi-info-circle"></i>
            Go to your application at
            <a href="<?= $this->h($baseInfo['baseUrl']) ?>/login.php"><?= $this->h($baseInfo['baseUrl']) ?>/login.php</a>
          </div>
          <p class="muted small">
            Public <code>?force=reinstall</code> is disabled on locked installs.
            To reinstall: remove <code>install.lock</code> from the server via CLI,
            or supply a one-time <code>GDP_REINSTALL_SECRET</code> with
            <code>?force=reinstall&amp;reinstall_secret=…</code> on non-production hosts only.
            Re-running the installer <strong>can overwrite data</strong> — back up first.
          </p>
        </div>
        <?php
        $this->pageFooter();
    }

    private function renderStep1(): void
    {
        $checks = $this->checkRequirements();
        $hasBlockingFail = false;
        foreach ($checks as [$label, $pass, $level]) {
            if ($level === 'bad') { $hasBlockingFail = true; }
        }
        $baseInfo = $this->detectBaseUrl();

        $this->pageHeader('System Check');
        echo '<div class="card">';
        $this->stepIndicator(1);
        echo '<h1>Welcome to PharmaWholesale UK</h1>';
        echo '<p class="muted">Let\'s verify your server meets the requirements before installing.</p>';

        echo '<div class="detected-box">';
        echo '<b>Detected install location:</b> ' . $this->h($baseInfo['baseUrl']) . '<br>';
        echo '</div>';

        echo '<h2>Requirements</h2>';
        echo '<table class="checklist">';
        foreach ($checks as [$label, $pass, $level]) {
            $icon = $level === 'ok' ? '&check; OK' : ($level === 'warnc' ? '&#9888; Warning' : '&times; Missing');
            echo '<tr><td>' . $this->h($label) . '</td><td class="' . $level . '">' . $icon . '</td></tr>';
        }
        echo '</table>';

        if ($hasBlockingFail) {
            echo '<div class="alert alert-error"><i class="bi bi-x-circle"></i><div>One or more required checks failed. Fix these on your server (enable the extension, upgrade PHP, or set file permissions) then reload this page.</div></div>';
        } else {
            echo '<div class="alert alert-success"><i class="bi bi-check-circle"></i><div>All required checks passed. You can proceed to database setup.</div></div>';
        }

        echo '<div class="actions">';
        if (!$hasBlockingFail) {
            echo '<a class="btn btn-primary" href="' . $this->h($this->installUrl('step=2')) . '">Continue &rarr;</a>';
        } else {
            echo '<a class="btn btn-secondary" href="' . $this->h($this->installUrl('step=1')) . '">Re-Check</a>';
        }
        echo '</div>';
        echo '</div>';
        $this->pageFooter();
    }

    private function renderStep2(): void
    {
        $baseInfo = $this->detectBaseUrl();
        $formErrors = [];
        $vals = [
            'db_host'   => 'localhost',
            'db_port'   => '3306',
            'db_name'   => 'pharma_wholesale',
            'db_user'   => '',
            'db_pass'   => '',
            'app_url'   => $baseInfo['baseUrl'],
            'timezone'  => 'Europe/London',
            'app_env'   => 'demo',
            'create_db' => '1',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach ($vals as $k => $default) {
                if ($k === 'create_db') { $vals[$k] = isset($_POST[$k]) ? '1' : '0'; continue; }
                $vals[$k] = trim((string)($_POST[$k] ?? $default));
            }

            if ($vals['db_host'] === '') { $formErrors[] = 'Database host is required.'; }
            if ($vals['db_name'] === '') { $formErrors[] = 'Database name is required.'; }
            if ($vals['db_user'] === '') { $formErrors[] = 'Database username is required.'; }
            if ($vals['app_url'] === '') { $formErrors[] = 'Application URL is required.'; }

            if (empty($formErrors)) {
                [$connOk, $connMsg] = $this->testDbConnection($vals['db_host'], $vals['db_port'], $vals['db_user'], $vals['db_pass']);
                if (!$connOk) {
                    $formErrors[] = 'Could not connect to MySQL: ' . $connMsg;
                } else {
                    $_SESSION['install_cfg'] = $vals;
                    header('Location: ' . $this->installUrl('step=3'));
                    exit;
                }
            }
        }

        $this->pageHeader('Database Setup');
        echo '<div class="card">';
        $this->stepIndicator(2);
        echo '<h1>Database Configuration</h1>';
        echo '<p class="muted">Enter your MySQL 5.7+ / MariaDB connection details.</p>';

        if ($formErrors) {
            echo '<div class="alert alert-error"><i class="bi bi-x-circle"></i><div><strong>Please fix the following:</strong><ul>';
            foreach ($formErrors as $e) { echo '<li>' . $this->h($e) . '</li>'; }
            echo '</ul></div></div>';
        }
        ?>
        <form method="POST" action="<?= $this->h($this->installUrl('step=2')) ?>">
          <div class="row2">
            <div>
              <label>Database Host</label>
              <input type="text" name="db_host" value="<?= $this->h($vals['db_host']) ?>" required>
            </div>
            <div>
              <label>Database Port</label>
              <input type="text" name="db_port" value="<?= $this->h($vals['db_port']) ?>">
            </div>
          </div>

          <label>Database Name</label>
          <input type="text" name="db_name" value="<?= $this->h($vals['db_name']) ?>" required>

          <div class="row2">
            <div>
              <label>Database Username</label>
              <input type="text" name="db_user" value="<?= $this->h($vals['db_user']) ?>" required>
            </div>
            <div>
              <label>Database Password</label>
              <input type="password" name="db_pass" value="<?= $this->h($vals['db_pass']) ?>">
            </div>
          </div>

          <label style="display:flex;align-items:center;gap:8px;margin-top:16px;">
            <input type="checkbox" name="create_db" value="1" style="width:auto;" <?= $vals['create_db'] === '1' ? 'checked' : '' ?>>
            <span style="font-weight:600;color:var(--text);">Create database if it doesn't exist (CREATE DATABASE IF NOT EXISTS)</span>
          </label>

          <label>Application URL <span class="small" style="font-weight:400;">(auto-detected — edit only if wrong)</span></label>
          <input type="text" name="app_url" value="<?= $this->h($vals['app_url']) ?>" required>

          <label>Timezone</label>
          <select name="timezone">
            <?php foreach (['Europe/London','UTC','Asia/Calcutta','America/New_York','Australia/Sydney'] as $tz): ?>
              <option value="<?= $this->h($tz) ?>" <?= $tz === $vals['timezone'] ? 'selected' : '' ?>><?= $this->h($tz) ?></option>
            <?php endforeach; ?>
          </select>

          <label>Environment</label>
          <select name="app_env">
            <?php foreach (['demo' => 'Demo / pilot (recommended for first cPanel install)', 'staging' => 'Staging', 'production' => 'Production', 'local' => 'Local'] as $envKey => $envLabel): ?>
              <option value="<?= $this->h($envKey) ?>" <?= $envKey === $vals['app_env'] ? 'selected' : '' ?>><?= $this->h($envLabel) ?></option>
            <?php endforeach; ?>
          </select>

          <div class="actions">
            <a class="btn btn-secondary" href="<?= $this->h($this->installUrl('step=1')) ?>">&larr; Back</a>
            <button type="submit" class="btn btn-primary">Test Connection &amp; Continue &rarr;</button>
          </div>
        </form>
        <?php
        echo '</div>';
        $this->pageFooter();
    }

    /**
     * Apply initial schema from install.sql in small batches (avoids cPanel timeouts).
     * Returns [done(bool), log(lines), error(?string)].
     *
     * @return array{0:bool,1:list<string>,2:?string}
     */
    private function applyInitialSchemaBatch(PDO $pdo, int $batchSize = 50): array
    {
        @set_time_limit(120);
        $log = [];
        
        if (!is_file($this->sqlFile)) {
            return [false, [], 'Schema file not found: ' . $this->sqlFile];
        }
        
        $sql = file_get_contents($this->sqlFile);
        if ($sql === false) {
            return [false, [], 'Could not read schema file.'];
        }
        
        $allStatements = $this->splitSqlStatements($sql);
        $log[] = 'Parsed ' . count($allStatements) . ' SQL statements from schema dump.';
        
        $batchKey = 'install_schema_batch';
        if (!isset($_SESSION[$batchKey])) {
            $_SESSION[$batchKey] = [
                'statements' => $allStatements,
                'offset' => 0,
                'imported' => 0,
                'skipped' => 0,
            ];
        }
        
        $batch = $_SESSION[$batchKey];
        $statements = $batch['statements'];
        $offset = (int)$batch['offset'];
        $imported = (int)$batch['imported'];
        $skipped = (int)$batch['skipped'];
        
        $slice = array_slice($statements, $offset, $batchSize);
        $log[] = 'Importing batch: statements ' . ($offset + 1) . '–' . ($offset + count($slice)) . ' of ' . count($statements) . '.';
        
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        foreach ($slice as $stmt) {
            $upper = ltrim($stmt);
            if ($upper === '' || stripos($upper, 'START TRANSACTION') === 0 || stripos($upper, 'COMMIT') === 0
                || stripos($upper, 'SET SQL_MODE') === 0 || stripos($upper, 'SET time_zone') === 0
                || stripos($upper, '/*!') === 0) {
                $skipped++;
                continue;
            }
            try {
                $pdo->exec($stmt);
                $imported++;
            } catch (PDOException $e) {
                if ($this->isIdempotentMigrationError($e)) {
                    $skipped++;
                    continue;
                }
                $log[] = 'ERROR (statement failed): ' . $e->getMessage();
                $skipped++;
            }
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        
        $newOffset = $offset + count($slice);
        $_SESSION[$batchKey] = [
            'statements' => $statements,
            'offset' => $newOffset,
            'imported' => $imported,
            'skipped' => $skipped,
        ];
        
        $log[] = "Batch progress: {$imported} imported, {$skipped} skipped.";
        
        $done = $newOffset >= count($statements);
        if ($done) {
            unset($_SESSION[$batchKey]);
            $log[] = "Schema import complete: {$imported} statements imported ({$skipped} skipped).";
        }
        
        return [$done, $log, null];
    }

    /**
     * Apply pending migrations after install.sql (skip already-applied + pre-floor legacy).
     * Returns [done(bool), log(lines), error(?string)].
     *
     * @return array{0:bool,1:list<string>,2:?string}
     */
    private function applyPendingMigrationsBatch(PDO $pdo, int $batchSize = 8): array
    {
        @set_time_limit(120);
        $log = [];
        $migDir = dirname($this->sqlFile) . '/migrations';
        if (!is_dir($migDir)) {
            return [true, ['No migrations/ directory — skipped.'], null];
        }

        $applied = [];
        $maxApplied = 0;
        try {
            $rows = $pdo->query('SELECT migration_key FROM schema_migrations_applied')->fetchAll(PDO::FETCH_COLUMN) ?: [];
            foreach ($rows as $key) {
                $key = (string)$key;
                $applied[$key] = true;
                if (preg_match('/^(\d{3})_/', $key, $m)) {
                    $maxApplied = max($maxApplied, (int)$m[1]);
                }
            }
        } catch (Throwable $e) {
            $log[] = 'Warning: could not read schema_migrations_applied (' . $e->getMessage() . ').';
        }

        $files = glob($migDir . '/*.sql') ?: [];
        natsort($files);
        $pending = [];
        foreach ($files as $migFile) {
            $base = basename($migFile);
            $key = preg_replace('/\.sql$/i', '', $base) ?? $base;
            if (isset($applied[$key]) || isset($applied[$base])) {
                continue;
            }
            $num = preg_match('/^(\d{3})_/', $key, $m) ? (int)$m[1] : 0;
            if ($maxApplied > 0 && $num > 0 && $num <= $maxApplied) {
                continue;
            }
            $pending[] = $migFile;
        }

        if (!$pending) {
            return [true, ['No pending migrations.'], null];
        }

        $slice = array_slice($pending, 0, max(1, $batchSize));
        $log[] = 'Pending migrations: ' . count($pending) . ' (applying next ' . count($slice) . ').';

        foreach ($slice as $migFile) {
            $base = basename($migFile);
            $key = preg_replace('/\.sql$/i', '', $base) ?? $base;
            $migSql = file_get_contents($migFile);
            if ($migSql === false) {
                return [false, $log, 'Could not read migration ' . $base];
            }
            $migSql = preg_replace('/^\s*<\?php\s*/', '', $migSql) ?? $migSql;
            $migStmts = $this->splitSqlStatements($migSql);
            $migOk = 0;
            try {
                foreach ($migStmts as $stmt) {
                    $upper = ltrim($stmt);
                    if ($upper === '' || stripos($upper, 'START TRANSACTION') === 0 || stripos($upper, 'COMMIT') === 0) {
                        continue;
                    }
                    try {
                        $this->execMigrationStatement($pdo, $stmt);
                        $migOk++;
                    } catch (PDOException $e) {
                        if ($this->isIdempotentMigrationError($e)) {
                            continue;
                        }
                        throw $e;
                    }
                }
                try {
                    $chk = $pdo->prepare('SELECT 1 FROM schema_migrations_applied WHERE migration_key=? OR migration_key=? LIMIT 1');
                    $chk->execute([$key, $base]);
                    $exists = (bool)$chk->fetchColumn();
                    $chk->closeCursor();
                    if (!$exists) {
                        $ins = $pdo->prepare('INSERT INTO schema_migrations_applied (migration_key) VALUES (?)');
                        $ins->execute([$key]);
                        $ins->closeCursor();
                    }
                } catch (Throwable $e) {
                    // non-fatal if ledger shape differs
                }
                $log[] = 'Applied migration ' . $base . " ({$migOk} statements).";
            } catch (PDOException $e) {
                return [false, $log, 'Migration failed in ' . $base . ': ' . $e->getMessage()];
            }
        }

        $remaining = count($pending) - count($slice);
        return [$remaining <= 0, $log, null];
    }

    /** Run one migration statement safely (buffered; drain result sets). */
    private function execMigrationStatement(PDO $pdo, string $sql): void
    {
        $sql = trim($sql);
        if ($sql === '') {
            return;
        }
        $stmt = $pdo->query($sql);
        if ($stmt instanceof \PDOStatement) {
            try {
                $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Throwable $e) {
                // non-SELECT statements may not be fetchable
            }
            $stmt->closeCursor();
        }
    }

    private function renderStep3(): void
    {
        if (empty($_SESSION['install_cfg'])) {
            header('Location: ' . $this->installUrl('step=2'));
            exit;
        }
        $cfg = $_SESSION['install_cfg'];
        $log = [];
        $failed = false;
        $migrating = !empty($_SESSION['install_migrate_pending']);

        // Auto-continue schema import batches (avoids cPanel request timeout).
        $importing = !empty($_SESSION['install_schema_pending']);
        if ($importing && $_SERVER['REQUEST_METHOD'] !== 'POST') {
            try {
                @set_time_limit(120);
                [$connOk, $connMsg, $pdo] = $this->testDbConnection($cfg['db_host'], $cfg['db_port'], $cfg['db_user'], $cfg['db_pass']);
                if (!$connOk || !$pdo) {
                    throw new RuntimeException('DB connection failed during schema import continue: ' . $connMsg);
                }
                $pdo->exec('USE `' . str_replace('`', '', $cfg['db_name']) . '`');
                $log = $_SESSION['install_log'] ?? [];
                $log[] = 'Continuing schema import…';
                [$done, $batchLog, $err] = $this->applyInitialSchemaBatch($pdo, 50);
                foreach ($batchLog as $line) {
                    $log[] = $line;
                }
                if ($err) {
                    throw new RuntimeException($err);
                }
                $_SESSION['install_log'] = $log;
                if (!$done) {
                    header('Location: ' . $this->installUrl('step=3&import=1'));
                    exit;
                }
                unset($_SESSION['install_schema_pending']);
                $log[] = 'Schema import complete. Applying pending migrations…';
            } catch (Throwable $e) {
                $failed = true;
                $log[] = 'ERROR: ' . $e->getMessage();
                unset($_SESSION['install_schema_pending']);
            }
        }

        // Auto-continue migration batches (avoids cPanel request timeout).
        if ($migrating && $_SERVER['REQUEST_METHOD'] !== 'POST') {
            try {
                @set_time_limit(120);
                [$connOk, $connMsg, $pdo] = $this->testDbConnection($cfg['db_host'], $cfg['db_port'], $cfg['db_user'], $cfg['db_pass']);
                if (!$connOk || !$pdo) {
                    throw new RuntimeException('DB connection failed during migration continue: ' . $connMsg);
                }
                $pdo->exec('USE `' . str_replace('`', '', $cfg['db_name']) . '`');
                $log = $_SESSION['install_log'] ?? [];
                $log[] = 'Continuing pending migrations…';
                [$done, $batchLog, $err] = $this->applyPendingMigrationsBatch($pdo, 8);
                foreach ($batchLog as $line) {
                    $log[] = $line;
                }
                if ($err) {
                    throw new RuntimeException($err);
                }
                $_SESSION['install_log'] = $log;
                if (!$done) {
                    $_SESSION['install_migrate_pending'] = true;
                    header('Location: ' . $this->installUrl('step=3&migrate=1'));
                    exit;
                }
                unset($_SESSION['install_migrate_pending']);
                $this->finalizeInstall($pdo, $cfg, $log);
                return;
            } catch (Throwable $e) {
                $failed = true;
                $log[] = 'ERROR: ' . $e->getMessage();
                unset($_SESSION['install_migrate_pending']);
            }
        }

        // Auto-continue schema import batches (avoids cPanel request timeout).
        $importing = !empty($_SESSION['install_schema_pending']);
        if ($importing && $_SERVER['REQUEST_METHOD'] !== 'POST') {
            try {
                @set_time_limit(120);
                [$connOk, $connMsg, $pdo] = $this->testDbConnection($cfg['db_host'], $cfg['db_port'], $cfg['db_user'], $cfg['db_pass']);
                if (!$connOk || !$pdo) {
                    throw new RuntimeException('DB connection failed during schema import continue: ' . $connMsg);
                }
                $pdo->exec('USE `' . str_replace('`', '', $cfg['db_name']) . '`');
                $log = $_SESSION['install_log'] ?? [];
                $log[] = 'Continuing schema import…';
                [$done, $batchLog, $err] = $this->applyInitialSchemaBatch($pdo, 50);
                foreach ($batchLog as $line) {
                    $log[] = $line;
                }
                if ($err) {
                    throw new RuntimeException($err);
                }
                $_SESSION['install_log'] = $log;
                if (!$done) {
                    header('Location: ' . $this->installUrl('step=3&import=1'));
                    exit;
                }
                unset($_SESSION['install_schema_pending']);
                $log[] = 'Schema import complete. Applying pending migrations…';
            } catch (Throwable $e) {
                $failed = true;
                $log[] = 'ERROR: ' . $e->getMessage();
                unset($_SESSION['install_schema_pending']);
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_install'])) {
            try {
                @set_time_limit(180);
                [$connOk, $connMsg, $pdo] = $this->testDbConnection($cfg['db_host'], $cfg['db_port'], $cfg['db_user'], $cfg['db_pass']);
                if (!$connOk || !$pdo) {
                    throw new RuntimeException('DB connection failed: ' . $connMsg);
                }
                $log[] = "Connected to MySQL server (version {$connMsg}).";

                if ($cfg['create_db'] === '1') {
                    $this->ensureDatabase($pdo, $cfg['db_name']);
                    $log[] = "Database `{$cfg['db_name']}` ensured (created if missing).";
                }

                $pdo->exec('USE `' . str_replace('`', '', $cfg['db_name']) . '`');

                $tableCount = 0;
                try {
                    $tableCount = (int)$pdo->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchColumn();
                } catch (Throwable $e) {
                    $tableCount = 0;
                }
                $hasUsers = false;
                try {
                    $hasUsers = (bool)$pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
                } catch (Throwable $e) {
                    $hasUsers = false;
                }

                $requiredTables = ['users', 'suppliers', 'invoices', 'products', 'activity_log', 'permissions'];
                $existingTables = [];
                try {
                    $existingTables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) ?: [];
                } catch (Throwable $e) {
                    $existingTables = [];
                }
                $missingRequired = array_diff($requiredTables, $existingTables);
                $hasCompleteSchema = !$missingRequired;

                if ($hasCompleteSchema) {
                    $log[] = "Existing complete schema detected ({$tableCount} tables) — skipped install.sql import; applying pending migrations only.";
                } else {
                    $log[] = "Incomplete schema detected ({$tableCount} tables, missing: " . implode(', ', $missingRequired) . ") — running full install.sql import.";
                    if ($tableCount > 0) {
                        $log[] = "Warning: database already contains {$tableCount} tables. Conflicting statements will be skipped.";
                    }

                    [$schemaDone, $schemaLog, $schemaErr] = $this->applyInitialSchemaBatch($pdo, 50);
                    foreach ($schemaLog as $line) {
                        $log[] = $line;
                    }
                    if ($schemaErr) {
                        throw new RuntimeException($schemaErr);
                    }
                    if (!$schemaDone) {
                        $_SESSION['install_log'] = $log;
                        $_SESSION['install_schema_pending'] = true;
                        header('Location: ' . $this->installUrl('step=3&import=1'));
                        exit;
                    }
                    unset($_SESSION['install_schema_pending']);
                }

                // Apply incremental GDP migrations (Temperature Excursions, Phase 0, etc.)
                [$migDone, $migBatchLog, $migErr] = $this->applyPendingMigrationsBatch($pdo, 8);
                foreach ($migBatchLog as $line) {
                    $log[] = $line;
                }
                if ($migErr) {
                    throw new RuntimeException($migErr);
                }
                if (!$migDone) {
                    $_SESSION['install_log'] = $log;
                    $_SESSION['install_migrate_pending'] = true;
                    header('Location: ' . $this->installUrl('step=3&migrate=1'));
                    exit;
                }ssion/agent_d79187dc-84ec-4ab8-a9b6-dd357f9c7b79
                }

                $requiredTables = ['users', 'suppliers', 'invoices', 'products', 'activity_log', 'permissions'];
                $existing = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
                $missing = array_diff($requiredTables, $existing);
                if ($missing) {
                    throw new RuntimeException('Schema verification failed — missing tables: ' . implode(', ', $missing));
                }
                $log[] = 'Schema verified: all core tables present (' . count($existing) . ' tables total).';

                [$done, $batchLog, $err] = $this->applyPendingMigrationsBatch($pdo, 8);
                foreach ($batchLog as $line) {
                    $log[] = $line;
                }
                if ($err) {
                    throw new RuntimeException($err);
                }
                if (!$done) {
                    $_SESSION['install_log'] = $log;
                    $_SESSION['install_migrate_pending'] = true;
                    header('Location: ' . $this->installUrl('step=3&migrate=1'));
                    exit;
                }

                $this->finalizeInstall($pdo, $cfg, $log);
                return;
            } catch (Throwable $e) {
                $failed = true;
                $log[] = 'ERROR: ' . $e->getMessage();
            }
        }

        $this->pageHeader('Confirm Installation');
        echo '<div class="card">';
        $this->stepIndicator(3);
        echo '<h1>Review &amp; Install</h1>';

        echo '<div class="detected-box">';
        echo '<b>Host:</b> ' . $this->h($cfg['db_host']) . ':' . $this->h($cfg['db_port']) . '<br>';
        echo '<b>Database:</b> ' . $this->h($cfg['db_name']) . '<br>';
        echo '<b>User:</b> ' . $this->h($cfg['db_user']) . '<br>';
        echo '<b>Application URL:</b> ' . $this->h($cfg['app_url']) . '<br>';
        echo '<b>Create DB if missing:</b> ' . ($cfg['create_db'] === '1' ? 'Yes' : 'No');
        echo '</div>';

        echo '<div class="alert alert-info"><i class="bi bi-info-circle"></i><div>'
            . 'Imports <code>install.sql</code>, then applies only <strong>pending</strong> migrations in small batches '
            . '(avoids cPanel timeouts). Rewrites <code>app/config.php</code> when finished.'
            . '</div></div>';

        if (!empty($_GET['migrate']) && !$failed && empty($log)) {
            echo '<div class="alert alert-info"><i class="bi bi-hourglass-split"></i><div>Applying migrations… this page continues automatically.</div></div>';
            echo '<meta http-equiv="refresh" content="1;url=' . $this->h($this->installUrl('step=3&migrate=1')) . '">';
        }

        if ($log) {
            $cls = $failed ? 'alert-error' : 'alert-success';
            echo '<div class="alert ' . $cls . '"><i class="bi bi-terminal"></i><div><strong>Install log:</strong><ul>';
            foreach ($log as $line) {
                echo '<li>' . $this->h($line) . '</li>';
            }
            echo '</ul></div></div>';
        }

        if (!$migrating || $failed) {
            echo '<form method="POST" action="' . $this->h($this->installUrl('step=3')) . '">';
            echo '<div class="actions">';
            echo '<a class="btn btn-secondary" href="' . $this->h($this->installUrl('step=2')) . '">&larr; Back</a>';
            echo '<button type="submit" name="confirm_install" value="1" class="btn btn-primary">Run Installation</button>';
            echo '</div></form>';
        } else {
            echo '<p class="muted">Leave this tab open — migrations continue automatically.</p>';
            echo '<a class="btn btn-primary" href="' . $this->h($this->installUrl('step=3&migrate=1')) . '">Continue now</a>';
        }

        echo '</div>';
        $this->pageFooter();
    }

    /** @param list<string> $log */
    private function finalizeInstall(PDO $pdo, array $cfg, array $log): void
    {
        $userCount = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $log[] = "Verified 'users' table is queryable ({$userCount} user record(s) found).";

        if (!$this->writeConfigFile($cfg)) {
            throw new RuntimeException('Failed to write app/config.php. Check file permissions on app/.');
        }
        $log[] = 'app/config.php updated with your database credentials and detected APP_URL.';

        $verify = $this->verifyInstallThroughApp($cfg);
        if (!$verify['ok']) {
            throw new RuntimeException('Post-install verification failed: ' . $verify['message']);
        }
        $log[] = 'Live verification passed: app/config.php successfully connects and reads the database.';

        @file_put_contents($this->lockFile, "Installed on " . date('c') . "\nBase URL: {$cfg['app_url']}\n");
        $log[] = 'install.lock created — installer is now locked against accidental re-run.';

        unset($_SESSION['install_cfg'], $_SESSION['force_reinstall'], $_SESSION['install_log'], $_SESSION['install_migrate_pending']);
        $_SESSION['install_done'] = ['log' => $log, 'app_url' => $cfg['app_url']];
        header('Location: ' . $this->installUrl('step=4'));
        exit;
    }

    private function renderStep4(): void
    {
        if (empty($_SESSION['install_done'])) {
            header('Location: ' . $this->installUrl('step=1'));
            exit;
        }
        $done = $_SESSION['install_done'];
        $log = $done['log'];
        $appUrl = $done['app_url'];

        $this->pageHeader('Install Complete');
        echo '<div class="card">';
        $this->stepIndicator(4);
        echo '<div class="card-icon success"><i class="bi bi-check-circle-fill"></i></div>';
        echo '<h1>Installation Successful</h1>';
        echo '<p class="muted">PharmaWholesale UK has been installed and verified at:</p>';
        echo '<div class="detected-box" style="text-align:center;font-size:1rem;"><b>' . $this->h($appUrl) . '</b></div>';

        echo '<div class="alert alert-success"><i class="bi bi-terminal"></i><div><strong>Full install log:</strong><ul>';
        foreach ($log as $line) { echo '<li>' . $this->h($line) . '</li>'; }
        echo '</ul></div></div>';

        echo '<div class="creds-box">';
        echo '<b>&#9888; Default login (you will be forced to change password):</b><br>';
        echo 'Admin: <code>admin@pharma.com</code> / <code>Admin@1234</code><br>';
        echo 'RP: <code>rp@pharma.com</code> / <code>Staff@1234</code>';
        echo '</div>';

        echo '<div class="alert alert-info"><i class="bi bi-shield-lock"></i><div>For security, remove public access to <code>install.php</code> now, or leave it — it is locked by <code>install.lock</code> and will refuse to run again unless forced.</div></div>';

        echo '<div class="actions">';
        echo '<a class="btn btn-primary" href="' . $this->h($appUrl) . '/login.php">Go to Login &rarr;</a>';
        echo '</div>';

        echo '</div>';
        $this->pageFooter();

        unset($_SESSION['install_done']);
    }
}

if (!function_exists('session_start_guard')) {
    /** Session::start() already ran in bootstrap.php; this is a no-op safety net. */
    function session_start_guard(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
}
