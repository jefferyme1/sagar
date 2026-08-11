-- Phase 0 — Product Master pack_size (optional VARCHAR).
-- cPanel-safe: plain ALTER (installer ignores duplicate column 1060). No PREPARE/user-vars.

ALTER TABLE `products` ADD COLUMN `pack_size` VARCHAR(50) NULL DEFAULT NULL;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('290_product_pack_size');
