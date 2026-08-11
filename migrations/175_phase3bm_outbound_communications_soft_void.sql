-- Phase 3bm — Outbound Communications SoftLifecycle soft void harden
-- status already includes void (draft/queued/sent/failed/void) from 123.
-- Ensures void_reason + status_changed_at. SoftLifecycle void; hard delete blocked in app.
-- Idempotent.

SET @c := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='outbound_communications' AND COLUMN_NAME='status' AND COLUMN_TYPE LIKE '%void%'
);
SET @sql := IF(@c=0,
  'ALTER TABLE `outbound_communications` MODIFY COLUMN `status` enum(''draft'',''queued'',''sent'',''failed'',''void'') NOT NULL DEFAULT ''draft''',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='outbound_communications' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `outbound_communications` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='outbound_communications' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `outbound_communications` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('175_phase3bm_outbound_communications_soft_void');
