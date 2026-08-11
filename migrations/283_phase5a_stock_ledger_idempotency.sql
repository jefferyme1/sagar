-- Phase 5a — Stock ledger idempotency + non-negative snapshot protection metadata.
-- Ledger postings remain in stock_batch_movements; quantity_available is a controlled snapshot.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='stock_batch_movements' AND COLUMN_NAME='idempotency_key');
SET @sql := IF(@c=0,
  'ALTER TABLE `stock_batch_movements` ADD COLUMN `idempotency_key` varchar(191) DEFAULT NULL AFTER `reference`, ADD UNIQUE KEY `uq_sbm_idempotency` (`idempotency_key`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='stock_batch_movements' AND COLUMN_NAME='external_transaction_ref');
SET @sql := IF(@c=0,
  'ALTER TABLE `stock_batch_movements` ADD COLUMN `external_transaction_ref` varchar(191) DEFAULT NULL AFTER `idempotency_key`, ADD KEY `idx_sbm_ext_ref` (`external_transaction_ref`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key)
VALUES ('283_phase5a_stock_ledger_idempotency');
