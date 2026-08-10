<?php
/**
 * Physical install.php
 *
 * All other "pages" in this app (login.php, dashboard.php, suppliers.php,
 * etc.) are virtual routes handled by .htaccess rewriting to
 * index.php?route=xxx. install.php is deliberately a REAL file instead,
 * so the first-run setup wizard is reachable even if mod_rewrite/.htaccess
 * isn't fully working yet on this host - you need the installer precisely
 * to diagnose/fix an environment that isn't fully configured.
 */

$_GET['route'] = 'install';
require __DIR__ . '/index.php';
