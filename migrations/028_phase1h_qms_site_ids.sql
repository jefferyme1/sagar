-- Phase 1h+ — site_id on Deviations and CAPAs (QMS visibility)
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='deviations' AND COLUMN_NAME='site_id');
SET @s := IF(@c=0,
  'ALTER TABLE `deviations` ADD COLUMN `site_id` int(10) UNSIGNED DEFAULT NULL AFTER `assigned_to`, ADD KEY `idx_dev_site` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='capas' AND COLUMN_NAME='site_id');
SET @s := IF(@c=0,
  'ALTER TABLE `capas` ADD COLUMN `site_id` int(10) UNSIGNED DEFAULT NULL AFTER `assigned_to`, ADD KEY `idx_capa_site` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Best-effort backfill: prefer primary site of assigned_to, else first site profile
UPDATE deviations d
SET d.site_id = COALESCE(
  (SELECT a.site_id FROM user_site_assignments a WHERE a.user_id = d.assigned_to AND a.status='active' ORDER BY a.is_primary DESC, a.id ASC LIMIT 1),
  (SELECT a.site_id FROM user_site_assignments a WHERE a.user_id = d.created_by AND a.status='active' ORDER BY a.is_primary DESC, a.id ASC LIMIT 1),
  (SELECT id FROM site_profiles ORDER BY id ASC LIMIT 1)
)
WHERE d.site_id IS NULL;

UPDATE capas c
SET c.site_id = COALESCE(
  (SELECT a.site_id FROM user_site_assignments a WHERE a.user_id = c.assigned_to AND a.status='active' ORDER BY a.is_primary DESC, a.id ASC LIMIT 1),
  (SELECT d.site_id FROM deviations d WHERE d.id = c.deviation_id LIMIT 1),
  (SELECT a.site_id FROM user_site_assignments a WHERE a.user_id = c.created_by AND a.status='active' ORDER BY a.is_primary DESC, a.id ASC LIMIT 1),
  (SELECT id FROM site_profiles ORDER BY id ASC LIMIT 1)
)
WHERE c.site_id IS NULL;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('028_phase1h_qms_site_ids');
