-- Phase 1ai — Supplier Licence status workflow + SoftLifecycle void
-- Schema had is_active only; add status enum (active/inactive/void) synced from is_active.
-- Path: active↔inactive. SoftLifecycle void. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_licences' AND COLUMN_NAME='status');
SET @sql := IF(@c=0,
  'ALTER TABLE `supplier_licences` ADD COLUMN `status` enum(''active'',''inactive'',''void'') NOT NULL DEFAULT ''active'' AFTER `is_active`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Backfill from is_active (skip already-void rows if re-run)
UPDATE `supplier_licences`
SET `status` = CASE WHEN `is_active` = 1 THEN 'active' ELSE 'inactive' END
WHERE `status` <> 'void' OR `status` IS NULL;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_licences' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `supplier_licences` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_licences' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `supplier_licences` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('122_phase1ai_supplier_licence_status_workflow');
