-- Apply on existing databases (fresh installs already include these via install.sql).

ALTER TABLE `users`
  MODIFY COLUMN `role` enum('admin','rp','deputy_rp','qa','warehouse','accounts','viewer','inspector','manager','staff') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'staff';

-- Add column only if missing (MySQL-safe)
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'must_change_password'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE `users` ADD COLUMN `must_change_password` tinyint(1) NOT NULL DEFAULT 0 AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE `users` SET `must_change_password` = 1
WHERE `email` IN ('admin@pharma.com', 'sarah@pharma.com', 'james@pharma.com', 'rp@pharma.com');

INSERT INTO `users` (`name`, `email`, `password`, `role`, `status`, `must_change_password`, `created_at`)
SELECT 'Responsible Person', 'rp@pharma.com', '$2y$12$dcYGzBgAH/ZPIdjIPiY5.eHOVXAOPQPFCX/8k/RBf1FW7hfh8IdrK', 'rp', 'active', 1, NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE `email` = 'rp@pharma.com');
