-- Phase 4e — GDP Gap Analysis status workflow engine
-- Adds status_changed_at. draft→final; void via SoftLifecycle.
-- Transitions enforced in app (GdpGapAnalysis::TRANSITIONS). Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='gdp_gap_analyses' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `gdp_gap_analyses` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('081_phase4e_gdp_gap_analysis_status_workflow');
