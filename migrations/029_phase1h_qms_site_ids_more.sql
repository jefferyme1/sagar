-- Phase 1h++ — site_id on Complaints, Recalls, Change Controls
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='complaints' AND COLUMN_NAME='site_id');
SET @s := IF(@c=0,
  'ALTER TABLE `complaints` ADD COLUMN `site_id` int(10) UNSIGNED DEFAULT NULL AFTER `assigned_to`, ADD KEY `idx_complaint_site` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='recalls' AND COLUMN_NAME='site_id');
SET @s := IF(@c=0,
  'ALTER TABLE `recalls` ADD COLUMN `site_id` int(10) UNSIGNED DEFAULT NULL AFTER `assigned_to`, ADD KEY `idx_recall_site` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='change_controls' AND COLUMN_NAME='site_id');
SET @s := IF(@c=0,
  'ALTER TABLE `change_controls` ADD COLUMN `site_id` int(10) UNSIGNED DEFAULT NULL AFTER `site_impact`, ADD KEY `idx_cc_site` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Backfill complaints
UPDATE complaints c
SET c.site_id = COALESCE(
  (SELECT a.site_id FROM user_site_assignments a WHERE a.user_id = c.assigned_to AND a.status='active' ORDER BY a.is_primary DESC, a.id ASC LIMIT 1),
  (SELECT a.site_id FROM user_site_assignments a WHERE a.user_id = c.created_by AND a.status='active' ORDER BY a.is_primary DESC, a.id ASC LIMIT 1),
  (SELECT id FROM site_profiles ORDER BY id ASC LIMIT 1)
)
WHERE c.site_id IS NULL;

-- Backfill recalls (prefer batch site_name match, then assignee/creator)
UPDATE recalls r
SET r.site_id = COALESCE(
  (SELECT sp.id FROM stock_batches sb
     JOIN site_profiles sp ON sp.site_name = sb.site OR sp.site_code = sb.site
     WHERE sb.id = r.batch_id LIMIT 1),
  (SELECT a.site_id FROM user_site_assignments a WHERE a.user_id = r.assigned_to AND a.status='active' ORDER BY a.is_primary DESC, a.id ASC LIMIT 1),
  (SELECT a.site_id FROM user_site_assignments a WHERE a.user_id = r.created_by AND a.status='active' ORDER BY a.is_primary DESC, a.id ASC LIMIT 1),
  (SELECT id FROM site_profiles ORDER BY id ASC LIMIT 1)
)
WHERE r.site_id IS NULL;

-- Backfill change controls
UPDATE change_controls cc
SET cc.site_id = COALESCE(
  (SELECT sp.id FROM site_profiles sp
     WHERE cc.site_impact IS NOT NULL
       AND (cc.site_impact = sp.site_name OR cc.site_impact LIKE CONCAT('%', sp.site_name, '%'))
     ORDER BY sp.id ASC LIMIT 1),
  (SELECT a.site_id FROM user_site_assignments a WHERE a.user_id = cc.requested_by AND a.status='active' ORDER BY a.is_primary DESC, a.id ASC LIMIT 1),
  (SELECT a.site_id FROM user_site_assignments a WHERE a.user_id = cc.created_by AND a.status='active' ORDER BY a.is_primary DESC, a.id ASC LIMIT 1),
  (SELECT id FROM site_profiles ORDER BY id ASC LIMIT 1)
)
WHERE cc.site_id IS NULL;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('029_phase1h_qms_site_ids_more');
