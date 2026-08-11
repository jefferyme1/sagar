-- Phase 5c — extended authority permissions + activity_log hash chain storage + trade override e-sign bind
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='permissions' AND COLUMN_NAME='can_submit');
SET @sql := IF(@c=0, 'ALTER TABLE `permissions` ADD COLUMN `can_submit` tinyint(1) NOT NULL DEFAULT 0 AFTER `can_delete`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='permissions' AND COLUMN_NAME='can_approve');
SET @sql := IF(@c=0, 'ALTER TABLE `permissions` ADD COLUMN `can_approve` tinyint(1) NOT NULL DEFAULT 0 AFTER `can_submit`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='permissions' AND COLUMN_NAME='can_release');
SET @sql := IF(@c=0, 'ALTER TABLE `permissions` ADD COLUMN `can_release` tinyint(1) NOT NULL DEFAULT 0 AFTER `can_approve`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='permissions' AND COLUMN_NAME='can_sign');
SET @sql := IF(@c=0, 'ALTER TABLE `permissions` ADD COLUMN `can_sign` tinyint(1) NOT NULL DEFAULT 0 AFTER `can_release`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='permissions' AND COLUMN_NAME='can_void');
SET @sql := IF(@c=0, 'ALTER TABLE `permissions` ADD COLUMN `can_void` tinyint(1) NOT NULL DEFAULT 0 AFTER `can_sign`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='permissions' AND COLUMN_NAME='can_export');
SET @sql := IF(@c=0, 'ALTER TABLE `permissions` ADD COLUMN `can_export` tinyint(1) NOT NULL DEFAULT 0 AFTER `can_void`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='permissions' AND COLUMN_NAME='can_override');
SET @sql := IF(@c=0, 'ALTER TABLE `permissions` ADD COLUMN `can_override` tinyint(1) NOT NULL DEFAULT 0 AFTER `can_export`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='activity_log' AND COLUMN_NAME='prev_hash');
SET @sql := IF(@c=0, 'ALTER TABLE `activity_log` ADD COLUMN `prev_hash` char(64) DEFAULT NULL AFTER `retention_flag`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='activity_log' AND COLUMN_NAME='content_hash');
SET @sql := IF(@c=0, 'ALTER TABLE `activity_log` ADD COLUMN `content_hash` char(64) DEFAULT NULL AFTER `prev_hash`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='activity_log' AND INDEX_NAME='idx_activity_prev_hash');
SET @sql := IF(@c=0, 'ALTER TABLE `activity_log` ADD KEY `idx_activity_prev_hash` (`prev_hash`)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @t := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='trade_overrides');
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='trade_overrides' AND COLUMN_NAME='approval_signature_id');
SET @sql := IF(@t>0 AND @c=0, 'ALTER TABLE `trade_overrides` ADD COLUMN `approval_signature_id` int unsigned DEFAULT NULL AFTER `approved_role`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('285_phase5c_authority_audit_storage');
