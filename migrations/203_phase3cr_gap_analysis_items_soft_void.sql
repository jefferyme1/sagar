-- Phase 3cr — gdp_gap_analysis_items SoftLifecycle soft void
-- Domain RAG colour stays on `status` (green/amber/red).
-- SoftLifecycle uses `row_status` active/void (+ void_reason). Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='gdp_gap_analysis_items' AND COLUMN_NAME='row_status');
SET @sql := IF(@c=0,
  'ALTER TABLE `gdp_gap_analysis_items` ADD COLUMN `row_status` enum(''active'',''void'') NOT NULL DEFAULT ''active'' AFTER `status`, ADD KEY `idx_gap_item_row_status` (`row_status`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='gdp_gap_analysis_items' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `gdp_gap_analysis_items` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `row_status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('203_phase3cr_gap_analysis_items_soft_void');
