-- Phase 2bi — Communication method channels (mailto / WhatsApp contact fields + meeting)
-- Email/WhatsApp require logged summary (enforced in app). Phone/letter/meeting = log only.
-- Idempotent.

SET @sql := 'ALTER TABLE `communication_logs` MODIFY COLUMN `method` enum(''email'',''phone'',''whatsapp'',''portal'',''in_person'',''letter'',''meeting'',''other'') NOT NULL DEFAULT ''email''';
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE communication_logs SET method='meeting' WHERE method='in_person';

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='communication_logs' AND COLUMN_NAME='contact_email');
SET @sql := IF(@c=0,
  'ALTER TABLE `communication_logs` ADD COLUMN `contact_email` varchar(200) DEFAULT NULL AFTER `person_contacted`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='communication_logs' AND COLUMN_NAME='contact_phone');
SET @sql := IF(@c=0,
  'ALTER TABLE `communication_logs` ADD COLUMN `contact_phone` varchar(50) DEFAULT NULL AFTER `contact_email`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('264_phase2bi_communication_method_channels');
