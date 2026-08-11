-- Phase 4q — Permission EXPECTED_MODULES reconcile vs live modules (capability marker)
-- Runtime: Permission::EXPECTED_MODULES adds search, temperature_logs/excursions,
-- and legacy invoices/purchase_orders/deliveries/contracts so Permissions self-heal matches live.
-- Idempotent marker only.

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('232_phase4q_permission_expected_modules_reconcile');
