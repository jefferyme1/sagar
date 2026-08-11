-- Phase 3do / key 240 — harden validation_packs.site_id (backfill NULLs incl. VAL-* seeds, FK)
-- SoftLifecycle / TRANSITIONS unchanged. Idempotent. Column already exists from 025.

UPDATE validation_packs vp
SET vp.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = COALESCE(vp.created_by, vp.prepared_by) AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE vp.site_id IS NULL AND COALESCE(vp.created_by, vp.prepared_by) IS NOT NULL;

UPDATE validation_packs vp
SET vp.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE vp.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM validation_packs WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='validation_packs' AND CONSTRAINT_NAME='fk_validation_packs_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `validation_packs` ADD CONSTRAINT `fk_validation_packs_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('240_phase3do_validation_packs_site_id_harden');
