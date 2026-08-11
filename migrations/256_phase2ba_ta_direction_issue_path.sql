-- Phase 2ba — Technical Agreements bidirectional pack (direction + generate/issue path + inbound fields)
-- Idempotent.

-- Direction: outbound AARJAY template vs inbound counterparty TA
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='technical_agreements' AND COLUMN_NAME='direction');
SET @sql := IF(@c=0,
  'ALTER TABLE `technical_agreements` ADD COLUMN `direction` enum(''outbound_aarjay_template'',''inbound_counterparty'') NOT NULL DEFAULT ''outbound_aarjay_template'' AFTER `agreement_type`, ADD KEY `idx_ta_direction` (`direction`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Expand status: generated / issued / signed for outbound generate→issue path
SET @sql := 'ALTER TABLE `technical_agreements` MODIFY COLUMN `status` enum(''draft'',''under_review'',''generated'',''issued'',''signed'',''active'',''expired'',''superseded'',''void'') NOT NULL DEFAULT ''draft''';
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Inbound: their TA PDF path (also mirrored into attachments), RP review notes, optional countersign
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='technical_agreements' AND COLUMN_NAME='inbound_source_file');
SET @sql := IF(@c=0,
  'ALTER TABLE `technical_agreements` ADD COLUMN `inbound_source_file` varchar(255) DEFAULT NULL AFTER `signed_copy_file`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='technical_agreements' AND COLUMN_NAME='rp_review_notes');
SET @sql := IF(@c=0,
  'ALTER TABLE `technical_agreements` ADD COLUMN `rp_review_notes` text DEFAULT NULL AFTER `inbound_source_file`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='technical_agreements' AND COLUMN_NAME='countersign_optional');
SET @sql := IF(@c=0,
  'ALTER TABLE `technical_agreements` ADD COLUMN `countersign_optional` tinyint(1) NOT NULL DEFAULT 1 AFTER `rp_review_notes`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='technical_agreements' AND COLUMN_NAME='countersigned_by');
SET @sql := IF(@c=0,
  'ALTER TABLE `technical_agreements` ADD COLUMN `countersigned_by` int unsigned DEFAULT NULL AFTER `countersign_optional`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='technical_agreements' AND COLUMN_NAME='countersigned_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `technical_agreements` ADD COLUMN `countersigned_at` datetime DEFAULT NULL AFTER `countersigned_by`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('256_phase2ba_ta_direction_issue_path');
