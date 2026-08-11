-- Phase 1e — Staff site assignments + SOP signoff signature profile FK
-- Idempotent.

CREATE TABLE IF NOT EXISTS `user_site_assignments` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int(10) UNSIGNED NOT NULL,
  `site_id` int(10) UNSIGNED NOT NULL,
  `role_at_site` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'staff',
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','suspended','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_site` (`user_id`,`site_id`),
  KEY `idx_usa_site` (`site_id`),
  KEY `idx_usa_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sop_signoffs' AND COLUMN_NAME='signature_id');
SET @s := IF(@c=0, 'ALTER TABLE `sop_signoffs` ADD COLUMN `signature_id` int(10) UNSIGNED DEFAULT NULL AFTER `electronic_signature`, ADD KEY `idx_ss_signature` (`signature_id`)', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('020_phase1e_staff_sites_signature');
