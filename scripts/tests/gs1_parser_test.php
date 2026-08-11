<?php
/**
 * GS1 pack parser — unit tests (no DB).
 * Run: php scripts/tests/gs1_parser_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/app/bootstrap.php';

use App\Services\Gs1Parser;

$fail = 0;
function check(bool $ok, string $label): void
{
    global $fail;
    echo ($ok ? 'PASS' : 'FAIL') . "  {$label}\n";
    if (!$ok) {
        $fail++;
    }
}

$p = Gs1Parser::parse('(01)05060448880013(17)271231(10)BATCH99(21)SN123');
check($p['ok'] === true, 'parentheses form ok');
check($p['gtin'] === '05060448880013', 'gtin from parentheses');
check($p['batch_number'] === 'BATCH99', 'batch from parentheses');
check($p['expiry_date'] === '2027-12-31', 'expiry from parentheses');
check($p['serial'] === 'SN123', 'serial from parentheses');

$p2 = Gs1Parser::parse('01050604488800131727123110BATCH99');
check($p2['ok'] === true, 'element string ok');
check($p2['gtin'] === '05060448880013', 'gtin element string');
check($p2['batch_number'] === 'BATCH99', 'batch element string');
check($p2['expiry_date'] === '2027-12-31', 'expiry element string');

$p3 = Gs1Parser::parse('5060448880013');
check($p3['ok'] === true && $p3['gtin'] === '05060448880013', 'plain EAN padded to GTIN-14');

$p4 = Gs1Parser::parse('(17)270600(10)LOT');
check($p4['ok'] === true && $p4['expiry_date'] === '2027-06-30', 'day 00 → month end');

$p5 = Gs1Parser::parse('not-a-code');
check($p5['ok'] === false, 'garbage rejected');

check(Gs1Parser::normalizeGtin('5060448880013') === '05060448880013', 'normalizeGtin pad');

// Scanner noise / common formats
$p6 = Gs1Parser::parse(']d201050604488800131727123110BATCH99');
check($p6['ok'] === true && $p6['gtin'] === '05060448880013', 'AIM ]d2 prefix');

$p7 = Gs1Parser::parse('5 060 448 880 013');
check($p7['ok'] === true && $p7['gtin'] === '05060448880013', 'spaced EAN digits');

$p8 = Gs1Parser::parse('5037563003235');
check($p8['ok'] === true && strlen((string)$p8['gtin']) === 14, 'plain 13-digit EAN');

// Long dm+d / SKU digit string must NOT be carved into a false GTIN
$p9 = Gs1Parser::parse('41105411000001107');
check($p9['ok'] === false || $p9['gtin'] === null, '17-digit SKU is not a false GTIN');

exit($fail > 0 ? 1 : 0);
