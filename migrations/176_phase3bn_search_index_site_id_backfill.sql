-- Phase 3bn — search_index.site_id backfill from source tables
-- Does NOT DROP legacy `site` varchar (display + filter fallback).
-- Fills site_id where module/record_id matches a source row with site_id;
-- refreshes site name snapshot from site_profiles when site_id is set.
-- Idempotent.

-- stock_batches
UPDATE search_index si
INNER JOIN stock_batches src ON src.id = si.record_id AND src.site_id IS NOT NULL
LEFT JOIN site_profiles sp ON sp.id = src.site_id
SET si.site_id = src.site_id,
    si.site = COALESCE(NULLIF(TRIM(sp.site_name), ''), si.site)
WHERE si.module = 'stock_batches'
  AND (si.site_id IS NULL OR si.site_id <> src.site_id OR (si.site IS NULL OR si.site = ''));

-- sops (company-wide may remain NULL — only copy when source has site_id)
UPDATE search_index si
INNER JOIN sops src ON src.id = si.record_id AND src.site_id IS NOT NULL
LEFT JOIN site_profiles sp ON sp.id = src.site_id
SET si.site_id = src.site_id,
    si.site = COALESCE(NULLIF(TRIM(sp.site_name), ''), si.site)
WHERE si.module = 'sops'
  AND (si.site_id IS NULL OR si.site_id <> src.site_id OR (si.site IS NULL OR si.site = ''));

-- capas
UPDATE search_index si
INNER JOIN capas src ON src.id = si.record_id AND src.site_id IS NOT NULL
LEFT JOIN site_profiles sp ON sp.id = src.site_id
SET si.site_id = src.site_id,
    si.site = COALESCE(NULLIF(TRIM(sp.site_name), ''), si.site)
WHERE si.module = 'capas'
  AND (si.site_id IS NULL OR si.site_id <> src.site_id OR (si.site IS NULL OR si.site = ''));

-- deviations
UPDATE search_index si
INNER JOIN deviations src ON src.id = si.record_id AND src.site_id IS NOT NULL
LEFT JOIN site_profiles sp ON sp.id = src.site_id
SET si.site_id = src.site_id,
    si.site = COALESCE(NULLIF(TRIM(sp.site_name), ''), si.site)
WHERE si.module = 'deviations'
  AND (si.site_id IS NULL OR si.site_id <> src.site_id OR (si.site IS NULL OR si.site = ''));

-- recalls
UPDATE search_index si
INNER JOIN recalls src ON src.id = si.record_id AND src.site_id IS NOT NULL
LEFT JOIN site_profiles sp ON sp.id = src.site_id
SET si.site_id = src.site_id,
    si.site = COALESCE(NULLIF(TRIM(sp.site_name), ''), si.site)
WHERE si.module = 'recalls'
  AND (si.site_id IS NULL OR si.site_id <> src.site_id OR (si.site IS NULL OR si.site = ''));

-- dispatches
UPDATE search_index si
INNER JOIN dispatches src ON src.id = si.record_id AND src.site_id IS NOT NULL
LEFT JOIN site_profiles sp ON sp.id = src.site_id
SET si.site_id = src.site_id,
    si.site = COALESCE(NULLIF(TRIM(sp.site_name), ''), si.site)
WHERE si.module = 'dispatches'
  AND (si.site_id IS NULL OR si.site_id <> src.site_id OR (si.site IS NULL OR si.site = ''));

-- Optional: match leftover NULL site_id by exact site name/code snapshot (not city free-text)
UPDATE search_index si
INNER JOIN site_profiles sp
  ON si.site_id IS NULL
 AND si.site IS NOT NULL AND TRIM(si.site) <> ''
 AND (LOWER(TRIM(si.site)) = LOWER(TRIM(sp.site_name)) OR LOWER(TRIM(si.site)) = LOWER(TRIM(sp.site_code)))
SET si.site_id = sp.id,
    si.site = sp.site_name
WHERE si.site_id IS NULL;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('176_phase3bn_search_index_site_id_backfill');
