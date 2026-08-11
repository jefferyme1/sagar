-- Phase 2b — QMS linkage FKs (CAPA sources, Change Control impacts, Risk reverse link)
-- Idempotent.

-- CAPA source FKs beyond deviation/audit
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='capas' AND COLUMN_NAME='complaint_id');
SET @s := IF(@c=0, 'ALTER TABLE `capas` ADD COLUMN `complaint_id` int(10) UNSIGNED DEFAULT NULL AFTER `supplier_audit_id`, ADD KEY `idx_capa_complaint` (`complaint_id`)', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c2 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='capas' AND COLUMN_NAME='mhra_inspection_id');
SET @s2 := IF(@c2=0, 'ALTER TABLE `capas` ADD COLUMN `mhra_inspection_id` int(10) UNSIGNED DEFAULT NULL AFTER `complaint_id`, ADD KEY `idx_capa_inspection` (`mhra_inspection_id`)', 'SELECT 1');
PREPARE stmt2 FROM @s2; EXECUTE stmt2; DEALLOCATE PREPARE stmt2;

SET @c3 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='capas' AND COLUMN_NAME='recall_id');
SET @s3 := IF(@c3=0, 'ALTER TABLE `capas` ADD COLUMN `recall_id` int(10) UNSIGNED DEFAULT NULL AFTER `mhra_inspection_id`, ADD KEY `idx_capa_recall` (`recall_id`)', 'SELECT 1');
PREPARE stmt3 FROM @s3; EXECUTE stmt3; DEALLOCATE PREPARE stmt3;

-- Change Control controlled impact FKs (narrative text columns retained)
SET @c4 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='change_controls' AND COLUMN_NAME='risk_assessment_id');
SET @s4 := IF(@c4=0, 'ALTER TABLE `change_controls` ADD COLUMN `risk_assessment_id` int(10) UNSIGNED DEFAULT NULL AFTER `risk_assessment`, ADD KEY `idx_cc_risk` (`risk_assessment_id`)', 'SELECT 1');
PREPARE stmt4 FROM @s4; EXECUTE stmt4; DEALLOCATE PREPARE stmt4;

SET @c5 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='change_controls' AND COLUMN_NAME='primary_sop_id');
SET @s5 := IF(@c5=0, 'ALTER TABLE `change_controls` ADD COLUMN `primary_sop_id` int(10) UNSIGNED DEFAULT NULL AFTER `sop_impact`, ADD KEY `idx_cc_sop` (`primary_sop_id`)', 'SELECT 1');
PREPARE stmt5 FROM @s5; EXECUTE stmt5; DEALLOCATE PREPARE stmt5;

SET @c6 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='change_controls' AND COLUMN_NAME='equipment_asset_id');
SET @s6 := IF(@c6=0, 'ALTER TABLE `change_controls` ADD COLUMN `equipment_asset_id` int(10) UNSIGNED DEFAULT NULL AFTER `equipment_impact`, ADD KEY `idx_cc_equipment` (`equipment_asset_id`)', 'SELECT 1');
PREPARE stmt6 FROM @s6; EXECUTE stmt6; DEALLOCATE PREPARE stmt6;

-- Risk Assessment reverse link to CC
SET @c7 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='risk_assessments' AND COLUMN_NAME='change_control_id');
SET @s7 := IF(@c7=0, 'ALTER TABLE `risk_assessments` ADD COLUMN `change_control_id` int(10) UNSIGNED DEFAULT NULL AFTER `id`, ADD KEY `idx_risk_cc` (`change_control_id`)', 'SELECT 1');
PREPARE stmt7 FROM @s7; EXECUTE stmt7; DEALLOCATE PREPARE stmt7;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('015_phase2b_qms_linkage');
