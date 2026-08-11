-- Phase 2 — Quality & Training foundations
-- TA responsibility matrix seed, SOP content hash, Training Matrix↔Record/Signoff FKs.
-- Idempotent.

-- SOP content hash (bound into read-and-sign)
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sops' AND COLUMN_NAME='content_hash');
SET @s := IF(@c=0, 'ALTER TABLE `sops` ADD COLUMN `content_hash` varchar(64) DEFAULT NULL AFTER `file_path`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c2 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sops' AND COLUMN_NAME='supersedes_id');
SET @s2 := IF(@c2=0, 'ALTER TABLE `sops` ADD COLUMN `supersedes_id` int(10) UNSIGNED DEFAULT NULL AFTER `superseded_by_id`, ADD KEY `idx_sop_supersedes` (`supersedes_id`)', 'SELECT 1');
PREPARE stmt2 FROM @s2; EXECUTE stmt2; DEALLOCATE PREPARE stmt2;

-- Signoff bound to exact SOP version hash + optional matrix requirement
SET @c3 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sop_signoffs' AND COLUMN_NAME='sop_content_hash');
SET @s3 := IF(@c3=0, 'ALTER TABLE `sop_signoffs` ADD COLUMN `sop_content_hash` varchar(64) DEFAULT NULL AFTER `sop_title`', 'SELECT 1');
PREPARE stmt3 FROM @s3; EXECUTE stmt3; DEALLOCATE PREPARE stmt3;

SET @c4 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sop_signoffs' AND COLUMN_NAME='matrix_id');
SET @s4 := IF(@c4=0, 'ALTER TABLE `sop_signoffs` ADD COLUMN `matrix_id` int(10) UNSIGNED DEFAULT NULL AFTER `sop_id`, ADD KEY `idx_signoff_matrix` (`matrix_id`)', 'SELECT 1');
PREPARE stmt4 FROM @s4; EXECUTE stmt4; DEALLOCATE PREPARE stmt4;

-- Training matrix can be voided (no hard delete)
ALTER TABLE `training_matrix`
  MODIFY COLUMN `status` enum('required','scheduled','completed','overdue','not_applicable','void') NOT NULL DEFAULT 'required';

-- Training records: allow void status consistently
-- (column is varchar — no enum change needed)

-- Backfill SOP content hashes for existing rows (metadata-based if no file)
UPDATE sops
SET content_hash = SHA2(CONCAT_WS('|', sop_number, version, title, IFNULL(file_path,''), IFNULL(effective_date,''), IFNULL(change_history,'')), 256)
WHERE content_hash IS NULL OR content_hash = '';

-- Seed default GDP responsibility matrix for existing TA(s) that have none
INSERT IGNORE INTO technical_agreement_responsibilities
  (technical_agreement_id, responsibility_code, responsibility_label, responsible_party, obligation_detail, sort_order)
SELECT ta.id, v.code, v.label, v.party, v.detail, v.sort_order
FROM technical_agreements ta
CROSS JOIN (
  SELECT 'cold_chain_storage' AS code, 'Cold chain storage conditions' AS label, 'aarjay' AS party, 'Maintain qualified storage and temperature control at licensed sites.' AS detail, 10 AS sort_order
  UNION ALL SELECT 'cold_chain_transport', 'Cold chain transport', 'counterparty', 'Provide GDP transport with validated cold chain where contracted.', 20
  UNION ALL SELECT 'temperature_monitoring', 'Temperature monitoring & excursion notification', 'shared', 'Monitor continuously; notify the other party of excursions within agreed SLA.', 30
  UNION ALL SELECT 'goods_receipt', 'Goods receipt / handover checks', 'shared', 'Perform identity, quantity, condition and temperature checks at handover.', 40
  UNION ALL SELECT 'recall_coordination', 'Recall coordination', 'shared', 'Support product recall / withdraw within agreed timescales.', 50
  UNION ALL SELECT 'returns_handling', 'Returns handling', 'aarjay', 'Control authorised returns and quarantine decisions.', 60
  UNION ALL SELECT 'complaint_handling', 'Complaint handling', 'shared', 'Investigate and communicate quality complaints with documented outcome.', 70
  UNION ALL SELECT 'documentation', 'Documentation & records', 'shared', 'Retain attributable GDP records; provide on request for inspection.', 80
  UNION ALL SELECT 'training_competency', 'Training & competency', 'aarjay', 'Ensure staff performing GDP activities are trained and assessed.', 90
  UNION ALL SELECT 'deviation_notification', 'Deviation / change notification', 'shared', 'Notify material deviations and changes affecting product quality.', 100
  UNION ALL SELECT 'falsified_medicines', 'Falsified medicine suspicion', 'shared', 'Quarantine and escalate suspected falsified medicines immediately.', 110
  UNION ALL SELECT 'audit_right', 'Audit / inspection access', 'aarjay', 'Right to audit counterparty GDP activities relevant to this agreement.', 120
) v
WHERE NOT EXISTS (
  SELECT 1 FROM technical_agreement_responsibilities r
  WHERE r.technical_agreement_id = ta.id AND r.responsibility_code = v.code
);

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('014_phase2_quality_training');
