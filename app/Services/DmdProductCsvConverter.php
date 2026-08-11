<?php
namespace App\Services;

/**
 * Convert NHS dm+d XML extracts (TRUD) into portal Product CSV for Data Import.
 *
 * Expected files in the input directory (names may include release suffixes):
 *   f_amp*.xml   — Actual Medicinal Products (name, supplier code)
 *   f_ampp*.xml  — Actual Medicinal Product Packs (pack description)
 *   f_gtin*.xml  — AMPP ↔ GTIN barcode mapping (often in supplementary pack)
 *   f_lookup*.xml — optional supplier names (SUPPLIER / SUPPCD)
 *
 * Owner must download dm+d from TRUD under OGL / TRUD licence terms.
 * This is ops Product Master seeding — not FMD verification.
 */
class DmdProductCsvConverter
{
    /**
     * @return array{ok:bool,message:string,rows:int,path:?string,skipped_no_gtin:int}
     */
    public function convertDirectory(string $inputDir, string $outputCsv, array $options = []): array
    {
        $inputDir = rtrim($inputDir, '/\\');
        if (!is_dir($inputDir)) {
            return ['ok' => false, 'message' => 'Input directory not found.', 'rows' => 0, 'path' => null, 'skipped_no_gtin' => 0];
        }

        $requireGtin = !array_key_exists('require_gtin', $options) || !empty($options['require_gtin']);
        $nameFilter = trim((string)($options['name_contains'] ?? ''));
        $limit = max(0, (int)($options['limit'] ?? 0));

        $ampFile = $this->findFile($inputDir, '/^f_amp\d/i') ?: $this->findFile($inputDir, '/f_amp/i');
        $amppFile = $this->findFile($inputDir, '/^f_ampp\d/i') ?: $this->findFile($inputDir, '/f_ampp/i');
        $gtinFile = $this->findFile($inputDir, '/f_gtin/i');
        $lookupFile = $this->findFile($inputDir, '/f_lookup/i');

        if (!$ampFile || !$amppFile) {
            return [
                'ok' => false,
                'message' => 'Need f_amp*.xml and f_ampp*.xml in the directory (download NHSBSA dm+d from TRUD).',
                'rows' => 0,
                'path' => null,
                'skipped_no_gtin' => 0,
            ];
        }

        // Load smaller indexes; stream huge AMPP file (avoids 128MB+ memory blowups).
        $suppliers = $lookupFile ? $this->loadSuppliers($lookupFile) : [];
        $amps = $this->loadAmps($ampFile);
        $gtins = $gtinFile ? $this->loadGtins($gtinFile) : [];

        $headers = [
            'name', 'sku', 'category', 'barcode', 'manufacturer', 'generic_name', 'brand',
            'form', 'strength', 'pack_size', 'unit', 'storage_profile_code', 'notes',
        ];

        $fh = fopen($outputCsv, 'wb');
        if (!$fh) {
            return ['ok' => false, 'message' => 'Cannot write output CSV.', 'rows' => 0, 'path' => null, 'skipped_no_gtin' => 0];
        }
        fputcsv($fh, $headers, ',', '"', '\\');

        $rows = 0;
        $skippedNoGtin = 0;
        $this->streamElements($amppFile, 'AMPP', function (array $el) use (
            &$rows,
            &$skippedNoGtin,
            $fh,
            $amps,
            $gtins,
            $suppliers,
            $requireGtin,
            $nameFilter,
            $limit
        ) {
            if ($limit > 0 && $rows >= $limit) {
                return;
            }
            $appid = $el['APPID'] ?? $el['AMPPID'] ?? '';
            if ($appid === '' || ($el['INVALID'] ?? '') === '1') {
                return;
            }
            $gtinList = $gtins[$appid] ?? [];
            if ($requireGtin && !$gtinList) {
                $skippedNoGtin++;
                return;
            }
            $apid = (string)($el['APID'] ?? '');
            $amp = $amps[$apid] ?? null;
            $name = (string)($el['NM'] ?? ($amp['nm'] ?? ''));
            if ($name === '') {
                return;
            }
            if ($nameFilter !== '' && stripos($name, $nameFilter) === false) {
                return;
            }

            $supplierCode = (string)($amp['suppcd'] ?? '');
            $manufacturer = $suppliers[$supplierCode] ?? '';
            $gtin = $gtinList[0] ?? '';
            if ($gtin !== '') {
                $gtin = Gs1Parser::normalizeGtin($gtin);
            }

            $parsed = $this->parsePackName($name);
            $row = [
                $name,
                $appid,
                $parsed['category'],
                $gtin,
                $manufacturer,
                (string)($amp['desc'] ?? ''),
                '',
                $parsed['form'],
                $parsed['strength'],
                $parsed['pack_size'],
                'each',
                'ambient',
                'Imported from dm+d AMPP ' . $appid . ($supplierCode !== '' ? '; SUPPCD ' . $supplierCode : ''),
            ];
            fputcsv($fh, $row, ',', '"', '\\');
            $rows++;
        });
        fclose($fh);

        $msg = "Wrote {$rows} product row(s)";
        if ($skippedNoGtin > 0) {
            $msg .= "; skipped {$skippedNoGtin} pack(s) with no GTIN";
        }
        if (!$gtinFile) {
            $msg .= ' (warning: no f_gtin*.xml — barcodes empty; place GTIN file from dm+d / supplementary pack)';
        }

        return ['ok' => true, 'message' => $msg, 'rows' => $rows, 'path' => $outputCsv, 'skipped_no_gtin' => $skippedNoGtin];
    }

    private function findFile(string $dir, string $pattern): ?string
    {
        $files = scandir($dir) ?: [];
        foreach ($files as $f) {
            if ($f === '.' || $f === '..') {
                continue;
            }
            if (!preg_match('/\.xml$/i', $f)) {
                continue;
            }
            if (preg_match($pattern, $f)) {
                // Prefer AMP over AMPP when pattern is f_amp — avoid matching f_ampp
                if (stripos($pattern, 'f_amp') !== false && stripos($pattern, 'ampp') === false) {
                    if (preg_match('/f_ampp/i', $f)) {
                        continue;
                    }
                }
                return $dir . DIRECTORY_SEPARATOR . $f;
            }
        }
        return null;
    }

    /** @return array<string,string> SUPPCD => name */
    private function loadSuppliers(string $file): array
    {
        $out = [];
        $this->streamElements($file, 'SUPPLIER', function (array $el) use (&$out) {
            $code = $el['SUPPCD'] ?? $el['CD'] ?? '';
            $name = $el['DESC'] ?? $el['NM'] ?? '';
            if ($code !== '' && $name !== '') {
                $out[$code] = $name;
            }
        });
        return $out;
    }

    /** @return array<string,array{nm:string,desc:string,suppcd:string}> */
    private function loadAmps(string $file): array
    {
        $out = [];
        $this->streamElements($file, 'AMP', function (array $el) use (&$out) {
            $apid = $el['APID'] ?? '';
            if ($apid === '') {
                return;
            }
            $out[$apid] = [
                'nm' => $el['NM'] ?? '',
                'desc' => $el['DESC'] ?? ($el['NM'] ?? ''),
                'suppcd' => $el['SUPPCD'] ?? '',
            ];
        });
        return $out;
    }

    /** @return array<string,array{nm:string,apid:string}> */
    private function loadAmpps(string $file): array
    {
        $out = [];
        $this->streamElements($file, 'AMPP', function (array $el) use (&$out) {
            $appid = $el['APPID'] ?? $el['AMPPID'] ?? '';
            if ($appid === '') {
                return;
            }
            // Skip invalid / discontinued when coded
            if (($el['INVALID'] ?? '') === '1') {
                return;
            }
            $out[$appid] = [
                'nm' => $el['NM'] ?? '',
                'apid' => $el['APID'] ?? '',
            ];
        });
        return $out;
    }

    /** @return array<string,list<string>> AMPPID => [gtin,…] (active only) */
    private function loadGtins(string $file): array
    {
        $out = [];
        $reader = new \XMLReader();
        if (!$reader->open($file)) {
            return [];
        }
        while ($reader->read()) {
            if ($reader->nodeType !== \XMLReader::ELEMENT || $reader->localName !== 'AMPP') {
                continue;
            }
            $xml = $reader->readOuterXML();
            if ($xml === '') {
                continue;
            }
            $sx = @simplexml_load_string($xml);
            if (!$sx) {
                continue;
            }
            $amppid = trim((string)($sx->AMPPID ?? $sx->APPID ?? ''));
            if ($amppid === '') {
                continue;
            }
            foreach ($sx->GTINDATA as $gd) {
                $gtin = trim((string)($gd->GTIN ?? ''));
                $end = trim((string)($gd->ENDDT ?? ''));
                if ($gtin === '') {
                    continue;
                }
                if ($end !== '' && $end < date('Y-m-d')) {
                    continue;
                }
                $out[$amppid][] = $gtin;
            }
        }
        $reader->close();
        return $out;
    }

    /**
     * Stream top-level repeating elements by local name into associative child maps.
     * @param callable(array<string,string>):void $fn
     */
    private function streamElements(string $file, string $element, callable $fn): void
    {
        $reader = new \XMLReader();
        if (!$reader->open($file)) {
            return;
        }
        while ($reader->read()) {
            if ($reader->nodeType !== \XMLReader::ELEMENT || $reader->localName !== $element) {
                continue;
            }
            $xml = $reader->readOuterXML();
            if ($xml === '') {
                continue;
            }
            $sx = @simplexml_load_string($xml);
            if (!$sx) {
                continue;
            }
            $map = [];
            foreach ($sx->children() as $child) {
                $map[$child->getName()] = trim((string)$child);
            }
            $fn($map);
        }
        $reader->close();
    }

    /**
     * Best-effort extract strength / form / pack / category from AMPP name.
     * @return array{strength:string,form:string,pack_size:string,category:string}
     */
    public function parsePackName(string $name): array
    {
        $strength = '';
        if (preg_match('/(\d+(?:\.\d+)?\s*(?:mg|mcg|g|ml|%|iu|units?)\b)/i', $name, $m)) {
            $strength = trim($m[1]);
        }

        $form = '';
        $category = 'other';
        $formMap = [
            'tablet' => 'tablet',
            'capsule' => 'capsule',
            'injection' => 'injection',
            'solution' => 'liquid',
            'suspension' => 'liquid',
            'syrup' => 'liquid',
            'oral liquid' => 'liquid',
            'cream' => 'topical',
            'ointment' => 'topical',
            'gel' => 'topical',
            'inhaler' => 'inhaler',
            'pessary' => 'other',
            'suppository' => 'other',
        ];
        $lower = strtolower($name);
        foreach ($formMap as $needle => $cat) {
            if (str_contains($lower, $needle)) {
                $form = $needle;
                $category = $cat;
                break;
            }
        }

        $pack = '';
        if (preg_match('/\b(\d+)\s*(tablet|capsule|sachet|ampoule|vial|ml|dose|unit)s?\b/i', $name, $m)) {
            $pack = $m[1] . ' ' . strtolower($m[2]) . (str_ends_with(strtolower($m[2]), 's') ? '' : '');
            // Prefer "28 tablet" style
            $pack = $m[1];
            if (preg_match('/\b' . preg_quote($m[1], '/') . '\s+([a-z]+)/i', $name, $m2)) {
                $pack = $m[1] . ' ' . strtolower($m2[1]);
            }
        }

        return [
            'strength' => $strength,
            'form' => $form,
            'pack_size' => $pack,
            'category' => $category,
        ];
    }
}
