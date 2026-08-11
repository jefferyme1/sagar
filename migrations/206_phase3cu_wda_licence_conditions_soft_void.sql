-- Phase 3cu — wda_licence_conditions SoftLifecycle soft void
-- status active/void; sync soft-voids removed catalogue codes (no hard DELETE).
-- Idempotent. (Table existed; no prior hard DELETE wipe — harden for SoftLifecycle.)

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wda_licence_conditions' AND COLUMN_NAME='status');
SET @sql := IF(@c=0,
  'ALTER TABLE `wda_licence_conditions` ADD COLUMN `status` enum(''active'',''void'') NOT NULL DEFAULT ''active'' AFTER `sort_order`, ADD KEY `idx_wlc_status` (`status`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wda_licence_conditions' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `wda_licence_conditions` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wda_licence_conditions' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `wda_licence_conditions` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('206_phase3cu_wda_licence_conditions_soft_void');
