-- Phase 4v — Expand users.role enum for GDP portal roles
-- Adds: deputy_rp, qa, warehouse, accounts, viewer, inspector
-- Idempotent.

ALTER TABLE `users`
  MODIFY COLUMN `role` enum(
    'admin','rp','deputy_rp','qa','warehouse','accounts','viewer','inspector','manager','staff'
  ) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'staff';

INSERT IGNORE INTO schema_migrations_applied (migration_key)
VALUES ('271_phase4v_expanded_user_roles');
