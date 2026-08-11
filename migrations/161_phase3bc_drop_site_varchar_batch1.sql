-- Phase 3bc — DROP free-text `site` VARCHAR snapshots (batch 1)
-- Source of truth is site_id → site_profiles. Idempotent.
-- Precondition (enforced by start-portal / apply script): 0 NULL site_id on each table.
-- Does NOT touch search_index.site.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='stock_batches' AND COLUMN_NAME='site');
SET @sql := IF(@c>0, 'ALTER TABLE `stock_batches` DROP COLUMN `site`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='temperature_excursions' AND COLUMN_NAME='site');
SET @sql := IF(@c>0, 'ALTER TABLE `temperature_excursions` DROP COLUMN `site`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='temperature_reviews' AND COLUMN_NAME='site');
SET @sql := IF(@c>0, 'ALTER TABLE `temperature_reviews` DROP COLUMN `site`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='non_saleable_stock' AND COLUMN_NAME='site');
SET @sql := IF(@c>0, 'ALTER TABLE `non_saleable_stock` DROP COLUMN `site`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='premises_checks' AND COLUMN_NAME='site');
SET @sql := IF(@c>0, 'ALTER TABLE `premises_checks` DROP COLUMN `site`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('161_phase3bc_drop_site_varchar_batch1');
