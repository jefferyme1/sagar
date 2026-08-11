<?php
namespace App\Services;

/**
 * Lightweight GS1 Application Identifier parser for medicine pack Data Matrix / barcode strings.
 * Supports AIs 01 (GTIN), 10 (batch), 17 (expiry YYMMDD), 21 (serial).
 * Ops data capture only — not FMD/NMVS verification.
 */
class Gs1Parser
{
    /** Fixed-length AIs (digits after AI code). */
    private const FIXED = [
        '01' => 14,
        '17' => 6,
    ];

    /** Variable-length AIs terminated by FNC1 (GS) or end / next known AI. */
    private const VARIABLE = ['10', '21'];

    /**
     * @return array{
     *   ok:bool,
     *   raw:string,
     *   gtin:?string,
     *   batch_number:?string,
     *   expiry_date:?string,
     *   serial:?string,
     *   message:string
     * }
     */
    public static function parse(string $raw): array
    {
        $original = trim($raw);
        $empty = [
            'ok' => false,
            'raw' => $original,
            'gtin' => null,
            'batch_number' => null,
            'expiry_date' => null,
            'serial' => null,
            'message' => 'Empty scan.',
        ];
        if ($original === '') {
            return $empty;
        }

        $normalized = self::preprocess($original);
        $fields = [];

        // Human-readable parentheses form: (01)…(17)…(10)…
        if (str_contains($normalized, '(')) {
            $fields = self::parseParentheses($normalized);
        }

        // Plain retail barcode / GTIN (allow spaces/dashes already stripped in preprocess)
        if ($fields === [] && preg_match('/^\d{8,14}$/', $normalized)) {
            $fields = ['01' => self::normalizeGtin($normalized)];
        }

        // Compact GS1 element string (often starts with 01…………)
        if ($fields === [] && preg_match('/^01\d{14}/', $normalized)) {
            $fields = self::parseElementString($normalized);
        }

        // Still nothing — try element string anyway (may start after junk we couldn't strip)
        if ($fields === []) {
            $fields = self::parseElementString($normalized);
        }

        // Fallback: find AI 01 + 14 digits anywhere
        if ($fields === [] || empty($fields['01'])) {
            if (preg_match('/\(01\)\s*(\d{8,14})/', $original, $m)
                || preg_match('/(?:^|[^0-9])01(\d{14})/', $normalized, $m)
            ) {
                $fields['01'] = self::normalizeGtin($m[1]);
            }
        }

        // Fallback: plain barcode digit run (8–14 only). Do NOT carve a false GTIN
        // out of longer dm+d / SKU digit strings (15+).
        if (empty($fields['01'])) {
            $allDigits = preg_replace('/\D+/', '', $normalized) ?? '';
            if (strlen($allDigits) >= 8 && strlen($allDigits) <= 14) {
                $fields['01'] = self::normalizeGtin($allDigits);
            } elseif (strlen($allDigits) <= 14 && preg_match_all('/\d{8,14}/', $normalized, $runs) && !empty($runs[0])) {
                usort($runs[0], static fn($a, $b) => strlen($b) <=> strlen($a));
                $fields['01'] = self::normalizeGtin($runs[0][0]);
            }
        }

        // Batch / expiry from parentheses even if GTIN came from fallback
        if (str_contains($original, '(')) {
            $paren = self::parseParentheses($original);
            foreach (['10', '17', '21'] as $ai) {
                if (!isset($fields[$ai]) && isset($paren[$ai])) {
                    $fields[$ai] = $paren[$ai];
                }
            }
        }

        $gtin = isset($fields['01']) ? self::normalizeGtin((string)$fields['01']) : null;
        if ($gtin === '') {
            $gtin = null;
        }
        $batch = isset($fields['10']) ? trim((string)$fields['10']) : null;
        $serial = isset($fields['21']) ? trim((string)$fields['21']) : null;
        $expiry = isset($fields['17']) ? self::expiryYymmddToIso((string)$fields['17']) : null;

        if ($gtin === null && $batch === null && $expiry === null) {
            $preview = strlen($original) > 48 ? substr($original, 0, 48) . '…' : $original;
            return [
                'ok' => false,
                'raw' => $original,
                'gtin' => null,
                'batch_number' => null,
                'expiry_date' => null,
                'serial' => null,
                'message' => 'Could not parse GS1 pack data from: "' . $preview . '". Paste the product barcode digits only (8–14 numbers), or a full GS1 code starting with 01 / (01).',
            ];
        }

        return [
            'ok' => true,
            'raw' => $original,
            'gtin' => $gtin,
            'batch_number' => $batch !== '' ? $batch : null,
            'expiry_date' => $expiry,
            'serial' => $serial !== '' ? $serial : null,
            'message' => 'Parsed.',
        ];
    }

    /** Clean common scanner prefixes / separators before AI parsing. */
    private static function preprocess(string $raw): string
    {
        $s = trim($raw);
        // AIM symbology identifiers: ]C1 ]d2 ]e0 ]Q3 (exactly "]"+2 chars)
        $s = preg_replace('/^\][A-Za-z0-9]{2}/', '', $s) ?? $s;
        // Some scanners emit "d2" / "C1" without bracket
        $s = preg_replace('/^(d2|C1|e0|Q3|GS)/i', '', $s) ?? $s;
        // FNC1 / Group Separator variants
        $s = str_replace(["\x1d", '~', "\x1e"], '|', $s);
        // Soft hyphens / odd unicode spaces
        $s = str_replace(["\xc2\xad", "\xe2\x80\x8b", "\xe2\x80\x8c"], '', $s);
        // Keep digits, letters, parentheses, pipe; drop other punctuation/spaces for element parse
        // But preserve '(' ')' for parentheses form detection
        if (str_contains($s, '(')) {
            $s = preg_replace('/\s+/', '', $s) ?? $s;
            return $s;
        }
        // Plain / element: remove spaces and dashes between digits
        $s = preg_replace('/[\s\-]+/', '', $s) ?? $s;
        return $s;
    }

    /** @return array<string,string> */
    private static function parseParentheses(string $raw): array
    {
        $out = [];
        if (preg_match_all('/\((\d{2,4})\)([^\(]*)/', $raw, $m, PREG_SET_ORDER)) {
            foreach ($m as $match) {
                $ai = $match[1];
                $val = trim($match[2]);
                if ($ai === '01') {
                    $val = self::normalizeGtin($val);
                }
                $out[$ai] = $val;
            }
        }
        return $out;
    }

    /** @return array<string,string> */
    private static function parseElementString(string $raw): array
    {
        // Normalise FNC1 / Group Separator
        $s = str_replace(["\x1d", '~'], '|', $raw);
        $s = preg_replace('/\s+/', '', $s) ?? $s;
        $out = [];
        $i = 0;
        $len = strlen($s);

        while ($i < $len) {
            if ($s[$i] === '|') {
                $i++;
                continue;
            }
            if ($i + 2 > $len) {
                break;
            }
            $ai = substr($s, $i, 2);
            $i += 2;

            if (isset(self::FIXED[$ai])) {
                $n = self::FIXED[$ai];
                if ($i + $n > $len) {
                    break;
                }
                $out[$ai] = substr($s, $i, $n);
                $i += $n;
                continue;
            }

            if (in_array($ai, self::VARIABLE, true)) {
                $end = $len;
                $gs = strpos($s, '|', $i);
                if ($gs !== false) {
                    $end = $gs;
                } else {
                    // Stop before a following fixed AI if present
                    foreach (array_keys(self::FIXED) as $nextAi) {
                        $pos = strpos($s, $nextAi, $i);
                        if ($pos !== false && $pos < $end && self::looksLikeAiBoundary($s, $pos)) {
                            $end = min($end, $pos);
                        }
                    }
                    foreach (self::VARIABLE as $nextAi) {
                        if ($nextAi === $ai) {
                            continue;
                        }
                        $pos = strpos($s, $nextAi, $i + 1);
                        if ($pos !== false && $pos < $end) {
                            $candidate = substr($s, $pos, 2);
                            if (in_array($candidate, self::VARIABLE, true) || isset(self::FIXED[$candidate])) {
                                $end = $pos;
                            }
                        }
                    }
                }
                $out[$ai] = substr($s, $i, $end - $i);
                $i = ($gs !== false && $gs === $end) ? $end + 1 : $end;
                continue;
            }

            // Unknown AI — abort remaining parse to avoid garbage
            break;
        }

        return $out;
    }

    private static function looksLikeAiBoundary(string $s, int $pos): bool
    {
        $ai = substr($s, $pos, 2);
        if (!isset(self::FIXED[$ai])) {
            return false;
        }
        $n = self::FIXED[$ai];
        $payload = substr($s, $pos + 2, $n);
        return strlen($payload) === $n && ctype_digit($payload);
    }

    public static function normalizeGtin(string $gtin): string
    {
        $digits = preg_replace('/\D+/', '', $gtin) ?? '';
        if ($digits === '') {
            return '';
        }
        // Store / match as 14-digit GTIN when shorter retail codes are scanned
        if (strlen($digits) < 14) {
            $digits = str_pad($digits, 14, '0', STR_PAD_LEFT);
        }
        return substr($digits, -14);
    }

    /** YYMMDD → Y-m-d (day 00 → last day of month). */
    public static function expiryYymmddToIso(string $yymmdd): ?string
    {
        $yymmdd = preg_replace('/\D+/', '', $yymmdd) ?? '';
        if (strlen($yymmdd) !== 6 || !ctype_digit($yymmdd)) {
            return null;
        }
        $yy = (int)substr($yymmdd, 0, 2);
        $mm = (int)substr($yymmdd, 2, 2);
        $dd = (int)substr($yymmdd, 4, 2);
        if ($mm < 1 || $mm > 12) {
            return null;
        }
        $year = 2000 + $yy;
        if ($dd === 0) {
            $dd = (int)date('t', mktime(0, 0, 0, $mm, 1, $year));
        }
        if (!checkdate($mm, $dd, $year)) {
            return null;
        }
        return sprintf('%04d-%02d-%02d', $year, $mm, $dd);
    }
}
