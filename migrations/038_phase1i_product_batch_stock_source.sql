-- Phase 1i — Product Master ≠ Stock (policy marker)
-- Available qty is derived from stock_batches (status=available).
-- products.current_stock is legacy denormalized; no longer written by Product form or Deliveries.
-- Idempotent.

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('038_phase1i_product_batch_stock_source');
