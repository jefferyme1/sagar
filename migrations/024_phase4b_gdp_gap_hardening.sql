-- Phase 4b — GDP Gap Analysis engine depth
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='gdp_gap_analyses' AND COLUMN_NAME='status');
SET @s := IF(@c=0,
  "ALTER TABLE `gdp_gap_analyses` ADD COLUMN `status` enum('draft','final','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft' AFTER `overall_status`, ADD KEY `idx_gap_lifecycle` (`status`)",
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='gdp_gap_analyses' AND COLUMN_NAME='site_id');
SET @s := IF(@c=0,
  'ALTER TABLE `gdp_gap_analyses` ADD COLUMN `site_id` int(10) UNSIGNED DEFAULT NULL AFTER `assessed_by`, ADD KEY `idx_gap_site` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='gdp_gap_analyses' AND COLUMN_NAME='mhra_inspection_id');
SET @s := IF(@c=0,
  'ALTER TABLE `gdp_gap_analyses` ADD COLUMN `mhra_inspection_id` int(10) UNSIGNED DEFAULT NULL AFTER `site_id`, ADD KEY `idx_gap_mhra` (`mhra_inspection_id`)',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='gdp_gap_analyses' AND COLUMN_NAME='finalized_at');
SET @s := IF(@c=0,
  'ALTER TABLE `gdp_gap_analyses` ADD COLUMN `finalized_at` datetime DEFAULT NULL AFTER `summary`, ADD COLUMN `finalized_by` int(10) UNSIGNED DEFAULT NULL AFTER `finalized_at`',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='gdp_gap_analysis_items' AND COLUMN_NAME='source_route');
SET @s := IF(@c=0,
  'ALTER TABLE `gdp_gap_analysis_items` ADD COLUMN `source_route` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `linked_module`',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE gdp_gap_analyses SET status='draft' WHERE status IS NULL OR status='';

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('024_phase4b_gdp_gap_hardening');
