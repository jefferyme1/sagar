-- Phase 1h++++ — site_id on Audits + Supplier Audits
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='audits' AND COLUMN_NAME='site_id');
SET @s := IF(@c=0,
  'ALTER TABLE `audits` ADD COLUMN `site_id` int(10) UNSIGNED DEFAULT NULL AFTER `auditor_user_id`, ADD KEY `idx_audit_site` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_audits' AND COLUMN_NAME='site_id');
SET @s := IF(@c=0,
  'ALTER TABLE `supplier_audits` ADD COLUMN `site_id` int(10) UNSIGNED DEFAULT NULL AFTER `created_by`, ADD KEY `idx_sa_site` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE audits a
SET a.site_id = COALESCE(
  (SELECT usa.site_id FROM user_site_assignments usa WHERE usa.user_id = a.auditor_user_id AND usa.status='active' ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1),
  (SELECT usa.site_id FROM user_site_assignments usa WHERE usa.user_id = a.created_by AND usa.status='active' ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1),
  (SELECT id FROM site_profiles ORDER BY id ASC LIMIT 1)
)
WHERE a.site_id IS NULL;

UPDATE supplier_audits sa
SET sa.site_id = COALESCE(
  (SELECT usa.site_id FROM user_site_assignments usa WHERE usa.user_id = sa.created_by AND usa.status='active' ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1),
  (SELECT id FROM site_profiles ORDER BY id ASC LIMIT 1)
)
WHERE sa.site_id IS NULL;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('031_phase1h_audits_site_ids');
