-- Phase 4j — gdp_gap_analysis_items.status_changed_at
-- Item statuses are RAG colours (green/amber/red), not a forward workflow.
-- Timestamp only when status colour changes. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='gdp_gap_analysis_items' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `gdp_gap_analysis_items` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('149_phase4j_gap_item_status_changed_at');
