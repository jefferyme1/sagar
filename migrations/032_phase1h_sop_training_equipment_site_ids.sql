-- Phase 1h+++++ — site_id on SOPs, Training Matrix/Records, Equipment Assets
-- Keeps legacy free-text site / applicable_site columns. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sops' AND COLUMN_NAME='site_id');
SET @s := IF(@c=0,
  'ALTER TABLE `sops` ADD COLUMN `site_id` int(10) UNSIGNED DEFAULT NULL AFTER `applicable_site`, ADD KEY `idx_sop_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='training_matrix' AND COLUMN_NAME='site_id');
SET @s := IF(@c=0,
  'ALTER TABLE `training_matrix` ADD COLUMN `site_id` int(10) UNSIGNED DEFAULT NULL AFTER `site`, ADD KEY `idx_tm_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='training_records' AND COLUMN_NAME='site_id');
SET @s := IF(@c=0,
  'ALTER TABLE `training_records` ADD COLUMN `site_id` int(10) UNSIGNED DEFAULT NULL AFTER `matrix_id`, ADD KEY `idx_tr_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='equipment_assets' AND COLUMN_NAME='site_id');
SET @s := IF(@c=0,
  'ALTER TABLE `equipment_assets` ADD COLUMN `site_id` int(10) UNSIGNED DEFAULT NULL AFTER `site`, ADD KEY `idx_ea_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- SOPs: company-wide (Both/All) stay NULL; named sites matched; else creator primary site
UPDATE sops s
SET s.site_id = COALESCE(
  (SELECT sp.id FROM site_profiles sp WHERE sp.site_name = s.applicable_site LIMIT 1),
  (SELECT usa.site_id FROM user_site_assignments usa WHERE usa.user_id = s.created_by AND usa.status='active' ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1)
)
WHERE s.site_id IS NULL
  AND s.applicable_site IS NOT NULL
  AND s.applicable_site NOT IN ('Both','All','all','both');

UPDATE training_matrix tm
SET tm.site_id = COALESCE(
  (SELECT sp.id FROM site_profiles sp WHERE sp.site_name = tm.site LIMIT 1),
  (SELECT usa.site_id FROM user_site_assignments usa WHERE usa.user_id = tm.user_id AND usa.status='active' ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1),
  (SELECT usa.site_id FROM user_site_assignments usa WHERE usa.user_id = tm.created_by AND usa.status='active' ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1),
  (SELECT id FROM site_profiles ORDER BY id ASC LIMIT 1)
)
WHERE tm.site_id IS NULL;

UPDATE training_records tr
SET tr.site_id = COALESCE(
  (SELECT tm.site_id FROM training_matrix tm WHERE tm.id = tr.matrix_id AND tm.site_id IS NOT NULL LIMIT 1),
  (SELECT usa.site_id FROM user_site_assignments usa WHERE usa.user_id = tr.user_id AND usa.status='active' ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1),
  (SELECT usa.site_id FROM user_site_assignments usa WHERE usa.user_id = tr.created_by AND usa.status='active' ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1),
  (SELECT id FROM site_profiles ORDER BY id ASC LIMIT 1)
)
WHERE tr.site_id IS NULL;

UPDATE equipment_assets e
SET e.site_id = COALESCE(
  (SELECT sp.id FROM site_profiles sp WHERE sp.site_name = e.site LIMIT 1),
  (SELECT usa.site_id FROM user_site_assignments usa WHERE usa.user_id = e.created_by AND usa.status='active' ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1),
  (SELECT id FROM site_profiles ORDER BY id ASC LIMIT 1)
)
WHERE e.site_id IS NULL;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('032_phase1h_sop_training_equipment_site_ids');
