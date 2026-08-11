-- Phase 3k — Cold-chain Import status workflow engine
-- Adds status_changed_at. draft→processed|failed; void via SoftLifecycle.
-- Live API remains blocked. CSV upload path preserved.
-- Transitions enforced in app (ColdChainImport::TRANSITIONS). Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cold_chain_imports' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `cold_chain_imports` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('080_phase3k_cold_chain_import_status_workflow');
