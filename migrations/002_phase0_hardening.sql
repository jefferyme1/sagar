-- Phase 0 hardening migration (apply on existing DBs)
-- Role templates are applied by App\Services\PermissionSeeder via start-portal.sh

ALTER TABLE `users`
  MODIFY COLUMN `role` enum('admin','rp','deputy_rp','qa','warehouse','accounts','viewer','inspector','manager','staff') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'staff';

SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'must_change_password'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE `users` ADD COLUMN `must_change_password` tinyint(1) NOT NULL DEFAULT 0 AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
