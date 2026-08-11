-- Phase 1f+ — Add complaint to evidence_attachments.record_type enum
-- Idempotent.

SET @has := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='evidence_attachments' AND COLUMN_NAME='record_type'
    AND COLUMN_TYPE LIKE '%complaint%'
);
SET @s := IF(@has=0,
  "ALTER TABLE `evidence_attachments` MODIFY COLUMN `record_type` enum('supplier','customer','contractor','product','batch','dispatch','recall','deviation','capa','complaint','audit','training','premises','accounts','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other'",
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('021_phase1f_evidence_complaint_type');
