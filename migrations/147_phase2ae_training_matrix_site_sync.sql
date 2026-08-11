-- Phase 2ae — training_matrix.site → site_id sync (snapshot cutover)
-- site_id already present (032). Backfill null site_id from free-text site;
-- sync site snapshot from site_profiles. App create/update uses applySiteId.
-- Idempotent.

UPDATE training_matrix tm
INNER JOIN site_profiles sp ON (
  LOWER(TRIM(tm.site)) = LOWER(TRIM(sp.site_name))
  OR LOWER(TRIM(tm.site)) = LOWER(TRIM(COALESCE(sp.site_code,'')))
)
SET tm.site_id = sp.id
WHERE tm.site_id IS NULL AND tm.site IS NOT NULL AND TRIM(tm.site) <> '';

UPDATE training_matrix tm
INNER JOIN site_profiles sp ON sp.id = tm.site_id
SET tm.site = sp.site_name
WHERE tm.site_id IS NOT NULL AND (tm.site IS NULL OR tm.site <> sp.site_name);

SET @orphans := (SELECT COUNT(*) FROM training_matrix WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='training_matrix' AND CONSTRAINT_NAME='fk_training_matrix_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `training_matrix` ADD CONSTRAINT `fk_training_matrix_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('147_phase2ae_training_matrix_site_sync');
