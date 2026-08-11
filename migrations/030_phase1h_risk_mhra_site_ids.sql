-- Phase 1h+++ — site_id on Risk Assessments + MHRA Inspections
-- Idempotent. MHRA keeps free-text `site` for display notes; FK is site_id.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='risk_assessments' AND COLUMN_NAME='site_id');
SET @s := IF(@c=0,
  'ALTER TABLE `risk_assessments` ADD COLUMN `site_id` int(10) UNSIGNED DEFAULT NULL AFTER `owner`, ADD KEY `idx_risk_site` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='mhra_inspections' AND COLUMN_NAME='site_id');
SET @s := IF(@c=0,
  'ALTER TABLE `mhra_inspections` ADD COLUMN `site_id` int(10) UNSIGNED DEFAULT NULL AFTER `site`',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='mhra_inspections' AND INDEX_NAME='idx_mhra_site_id');
SET @s := IF(@c=0,
  'ALTER TABLE `mhra_inspections` ADD KEY `idx_mhra_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE risk_assessments r
SET r.site_id = COALESCE(
  (SELECT a.site_id FROM user_site_assignments a WHERE a.user_id = r.created_by AND a.status='active' ORDER BY a.is_primary DESC, a.id ASC LIMIT 1),
  (SELECT id FROM site_profiles ORDER BY id ASC LIMIT 1)
)
WHERE r.site_id IS NULL;

UPDATE mhra_inspections m
SET m.site_id = COALESCE(
  (SELECT sp.id FROM site_profiles sp
     WHERE m.site IS NOT NULL
       AND (m.site = sp.site_name OR m.site = sp.site_code OR m.site LIKE CONCAT('%', sp.site_name, '%'))
     ORDER BY sp.id ASC LIMIT 1),
  (SELECT a.site_id FROM user_site_assignments a WHERE a.user_id = m.responsible_user_id AND a.status='active' ORDER BY a.is_primary DESC, a.id ASC LIMIT 1),
  (SELECT a.site_id FROM user_site_assignments a WHERE a.user_id = m.created_by AND a.status='active' ORDER BY a.is_primary DESC, a.id ASC LIMIT 1),
  (SELECT id FROM site_profiles ORDER BY id ASC LIMIT 1)
)
WHERE m.site_id IS NULL;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('030_phase1h_risk_mhra_site_ids');
