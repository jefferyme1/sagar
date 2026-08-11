# dm+d → Portal Product Import

Seed Product Master with NHS dm+d pack names, manufacturer, pack size hints, and **GTIN barcodes** so pack scans can resolve like a pharmacy system.

## 1. Download dm+d (owner)

1. Create / sign in to [TRUD](https://isd.digital.nhs.uk/trud).
2. Subscribe to **NHS Dictionary of Medicines and Devices** (and supplementary if GTIN is separate).
3. Download the latest XML release. You need at least:
   - `f_amp*.xml`
   - `f_ampp*.xml`
   - `f_gtin*.xml` (barcode mapping)
   - optional: `f_lookup*.xml` (supplier names)

Accept TRUD / OGL licence terms. This is not FMD/NMVS verification data.

## 2. Convert to portal CSV

```bash
php scripts/dmd_to_portal_csv.php \
  --in=/path/to/extracted/dmd/xml \
  --out=./storage/tmp/dmd_products.csv \
  --name-contains=Paracetamol
```

Useful flags:
- `--name-contains=X` — only matching packs (recommended; full file is huge)
- `--limit=500` — cap rows for a first import
- `--include-no-gtin` — include packs with no barcode (not useful for scanning)

## 3. Import in the portal

1. Open **Data Imports** → target **Products**.
2. Paste the CSV (or use template columns).
3. **Validate**, then advance status to **Imported** (needs Products create permission).

## 4. Scan packs

1. Use a **2D Data Matrix** USB scanner.
2. Go to **Batch / Stock → New Batch**.
3. Scan into **Pack scan** — batch + expiry from the code; name / manufacturer / strength / pack from Product Master when GTIN matches.

## Mapping

| Portal CSV | dm+d source |
|------------|-------------|
| name | AMPP `NM` |
| sku | AMPP `APPID` |
| barcode | GTIN (normalized GTIN-14) |
| manufacturer | Lookup supplier via AMP `SUPPCD` |
| strength / form / pack_size / category | Parsed from pack name (best-effort) |
| storage_profile_code | `ambient` default |
