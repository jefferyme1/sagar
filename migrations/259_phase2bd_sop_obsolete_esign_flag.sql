-- Phase 2bd — SOP obsolete-archived status + critical full e-sign flag
-- Status clarity: effective / superseded / obsolete (archived) / void
-- Idempotent.

SET @sql := 'ALTER TABLE `sops` MODIFY COLUMN `status` enum(''draft'',''under_review'',''approved'',''effective'',''superseded'',''obsolete'',''void'') NOT NULL DEFAULT ''draft''';
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sops' AND COLUMN_NAME='requires_full_esign');
SET @sql := IF(@c=0,
  'ALTER TABLE `sops` ADD COLUMN `requires_full_esign` tinyint(1) NOT NULL DEFAULT 0 AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('259_phase2bd_sop_obsolete_esign_flag');
