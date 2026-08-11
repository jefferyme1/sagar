-- Phase 5e — MFA columns, RP authority delegations
-- Floor bump to 286 (validation candidate — not MHRA approval)
--
-- cPanel-safe: no CREATE TRIGGER (1419), no PREPARE/user-vars (PDO 2014).
-- Duplicate column errors are ignored by the installer (MySQL 1060).

ALTER TABLE `users` ADD COLUMN `mfa_enabled` tinyint(1) NOT NULL DEFAULT 0;
ALTER TABLE `users` ADD COLUMN `mfa_secret` varchar(64) DEFAULT NULL;
ALTER TABLE `users` ADD COLUMN `mfa_enrolled_at` datetime DEFAULT NULL;

CREATE TABLE IF NOT EXISTS `authority_delegations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `delegator_user_id` int unsigned NOT NULL,
  `delegate_user_id` int unsigned NOT NULL,
  `authority` enum('rp') NOT NULL DEFAULT 'rp',
  `starts_on` date NOT NULL,
  `ends_on` date NOT NULL,
  `reason` varchar(500) NOT NULL,
  `status` enum('active','revoked','expired') NOT NULL DEFAULT 'active',
  `approval_signature_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `revoked_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_auth_deleg_delegate` (`delegate_user_id`,`status`,`ends_on`),
  KEY `idx_auth_deleg_delegator` (`delegator_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('286_phase5e_mfa_delegation_audit_grants');
