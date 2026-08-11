-- Phase 2bh — Communication reason catalog
-- New: training, retraining, reminder, ordering_goods, recall, qualification, complaint, other
-- Remap legacy reasons then tighten enum. Idempotent.

UPDATE communication_logs SET reason='ordering_goods' WHERE reason='order';
UPDATE communication_logs SET reason='other' WHERE reason IN ('invoice','technical_agreement','review','service_request','payment');

-- Expand then tighten (two-step so remapped values exist before drop)
SET @sql := 'ALTER TABLE `communication_logs` MODIFY COLUMN `reason` enum(''recall'',''order'',''invoice'',''technical_agreement'',''review'',''complaint'',''service_request'',''payment'',''other'',''training'',''retraining'',''reminder'',''ordering_goods'',''qualification'') NOT NULL DEFAULT ''other''';
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := 'ALTER TABLE `communication_logs` MODIFY COLUMN `reason` enum(''training'',''retraining'',''reminder'',''ordering_goods'',''recall'',''qualification'',''complaint'',''other'') NOT NULL DEFAULT ''other''';
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('263_phase2bh_communication_reason_catalog');
