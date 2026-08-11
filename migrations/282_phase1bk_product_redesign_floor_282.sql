-- Phase 1bk — Product redesign programme floor bump (keys 245–282 shipped).
-- SystemHealth EXPECTED_MIGRATION_FLOOR = 282+. Idempotent.

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('282_phase1bk_product_redesign_floor_282');
