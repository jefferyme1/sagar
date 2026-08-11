-- Phase 3as — search_index.site_id for site_profiles filtering
-- Keeps legacy `site` varchar as display label (synced from profile name on rebuild).
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='search_index' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `search_index` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `site`, ADD KEY `idx_search_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Optional FK when no orphan site_ids (fresh column is all NULL until rebuild)
SET @orphans := (SELECT COUNT(*) FROM search_index WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='search_index' AND CONSTRAINT_NAME='fk_search_index_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `search_index` ADD CONSTRAINT `fk_search_index_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('151_phase3as_search_index_site_id');
