<?php

return [
    'database' => [
        'host' => 'localhost',
        'port' => '3306',
        'name' => 'aarjayhealthcare_aarjayhealthcare_gdp_stage2',
        'user' => 'aarjayhealthcare_gdpstage',
        'pass' => 'Admin@2026',
    ],

    'app' => [
        'name' => 'AARJAY GDP Portal',
        'url' => 'https://demo.aarjayhealthcare.co.uk/new_release_2026_07_30',
        'timezone' => 'Europe/London',

        /* production | staging | local | demo */
        'env' => 'demo',

        'allow_force_reinstall' => false,
        'trusted_proxies' => false,

        /* true = login MFA not forced; high-risk e-sign still requires MFA enrolled */
        'mfa_optional_framework' => true,

        /* Fail-closed when true OR when env is staging/production */
        'malware_scan_required' => false,
        'malware_scan_cmd' => 'clamscan --no-summary --stdout',

        'mfa_force_roles' => ['rp', 'deputy_rp', 'admin'],

        /* Show demo banner and prevent claiming production status */
        'demo_mode' => true,
    ],

    'features' => [
        'experimental_ai' => false,
        'experimental_accounting' => false,
        'experimental_qr_labels' => false,
        'experimental_cold_chain_imports' => false,
    ],
];