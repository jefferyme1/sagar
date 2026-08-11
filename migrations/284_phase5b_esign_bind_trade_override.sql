-- Phase 5b — e-sign content binding columns + trade override ledger + migration metadata enrich
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='approval_signatures' AND COLUMN_NAME='content_hash');
SET @sql := IF(@c=0, 'ALTER TABLE `approval_signatures` ADD COLUMN `content_hash` char(64) DEFAULT NULL AFTER `meaning`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='approval_signatures' AND COLUMN_NAME='meaning_code');
SET @sql := IF(@c=0, 'ALTER TABLE `approval_signatures` ADD COLUMN `meaning_code` varchar(32) DEFAULT NULL AFTER `meaning`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='approval_signatures' AND COLUMN_NAME='record_version');
SET @sql := IF(@c=0, 'ALTER TABLE `approval_signatures` ADD COLUMN `record_version` varchar(64) DEFAULT NULL AFTER `content_hash`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='approval_signatures' AND COLUMN_NAME='role_at_signing');
SET @sql := IF(@c=0, 'ALTER TABLE `approval_signatures` ADD COLUMN `role_at_signing` varchar(50) DEFAULT NULL AFTER `record_version`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS trade_overrides (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  party_type ENUM('customer','supplier') NOT NULL,
  party_id INT UNSIGNED NOT NULL,
  reason TEXT NOT NULL,
  starts_on DATE NOT NULL,
  expires_on DATE NOT NULL,
  approved_by INT UNSIGNED NOT NULL,
  approved_role VARCHAR(50) NOT NULL,
  status ENUM('active','expired','void') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_trade_override_party (party_type, party_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='schema_migrations_applied' AND COLUMN_NAME='checksum');
SET @sql := IF(@c=0, 'ALTER TABLE `schema_migrations_applied` ADD COLUMN `checksum` char(64) DEFAULT NULL, ADD COLUMN `started_at` datetime DEFAULT NULL, ADD COLUMN `finished_at` datetime DEFAULT NULL, ADD COLUMN `result` varchar(20) DEFAULT ''applied'', ADD COLUMN `error_message` text DEFAULT NULL, ADD COLUMN `app_version` varchar(50) DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('284_phase5b_esign_bind_trade_override');
