-- Phase 3de / key 227 — qualifications + technical_agreements site_id → site_profiles
-- Backfill: creator primary site, then first active site_profiles row.
-- SoftLifecycle / TRANSITIONS unchanged. Idempotent.

-- ── qualifications ──────────────────────────────────────────────────
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='qualifications' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `qualifications` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `created_by`, ADD KEY `idx_qual_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE qualifications q
SET q.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = q.created_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE q.site_id IS NULL AND q.created_by IS NOT NULL;

UPDATE qualifications q
SET q.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE q.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM qualifications WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='qualifications' AND CONSTRAINT_NAME='fk_qualifications_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `qualifications` ADD CONSTRAINT `fk_qualifications_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ── technical_agreements ────────────────────────────────────────────
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='technical_agreements' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `technical_agreements` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `created_by`, ADD KEY `idx_ta_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE technical_agreements ta
SET ta.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = ta.created_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE ta.site_id IS NULL AND ta.created_by IS NOT NULL;

UPDATE technical_agreements ta
SET ta.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE ta.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM technical_agreements WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='technical_agreements' AND CONSTRAINT_NAME='fk_technical_agreements_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `technical_agreements` ADD CONSTRAINT `fk_technical_agreements_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('227_phase3de_qualification_ta_site_id');
