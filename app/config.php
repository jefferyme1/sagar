<?php
return [
    'database' => [
        'host' => 'YOUR_DB_HOST',
        'port' => 'YOUR_DB_PORT',
        'name' => 'YOUR_DB_NAME',
        'user' => 'YOUR_DB_USER',
        'pass' => 'YOUR_DB_PASSWORD',
    ],
    'app' => [
        'name'     => 'GDP Portal',
        'url'      => 'YOUR_APP_URL',
        'timezone' => 'Europe/London',
    'app' => [
        'name'     => 'GDP Portal',
        'url'      => 'YOUR_APP_URL',
        'timezone' => 'Europe/London',
        /** production | staging | local | demo */
        'env' => 'local',
        'allow_force_reinstall' => false,
        'trusted_proxies' => false,
        /** true = login MFA not forced; high-risk e-sign still requires MFA enrolled */
        'mfa_optional_framework' => true,
        /**
         * Fail-closed when true OR when env is staging/production (unless demo_mode/demo).
         * Demo hosts: set env=demo or demo_mode=true so missing clamscan does not block uploads.
         */
        'malware_scan_required' => false,
        'malware_scan_cmd' => 'clamscan --no-summary --stdout',
        'mfa_force_roles' => ['rp', 'deputy_rp', 'admin'],
        /** When true (or env=demo): show demo banner; soft-skip malware when scanner missing */
        'demo_mode' => false,
    ],ssion/agent_d79187dc-84ec-4ab8-a9b6-dd357f9c7b79
        'demo_mode' => false,
    ],
    'features' => [
        'experimental_ai' => false,
        'experimental_accounting' => false,
        'experimental_qr_labels' => false,
        'experimental_cold_chain_imports' => false,
    ],
];
