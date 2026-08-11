<?php
/**
 * Search base-path dedup — Global Search suggestion URLs must not double the
 * app subfolder (e.g. /new_release_2026_07_30/new_release_2026_07_30/).
 *
 * Run: php scripts/tests/search_base_url_dedup_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$failures = 0;
$pass = static function (string $n): void {
    echo "PASS  {$n}\n";
};
$fail = static function (string $n, string $why) use (&$failures): void {
    echo "FAIL  {$n}: {$why}\n";
    $failures++;
};

/**
 * Mirror of PharmaUI.globalSearch.resolveAppUrl (assets/js/pharma.js).
 * Keep in sync with the JS implementation.
 */
$resolveAppUrl = static function (string $baseUrl, string $url): string {
    if ($url === '') {
        return $url;
    }
    if (preg_match('#^https?://#i', $url) === 1) {
        return $url;
    }
    $base = rtrim($baseUrl, '/');
    if ($base !== '' && ($url === $base || $url === $base . '/' || str_starts_with($url, $base . '/'))) {
        return $url;
    }
    if (str_starts_with($url, '/')) {
        return $base . $url;
    }
    return ($base !== '' ? $base . '/' : '') . $url;
};

$src = (string)file_get_contents($root . '/assets/js/pharma.js');

if (preg_match('/resolveAppUrl\s*:\s*function\s*\(\s*url\s*\)/', $src) === 1) {
    $pass('pharma_js_defines_resolveAppUrl');
} else {
    $fail('pharma_js_defines_resolveAppUrl', 'shared resolver missing');
}

if (substr_count($src, 'this.baseUrl + item.url') === 0
    && !preg_match("/item\.url\.startsWith\('http'\)\s*\?\s*item\.url\s*:\s*\(this\.baseUrl\s*\+\s*item\.url\)/", $src)
) {
    $pass('pharma_js_removed_naive_concat');
} else {
    $fail('pharma_js_removed_naive_concat', 'legacy baseUrl + item.url join still present');
}

if (preg_match('/itemHtml\s*:\s*function[\s\S]{0,500}?this\.resolveAppUrl\(\s*item\.url\s*\)/', $src) === 1) {
    $pass('itemHtml_uses_resolveAppUrl');
} else {
    $fail('itemHtml_uses_resolveAppUrl', 'itemHtml does not call resolveAppUrl');
}

if (preg_match('/goToItem\s*:\s*function[\s\S]{0,300}?this\.resolveAppUrl\(\s*item\.url\s*\)/', $src) === 1) {
    $pass('goToItem_uses_resolveAppUrl');
} else {
    $fail('goToItem_uses_resolveAppUrl', 'goToItem does not call resolveAppUrl');
}

$base = '/new_release_2026_07_30';

$cases = [
    'already_prefixed_page_url' => [
        $base,
        $base . '/',
        $base . '/',
    ],
    'already_prefixed_search_page' => [
        $base,
        $base . '/search',
        $base . '/search',
    ],
    'unprefixed_record_url' => [
        $base,
        '/customer/5',
        $base . '/customer/5',
    ],
    'absolute_external_url' => [
        $base,
        'https://example.com/x',
        'https://example.com/x',
    ],
    'absolute_http_external_url' => [
        $base,
        'http://example.com/y',
        'http://example.com/y',
    ],
    'relative_url' => [
        $base,
        'customer/5',
        $base . '/customer/5',
    ],
    'empty_base_record_url' => [
        '',
        '/customer/5',
        '/customer/5',
    ],
    'empty_base_relative_url' => [
        '',
        'customer/5',
        'customer/5',
    ],
    'empty_base_prefixed_path' => [
        '',
        '/new_release_2026_07_30/',
        '/new_release_2026_07_30/',
    ],
];

foreach ($cases as $name => [$b, $in, $want]) {
    $got = $resolveAppUrl($b, $in);
    if ($got === $want) {
        $pass($name);
    } else {
        $fail($name, "expected [{$want}] got [{$got}]");
    }
}

// Staging defect regression: Dashboard page suggestion must not double the folder.
$gotDash = $resolveAppUrl($base, $base . '/');
$brokenDash = $base . $base . '/';
if ($gotDash === $base . '/' && $gotDash !== $brokenDash) {
    $pass('no_doubled_staging_base');
} else {
    $fail('no_doubled_staging_base', "expected [{$base}/] not [{$brokenDash}]; got [{$gotDash}]");
}

echo $failures === 0
    ? "\nALL SEARCH BASE URL DEDUP TESTS PASSED\n"
    : "\n{$failures} SEARCH BASE URL DEDUP TEST(S) FAILED\n";
exit($failures === 0 ? 0 : 1);
