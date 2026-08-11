-- Phase 2bg — SOP Read & Sign acknowledge flow (checkbox + name stamp + password / optional full e-sign)
-- Critical SOPs still require EsignService when sops.requires_full_esign=1.
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sop_signoffs' AND COLUMN_NAME='ack_mode');
SET @sql := IF(@c=0,
  'ALTER TABLE `sop_signoffs` ADD COLUMN `ack_mode` enum(''acknowledge'',''full_esign'') NOT NULL DEFAULT ''acknowledge'' AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sop_signoffs' AND COLUMN_NAME='acknowledge_confirmed');
SET @sql := IF(@c=0,
  'ALTER TABLE `sop_signoffs` ADD COLUMN `acknowledge_confirmed` tinyint(1) NOT NULL DEFAULT 0 AFTER `ack_mode`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sop_signoffs' AND COLUMN_NAME='name_stamp');
SET @sql := IF(@c=0,
  'ALTER TABLE `sop_signoffs` ADD COLUMN `name_stamp` varchar(150) DEFAULT NULL AFTER `acknowledge_confirmed`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('262_phase2bg_sop_signoff_acknowledge');
