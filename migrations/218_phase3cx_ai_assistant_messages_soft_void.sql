-- Phase 3cx — ai_assistant_messages SoftLifecycle soft void
-- status active/void; void with parent thread (never hard DELETE).
-- Idempotent. Skips if table missing.

SET @t := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='ai_assistant_messages');

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='ai_assistant_messages' AND COLUMN_NAME='status');
SET @sql := IF(@t>0 AND @c=0,
  'ALTER TABLE `ai_assistant_messages` ADD COLUMN `status` enum(''active'',''void'') NOT NULL DEFAULT ''active'' AFTER `message`, ADD KEY `idx_aia_msg_status` (`status`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='ai_assistant_messages' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@t>0 AND @c=0,
  'ALTER TABLE `ai_assistant_messages` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='ai_assistant_messages' AND COLUMN_NAME='void_reason');
SET @sql := IF(@t>0 AND @c=0,
  'ALTER TABLE `ai_assistant_messages` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('218_phase3cx_ai_assistant_messages_soft_void');
