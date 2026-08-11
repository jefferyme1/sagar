-- Phase 1ba / key 241 — DROP denormalized products.current_stock
-- Qty source of truth is stock_batches only (Product::AVAILABLE_QTY_SQL).
-- Runtime: Product create no longer writes the column; syncCurrentStockCache removed.
-- Idempotent.

SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'products'
    AND COLUMN_NAME = 'current_stock'
);

SET @sql := IF(
  @col_exists > 0,
  'ALTER TABLE products DROP COLUMN current_stock',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key)
VALUES ('241_phase1ba_drop_products_current_stock');
