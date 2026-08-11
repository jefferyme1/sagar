-- Phase 3cj — temperature_excursion_batches SoftLifecycle soft void
-- status active/void; soft-void on re-link instead of hard DELETE.
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='temperature_excursion_batches' AND COLUMN_NAME='status');
SET @sql := IF(@c=0,
  'ALTER TABLE `temperature_excursion_batches` ADD COLUMN `status` enum(''active'',''void'') NOT NULL DEFAULT ''active'' AFTER `quarantine_status`, ADD KEY `idx_teb_status` (`status`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='temperature_excursion_batches' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `temperature_excursion_batches` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='temperature_excursion_batches' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `temperature_excursion_batches` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('190_phase3cj_te_batches_soft_void');
