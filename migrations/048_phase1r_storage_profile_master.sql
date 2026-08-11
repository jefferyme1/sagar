-- Phase 1r — Controlled Storage Profile master
-- status += void + void_reason; FK products → storage_profiles; permission seed.
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='storage_profiles' AND COLUMN_NAME='status' AND COLUMN_TYPE LIKE '%void%');
SET @sql := IF(@c=0,
  'ALTER TABLE `storage_profiles` MODIFY COLUMN `status` enum(''active'',''inactive'',''void'') NOT NULL DEFAULT ''active''',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='storage_profiles' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `storage_profiles` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- FK (skip if orphan product rows or already present)
SET @orphans := (SELECT COUNT(*) FROM products p LEFT JOIN storage_profiles sp ON sp.id = p.storage_profile_id WHERE p.storage_profile_id IS NOT NULL AND sp.id IS NULL);
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND CONSTRAINT_NAME='fk_products_storage_profile');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `products` ADD CONSTRAINT `fk_products_storage_profile` FOREIGN KEY (`storage_profile_id`) REFERENCES `storage_profiles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Grant RP/manager storage_profiles permissions for existing non-admin users
INSERT INTO permissions (user_id, module_slug, can_view, can_create, can_edit, can_delete)
SELECT u.id, 'storage_profiles', 1, 1, 1, IF(u.role='rp',1,0)
FROM users u
WHERE u.role IN ('rp','manager') AND u.status='active'
  AND NOT EXISTS (
    SELECT 1 FROM permissions p WHERE p.user_id=u.id AND p.module_slug='storage_profiles'
  );

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('048_phase1r_storage_profile_master');
