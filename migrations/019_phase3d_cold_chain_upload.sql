-- Phase 3d — Cold-chain import file path + void_reason
-- Idempotent. CSV upload stores path; live API remains stub-only.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cold_chain_imports' AND COLUMN_NAME='source_file_path');
SET @s := IF(@c=0, 'ALTER TABLE `cold_chain_imports` ADD COLUMN `source_file_path` varchar(255) DEFAULT NULL AFTER `raw_payload`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c2 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cold_chain_imports' AND COLUMN_NAME='void_reason');
SET @s2 := IF(@c2=0, 'ALTER TABLE `cold_chain_imports` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status`', 'SELECT 1');
PREPARE stmt2 FROM @s2; EXECUTE stmt2; DEALLOCATE PREPARE stmt2;

SET @c3 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cold_chain_imports' AND COLUMN_NAME='notes');
SET @s3 := IF(@c3=0, 'ALTER TABLE `cold_chain_imports` ADD COLUMN `notes` text DEFAULT NULL AFTER `void_reason`', 'SELECT 1');
PREPARE stmt3 FROM @s3; EXECUTE stmt3; DEALLOCATE PREPARE stmt3;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('019_phase3d_cold_chain_upload');
